# Image development frontend. Kode di-mount dari host (lihat docker-compose.yml di root repo),
# jadi Vite langsung memuat ulang setiap file berubah.
FROM node:22-alpine

WORKDIR /app
EXPOSE 5173

# npm ci hanya kalau package-lock.json berubah sejak instalasi terakhir. npm ci tidak pernah
# menulis ulang package-lock.json, beda dengan npm install.
CMD ["sh", "-c", "if ! sha1sum -c node_modules/.lock.sha1 >/dev/null 2>&1; then npm ci --no-audit --no-fund && sha1sum package-lock.json > node_modules/.lock.sha1; fi && exec npm run dev -- --host 0.0.0.0 --port 5173"]
