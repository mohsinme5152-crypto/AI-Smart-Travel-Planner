"""Offline rule-based travel assistant for the student MVP.

This module answers common trip questions using the bundled destination
dataset and the same budget rules as the planner. It does not call any
external AI service, so it works without an API key or internet access.
"""

import re
from typing import Any

from .budget import estimate_budget
from .recommender import TRAVEL_STYLES, load_destinations

DEFAULT_SUGGESTIONS = [
    "Best time to visit Hunza",
    "Budget for 3 days in Murree",
    "Family-friendly destinations",
    "Travel tips",
]

DESTINATION_ALIASES = {
    "murree": "Murree",
    "naran": "Naran / Kaghan",
    "kaghan": "Naran / Kaghan",
    "hunza": "Hunza",
    "skardu": "Skardu",
    "swat": "Swat",
    "lahore": "Lahore",
    "islamabad": "Islamabad",
    "karachi": "Karachi",
    "multan": "Multan",
    "peshawar": "Peshawar",
}

INTEREST_KEYWORDS = {
    "nature": (
        "nature",
        "mountain",
        "valley",
        "lake",
        "scenic",
        "hill",
        "green",
    ),
    "history": (
        "history",
        "historic",
        "heritage",
        "fort",
        "museum",
        "mughal",
        "shrine",
        "old city",
    ),
    "food": ("food", "eat", "cuisine", "restaurant", "seafood", "biryani"),
    "family": ("family", "kid", "child", "children"),
    "adventure": (
        "adventure",
        "trek",
        "trekking",
        "hike",
        "hiking",
        "jeep",
        "rafting",
        "camping",
    ),
    "city sightseeing": (
        "city",
        "sightseeing",
        "shopping",
        "bazaar",
        "urban",
        "market",
    ),
}

PROVINCE_KEYWORDS = {
    "Punjab": ("punjab",),
    "Sindh": ("sindh", "karachi"),
    "Khyber Pakhtunkhwa": ("khyber", "pakhtunkhwa", "kp"),
    "Gilgit-Baltistan": ("gilgit", "baltistan"),
    "Capital Territory": ("capital territory", "capital"),
}

SEASON_GUIDE = {
    "Murree": "April to October is comfortable. Summer is popular but busy; winter brings cold weather and occasional snow.",
    "Naran / Kaghan": "May to September is the main season. Babusar Pass and high tracks may close with early snow.",
    "Hunza": "Late April to October is best. Spring brings blossoms and autumn has clear mountain views.",
    "Skardu": "May to September is best for lakes and trekking. Winters are very cold and some roads close.",
    "Swat": "March to October is pleasant. Summer is busiest; winter is quiet and cold.",
    "Lahore": "October to March is the most comfortable. Summers are very hot; monsoon runs roughly July to September.",
    "Islamabad": "February to April and September to November are pleasant. Summer can be hot and humid.",
    "Karachi": "November to February is cooler and more comfortable. Avoid the hottest summer months if possible.",
    "Multan": "October to March is comfortable. Summers are extremely hot; check the forecast before travelling.",
    "Peshawar": "October to March is comfortable. Summers are very hot; spring can be dusty.",
}

TRAVEL_TIPS = [
    "Carry some cash because card and ATM access can be limited outside major cities.",
    "Check the weather and road conditions before leaving, especially in northern areas.",
    "Book accommodation ahead during summer holidays and long weekends.",
    "Prices in this planner are indicative; confirm transport and hotel rates before paying.",
    "Keep a copy of your CNIC, emergency contacts, and any required permits.",
    "Respect local customs, dress modestly in conservative areas, and ask before photographing people.",
    "Keep buffer time for mountain roads, landslides, and weather delays.",
]

STYLE_ALIASES = {
    "budget": "Budget-friendly",
    "budget-friendly": "Budget-friendly",
    "balanced": "Balanced",
    "family-friendly": "Family-friendly",
    "family friendly": "Family-friendly",
}

TRANSPORT_ALIASES = {
    "bus": "Bus",
    "train": "Train",
    "own car": "Own car",
    "own-car": "Own car",
    "car": "Own car",
    "undecided": "Undecided",
}


def _normalize(text: str) -> str:
    return re.sub(r"\s+", " ", str(text).casefold()).strip()


def _format_pkr(amount: float) -> str:
    return f"Rs. {round(amount):,}"


def _context_int(context: dict[str, Any], key: str, low: int, high: int) -> int | None:
    try:
        value = int(context.get(key))  # type: ignore[arg-type]
    except (TypeError, ValueError):
        return None
    return value if low <= value <= high else None


def _context_text(context: dict[str, Any], key: str) -> str:
    value = context.get(key)
    return value.strip() if isinstance(value, str) else ""


def _context_style(context: dict[str, Any]) -> str:
    value = _normalize(_context_text(context, "travel_style") or "balanced")
    return STYLE_ALIASES.get(value, "Balanced")


def _context_transport(context: dict[str, Any]) -> str:
    value = _normalize(_context_text(context, "transport") or "undecided")
    return TRANSPORT_ALIASES.get(value, "Undecided")


def _find_destination(
    message: str, destinations: list[dict[str, Any]]
) -> dict[str, Any] | None:
    for alias, name in DESTINATION_ALIASES.items():
        if re.search(rf"\b{re.escape(alias)}\b", message):
            for destination in destinations:
                if destination["name"] == name:
                    return destination
    return None


def _extract_days(message: str) -> int | None:
    match = re.search(r"(\d{1,2})\s*[- ]?\s*(?:day|night)", message)
    if match:
        days = int(match.group(1))
        return days if 1 <= days <= 14 else None
    return None


def _extract_travelers(message: str) -> int | None:
    match = re.search(
        r"(\d{1,2})\s*(?:traveler|traveller|person|people|adult|friend|member)",
        message,
    )
    if match:
        travelers = int(match.group(1))
        return travelers if 1 <= travelers <= 20 else None
    return None


def _matched_interests(message: str) -> list[str]:
    return [
        interest
        for interest, keywords in INTEREST_KEYWORDS.items()
        if any(re.search(rf"\b{re.escape(word)}\b", message) for word in keywords)
    ]


def _matched_province(message: str) -> str | None:
    for province, keywords in PROVINCE_KEYWORDS.items():
        if any(re.search(rf"\b{re.escape(word)}\b", message) for word in keywords):
            return province
    return None


def _destination_summary(destination: dict[str, Any]) -> str:
    tags = ", ".join(destination["interest_tags"])
    return (
        f"{destination['name']} ({destination['province']})\n"
        f"{destination['description']}\n"
        f"Good for: {tags}\n"
        f"Suggested trip length: {destination['min_days']}-{destination['max_days']} days\n"
        f"Indicative base cost: "
        f"{_format_pkr(destination['base_cost_per_day'])} per person per day"
    )


def _budget_reply(
    message: str,
    context: dict[str, Any],
    destination: dict[str, Any] | None,
) -> str:
    days = _extract_days(message) or _context_int(context, "days", 1, 14) or 3
    travelers = (
        _extract_travelers(message)
        or _context_int(context, "travelers", 1, 20)
        or 2
    )
    style = _context_style(context)
    transport = _context_transport(context)

    if destination is None:
        destinations = sorted(
            load_destinations(), key=lambda item: item["base_cost_per_day"]
        )
        lines = [
            "I can estimate a trip once you name a destination. "
            "Indicative base cost per person per day:"
        ]
        for item in destinations:
            lines.append(
                f"- {item['name']}: {_format_pkr(item['base_cost_per_day'])}"
            )
        lines.append(
            "Ask something like: \"Budget for 3 days in Murree for 2 travelers\"."
        )
        return "\n".join(lines)

    estimate = estimate_budget(destination, days, travelers, style, transport)
    categories = estimate["categories"]
    return (
        f"Indicative budget for {destination['name']} "
        f"({days} day(s), {travelers} traveler(s), {style}, {transport}):\n"
        f"- Transport: {_format_pkr(categories['Transport'])}\n"
        f"- Accommodation: {_format_pkr(categories['Accommodation'])}\n"
        f"- Food: {_format_pkr(categories['Food'])}\n"
        f"- Local transport: {_format_pkr(categories['Local transport'])}\n"
        f"- Activities: {_format_pkr(categories['Activities'])}\n"
        f"Estimated total: {_format_pkr(estimate['total'])}\n"
        f"Per person: {_format_pkr(estimate['per_person'])}\n"
        "Costs are indicative estimates, not live fares or quotes. "
        "Verify current prices before travel."
    )


def _best_time_reply(
    destination: dict[str, Any] | None,
) -> str:
    if destination is not None and destination["name"] in SEASON_GUIDE:
        return (
            f"Best time for {destination['name']}: "
            f"{SEASON_GUIDE[destination['name']]}"
        )
    lines = ["General timing guidance for these destinations:"]
    for name, guide in SEASON_GUIDE.items():
        lines.append(f"- {name}: {guide}")
    return "\n".join(lines)


def _duration_reply(destination: dict[str, Any] | None) -> str:
    if destination is None:
        lines = [
            "Suggested trip length by destination:"
        ]
        for item in load_destinations():
            lines.append(
                f"- {item['name']}: {item['min_days']}-{item['max_days']} days"
            )
        lines.append("Tell me which destination you are considering for more detail.")
        return "\n".join(lines)
    return (
        f"{destination['name']} works best as a "
        f"{destination['min_days']}-{destination['max_days']} day trip. "
        "Add travel days if you are coming from far away, and keep buffer time "
        "for mountain roads."
    )


def _interest_reply(interests: list[str]) -> str:
    destinations = load_destinations()
    lines = []
    for interest in interests:
        matches = [
            item["name"]
            for item in destinations
            if interest in [tag.casefold() for tag in item["interest_tags"]]
        ]
        if matches:
            lines.append(f"{interest.title()} picks: {', '.join(matches)}")
    lines.append("Ask about any destination for its cost and best season.")
    return "\n".join(lines)


def _province_reply(province: str) -> str:
    matches = [
        item for item in load_destinations() if item["province"] == province
    ]
    if not matches:
        return (
            f"I do not have curated destinations for {province} yet. "
            "Ask about Murree, Hunza, Skardu, Swat, Lahore, Islamabad, Karachi, "
            "Multan, or Peshawar."
        )
    lines = [f"Curated destinations in {province}:"]
    for item in matches:
        lines.append(
            f"- {item['name']}: {item['description']} "
            f"({item['min_days']}-{item['max_days']} days)"
        )
    return "\n".join(lines)


def _suggestions_for(
    destination: dict[str, Any] | None, interests: list[str]
) -> list[str]:
    if destination is not None:
        name = destination["name"]
        return [
            f"Budget for 3 days in {name}",
            f"Best time to visit {name}",
            f"How many days for {name}?",
            "Travel tips",
        ]
    if interests:
        interest = interests[0].title()
        return [
            f"{interest} destinations",
            "Budget for 3 days in Murree",
            "Best time to visit Hunza",
            "Travel tips",
        ]
    return list(DEFAULT_SUGGESTIONS)


def answer_question(
    message: str, context: dict[str, Any] | None = None
) -> dict[str, Any]:
    """Return a rule-based reply for a free-text travel question."""
    context = context or {}
    normalized = _normalize(message)
    if not normalized:
        raise ValueError("Message must not be blank.")

    destinations = load_destinations()
    destination = _find_destination(normalized, destinations)
    context_destination = _find_destination(
        _normalize(_context_text(context, "destination")), destinations
    )
    trip_destination = destination or context_destination
    interests = _matched_interests(normalized)
    province = _matched_province(normalized)
    suggestions = _suggestions_for(destination, interests)

    if re.search(r"\b(hi|hello|hey|salam|assalam|aoa)\b", normalized):
        return {
            "intent": "greeting",
            "reply": (
                "Hi! I am the offline Travel Assistant. I can help with "
                "Pakistan destinations, indicative budgets, trip length, best "
                "seasons, and travel tips. What would you like to know?"
            ),
            "suggestions": suggestions,
        }

    if re.search(r"\b(thanks|thank you|shukriya|jazak)\b", normalized):
        return {
            "intent": "thanks",
            "reply": "You are welcome. Ask me any other trip question whenever you like.",
            "suggestions": suggestions,
        }

    if re.search(
        r"\b(help|what can you do|who are you|how do you work|options)\b",
        normalized,
    ):
        return {
            "intent": "help",
            "reply": (
                "I am a rule-based assistant built into this planner, not an "
                "online AI service. I can:\n"
                "- Suggest destinations by interest, province, or trip length\n"
                "- Estimate indicative PKR costs using the planner's rules\n"
                "- Recommend the best season and trip duration\n"
                "- Share practical travel tips\n"
                "- Explain how to save and view plans"
            ),
            "suggestions": suggestions,
        }

    wants_budget = bool(
        re.search(
            r"\b(budget|cost|costs|price|prices|estimate|how much|rs|pkr|"
            r"expensive|affordable|cheap|spend)\b",
            normalized,
        )
    )
    wants_best_time = bool(
        re.search(
            r"\b(best time|when should|when to|weather|season|monsoon|"
            r"rain|snow|climate)\b",
            normalized,
        )
    )
    wants_duration = bool(
        re.search(
            r"\b(how many days|how long|duration|enough days|days needed)\b",
            normalized,
        )
    )
    wants_tips = bool(
        re.search(
            r"\b(tip|tips|advice|safe|safety|pack|packing|clothes|health)\b",
            normalized,
        )
    )
    wants_saved_plans = bool(
        re.search(r"\b(save|saved|my plans|bookmark)\b", normalized)
    )

    if wants_budget:
        return {
            "intent": "budget",
            "reply": _budget_reply(normalized, context, trip_destination),
            "suggestions": suggestions,
        }

    if wants_best_time:
        return {
            "intent": "best_time",
            "reply": _best_time_reply(trip_destination),
            "suggestions": suggestions,
        }

    if wants_duration:
        return {
            "intent": "duration",
            "reply": _duration_reply(trip_destination),
            "suggestions": suggestions,
        }

    if wants_saved_plans:
        return {
            "intent": "saved_plans",
            "reply": (
                "Generate a plan first, then use the Save Plan button on the "
                "results page. Saved plans appear under My Plans and are "
                "filtered to your account. You need to be signed in to save."
            ),
            "suggestions": suggestions,
        }

    if wants_tips:
        tips = "\n".join(f"- {tip}" for tip in TRAVEL_TIPS)
        return {
            "intent": "tips",
            "reply": f"Practical travel tips:\n{tips}",
            "suggestions": suggestions,
        }

    if destination is not None:
        return {
            "intent": "destination",
            "reply": _destination_summary(destination),
            "suggestions": suggestions,
        }

    if interests:
        return {
            "intent": "interests",
            "reply": _interest_reply(interests),
            "suggestions": suggestions,
        }

    if province is not None:
        return {
            "intent": "province",
            "reply": _province_reply(province),
            "suggestions": suggestions,
        }

    return {
        "intent": "fallback",
        "reply": (
            "I could not match that question. I can help with destinations, "
            "budgets, trip length, best seasons, and travel tips. Try naming a "
            "destination such as Hunza, Murree, Lahore, or Skardu."
        ),
        "suggestions": list(DEFAULT_SUGGESTIONS),
    }
