"""Runtime configuration for the AI microservice.

All secrets are read from environment variables. Nothing here ever ends up in
git: see .env.example at the repo root for the variable names.
"""
from __future__ import annotations

from functools import lru_cache
from typing import Optional

from pydantic_settings import BaseSettings, SettingsConfigDict


class Settings(BaseSettings):
    # ---- Gemini ---------------------------------------------------------
    # The only mandatory secret. We use the same key for chat + embeddings.
    gemini_api_key: str = ""
    gemini_chat_model: str = "gemini-2.5-flash"
    gemini_embedding_model: str = "text-embedding-004"

    # ---- Vector DB ------------------------------------------------------
    chroma_persist_dir: str = "/data/chroma"
    chroma_collection: str = "hotel_kb"

    # ---- Laravel back-end (tool execution target) ----------------------
    laravel_base_url: str = "http://host.docker.internal:8000"
    # Shared bearer token that authenticates this service when it calls
    # Laravel's /api/ai/tools/* endpoints. Same value must be set in Laravel
    # as AI_SERVICE_TOKEN.
    ai_service_token: str = ""

    # ---- Direct SQL access (for SQL->vector ingestion) -----------------
    # Optional: if set, the ingestion CLI reads rooms directly from MySQL.
    # If empty the CLI falls back to fetching rooms via Laravel's tools API.
    db_url: Optional[str] = None  # e.g. mysql+pymysql://root:@127.0.0.1:3306/hotel

    # ---- Service hardening ---------------------------------------------
    service_bind_host: str = "0.0.0.0"
    service_bind_port: int = 8001
    # Bearer token that the Laravel chat proxy must present to talk to us.
    # We deliberately reuse `ai_service_token` for both directions so there is
    # one secret to rotate.
    request_timeout_seconds: int = 30
    max_tool_iterations: int = 6  # safety stop for tool-call loops

    model_config = SettingsConfigDict(
        env_file=".env",
        env_file_encoding="utf-8",
        extra="ignore",
        case_sensitive=False,
    )


@lru_cache(maxsize=1)
def get_settings() -> Settings:
    return Settings()
