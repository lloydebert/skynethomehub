# Reverb on Windows — dev loop

For iterating on `grocery_peek`, `PinGateModal`, or any other 1C₁ / 1C₂ surface that depends on WebSocket broadcasting.

## Prerequisites

- Host PHP 8.3 with the `zip` extension and `cacert.pem` configured. See `memory/plan_1b_progress.md` for the one-time setup.
- `.env` contains the Reverb local-dev values. If the publish step wrote remote-ish defaults, override them for local dev:
  ```
  BROADCAST_CONNECTION=reverb
  REVERB_APP_ID=skynet
  REVERB_APP_KEY=<any 16-hex, e.g. 0123456789abcdef>
  REVERB_APP_SECRET=<any 32-hex>
  REVERB_HOST=127.0.0.1
  REVERB_PORT=8080
  REVERB_SCHEME=http
  VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"
  VITE_REVERB_HOST=127.0.0.1
  VITE_REVERB_PORT=8080
  VITE_REVERB_SCHEME=http
  QUEUE_CONNECTION=database   # or 'sync' — see below
  ```

## Four-terminal loop

1. **Laravel app**
   ```
   php artisan serve --host=127.0.0.1 --port=8000
   ```

2. **Queue worker** (needed only when `QUEUE_CONNECTION=database`)
   ```
   php artisan queue:work --tries=3
   ```
   Alternative: set `QUEUE_CONNECTION=sync` in `.env` for a three-terminal loop. Broadcasting becomes synchronous with the dispatching request — fine for dev.

3. **Reverb server**
   ```
   php artisan reverb:start --host=127.0.0.1 --port=8080
   ```

4. **Vite dev server** — picks up `VITE_REVERB_*` at request time (so env edits take effect on next browser reload)
   ```
   npm run dev
   ```

## Smoke procedure

1. Seed a kiosk `Device` row (use `php artisan tinker` or the registration flow).
2. Open `http://127.0.0.1:8000` in two Chrome tabs.
   - Tab A: authenticate as adult, navigate to `/grocery`.
   - Tab B: set the `skynet_device` cookie to the kiosk device's encrypted JSON cookie, navigate to `/`. The kiosk dashboard should render `grocery_peek` + `avatar_strip`.
3. DevTools → Network → WS (both tabs): one WebSocket connection each to `ws://127.0.0.1:8080/app/<REVERB_APP_KEY>`.
4. In Tab A, add a grocery item. Tab B's `grocery_peek` updates within ~2 seconds.

### If the WS connection is missing

- Check `window.Echo` in DevTools console — should be populated.
- Ensure `npm run dev` is running (the built `public/build/` assets bake env at build time; `dev` injects live).
- Confirm `REVERB_APP_KEY` matches between `.env` (server) and `VITE_REVERB_APP_KEY` (client).

## Container smoke (production-shape)

Once SWAG is configured with `swag/proxy-confs/skynet-ws.subdomain.conf`:

```
docker compose up -d
docker compose ps                 # four healthy services: app, web, queue, reverb
docker compose exec app php artisan tinker
> \App\Events\ChoreCompleted::dispatch(1, 2, 3);
> exit
docker compose logs queue --tail 20  # shows the broadcast job processed
wscat -c wss://skynet-ws.<household-domain>/app/<REVERB_APP_KEY>  # handshake succeeds
```

If SWAG rejects the WS upgrade, confirm:
- The `Upgrade` / `Connection: upgrade` headers are present in the proxy-conf.
- The `skynet` compose project is on the shared `swag` external network (the proxy-conf resolves `skynet-reverb` by Docker service name over this network).

## Test-env isolation

`phpunit.xml` sets `BROADCAST_CONNECTION=null` so Pest never tries to reach Reverb. Regular `php artisan test` runs stay fast and Reverb-free.

Dusk broadcasting tests (`tests/Browser/KioskGroceryPeekBroadcastTest.php` — once added in 1C₁'s Task 23) start Reverb as a side-process within `setUp` and kill it in `tearDown`; `.env.dusk.local` should contain `QUEUE_CONNECTION=sync` to bypass the queue worker for Dusk.
