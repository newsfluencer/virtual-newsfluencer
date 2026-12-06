import type { Bericht } from "@/types/bericht";

/** Getoond zolang de backend geen geldige afbeelding levert */
export const VERVANGENDE_FOTO = "/images/geen-foto.svg";

/** De foto van een bericht, of de vervangende afbeelding als die er niet is */
export function fotoVan(bericht: Bericht): string {
  return bericht.afbeelding ?? VERVANGENDE_FOTO;
}
