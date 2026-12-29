import type { Bericht } from "@/types/bericht";

/** Getoond zolang de backend geen geldige afbeelding levert */
export const VERVANGENDE_FOTO = "/images/geen-foto.svg";

/** Adres van de opslag van de backend; zonder instelling "/storage" */
const STORAGE_URL = process.env.STORAGE_URL || "/storage";

/** Maakt van de bestandsnaam uit de API een volledig adres */
export function afbeeldingUrl(image: string | null): string | undefined {
  if (!image || !image.includes(".")) {
    return undefined;
  }
  return `${STORAGE_URL}/articles/${image}`;
}

/** De foto van een bericht, of de vervangende afbeelding als die er niet is */
export function fotoVan(bericht: Bericht): string {
  return bericht.afbeelding ?? VERVANGENDE_FOTO;
}
