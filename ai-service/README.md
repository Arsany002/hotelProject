# Hotel Concierge AI Microservice

A FastAPI service that gives the Laravel hotel app an AI chatbot powered by
**Gemini** (chat + embeddings) with **ChromaDB** as the vector store and
**RAG over the project's SQL database**.

## Architecture

```
Browser ──► Laravel /api/chat (proxy, persists transcript)
                │ Bearer AI_SERVICE_TOKEN
                ▼
        FastAPI ai-service (this directory)
            ├─ RAG: ChromaDB (Gemini embeddings)
            └─ Gemini function calling → calls back into Laravel
                                         /api/ai/tools/* (same shared token)
                                            │
                                            ▼
                                        MySQL (rooms, bookings, audit_logs)
```

* **RAG** is used for descriptive answers (policies, amenities, room copy).
* **Live SQL** (via tool calls) is used for *every* number — availability,
  prices, and writes — so the model can never serve a stale rate.

## Tools (Gemini function calling)

| Tool | What it does | Laravel route |
|------|--------------|---------------|
| `search_rooms` | Catalogue search with filters | `POST /api/ai/tools/search-rooms` |
| `check_availability` | Live availability for a date range | `POST /api/ai/tools/availability` |
| `get_price` | Authoritative quote for a room+stay | `POST /api/ai/tools/price` |
| `create_booking` | Idempotent confirmed booking | `POST /api/ai/tools/bookings` (`Idempotency-Key` header) |
| `lookup_booking` | Fetch booking by reference | `GET /api/ai/tools/bookings/{reference}` |
| `search_knowledge_base` | Vector search the hotel KB | (in-process, ChromaDB) |

## Run locally

```bash
cp .env.example .env
# edit .env: set GEMINI_API_KEY and AI_SERVICE_TOKEN

python -m venv .venv && . .venv/bin/activate
pip install -r requirements.txt

# Index the SQL DB into the vector store (Laravel must be running)
python -m app.ingest --source laravel

# Start the API
uvicorn app.main:app --host 0.0.0.0 --port 8001 --reload
```

Health check: `curl http://localhost:8001/healthz`

## Run the whole stack with docker-compose

From the repo root:

```bash
export GEMINI_API_KEY=...
export AI_SERVICE_TOKEN=$(openssl rand -hex 32)
docker compose up --build
```

This brings up MySQL, Laravel (with migrations + seeders), the AI service,
and a one-shot `ingester` job that warms the vector store.

## Cost notes

* **Embeddings** (`text-embedding-004`): used once per KB document at ingest
  time and once per chat turn. Our seed catalogue is ~11 documents +
  whatever rooms exist — roughly a few cents per full re-index.
* **Chat** (`gemini-2.5-flash`): a typical turn with tool calls costs well
  under $0.01. A demo session of 20 turns ≈ $0.10–$0.20.
