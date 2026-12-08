import styles from "./AiMelding.module.css";

/** Ai vermelding bij elk bericht (FR-18) */
export default function AiMelding() {
  return (
    <p className={styles.aimelding}>
      Deze tekst is misschien met AI makkelijker gemaakt.
    </p>
  );
}
