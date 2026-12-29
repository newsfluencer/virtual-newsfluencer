import { describe, expect, it } from "vitest";
import type { Bericht } from "@/types/bericht";
import { afbeeldingUrl, fotoVan, VERVANGENDE_FOTO } from "./afbeelding";

const bericht: Bericht = {
  id: 1,
  titel: "Testbericht",
  alineas: ["Tekst."],
  bron: { naam: "NOS", url: "https://nos.nl" },
  gepubliceerdOp: "2026-12-06T09:00:00.000Z",
};

describe("afbeeldingUrl", () => {
  it("maakt van een bestandsnaam een volledig adres", () => {
    expect(afbeeldingUrl("foto.jpg")).toBe("/storage/articles/foto.jpg");
  });

  it('geeft undefined bij een oud artikel met "1"', () => {
    expect(afbeeldingUrl("1")).toBeUndefined();
  });

  it("geeft undefined als er geen afbeelding is", () => {
    expect(afbeeldingUrl(null)).toBeUndefined();
  });
});

describe("fotoVan", () => {
  it("geeft de vervangende afbeelding als het bericht geen foto heeft", () => {
    expect(fotoVan(bericht)).toBe(VERVANGENDE_FOTO);
  });

  it("geeft de foto van het bericht als die er is", () => {
    expect(fotoVan({ ...bericht, afbeelding: "/fotos/1.jpg" })).toBe(
      "/fotos/1.jpg",
    );
  });
});
