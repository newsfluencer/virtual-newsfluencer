import { describe, expect, it } from "vitest";
import { bodyNaarAlineas, naarIsoDatum } from "./tekst";

describe("bodyNaarAlineas", () => {
  it("splitst bij twee <br /> achter elkaar in alinea’s", () => {
    const body = "Eerste alinea.<br />\n<br />\nTweede alinea.";
    expect(bodyNaarAlineas(body)).toEqual(["Eerste alinea.", "Tweede alinea."]);
  });

  it("maakt van één <br /> een spatie", () => {
    expect(bodyNaarAlineas("Regel een<br />regel twee")).toEqual([
      "Regel een regel twee",
    ]);
  });

  it("verwijdert overige HTML, zodat er nooit HTML op de pagina komt", () => {
    expect(
      bodyNaarAlineas("<script>alert(1)</script>Tekst <b>vet</b>"),
    ).toEqual(["alert(1)Tekst vet"]);
  });

  it("laat lege alinea’s weg", () => {
    expect(bodyNaarAlineas("<br /><br /><br />Tekst<br /><br />")).toEqual([
      "Tekst",
    ]);
  });
});

describe("naarIsoDatum", () => {
  it("zet een datum zonder tijdzone om naar ISO in UTC", () => {
    expect(naarIsoDatum("2026-11-30 15:03:33")).toBe(
      "2026-11-30T15:03:33.000Z",
    );
  });

  it("laat een ISO-datum ongemoeid", () => {
    expect(naarIsoDatum("2026-11-30T15:13:06.000000Z")).toBe(
      "2026-11-30T15:13:06.000Z",
    );
  });

  it("geeft een onleesbare datum ongewijzigd terug", () => {
    expect(naarIsoDatum("geen datum")).toBe("geen datum");
  });
});
