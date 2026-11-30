import type { NextConfig } from "next";

const nextConfig: NextConfig = {
  output: "export",
  images: { unoptimized: true }, // beeldoptimalisatie vraagt een server
  trailingSlash: true, // /bericht/123/ wordt /bericht/123/index.html
};

export default nextConfig;
