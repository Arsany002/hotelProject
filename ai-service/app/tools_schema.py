"""Function/tool declarations exposed to Gemini.

Each tool corresponds to a Laravel endpoint and is wired in ``agent.py``.
Keeping the JSON schema here in one place makes it easy to audit what the
model is allowed to do.
"""
from __future__ import annotations

from typing import Any


def tool_declarations() -> list[dict[str, Any]]:
    return [
        {
            "name": "search_rooms",
            "description": (
                "Search the hotel's room catalogue. Use this when the guest "
                "asks about what rooms exist, filtered by type/price/capacity. "
                "Returns room metadata including the current nightly rate."
            ),
            "parameters": {
                "type": "object",
                "properties": {
                    "query":        {"type": "string",  "description": "Free-text keywords, e.g. 'sea view balcony'."},
                    "room_type":    {"type": "string",  "enum": ["single", "double", "suite", "deluxe"]},
                    "max_price":    {"type": "number",  "description": "Max nightly rate in USD."},
                    "min_capacity": {"type": "integer", "description": "Minimum number of guests the room must fit."},
                    "limit":        {"type": "integer", "minimum": 1, "maximum": 20},
                },
            },
        },
        {
            "name": "check_availability",
            "description": (
                "Check live availability for the given date range. Always "
                "call this before quoting whether a room is bookable."
            ),
            "parameters": {
                "type": "object",
                "required": ["check_in", "check_out"],
                "properties": {
                    "check_in":  {"type": "string", "description": "ISO date YYYY-MM-DD"},
                    "check_out": {"type": "string", "description": "ISO date YYYY-MM-DD (exclusive)"},
                    "guests":    {"type": "integer", "minimum": 1, "maximum": 10},
                    "room_type": {"type": "string", "enum": ["single", "double", "suite", "deluxe"]},
                    "max_price": {"type": "number"},
                },
            },
        },
        {
            "name": "get_price",
            "description": "Get the authoritative price for a specific room and stay length.",
            "parameters": {
                "type": "object",
                "required": ["room_id", "check_in", "check_out"],
                "properties": {
                    "room_id":   {"type": "integer"},
                    "check_in":  {"type": "string"},
                    "check_out": {"type": "string"},
                },
            },
        },
        {
            "name": "create_booking",
            "description": (
                "Create a confirmed booking for a guest. Only call this AFTER "
                "the guest has explicitly confirmed the room, dates, and "
                "provided their name and email. The booking is idempotent — "
                "calling it twice with the same data returns the same booking."
            ),
            "parameters": {
                "type": "object",
                "required": ["room_id", "guest_name", "guest_email", "check_in", "check_out"],
                "properties": {
                    "room_id":     {"type": "integer"},
                    "guest_name":  {"type": "string"},
                    "guest_email": {"type": "string"},
                    "guest_phone": {"type": "string"},
                    "check_in":    {"type": "string"},
                    "check_out":   {"type": "string"},
                    "guests":      {"type": "integer", "minimum": 1, "maximum": 10},
                },
            },
        },
        {
            "name": "lookup_booking",
            "description": "Fetch an existing booking by its reference UUID.",
            "parameters": {
                "type": "object",
                "required": ["reference"],
                "properties": {
                    "reference": {"type": "string"},
                },
            },
        },
        {
            "name": "search_knowledge_base",
            "description": (
                "Retrieve descriptive hotel knowledge (policies, amenities, "
                "room features) via semantic search. Use this for "
                "non-numeric questions like 'what time is breakfast?' or "
                "'is the hotel pet friendly?'."
            ),
            "parameters": {
                "type": "object",
                "required": ["query"],
                "properties": {
                    "query": {"type": "string"},
                    "top_k": {"type": "integer", "minimum": 1, "maximum": 8},
                },
            },
        },
    ]
