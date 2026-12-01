import { haalBerichtenOp } from "@/lib/api/berichten";

/**
 * Tijdelijke testpagina voor stap 7: laat zien dat de berichten tijdens de build
 * worden opgehaald. Het echte nieuwsoverzicht (FR-01) volgt in stap 10.
 */
export default async function Home() {
  const berichten = await haalBerichtenOp();

  return (
    <main>
      <h1>Newsfluencer</h1>
      <p>Nieuws in makkelijke taal.</p>

      <h2>Berichten ({berichten.length})</h2>
      <ul>
        {berichten.map((bericht) => (
          <li key={bericht.id}>
            {bericht.titel} – {bericht.bron.naam}
          </li>
        ))}
      </ul>
    </main>
  );
}
