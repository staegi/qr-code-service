# qr-code-service

Zeichnet QR-Codes für Links, als SVG oder PNG. Laravel 13, keine Datenbank,
Authentifizierung über Keycloak. Gemeinsam genutzt von SWRO und Warehouse+:
jeder Betreiber startet eine eigene Instanz mit eigenem Realm, eigenen Hosts
und eigener Farbe.

- API-Vertrag: [`docs/api.md`](docs/api.md), OpenAPI-Doku unter `/api/documentation`
- Regeln für die Entwicklung: [`CLAUDE.md`](CLAUDE.md)

## Einstellungen

Alles aus der Umgebung, vollständig in [`.env.example`](.env.example):

| Variable | Bedeutung |
|---|---|
| `KEYCLOAK_ISSUER`, `KEYCLOAK_AUDIENCE` | Realm und Audience, deren Tokens gelten |
| `QR_ALLOWED_HOSTS` | Hosts, für deren Links gezeichnet wird, `*.example.com` für alle Unterdomains |
| `QR_CORS_ORIGINS` | Herkunft der Browser, die direkt aufrufen dürfen, leer nur gleiche Herkunft |
| `QR_FOREGROUND` | Farbe der Module als `#rrggbb`, Vorgabe Schwarz |
| `QR_INTERNAL_CALL_PARAMETER` | FastCGI-Parameter, den das eigene Gateway bei Aufrufen zwischen Diensten setzt; die sind vom Rate Limit ausgenommen |

## Lokal

```sh
cp .env.example .env
docker compose run --rm app composer install
docker compose run --rm app php artisan key:generate
docker compose run --rm app php artisan test
```

## Image

Ein Tag `vX.Y.Z` auf `main` veröffentlicht `ghcr.io/staegi/qr-code-service:X.Y.Z`.
Das Image ist PHP-FPM auf Port 9000, davor gehört ein Webserver mit FastCGI
(siehe [`docs/deploy.md`](docs/deploy.md)).
