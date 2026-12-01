# ADR 0002 – Static export en styling met CSS Modules

- **Status:** Geaccepteerd
- **Datum:** 30-11-2026
- **Auteur:** Anja Teisman-Hüsken

## Context

De front-end van de Newsfluencer wordt gebouwd met Next.js, React en TypeScript. Het adviesdocument front-end architectuur onderzocht hoe de app het best kan worden opgebouwd en uitgeleverd. Het nieuws verandert eens per dag, een bericht moet op mobiel binnen 2 seconden laden (NFR-06), en het prototype moet na het semester eenvoudig blijven draaien (RV-06, NFR-09). De Docker-opzet van het team serveert de front-end met nginx.

Daarnaast moest een manier van stylen worden gekozen. De opmaak volgt NFR-02 en NFR-03: lichtgele achtergrond, donkergrijze tekst in Roboto, contrast minimaal 4,5:1 en aanraakdoelen van minimaal 44 × 44 px.

## Besluit

### 1. Static export

Next.js draait met `output: 'export'`. `next build` maakt een map `out/` met gewone HTML-, CSS- en JavaScript-bestanden, die nginx uitlevert. Alleen de interactieve onderdelen (voorleesspeler, woorduitleg, vraagvenster, instellingen) worden Client Components; de rest blijft Server Component en wordt statische HTML.

Instellingen in `next.config.ts`:

| Instelling                      | Waarom                                                                                     |
| ------------------------------- | ------------------------------------------------------------------------------------------ |
| `output: 'export'`              | Statische bestanden in `out/`                                                              |
| `images: { unoptimized: true }` | Beeldoptimalisatie van Next.js vraagt een server                                           |
| `trailingSlash: true`           | `/bericht/123/` wordt `/bericht/123/index.html`, wat nginx zonder extra instellingen vindt |

### 2. CSS Modules

Opmaak per component staat in een eigen `.module.css`-bestand naast het component. Kleuren, lettergroottes en de minimale grootte van aanraakdoelen staan als CSS-variabelen in `src/styles/tokens.css`. Componenten gebruiken alleen die variabelen, geen losse kleurcodes.

### 3. Lettertype en taal

Roboto wordt geladen via `next/font`. Het lettertype wordt tijdens de build meegeleverd, zodat de browser niets bij een externe partij ophaalt (NFR-07). De pagina heeft `lang="nl"`, zodat schermlezers en de voorleesfunctie Nederlands uitspreken (WCAG 2.2, succescriterium 3.1.1).

## Alternatieven

| Alternatief                                                            | Waarom niet                                                                                                                        |
| ---------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------- |
| SPA met React en Vite                                                  | Stuurt meer JavaScript mee; trager eerste laden op eenvoudige telefoons (zie adviesdocument)                                       |
| SSR met een Next.js-server                                             | Vraagt een draaiende server; lastiger te hosten en over te dragen                                                                  |
| Tailwind CSS                                                           | Niemand in het team heeft er ervaring mee; extra leerwerk naast Server en Client Components                                        |
| Material UI                                                            | Alle componenten zijn Client Components, wat botst met de keuze voor weinig JavaScript; het standaarduiterlijk wijkt af van NFR-03 |
| React Compiler en Cache Components (aangeboden door `create-next-app`) | Voegen voor een statische app weinig toe; Cache Components is bedoeld voor een app met een server                                  |

## Gevolgen

- Geen API-routes, middleware of cookies in Next.js. Alles wat per verzoek moet gebeuren, zoals een vraag beantwoorden, loopt via de Laravel-API.
- Dynamische routes, zoals `/bericht/[id]`, hebben `generateStaticParams` nodig.
- Nieuwe berichten verschijnen pas na een nieuwe build. De dagelijkse build hoort bij het ophalen van nieuwe berichten (NFR-08).
- Variabelen die met `NEXT_PUBLIC_` beginnen komen in de browser terecht. Geheimen, zoals de API-sleutel, alleen tijdens de build gebruiken.

## Bronnen

Teisman-Hüsken, A. (2026). _Adviesdocument front-end architectuur Newsfluencer_ (versie 0.2) [Ongepubliceerd projectdocument]. Fontys Hogeschool ICT.

Vercel. (z.d.). _Static exports_. Next.js Docs. https://nextjs.org/docs/app/guides/static-exports

W3C. (2023). _Web Content Accessibility Guidelines (WCAG) 2.2_. https://www.w3.org/TR/WCAG22/
