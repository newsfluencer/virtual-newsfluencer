import Image from "next/image";
import { notFound } from "next/navigation";
import AiMelding from "@/components/bericht/AiMelding";
import BronVermelding from "@/components/bericht/BronVermelding";
import Kopbalk from "@/components/ui/Kopbalk";
import { haalBerichtenOp, haalBerichtOp } from "@/lib/api/berichten";
import { fotoVan } from "@/lib/utils/afbeelding";
import styles from "./page.module.css";
import Voorleesspeler from "@/components/voorlezen/Voorleesspeler";
import VraagInvoer from "@/components/vragen/VraagInvoer";

type Props = {
  params: Promise<{ id: string }>;
};

// Static export: alleen de pagina's uit generateStaticParams bestaan
export const dynamicParams = false;

/** Vertelt Next.js tijdens de build welke berichtpagina's er moeten komen */
export async function generateStaticParams() {
  const berichten = await haalBerichtenOp();
  return berichten.map((bericht) => ({ id: String(bericht.id) }));
}

/** Berichtpagina: foto, bron, AI-melding, titel en tekst (FR-02, FR-03, FR-18) */
export default async function BerichtPagina({ params }: Props) {
  const { id } = await params;
  const bericht = await haalBerichtOp(Number(id));

  if (!bericht) {
    notFound();
  }

  // Zolang de backend nog geen A2-tekst levert, tonen we de oorspronkelijke tekst
  const tekst = bericht.a2Tekst ?? bericht.alineas;

  return (
    <main>
      <Kopbalk terugNaar="/" />
      <div className={styles.foto}>
        <Image
          src={fotoVan(bericht)}
          alt=""
          fill
          sizes="100vw"
          loading="eager"
        />
      </div>
      <div className={styles.inhoud}>
        <BronVermelding bron={bericht.bron} />
        <AiMelding />
        <h1 className={styles.titel}>{bericht.titel}</h1>
        {tekst.map((alinea, index) => (
          <p key={index}>{alinea}</p>
        ))}
        <BronVermelding bron={bericht.bron} />
        <VraagInvoer berichtId={bericht.id} />
      </div>
      <Voorleesspeler tekst={[bericht.titel, ...tekst]} />
    </main>
  );
}
