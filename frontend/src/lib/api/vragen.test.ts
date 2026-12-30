import { describe, expect, it } from "vitest";
import { stelVraag } from "./vragen";

describe("stelVraag", () => {
  it("geef status en standaard antwoord", async () => {
    const antwoord = await stelVraag(1, "Wat is de NOS?");
    expect(antwoord.status).toBe("answered");
    expect(antwoord.tekst).toContain(
      "Dit is een testantwoord op je vraag: Wat is de NOS?",
    );
  });
});
