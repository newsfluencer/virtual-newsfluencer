# ADR 0001 – Repository-opzet en werkwijze front-end

- **Status:** Geaccepteerd (opzet repository) / Voorgesteld (werkwijze front-end)
- **Datum:** 29-11-2026
- **Auteur:** Anja Teisman-Hüsken

## Context

De Newsfluencer bestaat uit een front-end (Next.js met React en TypeScript, als static export) en een backend in Laravel met PostgreSQL. De backend levert de API rond het lokale AI-model en de knowledge base. Het team gebruikt één GitHub-repository: `newsfluencer/virtual-newsfluencer`. De Docker-opzet in `docker/compose.yaml` serveert de front-end met nginx; dat past bij een static export, omdat die alleen statische bestanden oplevert.

Dit document legt vast hoe de repository in elkaar zit en hoe de front-end daarin past. Het prototype moet na het semester overdraagbaar zijn (RV-06, NFR-09). Daarom staat de opzet op papier.

## Besluit

### 1. Eén repository, met een map per onderdeel

```
newsfluencer/            (main)
├── backend/             Laravel-API
├── frontend/            Next.js-app
├── docker/              Docker-opzet (compose.yaml)
├── .example.env
├── .gitignore
├── README.md
└── challenge.md
```

Front-end en backend staan elk in een eigen map. Daardoor raken ze bij het samenvoegen in `main` elkaars bestanden niet.

### 2. Een verzamelbranch per onderdeel

```
main
 ├── backend     verzamelt backend-werk
 └── frontend    verzamelt front-end-werk
      └── <issuenummer>-<korte-omschrijving>   één branch per issue
```

- Werk aan de front-end gebeurt in een branch per issue, gemaakt vanuit het issue op GitHub, met `frontend` als basis.
- Een issue-branch gaat via een pull request naar `frontend`.
- `frontend` gaat via een pull request naar `main` als een functie af is en de automatische controle slaagt.
- Haal `main` regelmatig binnen in `frontend`, zodat `frontend` niet achterloopt.

### 3. Documentatie van de front-end staat in `frontend/`

Beslisdocumenten over de front-end staan in `frontend/docs/adr/`, werkafspraken in `frontend/CONTRIBUTING.md`. De backend houdt zijn eigen documentatie in `backend/`. Zo bepaalt elk onderdeel zijn eigen afspraken zonder dat de bestanden in de hoofdmap botsen.

## Alternatieven

| Alternatief                                                                | Waarom niet                                                                                                   |
| -------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------- |
| Aparte repositories voor front-end en backend                              | Gedeelde afspraken en de overdracht zijn dan over twee plekken verdeeld. Het team werkt al met één repository |
| Front-end en backend in de hoofdmap van hun eigen branch, zonder eigen map | Samenvoegen in `main` geeft dan conflicten, bijvoorbeeld bij `package.json`, `.gitignore` en `README.md`      |
| Direct in `frontend` werken, zonder branch per issue                       | Geen review per functie en geen koppeling tussen code en issue of FR                                          |

## Gevolgen

- De mappenstructuur in het stappenplan gebruikt `frontend/` (in eerdere versies `web/`).
- De automatische controle voor de front-end draait alleen bij wijzigingen in `frontend/`.
- Bestanden in de hoofdmap (`README.md`, `.gitignore`, `.example.env`) zijn van het hele team. Wijzig ze alleen na overleg.
