# Newsfluencer – front-end

Mobiele web-app die nieuws op A2-niveau toont, voorleest, moeilijke woorden uitlegt en vragen over het bericht beantwoordt. Gebouwd met Next.js, React en TypeScript, als static export.

- Wat de app moet doen: functioneel ontwerp (FO)
- Hoe hij gebouwd is: technisch ontwerp (TO) en de beslisdocumenten in [`docs/adr/`](docs/adr/)
- Werkafspraken: [`CONTRIBUTING.md`](CONTRIBUTING.md)

## Vereisten

| Programma | Versie        |
| --------- | ------------- |
| Node.js   | 24 (LTS)      |
| npm       | 11 of hoger   |
| Git       | 2.45 of hoger |
| Next.js   | 16.4.6        |

Aanbevolen extensies voor VS Code: ESLint, Prettier – Code formatter, axe Accessibility Linter.

## Installatie

```bash
git clone https://github.com/newsfluencer/virtual-newsfluencer.git
cd virtual-newsfluencer
git checkout frontend
cd frontend
npm install
```

Kopieer `.env.example` naar `.env.local` en vul de waarden in.

## Scripts

| Script                 | Wat het doet                                            |
| ---------------------- | ------------------------------------------------------- |
| `npm run dev`          | Start de ontwikkelserver op http://localhost:3000       |
| `npm run build`        | Maakt de static export in `out/`                        |
| `npm run lint`         | Controleert de code met ESLint                          |
| `npm run typecheck`    | Controleert de TypeScript-types                         |
| `npm test`             | Draait de tests met Vitest en blijft wijzigingen volgen |
| `npm test -- --run`    | Draait de tests één keer                                |
| `npm run format`       | Zet alle bestanden in de opmaak van Prettier            |
| `npm run format:check` | Controleert de opmaak zonder iets te wijzigen           |

## Mappenstructuur

```
frontend/
├── docs/adr/            Beslisdocumenten (ADR's)
├── public/
│   ├── icons/           App- en categoriepictogrammen
│   └── images/          Newsfluencer-figuur
└── src/
    ├── app/             Alleen routes, pagina's en layouts
    ├── components/      Weergave, gegroepeerd per functie
    │   ├── ui/          Algemene onderdelen: knop, pop-up, pictogram, melding
    │   ├── bericht/     Berichtkaart, bronvermelding, AI-melding, A2-tekst
    │   ├── voorlezen/   Voorleesspeler (Client Component)
    │   ├── woorduitleg/ Pop-up woorduitleg (Client Component)
    │   ├── vragen/      Vraagvenster en vaste vervolgvragen (Client Component)
    │   └── instellingen/ Pop-up instellingen (Client Component)
    ├── hooks/           Logica: voorlezen, instellingen, vraag stellen
    ├── context/         Gedeelde toestand, zoals de instellingen
    ├── lib/
    │   ├── api/         Ophalen van data bij de Laravel-API
    │   ├── data/        Mockdata zolang de API niet klaar is
    │   └── utils/       Kleine hulpfuncties
    ├── types/           TypeScript-types: bericht, woord, antwoord, instellingen
    └── styles/          tokens.css met kleuren en lettergroottes
```

De indeling volgt het MVC-principe:

| Map                               | Rol                                           |
| --------------------------------- | --------------------------------------------- |
| `types/`, `lib/api/`, `lib/data/` | Model: vorm van de data en het ophalen ervan  |
| `hooks/`, `context/`              | Controller: gedrag en toestand, zonder opmaak |
| `components/`, `app/`             | View: tonen en invoer doorgeven               |

## Uitleveren

`npm run build` maakt de map `out/`. Die bestaat alleen uit statische bestanden en wordt uitgeleverd door de nginx-container uit `docker/compose.yaml`.
