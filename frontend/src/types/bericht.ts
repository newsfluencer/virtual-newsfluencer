/**
 * Een bericht zoals de front-end het gebruikt (FO, hoofdstuk 8 Gegevens).
 * Velden met ? levert de backend nog niet; ze komen erbij zodra de A2-verwerking werkt.
 */

export interface Bron {
  /** Naam van de bron, bijv. "NOS" */
  naam: string;
  /** Link naar het oorspronkelijke bericht (FR-03) */
  url: string;
}

export interface Woord {
  woord: string;
  /** Uitleg in maximaal twee korte zinnen op A2-niveau (FR-05) */
  uitleg: string;
}

export interface Bericht {
  id: number;
  titel: string;
  /** Oorspronkelijke tekst, per alinea. Tijdelijk, tot a2Tekst er is */
  alineas: string[];
  /** Vereenvoudigde tekst op A2-niveau, per zin (FR-02, FR-21) */
  a2Tekst?: string[];
  /** Korte uitleg "Waarom is dit belangrijk?" (FR-08) */
  waaromBelangrijk?: string;
  /** Bijv. "sport", "regio" (FR-09) */
  categorie?: string;
  /** Gemarkeerde woorden met uitleg (FR-05) */
  moeilijkeWoorden?: Woord[];
  /** Volledige URL van de afbeelding */
  afbeelding?: string;
  bron: Bron;
  /** ISO-datum, bijv. "2026-11-30T15:03:33.000Z" */
  gepubliceerdOp: string;
}
