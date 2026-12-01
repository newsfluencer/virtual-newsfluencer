/**
 * Instellingen van de gebruiker (FR-10, FR-15, FR-21).
 * Worden alleen lokaal op het toestel bewaard (RV-03, NFR-07).
 */

export type Lettergrootte = "normaal" | "groot" | "extraGroot";

export type Voorleessnelheid = "langzaam" | "normaal" | "snel";

export interface Instellingen {
  /** Tekst in beeld; uit = de Newsfluencer vertelt (FR-02, FR-17) */
  tekstTonen: boolean;
  lettergrootte: Lettergrootte;
  /** Moeilijke woorden markeren (FR-10) */
  markering: boolean;
  /** De zin die wordt voorgelezen aanwijzen (FR-21) */
  bijwijzen: boolean;
  voorleessnelheid: Voorleessnelheid;
}

export const standaardInstellingen: Instellingen = {
  tekstTonen: true,
  lettergrootte: "normaal",
  markering: true,
  bijwijzen: false,
  voorleessnelheid: "normaal",
};
