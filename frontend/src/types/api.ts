/**
 * Vorm van de data zoals de Laravel-API die teruggeeft.
 * Veldnamen zijn gelijk aan de backend (Engels, snake_case).
 * Gebruik deze types alleen in src/lib/api/; de rest van de app werkt met Bericht.
 */

/** GET /api/articles en GET /api/articles/{id} */
export interface ApiArtikel {
  id: number;
  title: string;
  /** Tekst met <br /> als regeleinde; twee <br /> achter elkaar = nieuwe alinea */
  body: string;
  /** Domein van de bron, bijv. "nos.nl" (nog geen link naar het artikel zelf) */
  source_uri: string;
  /** Naam van de bron, bijv. "NOS" */
  source_title: string;
  /** Pad naar de afbeelding; geeft nu nog "1" terug (fout in de backend) */
  image: string | null;
  /** "2026-11-30 15:03:33", zonder tijdzone */
  published_at: string;
  created_at: string;
  updated_at: string;
}

/** Laravel zet een lijst in { data: [...] } */
export interface ApiLijst<T> {
  data: T[];
}

/** Laravel zet één item in { data: {...} } */
export interface ApiItem<T> {
  data: T;
}
