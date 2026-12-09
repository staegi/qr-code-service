# QR Code Service API

Status: agreed 2026-10-30, opened to more operators 2026-12-09. Draws QR codes
for links, nothing else: it knows no tables, articles or shops. Each operator runs
an instance with its own realm, hosts and colour. Errors are RFC 9457 problem
details, tokens are Keycloak access tokens of the configured realm and audience.

## QR code image

`GET /api/v1/qr-codes?url={url}&format={format}&size={size}`

| Parameter | Required | Values |
|---|---|---|
| `url` | yes | absolute `https://` link (`http://` only outside production), at most 500 characters |
| `format` | no | `svg` (default) or `png` |
| `size` | no | edge length in pixels, 128 to 2048, default 512; ignored for SVG, which scales freely |

- 200 with the image (`image/svg+xml` or `image/png`). Error correction level is
  "high", so the code survives a coffee stain or a worn sticker.
- `Cache-Control: private, max-age=86400`: the same link always gives the same
  image, so the browser may keep it for a day.
- `?download=1` adds `Content-Disposition: attachment` with a file name from the
  link, for "download QR code" buttons.
- 401 without a valid token, 422 for an invalid parameter (problem details),
  429 above 120 images per minute per user. Calls that the operator's gateway marks as internal
  (`QR_INTERNAL_CALL_PARAMETER`) are not rate-limited.
- Only links to allowed hosts (`QR_ALLOWED_HOSTS`; `*.example.com` allows every
  subdomain, not the domain itself), so the service cannot be used as a general
  QR generator for anything.
- Browsers of other origins only from `QR_CORS_ORIGINS` (GET, no credentials).

Why a GET with the link in the query: the image is a pure function of its
parameters, which makes it cacheable; the length limit keeps the URL far below
what proxies accept.

## Later

- An optional logo of the operator in the middle of the code and a label below
  it, for print sheets.
