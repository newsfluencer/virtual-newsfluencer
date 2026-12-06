import { haalBerichtenOp } from "@/lib/api/berichten";
import BerichtKaart from "@/components/bericht/BerichtKaart";

/** Nieuwsoverzicht: de nieuwste berichten bovenaan (FR-01) */
export default async function Home() {
  const berichten = await haalBerichtenOp();

  return (
    <main>
      <h1>Newsfluencer</h1>
      <p>Nieuws in makkelijke taal.</p>

      {berichten.map((bericht) => (
        <BerichtKaart key={bericht.id} bericht={bericht} />
      ))}
    </main>
  );
}
