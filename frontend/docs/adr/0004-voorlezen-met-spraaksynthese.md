# ADR 0004 – Voorlezen met de spraaksynthese van de browser

- **Status:** Geaccepteerd
- **Datum:** 06-12-2026
- **Auteur:** Anja Teisman-Hüsken

## Context

De Newsfluencer leest berichten voor. De gebruiker kan het voorlezen starten en pauzeren (FR-04) en de snelheid aanpassen (FR-15). Later wordt de zin die wordt voorgelezen aangewezen (FR-21, bijwijzen). Een snel spreektempo is voor de doelgroep een van de grootste drempels (18 van de 25 respondenten).

Privacy is een randvoorwaarde: teksten en gegevens van gebruikers gaan niet naar externe partijen (RV-02, NFR-07). Het prototype moet na het semester eenvoudig blijven draaien (RV-06, NFR-09).

## Besluit

### 1. De spraaksynthese van de browser

Het voorlezen gebruikt de Web Speech API van de browser (`window.speechSynthesis`). De logica staat in de hook `useVoorlezen` (`src/hooks/useVoorlezen.ts`); de knop roept alleen `start` en `pauzeer` aan.

### 2. Zin voor zin

De tekst wordt met `naarZinnen` in losse zinnen gesplitst. Elke zin wordt een aparte uiting (`SpeechSynthesisUtterance`) in de wachtrij van de browser.

- Chrome breekt lange teksten na ongeveer 15 seconden af; losse zinnen zijn kort genoeg.
- De hook weet zo bij welke zin het voorlezen is. Dat is nodig om na een pauze verder te gaan en straks voor bijwijzen (FR-21).

### 3. Pauzeren met `cancel` in plaats van `pause`

`speechSynthesis.pause()` werkt niet betrouwbaar op Android. Pauzeren stopt daarom het voorlezen met `cancel()`; de hook onthoudt de zin. Bij hervatten begint die zin opnieuw. Voor de doelgroep is dat eerder een voordeel: de zin wordt in zijn geheel gehoord.

Na `cancel()` sturen sommige browsers nog meldingen van afgebroken zinnen na. Elke start krijgt daarom een volgnummer (`ronde`); meldingen van een oude ronde worden genegeerd.

### 4. Taal en snelheid

Elke uiting krijgt `lang = "nl-NL"`, zodat de browser een Nederlandse stem kiest. De snelheid is een parameter van de hook (standaard `1`), zodat de instelling uit FR-15 later alleen een andere waarde hoeft mee te geven.

## Alternatieven

| Alternatief                                                      | Waarom niet                                                                                                                               |
| ---------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------- |
| Spraakdienst in de cloud (bijv. van Google, Microsoft of Amazon) | Natuurlijkere stemmen, maar de tekst gaat naar een externe partij (in strijd met RV-02) en het kost geld per gebruik                      |
| Spraakmodel op de eigen server                                   | Goed voor de privacy, maar extra werk en rekenkracht voor het infra-team, en een extra onderdeel dat na het semester moet blijven draaien |
| Vooraf opgenomen audio per bericht                               | Vraagt een extra stap in de dagelijkse verwerking (UC-07) en opslag voor elk bericht; snelheid aanpassen wordt lastiger                   |

## Gevolgen

- Geen extra kosten, geen extra server en geen gegevens naar externe partijen.
- Het voorlezen werkt ook als de backend tijdelijk niet bereikbaar is; de tekst staat al op de pagina.
- De stem hangt af van het toestel en de browser. Niet elke Windows-computer heeft een Nederlandse stem; dan leest de browser met een andere stem voor. Dit wordt getest in de technische proef (Chrome, Edge en Safari, Android en iOS).
- `useVoorlezen` heeft geen unittests: de spraaksynthese werkt per browser anders en is alleen in een echte browser goed te testen. `naarZinnen` heeft wel unittests (UT-14 t/m UT-16).
- Bekende beperking: `naarZinnen` ziet een punt na een afkorting (zoals "Dhr.") als het einde van een zin (bevinding B-04 in het testverslag).
- Kan de browser niet voorlezen, dan toont de voorleesspeler een melding en blijft de tekst leesbaar (UC-02, alternatief scenario 2b).

## Bronnen

MDN Web Docs. (z.d.-a). _SpeechSynthesis_. Mozilla. https://developer.mozilla.org/en-US/docs/Web/API/SpeechSynthesis

MDN Web Docs. (z.d.-b). _Web Speech API_. Mozilla. https://developer.mozilla.org/en-US/docs/Web/API/Web_Speech_API

Teisman-Hüsken, A. (2026a). _Analyse doelgroepinterviews_ [Ongepubliceerd projectdocument]. Fontys Hogeschool ICT.

Teisman-Hüsken, A. (2026b). _Functioneel ontwerp Newsfluencer_ (werkversie 5.2, versie 0.4) [Ongepubliceerd projectdocument]. Fontys Hogeschool ICT.
