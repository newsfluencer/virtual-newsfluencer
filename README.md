# Virtual Newsfluencer

A prototype that uses local AI to rewrite news articles into simple Dutch for NT1 and NT2 readers. The whole stack runs locally in Docker. No articles are sent to a cloud AI service.

## Stack

![Container design](docs/containers.drawio.png)

| Service    | Technology                 | Network                    | Exposed on host |
|------------|----------------------------|----------------------------|-----------------|
| `frontend` | Next.js, served by nginx   | `bridge-front`             | Yes (`127.0.0.1:80`) |
| `backend`  | Laravel (PHP)              | `bridge-front`, `bridge-back` | No |
| `llm`      | Ollama (model `gemma4:e4b`) | `bridge-back`             | No |
| `database` | PostgreSQL 17              | `bridge-back`              | No |

`bridge-back` is an internal network, so the database and the LLM cannot reach the internet or the host. Data is stored in the named volumes `database` and `backend-storage`. All containers restart automatically after a crash.

## Requirements

- Docker with Docker Compose v2 (`docker compose version`)
- At least 8 GB of free RAM for the AI model

## Getting started

```bash
git clone https://github.com/newsfluencer/virtual-newsfluencer.git
cd virtual-newsfluencer
cp .example.env .env          # then edit .env, see below
cd docker
docker compose --env-file ../.env up -d --build
```

Open http://localhost.

On first start, the backend creates `APP_KEY`, saves it to `.env` and runs the database migrations. The AI model is already inside the `llm` image, so you don't need to download it separately.

## Configuration

All settings are in `.env` in the project root. This file is in `.gitignore`, so never commit it.

Change at least these values before the first start:

| Variable | Purpose |
|----------|---------|
| `DB_PASSWORD` | Password for PostgreSQL |
| `API_ACCESS_KEY` | Secret the frontend sends to the backend |
| `NEWS_API_KEY` | Key for the news source (Event Registry) |

Useful stack settings:

| Variable | Default | Purpose |
|----------|---------|---------|
| `FRONTEND_PORT` | `80` | Port of the web interface on the host |
| `FRONTEND_BIND` | `127.0.0.1` | Use `0.0.0.0` to allow access from other devices on your network |
| `COMPOSE_PROJECT_NAME` | `newsfluencer` | Prefix for containers, volumes and networks |

After changing a value, run `docker compose --env-file ../.env up -d` again to apply it. `restart` does not reload `.env`. To check which values Compose will use, run `docker compose --env-file ../.env config`.

> PostgreSQL only uses `DB_USERNAME` and `DB_PASSWORD` the first time its volume is created. To change them later, change them inside the database, or reset the volume (this deletes all data).

## Commands

Run these from the `docker` folder.

| Task | Command |
|------|---------|
| Start | `docker compose --env-file ../.env up -d` |
| Rebuild after code changes | `docker compose --env-file ../.env up -d --build` |
| Status | `docker compose --env-file ../.env ps` |
| Logs | `docker compose --env-file ../.env logs -f <service>` |
| Stop (keeps data) | `docker compose --env-file ../.env down` |
| Stop and **delete all data** | `docker compose --env-file ../.env down -v` |
| Open the database | `docker compose --env-file ../.env exec database psql -U nf-app -d newsfluencer` |

## Troubleshooting

- **Port 80 is in use:** set `FRONTEND_PORT=8080` in `.env`, run `up -d` again and open http://localhost:8080.
- **A container keeps restarting:** run `docker compose --env-file ../.env logs <service>`. The cause is often a typo in `.env`.
- **The backend can't connect to the database:** check that `DB_HOST=database` in `.env`, and that the password matches the one the volume was first created with.

## Team

Group project for the Fontys ICT Associate Degree (open learning). The group coach, Pieter Wels, joins the group table every Tuesday at 7:00 pm.
