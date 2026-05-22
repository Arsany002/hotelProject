# AI Chatbot — operator guide

This document explains the AI chatbot integration added to the hotel app and
how to run, configure, and extend it.

## TL;DR

1. Copy `.env.example` → `.env`. Fill in `GEMINI_API_KEY` and `AI_SERVICE_TOKEN`
   (the latter is just a random string you generate; same value goes in
   `ai-service/.env`).
2. Run `docker compose up --build` from the repo root. That's the whole stack.
3. Visit `http://localhost:8000` — the chat bubble appears bottom-right.

## Where the Gemini key lives

| What | Where |
|------|-------|
| Env var name | **`GEMINI_API_KEY`** |
| File (template, in repo) | `/.env.example` and `/ai-service/.env.example` |
| File (real value, gitignored) | `/ai-service/.env` (the AI service reads it) |
| Who reads it | **Only the Python AI microservice.** Laravel never sees it. |

The Laravel ↔ AI-service link is authenticated with a separate shared bearer
token (`AI_SERVICE_TOKEN`) so the Gemini key has the smallest possible blast
radius.

## What changed in the Laravel app

* `database/migrations/2026_05_22_100000_add_pricing_columns_to_rooms_table.php` — adds `price`, `capacity`, `total_units`, `amenities`, `is_active`
* `database/migrations/2026_05_22_100001_create_bookings_table.php` — bookings + idempotency key + payment placeholder
* `database/migrations/2026_05_22_100002_create_audit_logs_table.php` — append-only audit trail
* `database/migrations/2026_05_22_100003_create_chat_sessions_table.php` — chat transcripts
* `database/seeders/RoomSeeder.php` — 6 demo rooms
* `app/Models/{Room,Booking,AuditLog,ChatSession,ChatMessage}.php`
* `app/Services/BookingService.php` — single source of truth for pricing/availability/booking writes (transactional + idempotent + audited)
* `app/Support/{Pii,Audit}.php` — PII masking + audit logger
* `app/Http/Middleware/AuthenticateServiceToken.php` — bearer-token auth for the AI service ↔ Laravel tool calls
* `app/Http/Controllers/Api/AiToolsController.php` — `/api/ai/tools/*` endpoints
* `app/Http/Controllers/Api/ChatController.php` — public `/api/chat` proxy
* `routes/api.php` — wires the above
* `resources/views/components/chat-widget.blade.php` — embeddable chat UI
* `resources/views/home/index.blade.php`, `resources/views/admin/index.blade.php` — include the widget
* `config/{ai,booking}.php`, `bootstrap/app.php`, `.env.example`

## What's in `ai-service/`

Self-contained FastAPI microservice. See `ai-service/README.md`.

## Security checklist

* Bearer token auth on `/api/ai/tools/*` (service-to-service) and on the AI
  service's `/v1/chat`. Fail-closed if no token is configured.
* PII (email, phone, payment token) is masked before being written to logs
  or to `audit_logs.payload`. Mirrored helpers in PHP (`App\Support\Pii`) and
  Python (`app/logging_utils.py`) so both halves of the stack agree.
* Payment tokens are reduced to a 16-char hash fingerprint (`tok_…`) before
  being persisted. Raw card data never touches the DB or logs.
* Booking creation is wrapped in a DB transaction with `lockForUpdate()` on
  the room row, so two concurrent bookings can't oversell.
* Booking creation is idempotent: the chatbot sends an `Idempotency-Key`
  header derived from `(room_id, guest_email, check_in, check_out)`; calling
  it twice returns the same booking.
* `audit_logs` is append-only (the `updated_at` mutator is a no-op).
* Public `/api/chat` is rate-limited (`throttle:60,1`).

## Cost / credits estimate

Using `gemini-2.5-flash` for chat and `text-embedding-004` for embeddings
(Google AI Studio pricing as of 2025-Q4):

| Operation | Per call | Notes |
|-----------|----------|-------|
| Full vector re-index | ≈ $0.0001 | ~15 short documents per index |
| Chat turn (no tools) | ~$0.001–$0.003 | ~1–2k tokens in + 200 out |
| Chat turn with 2 tool calls | ~$0.003–$0.008 | extra round-trips |
| 100-turn demo session | ~$0.20–$0.50 | very rough upper bound |

Embeddings are cached in ChromaDB so re-indexing is the only embedding cost
after the first run.

## How to extend

* **New tools**: add an entry to `ai-service/app/tools_schema.py`, implement
  the dispatch in `ai-service/app/agent.py::ToolDispatcher`, expose the
  Laravel endpoint in `AiToolsController`, route it in `routes/api.php`.
* **New KB documents**: drop JSON files into `ai-service/data/kb/` and run
  `POST /v1/ingest` (or `python -m app.ingest`).
* **Different vector DB**: replace `ai-service/app/vector_store.py` —
  everything else is decoupled from Chroma.
