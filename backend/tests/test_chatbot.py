"""Focused tests for the offline rule-based travel assistant."""

import sys
import unittest
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))

from modules.budget import estimate_budget
from modules.chatbot import answer_question
from modules.recommender import load_destinations


def find_destination(name):
    return next(item for item in load_destinations() if item["name"] == name)


class ChatbotTests(unittest.TestCase):
    def test_greeting_returns_a_friendly_reply(self):
        result = answer_question("Hello there")

        self.assertEqual(result["intent"], "greeting")
        self.assertIn("travel assistant", result["reply"].lower())
        self.assertTrue(result["suggestions"])

    def test_destination_question_uses_curated_data(self):
        result = answer_question("Tell me about Hunza")

        self.assertEqual(result["intent"], "destination")
        self.assertIn("Hunza", result["reply"])
        self.assertIn("Gilgit-Baltistan", result["reply"])
        self.assertIn("5-7 days", result["reply"])

    def test_budget_question_matches_planner_arithmetic(self):
        result = answer_question("Budget for 3 days in Murree for 2 travelers")

        expected = estimate_budget(
            find_destination("Murree"), 3, 2, "Balanced", "Undecided"
        )
        self.assertEqual(result["intent"], "budget")
        self.assertIn(f"Rs. {expected['total']:,}", result["reply"])
        self.assertIn(f"Rs. {expected['per_person']:,}", result["reply"])
        self.assertIn("indicative", result["reply"].lower())

    def test_budget_question_uses_page_context_when_destination_is_missing(self):
        result = answer_question(
            "What is the budget?",
            {
                "destination": "Murree",
                "days": 2,
                "travelers": 1,
                "travel_style": "budget",
                "transport": "bus",
            },
        )

        expected = estimate_budget(find_destination("Murree"), 2, 1, "Budget-friendly", "Bus")
        self.assertEqual(result["intent"], "budget")
        self.assertIn(f"Rs. {expected['total']:,}", result["reply"])

    def test_best_time_question_returns_season_guidance(self):
        result = answer_question("When is the best time to visit Skardu?")

        self.assertEqual(result["intent"], "best_time")
        self.assertIn("May to September", result["reply"])

    def test_interest_question_lists_matching_destinations(self):
        result = answer_question("I enjoy history and food")

        self.assertEqual(result["intent"], "interests")
        self.assertIn("History picks", result["reply"])
        self.assertIn("Lahore", result["reply"])

    def test_duration_question_uses_destination_range(self):
        result = answer_question("How many days do I need for Hunza?")

        self.assertEqual(result["intent"], "duration")
        self.assertIn("5-7 day", result["reply"])

    def test_province_question_lists_local_destinations(self):
        result = answer_question("Show destinations in Sindh")

        self.assertEqual(result["intent"], "province")
        self.assertIn("Karachi", result["reply"])

    def test_travel_tips_question_returns_checklist(self):
        result = answer_question("Any safety tips?")

        self.assertEqual(result["intent"], "tips")
        self.assertIn("Carry some cash", result["reply"])

    def test_unmatched_question_returns_helpful_fallback(self):
        result = answer_question("asdfgh qwerty")

        self.assertEqual(result["intent"], "fallback")
        self.assertIn("could not match", result["reply"].lower())
        self.assertEqual(len(result["suggestions"]), 4)

    def test_blank_message_is_rejected(self):
        with self.assertRaises(ValueError):
            answer_question("   ")


if __name__ == "__main__":
    unittest.main()
