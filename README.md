<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

---

## AI Concierge Chatbot

This project ships with an AI concierge chatbot powered by **Gemini** with
**RAG** over the project's SQL database and **agentic function calling** for
real-time pricing, availability, and bookings.

### High-level architecture

```
Browser  ──►  Laravel /api/chat (CSRF-protected proxy, persists transcript)
                  │ Bearer AI_SERVICE_TOKEN
                  ▼
            FastAPI microservice (ai-service/)
              ├─ ChromaDB vector store (Gemini embeddings)
              └─ Gemini chat with function calling
                       │ Bearer AI_SERVICE_TOKEN
                       ▼
                 Laravel /api/ai/tools/* — authoritative SQL writes/reads
                       │
                       ▼
                  MySQL (rooms, bookings, audit_logs)
```

- **RAG** answers descriptive questions (policies, amenities, room copy).
- **Live SQL via tool calls** answers every number (price/availability) and
  performs every write (bookings) — so the model can never serve stale data.
- **Bookings are transactional and idempotent** via `Idempotency-Key`.
- **PII** (emails, phones, payment tokens) is masked everywhere it is logged
  or audited — see `app/Support/Pii.php` and `ai-service/app/logging_utils.py`.

### Where to put the Gemini key

- **File**: `.env` (gitignored — never commit; copy from `.env.example`)
- **Variable**: `GEMINI_API_KEY`
- **Mirrored**: `ai-service/.env` (also gitignored)

### Quick start (Docker — one command)

```bash
cp .env.example .env
cp ai-service/.env.example ai-service/.env
# Put your Gemini key in BOTH .env files (only the ai-service actually reads it).
export GEMINI_API_KEY=...
export AI_SERVICE_TOKEN=$(openssl rand -hex 32)

docker compose up --build
```

Then open <http://localhost:8000> and click the 💬 button in the bottom-right.

### Quick start (without Docker)

```bash
# 1. Laravel
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve   # http://localhost:8000

# 2. AI microservice (in another terminal)
cd ai-service
python -m venv .venv && . .venv/bin/activate
pip install -r requirements.txt
python -m app.ingest --source laravel        # seed the vector store
uvicorn app.main:app --host 0.0.0.0 --port 8001
```

### Tests

```bash
# PHP (Laravel)
php artisan test

# Python (ai-service)
cd ai-service && pytest -q
```

See `ai-service/README.md` for full microservice docs and cost estimates.
