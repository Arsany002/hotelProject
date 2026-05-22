"""Structured logging helpers with PII masking.

We never log raw emails, phone numbers, or payment tokens — they are reduced
to a short fingerprint before being written. Mirrors the Laravel
``App\\Support\\Pii`` helper so both halves of the system behave identically.
"""
from __future__ import annotations

import logging
import re
import sys
from typing import Any

logger = logging.getLogger("ai-service")
if not logger.handlers:
    h = logging.StreamHandler(sys.stdout)
    h.setFormatter(logging.Formatter("%(asctime)s %(levelname)s %(name)s :: %(message)s"))
    logger.addHandler(h)
    logger.setLevel(logging.INFO)


_EMAIL_RE = re.compile(r"[\w.+-]+@[\w-]+\.[\w.-]+")
_PHONE_RE = re.compile(r"(?<!\w)(\+?\d[\d\s().-]{7,}\d)(?!\w)")
_SENSITIVE_KEYS = {"password", "token", "cvv", "card_number", "pan", "payment_token"}


def _mask_email(email: str) -> str:
    try:
        local, domain = email.split("@", 1)
    except ValueError:
        return mask_generic(email)
    if len(local) <= 2:
        return "*" * len(local) + "@" + domain
    return local[0] + "*" * (len(local) - 2) + local[-1] + "@" + domain


def _mask_phone(phone: str) -> str:
    digits = re.sub(r"\D", "", phone)
    if len(digits) <= 4:
        return "*" * len(digits)
    return "*" * (len(digits) - 4) + digits[-4:]


def mask_generic(value: str, keep: int = 2) -> str:
    if not value:
        return value
    if len(value) <= keep * 2:
        return "*" * len(value)
    return value[:keep] + "*" * (len(value) - keep * 2) + value[-keep:]


def scrub(obj: Any) -> Any:
    """Recursively scrub PII from logging payloads."""
    if isinstance(obj, dict):
        out: dict[str, Any] = {}
        for k, v in obj.items():
            lk = str(k).lower()
            if lk in _SENSITIVE_KEYS:
                out[k] = "[REDACTED]"
            elif "email" in lk and isinstance(v, str):
                out[k] = _mask_email(v)
            elif "phone" in lk and isinstance(v, str):
                out[k] = _mask_phone(v)
            elif "payment" in lk and "token" in lk and isinstance(v, str):
                out[k] = mask_generic(v, keep=4)
            else:
                out[k] = scrub(v)
        return out
    if isinstance(obj, list):
        return [scrub(v) for v in obj]
    if isinstance(obj, str):
        s = _EMAIL_RE.sub(lambda m: _mask_email(m.group(0)), obj)
        s = _PHONE_RE.sub(lambda m: _mask_phone(m.group(0)), s)
        return s
    return obj
