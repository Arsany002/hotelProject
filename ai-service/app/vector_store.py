"""ChromaDB-backed vector store.

We chose Chroma because it's self-hosted, persistent on disk, requires zero
external infra, and ships with a friendly Python API. The collection is
keyed by stable string IDs (e.g. ``room:42``) so ingestion is idempotent —
re-running the SQL->vector pipeline just upserts.
"""
from __future__ import annotations

from dataclasses import dataclass
from typing import Iterable, List, Optional

import chromadb
from chromadb.config import Settings as ChromaSettings

from .config import get_settings
from .embeddings import embed_texts, embed_one


@dataclass
class Document:
    id: str
    text: str
    metadata: dict


class VectorStore:
    def __init__(self) -> None:
        s = get_settings()
        self._client = chromadb.PersistentClient(
            path=s.chroma_persist_dir,
            settings=ChromaSettings(anonymized_telemetry=False),
        )
        # We do embeddings ourselves so we can use Gemini and stay consistent
        # between ingestion and query time.
        self._collection = self._client.get_or_create_collection(
            name=s.chroma_collection,
            metadata={"hnsw:space": "cosine"},
        )

    def upsert(self, docs: Iterable[Document]) -> int:
        docs = list(docs)
        if not docs:
            return 0
        ids   = [d.id for d in docs]
        texts = [d.text for d in docs]
        # Chroma rejects empty-dict metadata, so backfill a sentinel.
        metas = [d.metadata if d.metadata else {"_": "_"} for d in docs]
        embeddings = embed_texts(texts, task_type="RETRIEVAL_DOCUMENT")
        self._collection.upsert(ids=ids, documents=texts, metadatas=metas, embeddings=embeddings)
        return len(docs)

    def delete_prefix(self, prefix: str) -> None:
        """Drop every document whose id starts with ``prefix``. Useful when
        re-ingesting only the rooms table."""
        try:
            existing = self._collection.get()
            ids = [i for i in (existing.get("ids") or []) if i.startswith(prefix)]
            if ids:
                self._collection.delete(ids=ids)
        except Exception:
            pass

    def query(self, query_text: str, *, top_k: int = 4,
              where: Optional[dict] = None) -> List[Document]:
        emb = embed_one(query_text, task_type="RETRIEVAL_QUERY")
        res = self._collection.query(
            query_embeddings=[emb], n_results=top_k, where=where or None,
        )
        out: List[Document] = []
        ids   = (res.get("ids") or [[]])[0]
        docs  = (res.get("documents") or [[]])[0]
        metas = (res.get("metadatas") or [[]])[0]
        for i, d, m in zip(ids, docs, metas):
            out.append(Document(id=i, text=d or "", metadata=m or {}))
        return out

    def count(self) -> int:
        return int(self._collection.count())


_singleton: Optional[VectorStore] = None


def get_store() -> VectorStore:
    global _singleton
    if _singleton is None:
        _singleton = VectorStore()
    return _singleton
