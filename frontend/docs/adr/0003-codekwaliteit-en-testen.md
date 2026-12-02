# ADR 0003 – Codekwaliteit en testen

- **Status:** Voorgesteld
- **Datum:** 01-12-2026
- **Auteur:** Anja Teisman-Hüsken

## Context

Meerdere teamleden werken aan de front-end. De code moet leesbaar en overdraagbaar blijven (NFR-09), fouten moeten vroeg worden gevonden, en elke functionele eis moet herleidbaar zijn naar een test case (traceerbaarheidsmatrix in het FO).

## Besluit

| Onderdeel | Keuze                                                                             |
| --------- | --------------------------------------------------------------------------------- |
| Opmaak    | Prettier met de standaardinstellingen, vastgelegd in `.prettierrc.json`           |
| Linting   | ESLint 9 met de instellingen van Next.js, plus `eslint-config-prettier`           |
| Types     | TypeScript strict; `npm run typecheck` voert `next typegen` en `tsc --noEmit` uit |
| Unittests | Vitest met React Testing Library en jsdom; tests naast het geteste bestand        |

- `eslint-config-prettier` zet de ESLint-regels over opmaak uit, zodat ESLint en Prettier elkaar niet tegenspreken.
- De instellingen van Next.js bevatten ook toegankelijkheidsregels (`jsx-a11y`), bijvoorbeeld een verplichte `alt` bij afbeeldingen. Dat helpt bij NFR-01.
- `@types/node` staat op versie 24, gelijk aan de Node.js-versie van het team. Vitest 5 vraagt minimaal versie 22.

## Alternatieven

| Alternatief                                                    | Waarom niet                                                                                                                                                                                                                              |
| -------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| ESLint 10                                                      | ESLint 9 wordt sinds augustus 2026 niet meer onderhouden, maar drie plugins in `eslint-config-next` 16.4.6 ondersteunen ESLint 10 nog niet. `npm install` geeft dan een conflict. Overstappen zodra `eslint-config-next` dat ondersteunt |
| Eigen opmaakregels (enkele aanhalingstekens, geen puntkomma's) | Meer om af te spreken; de standaard van Prettier is ook wat `create-next-app` gebruikt                                                                                                                                                   |
| Jest                                                           | Werkt ook, maar vraagt meer instellingen voor TypeScript; Next.js heeft voor beide een handleiding                                                                                                                                       |

## Gevolgen

- Voor elke pull request: `format`, `lint`, `typecheck`, `test` en `build` moeten slagen (zie CONTRIBUTING.md).
- Async Server Components kunnen nog niet met Vitest worden getest. Logica hoort daarom in `lib/` en `hooks/`, waar hij wel te testen is.
- Issue aanmaken: ESLint 10 zodra `eslint-config-next` het ondersteunt.
- De automatische controle staat in een eigen workflow (`.github/workflows/frontend-ci.yml`), los van `frontend-image.yml` van het infra-team. Besloten met Quintino (infra) op 02-12-2026: de ene controleert de code, de andere bouwt en publiceert het Docker-image.
