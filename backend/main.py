"""Streamlit entry point for the AI Smart Travel Planner MVP."""

import sqlite3
import sys
from datetime import date
from pathlib import Path
from typing import Any

import streamlit as st

BACKEND_DIR = Path(__file__).resolve().parent
PROJECT_DIR = BACKEND_DIR.parent
if str(BACKEND_DIR) not in sys.path:
    sys.path.insert(0, str(BACKEND_DIR))

from modules.database import (  # noqa: E402
    delete_plan,
    get_plan,
    initialize_database,
    list_plans,
    save_plan,
    update_plan,
)
from modules.planner import generate_trip_plan  # noqa: E402
from modules.recommender import load_destinations  # noqa: E402


st.set_page_config(
    page_title="AI Smart Travel Planner",
    page_icon="✈️",
    layout="wide",
    initial_sidebar_state="expanded",
)

STYLE_FILE = PROJECT_DIR / "frontend" / "assets" / "style.css"
if STYLE_FILE.exists():
    st.markdown(f"<style>{STYLE_FILE.read_text(encoding='utf-8')}</style>", unsafe_allow_html=True)

try:
    initialize_database()
    DESTINATIONS = load_destinations()
except (OSError, sqlite3.Error, ValueError) as error:
    st.error(f"The local app data could not be loaded: {error}")
    st.stop()

DESTINATION_OPTIONS = ["Any destination"] + [
    destination["name"] for destination in DESTINATIONS
]
INTEREST_OPTIONS = [
    "nature",
    "history",
    "food",
    "family",
    "adventure",
    "city sightseeing",
]
TRAVEL_STYLE_OPTIONS = ["Budget-friendly", "Balanced", "Family-friendly"]
TRANSPORT_OPTIONS = ["Bus", "Train", "Own car", "Undecided"]


def format_pkr(amount: int) -> str:
    return f"Rs. {amount:,.0f}"


def show_plan(plan: dict[str, Any]) -> None:
    destination = plan["destination"]
    budget = plan["budget"]
    st.subheader("Your trip overview")
    st.write(f"Suggested destination: **{destination['name']}**, {destination['province']}")
    st.caption(
        f"{plan['days']} days · {plan['travelers']} traveler(s) · "
        f"{plan['travel_style']} · Interests: {', '.join(plan['interests']) or 'Any'}"
    )

    total_col, person_col, status_col = st.columns(3)
    total_col.metric("Estimated total", format_pkr(budget["total"]))
    person_col.metric("Estimated per person", format_pkr(budget["per_person"]))
    remaining = plan["budget_remaining"]
    if remaining >= 0:
        status_col.metric("Budget status", f"{format_pkr(remaining)} remaining")
    else:
        status_col.metric("Budget status", f"{format_pkr(abs(remaining))} over budget")

    itinerary_column, budget_column = st.columns([1.2, 0.8])
    with itinerary_column:
        st.markdown("#### Day-wise itinerary")
        for day in plan["itinerary"]:
            with st.container(border=True):
                st.markdown(f"**{day['day']}**")
                st.write(f"☀️ Morning — {day['morning']}")
                st.write(f"🌤️ Afternoon — {day['afternoon']}")
                st.write(f"🌙 Evening — {day['evening']}")
    with budget_column:
        st.markdown("#### Indicative cost breakdown")
        for category, amount in budget["categories"].items():
            st.write(f"**{category}:** {format_pkr(amount)}")
        st.divider()
        st.write(f"**Estimated total: {format_pkr(budget['total'])}**")
        st.caption(
            "Costs are illustrative planning estimates, not live fares or quotes. "
            "Confirm current transport, accommodation, and activity prices."
        )

    with st.expander("Other suggested destinations"):
        for alternative in plan["recommendations"][1:]:
            st.write(
                f"**{alternative['name']}** · {alternative['province']} — "
                f"{alternative['description']}"
            )


def plan_trip_page() -> None:
    st.title("Plan a trip")
    st.caption("Build a practical Pakistan trip plan around your interests and PKR budget.")
    editing_id = st.session_state.get("editing_plan_id")
    if editing_id:
        st.info("Editing a saved plan. Change the details and choose **Update saved plan**.")
        if st.button("Stop editing"):
            st.session_state.pop("editing_plan_id", None)
            st.session_state.pop("generated_plan", None)
            st.rerun()

    with st.form("trip_form"):
        left, right = st.columns(2)
        with left:
            destination = st.selectbox("Preferred destination", DESTINATION_OPTIONS, key="destination")
            days = st.number_input(
                "Trip duration (days)", min_value=1, max_value=14, step=1, key="days"
            )
            travelers = st.number_input(
                "Number of travelers", min_value=1, max_value=20, step=1, key="travelers"
            )
            start_date = st.date_input("Planned start date", key="start_date")
        with right:
            budget_pkr = st.number_input(
                "Total budget (PKR)",
                min_value=1,
                max_value=10_000_000,
                step=1_000,
                key="budget_pkr",
            )
            interests = st.multiselect(
                "Interests",
                INTEREST_OPTIONS,
                default=["nature"],
                key="interests",
            )
            travel_style = st.selectbox(
                "Travel style", TRAVEL_STYLE_OPTIONS, key="travel_style"
            )
            transport = st.selectbox(
                "Transport preference (estimate assumption)",
                TRANSPORT_OPTIONS,
                key="transport",
            )
            title = st.text_input("Plan title (for saving)", key="plan_title")

        submitted = st.form_submit_button(
            "Update saved plan" if editing_id else "Generate My Trip Plan",
            type="primary",
            use_container_width=True,
        )

    if submitted:
        if start_date < date.today():
            st.error("Please choose today or a future date.")
        else:
            try:
                generated = generate_trip_plan(
                    days=int(days),
                    travelers=int(travelers),
                    budget_pkr=int(budget_pkr),
                    interests=interests,
                    travel_style=travel_style,
                    transport=transport,
                    preferred_destination=destination,
                )
                generated["start_date"] = start_date.isoformat()
                st.session_state["generated_plan"] = generated
                st.session_state["generated_plan_saved"] = False
                if editing_id:
                    plan_title = title.strip() or f"Trip to {generated['destination']['name']}"
                    if update_plan(editing_id, plan_title, generated):
                        st.success("Saved plan updated.")
                    else:
                        st.error("This saved plan no longer exists. Save it as a new plan instead.")
                else:
                    st.success("Your trip plan is ready.")
            except ValueError as error:
                st.error(str(error))
            except sqlite3.Error as error:
                st.error(f"The plan could not be saved to the local database: {error}")

    generated_plan = st.session_state.get("generated_plan")
    if generated_plan:
        st.divider()
        show_plan(generated_plan)
        if st.session_state.get("generated_plan_saved"):
            st.success("This plan is saved in My Plans.")
        elif not st.session_state.get("editing_plan_id"):
            current_title = st.session_state.get("plan_title", "").strip()
            if st.button("Save Plan", type="primary"):
                try:
                    plan_title = current_title or f"Trip to {generated_plan['destination']['name']}"
                    saved_id = save_plan(plan_title, generated_plan)
                    st.session_state["generated_plan_saved"] = True
                    st.success(f"Plan saved successfully (ID {saved_id}). Open **My Plans** to manage it.")
                except sqlite3.Error as error:
                    st.error(f"The plan could not be saved: {error}")


def destinations_page() -> None:
    st.title("Destinations")
    st.caption("Browse the small curated Pakistan dataset included with this offline prototype.")
    selected_interests = st.multiselect(
        "Filter by interests", INTEREST_OPTIONS, key="destination_filter"
    )
    matching = [
        destination
        for destination in DESTINATIONS
        if not selected_interests
        or set(selected_interests).intersection(destination["interest_tags"])
    ]
    columns = st.columns(2)
    for index, destination in enumerate(matching):
        with columns[index % 2]:
            with st.container(border=True):
                st.subheader(destination["name"])
                st.caption(
                    f"{destination['province']} · "
                    f"{destination['min_days']}–{destination['max_days']} suggested days · "
                    f"{destination['budget_tier'].title()} tier"
                )
                st.write(destination["description"])
                st.write("**Interests:** " + ", ".join(destination["interest_tags"]))
                if st.button(
                    "Use this destination",
                    key=f"use_destination_{destination['name']}",
                ):
                    st.session_state["destination"] = destination["name"]
                    st.session_state.pop("generated_plan", None)
                    st.session_state.pop("generated_plan_saved", None)
                    st.session_state["navigation"] = "Plan a Trip"
                    st.rerun()
    if not matching:
        st.info("No destinations match those interests. Try removing a filter.")


def my_plans_page() -> None:
    st.title("My Plans")
    notice = st.session_state.pop("plan_notice", None)
    if notice:
        st.success(notice)
    try:
        plans = list_plans()
    except sqlite3.Error as error:
        st.error(f"Saved plans could not be loaded: {error}")
        return
    if not plans:
        st.info("No saved trips yet. Create your first plan.")
        if st.button("Create a trip plan", type="primary"):
            st.session_state["navigation"] = "Plan a Trip"
            st.rerun()
        return

    for saved in plans:
        with st.container(border=True):
            title_column, details_column, action_column = st.columns([1.3, 1.4, 1.3])
            title_column.write(saved["title"])
            details_column.write(
                f"{saved['destination']} · {saved['days']} days · "
                f"{format_pkr(saved['estimated_total'])}"
            )
            details_column.caption(f"Created: {saved['created_at']}")
            with action_column:
                open_col, edit_col, delete_col = st.columns(3)
                if open_col.button("Open", key=f"open_{saved['id']}"):
                    try:
                        opened = get_plan(saved["id"])
                        if opened:
                            st.session_state["opened_saved_plan"] = opened
                        else:
                            st.warning("That plan has already been removed.")
                    except (sqlite3.Error, ValueError) as error:
                        st.error(f"The saved plan could not be opened: {error}")
                if edit_col.button("Edit", key=f"edit_{saved['id']}"):
                    try:
                        opened = get_plan(saved["id"])
                        if opened:
                            payload = opened["plan"]
                            st.session_state.update(
                                {
                                    "editing_plan_id": saved["id"],
                                    "generated_plan": payload,
                                    "destination": payload["destination"]["name"],
                                    "days": payload["days"],
                                    "travelers": payload["travelers"],
                                    "budget_pkr": payload["budget_pkr"],
                                    "interests": payload["interests"],
                                    "travel_style": payload["travel_style"],
                                    "transport": payload["transport"],
                                    "plan_title": opened["title"],
                                    "start_date": date.fromisoformat(
                                        payload.get("start_date", date.today().isoformat())
                                    ),
                                    "navigation": "Plan a Trip",
                                }
                            )
                            st.rerun()
                        st.warning("That plan has already been removed.")
                    except (sqlite3.Error, ValueError, KeyError) as error:
                        st.error(f"The saved plan could not be edited: {error}")
                if delete_col.button("Delete", key=f"delete_{saved['id']}"):
                    st.session_state["confirm_delete_id"] = saved["id"]

            if st.session_state.get("confirm_delete_id") == saved["id"]:
                st.warning(f"Permanently delete **{saved['title']}**?")
                confirm_col, cancel_col = st.columns(2)
                if confirm_col.button("Confirm delete", key=f"confirm_{saved['id']}"):
                    try:
                        if delete_plan(saved["id"]):
                            st.session_state.pop("confirm_delete_id", None)
                            st.session_state["plan_notice"] = "Plan deleted."
                            st.rerun()
                        st.warning("That plan has already been removed.")
                    except sqlite3.Error as error:
                        st.error(f"The plan could not be deleted: {error}")
                if cancel_col.button("Cancel", key=f"cancel_{saved['id']}"):
                    st.session_state.pop("confirm_delete_id", None)
                    st.rerun()

    opened_plan = st.session_state.get("opened_saved_plan")
    if opened_plan:
        st.divider()
        st.subheader(opened_plan["title"])
        show_plan(opened_plan["plan"])


def about_page() -> None:
    st.title("About and disclaimer")
    st.write(
        "AI Smart Travel Planner is a university prototype demonstrating a local, "
        "rule-based multi-agent planning workflow. A coordinator combines destination "
        "recommendation, budget estimation, and itinerary-building modules."
    )
    st.write(
        "The MVP uses curated local destination data and SQLite. No paid service, "
        "live fare, booking inventory, weather API, map API, or external LLM is required."
    )
    st.warning(
        "This app does not book tickets or hotels, accept payments, guarantee safety, "
        "or provide live prices. Destination information and cost estimates may be "
        "approximate or outdated. Confirm fares, accommodation, weather, and local "
        "advisories before travel."
    )
    st.markdown("#### Prototype boundaries")
    st.write(
        "Saved plans are stored locally on this computer. This student MVP is intended "
        "for a single-user demonstration; user accounts, live APIs, and external AI chat "
        "are optional future enhancements, not implemented services."
    )


with st.sidebar:
    st.title("✈️ AI Smart Travel Planner")
    st.caption("Affordable · Pakistan-focused · Local-first")
    page = st.radio(
        "Navigation",
        ["Plan a Trip", "Destinations", "My Plans", "About / Disclaimer"],
        key="navigation",
    )
    st.divider()
    st.caption("Indicative estimates only · No booking or live prices")

if page == "Plan a Trip":
    plan_trip_page()
elif page == "Destinations":
    destinations_page()
elif page == "My Plans":
    my_plans_page()
else:
    about_page()
