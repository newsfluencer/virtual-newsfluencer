"use client";

import { useEffect, useRef, useState } from "react";
import { stelVraag } from "@/lib/api/vragen";
import type { Antwoord } from "@/types/antwoord";
import styles from "./VraagInvoer.module.css";

type Props = {
  /** Nummer van het bericht waar de vraag over gaat */
  berichtId: number;
};

/** Invoerveld voor een eigen vraag bij een bericht (FR-11) */
export default function VraagInvoer({ berichtId }: Props) {
  const [vraag, setVraag] = useState("");
  const [antwoord, setAntwoord] = useState<Antwoord | null>(null);
  const [bezig, setBezig] = useState(false);
  const [fout, setFout] = useState(false);
  const antwoordRef = useRef<HTMLDivElement>(null);

  // Scrol naar de wachtmelding of het antwoord
  useEffect(() => {
    if (!bezig && !antwoord && !fout) return;
    antwoordRef.current?.scrollIntoView({
      behavior: "smooth",
      block: "nearest",
    });
  }, [bezig, antwoord, fout]);

  async function verstuur() {
    if (vraag.trim() === "" || bezig) return; // leeg veld of al bezig: niets doen

    setAntwoord(null); // haal het oude antwoord weg (terug naar null)
    setFout(false);
    setBezig(true); // zet bezig aan

    try {
      const resultaat = await stelVraag(berichtId, vraag);
      setAntwoord(resultaat);
    } catch {
      setFout(true); // er ging iets mis
    } finally {
      setBezig(false); // altijd, ook na een fout
    }
  }

  return (
    <>
      <form
        className={styles.form}
        onSubmit={(event) => {
          event.preventDefault();
          verstuur();
        }}
      >
        <label htmlFor="vraag" className="visueel-verborgen">
          Stel een vraag
        </label>
        <input
          type="text"
          id="vraag"
          className={styles.input}
          placeholder="Stel een vraag"
          value={vraag}
          onChange={(event) => setVraag(event.target.value)}
        />
        <button type="submit" className={styles.knop} aria-label="Stuur vraag">
          <svg viewBox="0 0 24 24" width="34" height="34" aria-hidden="true">
            <path d="M3 4l18 8-18 8v-6l12-2-12-2z" fill="currentColor" />
          </svg>
        </button>
      </form>
      <div ref={antwoordRef} className={styles.antwoord} role="status">
        {bezig && <p>Even wachten. Ik zoek het antwoord.</p>}
        {fout && <p>Er ging iets fout. Probeer het nog een keer.</p>}
        {antwoord && <p>{antwoord.tekst}</p>}
      </div>
    </>
  );
}
