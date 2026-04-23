# SkyNet — Home Management PWA

**Design document**
Date: 2026-04-22
Status: Approved for planning (MVP scope)

## 1. Summary

SkyNet is a family home management Progressive Web App, hosted on the household LAN, for coordinating the family calendar, chores, grocery list, and (in later phases) Home Assistant devices. The app targets a mix of devices: adult phones (Android + iOS), personal tablets (iPad), and a wall-mounted kitchen tablet operating in kiosk mode. Each device has its own named identity and dashboard layout.

The MVP delivers the core "organized family" value: calendar, assigned-and-recurring chores with a points/rewards system, shared grocery list, and per-device dashboards with live updates. Home Assistant integration, Google Calendar sync, Web Push notifications, and kitchen timer/alarms are explicitly out of MVP scope and scheduled as distinct follow-on phases.

## 2. Goals and Non-Goals

### Goals (MVP)

- Keep the family on the same page about what's happening today and who's responsible for what.
- Give the wall-mounted kitchen kiosk a genuinely useful display that anyone standing in the kitchen can interact with — no login.
- Give each adult and each kid a sense of ownership over their chores, with gentle accountability.
- Make the grocery list so low-friction that anyone adds items the moment they think of them.
- Make updates feel instant across devices — adding an item on a phone shows up on the kitchen kiosk in seconds.
- Run entirely on the family's own hardware (Docker on a home server), using the household's existing SWAG reverse proxy for TLS.

### Non-Goals

- Not a commercial product. Single-household. No multi-tenancy, no marketplace.
- Not an external calendar replacement in MVP (Google sync lives in phase 3).
- Not offline-first in MVP. A LAN-only deployment does not need sync queues. Revisit if/when the app is exposed externally.
- Not a home automation dashboard in MVP (Home Assistant integration is phase 2).
- Not a kitchen-timer/alarm appliance in MVP (phase 5).

## 3. Stakeholders and Users

The household:
- 2 adults
- 3 kids (elementary and teen ages — old enough to read, type short text, and tap buttons reliably)

Device mix (MVP target):
- 1 Android tablet (likely wall-mounted in the kitchen as the kiosk)
- 1 iPad (personal family tablet)
- 2 Android phones
- 2 iOS phones
(Exact count may vary; the design does not depend on count — any number of registered devices is fine.)

## 4. Scope and Phasing

### Phase 1 — MVP (scope of this document)

- Calendar (events + categories + attendees; no recurrence in MVP)
- Chores (recurring, assigned, with points; rewards catalog + redemption flow)
- Grocery list (shared, with recent-items autocomplete + auto-archive)
- Per-device dashboards (three presets: kiosk / personal / tablet-personal, with per-device widget tweaks)
- Real-time updates across all connected devices (Laravel Reverb)
- In-app toast notifications (no OS-level or background push)
- Hybrid auth: adults log in with password; kids have PINs; the kitchen kiosk is a shared, tap-an-avatar-to-act device
- PWA installable on all target devices
- LAN-only hosting in Docker, fronted by the household's existing SWAG reverse proxy

### Phase 2 — Home Assistant Integration

- Room-aware light switches on device dashboards (the kitchen kiosk controls kitchen lights, a bedroom kiosk controls that bedroom's lights)
- Entity sync (lights, switches, scripts, scenes, basic sensors)
- Live state updates from HA via HA's websocket API
- Graceful degradation when HA is unreachable

### Phase 3 — Google Calendar Sync

- Per-adult OAuth to Google
- Import selected calendars; merge into the unified family view
- Recurring events flow in from Google (SkyNet does not implement native recurrence rules)
- Optional write-back to a chosen Google calendar

### Phase 4 — Web Push Notifications

- VAPID + per-device push subscriptions
- Notification types for upcoming events, due chores, reward approvals
- Quiet hours per user

### Phase 5 — Kitchen Timer and Alarms

- Multi-timer kitchen UI
- Scheduled alarms that ring on specific kiosk devices
- Optional HA `tts.speak` / `media_player` integration

### Phase 6 — Polish and Deferred Nice-to-Haves

- Offline-first with sync queue (only relevant if external access is added)
- Drag-and-drop widget layout builder
- Additional HA widget types (cameras, climate)
- Allowance / money tracking
- Weekly family digest email

## 5. Architecture and Stack

### 5.1 Topology

```
   Browser / PWA (LAN devices)
             │ HTTPS
             ▼
   SWAG (existing household reverse proxy)
     │  - Terminates TLS with Let's Encrypt cert
     │  - nginx proxy-confs: skynet.subdomain.conf, skynet-ws.subdomain.conf
     │
     ▼
   ┌────────── Docker network (shared with SWAG) ──────────┐
   │                                                       │
   │  app        : php-fpm 8.3 + Laravel (HTTP)            │
   │  web        : small nginx (or Caddy) inside the       │
   │                compose, proxying to app (optional —   │
   │                SWAG can proxy directly to php-fpm)    │
   │  reverb     : Laravel Reverb WebSocket server :8080   │
   │  queue      : php artisan queue:work                  │
   │  scheduler  : php artisan schedule:work               │
   │                                                       │
   │  Volumes:                                             │
   │    skynet_db      → SQLite .db file                   │
   │    skynet_storage → Laravel storage/app               │
   └───────────────────────────────────────────────────────┘
```

Four of the five services (`app`, `reverb`, `queue`, `scheduler`) run the same built Docker image — they differ only in entrypoint command.

### 5.2 Stack

- **Backend:** PHP 8.3, Laravel 11
- **Database:** SQLite (WAL mode), one file on a persistent volume
- **Frontend:** Livewire 3 + Alpine.js + Tailwind CSS 4
- **Real-time:** Laravel Reverb (first-party WebSocket server)
- **PWA:** `vite-plugin-pwa` (Workbox under the hood), with a device-kind-aware manifest
- **Auth:** Laravel's built-in auth (adults) + custom device-session middleware + custom kiosk acting-user session
- **Testing:** Pest (feature + unit), Laravel Dusk (browser tests for critical flows)
- **Base image:** `php:8.3-fpm-alpine`

### 5.3 Key Architectural Decisions

1. **One Laravel app, no microservices.** Everything lives in one codebase. SQLite + Livewire + Reverb on one box is simple to operate and back up.
2. **Device-first identity.** A `Device` is first-class alongside `User`. Every request carries a device session, optionally an authenticated user session, and optionally a kiosk acting-user.
3. **Config-driven permissions.** Kid permissions (can they add grocery items, create events, request rewards) are household settings, not hardcoded — tuneable as kids age without code changes.
4. **Widget-based dashboards.** Dashboards render an ordered list of widgets. New widgets (lights in phase 2, kitchen timer in phase 5) slot in without touching the dashboard framework.
5. **Broadcasting is the backbone of multi-device UX.** Livewire components listen for household-scoped broadcast events; a mutation on any device triggers a re-render on every subscribed device with no custom JavaScript.

### 5.4 Deployment Assumptions (Prerequisites)

- Household already runs SWAG (from linuxserver.io) with at least one domain and working Let's Encrypt certificates.
- A subdomain for SkyNet (e.g., `skynet.yourdomain.tld`) can be created. Split DNS or public DNS both work; LAN-only is fine if you use DNS-01 challenge in SWAG.
- The SkyNet Docker compose is attached to the same Docker network as SWAG.
- Daily cron (on the host) backs up the SQLite `.db` file and the `storage/app/public` volume to a secondary disk or cloud location.

## 6. Data Model

Laravel migrations, SQLite. Field names in `snake_case` per Laravel convention. All tables include `id` (autoincrement) and `timestamps` (`created_at`, `updated_at`) unless noted.

### 6.1 Users

`users`
- `name` (string)
- `role` (enum: `adult` | `kid` | `system`)
- `email` (string, nullable, unique when non-null — adults only)
- `password` (string, nullable — adults only)
- `pin` (string, nullable, hashed — kids only; 4 digits)
- `avatar_color` (string, hex)
- `avatar_emoji` (string — single emoji or icon key)
- `birthday` (date, nullable)

Constraints:
- `role = 'adult'` requires `email` and `password`.
- `role = 'kid'` forbids `email` and `password` (may have `pin`).
- `role = 'system'` is reserved for non-human accounts (e.g., the seeded "Unassigned" user used for reassignment on delete). System users never appear in avatar pickers, cannot act, cannot authenticate, and are hidden from all UI except admin diagnostics.

### 6.2 Devices and Layouts

`devices`
- `name` (string — "Kitchen Wall", "Mom's phone")
- `kind` (enum: `kiosk` | `personal` | `tablet_personal`)
- `owner_user_id` (FK users.id, nullable — null for kiosk, set for personal)
- `last_seen_at` (datetime, nullable)
- `registered_by_user_id` (FK users.id)

Device identity persists in a signed cookie (`skynet_device`) signed with `APP_KEY`. Cookie stores only `device_id`.

`dashboard_layouts`
- `device_id` (FK devices.id, unique)
- `preset` (enum: `kiosk_default` | `personal_default` | `tablet_default` | `custom`)
- `config` (JSON — ordered list of widgets with per-widget settings)

Example `config`:
```json
[
  {"widget": "today_events", "size": "large"},
  {"widget": "family_chores", "size": "medium"},
  {"widget": "grocery_peek", "size": "small", "limit": 8}
]
```

### 6.3 Chores and Rewards

`chore_templates` — adult-curated recurring definitions
- `title` (string)
- `description` (string, nullable)
- `points` (int)
- `category` (string, nullable)
- `cadence_type` (enum: `daily` | `weekdays` | `weekly` | `every_n_days`)
- `cadence_config` (JSON — e.g., `{"day_of_week": "thursday"}`, `{"n": 3}`)
- `assignment_type` (enum: `fixed` | `rotation`)
- `assignment_config` (JSON — either `{"user_id": 4}` or `{"rotation": [3, 4, 5]}`)
- `active` (bool, default true)

`chores` — concrete instances generated by the scheduler
- `chore_template_id` (FK chore_templates.id, nullable — null for ad-hoc)
- `title` (string, denormalized for display stability if template changes)
- `points` (int, denormalized)
- `assigned_user_id` (FK users.id)
- `due_at` (datetime)
- `completed_at` (datetime, nullable)
- `completed_by_user_id` (FK users.id, nullable)

Overdue is computed: `due_at < now() AND completed_at IS NULL`.

`points_ledger` — auditable points history
- `user_id` (FK users.id)
- `delta` (int — positive earn, negative redeem)
- `reason` (enum: `chore_completed` | `reward_redeemed` | `adjustment`)
- `reference_id` (int, nullable — chore_id or redemption_id)
- `note` (string, nullable)

Balance = `SUM(delta) WHERE user_id = ?`.

`rewards` — adult-defined catalog
- `title` (string)
- `description` (string, nullable)
- `cost_points` (int)
- `active` (bool, default true)

`reward_redemptions`
- `user_id` (FK users.id)
- `reward_id` (FK rewards.id)
- `status` (enum: `requested` | `approved` | `denied` | `fulfilled`)
- `requested_at` (datetime)
- `decided_at` (datetime, nullable)
- `decided_by_user_id` (FK users.id, nullable)
- `note` (string, nullable)

### 6.4 Calendar

`events`
- `title` (string)
- `description` (string, nullable)
- `start_at` (datetime)
- `end_at` (datetime, nullable)
- `all_day` (bool, default false)
- `location` (string, nullable)
- `category_id` (FK event_categories.id, nullable)
- `created_by_user_id` (FK users.id)

No native recurrence in MVP. Recurring events arrive in phase 3 via Google Calendar sync.

`event_attendees` (pivot)
- `event_id` (FK)
- `user_id` (FK)
- Composite primary key.

`event_categories`
- `name` (string)
- `color` (string, hex)
- `icon` (string, nullable — icon key)

Seeded at install: School, Sports, Work, Family, Personal.

### 6.5 Grocery

`grocery_items`
- `name` (string)
- `added_by_user_id` (FK users.id)
- `completed_at` (datetime, nullable — soft-complete; visually archived after 24h)

Autocomplete source:
```sql
SELECT name FROM grocery_items
GROUP BY LOWER(name)
ORDER BY MAX(created_at) DESC
LIMIT 20;
```

A scheduled job (daily) deletes rows older than 30 days with `completed_at IS NOT NULL` to keep the table small.

### 6.6 Settings

`settings` — household configuration
- `key` (string, primary key)
- `value` (JSON)

Seeded keys and defaults:
- `grocery.kids_can_add` → `true`
- `calendar.kids_can_create_events` → `false`
- `chores.kids_can_request_rewards` → `true`
- `dashboard.show_overdue_publicly` → `true`
- `kiosk.acting_user_idle_timeout_seconds` → `300`
- `kiosk.require_pin_for_sensitive_actions` → `true`
- `timezone` → prompt during setup wizard

### 6.7 Phase 2+ Table Additions (Reference Only)

Listed for forward-compatibility. Not created in MVP.

- `home_assistant_config` (one row: url, encrypted_token)
- `ha_entities` (cached entity list)
- `google_oauth_tokens` (per-user, encrypted refresh + access tokens)
- `external_calendars`, `external_events`
- `push_subscriptions` (per user + device)
- `timers`, `alarms`

### 6.8 Deletion and Referential Integrity

- Deleting a user is rare but supported. On delete, `chores.assigned_user_id` reassigns to the seeded "Unassigned" user (`role = system`); ledger rows retain historical `user_id` for audit; `devices.owner_user_id` nulls out (device becomes unassigned until re-registered).
- Deleting a chore template cascades only to future-generated chores; past completed chores remain.
- Deleting an event cascades to `event_attendees`.

## 7. Auth and Identity Model

### 7.1 The Three Identity Layers

**Layer 1 — Device session (always present).**
Every browser has a `skynet_device` signed cookie identifying the registered device. Missing or invalid cookie redirects to `/register-device`, which requires an adult to authenticate before completing registration.

**Layer 2 — Authenticated user session (adults on personal devices).**
Standard Laravel session auth. Adults stay logged in indefinitely on their own devices ("remember me" on by default). Kiosk devices have no user session — only a device session.

**Layer 3 — Acting user (who just performed a write).**
- On a `personal` device: `acting_user = authenticated_user`. Implicit.
- On a `kiosk` device: set by tapping an avatar in the "who's using this?" strip. Persists for `kiosk.acting_user_idle_timeout_seconds` of inactivity, then resets.
- Kid PINs are prompted only for "sensitive" actions (reward redemption, editing, etc.) when `kiosk.require_pin_for_sensitive_actions` is true.

### 7.2 Device Registration Flow

1. Unknown device hits any URL.
2. Middleware detects missing/invalid `skynet_device` cookie → redirects to `/register-device`.
3. `/register-device` prompts for an adult email + password (any adult).
4. On success, adult names the device and picks its kind (`kiosk` / `personal` / `tablet_personal`).
5. A `dashboard_layouts` row is created with the preset matching the kind.
6. A new `skynet_device` cookie is issued (1 year lifetime).
7. Redirect to `/`.

### 7.3 Kiosk Acting-User Flow

1. Kiosk dashboard renders, always visible (no login wall).
2. An avatar strip shows all family members.
3. Tapping an avatar sets `acting_user` in a short-lived session.
4. Sensitive actions may prompt for the kid's PIN (if set and required).
5. After the idle timeout, `acting_user` clears automatically.
6. Write actions without an `acting_user` show a toast: "Tap your name to do that."

### 7.4 Authorization Matrix

Laravel policies consult `settings` for kid-permission toggles.

| Action | Adult | Kid (acting on kiosk) |
|---|---|---|
| View dashboards | ✓ | ✓ |
| Complete own chore | ✓ | ✓ |
| Complete someone else's chore | ✓ | ✗ |
| Add/edit chore template | ✓ | ✗ |
| Add grocery item | ✓ | `settings.grocery.kids_can_add` |
| Create event | ✓ | `settings.calendar.kids_can_create_events` |
| Request reward | ✓ (self) | `settings.chores.kids_can_request_rewards` |
| Approve/deny redemption | ✓ | ✗ |
| Register a device | ✓ | ✗ |
| Edit dashboard layout | ✓ | ✗ |
| Edit household settings | ✓ | ✗ |
| Edit reward catalog | ✓ | ✗ |

### 7.5 Kiosk Device Hardening

- Kiosk-kind devices never render destructive buttons (delete chore template, delete user, delete events).
- Adult "maintenance mode" on a kiosk is unlocked via adult password. It grants full edit UI (including destructive actions) on that device for 10 minutes of inactivity, after which it auto-exits. An adult can also exit manually via a "Lock kiosk" button. Maintenance mode is tracked in a separate short-lived server session, not in the device cookie.
- PWA manifest for kiosk-kind devices uses `display: fullscreen`; non-kiosk uses `display: standalone`.
- OS-level kiosk mode (Fully Kiosk Browser on Android, Guided Access on iPad) is required for physical lockdown and documented in the runbook, not solved in code.

### 7.6 First-Run Setup Wizard

On a fresh install with zero users:
1. "Welcome" screen.
2. Create first adult (email, password, name, color, emoji).
3. Optionally add other adults (or invite-code them later).
4. Add kids (name, color, emoji, optional PIN).
5. Set timezone.
6. Register this device (name, kind).
7. Land on dashboard.

## 8. Dashboards and Widgets

### 8.1 Device Binding

Each registered device has one `dashboard_layouts` row. The layout is identified by the preset it started from (`kiosk_default` / `personal_default` / `tablet_default`) and may be customized via reorder + toggle ("custom"). Adults edit layouts from a settings screen listing all devices.

### 8.2 Preset Compositions

**Kiosk (Kitchen Wall) — landscape, shared, no login:**
- `today_events` (large)
- `family_chores` (medium, overdue highlighted)
- `lights` (phase 2 — kitchen lights on this device)
- `grocery_peek` (small)
- `timer_alarm` (phase 5)
- `avatar_strip` (sticky — always present on kiosks)

**Personal (Phone) — portrait, one user, authenticated:**
- `my_chores`
- `upcoming_events` (today + next 2 days)
- `grocery_list` (full, with quick-add)
- `family_chores` (collapsed — "Family at-a-glance")

**Tablet-Personal (iPad) — portrait, one user, authenticated, richer:**
- `today_events` (wide)
- `my_chores` + `family_chores` side-by-side
- `grocery_list` (wide)
- Adult-only: `approvals` (pending redemptions)
- Kid-only: `points` (own balance, progress to next reward)

### 8.3 Widget Vocabulary

Each widget is a Livewire component. Adults can toggle and reorder these per device.

- `today_events` — today's calendar events, size-variant (large for kiosk, compact for phone)
- `upcoming_events` — today + next 2 days ahead, compact list (count configurable per widget, default 2)
- `my_chores` — chores assigned to the acting or authenticated user
- `family_chores` — everyone's chores, overdue on top in red
- `grocery_list` — full list with autocomplete-driven quick-add
- `grocery_peek` — first N items (default 8, configurable per widget), tap to open full list
- `lights` — phase 2, HA-backed, configurable entities per widget
- `timer_alarm` — phase 5, kitchen timer UI
- `points` — kid view: own balance + next-reward progress
- `approvals` — adult view: pending reward redemptions and device registrations
- `avatar_strip` — kiosk-only, always visible, sets acting user

### 8.4 Overdue Visual Treatment

On `family_chores` and on kiosk dashboards specifically, overdue chores are rendered in red and grouped at the top of the list with the assignee's name. This is the `settings.dashboard.show_overdue_publicly = true` behavior. When false, overdue chores hide from the kiosk and only show on the assignee's personal device.

## 9. Real-Time and PWA

### 9.1 Broadcast Channels

- `household` (public) — all devices subscribe. Events: `GroceryItemAdded`, `GroceryItemCompleted`, `ChoreCompleted`, `ChoreAdded`, `EventCreated`, `EventUpdated`, `EventDeleted`.
- `user.{id}` (private) — personal notifications routed to a specific user.
- `device.{id}` (private) — layout or config changes pushed to that device ("your layout changed; reload").

### 9.2 Livewire Integration

Widget components declare their broadcast listeners:
```php
#[On('echo:household,GroceryItemAdded')]
public function refresh(): void { /* component re-renders */ }
```

No custom client JS for real-time. Livewire handles subscription and re-render.

### 9.3 Reverb Configuration

- Runs in its own container on port 8080 inside the Docker network.
- SWAG has a second proxy-conf (`skynet-ws.subdomain.conf`) for WebSocket upgrade on a dedicated subdomain or path.
- Single Reverb app (no multi-tenant concerns for a household).
- Laravel `BROADCAST_CONNECTION=reverb` in `.env`.

### 9.4 PWA Setup

**Manifest:**
- Device-specific manifest URL: `/manifest-{device_id}.webmanifest`
- Kiosk-kind: `display: fullscreen`
- Personal / tablet-personal: `display: standalone`
- Icons at 192, 512, and maskable variants
- `theme_color`, `background_color` per the app theme

**Service worker (`vite-plugin-pwa` + Workbox):**
- App shell (HTML, CSS, JS, icons): `CacheFirst` with version-busting
- API / Livewire update endpoints: `NetworkOnly` in MVP
- `/offline` fallback page for navigation failures
- Auto-update check on each page load; shows "Update available — Reload" banner

**Install UX:**
- Adults: standard browser "Add to Home Screen"
- Kitchen wall tablet: install the PWA, then enable OS-level kiosk mode per the runbook

## 10. Notifications (MVP)

In-app toasts only. No OS-level delivery, no background push, no subscription flow.

- Emitted via Livewire: `$this->dispatch('toast', type: 'success', message: '...')`
- Consumed by a root-level Alpine component that positions and animates toasts
- Toast types: `success`, `info`, `warn`, `error`
- Broadcast toasts (e.g., "Sophie added milk") are filtered per user/device so they don't fire on the originating device

Web Push arrives in phase 4; OS alarms for kitchen timer in phase 5.

## 11. Error Handling

- **Lost websocket connection:** Livewire auto-reconnects; during disconnection, dashboards fall back to on-focus refresh and 30s polling until Reverb reconnects.
- **SQLite locked:** Laravel `DB::transaction(..., attempts: 3)` with exponential backoff. WAL mode makes locks rare.
- **Unauthorized action:** 403 response + explicit toast ("Not allowed — ask an adult"). No silent failures.
- **Invalid device cookie:** redirect to `/register-device`.
- **Malformed dashboard config JSON:** fall back to the preset for the device kind; log the error and surface a warning on the admin settings page.
- **Scheduler missed a tick (server was off):** on next run, generate any missing chores whose `due_at` is in the past, with `due_at` capped at "start of today" to avoid a flood of retroactive chores.
- **Kiosk PIN entry failures:** after 5 consecutive wrong PINs, lock the kid's PIN for 5 minutes; adults can unlock via maintenance mode.

## 12. Testing

- **Pest feature tests** for every Livewire component's public actions (complete chore, add grocery, register device, etc.).
- **Pest unit tests** for the chore scheduler, points calculation, and autocomplete query.
- **Policy tests** for each kid-permission toggle — parameterized over both `settings` states.
- **Laravel Dusk browser tests** for:
  - Device registration flow (fresh install → adult login → name device → land on dashboard)
  - Kiosk acting-user flow (tap avatar → perform action → verify acting-user recorded)
  - Grocery add-from-autocomplete
  - Chore completion updating points ledger
- **Broadcast assertions** use `Event::fake()` — no live Reverb in CI.
- **CI** runs against a fresh in-memory SQLite; migrations must be idempotent.

## 13. Deployment Runbook (Outline)

This outline will be expanded to concrete steps during phase 1 implementation.

1. Clone the SkyNet repo to the Docker host.
2. Copy `.env.example` to `.env`, fill in `APP_KEY`, `APP_URL`, `REVERB_APP_ID/KEY/SECRET`, `TZ`.
3. Attach SkyNet's compose to SWAG's Docker network (`external: true`).
4. Drop `skynet.subdomain.conf` and `skynet-ws.subdomain.conf` into SWAG's `proxy-confs/` directory.
5. Ensure DNS for the chosen subdomain resolves (split DNS on the router or public DNS — either works).
6. `docker compose up -d`.
7. Run migrations and seed: `docker compose exec app php artisan migrate --seed`.
8. First browser visit launches the setup wizard (create first adult, family, devices).
9. Install the PWA on each device. For the kitchen kiosk, additionally enable OS-level kiosk mode (Fully Kiosk Browser for Android; Guided Access for iPad).
10. Schedule a daily host cron to back up `skynet_db` and `skynet_storage` volumes.

## 14. Prerequisites

Must be in place before phase 1 implementation can begin:
- Docker host on LAN, running SWAG with at least one domain and working Let's Encrypt certs
- A subdomain designated for SkyNet (e.g., `skynet.yourdomain.tld`)
- Fully Kiosk Browser installed on the Android tablet intended for kitchen wall mounting (or a decision to use stock Chrome + manual lockdown)
- A backup destination for nightly volume snapshots

## 15. Open Questions

None blocking. Items to revisit at phase boundaries:
- Phase 2: which HA entities should appear on each device's dashboard? Decide during phase 2 design.
- Phase 3: write-back to Google Calendar or read-only? Decide during phase 3 design.
- Phase 4: default quiet hours per kid? Decide during phase 4 design.

## 16. Decision Log

Decisions made during brainstorming, captured here for future reference:

- **MVP scope is thin-slice (calendar + chores + grocery + dashboards)**, not full feature set. Rationale: earlier usable product; integrations (HA, Google) are each non-trivial and easier added once the core data model is stable.
- **Hybrid auth model** (adults password, kids PIN, kiosk tap-and-go). Rationale: matches physical reality of device placement and user age mix.
- **LAN-only for now**, option to expose externally later. Rationale: privacy + simpler cert/OAuth story up front.
- **Laravel + SQLite + Livewire + Alpine + Tailwind + Reverb.** Rationale: one language (PHP), batteries-included, native real-time integration, single DB file for trivial backup.
- **SWAG (existing) for TLS** — no mkcert needed. Rationale: user already runs SWAG, its Let's Encrypt flow gives trusted certs with zero device trust-ceremony.
- **Docker Compose with 4 services sharing one image.** Rationale: simple operational model, cheap to build.
- **Named devices + presets + tweaks** (not full widget builder in MVP). Rationale: 80% of per-device customization need is "which light widget, which size" — doesn't justify a drag-and-drop builder.
- **Real-time everywhere via Reverb.** Rationale: multi-device feels like one system only when updates are instant.
- **Chores are recurring + assigned + with points/rewards.** Rationale: user explicitly chose this over simpler shared todo model.
- **Adults define templates, kids complete own and can request rewards.** Rationale: accountability without chaos.
- **Overdue chores shown in red on shared dashboards.** Rationale: the nudge mechanism is the point of a kitchen display.
- **Grocery list is single shared list with recent-items autocomplete.** Rationale: add-friction is the failure mode; autocomplete attacks it directly. "Kids can add" is a configurable setting.
- **Calendar MVP is simple events + categories + attendees, no native recurrence.** Rationale: recurrence is a rabbit hole; Google sync in phase 3 brings recurring events for free.
- **In-app toasts only in MVP.** Rationale: push needs VAPID + permission UX + service worker subscription — better as its own phase.
- **Offline is minimal in MVP** (shell cached + offline page). Rationale: LAN-only deployment doesn't need sync queues.
