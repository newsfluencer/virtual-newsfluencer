/** Uitkomst van een vraag over een bericht (FO, UC-05) */
export type AntwoordStatus =
  | "answered" // stap 3: antwoord gevonden
  | "unknown" // 2a: antwoord niet gevonden
  | "off_topic" // 2b: vraag gaat niet over dit bericht
  | "unclear"; // 2d: vraag niet begrepen

/** Antwoord op een vaste vervolgvraag (FO, FR-07),
 * Antwoord op een eigen vraag bij een bericht (FO, FR-11) */
export interface Antwoord {
  status: AntwoordStatus;
  tekst: string;
}
