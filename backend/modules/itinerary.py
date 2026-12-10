"""Simple offline itinerary generation for the student MVP."""

from typing import Any


def build_itinerary(
    destination: dict[str, Any], days: int, interests: list[str]
) -> list[dict[str, str]]:
    """Build practical, editable day plans from local rules and user interests."""
    focus = ", ".join(interests[:2]) if interests else "local highlights"
    itinerary = []
    for day in range(1, days + 1):
        if days == 1:
            morning = "Travel to the destination and check in"
            afternoon = f"Explore {destination['name']} with a focus on {focus}"
            evening = "Begin the return journey or enjoy a relaxed final evening"
        elif day == 1:
            morning = "Travel to the destination and check in"
            afternoon = f"Get familiar with {destination['name']} at a relaxed pace"
            evening = "Choose a nearby meal and review tomorrow's plans"
        elif day == days:
            morning = f"Explore a {focus} spot or local attraction"
            afternoon = "Enjoy free time and prepare for the return journey"
            evening = "Return travel or a relaxed final evening"
        else:
            morning = f"Explore {destination['name']} with a focus on {focus}"
            afternoon = "Visit another local area; keep time for breaks"
            evening = "Try local food and enjoy an unhurried evening"
        itinerary.append(
            {
                "day": f"Day {day}",
                "morning": morning,
                "afternoon": afternoon,
                "evening": evening,
            }
        )
    return itinerary
