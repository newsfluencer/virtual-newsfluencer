"use client";

import { useState } from "react";
import styles from "./VraagInvoer.module.css";

/** Invoerveld voor een eigen vraag bij een bericht (FR-11) */
export default function VraagInvoer() {
  const [vraag, setVraag] = useState("");

  return (
    <form className={styles.form} onSubmit={(event) => event.preventDefault()}>
      <label htmlFor="vraag" className={styles.label}>
        Stel een vraag
      </label>
      <input
        type="text"
        id="vraag"
        className={styles.input}
        value={vraag}
        onChange={(event) => setVraag(event.target.value)}
      />
      <button type="submit" className={styles.knop}>
        Stuur vraag
      </button>
    </form>
  );
}
