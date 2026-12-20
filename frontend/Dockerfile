# syntax=docker/dockerfile:1

# ---------------------------------------------------------------------------
# Base: Node LTS
# ---------------------------------------------------------------------------
FROM node:24-alpine AS base
WORKDIR /app

# ---------------------------------------------------------------------------
# Desarrollo: Vite con HMR; el código se monta como volumen
# ---------------------------------------------------------------------------
FROM base AS dev

# node_modules vive en un volumen propio; se crea con el dueño correcto.
RUN mkdir -p /app/node_modules && chown -R node:node /app

USER node

EXPOSE 5173

# npm install es rápido si nada cambió; mantiene node_modules sincronizado con package-lock.
CMD ["sh", "-c", "npm install --no-audit --no-fund && npm run dev"]

# ---------------------------------------------------------------------------
# Build de producción (etapa futura)
# ---------------------------------------------------------------------------
FROM base AS build

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY . .
ARG VITE_API_URL=""
ENV VITE_API_URL=${VITE_API_URL}
RUN npm run build

# ---------------------------------------------------------------------------
# Producción (gateway): Nginx sin root en 8080; SPA + FastCGI hacia la API
# ---------------------------------------------------------------------------
FROM nginxinc/nginx-unprivileged:1.29-alpine AS prod

COPY docker/nginx.conf /etc/nginx/conf.d/default.conf
COPY docker/security-headers.conf /etc/nginx/snippets/security-headers.conf
COPY --from=build /app/dist /usr/share/nginx/html

EXPOSE 8080
