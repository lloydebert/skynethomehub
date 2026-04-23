# SkyNet — Home Management PWA

Single-household family home management app. Calendar, chores (with points/rewards), grocery list, per-device dashboards. Home Assistant integration and Google Calendar sync arrive in later phases.

See `docs/superpowers/specs/2026-04-22-skynet-design.md` for the full design.
See `docs/superpowers/plans/` for implementation plans (1A → 1D).

## Local Development

Requirements: PHP 8.3+, Composer, Node 20+, SQLite.

```bash
cp .env.example .env
composer install
php artisan key:generate
npm install
npm run build
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Visit http://localhost:8000 and the setup wizard will greet you.

Tests:

```bash
php artisan test
```

## Docker Deployment (behind existing SWAG reverse proxy)

Prerequisites: a working SWAG container on a domain with valid Let's Encrypt certs, attached to a Docker network named `swag`.

1. Clone this repo onto your Docker host.
2. Copy `.env.docker.example` to `.env` and edit `APP_URL` to your chosen subdomain (e.g. `https://skynet.yourdomain.tld`).
3. Build and boot:
   ```bash
   docker run --rm -v "$(pwd):/app" -w /app composer:2 composer install --no-interaction
   docker compose build
   docker compose up -d
   docker compose exec app php artisan key:generate --force
   docker compose exec app php artisan migrate --seed --force
   ```
4. Copy `docker/swag/skynet.subdomain.conf` into your SWAG container at `/config/nginx/proxy-confs/skynet.subdomain.conf`:
   ```bash
   docker cp docker/swag/skynet.subdomain.conf swag:/config/nginx/proxy-confs/
   docker exec swag nginx -s reload
   ```
5. Ensure `skynet.yourdomain.tld` resolves to your server (split DNS or public DNS).
6. Visit `https://skynet.yourdomain.tld/`. You'll land on the setup wizard.

## First-run setup

1. Create the first adult (email + password + name + avatar).
2. (Optional) Add other adults — or invite them later via settings in a future plan.
3. Add kids (name + avatar + optional 4-digit PIN).
4. Set timezone.
5. Name and classify this device (Personal / Tablet-Personal / Kiosk).
6. You're in.

## Registering additional devices

From a second device, visit the same URL. You'll be redirected to `/register-device`. Enter any adult's email+password, name the device, pick its kind.

## Kiosk mode

After registering a device as `kiosk`, to physically lock it down:
- **Android tablet:** install Fully Kiosk Browser, point its start URL at the SkyNet URL, enable kiosk-lock.
- **iPad:** open the PWA, then Settings → Accessibility → Guided Access → enable.

## Roadmap

- [x] 1A — Foundation & Auth (this plan)
- [ ] 1B — Core Features (calendar, chores, rewards, grocery)
- [ ] 1C — Dashboards & Real-Time
- [ ] 1D — PWA & Deployment polish
- [ ] 2 — Home Assistant integration
- [ ] 3 — Google Calendar sync
- [ ] 4 — Web Push notifications
- [ ] 5 — Kitchen timer & alarms
