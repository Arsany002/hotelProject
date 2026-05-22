"""FastAPI entrypoint for the Hotel Concierge AI service.

Endpoints
---------
GET  /healthz            — liveness probe
POST /v1/chat            — main chat turn (called by Laravel proxy)
POST /v1/ingest          — re-run the SQL->vector ingestion pipeline
GET  /v1/stats           — vector store stats

All write/ingest endpoints require a shared bearer token. Chat also requires
the same token because we expect to be called only by the Laravel proxy.
"""
from __future__ import annotations

from typing import Any, Optional

from fastapi import Depends, FastAPI, Header, HTTPException
from pydantic import BaseModel, Field

from .agent import run_turn
from .config import get_settings
from .ingest import run_ingest
from .logging_utils import logger
from .vector_store import get_store

app = FastAPI(title="Hotel Concierge AI", version="1.0.0")

# In-memory session history. For production swap for Redis; the Laravel side
# persists the canonical transcript in `chat_messages` already.
_SESSIONS: dict[str, list[dict[str, Any]]] = {}
_MAX_HISTORY_TURNS = 12


def require_token(authorization: Optional[str] = Header(default=None),
                  x_service_token: Optional[str] = Header(default=None, alias="X-Service-Token")) -> None:
    settings = get_settings()
    expected = settings.ai_service_token
    if not expected:
        raise HTTPException(status_code=503, detail="AI_SERVICE_TOKEN not configured")
    provided = ""
    if authorization and authorization.lower().startswith("bearer "):
        provided = authorization.split(" ", 1)[1].strip()
    if not provided and x_service_token:
        provided = x_service_token.strip()
    if not provided or provided != expected:
        raise HTTPException(status_code=401, detail="Unauthorized")


class ChatRequest(BaseModel):
    session_id: str = Field(..., min_length=1, max_length=64)
    message: str = Field(..., min_length=1, max_length=4000)
    user_id: Optional[int] = None


class ChatResponse(BaseModel):
    session_id: str
    reply: str
    tool_calls: list[dict[str, Any]] = []
    citations: list[dict[str, Any]] = []


@app.get("/healthz")
def healthz() -> dict[str, Any]:
    s = get_settings()
    try:
        n = get_store().count()
    except Exception:
        n = -1
    return {
        "ok": True,
        "has_gemini_key": bool(s.gemini_api_key),
        "vector_count": n,
        "model": s.gemini_chat_model,
    }


@app.post("/v1/chat", response_model=ChatResponse, dependencies=[Depends(require_token)])
def chat(req: ChatRequest) -> ChatResponse:
    history = _SESSIONS.get(req.session_id, [])
    result = run_turn(req.message, history=history)
    # Update rolling history (capped).
    history.append({"role": "user", "content": req.message})
    history.append({"role": "assistant", "content": result["reply"]})
    _SESSIONS[req.session_id] = history[-(_MAX_HISTORY_TURNS * 2):]
    return ChatResponse(session_id=req.session_id, **result)


class IngestRequest(BaseModel):
    source: str = Field(default="laravel", pattern="^(sql|laravel)$")
    with_static: bool = True


@app.post("/v1/ingest", dependencies=[Depends(require_token)])
def ingest(req: IngestRequest) -> dict[str, Any]:
    summary = run_ingest(source=req.source, with_static=req.with_static)
    logger.info("ingest.api %s", summary)
    return summary


@app.get("/v1/stats", dependencies=[Depends(require_token)])
def stats() -> dict[str, Any]:
    return {"vector_count": get_store().count()}
