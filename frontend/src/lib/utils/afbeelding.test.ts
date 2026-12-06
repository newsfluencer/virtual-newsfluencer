import { describe, expect, it } from "vitest";
import type { Bericht } from "@/types/bericht";
import { fotoVan, VERVANGENDE_FOTO } from "./afbeelding";

const bericht: Bericht = {
  id: 1,
  titel: "Testbericht",
  alineas: ["Tekst."],
  bron: { naam: "NOS", url: "https://nos.nl" },
  gepubliceerdOp: "2026-12-06T09:00:00.000Z",
};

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
