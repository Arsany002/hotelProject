import os
import tempfile

import pytest


@pytest.fixture(autouse=True)
def isolated_chroma(monkeypatch):
    """Each test gets its own ChromaDB directory and an empty Gemini key
    (so the agent uses the offline fallback)."""
    tmp = tempfile.mkdtemp(prefix="chroma-test-")
    monkeypatch.setenv("CHROMA_PERSIST_DIR", tmp)
    monkeypatch.setenv("CHROMA_COLLECTION", "test_kb")
    monkeypatch.setenv("GEMINI_API_KEY", "")
    monkeypatch.setenv("AI_SERVICE_TOKEN", "test-token")
    monkeypatch.setenv("LARAVEL_BASE_URL", "http://laravel.test")

    # Reset the cached settings + vector store singletons between tests.
    from app import config, vector_store
    config.get_settings.cache_clear()
    vector_store._singleton = None
    yield
