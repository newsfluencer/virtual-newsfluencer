import { haalBerichtenOp } from "@/lib/api/berichten";
import BerichtKaart from "@/components/bericht/BerichtKaart";
import Hoofdbericht from "@/components/bericht/Hoofdbericht";
import Kopbalk from "@/components/ui/Kopbalk";

/** Nieuwsoverzicht: de nieuwste berichten bovenaan (FR-01) */
export default async function Home() {
  const berichten = await haalBerichtenOp();
  const [eerste, ...rest] = berichten;

  if (!eerste) {
    return (
      <main>
        <Kopbalk />
        <p>Er is nu geen nieuws. Kijk later nog eens.</p>
      </main>
    );
  }

  return (
    <main>
      <Kopbalk />
      <h1 className="visueel-verborgen">Newsfluencer</h1>
      <Hoofdbericht bericht={eerste} />
      {rest.map((bericht) => (
        <BerichtKaart key={bericht.id} bericht={bericht} />
      ))}
    </main>
  );
}
