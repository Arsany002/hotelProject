"""HTTP client for the Laravel back-end.

Tool calls from Gemini are dispatched here — this module is the *only* place
that talks to the booking system, which makes the security boundary explicit.
"""
from __future__ import annotations

from typing import Any, Optional

import httpx

from .config import get_settings
from .logging_utils import logger, scrub


class LaravelClient:
    def __init__(self, base_url: Optional[str] = None, token: Optional[str] = None) -> None:
        s = get_settings()
        self.base_url = (base_url or s.laravel_base_url).rstrip("/")
        self.token = token or s.ai_service_token
        self._timeout = s.request_timeout_seconds

    def _headers(self, idempotency_key: Optional[str] = None) -> dict[str, str]:
        h = {
            "Authorization": f"Bearer {self.token}",
            "Accept": "application/json",
            "Content-Type": "application/json",
        }
        if idempotency_key:
            h["Idempotency-Key"] = idempotency_key
        return h

    def _post(self, path: str, json: dict, idempotency_key: Optional[str] = None) -> dict:
        url = f"{self.base_url}{path}"
        logger.info("laravel.call POST %s %s", path, scrub(json))
        with httpx.Client(timeout=self._timeout) as client:
            r = client.post(url, headers=self._headers(idempotency_key), json=json)
        return self._handle(r)

    def _get(self, path: str) -> dict:
        url = f"{self.base_url}{path}"
        logger.info("laravel.call GET %s", path)
        with httpx.Client(timeout=self._timeout) as client:
            r = client.get(url, headers=self._headers())
        return self._handle(r)

    def _handle(self, r: httpx.Response) -> dict:
        try:
            data = r.json()
        except Exception:
            data = {"ok": False, "error": f"non-json response (status {r.status_code})", "body": r.text[:500]}
        if r.status_code >= 500:
            return {"ok": False, "error": f"upstream {r.status_code}", "detail": data}
        return data

    # ---- Tool wrappers -----------------------------------------------------

    def search_rooms(self, **kwargs: Any) -> dict:
        return self._post("/api/ai/tools/search-rooms", kwargs)

    def check_availability(self, **kwargs: Any) -> dict:
        return self._post("/api/ai/tools/availability", kwargs)

    def get_price(self, **kwargs: Any) -> dict:
        return self._post("/api/ai/tools/price", kwargs)

    def create_booking(self, *, idempotency_key: str, **kwargs: Any) -> dict:
        return self._post("/api/ai/tools/bookings", kwargs, idempotency_key=idempotency_key)

    def lookup_booking(self, reference: str) -> dict:
        return self._get(f"/api/ai/tools/bookings/{reference}")
