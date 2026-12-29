"use client";

import { useVoorlezen } from "@/hooks/useVoorlezen";
import styles from "./Voorleesspeler.module.css";

type Props = {
  /** De tekst die wordt voorgelezen, per alinea */
  tekst: string[];
};

/** Ronde afspeel- en pauzeknop onderaan, altijd in beeld (FR-04) */
export default function Voorleesspeler({ tekst }: Props) {
  const { status, ondersteund, start, pauzeer } = useVoorlezen(tekst);

  if (!ondersteund) {
    return (
      <p className={styles.melding} role="status">
        Voorlezen werkt niet in deze browser. Je kunt de tekst wel lezen.
      </p>
    );
  }

  const spreekt = status === "spreekt";

  return (
    <div className={styles.speler}>
      <button
        type="button"
        className={styles.knop}
        onClick={spreekt ? pauzeer : start}
        aria-label={spreekt ? "Pauzeren" : "Voorlezen"}
      >
        <svg viewBox="0 0 24 24" width="32" height="32" aria-hidden="true">
          {spreekt ? (
            <path d="M6 5h4v14H6zM14 5h4v14h-4z" fill="currentColor" />
          ) : (
            <path d="M8 5v14l11-7z" fill="currentColor" />
          )}
        </svg>
      </button>
    </div>
  );
}
