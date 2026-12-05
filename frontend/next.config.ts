import path from "node:path";
import { loadEnvConfig } from "@next/env";
import type { NextConfig } from "next";

// Eén .env voor het hele project, in de hoofdmap van de repository (zie .example.env).
// Next.js leest standaard alleen env-bestanden in frontend/. Deze regel leest ../.env.
// "true" als laatste argument is nodig: Next.js heeft frontend/ dan al ingelezen,
// en zonder opnieuw laden zou ../.env worden overgeslagen. Gevolg: alleen ../.env telt;
// env-bestanden in frontend/ worden genegeerd. In de Docker-build bestaat ../.env
// niet; dan blijven de waarden uit het Dockerfile staan.
loadEnvConfig(
  path.resolve(process.cwd(), ".."),
  process.env.NODE_ENV !== "production",
  console,
  true,
);

const nextConfig: NextConfig = {
  output: "export",
  images: { unoptimized: true }, // beeldoptimalisatie vraagt een server
  trailingSlash: true, // /bericht/123/ wordt /bericht/123/index.html
};

export default nextConfig;
