"""SQLite persistence for locally saved trip plans."""

import json
import os
import sqlite3
import tempfile
from contextlib import contextmanager
from datetime import datetime
from pathlib import Path
from typing import Any, Iterator


def _default_database_path() -> Path:
    if os.name == "nt":
        data_directory = os.environ.get("LOCALAPPDATA")
        base_directory = (
            Path(data_directory)
            if data_directory
            else Path.home() / "AppData" / "Local"
        )
    else:
        data_directory = os.environ.get("XDG_DATA_HOME")
        base_directory = (
            Path(data_directory)
            if data_directory
            else Path.home() / ".local" / "share"
        )
    return base_directory / "AI Smart Travel Planner" / "travel_planner.db"


_configured_database_path = os.environ.get("TRAVEL_PLANS_DB_PATH")
DATABASE_FILE = (
    Path(_configured_database_path).expanduser()
    if _configured_database_path
    else _default_database_path()
)
LEGACY_DATABASE_FILE = Path(__file__).resolve().parents[1] / "travel_planner.db"


def _migrate_legacy_database() -> None:
    if (
        DATABASE_FILE.resolve() == LEGACY_DATABASE_FILE.resolve()
        or DATABASE_FILE.exists()
        or not LEGACY_DATABASE_FILE.is_file()
    ):
        return

    DATABASE_FILE.parent.mkdir(parents=True, exist_ok=True)
    temporary_file = tempfile.NamedTemporaryFile(
        prefix=f".{DATABASE_FILE.name}.",
        suffix=".migration",
        dir=DATABASE_FILE.parent,
        delete=False,
    )
    temporary_path = Path(temporary_file.name)
    temporary_file.close()

    try:
        source = sqlite3.connect(LEGACY_DATABASE_FILE)
        destination = sqlite3.connect(temporary_path)
        try:
            source.backup(destination)
            integrity = destination.execute("PRAGMA integrity_check").fetchone()
            if integrity is None or integrity[0] != "ok":
                raise sqlite3.DatabaseError("Legacy plans database failed integrity check.")
        finally:
            destination.close()
            source.close()

        try:
            os.link(temporary_path, DATABASE_FILE)
        except FileExistsError:
            pass
    finally:
        temporary_path.unlink(missing_ok=True)


@contextmanager
def _connect() -> Iterator[sqlite3.Connection]:
    connection = sqlite3.connect(DATABASE_FILE)
    connection.row_factory = sqlite3.Row
    try:
        with connection:
            yield connection
    finally:
        connection.close()


def initialize_database() -> None:
    """Create the saved-plans table if it does not already exist."""
    _migrate_legacy_database()
    DATABASE_FILE.parent.mkdir(parents=True, exist_ok=True)
    with _connect() as connection:
        connection.execute(
            """
            CREATE TABLE IF NOT EXISTS plans (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                title TEXT NOT NULL,
                destination TEXT NOT NULL,
                days INTEGER NOT NULL,
                estimated_total INTEGER NOT NULL,
                payload TEXT NOT NULL,
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL
            )
            """
        )


def save_plan(title: str, plan: dict[str, Any]) -> int:
    """Persist a generated plan and return its database ID."""
    now = datetime.now().astimezone().isoformat(timespec="seconds")
    with _connect() as connection:
        cursor = connection.execute(
            """
            INSERT INTO plans
                (title, destination, days, estimated_total, payload, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?)
            """,
            (
                title.strip(),
                plan["destination"]["name"],
                plan["days"],
                plan["budget"]["total"],
                json.dumps(plan, ensure_ascii=False),
                now,
                now,
            ),
        )
        return int(cursor.lastrowid)


def list_plans() -> list[dict[str, Any]]:
    """Return saved-plan summaries newest first."""
    with _connect() as connection:
        rows = connection.execute(
            """
            SELECT id, title, destination, days, estimated_total, created_at
            FROM plans ORDER BY updated_at DESC, id DESC
            """
        ).fetchall()
    return [dict(row) for row in rows]


def get_plan(plan_id: int) -> dict[str, Any] | None:
    """Load the complete saved plan, or return None if it no longer exists."""
    with _connect() as connection:
        row = connection.execute(
            "SELECT id, title, payload FROM plans WHERE id = ?", (plan_id,)
        ).fetchone()
    if row is None:
        return None
    return {
        "id": row["id"],
        "title": row["title"],
        "plan": json.loads(row["payload"]),
    }


def update_plan(plan_id: int, title: str, plan: dict[str, Any]) -> bool:
    """Update an existing saved plan and report whether it still existed."""
    now = datetime.now().astimezone().isoformat(timespec="seconds")
    with _connect() as connection:
        cursor = connection.execute(
            """
            UPDATE plans
            SET title = ?, destination = ?, days = ?, estimated_total = ?,
                payload = ?, updated_at = ?
            WHERE id = ?
            """,
            (
                title.strip(),
                plan["destination"]["name"],
                plan["days"],
                plan["budget"]["total"],
                json.dumps(plan, ensure_ascii=False),
                now,
                plan_id,
            ),
        )
        return cursor.rowcount == 1


def delete_plan(plan_id: int) -> bool:
    """Delete one plan and report whether it existed."""
    with _connect() as connection:
        cursor = connection.execute("DELETE FROM plans WHERE id = ?", (plan_id,))
        return cursor.rowcount == 1
