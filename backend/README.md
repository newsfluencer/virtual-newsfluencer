# Virtual Newsfluencer - Backend

## Development setup

`php artisan ...` is Laravel's command-line tool. With Docker, run it inside the app container by putting this in front of the command:

`docker compose -f docker-compose.dev.yml exec app`

So `php artisan migrate` becomes `docker compose -f docker-compose.dev.yml exec app php artisan migrate`. The steps below only show the `php artisan ...` part.

### With Docker

I recommend you install Docker Desktop before continuing these steps.

Use these database values in `.env` (they match `docker-compose.dev.yml`):

```env
DB_CONNECTION=pgsql
DB_HOST=postgres
DB_PORT=5432
DB_DATABASE=newsfluencer
DB_USERNAME=postgres
DB_PASSWORD=secret
```

1. Copy the repository root `.example.env` to `.env` in the repository root
2. Set `API_ACCESS_KEY` (shared secret the frontend must send on every request)
3. Set the `DB_*` values above
4. Set `NEWS_API_KEY` for real news articles
5. Start the stack with `docker compose -f docker-compose.dev.yml up --build`. This builds the image and starts the API and database
6. Run this command once: `php artisan key:generate` (creates the app encryption key in `.env`)
7. Run this command once: `php artisan storage:link` (makes uploaded/public files reachable over HTTP)
8. Run `php artisan config:clear` (reloads `.env` into the app, needed after any `.env` change)
9. Run `php artisan cache:clear` (clears cached app data)
10. Set up the database tables (see Database section below)
11. Stop everything with `docker compose -f docker-compose.dev.yml down`

### Without Docker

You need PHP 8.3+ (8.5 recommended), Composer, and a local Postgres database installed first. I recommend you install [Lerd](https://lerd.sh) for a faster and easier setup.

1. Copy the repository root `.example.env` to `.env` in the repository root
2. Set `API_ACCESS_KEY` (shared secret the frontend must send on every request).
3. Set `DB_*` values for your local Postgres
4. Set `NEWS_API_KEY` for real news articles
5. Run `composer install` (downloads PHP dependencies into `vendor/`)
6. Run `php artisan key:generate` (creates the app encryption key in `.env`)
7. Run `php artisan migrate` (creates the database tables)
8. Run `php artisan storage:link` (makes uploaded/public files reachable over HTTP)
9. Start the API with `php artisan serve`
10. For article imports, run `php artisan queue:work` in a second terminal (processes background jobs)

### Database

1. `php artisan migrate` creates or updates database tables
2. `php artisan migrate:fresh` drops all tables and recreates them (wipes data)
3. `php artisan db:seed` inserts 10 fake articles for local testing
4. `php artisan migrate:fresh --seed` wipes the database, recreates tables, then seeds fake articles

### Config and cache

After making changes to the `.env` file, run these so the app picks up the new values:

1. `php artisan config:clear` clears cached config (old DB host names live here)
2. `php artisan cache:clear` clears the application cache

### Queue and schedule

1. `php artisan queue:work` processes waiting background jobs (needed for article imports)
2. `php artisan queue:clear` deletes waiting jobs
3. `php artisan schedule:work` runs scheduled tasks (08:00 and 18:00 Europe/Amsterdam by default)

### Article import

Configure these values in the repository root `.env`:

```env
NEWS_BASE_URL=https://newsapi.org/v2
NEWS_API_KEY=your-key
NEWS_QUERY=Nederland
NEWS_LANGUAGE=nl
NEWS_PAGE_SIZE=10
NEWS_MAX_PAGES=1
NEWS_DELAY_HOURS=24
NEWS_LOOKBACK_HOURS=48
NEWS_SCHEDULE="0 8,18 * * *"
NEWS_TIMEZONE=Europe/Amsterdam
LLM_BASE_URL=http://llm:11434
LLM_MODEL=gemma3:4b
LLM_THREADS=4
DB_QUEUE_RETRY_AFTER=420
```

Use `NEWS_SCHEDULE="0 8 * * *"` for once daily. The default imports at most 10 results per run; pagination is bounded by `NEWS_MAX_PAGES`. Increase these values to cover more results. The default query is `Nederland` and the language is Dutch (`nl`). Change `NEWS_QUERY` to select another topic. Duplicate URLs are skipped.

The importer uses NewsAPI.org `/v2/everything`. NewsAPI provides snippets, not full article text. The A2 conversion uses only those snippets. The free Developer plan has a 24-hour delay and is for development only; set `NEWS_DELAY_HOURS=0` when using a plan with current articles. Review the generated output for language level and factual accuracy.

Run `php artisan migrate`, then `php artisan config:clear` after configuring. Start a queue worker with `php artisan queue:work --timeout=360 --tries=3` and the scheduler with `php artisan schedule:work`. Keep the queue reservation (`DB_QUEUE_RETRY_AFTER`) above the 360-second job timeout. For local Ollama outside Docker, use `LLM_BASE_URL=http://localhost:11434` and pull the configured model first.

Both Compose stacks include `worker`, `scheduler`, and `llm` services. The production stack runs migrations at backend startup; the development stack still needs the manual migration step above. Start workers after migrating, and restart workers after code or configuration changes. The model name must match a model installed in the LLM image.

- `php artisan process:articles` fetches NewsAPI snippets and queues conversions immediately.
- Originals are saved in `title`, `body`, and `original_payload`. Dutch A2 versions are saved in `a2_title`, `a2_body`, and `simplified_at` on the same row.
- URL hashes prevent duplicate imports. Completed conversions are skipped on subsequent runs. Conversion failures preserve the original and retry up to three times with delays. Inspect exhausted retries with `php artisan queue:failed` and retry using `php artisan queue:retry <id>`.
- Image URLs are stored directly; the importer does not download publisher files.

## Connecting the frontend

1. Base URL: `http://localhost:8080` (Docker) or `http://127.0.0.1:8000`
2. Send header `X-Api-Key` with the same value as `API_ACCESS_KEY`
3. Call any of the routes defined in `/routes/api.php`

Wrong or missing key returns `401` with `{"message":"Unauthorized."}`.

Example:
```bash
curl -H "X-Api-Key: your-secret" -H "Accept: application/json" http://localhost:8080/api/articles
```

### Admin worker panel

Laravel serves a separate admin panel at `/admin`; it does not depend on Next.js. The production reverse proxy forwards this path and `/admin-assets/` to Laravel. Open the backend's `/admin` address in development.

Set a separate `ADMIN_ACCESS_KEY` in the root `.env`, reload config, and use that key to open the panel. The key stays in the browser tab's memory and is cleared on sign-out or reload. Never put this key in a `NEXT_PUBLIC_` variable. The public article API key cannot start admin runs.

The panel shows worker activity, the next scheduled import, recent runs, per-article stages and retries, and previews of the original snippet and A2 version. It polls every three seconds. A manual run requests up to 1–100 articles; NewsAPI may return fewer results. Existing A2 versions and invalid results are reported as skipped. Only one tracked run is active at a time.

Run `php artisan migrate` before starting the updated worker. Restart long-running workers and the scheduler after updating. Both scheduled and manual runs are recorded from this version onward; older imports remain visible in the database totals.

CLI: `php artisan process:articles --count=5` fetches immediately and queues conversions. Add `--queued` to queue the fetching stage too. Worker activity is detected through queue signals; a worker that stops during a job can take up to six minutes to be reported offline.


### Translation providers and timing

In `/admin`, choose Ollama, Google Gemini, or Fontys and enter/select a model ID for each run. **LLM provider settings** lets you save an encrypted API key and default model for each cloud provider. Fontys uses OpenAI-compatible `/chat/completions` and `/models` endpoints; enter its HTTPS API base URL including the version prefix (for example `/v1`). Gemini uses Google's native API. Ollama lists installed models; the panel does not download new models.

Keys are encrypted using Laravel's `APP_KEY`, never included in browser responses or queue payloads, and only sent by the backend to the selected provider. Leaving a key field blank keeps the current key. Provider settings cannot change while that provider has an active run. A key, base URL, and valid model ID must be configured before starting a cloud run. Model-list discovery can fail independently; a model ID can still be entered manually.

The run and article table show measured LLM request time in milliseconds/seconds, including unsuccessful attempts. Queue waits, fetching, saving and retry backoff are excluded. The saved version also records the provider, model and successful request duration. Timing is available for new translations only; older records show “Not recorded”. Historical A2 previews are snapshots, so translating an article again does not replace the text shown for an earlier run.

To compare models, enable **Translate existing articles again**. This updates the article's current A2 version and preserves earlier run previews. The default continues to skip existing A2 versions.

Optional environment defaults: `LLM_PROVIDER`, `GEMINI_API_KEY`, `GEMINI_MODEL`, `FONTYS_LLM_BASE_URL`, `FONTYS_LLM_API_KEY`, `FONTYS_LLM_MODEL`. Settings saved in the panel override the corresponding environment values. Scheduled imports use `LLM_PROVIDER` (Ollama by default) and that provider's saved default model. CLI example: `php artisan process:articles --count=3 --provider=ollama --model=gemma3:4b --retranslate`.


### Editable translation prompts

Open **LLM prompt for this run** in the admin panel to change the instructions before starting a run. This applies to every article in that run. You can also save a default prompt in **LLM provider settings**; future manual and scheduled runs use that provider's default unless a manual run overrides it. The article is provided separately as JSON, so the prompt needs no article placeholders.

The worker appends its required JSON output contract automatically. Each new run records both the editable instructions and the complete system prompt sent to the provider, available under **Prompt used for this run**. Editing defaults cannot change an existing run's saved instructions. Older runs without a saved prompt are marked as not recorded. Prompts must contain 1–10,000 characters.
