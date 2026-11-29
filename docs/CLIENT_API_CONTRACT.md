# Client module API contract — AccountancyToolbox <-> DoliCompta+ Expert

This document describes the REST API of the **client side** (module `accountancytoolbox`,
id 432623) as consumed by the **portal** (module `dolicomptaexpert` / DoliCompta+ Expert,
id 432633), and the endpoints that need to be added to `api_accountancytoolbox.class.php`.

## 1. Transport & security

- All calls go to `https://<client-dolibarr>/api/index.php/accountancytoolbox/...`
- Authentication: `DOLAPIKEY` header, API key of a **dedicated technical user** created on the
  client Dolibarr, with only the accountancytoolbox API rights (no GUI access needed).
- The portal forces `https://` regardless of the stored URL.
- Additional headers sent by the portal, to be verified by the client module:
  - `X-Portal-Name: dolicomptaexpert`
  - `X-Portal-Timestamp: <dol_now()>` (unix seconds)
  - `X-Portal-Signature: hash_hmac('sha256', "<METHOD>|<path>|<timestamp>", "<api key>")`
  - The client module should reject requests whose timestamp is older than a few minutes
    (anti-replay). If the header is absent, keep current behaviour for compatibility.
- Recommended: a constant `ACCOUNTANCYTOOLBOX_PORTAL_ENABLED` on the client side to
  explicitly enable the portal endpoints, off by default.

## 2. Existing endpoints already used by the portal

| Method | Path | Portal usage |
|--------|------|--------------|
| GET  | `/accountancytoolbox/fiscalyears` | fiscal year picker (limit 10) |
| GET  | `/accountancytoolbox/ledgerentries` | paged ledger browsing (`limit` = page size, never the whole dossier) |
| GET  | `/accountancytoolbox/ledgerentries/{id}` | single entry review |
| GET  | `/accountancytoolbox/ledgerentries/{id}/lines` | lines of an entry |
| POST | `/accountancytoolbox/ledgerentrylines/lettering` | lettering from the portal |
| DELETE | `/accountancytoolbox/ledgerentrylines/lettering` | unlettering from the portal |
| GET  | `/accountancytoolbox/trialbalance` | trial balance per period |

## 3. New endpoints proposed for the client module

### GET /accountancytoolbox/portal/ping
Low-cost connectivity + key check. Response: `{"success": true, "dolibarr_version": "20.x", "module_version": "x.y.z"}`

### GET /accountancytoolbox/portal/indicators[?fiscalyear=<id>]
Returns the key indicators of the dossier in a **single lightweight payload**
(the values already computed by the accountancytoolbox boxes), so the portal does
not need to pull the whole accounting:
```json
{
	"unbalanced_entries": 3,
	"tax_deadlines": {"VAT": {"amount": 1234.56, "date": 1735689600}},
	"duplicate_entries": 0,
	"overdue_invoices": 12,
	"ca": {"current": 456789.01, "previous": 432100.00},
	"last_bookkeeping_date": "2025-12-31"
}
```

### POST /accountancytoolbox/portal/declaration
Push of teledeclaration information from the expert to the client Dolibarr:
```json
{
	"type": "liassefiscale",
	"period_start": "2025-01-01",
	"period_end": "2025-12-31",
	"reference": "2025-LF",
	"validated_by": "expert.login",
	"validated_at": "2026-03-31 10:00:00"
}
```
The client module stores it (dedicated table or on the revision feature) and
returns `{"success": true, "id": 123}`.

### GET /accountancytoolbox/export/fec[?start=&end=]
Streamed FEC export (chunked, gzip) so the expert can review the complete
accounting of the client from the portal without a full database pull.

## 4. Client-side permission check
The technical user must be granted, on the client Dolibarr:
- `accountancytoolbox` API access (read),
- `accountancytoolbox` lettering (write) if lettering is allowed from the portal,
- `accounting` journal read.

## 5. Caching agreement
- Indicators: fetched at most every `cache_ttl_indicators` seconds (default 900),
  also refreshed by the portal cron.
- Ledger / trial balance: short TTL (default 300 s), always page-by-page.
- After any write (lettering, declaration push), the portal clears the related
  cache entries for that client only.

## 6. Deadlines endpoint (added in portal v0.2)

### GET /accountancytoolbox/portal/deadlines[?limit=50]
The client module returns its computed upcoming fiscal deadlines (same rules as the
accountancytoolbox `deadlines.php` page: TVA CA3 monthly/quarterly with configurable due
day, IS instalments/balance, CFE, CVAE until 2029, DAS2), **including the responsibility
split** returned by `accountancytoolboxAccountantDue()`:
```json
{
	"deadlines": [
		{"type": "tva", "label": "TVA CA3 mensuelle", "period": "Janvier 2026",
		 "due_date": "2026-02-24", "amount": 1234.56, "byfirm": true},
		{"type": "is", "label": "IS - Acompte", "period": "Année 2026",
		 "due_date": "2026-03-15", "amount": null, "byfirm": false}
	]
}
```
- `byfirm: true` means the cabinet is in charge of the declaration: the portal then
  lists it as "In charge of the firm" and can transmit the declaration reference back
  through `POST /accountancytoolbox/portal/declaration`.
