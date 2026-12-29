import Image from "next/image";
import Link from "next/link";
import styles from "./Kopbalk.module.css";

type Props = {
  /** Adres voor de terugpijl. Zonder dit staat er het beeldmerk. */
  terugNaar?: string;
};

/** Balk bovenaan elk scherm: beeldmerk op het overzicht, terugpijl op een bericht */
export default function Kopbalk({ terugNaar }: Props) {
  return (
    <header className={styles.kopbalk}>
      {terugNaar ? (
        <Link
          href={terugNaar}
          className={styles.knop}
          aria-label="Terug naar het nieuws"
        >
          <span aria-hidden="true">←</span>
        </Link>
      ) : (
        <Link href="/" className={styles.knop}>
          <Image
            src="/images/app-icoon-small.svg"
            alt="Newsfluencer"
            width={36}
            height={36}
          />
        </Link>
      )}
    </header>
  );
}
