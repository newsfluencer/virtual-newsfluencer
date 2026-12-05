import type { Bericht } from "@/types/bericht";
import styles from "./BerichtKaart.module.css";
import Link from "next/link";

type Props = {
  bericht: Bericht;
};

/** Eén bericht in het nieuwsoverzicht (FR-01) */
export default function BerichtKaart({ bericht }: Props) {
  const datum = new Date(bericht.gepubliceerdOp).toLocaleDateString("nl-NL", {
    day: "numeric",
    month: "long",
  });

  return (
    <article className={styles.kaart}>
      <h2 className={styles.titel}>
        {bericht.titel}
        <Link href={`/bericht/${bericht.id}/`}>{bericht.titel}</Link>
      </h2>
      <p className={styles.info}>
        {bericht.bron.naam} . {datum}
      </p>
    </article>
  );
}
