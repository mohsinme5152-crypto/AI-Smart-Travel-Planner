"""Rule-based destination recommendations using the curated local dataset."""

import json
from pathlib import Path
from typing import Any


DATA_FILE = Path(__file__).resolve().parents[1] / "data" / "destinations.json"
TRAVEL_STYLES = {
    "Budget-friendly": 0.85,
    "Balanced": 1.0,
    "Family-friendly": 1.15,
}


def load_destinations() -> list[dict[str, Any]]:
    """Load the small curated destination dataset bundled with the app."""
    with DATA_FILE.open(encoding="utf-8") as destination_file:
        return json.load(destination_file)


def estimate_destination_cost(
    destination: dict[str, Any], days: int, travelers: int, travel_style: str
) -> int:
    """Return a rough trip estimate before transport for recommendation ranking."""
    multiplier = TRAVEL_STYLES[travel_style]
    return round(destination["base_cost_per_day"] * days * travelers * multiplier)


def recommend_destinations(
    days: int,
    travelers: int,
    budget_pkr: int,
    interests: list[str],
    travel_style: str,
    preferred_destination: str = "Any destination",
) -> list[dict[str, Any]]:
    """Rank destinations by trip length, interests, and indicative budget fit."""
    destinations = load_destinations()
    if preferred_destination != "Any destination":
        destinations = [
            item for item in destinations if item["name"] == preferred_destination
        ]

    normalized_interests = {item.casefold() for item in interests}
    ranked: list[tuple[float, dict[str, Any]]] = []
    for destination in destinations:
        matching_interests = normalized_interests.intersection(
            tag.casefold() for tag in destination["interest_tags"]
        )
        duration_fit = destination["min_days"] <= days <= destination["max_days"]
        estimated_total = estimate_destination_cost(
            destination, days, travelers, travel_style
        )
        budget_fit = estimated_total <= budget_pkr
        score = len(matching_interests) * 4
        score += 2 if duration_fit else -abs(days - destination["min_days"]) * 0.4
        score += 3 if budget_fit else -min(
            (estimated_total - budget_pkr) / max(budget_pkr, 1) * 5, 5
        )
        ranked.append((score, destination))

    ranked.sort(key=lambda result: result[0], reverse=True)
    return [destination for _, destination in ranked[:3]]
