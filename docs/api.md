# QR Code Service API

Status: agreed 2026-10-30, opened to more operators 2026-12-09, labels agreed
with SWRO and built 2026-12-10. Draws QR codes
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

## Labels

Labels to stick on things: a QR code with a few lines of text, either as a PDF of
A4 sheets for an office printer or as ZPL for a Zebra label printer. The service
still knows no articles or projects: the caller sends the link and the text of
every label, the service lays them out in the chosen format.

### Formats

`GET /api/v1/label-formats`

```json
{
  "data": [
    { "id": "a4-45x45", "output": "pdf", "layout": "square", "width_mm": 45, "height_mm": 45, "per_page": 24 },
    { "id": "a4-63.5x38.1", "output": "pdf", "layout": "beside", "width_mm": 63.5, "height_mm": 38.1, "per_page": 21 },
    { "id": "a4-38x21.2", "output": "pdf", "layout": "beside", "width_mm": 38, "height_mm": 21.2, "per_page": 65 },
    { "id": "zpl-52x32-300dpi", "output": "zpl", "layout": "beside", "width_mm": 52, "height_mm": 32, "per_page": 1 }
  ]
}
```

- The formats live in the service's configuration, so every frontend offers the
  same list instead of keeping its own measures.
- `a4-45x45` is the layout of the labels Warehouse+ already uses: 4 x 6 on A4,
  each label framed with rounded corners.
- `a4-63.5x38.1` and `a4-38x21.2` are common pre-cut A4 label sheets (3 x 7 and
  5 x 13), without a frame.
- `zpl-52x32-300dpi` is one label of 52 x 32 mm for a 300 dpi Zebra thermal
  transfer printer; the printer draws the code itself.

### Labels

`POST /api/v1/labels`

```json
{
  "format": "a4-45x45",
  "skip": 0,
  "labels": [
    {
      "url": "https://test2.warehouseplus.de/articles/create?barcode=1234567",
      "top": [{ "text": "QID: 1234" }, { "text": "567", "strong": true }],
      "bottom": [[{ "text": "Muster GmbH" }]],
      "edge": [{ "text": "PID: 42" }]
    }
  ]
}
```

A line is a list of parts, so a part can stand out (`strong`), such as the
digits people read out in the warehouse. Which fields a label takes depends on
the layout of its format:

| Layout | Fields |
|---|---|
| `square` | `top`: one line above the code; `bottom`: up to two lines below it; `edge`: one line along the left edge, turned by 90 degrees |
| `beside` | `lines`: up to three lines to the right of the code |

- `url`: as for the QR code image, an allowed host, at most 500 characters.
- Every line at most 60 characters, counted in characters, not bytes; text that
  does not fit the label is cut with an ellipsis rather than wrapped.
- `labels`: 1 to 500.
- `skip`: PDF formats only, the number of labels already used on the first sheet
  (0 to `per_page` - 1), so a half-used sheet can go back into the printer.
- 200 with `application/pdf` for PDF formats, `text/plain; charset=utf-8` with
  one ZPL label after the other for ZPL formats. No caching, labels are printed
  once.
- 422 with problem details for an unknown format, a field the layout does not
  have, too many lines or labels, or a foreign host; the errors name the field
  path (`labels.3.url`), so the caller finds the label.
- 401 as for the QR code image. One call counts once against the limit of 120
  calls a minute, however many labels it carries.
- 500 with problem details when Gotenberg fails; its answer goes to the log,
  not to the caller.
- The code always has error correction "high".
- ZPL is sent as UTF-8 (`^CI28`), so names like „Müller“ print correctly.

Why synchronous: the service stores nothing. 500 labels make at most about 21
pages and take a few seconds. A caller that prints more, or does not want to
wait, runs the call in its own job, as the table service of SWRO does.

How it is made (not part of the contract): ZPL is plain text written by the
service; the code takes at most 45 % of the label width, so the text keeps room,
and text is cut from an estimate of the printer font's width. PDFs are HTML
pages per sheet that Gotenberg turns into a PDF, so the operator runs Gotenberg
next to the service (`GOTENBERG_URL`); without it, ZPL labels still work.

### Later, when an operator needs it

- **Operator logo in the code** (`QR_LOGO`): drawn in the middle of every code
  of that operator, in the QR code image as well as on labels, so a code looks
  the same everywhere. Without it, codes stay as they are.
- **An image beside the code**, such as a customer logo: sent with the request
  as one top-level field `image` (a data URI, PNG or JPEG only, at most 512 KB,
  otherwise 422), used for every label of the call. The service fetches no
  links. Formats that have room for it say so with `"image": true` in the
  format list.
- Further formats (other sizes, 203 dpi printers, a SWRO sticker) when there is
  a template or printer for them.

Reviewed by SWRO on 2026-12-10: agreed with these points. SWRO does not use
labels for now; its table cards stay in its table service.
