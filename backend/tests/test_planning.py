"""Focused tests for planning arithmetic, validation, and local plan storage."""

import tempfile
import sys
import unittest
from pathlib import Path
from unittest.mock import patch

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))

from modules import database
from modules.database import delete_plan, get_plan, initialize_database, save_plan, update_plan
from modules.itinerary import build_itinerary
from modules.planner import generate_trip_plan


def make_plan():
    return generate_trip_plan(
        days=3,
        travelers=2,
        budget_pkr=100_000,
        interests=["nature", "family"],
        travel_style="Budget-friendly",
        transport="Bus",
        preferred_destination="Murree",
    )


class PlanningTests(unittest.TestCase):
    def test_one_day_itinerary_includes_a_return_evening(self):
        itinerary = build_itinerary({"name": "Murree"}, 1, ["nature"])

        self.assertEqual(len(itinerary), 1)
        self.assertIn("return", itinerary[0]["evening"].lower())

    def test_budget_categories_add_up_and_itinerary_matches_duration(self):
        plan = make_plan()
        self.assertEqual(
            plan["budget"]["total"], sum(plan["budget"]["categories"].values())
        )
        self.assertEqual(plan["budget"]["per_person"], round(plan["budget"]["total"] / 2))
        self.assertEqual(len(plan["itinerary"]), 3)
        self.assertEqual(plan["destination"]["name"], "Murree")

    def test_invalid_budget_and_traveler_count_are_rejected(self):
        with self.assertRaisesRegex(ValueError, "Budget"):
            generate_trip_plan(3, 2, 0, [], "Balanced", "Bus")
        with self.assertRaisesRegex(ValueError, "Traveler"):
            generate_trip_plan(3, 0, 10_000, [], "Balanced", "Bus")

    def test_saved_plan_can_be_reopened_updated_and_deleted(self):
        with tempfile.TemporaryDirectory() as directory:
            database = Path(directory) / "plans.sqlite"
            with patch("modules.database.DATABASE_FILE", database):
                initialize_database()
                plan = make_plan()
                plan_id = save_plan("Weekend in Murree", plan)
                saved = get_plan(plan_id)
                self.assertEqual(saved["plan"]["destination"]["name"], "Murree")
                self.assertTrue(update_plan(plan_id, "Updated title", plan))
                self.assertEqual(get_plan(plan_id)["title"], "Updated title")
                self.assertTrue(delete_plan(plan_id))
                self.assertIsNone(get_plan(plan_id))

    def test_legacy_database_migration_copies_data_and_keeps_source(self):
        with tempfile.TemporaryDirectory() as directory:
            legacy = Path(directory) / "legacy.sqlite"
            target = Path(directory) / "data" / "plans.sqlite"
            with patch.object(database, "DATABASE_FILE", legacy), patch.object(
                database, "LEGACY_DATABASE_FILE", legacy
            ):
                initialize_database()
                plan_id = save_plan("Weekend in Murree", make_plan())

            with patch.object(database, "DATABASE_FILE", target), patch.object(
                database, "LEGACY_DATABASE_FILE", legacy
            ):
                database.initialize_database()
                migrated = get_plan(plan_id)

            self.assertEqual(migrated["title"], "Weekend in Murree")
            self.assertTrue(legacy.is_file())
            self.assertTrue(target.is_file())

    def test_legacy_migration_does_not_overwrite_existing_target(self):
        with tempfile.TemporaryDirectory() as directory:
            legacy = Path(directory) / "legacy.sqlite"
            target = Path(directory) / "data" / "plans.sqlite"
            target.parent.mkdir()
            with patch.object(database, "DATABASE_FILE", legacy), patch.object(
                database, "LEGACY_DATABASE_FILE", legacy
            ):
                initialize_database()
                legacy_id = save_plan("Legacy plan", make_plan())
            with patch.object(database, "DATABASE_FILE", target), patch.object(
                database, "LEGACY_DATABASE_FILE", target
            ):
                initialize_database()
                target_id = save_plan("Existing target plan", make_plan())

            with patch.object(database, "DATABASE_FILE", target), patch.object(
                database, "LEGACY_DATABASE_FILE", legacy
            ):
                database.initialize_database()
                plans = database.list_plans()

            with patch.object(database, "DATABASE_FILE", target):
                self.assertEqual([plan["id"] for plan in plans], [target_id])
                target_plan = database.get_plan(target_id)
            self.assertEqual(target_plan["title"], "Existing target plan")
            with patch.object(database, "DATABASE_FILE", legacy):
                legacy_plan = database.get_plan(legacy_id)
            self.assertEqual(
                legacy_plan["title"], "Legacy plan"
            )
            self.assertTrue(legacy.is_file())


if __name__ == "__main__":
    unittest.main()
