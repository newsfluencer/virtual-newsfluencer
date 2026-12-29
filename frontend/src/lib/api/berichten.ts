/**
 * Berichten ophalen bij de Laravel-API.
 *
 * Draait alleen tijdens de build (in Server Components), nooit in de browser:
 * API_ACCESS_KEY heeft bewust geen NEXT_PUBLIC_-voorvoegsel en komt dus niet
 * in de JavaScript voor de browser terecht.
 *
 * Zijn NEXT_PUBLIC_API_URL of API_ACCESS_KEY niet ingesteld, dan gebruikt
 * deze module de mockdata uit src/lib/data/. Zo werkt de build ook zonder backend,
 * bijvoorbeeld in de automatische controle op GitHub.
 */
import type { ApiArtikel, ApiItem, ApiLijst } from "@/types/api";
import type { Bericht } from "@/types/bericht";
import { bodyNaarAlineas, naarIsoDatum } from "@/lib/utils/tekst";
import { afbeeldingUrl } from "@/lib/utils/afbeelding";
import mockArtikelen from "@/lib/data/artikelen.json";

const API_URL = process.env.NEXT_PUBLIC_API_URL;
const API_KEY = process.env.API_ACCESS_KEY;

function gebruiktMockdata(): boolean {
  return !API_URL || !API_KEY;
}

async function apiGet<T>(pad: string): Promise<T> {
  const antwoord = await fetch(`${API_URL}${pad}`, {
    headers: {
      "X-Api-Key": API_KEY ?? "",
      Accept: "application/json",
    },
  });

  if (!antwoord.ok) {
    throw new Error(`API-fout ${antwoord.status} bij ${pad}`);
  }

  return antwoord.json() as Promise<T>;
}

/** Zet een artikel uit de API om naar een Bericht voor de front-end */
function naarBericht(artikel: ApiArtikel): Bericht {
  return {
    id: artikel.id,
    titel: artikel.title,
    alineas: bodyNaarAlineas(artikel.body),
    bron: {
      naam: artikel.source_title,
      // Oude artikelen hebben alleen het domein (bijv. "nos.nl"); vul dan https:// aan
      url: artikel.url.startsWith("http")
        ? artikel.url
        : `https://${artikel.url}`,
    },
    gepubliceerdOp: naarIsoDatum(artikel.published_at),
    afbeelding: afbeeldingUrl(artikel.image),
  };
}

/** Alle berichten, nieuwste eerst (FR-01) */
export async function haalBerichtenOp(): Promise<Bericht[]> {
  const artikelen = gebruiktMockdata()
    ? (mockArtikelen as ApiArtikel[])
    : (await apiGet<ApiLijst<ApiArtikel>>("/articles")).data;

  return artikelen
    .map(naarBericht)
    .sort((a, b) => b.gepubliceerdOp.localeCompare(a.gepubliceerdOp));
}

/** Eén bericht op id (FR-02) */
export async function haalBerichtOp(id: number): Promise<Bericht | undefined> {
  if (gebruiktMockdata()) {
    const artikel = (mockArtikelen as ApiArtikel[]).find((a) => a.id === id);
    return artikel ? naarBericht(artikel) : undefined;
  }

  const { data } = await apiGet<ApiItem<ApiArtikel>>(`/articles/${id}`);
  return naarBericht(data);
}
