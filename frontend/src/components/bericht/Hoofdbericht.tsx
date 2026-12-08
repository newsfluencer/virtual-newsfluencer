import Image from "next/image";
import Link from "next/link";
import { fotoVan } from "@/lib/utils/afbeelding";
import type { Bericht } from "@/types/bericht";
import styles from "./Hoofdbericht.module.css";

type Props = {
  bericht: Bericht;
};

/** Het belangrijkste bericht bovenaan het overzicht: grote foto met de titel erop (FR-01) */
export default function Hoofdbericht({ bericht }: Props) {
  return (
    <article className={styles.hoofdbericht}>
      <Link href={`/bericht/${bericht.id}/`} className={styles.link}>
        <Image
          src={fotoVan(bericht)}
          alt=""
          fill
          sizes="100vw"
          loading="eager"
          className={styles.foto}
        />
        <h2 className={styles.titel}>{bericht.titel}</h2>
      </Link>
    </article>
  );
}
