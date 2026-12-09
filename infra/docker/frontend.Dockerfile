FROM node:20-alpine

WORKDIR /app
COPY frontend/package*.json ./
RUN npm install --legacy-peer-deps || true

COPY frontend/ ./

EXPOSE 4200
CMD ["npx", "ng", "serve", "--host", "0.0.0.0", "--port", "4200", "--proxy-config", "proxy.docker.conf.json"]
