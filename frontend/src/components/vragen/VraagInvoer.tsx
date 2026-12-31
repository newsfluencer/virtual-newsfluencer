"use client";

import { useState } from "react";
import styles from "./VraagInvoer.module.css";

/** Invoerveld voor een eigen vraag bij een bericht (FR-11) */
export default function VraagInvoer() {
  const [vraag, setVraag] = useState("");

  return (
    <form className={styles.form} onSubmit={(event) => event.preventDefault()}>
      <label htmlFor="vraag" className="visueel-verborgen"></label>
      <input
        type="text"
        id="vraag"
        className={styles.input}
        placeholder="Stel een vraag"
        value={vraag}
        onChange={(event) => setVraag(event.target.value)}
      />
      <button type="submit" className={styles.knop} aria-label="stuur vraag">
        <svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true">
          <path d="M3 4l18 8-18 8v-6l12-2-12-2z" fill="currentColor" />
        </svg>
      </button>
    </form>
  );
}
