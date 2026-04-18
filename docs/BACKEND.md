# Backend-Übersicht

Kurze Landkarte des Laravel-Backends (ohne `vendor/`). Ziel: schnell finden, wo welche Verantwortung liegt.

## Verzeichnisbaum `app/`

| Bereich | Rolle |
|--------|--------|
| **`Console/Commands`** | Artisan-Befehle (z. B. Übersetzungen prüfen). |
| **`Data`** | Immutable DTOs (z. B. `CollectedInvoice`). |
| **`Enums`** | Domänen-Enums (Land, Portal-Kategorie, Rechnungsrichtung, …). |
| **`Http/Controllers`** | Dünne HTTP-Endpunkte: PDF-Stream, ZIP-Download, Exporte, OAuth-Webhooks, API v1. |
| **`Http/Middleware`** | z. B. `SetLocale`. |
| **`Jobs`** | u. a. `RunPortalCollectorJob`, `ProcessUploadedInvoiceJob`, `ExtractInvoicePreviewOcrJob`. |
| **`Livewire/**`** | Interaktive UI-Komponenten pro Seite (Invoices, Portals, Companies, …). |
| **`Models`** | Eloquent + Scout/Activity wo konfiguriert. |
| **`Providers`** | `AppServiceProvider`: Singletons (z. B. `CollectorRegistry`), Integration-Hydration, Gates. |
| **`Services/**`** | Geschäftslogik, Integrationen, keine HTTP-Controller. |
| **`Support`** | Hilfsfunktionen / kleine Utilities. |
| **`View/Components`** | Blade-Komponenten. |

## `app/Services` (Domänen)

| Ordner | Inhalt |
|--------|--------|
| **`Invoices`** | Import, Duplikate, PDF-Text/OCR, Text-Heuristik. |
| **`Collectors`** | Portal-Collector; `CollectorRegistry` + `config/collectors.php`. Ordner u. a. `DE/`, `US/`, `TH/`, `Shipping/`, `Payment/`, `Amazon/`, `Telecom/`. |
| **`Export`** | DATEV/JSON & Co. |
| **`Integrations`** | API-Keys / QuickBooks-Hydration. |
| **`CloudImport`** | Dropbox, Google, … |
| **`Browser`** | Playwright-Sessions für Browser-Portale. |
| **`Companies`**, **`Currency`**, **`Tax`**, **`EInvoice`**, **`Pdf`**, **`QuickBooks`**, **`Analytics`** | jeweils passende Teil-Domäne. |

## Routen (flach unter `routes/`)

| Datei | Zweck |
|--------|--------|
| **`routes/web.php`** | Alle Web-Routen in einer Datei, mit Abschnittskommentaren: Öffentlich → App → Admin → Exporte → Cloud-Import → Profil → Auth. |
| **`routes/auth.php`** | Breeze-Auth (Login, Register, …). |
| **`routes/api.php`** | Sanctum API v1 + öffentlicher Webhook (Inbound E-Mail, throttled). |
| **`routes/console.php`** | Artisan-Schedule (`currency:sync-rates`, `portals:dispatch-due`, Retention, Backup, …). |

Deployment (Plesk): das gesamte Projekt liegt flach in `httpdocs/`, Document-Root zeigt auf `httpdocs/public`.

## Konfiguration (Auswahl)

| Datei | Thema |
|--------|--------|
| **`config/collectors.php`** | Map `collector_key` → Collector-Klasse. |
| **`config/services.php`** | OCR, Playwright, Inbound-Mail, … |
| **`config/permission.php`** | Spatie-Rollen. |
| **`config/scout.php`** | Suche. |

## Typische Datenflüsse

1. **Manueller / Upload-Rechnung**  
   Livewire / Formular → `InvoiceImporter` (+ optional `ProcessUploadedInvoiceJob`).

2. **Portal-Sammellauf**  
   `RunPortalCollectorJob` → `CollectorRegistry` → konkreter `Collector` → `InvoiceImporter`.

3. **Preview-OCR**  
   Livewire → `ExtractInvoicePreviewOcrJob` → Cache → Poll → `InvoiceTextFieldGuesser`.

4. **Öffentliche PDF-Auslieferung**  
   `InvoicePdfController` (Auth + Company-Scope).

5. **Zahlung / Fälligkeit (Dashboard + Rechnungsliste)**  
   `Livewire\Dashboard\PaymentOverview` (Kacheln + Kurzliste), Rechnungs-`Index` mit URL-Parameter `payment` und Mehrfachaktion „Als bezahlt markieren“.

Bei Erweiterungen: neue Collector-Klasse unter `Services/Collectors/…`, Eintrag in `config/collectors.php`, Portal-UI nutzt Registry automatisch.
