# P12: keep Node and development dependencies out of the runtime image.
FROM node:24.24.0-alpine3.24@sha256:0a86784c21bbebb1d901d01fcfb06659da580c0d7e81a712d93e4fa2fb3a89f0 AS builder

WORKDIR /app
COPY --chown=root:root package.json package-lock.json ./
RUN npm ci
COPY --chown=root:root . .
ARG VITE_API_BASE_URL=/api
ENV VITE_API_BASE_URL=${VITE_API_BASE_URL}
RUN npm run build

FROM nginx/nginx-unprivileged:1.30.9-alpine3.24-slim@sha256:169b069632fc542f6cee7a4bc7df2c50c27364faa26df14a0fbff44ea2092607 AS runner
# Build-time package patching; runtime USER remains nginx below.
USER root
RUN apk upgrade --no-cache
COPY --chown=root:root nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=builder --chown=root:root /app/dist /usr/share/nginx/html
USER nginx:nginx
EXPOSE 8080
CMD ["nginx", "-g", "daemon off;"]
