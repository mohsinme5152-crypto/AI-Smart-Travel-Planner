"""Contract tests for the FastAPI endpoints and SQLite-backed plan lifecycle."""

import asyncio
import sys
import tempfile
import unittest
from pathlib import Path
from unittest.mock import patch

from fastapi import HTTPException
from starlette.requests import Request

BACKEND_DIR = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(BACKEND_DIR))

import api
from modules import database


async def call_api(path, client_host, body, authorization=None):
    headers = [(b"content-type", b"application/json")]
    if authorization is not None:
        headers.append((b"authorization", authorization.encode("ascii")))
    scope = {
        "type": "http",
        "asgi": {"version": "3.0", "spec_version": "2.3"},
        "http_version": "1.1",
        "method": "POST",
        "scheme": "http",
        "path": path,
        "raw_path": path.encode("ascii"),
        "query_string": b"",
        "headers": headers,
        "client": (client_host, 12345),
        "server": ("localhost", 8000),
    }
    messages = []
    request_sent = False

    async def receive():
        nonlocal request_sent
        if not request_sent:
            request_sent = True
            return {"type": "http.request", "body": body, "more_body": False}
        return {"type": "http.disconnect"}

    async def send(message):
        messages.append(message)

    await api.app(scope, receive, send)
    response_start = next(
        message for message in messages if message["type"] == "http.response.start"
    )
    response_body = next(
        message for message in messages if message["type"] == "http.response.body"
    )
    return response_start["status"], response_body.get("body", b"")


def make_request(client_host, authorization=None):
    headers = []
    if authorization is not None:
        headers.append((b"authorization", authorization.encode("ascii")))
    return Request(
        {
            "type": "http",
            "asgi": {"version": "3.0"},
            "http_version": "1.1",
            "method": "GET",
            "scheme": "http",
            "path": "/plans",
            "raw_path": b"/plans",
            "query_string": b"",
            "headers": headers,
            "client": (client_host, 12345),
            "server": ("localhost", 8000),
        }
    )


class ApiAccessTests(unittest.TestCase):
    def test_api_without_token_only_allows_loopback_clients(self):
        with patch.object(api, "API_TOKEN", ""):
            self.assertIsNone(api.require_api_access(make_request("127.0.0.1")))
            self.assertIsNone(api.require_api_access(make_request("::1")))
            with self.assertRaises(HTTPException) as error:
                api.require_api_access(make_request("203.0.113.8"))
        self.assertEqual(error.exception.status_code, 403)

    def test_configured_api_token_is_required_for_local_and_remote_clients(self):
        with patch.object(api, "API_TOKEN", "test-token"):
            with self.assertRaises(HTTPException) as missing_token:
                api.require_api_access(make_request("127.0.0.1"))
            self.assertEqual(missing_token.exception.status_code, 401)
            self.assertIsNone(
                api.require_api_access(
                    make_request("203.0.113.8", "Bearer test-token")
                )
            )
            with self.assertRaises(HTTPException) as incorrect_token:
                api.require_api_access(
                    make_request("127.0.0.1", "Bearer incorrect-token")
                )
        self.assertEqual(incorrect_token.exception.status_code, 401)

    def test_planning_and_saved_plan_routes_register_the_access_guard(self):
        guarded_paths = {
            "/destinations",
            "/plan",
            "/chat",
            "/plans",
            "/plans/{plan_id}",
        }
        routes = {
            route.path: route
            for route in api.app.routes
            if hasattr(route, "dependant")
        }

        for path in guarded_paths:
            with self.subTest(path=path):
                dependency_calls = [
                    dependency.call
                    for dependency in routes[path].dependant.dependencies
                ]
                self.assertIn(api.require_api_access, dependency_calls)

    def test_http_request_to_planning_route_requires_a_token(self):
        with patch.object(api, "API_TOKEN", "test-token"):
            unauthenticated_status, _ = asyncio.run(
                call_api("/plan", "203.0.113.8", b"{}")
            )
            authorized_status, _ = asyncio.run(
                call_api(
                    "/plan",
                    "203.0.113.8",
                    b"{}",
                    authorization="Bearer test-token",
                )
            )

        self.assertEqual(unauthenticated_status, 401)
        self.assertEqual(authorized_status, 422)


class ApiContractTests(unittest.TestCase):
    def setUp(self):
        self.temporary_directory = tempfile.TemporaryDirectory()
        self.database_path = Path(self.temporary_directory.name) / "plans.sqlite"
        self.database_patch = patch.object(database, "DATABASE_FILE", self.database_path)
        self.legacy_path_patch = patch.object(
            database, "LEGACY_DATABASE_FILE", self.database_path
        )
        self.database_patch.start()
        self.legacy_path_patch.start()
        database.initialize_database()

    def tearDown(self):
        self.legacy_path_patch.stop()
        self.database_patch.stop()
        self.temporary_directory.cleanup()

    def test_trip_plan_matches_api_shape_and_cost_arithmetic(self):
        request = api.TripRequest(
            region="Murree",
            days=3,
            travelers=2,
            total_budget=100_000,
            interests=["nature", "family"],
            travel_style="budget",
            transport="bus",
        )

        result = api.create_trip_plan(request)

        self.assertIn("name", result["destination"])
        self.assertEqual(result["inputs"]["region"], "Murree")
        self.assertEqual(
            result["budget"]["total"], sum(result["budget"]["breakdown"].values())
        )
        self.assertEqual(result["budget"]["per_person"], result["budget"]["total"] // 2)
        self.assertEqual(len(result["itinerary"]), 3)
        self.assertIn("indicative", result["budget"]["disclaimer"].lower())

    def test_chat_endpoint_answers_and_rejects_blank_messages(self):
        result = api.chat(api.ChatRequest(message="Hello"))

        self.assertEqual(result["intent"], "greeting")
        self.assertTrue(result["reply"])
        with self.assertRaises(HTTPException) as error:
            api.chat(api.ChatRequest(message="   "))
        self.assertEqual(error.exception.status_code, 422)

    def test_invalid_saved_budget_value_returns_validation_error(self):
        inputs = api.TripRequest(
            region="Murree",
            days=2,
            travelers=1,
            total_budget=50_000,
            interests=["nature"],
            travel_style="balanced",
            transport="bus",
        )
        result = api.create_trip_plan(inputs)
        result["budget"]["breakdown"]["food"] = "not-a-number"
        request = api.SavePlanRequest(
            title="Test plan",
            inputs=inputs,
            destination=result["destination"],
            days=inputs.days,
            travelers=inputs.travelers,
            total_budget=inputs.total_budget,
            estimated_total=result["budget"]["total"],
            itinerary=result["itinerary"],
            budget=result["budget"],
        )

        with self.assertRaises(HTTPException) as error:
            api.create_saved_plan(request)

        self.assertEqual(error.exception.status_code, 422)
        self.assertEqual(
            error.exception.detail, "Budget values must be valid integers."
        )

    def test_saved_plan_can_be_listed_and_deleted(self):
        inputs = api.TripRequest(
            region="Murree",
            days=3,
            travelers=2,
            total_budget=100_000,
            interests=["nature"],
            travel_style="balanced",
            transport="undecided",
        )
        result = api.create_trip_plan(inputs)
        save_request = api.SavePlanRequest(
            title="Weekend in Murree",
            inputs=inputs,
            destination=result["destination"],
            days=inputs.days,
            travelers=inputs.travelers,
            total_budget=inputs.total_budget,
            estimated_total=result["budget"]["total"],
            itinerary=result["itinerary"],
            budget=result["budget"],
        )

        saved = api.create_saved_plan(save_request)
        self.assertEqual(saved["status"], "saved")
        record = api.saved_plans()[0]
        self.assertEqual(record["id"], saved["id"])
        self.assertEqual(record["title"], "Weekend in Murree")
        self.assertEqual(record["travelers"], 2)
        self.assertEqual(record["total_budget"], 100_000)

        self.assertEqual(api.remove_saved_plan(saved["id"]), {"status": "deleted"})
        self.assertEqual(api.saved_plans(), [])


if __name__ == "__main__":
    unittest.main()
