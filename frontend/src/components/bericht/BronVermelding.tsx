import type { Bron } from "@/types/bericht";
import styles from "./BronVermelding.module.css";

type Props = {
  bron: Bron;
};

/** Oorspronkelijke bron met link, boven en onder elk bericht (FR-03) */
export default function BronVermelding({ bron }: Props) {
  return (
    <p className={styles.bron}>
      Bron:{" "}
      <a href={bron.url} target="_blank" rel="noopener noreferrer">
        {bron.naam}
      </a>
    </p>
  );
}
