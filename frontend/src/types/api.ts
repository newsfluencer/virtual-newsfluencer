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
  /** Link  naar het oorspronkelijke artikel (bij oude artikelen alleen het domein, bijv. "NOS.nl") */
  url: string;
  /** Naam van de bron, bijv. "NOS" */
  source_title: string;
  /** Originele titel; null bij oude artikelen */
  original_title: string | null;
  /** Originele tekst; null bij oude artikelen */
  original_body: string | null;
  /** Bestandsnaam van de afbeelding, bijv. "foto.jpg"; bij oude artikelen "1" */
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
