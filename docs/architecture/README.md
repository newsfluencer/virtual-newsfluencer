# Architectuur Virtual Newsfluencer

Stand: 3 december 2026.

Virtual Newsfluencer maakt nieuws begrijpelijker voor mensen die moeite hebben met lezen. De huidige backend haalt nieuwsfragmenten op, laat een taalmodel deze herschrijven naar Nederlands op A2-niveau en bewaart de versies. Een beheerder stuurt dit proces via een apart adminpanel.

De backend bestaat uit één Laravel-codebase. De HTTP-server, worker en scheduler gebruiken deze code als aparte processen. Een worker voert taken uit op de achtergrond. De scheduler bepaalt wanneer een import begint. De Next.js-webapp is op dit moment nog een basispagina.

## Overzicht van de onderdelen

![Architectuuroverzicht](01-overzicht.svg)

[PlantUML-bron](01-overzicht.puml) · [PNG](01-overzicht.png)

<details>
<summary>PlantUML-code bekijken</summary>

```plantuml
@startuml
!pragma layout smetana
skinparam backgroundColor #FFFFFF
skinparam shadowing false
skinparam roundcorner 12
skinparam defaultFontName SansSerif
skinparam defaultFontSize 14
skinparam ArrowColor #52677B
skinparam componentStyle rectangle
skinparam packageStyle rectangle
skinparam rectangleBackgroundColor #EFF5FA
skinparam databaseBackgroundColor #EAF4EF
skinparam cloudBackgroundColor #FFF5E5
left to right direction
title Virtual Newsfluencer - architectuuroverzicht

actor "Lezer" as reader
actor "Beheerder" as admin
rectangle "Virtual Newsfluencer" {
    component "Next.js-webapp\nStatische basispagina" as frontend
    package "Laravel-codebase" {
        component "Adminpanel\nBlade + JavaScript\n/admin" as panel
        component "HTTP API\nArtikelen en beheer" as api
        component "Queue worker\nFetchArticles + ProcessArticle" as worker
        component "Scheduler\nprocess:articles --queued" as scheduler
        component "LLM-koppeling\nSimplifyArticle + LlmProviders" as adapter
    }
    database "PostgreSQL\nArtikelen, A2-versies, runs,\nproviderinstellingen en jobs" as db
    component "Ollama\nLokaal taalmodel" as ollama
}
cloud "NewsAPI.org\nNieuwsfragmenten" as news
cloud "Google Gemini\nOptionele provider" as gemini
cloud "Fontys LLM\nOpenAI-compatible API\nOptionele provider" as fontys

reader --> frontend : opent webpagina
admin --> panel : beheert import en LLM
panel --> api : X-Admin-Key\nstart run; poll elke 3 s
api --> db : lees / schrijf\nplaats fetch-job
scheduler --> db : maak run\nplaats fetch-job
worker --> db : lees jobs; sla bron,\nA2 en voortgang op
worker --> news : GET /v2/everything
worker --> adapter : vertaal tekst
api --> adapter : vraag modellen op
adapter --> ollama : HTTP
adapter --> gemini : HTTPS
adapter --> fontys : HTTPS

note bottom of frontend
De Next.js-pagina toont nu alleen de basis.
De koppeling met de artikel-API en het
lezen van A2-artikelen is nog niet gebouwd.
end note
note bottom of db
Queue worker en scheduler gebruiken dezelfde
Laravel-code als de HTTP API, maar draaien
als aparte processen. De queue staat in PostgreSQL.
end note
@enduml
```

</details>

| Onderdeel | Taak | Techniek |
| --- | --- | --- |
| Webapp voor lezers | Basis voor de toekomstige nieuwsweergave. De artikel-API is nog niet aangesloten. | Next.js 16, React, statische export |
| Adminpanel | Aantal artikelen, provider, model en prompt kiezen. Voortgang, tijden en versies bekijken. | Laravel Blade, JavaScript en CSS |
| HTTP API | Invoer controleren, runs starten, voortgang teruggeven en instellingen beheren. Ook artikelen opvragen. | Laravel 13 |
| Scheduler | Standaard een import starten om 08:00 en 18:00 in `Europe/Amsterdam`. De planning is instelbaar. | Laravel `schedule:work` |
| Queue worker | Nieuws ophalen, artikelen opslaan en vertalingen uitvoeren. | Laravel `queue:work` |
| Database | Artikelen, runs, historische versies, instellingen en wachtrijtaken bewaren. | PostgreSQL |
| Nieuwsbron | Nieuwsfragmenten en brongegevens leveren. | NewsAPI.org `/v2/everything` |
| Taalmodel | Een nieuwsfragment herschrijven met de gekozen instructies. | Ollama, Gemini of Fontys |

Het adminpanel hoort bij de backend en staat op `/admin`. Het werkt zonder Next.js. Het vraagt elke drie seconden nieuwe voortgang op bij de admin-API. Dit heet polling.

## Verloop van een import

![Importverloop](02-importverloop.svg)

[PlantUML-bron](02-importverloop.puml) · [PNG](02-importverloop.png)

<details>
<summary>PlantUML-code bekijken</summary>

```plantuml
@startuml
skinparam backgroundColor #FFFFFF
skinparam shadowing false
skinparam roundcorner 8
skinparam defaultFontName SansSerif
skinparam defaultFontSize 13
skinparam sequenceMessageAlign center
skinparam ParticipantPadding 18
skinparam sequenceLifeLineBorderColor #A5B5C4
skinparam sequenceParticipantBackgroundColor #EFF5FA
skinparam sequenceGroupBackgroundColor #F7FAFC
title Van handmatige import naar opgeslagen A2-versie

actor Beheerder as admin
boundary "Adminpanel" as panel
control "Admin API / WorkerRuns" as api
database "PostgreSQL\ngegevens + queue" as db
control "Queue worker" as worker
participant "NewsAPI.org" as news
participant "Gekozen LLM\nvia SimplifyArticle" as llm

admin -> panel : Kies aantal, provider, model en prompt
panel -> api : POST /api/admin/worker/runs\nX-Admin-Key
api -> api : Valideer invoer en voorkom overlap
api -> db : Sla run en exacte prompt op
api -> db : Plaats FetchArticles(runId) in jobs
api --> panel : HTTP 202 + runId
note over panel,api
Het panel vraagt elke 3 seconden de voortgang op.
Dit staat los van de achtergrondverwerking.
end note

worker -> db : Haal FetchArticles op; status = fetching
worker -> news : Vraag maximaal het gekozen aantal op
news --> worker : Titel, bron, URL en nieuwsfragment
worker -> db : Sla run-items op; markeer ongeldige items als skipped
worker -> db : Plaats ProcessArticle per geldig item in jobs

loop Elk geldig run-item
    worker -> db : Haal job op; sla originele tekst op via URL-hash
    alt A2 bestaat en opnieuw vertalen is uit
        worker -> db : Kopieer bestaande versie naar run-item; skipped
    else Nieuwe vertaling of opnieuw vertalen
        worker -> db : Status = translating
        worker -> llm : Bron + vastgelegde systeemprompt + model
        alt Geldig JSON-antwoord met titel en tekst
            llm --> worker : title + body
            worker -> worker : Controleer antwoord en meet LLM-tijd
            worker -> db : Sla huidige A2-versie en run-snapshot op\nprovider, model en duur; completed
        else Fout of onvolledig antwoord
            llm --> worker : Fout / onvolledig resultaat
            worker -> db : Bewaar gemeten tijd; status = retrying
            note over worker,db
Maximaal 3 pogingen, met wachttijden van 60 en 300 s.
Na uitputting: item = failed.
De oorspronkelijke tekst blijft bewaard.
end note
        end
    end
    worker -> db : Werk runstatus bij op basis van alle items
end
panel -> api : GET /api/admin/worker?run_id=...
api -> db : Lees run, items, tijden en worker-signalen
api --> panel : Voortgang + opgeslagen versies
panel --> admin : Toon resultaat en prompt van de run

note over api,worker
De scheduler start dezelfde verwerking via de CLI.
Daarvoor is geen browser of adminsessie nodig.
end note
@enduml
```

</details>

1. De beheerder kiest maximaal 100 artikelen, een provider, een model en een prompt. Een geplande import gebruikt de ingestelde standaardwaarden.
2. `WorkerRuns` controleert de instellingen en of er al een actieve run is. Daarna bewaart de service de run. Het gekozen model en de volledige systeemprompt worden vastgelegd.
3. De taak `FetchArticles` komt in de databasewachtrij. De API geeft direct een runnummer terug met HTTP-status `202`.
4. De worker vraagt nieuws op. De aantallen zijn een maximum: de bron kan minder resultaten teruggeven. De worker bewaart een run-item per unieke bron-URL en slaat ongeldige resultaten over.
5. Voor elk geldig item komt een taak `ProcessArticle` in de wachtrij. Deze taak bewaart eerst de originele tekst. Een URL-hash voorkomt dubbele artikelrecords.
6. Bestaat al een A2-versie, dan wordt deze standaard overgeslagen. Met **Translate existing articles again** kan de beheerder een nieuwe versie laten maken.
7. `SimplifyArticle` stuurt de bron als aparte JSON-invoer naar de gekozen provider. De opgeslagen prompt vormt de instructie. Het vereiste JSON-uitvoerformaat is hieraan toegevoegd.
8. Bij een geldig antwoord bewaart de worker de A2-titel, A2-tekst, provider, model en duur. Het run-item bewaart ook een eigen kopie van het resultaat.
9. Zodra alle items klaar, overgeslagen of mislukt zijn, krijgt de run een eindstatus. Het panel toont de aantallen en de resultaten.

De handmatige route en de geplande import gebruiken dezelfde services en jobs. De CLI-optie `--queued` zet ook het ophalen van nieuws in de wachtrij. Zonder die optie haalt de CLI het nieuws direct op en zet hij de vertalingen in de wachtrij.

### Voortgang en fouten

Een run doorloopt normaal `queued`, `fetching`, `translating` en `completed`. Bij problemen kan de status `retrying_fetch`, `failed` of `completed_with_errors` zijn. Per artikel worden ook opslaan, opnieuw proberen en overslaan bijgehouden.

Een job heeft maximaal drie pogingen. De wachttijden tussen pogingen zijn 60 en 300 seconden. De jobtimeout is 360 seconden. De databasewachtrij reserveert een taak standaard 420 seconden, zodat de reservering langer duurt dan de jobtimeout.

Een fout bij het taalmodel verwijdert de originele tekst niet. Ongeldige JSON en onvolledige modelantwoorden worden niet als nieuwe A2-versie opgeslagen.

De LLM-tijd wordt gemeten rond de vertaalaanroep. Deze tijd bevat de provideraanroep, het netwerkverkeer en de controle van het antwoord. Mislukte pogingen tellen mee in de totale LLM-tijd van het run-item. Ophalen van nieuws, wachten in de queue en wachttijden tussen pogingen tellen niet mee.

## Gegevens en versies

![Kerngegevensmodel](03-gegevensmodel.svg)

[PlantUML-bron](03-gegevensmodel.puml) · [PNG](03-gegevensmodel.png)

<details>
<summary>PlantUML-code bekijken</summary>

```plantuml
@startuml
!pragma layout smetana
skinparam backgroundColor #FFFFFF
skinparam shadowing false
skinparam defaultFontName SansSerif
skinparam defaultFontSize 13
skinparam linetype ortho
skinparam entityBackgroundColor #EFF5FA
skinparam entityBorderColor #52677B
hide circle
title Kerngegevens van de import en vertaling

entity articles {
    * id : bigint <<PK>>
    --
    source_url_hash : string <<unique, nullable>>
    title / body : originele tekst
    url / source_title / published_at
    original_payload : JSON
    a2_title / a2_body : huidige A2-versie
    simplified_at : datetime
    translation_provider / translation_model
    translation_duration_ms
}
entity worker_runs {
    * id : bigint <<PK>>
    --
    source : manual / scheduled
    requested_count / fetched_count
    status / error
    provider / model
    prompt : eigen instructies
    system_prompt : volledige opgeslagen prompt
    retranslate : boolean
    started_at / fetched_at / finished_at
}
entity worker_run_articles {
    * id : bigint <<PK>>
    --
    * worker_run_id : bigint <<FK>>
    article_id : bigint <<FK, nullable>>
    source_url_hash / title
    payload : JSON
    status / attempts / message
    translation_started_at
    translation_duration_ms : alle pogingen
    last_translation_duration_ms
    a2_title / a2_body : snapshot voor deze run
    a2_provider / a2_model / a2_duration_ms
    started_at / finished_at
    --
    unique(worker_run_id, source_url_hash)
}
entity llm_providers {
    * id : bigint <<PK>>
    --
    * slug : ollama / gemini / fontys <<unique>>
    base_url / model
    prompt : standaardinstructies
    api_key : versleutelde tekst
}

worker_runs ||--o{ worker_run_articles : bevat
articles |o--o{ worker_run_articles : verwijst naar
llm_providers .. worker_runs : providernaam; geen foreign key

note bottom of articles
Eén artikel bevat de originele tekst en de huidige A2-versie.
Eerdere run-items bewaren hun eigen A2-snapshot.
Oude gegevens kunnen lege tijd- of promptvelden hebben.
end note
note bottom of llm_providers
De API geeft alleen terug of een sleutel is ingesteld.
De sleutel zelf gaat niet naar het panel of de job-payload.
Een run legt model en prompt vast; de worker haalt de
actuele providersleutel op tijdens de uitvoering.
end note
@enduml
```

</details>

| Tabel | Betekenis |
| --- | --- |
| `articles` | Originele tekst, bron en huidige A2-versie. De oorspronkelijke API-invoer blijft als JSON bewaard. |
| `worker_runs` | Eén importopdracht met aantallen, provider, model, prompt, status en tijdstippen. |
| `worker_run_articles` | Een artikel binnen een run, met voortgang, pogingen, meetgegevens en een eigen A2-snapshot. |
| `llm_providers` | Instellingen per provider: adres, standaardmodel, standaardprompt en versleutelde API-sleutel. |
| `jobs` en `failed_jobs` | Laravel-taken die nog verwerkt moeten worden en taken waarvan de pogingen zijn uitgeput. |
| `cache` en `cache_locks` | In de productieconfiguratie: gedeelde cache, vergrendelingen en workersignalen. Lokaal gebruikt de devcontainer bestanden. |

Een artikel heeft één huidige A2-versie. Oude run-items houden hun eigen resultaat vast. Daardoor blijft de uitkomst van een eerdere run zichtbaar wanneer hetzelfde artikel later met een ander model of een andere prompt wordt vertaald.

De providernaam in `worker_runs` is een tekstwaarde. Dit is geen database-foreign-key naar `llm_providers`. De job haalt de sleutel bij uitvoering op uit de providerinstellingen of omgevingsconfiguratie. Sleutels staan niet in de job-payload.

Oudere records kunnen lege prompt-, model- of tijdvelden hebben. Het panel toont deze gegevens als niet vastgelegd.

Er zijn ook tabellen `knowledge_entries` en `standard_questions`. Ze vormen een basis voor woorduitleg en vragen bij artikelen. De huidige routes en worker gebruiken deze nog niet voor een interactieve vraagfunctie.

## Keuze van het taalmodel

`SimplifyArticle` heeft één ingang voor de vertaling. Per provider maakt de service een passend HTTP-verzoek:

| Provider | Aanroep | Authenticatie |
| --- | --- | --- |
| Ollama | `POST /api/generate`; modellen via `GET /api/tags` | Lokale service zonder providersleutel |
| Gemini | `POST /models/{model}:generateContent`; modellen via `GET /models` | Header `x-goog-api-key` |
| Fontys | `POST /chat/completions`; modellen via `GET /models` | Bearer-token |

De provider bepaalt alleen hoe het taalmodel wordt aangesproken. De opslag, voortgang en foutafhandeling blijven gelijk. Fontys gebruikt hiervoor een configureerbare, OpenAI-compatible HTTPS-API. Het panel kan modellen opvragen, maar downloadt geen Ollama-modellen.

De beheerder kan standaardinstructies per provider bewaren of een prompt voor één run aanpassen. Een nieuwe run bewaart zowel de eigen instructies als de complete systeemprompt. Een latere wijziging aan de standaardprompt verandert die run niet.

## Uitvoering met Docker

![Productieconfiguratie](04-deployment.svg)

[PlantUML-bron](04-deployment.puml) · [PNG](04-deployment.png)

<details>
<summary>PlantUML-code bekijken</summary>

```plantuml
@startuml
!pragma layout smetana
skinparam backgroundColor #FFFFFF
skinparam shadowing false
skinparam roundcorner 10
skinparam defaultFontName SansSerif
skinparam defaultFontSize 13
skinparam nodeBackgroundColor #F5F8FB
skinparam componentStyle rectangle
skinparam packageStyle rectangle
left to right direction
title Productieconfiguratie in docker/compose.yaml

actor "Browser\nlezer / beheerder" as browser
cloud "Externe API's\nNewsAPI, Gemini, Fontys" as external
node "Docker Compose-host" {
    node "frontend-container\nbridge-front" as web {
        component "Nginx\nStatische Next.js-export\nReverse proxy voor Laravel" as nginx
    }
    node "backend-container\nbridge-front + bridge-back" as backend {
        component "Apache + Laravel\nAdminpanel en API" as api
    }
    node "scheduler-container\nbridge-front + bridge-back" as scheduler {
        component "Laravel CLI\nschedule:work" as schedule
    }
    node "worker-container\nbridge-front + bridge-back" as worker {
        component "Laravel CLI\nqueue:work" as queue
    }
    node "database-container\nbridge-back" as database {
        database "PostgreSQL 17" as pg
    }
    node "llm-container\nbridge-back" as llm {
        component Ollama as model
    }
    artifact "Volumes\ndatabase / backend-storage" as volumes
}

browser --> nginx : gepubliceerde frontend-poort
nginx --> api : /api/*, /admin*, /storage/*
api --> pg : artikelen, runs en instellingen
schedule --> pg : run en fetch-job
queue --> pg : jobs, bron, A2 en status
queue --> model : HTTP :11434
api --> model : modellenlijst
queue --> external : uitgaande API-verzoeken
api --> external : modellenlijsten
pg --> volumes : databasegegevens
api --> volumes : gedeelde Laravel-opslag
queue --> volumes : gedeelde Laravel-opslag
schedule --> volumes : gedeelde Laravel-opslag

note bottom of backend
Backend, worker en scheduler gebruiken hetzelfde image.
Er zijn geen hostpoorten voor deze drie containers.
end note
note bottom of database
bridge-back is een intern netwerk.
Database en Ollama publiceren in deze configuratie
geen hostpoorten.
end note
@enduml
```

</details>

De productieconfiguratie staat in [`docker/compose.yaml`](../../docker/compose.yaml). De frontend-container serveert de statische webapp met Nginx. Nginx stuurt `/api/*`, `/admin*` en `/storage/*` door naar Laravel. Alleen de frontend heeft een gepubliceerde hostpoort.

Backend, worker en scheduler gebruiken hetzelfde backend-image. Zij zijn verbonden met `bridge-front` en `bridge-back`. PostgreSQL en Ollama staan alleen op het interne netwerk `bridge-back`. De worker kan via `bridge-front` ook externe nieuws- en LLM-API's bereiken.

Het volume `database` bewaart PostgreSQL-data. Het volume `backend-storage` wordt gedeeld door backend, worker en scheduler. Het bewaart onder meer Laravel-opslag en logs.

Voor lokaal werk bevat [`.devcontainer/compose.yaml`](../../.devcontainer/compose.yaml) een andere opzet. Eén workspace-container start Next.js en de Laravel-ontwikkelserver. Worker, scheduler, PostgreSQL, Ollama en pgAdmin draaien apart. Het bestand [`backend/docker-compose.dev.yml`](../../backend/docker-compose.dev.yml) biedt nog een afzonderlijke ontwikkelopzet.

## Beveiliging en ontwerpkeuzes

De artikel-API gebruikt `X-Api-Key`. De admin-API gebruikt een aparte `X-Admin-Key`. De sleutel voor artikelen geeft geen toegang tot beheer. Het adminpanel houdt zijn sleutel alleen in het geheugen van de browsertab. De huidige opzet gebruikt gedeelde sleutels; persoonlijke accounts en rollen zijn nog niet gebouwd.

Provider-API-sleutels worden met Laravel-encryptie en `APP_KEY` versleuteld opgeslagen. Het panel ontvangt alleen of een sleutel is ingesteld. De backend stuurt de sleutel naar de gekozen provider. Providerinstellingen kunnen niet worden gewijzigd zolang die provider een actieve run heeft.

| Bestaande keuze | Reden en gevolg |
| --- | --- |
| Eén Laravel-codebase voor API en achtergrondwerk | Dezelfde logica en modellen worden hergebruikt. API en workers moeten wel samen worden bijgewerkt. |
| Wachtrij in PostgreSQL | Er is geen extra queueservice nodig. Taken en applicatiegegevens delen wel de databasecapaciteit. |
| Apart adminpanel in Laravel | Het beheer kan los van de lezerswebapp worden ontwikkeld en gebruikt. |
| Polling voor voortgang | De browser gebruikt gewone HTTP-verzoeken. Een statuswijziging kan enkele seconden later zichtbaar worden. |
| Model, prompt en resultaat per run bewaren | Uitkomsten blijven te herleiden en modellen kunnen worden vergeleken. Dit vraagt extra opslag. |

Workersignalen geven aan wanneer het queueproces voor het laatst actief was. Een worker die midden in een taak stopt, kan nog maximaal ongeveer zes minuten als bezig worden gezien.

De JSON-controle toetst het antwoordformaat en verplichte tekstvelden. Er is nog geen aparte controle die vaststelt dat een tekst echt taalniveau A2 heeft. De lezersinterface en de interactieve vraagfunctie moeten ook nog worden aangesloten.

## Belangrijkste code

- [`routes/api.php`](../../backend/routes/api.php) en [`routes/web.php`](../../backend/routes/web.php): artikel-API en beheer.
- [`WorkerRuns`](../../backend/app/Services/WorkerRuns.php): runs aanmaken en instellingen vastleggen.
- [`FetchArticles`](../../backend/app/Jobs/FetchArticles.php) en [`ProcessArticle`](../../backend/app/Jobs/ProcessArticle.php): ophalen, opslaan en vertalen.
- [`News`](../../backend/app/Services/News.php): NewsAPI-verzoeken.
- [`SimplifyArticle`](../../backend/app/Services/SimplifyArticle.php) en [`LlmProviders`](../../backend/app/Services/LlmProviders.php): vertalen en providerconfiguratie.
- [`AppServiceProvider`](../../backend/app/Providers/AppServiceProvider.php): workersignalen en aanvraaglimieten.
- [`database/migrations`](../../backend/database/migrations): tabellen en constraints.
