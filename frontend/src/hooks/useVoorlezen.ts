"use client";

import {
  useCallback,
  useEffect,
  useMemo,
  useRef,
  useState,
  useSyncExternalStore,
} from "react";
import { naarZinnen } from "@/lib/utils/tekst";

export type VoorleesStatus = "gestopt" | "spreekt" | "gepauzeerd";

// Ondersteunt deze browser spraaksynthese? Verandert niet tijdens het bezoek.
const geenAbonnement = () => () => {};
const browserOndersteunt = () => "speechSynthesis" in window;
const serverOndersteunt = () => true; // tijdens de build: knop tonen

/**
 * Leest tekst voor met de spraaksynthese van de browser (Web Speech API).
 * Elke zin is een aparte uiting, omdat Chrome lange teksten na ongeveer
 * 15 seconden afbreekt. Na pauze gaat het verder bij de zin waar het was (FR-04).
 */
export function useVoorlezen(alineas: string[], snelheid = 1) {
  const zinnen = useMemo(() => naarZinnen(alineas), [alineas]);
  const ondersteund = useSyncExternalStore(
    geenAbonnement,
    browserOndersteunt,
    serverOndersteunt,
  );
  const [status, setStatus] = useState<VoorleesStatus>("gestopt");

  // Welke zin wordt nu voorgelezen
  const zinIndex = useRef(0);
  // Elke start krijgt een nummer; meldingen van een afgebroken ronde negeren we
  const ronde = useRef(0);

  // Stop met voorlezen als de gebruiker de pagina verlaat
  useEffect(() => {
    return () => {
      if ("speechSynthesis" in window) window.speechSynthesis.cancel();
    };
  }, []);

  const start = useCallback(() => {
    if (!ondersteund) return;
    const synth = window.speechSynthesis;
    synth.cancel();
    const dezeRonde = ++ronde.current;
    const vanaf = zinIndex.current;

    zinnen.slice(vanaf).forEach((zin, i) => {
      const uiting = new SpeechSynthesisUtterance(zin);
      uiting.lang = "nl-NL";
      uiting.rate = snelheid;
      uiting.onstart = () => {
        if (ronde.current === dezeRonde) zinIndex.current = vanaf + i;
      };
      uiting.onend = () => {
        const laatste = vanaf + i === zinnen.length - 1;
        if (ronde.current === dezeRonde && laatste) {
          zinIndex.current = 0;
          setStatus("gestopt");
        }
      };
      synth.speak(uiting);
    });

    setStatus("spreekt");
  }, [ondersteund, zinnen, snelheid]);

  const pauzeer = useCallback(() => {
    if (!ondersteund) return;
    // cancel in plaats van pause: pause werkt niet betrouwbaar op Android.
    // Bij hervatten begint de huidige zin opnieuw.
    ronde.current++;
    window.speechSynthesis.cancel();
    setStatus("gepauzeerd");
  }, [ondersteund]);

  return { status, ondersteund, start, pauzeer };
}
