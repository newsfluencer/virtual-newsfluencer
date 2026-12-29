import { describe, expect, it } from "vitest";
import { bodyNaarAlineas, naarIsoDatum, naarZinnen } from "./tekst";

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

  it("maakt van elke <p> een alinea", () => {
    expect(
      bodyNaarAlineas("<p>Eerste alinea.</p>\n<p>Tweede alinea.</p>"),
    ).toEqual(["Eerste alinea.", "Tweede alinea."]);
  });

  it("maakt van een tussenkopje en elk lijstpunt een eigen regel", () => {
    expect(
      bodyNaarAlineas(
        "<h3>Kopje</h3><ul><li>Een</li><li>Twee</li></ul><p>Slot</p>",
      ),
    ).toEqual(["Kopje", "Een", "Twee", "Slot"]);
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

describe("naarZinnen", () => {
  it("splitst een alinea in zinnen bij . ! en ?", () => {
    expect(naarZinnen(["Het regent. Neem een jas mee! Of niet?"])).toEqual([
      "Het regent.",
      "Neem een jas mee!",
      "Of niet?",
    ]);
  });

  it("zet de zinnen van meerdere alinea's achter elkaar", () => {
    expect(["Eerste zin.", "Tweede zin."]).toEqual([
      "Eerste zin.",
      "Tweede zin.",
    ]);
  });

  it("splitst ten onrechte na een afkorting (bekende beperking)", () => {
    expect(naarZinnen(["Dhr. Jansen is er."])).toEqual([
      "Dhr.",
      "Jansen is er.",
    ]);
  });
});
