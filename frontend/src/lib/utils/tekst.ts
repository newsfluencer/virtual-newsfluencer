/**
 * Zet de body uit de API om naar losse alinea's, zonder HTML.
 * Twee of meer <br /> achter elkaar = nieuwe alinea; één <br /> = spatie.
 * Overige HTML-tags worden verwijderd, zodat er nooit HTML op de pagina komt.
 */
export function bodyNaarAlineas(body: string): string[] {
  return body
    .split(/<\/(?:p|h3|li)>|(?:<br\s*\/?>\s*){2,}/i)
    .map((alinea) =>
      alinea
        .replace(/<br\s*\/?>/gi, " ")
        .replace(/<[^>]*>/g, "")
        .replace(/\s+/g, " ")
        .trim(),
    )
    .filter((alinea) => alinea.length > 0);
}

/**
 * Zet "2026-11-30 15:03:33" om naar een ISO-datum.
 * Aanname: de backend slaat de tijd op in UTC (navragen bij het backend-team).
 */
export function naarIsoDatum(datum: string): string {
  const iso = datum.includes("T") ? datum : `${datum.replace(" ", "T")}Z`;
  const resultaat = new Date(iso);
  return Number.isNaN(resultaat.getTime()) ? datum : resultaat.toISOString();
}

/**
 * Splitst alinea's in losse zinnen, voor het voorlezen (FR-04) en later bijwijzen (FR-21).
 * Een zin eindigt op . ! of ? gevolgd door een spatie.
 */
export function naarZinnen(alineas: string[]): string[] {
  return alineas
    .flatMap((alinea) => alinea.split(/(?<=[.!?])\s+/))
    .map((zin) => zin.trim())
    .filter((zin) => zin.length > 0);
}
