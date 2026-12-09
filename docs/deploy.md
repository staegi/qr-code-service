# Betrieb

Jeder Betreiber startet eine eigene Instanz. Das Image ist PHP-FPM auf Port 9000,
davor ein Webserver mit FastCGI. Ein Beispiel mit nginx liegt in
[`deploy/compose.yaml`](deploy/compose.yaml) und [`deploy/nginx.conf`](deploy/nginx.conf).

1. `.env` aus `.env.example` anlegen: `APP_KEY` (`php artisan key:generate --show`),
   `APP_URL`, `KEYCLOAK_ISSUER`, `KEYCLOAK_AUDIENCE`, `QR_ALLOWED_HOSTS`, bei
   Aufrufen direkt aus dem Browser `QR_CORS_ORIGINS`, für die API-Doku
   `API_DOCS_USERNAME` und `API_DOCS_PASSWORD`.
2. `QR_CODE_SERVICE_VERSION` auf eine veröffentlichte Version setzen, nie `latest`.
3. `docker compose up -d`, danach `curl http://127.0.0.1:8090/up` (200).

Die Tokens müssen die Audience aus `KEYCLOAK_AUDIENCE` tragen. In Keycloak
dafür bei den Clients, die den Dienst aufrufen, einen Audience-Mapper anlegen.
