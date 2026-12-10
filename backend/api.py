"""FastAPI interface for the PHP travel-planner frontend."""

import hmac
import ipaddress
import logging
import os
import sqlite3
from typing import Any, Literal

from fastapi import Depends, FastAPI, HTTPException, Request
from pydantic import BaseModel, Field

from modules.chatbot import answer_question
from modules.database import (
    delete_plan as delete_stored_plan,
    get_plan as get_stored_plan,
    initialize_database,
    list_plans as list_stored_plans,
    save_plan as save_stored_plan,
)
from modules.planner import generate_trip_plan
from modules.recommender import load_destinations


logger = logging.getLogger(__name__)
API_TOKEN = os.environ.get("TRAVEL_API_TOKEN", "").strip()


def require_api_access(request: Request) -> None:
    if API_TOKEN:
        authorization = request.headers.get("authorization", "")
        scheme, separator, supplied_token = authorization.partition(" ")
        if (
            separator
            and scheme.lower() == "bearer"
            and hmac.compare_digest(supplied_token, API_TOKEN)
        ):
            return
        raise HTTPException(status_code=401, detail="A valid API token is required.")

    client = request.client
    if client is not None:
        try:
            if ipaddress.ip_address(client.host).is_loopback:
                return
        except ValueError:
            pass
    raise HTTPException(
        status_code=403,
        detail="API access is restricted to local requests unless a token is configured.",
    )


TravelStyle = Literal["budget", "balanced", "family-friendly"]
Transport = Literal["bus", "train", "own car", "undecided"]
Interest = Literal[
    "nature", "history", "food", "family", "adventure", "city sightseeing"
]

STYLE_LABELS = {
    "budget": "Budget-friendly",
    "balanced": "Balanced",
    "family-friendly": "Family-friendly",
}
TRANSPORT_LABELS = {
    "bus": "Bus",
    "train": "Train",
    "own car": "Own car",
    "undecided": "Undecided",
}
CATEGORY_KEYS = {
    "Transport": "transport",
    "Accommodation": "accommodation",
    "Food": "food",
    "Local transport": "local_transport",
    "Activities": "activities",
}


class TripRequest(BaseModel):
    region: str = Field(min_length=1, max_length=100)
    days: int = Field(ge=1, le=14)
    travelers: int = Field(ge=1, le=20)
    total_budget: int = Field(gt=0, le=10_000_000)
    interests: list[Interest] = Field(default_factory=list)
    travel_style: TravelStyle
    transport: Transport


class ChatRequest(BaseModel):
    message: str = Field(min_length=1, max_length=500)
    context: dict[str, Any] = Field(default_factory=dict)


class SavePlanRequest(BaseModel):
    title: str = Field(min_length=1, max_length=160)
    inputs: TripRequest
    destination: dict[str, Any] | str
    days: int = Field(ge=1, le=14)
    travelers: int = Field(ge=1, le=20)
    total_budget: int = Field(gt=0)
    estimated_total: int = Field(ge=0)
    itinerary: list[dict[str, Any]]
    budget: dict[str, Any]


app = FastAPI(
    title="AI Smart Travel Planner API",
    description="Local-first Pakistan travel planning and SQLite saved plans.",
    version="1.0.0",
)


@app.on_event("startup")
def startup() -> None:
    initialize_database()


@app.get("/")
def health() -> dict[str, str]:
    return {"status": "ok", "service": "AI Smart Travel Planner API"}


@app.get("/destinations", dependencies=[Depends(require_api_access)])
def destinations() -> list[dict[str, Any]]:
    try:
        return load_destinations()
    except (OSError, ValueError) as error:
        logger.exception("Destination data could not be loaded.")
        raise HTTPException(
            status_code=500, detail="Destination data could not be loaded."
        ) from error


@app.post("/plan", dependencies=[Depends(require_api_access)])
def create_trip_plan(request: TripRequest) -> dict[str, Any]:
    region = request.region.strip()
    if not region:
        raise HTTPException(status_code=422, detail="Region must not be blank.")

    try:
        plan = generate_trip_plan(
            days=request.days,
            travelers=request.travelers,
            budget_pkr=request.total_budget,
            interests=list(request.interests),
            travel_style=STYLE_LABELS[request.travel_style],
            transport=TRANSPORT_LABELS[request.transport],
            preferred_destination=region,
        )
    except ValueError as error:
        raise HTTPException(status_code=422, detail=str(error)) from error

    breakdown = {
        CATEGORY_KEYS[category]: amount
        for category, amount in plan["budget"]["categories"].items()
    }
    over_budget = plan["budget"]["total"] > request.total_budget
    return {
        "destination": plan["destination"],
        "inputs": request.model_dump(),
        "budget": {
            "breakdown": breakdown,
            "total": plan["budget"]["total"],
            "per_person": plan["budget"]["per_person"],
            "budget_remaining": request.total_budget - plan["budget"]["total"],
            "over_budget": over_budget,
            "disclaimer": (
                "Costs are indicative estimates, not live fares or quotes. "
                "Verify current prices before travel."
            ),
        },
        "itinerary": [
            {
                **day,
                "notes": (
                    "Suggested offline itinerary; verify opening hours and local "
                    "conditions before travel."
                ),
            }
            for day in plan["itinerary"]
        ],
        "alternatives": plan["recommendations"][1:],
    }


@app.post("/chat", dependencies=[Depends(require_api_access)])
def chat(request: ChatRequest) -> dict[str, Any]:
    message = request.message.strip()
    if not message:
        raise HTTPException(status_code=422, detail="Message must not be blank.")
    try:
        return answer_question(message, request.context)
    except (OSError, ValueError, TypeError, KeyError) as error:
        logger.exception("The travel assistant could not answer a question.")
        raise HTTPException(
            status_code=500,
            detail="The travel assistant is temporarily unavailable.",
        ) from error


@app.post("/plans", dependencies=[Depends(require_api_access)])
def create_saved_plan(request: SavePlanRequest) -> dict[str, Any]:
    title = request.title.strip()
    if not title:
        raise HTTPException(status_code=422, detail="Plan title must not be blank.")

    destination = request.destination
    if isinstance(destination, str):
        destination = {"name": destination}
    if not destination.get("name"):
        raise HTTPException(status_code=422, detail="Destination name is required.")

    public_budget = request.budget
    breakdown = public_budget.get("breakdown", {})
    if not isinstance(breakdown, dict):
        raise HTTPException(status_code=422, detail="Budget breakdown must be an object.")
    try:
        categories = {
            category: int(breakdown.get(key, 0))
            for category, key in CATEGORY_KEYS.items()
        }
        budget_total = int(public_budget.get("total", request.estimated_total))
        per_person = int(
            public_budget.get(
                "per_person", round(budget_total / request.travelers)
            )
        )
        budget_remaining = int(
            public_budget.get(
                "budget_remaining", request.total_budget - budget_total
            )
        )
    except (TypeError, ValueError, OverflowError) as error:
        raise HTTPException(
            status_code=422, detail="Budget values must be valid integers."
        ) from error
    if budget_total != request.estimated_total:
        raise HTTPException(
            status_code=422,
            detail="Estimated total must match the budget total.",
        )

    inputs = request.inputs.model_dump()
    stored_plan = {
        "destination": destination,
        "days": request.days,
        "travelers": request.travelers,
        "budget_pkr": request.total_budget,
        "interests": inputs["interests"],
        "travel_style": STYLE_LABELS[inputs["travel_style"]],
        "transport": TRANSPORT_LABELS[inputs["transport"]],
        "inputs": inputs,
        "itinerary": request.itinerary,
        "budget": {
            "categories": categories,
            "total": budget_total,
            "per_person": per_person,
        },
        "budget_remaining": budget_remaining,
    }
    try:
        plan_id = save_stored_plan(title, stored_plan)
    except (sqlite3.Error, KeyError, TypeError, ValueError) as error:
        logger.exception("A generated plan could not be saved.")
        raise HTTPException(
            status_code=500, detail="Plan could not be saved."
        ) from error
    return {"id": plan_id, "status": "saved"}


@app.get("/plans", dependencies=[Depends(require_api_access)])
def saved_plans() -> list[dict[str, Any]]:
    try:
        records = list_stored_plans()
        result = []
        for record in records:
            saved = get_stored_plan(record["id"])
            stored_payload = saved["plan"] if saved else {}
            inputs = stored_payload.get("inputs", {})
            result.append({
                "id": record["id"],
                "title": record["title"],
                "created_date": record["created_at"],
                "destination": record["destination"],
                "days": record["days"],
                "travelers": stored_payload.get(
                    "travelers", inputs.get("travelers", "")
                ),
                "total_budget": stored_payload.get(
                    "budget_pkr", inputs.get("total_budget", "")
                ),
                "estimated_total": record["estimated_total"],
            })
        return result
    except (sqlite3.Error, ValueError, TypeError, KeyError) as error:
        logger.exception("Saved plans could not be loaded.")
        raise HTTPException(
            status_code=500, detail="Saved plans could not be loaded."
        ) from error


@app.delete("/plans/{plan_id}", dependencies=[Depends(require_api_access)])
def remove_saved_plan(plan_id: int) -> dict[str, str]:
    if plan_id < 1:
        raise HTTPException(status_code=422, detail="Plan ID must be positive.")
    try:
        deleted = delete_stored_plan(plan_id)
    except sqlite3.Error as error:
        logger.exception("A saved plan could not be deleted.")
        raise HTTPException(
            status_code=500, detail="Plan could not be deleted."
        ) from error
    if not deleted:
        raise HTTPException(status_code=404, detail="Saved plan was not found.")
    return {"status": "deleted"}
