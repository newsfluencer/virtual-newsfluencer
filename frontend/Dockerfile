# ---------- Stage 1: build ----------
FROM node:22-alpine AS build
WORKDIR /app

ENV NEXT_TELEMETRY_DISABLED=1

# Same caching trick as the backend: dependencies first
COPY package.json package-lock.json ./
RUN npm ci

COPY . .

# The pages are generated at build time from the Laravel API.
# Without NEXT_PUBLIC_API_URL or the api_access_key secret the build uses
# the mock data in src/lib/data/ (see src/lib/api/).
ARG NEXT_PUBLIC_API_URL=""
ENV NEXT_PUBLIC_API_URL=${NEXT_PUBLIC_API_URL}

# API_ACCESS_KEY is passed as a build secret: it is only available during
# this RUN step and never ends up in an image layer or in the browser.
RUN --mount=type=secret,id=api_access_key,required=false \
    if [ -s /run/secrets/api_access_key ]; then \
        export API_ACCESS_KEY="$(cat /run/secrets/api_access_key)"; \
    fi \
    && npm run build

# ---------- Stage 2: serve ----------
FROM nginx:1.27-alpine

# nginx fills in ${BACKEND_URL} in /etc/nginx/templates/*.template at start-up,
# so the backend address can be changed through the .env file (FR-INF-05)
ENV BACKEND_URL=http://backend:8000

COPY nginx.conf.template /etc/nginx/templates/default.conf.template
COPY --from=build /app/out /usr/share/nginx/html

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --start-period=10s --retries=3 \
  CMD wget -q --spider http://127.0.0.1/ || exit 1
