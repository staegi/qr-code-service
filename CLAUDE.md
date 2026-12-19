# QR Code Service: Coding Guidelines

Zeichnet QR-Codes für Links, als SVG oder PNG, sonst nichts. Kennt keine
Tische, Artikel oder Läden: Wer ihn betreibt, legt fest, für welche Hosts er
zeichnet und welchem Keycloak-Realm er glaubt. Keine Datenbank. Gemeinsam
genutzt von SWRO und Warehouse+, jeder Betreiber mit eigener Instanz.

Der erste Teil dieser Datei hält fest, was nur für diesen Dienst gilt. Danach folgt
unverändert das Laravel-Regelwerk aus den evosis-Deliverables. Bei Widersprüchen
gilt der projektspezifische Teil.

## Neutral bleiben

- Kein Name, keine Farbe, kein Host und kein Realm eines Betreibers im Code,
  in Texten oder Tests. Was sich je Betreiber unterscheidet, kommt aus der
  Umgebung (`.env.example` listet alles). Testdaten nutzen `example.test`.
- Eine Änderung für einen Betreiber muss für alle passen. Was nur einer
  braucht, wird eine Einstellung mit einer Vorgabe, die für die anderen nichts
  ändert.

## API

- Der Vertrag steht in `docs/api.md`, zuerst ändern und abnehmen, dann umsetzen.
- Endpunkte: `GET /api/v1/qr-codes` (ein Code als Bild),
  `GET /api/v1/label-formats` und `POST /api/v1/labels` (Etiketten als PDF oder
  ZPL), nur mit Keycloak-Token (`staegi/laravel-keycloak-bearer`, Realm und
  Audience aus der Umgebung), 120 Aufrufe pro Minute und Nutzer; ein Aufruf mit
  vielen Etiketten zählt einmal.
- Nur Links auf `QR_ALLOWED_HOSTS` (`*.example.com` für alle Unterdomains),
  damit der Dienst kein freier QR-Generator wird. In Produktion nur `https`.
- Browser anderer Herkunft nur aus `QR_CORS_ORIGINS`, ohne Cookies.
- Fehler, `Accept-Language` und Schutz der API-Doku aus
  `staegi/laravel-api-foundation`. OpenAPI-Attribute an der Action, gemeinsame
  Antworten in `app/OpenApi/` (eigene Klasse, sonst verwechselt swagger-php sie
  mit den Schemas).

## QR-Codes

- Gezeichnet mit `endroid/qr-code` (`QrCodeDrawer`), Fehlerkorrektur „hoch“,
  Vordergrund aus `QR_FOREGROUND` (Vorgabe Schwarz). `size` ist die ganze
  Kantenlänge inklusive Rand. Gleiche Parameter ergeben dasselbe Bild, deshalb
  darf der Browser es einen Tag behalten.
- PNG braucht die PHP-Erweiterung GD (im Image enthalten).

## Etiketten

- Formate stehen in `config/labels.php`, die Frontends lesen sie über
  `GET /api/v1/label-formats`, statt eigene Maße zu pflegen.
- PDF: A4-Bogen als HTML (`resources/views/labels/sheet.blade.php`), Gotenberg
  macht daraus das PDF (`GOTENBERG_URL`, Saloon-Connector in
  `app/Http/Integrations/Gotenberg`). Codes stecken als data-URI im HTML, Text
  nur über `{{ }}`, damit Chromium nichts nachlädt und nichts ausführt.
- ZPL: Der Drucker zeichnet Code und Text selbst (`ZplLabelWriter`), UTF-8 über
  `^CI28`, Steuerzeichen über `^FH` maskiert. Textbreite ist geschätzt, zu
  lange Zeilen enden mit drei Punkten.
- Fremde Dienste nur über Saloon; Tests verbieten ungeplante Aufrufe auch dort.

## Sprache

- Code, Kommentare, Commits und OpenAPI-Beschreibungen auf Englisch.
- Meldungen für Nutzer in `lang/<code>/`. Feldnamen im Nominativ ohne Artikel
  („Link“), damit sie in jede Meldung passen.
- Deutsche Texte: echte Umlaute und ß, keine Gedankenstriche (Halbgeviert- oder
  Geviertstrich), kein Komma direkt vor „und“.

## Tests

- Unit-Tests für `AllowedHosts` (auch Tricks wie fremde Subdomain, ähnliche
  Domain oder `user@host`) und `QrCodeDrawer` (Kantenlänge, Farbe, gleiches
  Bild für gleichen Link), Feature-Tests für den Endpunkt samt Validierung,
  https-Pflicht in Produktion, CORS und Rate Limit je Nutzer (Aufrufe mit dem
  internen Parameter des Betreibers sind ausgenommen).
- Angemeldet über `asFrontend()` in `tests/Pest.php`; `tests/TestCase.php`
  verbietet ungeplante HTTP-Aufrufe.

## Prüfen und Committen

Alles läuft im Container des Projekts (`docker-compose.yml`):

```sh
docker compose run --rm app composer install
docker compose run --rm app vendor/bin/pint --test
docker compose run --rm app vendor/bin/phpstan analyse --memory-limit=1G
docker compose run --rm app composer audit --locked
docker compose run --rm app php artisan test
docker build .
```

Die CI prüft dasselbe mit Mindestabdeckung. Ein Tag `vX.Y.Z` auf `main`
veröffentlicht das Image `ghcr.io/staegi/qr-code-service:X.Y.Z`, Betreiber
pinnen eine Version. Commit-Messages auf Englisch im Imperativ, keine
KI-Attribution.

Die CI prüft das gebaute Image mit Trivy auf behebbare Lücken der Stufe HIGH und
CRITICAL. Abweichend von der Pin-Regel holt `apk upgrade` beim Bauen die aktuellen
Alpine-Pakete, weil Alpine Fixes veröffentlicht, bevor das Basis-Image neu gebaut ist.
Ausnahmen mit Begründung und Ablaufdatum stehen in `.trivyignore.yaml`.
Neue Image-Versionen meldet Renovate (`renovate.json`) montags in einem gemeinsamen Pull Request; Major-Versionen und eine neue PHP-Version bleiben ein bewusster Schritt. Diese Update-PRs sind die einzige Ausnahme vom direkten Commit auf `main`.

## Offene Punkte

- Optionale Bildmarke in der Mitte des Codes, je Betreiber aus der Umgebung,
  wartet auf die Druckvorlage von SWRO.
- SWRO stellt von `swro-qr-code-service` auf dieses Repo um.

# Regelwerk: Laravel (PHP)

Aus `~/Development/evosis/open-api/storage/app/deliverables/rulesets/laravel/de/CLAUDE.md`,
übernommen am 30.10.2026.

## Baseline

- `declare(strict_types=1);` steht am Anfang **jeder** PHP-Datei.
- Ziel-PHP-Version aus `composer.json`; nutze die Sprachmittel, die sie hergibt
  (typed properties, Enums, `readonly`, Konstruktoren-Promotion, Match).
  `config.platform.php` in `composer.json` nennt die PHP-Version der
  Produktion, damit `composer update` auf einem neueren lokalen PHP keine
  Pakete zieht, die dort nicht laufen.
- Typisiere alles: Parameter, Rückgaben und Properties bekommen Typen. Für
  Arrays und Collections ergänzen PHPDoc-Generics (`array<int, User>`,
  `Collection<int, User>`) die Typinformation.
- Formatierung macht **Laravel Pint** (Preset `laravel`), nicht die Hand. Pint
  steht mit exakter Version in `composer.json`, neue Regeln kommen mit einem
  eigenen Commit statt nebenbei mit einem Update.
- Statische Analyse mit **PHPStan/Larastan**, Ziel Level max, mindestens
  Level 8; neue Fehler werden behoben, nicht per Baseline versteckt.
- **Toter Code** (ungenutzte Methoden, Properties, Importe) wird von **PHPStan**
  erkannt und entfernt, nicht liegengelassen.

## Architektur

- **Dünne Controller.** Ein Controller nimmt den Request, delegiert und gibt eine
  Antwort zurück. Fachlogik gehört in dedizierte Klassen (Actions, Services), die
  ohne Framework testbar sind, nicht in den Controller und nicht ins Model.
- **Validierung über Form Requests.** Keine `$request->validate()`-Blöcke im
  Controller für nicht-triviale Regeln; ein `FormRequest` kapselt `rules()` und
  Autorisierung.
- **Config statt `env()`.** `env()` wird ausschließlich in `config/*`-Dateien
  aufgerufen. Im übrigen Code liest man Werte über die typisierten Getter der
  `Config`-Fassade (`Config::string()`, `Config::integer()`, `Config::boolean()`,
  `Config::array()`). `config()` liefert `mixed`, das PHPStan auf hoher Stufe zu
  Recht nicht durchlässt.
- **Enums statt magischer Strings.** Feste Wertemengen (Status, Typen, Rollen)
  sind `backed enums`, keine losen Strings.
- **Immutable, wo es geht.** Werteobjekte und DTOs `readonly`; keine
  veränderlichen globalen Zustände.
- **Langlaufendes raus aus dem Request.** Mails, externe Calls und teure
  Verarbeitung laufen als queued Jobs; Jobs sind idempotent und klein.
- **Ein Image, mehrere Rollen.** Laufen Webserver, Queue-Worker und Scheduler
  aus demselben Image, passt der Healthcheck zu jeder Rolle. Ein Healthcheck,
  der nur den PHP-FPM-Port prüft, meldet jeden Worker als krank; auch der des
  Basis-Images zählt.

## Eloquent und Datenbank

- **Kein N+1.** Beziehungen, die in einer Schleife gelesen werden, vorher per
  `with()` eager-loaden. `Model::shouldBeStrict(! app()->isProduction())` im
  `AppServiceProvider` meldet außerhalb der Produktion Lazy Loads, verworfene
  Attribute beim Mass Assignment und Zugriffe auf nicht geladene Attribute.
- **Mass Assignment absichern.** `$fillable` bewusst pflegen (oder `$guarded`);
  niemals ungefiltert `$request->all()` in `create()`/`update()`.
- **Casts nutzen** für Datumsangaben, Enums, JSON und Booleans, statt im Code
  manuell zu konvertieren.
- **Migrations sind vorwärtsgerichtet und reversibel.** Jede Migration hat ein
  sinnvolles `down()`. Fremdschlüssel und Indizes werden explizit gesetzt.
- **Anfragen gehören ins Model/Repository**, nicht verstreut in Controller. Nutze
  den Query Builder mit gebundenen Parametern; niemals Nutzereingaben in rohes SQL
  interpolieren.
- **Mehrschritt-Schreibvorgänge atomar.** Zusammengehörige Schreibzugriffe in
  `DB::transaction()` kapseln, damit kein halber Zustand persistiert wird.

## Sicherheit

- **Autorisierung explizit.** Zugriffe über Policies/Gates absichern; verlasse
  dich nicht darauf, dass eine Route „eh nur intern" aufgerufen wird.
- **Mass-Assignment- und SQL-Injection-Schutz** wie oben; keine rohen Queries mit
  Nutzereingaben.
- **Öffentliche Endpunkte begrenzen.** Jede Route, die ohne Anmeldung erreichbar
  ist, bekommt ein Rate Limit (`RateLimiter::for` und `throttle`-Middleware),
  Formulare zusätzlich einen Schutz gegen Bots.
- **Keine Geheimnisse im Repo.** Zugangsdaten in `.env`; `.env.example` hält die
  Struktur ohne echte Werte.
- **Keine Debug-Ausgaben** in abgegebenem Code: kein `dd`, `dump`, `var_dump`,
  `ray`, `print_r`. Fehler und Diagnose laufen über das Logging.

## Tests

- **Feature-Tests** für Endpunkte (`getJson`/`postJson` gegen echte Routen),
  **Unit-Tests** für isolierte Fachlogik.
- **Factories** für jedes Model, damit Testdaten ausdrucksstark und wartbar sind.
- Tests laufen gegen eine **echte, migrierte Testdatenbank**, möglichst mit
  derselben Engine wie in Produktion (SQLite nur, wenn Verhaltensgleichheit
  gesichert ist), nicht gegen gemockte Datenbanken. Läuft die Suite auf SQLite,
  laufen Migrationen und Seeder zusätzlich gegen die Produktions-Engine: SQLite
  ignoriert etwa Stringlängen und meldet zu lange Werte nicht.
- **Architekturtests** mit Pest (`arch()`) halten die Baseline fest: kein `dd`,
  `dump` oder `var_dump`, `env()` nur in `config/`, kein `config()`-Helper in
  `app/`, `declare(strict_types=1)` überall. Eine Regel, die nur hier steht,
  wird vergessen, ein roter Test nicht.
- Die Pipeline misst die **Testabdeckung** und hat eine Mindestschwelle
  (`php artisan test --coverage --min=…`). Die Schwelle wird angehoben, nie
  gesenkt.
- Tests prüfen das **beobachtbare Verhalten**, nicht die interne Umsetzung.
- Neues Verhalten und jeder gefixte Bug bekommen einen Test. Vor „fertig": die
  Suite lokal grün sehen.

## Konventionen

- Namensgebung nach Laravel-Standard: Models im Singular, Tabellen im Plural,
  Route-Namen und Übersetzungs-Keys konsistent.
- Ausführbarer Code gehört nicht nach `routes/*` außer der Routendefinition selbst.
- Artisan-Commands sind dünn: sie delegieren an dieselbe Fachlogik wie der Rest.

## Bibliotheken

Bewährte, verbreitete Bibliotheken für typische Aufgaben. Schlage aktiv daraus
vor, wenn eine Aufgabe danach verlangt; die Entscheidung trifft der Nutzer
(siehe globales Regelwerk). Prüfe zuerst, was das Projekt schon nutzt.

- **Pest** als Test-Runner mit lesbarer Syntax.
- **Laravel Sanctum** für API-Tokens und SPA-Authentifizierung (first-party).
- **Laravel Horizon** für Queue-Monitoring auf Redis.
- **Laravel Telescope** für lokales Debugging, nicht in Produktion.
- **Saloon** für saubere Integrationen externer APIs.
- **spatie/laravel-permission** für Rollen und Berechtigungen.
- **spatie/laravel-medialibrary** für Datei- und Bild-Uploads.
- **lorisleiva/laravel-actions** für Fachlogik als eigenständige, testbare
  Action-Klassen statt dicker Controller.
- **darkaonline/l5-swagger** für OpenAPI-Doku aus PHP-Attributen direkt am Code.
- **league/flysystem-aws-s3-v3** als S3-Treiber für die Storage-Fassade, damit
  Dateien im Objektspeicher landen statt auf der Festplatte.
- **sentry/sentry-laravel** für Error-Monitoring in Produktion.
- **php-amqplib** um Messages an RabbitMQ/AMQP zu produzieren, etwa für den
  Austausch zwischen Services. Konsumiere solche Queues aber nicht mit PHP,
  langlebige Prozesse sind nicht sein Modell; überlasse das einem anderen
  Runtime oder nutze ReactPHP.
