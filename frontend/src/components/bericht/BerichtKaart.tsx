import type { Bericht } from "@/types/bericht";
import styles from "./BerichtKaart.module.css";
import Link from "next/link";
import Image from "next/image";
import { fotoVan } from "@/lib/utils/afbeelding";

type Props = {
  bericht: Bericht;
};

/** Eén bericht in het nieuwsoverzicht (FR-01) */
export default function BerichtKaart({ bericht }: Props) {
  return (
    <article className={styles.kaart}>
      <Image
        src={fotoVan(bericht)}
        alt=""
        width={96}
        height={72}
        className={styles.foto}
      />
      <h2 className={styles.titel}>
        <Link href={`/bericht/${bericht.id}/`}>{bericht.titel}</Link>
      </h2>
    </article>
  );
}
