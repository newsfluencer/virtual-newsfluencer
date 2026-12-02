# Werkafspraken front-end Newsfluencer

Deze afspraken gelden voor de map `frontend/`. De achtergrond staat in [ADR 0001](docs/adr/0001-repository-opzet.md).

## Branches

| Branch                         | Doel                                                                                             |
| ------------------------------ | ------------------------------------------------------------------------------------------------ |
| `main`                         | Werkende versie van het hele project. Alleen via een pull request vanuit `frontend` of `backend` |
| `frontend`                     | Verzamelbranch voor de front-end                                                                 |
| `<issuenummer>-<omschrijving>` | Eén branch per issue, gemaakt vanuit `frontend`                                                  |

### Werken aan een issue

1. Maak een issue aan met het FR-nummer in de titel, bijvoorbeeld `FR-04 Voorlezen starten en pauzeren`.
2. Klik in het issue onder _Development_ op **Create a branch**. Kies bij _Change branch source_ de branch **`frontend`** als basis.
3. Haal de branch binnen in VS Code:

   ```bash
   git fetch origin
   git checkout <branchnaam>
   ```

4. Werk in kleine commits (zie hieronder).
5. Maak een pull request naar **`frontend`**, niet naar `main`. Zet in de beschrijving `Closes #<issuenummer>`.
6. Laat de pull request door minimaal één teamlid nakijken.

### Frontend bijwerken met main

Doe dit minimaal één keer per week, en altijd voordat je een pull request naar `main` maakt:

```bash
git checkout frontend
git pull
git merge origin/main --no-edit
git push
```

## Commitberichten

- Kort, in de gebiedende wijs, met het FR-nummer als het om een functie gaat:
  - `FR-04: voeg pauzeknop toe aan voorleesspeler`
  - `FR-03: toon bron boven en onder het bericht`
- Zonder FR-nummer voor opzet en onderhoud:
  - `Stel static export in`
  - `Werk afhankelijkheden bij`

## Naamgeving

| Wat                | Afspraak                                                                 | Voorbeeld                                |
| ------------------ | ------------------------------------------------------------------------ | ---------------------------------------- |
| Domeinbegrippen    | Nederlands, gelijk aan het FO                                            | `Bericht`, `Woorduitleg`, `Vraagvenster` |
| Technische mappen  | Engels, zoals Next.js ze gebruikt                                        | `components/`, `hooks/`, `lib/`          |
| Mappen per functie | kleine letters                                                           | `voorlezen/`, `woorduitleg/`             |
| Componenten        | PascalCase                                                               | `Voorleesspeler.tsx`                     |
| CSS per component  | Zelfde naam + `.module.css`                                              | `Voorleesspeler.module.css`              |
| Hooks              | `use` + PascalCase                                                       | `useVoorlezen.ts`                        |
| Types              | PascalCase, in `src/types/`                                              | `Bericht`, `Instellingen`                |
| URL's              | kleine letters                                                           | `/bericht/[id]`                          |
| Tests              | Naam van het bestand + `.test.tsx`, met het TC-nummer in de beschrijving | `Voorleesspeler.test.tsx` → `TC-04`      |

Schrijf importpaden precies zoals de bestandsnaam, met dezelfde hoofdletters. Op Windows werkt `voorleesspeler` ook als het bestand `Voorleesspeler.tsx` heet, maar op de server (Linux) niet. Laat VS Code importpaden aanvullen.

## Styling

- CSS Modules, geen Tailwind en geen componentenbibliotheek (ADR 0002).
- Kleuren en lettergroottes alleen via de variabelen in `src/styles/tokens.css`.

## Regeleinden

Alle bestanden in `frontend/` gebruiken LF als regeleinde. Dat regelt `frontend/.gitattributes` (`* text=auto eol=lf`). Zet in VS Code **Files: Eol** op `\n`, zodat nieuwe bestanden ook LF krijgen. Staat er rechtsonder in de statusbalk CRLF, klik erop en kies LF.

## Omgevingsvariabelen

- Het project heeft één env-bestand voor alles: `.env` in de hoofdmap van de repository. Het voorbeeld staat in `.example.env` (hoofdmap). `.env` gaat niet naar GitHub.
- `next.config.ts` leest `../.env` in. Env-bestanden in `frontend/`, zoals `.env.local`, worden genegeerd.
- Is `NEXT_PUBLIC_API_URL` leeg, dan gebruikt de app de mockdata uit `src/lib/data/`.
- Alleen variabelen die met `NEXT_PUBLIC_` beginnen komen in de browser terecht. Zet geheimen, zoals `API_ACCESS_KEY`, nooit onder zo'n naam.

## Voor je een pull request maakt

```bash
npm run format
npm run lint
npm run typecheck
npm test -- --run
npm run build
```

Alles moet slagen. De automatische controle op GitHub (`.github/workflows/frontend-ci.yml`) voert dezelfde stappen uit, met `npm run format:check` in plaats van `npm run format` en ESLint met `--max-warnings=0`: ook een waarschuwing laat de controle falen. Een pull request wordt pas samengevoegd als de controle groen is.

## Testen

- Tests staan naast het bestand dat ze testen: `tekst.ts` → `tekst.test.ts`.
- Zet het TC-nummer uit het FO in de beschrijving als de test bij een test case hoort, bijvoorbeeld `it("TC-04: pauzeert het voorlezen", ...)`.
- `npm test` blijft draaien en test opnieuw bij elke wijziging. `npm test -- --run` test één keer en stopt.
- Vitest leest `.env.local` niet. Tests van `src/lib/api/` gebruiken daardoor altijd de mockdata.
- Vitest ondersteunt nog geen async Server Components. Test de logica daarom in `lib/` en `hooks/`, en de interactieve onderdelen als Client Component.
