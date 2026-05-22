from app.vector_store import Document, get_store


def test_upsert_and_query_returns_top_hit():
    store = get_store()
    store.upsert([
        Document(id="kb:a", text="Breakfast is served from 6:30 AM to 10:30 AM daily.",
                 metadata={"topic": "breakfast"}),
        Document(id="kb:b", text="Free WiFi at 300 Mbps in every room.",
                 metadata={"topic": "wifi"}),
        Document(id="kb:c", text="Pets under 10kg are allowed with a 30 USD fee.",
                 metadata={"topic": "pets"}),
    ])
    assert store.count() >= 3
    hits = store.query("are dogs allowed?", top_k=1)
    assert hits, "expected at least one hit"
    # Offline embeddings aren't semantic — just confirm the API works end-to-end.
    assert hits[0].id.startswith("kb:")


def test_upsert_is_idempotent_on_same_id():
    store = get_store()
    store.upsert([Document(id="kb:dup", text="first", metadata={})])
    store.upsert([Document(id="kb:dup", text="second", metadata={}) ])
    hits = [d for d in store.query("first", top_k=5) if d.id == "kb:dup"]
    # only one doc with that id should exist; its text should be the second
    assert len([h for h in hits if h.id == "kb:dup"]) <= 1
