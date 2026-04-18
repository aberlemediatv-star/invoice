# IMH Invoicer

Multi-entity invoice collection platform for **IMH Group, Inc.**  
Production URL: **https://invoicer.imh-group.us**

## Stack

- Laravel 13, PHP 8.4+
- Livewire, Volt, Flux UI, Tailwind (via Breeze)
- SQLite (local dev) or **MariaDB** (Plesk production)
- Frankfurter API for daily exchange rates (`currency:sync-rates`)

Backend-Landkarte (Routen, `app/Services`, Jobs): **[docs/BACKEND.md](docs/BACKEND.md)**.

## Local setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install && npm run build
php artisan serve
```

## Plesk deployment

Der **komplette** Laravel-Code (`app/`, `bootstrap/`, `config/`, `public/`, `storage/`, `vendor/`, `composer.json`, …) liegt im Plesk-**Document root**-Ordner — typisch `httpdocs/`. Das ist das **Projektroot**; Pfade wie `php artisan` und Cron laufen immer aus diesem Verzeichnis (`cd …/httpdocs && …`).

**Wichtig für die URL-Erreichbarkeit:** Der Webserver muss Anfragen an Laravels Front Controller leiten.

1. **Empfohlen:** Im Domain-Setup das **Document root** auf **`httpdocs/public`** setzen (nicht nur `httpdocs`). Dann sind `vendor/`, `.env` und andere sensible Ordner **nicht** direkt per URL erreichbar.
2. **Fallback:** Wenn der Hoster das Document root **nur** auf `httpdocs` fixiert, sorgt die mitgelieferte **`.htaccess` im Projektroot** dafür, dass Apache alles nach `public/` weiterreicht (Apache + `mod_rewrite` vorausgesetzt). Bei **nginx** (ohne `.htaccess`) muss die `root`-Direktive trotzdem auf `…/httpdocs/public` zeigen — das ist nur eine Apache-Fallbackdatei.
3. Install **Laravel Toolkit** and PHP **8.4** (or **8.5** when available on host).
4. Configure **MariaDB** database; set in `.env`:
   - `DB_CONNECTION=mysql`
   - `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
5. Setze `APP_URL` in `.env` auf die echte HTTPS-URL der Domain.
6. Run `php artisan migrate --force` and `npm ci && npm run build` (or build locally and deploy `public/build`).
7. **Cron**: `* * * * * cd /var/www/vhosts/example.com/httpdocs && php artisan schedule:run >> /dev/null 2>&1` (Pfad anpassen: immer **Projektroot**, nicht `public/`).
8. **Queue** (optional): `php artisan queue:work` via Supervisor or Plesk task (Arbeitsverzeichnis ebenfalls Projektroot).

## Scheduled tasks

- Daily FX sync: `currency:sync-rates` (also registered in `routes/console.php`).

## Legal & branding

Config: `config/branding.php` — copyright, product name, URLs.  
Public routes: `/privacy`, `/terms`, `/dpa`, `/imprint` (placeholders; replace with counsel-approved text).

## Translations (internal)

- **UI strings**: `lang/*.json` — keys are the English source phrases; values are translated text. `lang/th.json` is the usual reference set (153+ keys).
- **Adding a key**: add the same English key to every `lang/*.json` file (or run your usual bundle/compile flow if you use `scripts/compile_*.php` / `scripts/bundles/` for a locale).
- **Consistency check**: `php artisan translations:verify-json` compares all `lang/*.json` files to `lang/th.json` (override with `--reference=de`) and checks that `config/locales.php` matches `config('app.supported_locales')`. Run in CI before deploy if you want a hard gate.

## License

Proprietary — IMH Group, Inc.
