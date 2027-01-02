import type { Antwoord } from "@/types/antwoord";

/** Geeft antwoord op een gestelde vraag (UC-05). Tijdelijk een nep-antwoord, tot de backend klaar is */
export async function stelVraag(id: number, vraag: string): Promise<Antwoord> {
  await new Promise((klaar) => setTimeout(klaar, 1000));

  // throw new Error("test");

  return {
    status: "answered",
    tekst: `Dit is een testantwoord op je vraag: ${vraag}`,
  };
}
