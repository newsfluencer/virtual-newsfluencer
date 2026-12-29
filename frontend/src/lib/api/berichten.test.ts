import { describe, expect, it } from "vitest";
import { haalBerichtenOp, haalBerichtOp } from "./berichten";

// Vitest leest .env.local niet, dus deze tests gebruiken altijd de mockdata

describe("haalBerichtenOp", () => {
  it("geeft de berichten uit de mockdata, nieuwste eerst", async () => {
    const berichten = await haalBerichtenOp();
    expect(berichten).toHaveLength(3);
    expect(berichten[0].titel).toBe("Voetbalclub uit de regio wint beker");
  });

  it("geeft elk bericht een bron met naam en link (FR-03)", async () => {
    const berichten = await haalBerichtenOp();
    for (const bericht of berichten) {
      expect(bericht.bron.naam).toBe("NOS");
      expect(bericht.bron.url).toMatch(/^https:\/\//);
    }
  });

  it("gebruikt een volledige bronlink ongewijzigd (FR-03)", async () => {
    const bericht = await haalBerichtOp(1);
    expect(bericht?.bron.url).toBe("https://nos.nl/artikel/1");
  });

  it("vult https:// aan als een oud artikel alleen het domein heeft", async () => {
    const bericht = await haalBerichtOp(3);
    expect(bericht?.bron.url).toBe("https://nos.nl");
  });
});

describe("haalBerichtOp", () => {
  it("geeft het bericht met het gevraagde id, met de tekst in alinea’s", async () => {
    const bericht = await haalBerichtOp(1);
    expect(bericht?.titel).toBe(
      "Nieuwe fietsenstalling bij het station is open",
    );
    expect(bericht?.alineas).toHaveLength(3);
  });

  it("geeft undefined als het id niet bestaat", async () => {
    expect(await haalBerichtOp(999)).toBeUndefined();
  });
});
