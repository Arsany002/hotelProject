"""Thin wrapper around Gemini embeddings with offline fallback for tests."""
from __future__ import annotations

import hashlib
import math
from typing import Iterable, List, Sequence

from .config import get_settings
from .logging_utils import logger


def _hash_embed(text: str, dim: int = 384) -> List[float]:
    """Deterministic offline fallback when no Gemini key is configured.

    Used by unit tests and local dev when offline. Definitely NOT good RAG —
    it's just stable enough that the rest of the pipeline can be exercised
    without burning credits.
    """
    vec = [0.0] * dim
    for token in text.lower().split():
        h = hashlib.sha256(token.encode("utf-8")).digest()
        for i in range(dim):
            vec[i] += (h[i % len(h)] / 255.0) - 0.5
    # L2 normalise
    n = math.sqrt(sum(v * v for v in vec)) or 1.0
    return [v / n for v in vec]


def embed_texts(texts: Sequence[str], *, task_type: str = "RETRIEVAL_DOCUMENT") -> List[List[float]]:
    """Embed a batch of texts. ``task_type`` should be ``RETRIEVAL_QUERY``
    when embedding a user question and ``RETRIEVAL_DOCUMENT`` for KB chunks."""
    settings = get_settings()
    if not settings.gemini_api_key:
        logger.warning("GEMINI_API_KEY is unset — using offline hash embeddings (test mode).")
        return [_hash_embed(t) for t in texts]

    from google import genai  # type: ignore
    from google.genai import types as gtypes  # type: ignore

    client = genai.Client(api_key=settings.gemini_api_key)
    out: List[List[float]] = []
    # google-genai accepts a list of contents; batch in small groups to stay polite.
    BATCH = 64
    for i in range(0, len(texts), BATCH):
        chunk = list(texts[i : i + BATCH])
        resp = client.models.embed_content(
            model=settings.gemini_embedding_model,
            contents=chunk,
            config=gtypes.EmbedContentConfig(task_type=task_type),
        )
        for emb in resp.embeddings:
            # The Python SDK returns objects with a `.values` list of floats.
            values = getattr(emb, "values", None) or list(emb)  # type: ignore[arg-type]
            out.append(list(values))
    return out


def embed_one(text: str, *, task_type: str = "RETRIEVAL_QUERY") -> List[float]:
    return embed_texts([text], task_type=task_type)[0]
