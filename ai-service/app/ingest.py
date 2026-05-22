"""SQL -> Vector ingestion pipeline.

Pulls authoritative content from the project's SQL database (the ``rooms``
table) and indexes it into ChromaDB so the chatbot can answer descriptive,
non-numeric questions with RAG. Pricing/availability themselves are NOT
retrieved from the vector store — they always come from the live SQL DB
via tool calls, so the model can never serve stale numbers.

Run modes:
  * ``--source sql``     read directly from MySQL using ``DB_URL``
  * ``--source laravel`` (default) call the Laravel tools API
"""
from __future__ import annotations

import argparse
import json
import os
from pathlib import Path
from typing import Iterable, List

from .config import get_settings
from .laravel_client import LaravelClient
from .logging_utils import logger
from .vector_store import Document, get_store


# Static knowledge that complements the rooms table — hotel policies, FAQ.
# Lives under ai-service/data/kb/ as plain JSON so non-engineers can edit it.
def load_static_kb() -> List[Document]:
    base = Path(__file__).resolve().parent.parent / "data" / "kb"
    docs: List[Document] = []
    if not base.exists():
        return docs
    for p in sorted(base.glob("*.json")):
        try:
            with p.open("r", encoding="utf-8") as f:
                items = json.load(f)
        except Exception as e:
            logger.warning("kb_load_failed %s: %s", p, e)
            continue
        for i, item in enumerate(items):
            docs.append(Document(
                id=f"kb:{p.stem}:{item.get('id', i)}",
                text=item.get("text", ""),
                metadata={
                    "source":  "static_kb",
                    "topic":   item.get("topic", p.stem),
                    "title":   item.get("title", ""),
                },
            ))
    return docs


def rooms_from_sql() -> List[Document]:
    settings = get_settings()
    if not settings.db_url:
        raise RuntimeError("DB_URL not set; cannot read from SQL directly.")
    from sqlalchemy import create_engine, text
    engine = create_engine(settings.db_url)
    docs: List[Document] = []
    with engine.connect() as conn:
        rows = conn.execute(text(
            "SELECT id, room_title, description, price, wifi, room_type, "
            "capacity, total_units, amenities, is_active FROM rooms WHERE is_active = 1"
        )).mappings().all()
    for r in rows:
        amenities = r.get("amenities") or "[]"
        if isinstance(amenities, (bytes, bytearray)):
            amenities = amenities.decode("utf-8", errors="ignore")
        if isinstance(amenities, str):
            try:
                amenities = json.loads(amenities)
            except Exception:
                amenities = []
        docs.append(_room_to_doc(
            room_id=r["id"], title=r["room_title"], description=r["description"] or "",
            price=float(r["price"] or 0), wifi=r["wifi"], room_type=r["room_type"],
            capacity=r["capacity"] or 1, total_units=r["total_units"] or 1,
            amenities=list(amenities) if isinstance(amenities, list) else [],
        ))
    return docs


def rooms_from_laravel() -> List[Document]:
    client = LaravelClient()
    resp = client.search_rooms(limit=50)
    if not resp.get("ok"):
        raise RuntimeError(f"laravel search_rooms failed: {resp}")
    docs: List[Document] = []
    for r in resp["data"]["rooms"]:
        docs.append(_room_to_doc(
            room_id=r["room_id"], title=r["room_title"],
            description=r.get("description") or "", price=float(r["price"]),
            wifi="yes", room_type=r["room_type"], capacity=r.get("capacity", 1),
            total_units=r.get("total_units", 1), amenities=r.get("amenities") or [],
        ))
    return docs


def _room_to_doc(*, room_id: int, title: str, description: str, price: float,
                 wifi: str | None, room_type: str | None, capacity: int,
                 total_units: int, amenities: List[str]) -> Document:
    amen_str = ", ".join(amenities) if amenities else "—"
    text = (
        f"Room: {title}\n"
        f"Type: {room_type or 'unknown'} | Capacity: {capacity} guests | Units: {total_units}\n"
        f"Nightly rate: {price:.2f} USD\n"
        f"WiFi: {wifi or 'unknown'}\n"
        f"Amenities: {amen_str}\n"
        f"Description: {description}"
    )
    return Document(
        id=f"room:{room_id}",
        text=text,
        metadata={
            "source":    "rooms_table",
            "room_id":   int(room_id),
            "room_type": room_type or "",
            "capacity":  int(capacity),
            "price":     float(price),
            "title":     title or "",
        },
    )


def run_ingest(source: str = "laravel", *, with_static: bool = True) -> dict:
    store = get_store()
    # Reset rooms namespace so deletions in SQL flow through.
    store.delete_prefix("room:")
    if source == "sql":
        room_docs = rooms_from_sql()
    elif source == "laravel":
        room_docs = rooms_from_laravel()
    else:
        raise ValueError(f"unknown source: {source}")
    n_rooms = store.upsert(room_docs)

    n_kb = 0
    if with_static:
        store.delete_prefix("kb:")
        n_kb = store.upsert(load_static_kb())

    total = store.count()
    summary = {"rooms_indexed": n_rooms, "kb_indexed": n_kb, "total_vectors": total}
    logger.info("ingest.done %s", summary)
    return summary


def main() -> None:
    ap = argparse.ArgumentParser()
    ap.add_argument("--source", choices=["sql", "laravel"], default="laravel")
    ap.add_argument("--no-static", action="store_true", help="Skip the static KB files.")
    args = ap.parse_args()
    print(json.dumps(run_ingest(source=args.source, with_static=not args.no_static), indent=2))


if __name__ == "__main__":
    main()
