"""Indicative PKR budget calculations for a generated trip plan."""

from typing import Any

from .recommender import TRAVEL_STYLES


TRANSPORT_PER_TRAVELER = {
    "Bus": 3500,
    "Train": 5000,
    "Own car": 9000,
    "Undecided": 4500,
}


def estimate_budget(
    destination: dict[str, Any],
    days: int,
    travelers: int,
    travel_style: str,
    transport: str,
) -> dict[str, Any]:
    """Split an indicative estimate into clear, arithmetically consistent costs."""
    daily_group_cost = round(
        destination["base_cost_per_day"]
        * days
        * travelers
        * TRAVEL_STYLES[travel_style]
    )
    categories = {
        "Accommodation": round(daily_group_cost * 0.35),
        "Food": round(daily_group_cost * 0.30),
        "Local transport": round(daily_group_cost * 0.15),
        "Activities": round(daily_group_cost * 0.20),
    }
    transport_cost = TRANSPORT_PER_TRAVELER[transport]
    if transport != "Own car":
        transport_cost *= travelers
    categories["Transport"] = round(transport_cost * TRAVEL_STYLES[travel_style])
    total = sum(categories.values())
    return {
        "categories": categories,
        "total": total,
        "per_person": round(total / travelers),
    }
