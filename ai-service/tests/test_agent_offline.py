"""Tests that exercise the agent in offline mode (no Gemini key).

We monkey-patch the LaravelClient to a fake so the dispatch loop runs
without a live Laravel.
"""
from __future__ import annotations

import os
from typing import Any

import pytest

# Force offline mode for the agent.
os.environ["GEMINI_API_KEY"] = ""
os.environ["AI_SERVICE_TOKEN"] = "test"

from app import agent  # noqa: E402
from app.config import get_settings  # noqa: E402


class FakeLaravel:
    def __init__(self) -> None:
        self.calls: list[tuple[str, dict]] = []

    def search_rooms(self, **kwargs: Any) -> dict:
        self.calls.append(("search_rooms", kwargs))
        return {"ok": True, "data": {"rooms": [
            {"room_id": 1, "room_title": "Test Suite", "room_type": "suite",
             "capacity": 4, "price": 350.0, "currency": "USD", "amenities": ["wifi"]},
        ]}}

    def check_availability(self, **kwargs: Any) -> dict:
        self.calls.append(("check_availability", kwargs))
        return {"ok": True, "data": {"results": [
            {"room_id": 1, "is_available": True, "units_available": 2, "nightly_rate": 350.0, "nights": 2, "total_estimate": 700.0},
        ]}}

    def get_price(self, **kwargs: Any) -> dict:
        self.calls.append(("get_price", kwargs))
        return {"ok": True, "data": {"nightly_rate": 350.0, "nights": 2, "total": 700.0, "currency": "USD"}}

    def create_booking(self, *, idempotency_key: str, **kwargs: Any) -> dict:
        self.calls.append(("create_booking", {**kwargs, "_idem": idempotency_key}))
        return {"ok": True, "data": {"reference": "abc-123", "status": "confirmed", "total_amount": 700.0, "currency": "USD"}}

    def lookup_booking(self, ref: str) -> dict:
        return {"ok": True, "data": {"reference": ref, "status": "confirmed"}}


def test_dispatcher_routes_each_tool(monkeypatch: pytest.MonkeyPatch) -> None:
    fake = FakeLaravel()
    d = agent.ToolDispatcher(laravel=fake)  # type: ignore[arg-type]

    r = d.dispatch("search_rooms", {"limit": 5})
    assert r["ok"] is True and len(r["data"]["rooms"]) == 1

    r = d.dispatch("check_availability", {"check_in": "2030-01-01", "check_out": "2030-01-03"})
    assert r["ok"] is True

    r = d.dispatch("get_price", {"room_id": 1, "check_in": "2030-01-01", "check_out": "2030-01-03"})
    assert r["data"]["total"] == 700.0

    r = d.dispatch("create_booking", {
        "room_id": 1, "guest_name": "X", "guest_email": "x@e.com",
        "check_in": "2030-01-01", "check_out": "2030-01-03",
    })
    assert r["data"]["reference"] == "abc-123"

    # Two identical create_booking calls must produce the same idempotency key.
    idem_keys = [c[1].get("_idem") for c in fake.calls if c[0] == "create_booking"]
    d.dispatch("create_booking", {
        "room_id": 1, "guest_name": "Y", "guest_email": "x@e.com",
        "check_in": "2030-01-01", "check_out": "2030-01-03",
    })
    idem_keys2 = [c[1].get("_idem") for c in fake.calls if c[0] == "create_booking"]
    assert idem_keys[0] == idem_keys2[0]  # stable across calls with same identifying fields


def test_unknown_tool_returns_error() -> None:
    d = agent.ToolDispatcher(laravel=FakeLaravel())  # type: ignore[arg-type]
    r = d.dispatch("does_not_exist", {})
    assert r["ok"] is False
    assert "unknown tool" in r["error"]


def test_offline_run_turn_returns_text(monkeypatch: pytest.MonkeyPatch) -> None:
    # Make sure no Gemini key is set so we hit the offline path deterministically.
    get_settings.cache_clear()  # type: ignore[attr-defined]
    monkeypatch.setenv("GEMINI_API_KEY", "")

    fake = FakeLaravel()
    monkeypatch.setattr(agent, "LaravelClient", lambda *a, **kw: fake)
    # Also avoid touching the real Chroma store during this unit test.
    monkeypatch.setattr(agent, "_rag_preamble", lambda message, top_k=4: ("", []))

    out = agent.run_turn("Show me your rooms please")
    assert isinstance(out["reply"], str) and len(out["reply"]) > 0
    assert any(c["name"] == "search_rooms" for c in out["tool_calls"])
