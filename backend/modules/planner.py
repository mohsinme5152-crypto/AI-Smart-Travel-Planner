"""Coordinate the rule-based planning agents into one trip plan."""

from typing import Any

from .budget import estimate_budget
from .itinerary import build_itinerary
from .recommender import recommend_destinations


def generate_trip_plan(
    days: int,
    travelers: int,
    budget_pkr: int,
    interests: list[str],
    travel_style: str,
    transport: str,
    preferred_destination: str = "Any destination",
) -> dict[str, Any]:
    """Coordinate recommendation, budget, and itinerary agents offline."""
    if not 1 <= days <= 14:
        raise ValueError("Trip duration must be between 1 and 14 days.")
    if travelers < 1:
        raise ValueError("Traveler count must be at least 1.")
    if budget_pkr <= 0:
        raise ValueError("Budget must be greater than Rs. 0.")

    recommendations = recommend_destinations(
        days,
        travelers,
        budget_pkr,
        interests,
        travel_style,
        preferred_destination,
    )
    if not recommendations:
        raise ValueError("No destination matched the selected preference.")

    destination = recommendations[0]
    budget = estimate_budget(destination, days, travelers, travel_style, transport)
    return {
        "destination": destination,
        "recommendations": recommendations,
        "days": days,
        "travelers": travelers,
        "budget_pkr": budget_pkr,
        "interests": interests,
        "travel_style": travel_style,
        "transport": transport,
        "budget": budget,
        "budget_remaining": budget_pkr - budget["total"],
        "itinerary": build_itinerary(destination, days, interests),
    }
