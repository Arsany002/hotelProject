"""Gemini chat agent with function calling + RAG grounding.

Flow per user turn:
  1. Embed user message, retrieve top-k passages from Chroma (RAG context).
  2. Send context + history + tools to Gemini.
  3. If the model returns function calls, execute them against Laravel and
     feed the results back. Loop up to ``max_tool_iterations`` times.
  4. Return the final natural-language reply, the list of tool calls
     executed, and the citations used.

If ``GEMINI_API_KEY`` is missing we degrade gracefully into a deterministic
"echo" agent — useful for smoke tests in CI without burning credits.
"""
from __future__ import annotations

import json
import uuid
from typing import Any, Optional

from .config import get_settings
from .laravel_client import LaravelClient
from .logging_utils import logger, scrub
from .tools_schema import tool_declarations
from .vector_store import get_store


SYSTEM_PROMPT = """You are the Hotel Concierge AI for a boutique hotel.

Your job is to help guests:
  * discover rooms and amenities,
  * check live availability and prices,
  * make and look up bookings.

Rules:
  * NEVER invent prices, dates, or availability — always use the provided tools.
  * Use `search_knowledge_base` for descriptive questions (policies, amenities).
  * Use `check_availability` + `get_price` before quoting any stay.
  * Before calling `create_booking`, confirm the room, dates, guest name, and email back to the user. Do not invent missing fields.
  * Keep replies concise, warm, and useful. Show prices in USD with totals.
  * If a tool returns ok=false, explain the failure politely and propose next steps.
  * If asked something unrelated to the hotel, gently decline.
"""


# ---------------- Tool dispatch ----------------------------------------------

class ToolDispatcher:
    def __init__(self, laravel: Optional[LaravelClient] = None) -> None:
        self.laravel = laravel or LaravelClient()
        self.calls: list[dict[str, Any]] = []
        self.citations: list[dict[str, Any]] = []

    def dispatch(self, name: str, args: dict[str, Any]) -> dict[str, Any]:
        logger.info("tool.call %s args=%s", name, scrub(args))
        try:
            if name == "search_rooms":
                result = self.laravel.search_rooms(**args)
            elif name == "check_availability":
                result = self.laravel.check_availability(**args)
            elif name == "get_price":
                result = self.laravel.get_price(**args)
            elif name == "create_booking":
                # Idempotency: stable hash over the booking-defining fields,
                # plus a per-session nonce supplied by the caller via metadata.
                key_src = json.dumps(
                    {k: args.get(k) for k in ("room_id", "guest_email", "check_in", "check_out")},
                    sort_keys=True,
                )
                idem = "ch-" + uuid.uuid5(uuid.NAMESPACE_URL, key_src).hex
                result = self.laravel.create_booking(idempotency_key=idem, **args)
            elif name == "lookup_booking":
                result = self.laravel.lookup_booking(args["reference"])
            elif name == "search_knowledge_base":
                store = get_store()
                docs = store.query(args["query"], top_k=int(args.get("top_k", 4)))
                hits = [{"id": d.id, "text": d.text, "metadata": d.metadata} for d in docs]
                for h in hits:
                    self.citations.append({"id": h["id"], "title": h["metadata"].get("title") or h["metadata"].get("topic") or h["id"]})
                result = {"ok": True, "data": {"hits": hits}}
            else:
                result = {"ok": False, "error": f"unknown tool: {name}"}
        except Exception as e:
            logger.exception("tool.error %s", name)
            result = {"ok": False, "error": f"{type(e).__name__}: {e}"}

        self.calls.append({"name": name, "args": scrub(args), "ok": bool(result.get("ok"))})
        return result


# ---------------- Gemini wrapper --------------------------------------------

def _rag_preamble(message: str, *, top_k: int = 4) -> tuple[str, list[dict[str, Any]]]:
    """Pre-fetch a small RAG context for grounding even before the model calls
    the knowledge_base tool. Cheap and meaningfully improves first-turn answers."""
    try:
        store = get_store()
        docs = store.query(message, top_k=top_k)
    except Exception as e:
        logger.warning("rag.preamble_failed: %s", e)
        return "", []
    if not docs:
        return "", []
    lines = ["Relevant hotel knowledge (use as background, cite if you rely on it):"]
    citations: list[dict[str, Any]] = []
    for d in docs:
        lines.append(f"- [{d.id}] {d.text}")
        citations.append({"id": d.id, "title": d.metadata.get("title") or d.metadata.get("topic") or d.id})
    return "\n".join(lines), citations


def _offline_reply(message: str, dispatcher: ToolDispatcher) -> str:
    """Fallback when no Gemini key is configured. Provides a minimal but
    useful answer using only the RAG store + simple keyword routing."""
    lower = message.lower()
    if any(k in lower for k in ("room", "suite", "single", "double", "deluxe", "price", "rate", "cost")):
        result = dispatcher.dispatch("search_rooms", {"limit": 5})
        rooms = result.get("data", {}).get("rooms", [])
        if not rooms:
            return "I'm temporarily offline and couldn't reach the room catalogue. Please try again later."
        lines = ["Here are some rooms (offline mode — no Gemini key configured):"]
        for r in rooms:
            lines.append(f"  • {r['room_title']} ({r['room_type']}, up to {r['capacity']} guests) — {r['price']} {r['currency']}/night")
        return "\n".join(lines)
    # Otherwise fall back to KB
    rag_text, _ = _rag_preamble(message, top_k=3)
    return rag_text or "I'm running without a Gemini API key, so my responses are limited. Try asking about rooms or prices."


def run_turn(user_message: str, *, history: Optional[list[dict[str, Any]]] = None) -> dict[str, Any]:
    """Run one conversational turn. Returns dict with `reply`, `tool_calls`, `citations`."""
    settings = get_settings()
    dispatcher = ToolDispatcher()
    rag_text, rag_citations = _rag_preamble(user_message)
    dispatcher.citations.extend(rag_citations)

    if not settings.gemini_api_key:
        reply = _offline_reply(user_message, dispatcher)
        return {"reply": reply, "tool_calls": dispatcher.calls, "citations": dispatcher.citations}

    from google import genai  # type: ignore
    from google.genai import types as gtypes  # type: ignore

    client = genai.Client(api_key=settings.gemini_api_key)
    tools = [gtypes.Tool(function_declarations=tool_declarations())]
    config = gtypes.GenerateContentConfig(
        system_instruction=SYSTEM_PROMPT + ("\n\n" + rag_text if rag_text else ""),
        tools=tools,
        temperature=0.3,
    )

    # Build contents from history (already a list of {role, text}) + new user msg
    contents: list[Any] = []
    for h in history or []:
        role = "user" if h.get("role") == "user" else "model"
        contents.append(gtypes.Content(role=role, parts=[gtypes.Part(text=h.get("content", ""))]))
    contents.append(gtypes.Content(role="user", parts=[gtypes.Part(text=user_message)]))

    final_text = ""
    for iteration in range(settings.max_tool_iterations):
        resp = client.models.generate_content(
            model=settings.gemini_chat_model,
            contents=contents,
            config=config,
        )
        cand = (resp.candidates or [None])[0]
        if cand is None:
            final_text = "(no response from model)"
            break
        parts = cand.content.parts if cand.content and cand.content.parts else []
        fcs = [p.function_call for p in parts if getattr(p, "function_call", None)]
        if not fcs:
            # Pure text response.
            final_text = resp.text or "".join(getattr(p, "text", "") or "" for p in parts)
            break

        # Append the model's tool-call turn.
        contents.append(cand.content)

        # Execute every function call in the turn and append their responses.
        response_parts: list[Any] = []
        for fc in fcs:
            args = dict(fc.args or {})
            result = dispatcher.dispatch(fc.name, args)
            response_parts.append(
                gtypes.Part.from_function_response(name=fc.name, response=result)
            )
        contents.append(gtypes.Content(role="user", parts=response_parts))
    else:
        final_text = "Sorry — I couldn't complete that request after several tool calls. Please try rephrasing."

    return {
        "reply": final_text.strip() or "(empty reply)",
        "tool_calls": dispatcher.calls,
        "citations": dispatcher.citations,
    }
