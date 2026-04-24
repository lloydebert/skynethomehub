# SkyNet Plan 1C₁ — Real-time Foundation, PIN Modal, Kiosk Widget Host

**Design document**
Date: 2026-04-24
Status: Approved for planning
Spec reference: [`docs/superpowers/specs/2026-04-22-skynet-design.md`](2026-04-22-skynet-design.md) — section numbers below refer to that spec.
Prior plan: [`docs/superpowers/plans/2026-04-23-skynet-1b-core-features.md`](../plans/2026-04-23-skynet-1b-core-features.md) (merged to main at `bd91d78` on 2026-04-23).

---

## 1. Summary

1C₁ is the first half of spec §9 ("Real-time and PWA") — the WebSocket and broadcast-subscription pipe proven end-to-end with exactly one widget subscribed, plus the 1B-deferred PIN modal dispatch-to-display wiring, plus the toast component that spec §10 promised.

It is deliberately scoped smaller than the "1C" described in 1B's §3.2 handoff. Rather than land Reverb *and* all eight widgets *and* the dashboard layout editor in a single branch, 1C₁ proves the real-time transport with one widget (`grocery_peek`) so 1C₂ can build the widget catalog on top of a known-good pipe. This bounds risk: if anything about Reverb-through-SWAG, client Echo configuration, or queue-backed broadcasting needs rework, we find it with a short, cohesive change set.

1C₁ also closes two open 1B carry-overs: Dusk tests 4.2/4.3 (PIN-gated kid→adult reward flow) and the `Livewire\Rewards\Catalog` `kiosk:pin-required` dispatch that today fires into a void because no component listens.

---

## 2. Goals and Non-Goals

### 2.1 Goals
- Reverb runs as a first-class container alongside `app`, `scheduler`, and the new `queue` worker.
- SWAG fronts Reverb on a dedicated `skynet-ws` subdomain via a proxy-conf committed to the repo.
- All 13 event classes from 1B §9.2 implement `ShouldBroadcast`, publish on the `household` public channel, and carry stable `broadcastAs()` names and `broadcastWith()` payloads.
- Laravel Echo + Pusher JS are wired into the Vite bundle; kiosk devices open a WebSocket to SWAG on page load.
- The `grocery_peek` widget subscribes to three grocery events and re-renders on receipt, proving the transport.
- The kiosk device's `/` dashboard renders its seeded layout via a widget host that interprets `dashboard_layouts.config` and lights up `grocery_peek` + `avatar_strip` for real while placeholdering unknown widgets.
- `Livewire\Kiosk\PinGateModal` is mounted once in `layouts.skynet` and is the single listener for `kiosk:pin-required`; on successful PIN verify it re-emits `kiosk:pin-cleared` carrying the originating action name and payload; originating components replay their own action via `#[On('kiosk:pin-cleared')]`.
- `KioskPinGate::ensure()` is wired at every sensitive kiosk action site: `Rewards\Catalog::request` (already present from 1B), plus the four missing sites from 1B §10.2 — `Chores\Index::uncomplete`, `Calendar\EventForm::save` (both branches), and `Calendar\EventForm::delete`.
- `Livewire\Toasts` consumes `$this->dispatch('toast', type:..., message:...)` per spec §10; existing user-feedback emissions in 1B code are converted to this shape.
- Dusk coverage: `AdultRewardFlowWithPinTest`, `PinModalBehaviorTest`, and `KioskGroceryPeekBroadcastTest` all green. The third requires Reverb to run as a side-process under Dusk.

### 2.2 Non-Goals

**Deferred to 1C₂:**
- All widgets other than `grocery_peek`: `today_events`, `upcoming_events`, `my_chores`, `family_chores`, `grocery_list`, `approvals`, `points`.
- Personal and tablet-personal dashboard preset renderers — both render a "Coming in 1C₂" view in 1C₁.
- Dashboard layout editor UI (adult-facing settings screen to reorder + toggle widgets per device).
- Private channels `user.{id}` and `device.{id}`, plus `routes/channels.php` auth callbacks.

**Deferred to 1D (per 1B §2.2):**
- PWA manifest per device, service worker, offline page, update banner.
- Docker-compose + SWAG runbook hardening beyond what 1C₁ requires to run Reverb.

**Deferred to later phases (per spec §4):**
- Home Assistant integration (phase 2), Google Calendar sync (phase 3), Web Push (phase 4), Kitchen timers (phase 5).

---

## 3. Relationship to 1B

### 3.1 Prerequisites from 1B (already shipped)

- All 13 event classes exist in `app/Events/` as plain `Dispatchable` classes.
- `Event::dispatched($class, $matcher)` assertions cover every mutation path — the "1C-readiness contract" from 1B §9.3.
- `KioskSession::markPinVerified()` + `SESSION_KEY_PIN_USER` / `SESSION_KEY_PIN_TIME` — 30s reverify window already implemented.
- `App\Livewire\Kiosk\PinPrompt` — the PIN input component, dispatches `pin.verified` on success.
- `KioskPinGate::ensure($action)` throws `PinRequiredException` when the acting kiosk-kid needs to verify.
- `App\Livewire\Rewards\Catalog::request()` already wraps its `KioskPinGate::ensure('reward.request')` call and dispatches `kiosk:pin-required` on `PinRequiredException` — nothing listens yet. **This is the only site in 1B that calls `KioskPinGate::ensure()`.** 1B §10.2 listed additional gate keys (`chore.uncomplete`, `event.create`, `event.update`, `event.delete`, `own.edit`, `own.delete`) but those call sites were never wired in 1B. 1C₁ adds them as part of the PIN-modal work (§6.5).
- Dusk test infrastructure and Windows workflow (`.env.dusk.local`, isolated SQLite, `resetDuskData()` pattern). See `memory/plan_1b_progress.md` for reusable details.
- Layout `resources/views/layouts/skynet.blade.php` mounted by pages via `#[Layout('layouts.skynet')]`.
- `DeviceContext` resolves the current device from its signed cookie; `dashboard_layouts.config` is seeded per-device per-kind during device registration.

### 3.2 Handoff contract to 1C₂

1C₂ will:
- Build the remaining seven widgets, each declaring its own `#[On('echo:household,<EventClass>')]` listener(s) on top of the transport 1C₁ proves.
- Implement personal + tablet-personal preset renderers in `Dashboard\Index`.
- Add the adult-facing dashboard layout editor.
- Add `user.{id}` and `device.{id}` private channel auth in `routes/channels.php`.

The 1C₁ plan does not pre-stub 1C₂'s widgets or editor. `<x-widget-placeholder>` rendering unknown slot names is the only forward-compatibility affordance.

---

## 4. Broadcasting Infrastructure

### 4.1 Composer dependency

```
composer require laravel/reverb
```

Latest stable on the Laravel 12 track. `php artisan reverb:install` publishes `config/reverb.php` and touches `config/broadcasting.php` to add the `reverb` connection stanza. The published files are committed.

### 4.2 `docker-compose.yml` additions

Two new services. Environment wiring mirrors the `app` service's existing shape.

```yaml
queue:
  build: { context: ., dockerfile: docker/Dockerfile }
  command: php artisan queue:work --tries=3 --timeout=60 --sleep=3
  environment:
    APP_ENV: production
    APP_KEY: ${APP_KEY}
    DB_CONNECTION: sqlite
    DB_DATABASE: /var/www/html/database/database.sqlite
    QUEUE_CONNECTION: database
    BROADCAST_CONNECTION: reverb
    REVERB_APP_ID: ${REVERB_APP_ID}
    REVERB_APP_KEY: ${REVERB_APP_KEY}
    REVERB_APP_SECRET: ${REVERB_APP_SECRET}
    REVERB_HOST: ${REVERB_HOST}
    REVERB_PORT: 443
    REVERB_SCHEME: https
    LOG_CHANNEL: stderr
  volumes:
    - ./database:/var/www/html/database
    - ./database/migrations:/var/www/html/database/migrations
  restart: unless-stopped
  depends_on: [app]

reverb:
  build: { context: ., dockerfile: docker/Dockerfile }
  command: php artisan reverb:start --host=0.0.0.0 --port=8080
  ports:
    # Exposed to the docker-compose network only; SWAG reaches it by service name.
    # No host binding — the public entry is via SWAG.
  environment:
    APP_ENV: production
    APP_KEY: ${APP_KEY}
    DB_CONNECTION: sqlite
    DB_DATABASE: /var/www/html/database/database.sqlite
    BROADCAST_CONNECTION: reverb
    REVERB_APP_ID: ${REVERB_APP_ID}
    REVERB_APP_KEY: ${REVERB_APP_KEY}
    REVERB_APP_SECRET: ${REVERB_APP_SECRET}
    REVERB_SERVER_HOST: 0.0.0.0
    REVERB_SERVER_PORT: 8080
    REVERB_HOST: ${REVERB_HOST}
    REVERB_PORT: 443
    REVERB_SCHEME: https
    LOG_CHANNEL: stderr
  volumes:
    - ./database:/var/www/html/database
  restart: unless-stopped
  depends_on: [app]
```

The `queue` worker serves broadcasting's queue-backed publish path (see §5.4) and any future async job work. The `reverb` service publishes to connected browsers.

The existing `app` service gains two additional environment variables:

```yaml
BROADCAST_CONNECTION: reverb
REVERB_APP_ID: ${REVERB_APP_ID}
REVERB_APP_KEY: ${REVERB_APP_KEY}
REVERB_APP_SECRET: ${REVERB_APP_SECRET}
REVERB_HOST: ${REVERB_HOST}
REVERB_PORT: 443
REVERB_SCHEME: https
```

### 4.3 SWAG vhost

New file at `swag/proxy-confs/skynet-ws.subdomain.conf`, committed to the repo. Operators copy it to their SWAG `proxy-confs` volume per the 1D deployment runbook (or, if using a local dev Docker, bind-mount it directly).

```nginx
server {
    listen 443 ssl;
    listen [::]:443 ssl;
    server_name skynet-ws.*;

    include /config/nginx/ssl.conf;
    client_max_body_size 0;

    location / {
        include /config/nginx/proxy.conf;
        include /config/nginx/resolver.conf;
        set $upstream_app reverb;
        set $upstream_port 8080;
        set $upstream_proto http;
        proxy_pass $upstream_proto://$upstream_app:$upstream_port;

        proxy_http_version 1.1;
        proxy_set_header Upgrade $http_upgrade;
        proxy_set_header Connection "upgrade";
        proxy_read_timeout 3600s;
        proxy_send_timeout 3600s;
    }
}
```

Let's Encrypt handles the cert via SWAG's built-in ACME flow; `skynet-ws` just needs to resolve via the same DNS / SWAG_EXTRA_DOMAINS configuration the `skynet` subdomain already uses.

### 4.4 `.env` additions

`.env.example` and `.env`:

```
BROADCAST_CONNECTION=reverb

REVERB_APP_ID=skynet
REVERB_APP_KEY=<host-generated-16-hex>
REVERB_APP_SECRET=<host-generated-32-hex>
REVERB_HOST=skynet-ws.<household-domain>
REVERB_PORT=443
REVERB_SCHEME=https

# Exposed to the browser via Vite:
VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"
VITE_REVERB_HOST="${REVERB_HOST}"
VITE_REVERB_PORT="${REVERB_PORT}"
VITE_REVERB_SCHEME="${REVERB_SCHEME}"
```

`.env.dusk.local` (used by Dusk per the 1B workflow) adds:

```
BROADCAST_CONNECTION=reverb
REVERB_APP_ID=skynet-dusk
REVERB_APP_KEY=dusklocalkey
REVERB_APP_SECRET=dusklocalsecret
REVERB_HOST=127.0.0.1
REVERB_PORT=8080
REVERB_SCHEME=http
VITE_REVERB_APP_KEY=dusklocalkey
VITE_REVERB_HOST=127.0.0.1
VITE_REVERB_PORT=8080
VITE_REVERB_SCHEME=http
```

### 4.5 Client wiring

New file `resources/js/echo.js`:

```js
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;
window.Echo = new Echo({
  broadcaster: 'reverb',
  key: import.meta.env.VITE_REVERB_APP_KEY,
  wsHost: import.meta.env.VITE_REVERB_HOST,
  wsPort: import.meta.env.VITE_REVERB_PORT,
  wssPort: import.meta.env.VITE_REVERB_PORT,
  forceTLS: import.meta.env.VITE_REVERB_SCHEME === 'https',
  enabledTransports: ['ws', 'wss'],
});
```

Imported from `resources/js/app.js` (existing). NPM additions: `laravel-echo`, `pusher-js`.

### 4.6 `routes/channels.php`

`household` is public; no authorization callback needed. The file exists in Laravel's default skeleton and is loaded automatically. Document this with a comment so 1C₂ has a clear anchor for adding `user.{id}` + `device.{id}` callbacks.

### 4.7 Host-dev loop (Windows)

`php artisan reverb:start` runs directly on the host PHP without Docker. `.env.local` points `REVERB_HOST=127.0.0.1`, `REVERB_PORT=8080`, `REVERB_SCHEME=http`. The Vite dev server picks up the same values via `VITE_REVERB_*`. This is the loop used for iterating on `grocery_peek` and `PinGateModal` during 1C₁ development. Documented in `docs/superpowers/notes/reverb-windows-dev-loop.md`.

---

## 5. Event Class Flipping

### 5.1 Pattern

All 13 classes in `app/Events/` are transformed in one sweep. Example:

```php
<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class ChoreCompleted implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly int $choreId,
        public readonly int $assigneeId,
        public readonly int $completedByUserId,
    ) {}

    public function broadcastOn(): array
    {
        return [new Channel('household')];
    }

    public function broadcastAs(): string
    {
        return class_basename($this);
    }

    public function broadcastWith(): array
    {
        return [
            'choreId' => $this->choreId,
            'assigneeId' => $this->assigneeId,
            'completedByUserId' => $this->completedByUserId,
        ];
    }
}
```

### 5.2 Decisions

- **`broadcastAs()` returns the class basename.** Widget listeners bind via `#[On('echo:household,ChoreCompleted')]`, not the FQCN; this decouples listener markup from namespace.
- **`broadcastWith()` mirrors the constructor verbatim in 1C₁.** No model loading, no payload trimming, no joining. Widgets re-query on signal. 1C₂ can tune payloads if a hot widget proves it needs richer data.
- **Single-element channel list.** Supports multi-channel fanout later (e.g., `user.{assigneeId}` in phase 4) without another interface change.
- **`ShouldBroadcast`, not `ShouldBroadcastNow`.** Events publish via the `database` queue connection (§5.4). Dispatch is cheap; the `queue` worker handles the actual publish to Reverb. Bounded household traffic makes queue pickup latency (typically <100 ms) invisible.

### 5.3 No dispatch-site changes

Every `ChoreCompleted::dispatch(...)` call from 1B is untouched. The interface flip is invisible at the call site. This preserves all existing `Event::dispatched($class, $matcher)` assertions in 1B's 212-test Pest suite.

### 5.4 Queue connection

`QUEUE_CONNECTION=database` is unchanged from 1A/1B. The new `queue` container from §4.2 runs `php artisan queue:work`, consuming jobs from the `jobs` table that `ShouldBroadcast` dispatch populates.

**Dev loop:** on the host, `php artisan queue:work` runs in a second terminal alongside `php artisan reverb:start`. Without it, broadcasts queue but never publish.

### 5.5 Regression safety

- **All 1B `Event::fake()` tests continue to pass.** `Event::fake()` intercepts before the broadcasting layer, so the `ShouldBroadcast` interface is invisible to faked dispatches.
- **Any 1B test that does not use `Event::fake()` is audited** — if it would inadvertently enqueue a job under the new world, `Event::fake()` is added. Sweep is part of the first step in the build sequence.

### 5.6 New unit test

`tests/Unit/BroadcastShapeTest.php` — one Pest test parameterized over the 13 event classes. Asserts:
1. Class implements `ShouldBroadcast`.
2. `broadcastOn()` returns `[new Channel('household')]`.
3. `broadcastAs()` returns the class basename.
4. `broadcastWith()` keys match the constructor's promoted-property names via reflection, and values equal the corresponding property values on a factory-built instance.

---

## 6. PIN Modal Wiring

### 6.1 New component

`App\Livewire\Kiosk\PinGateModal`, mounted once in `resources/views/layouts/skynet.blade.php` near the toast root:

```blade
<livewire:kiosk.pin-gate-modal />
<livewire:toasts />
```

### 6.2 State machine

```
hidden ──────kiosk:pin-required(action, payload, userId?)────▶ showing
showing ─────pin.verified(userId) [matches]──────────────────▶ hidden + emit kiosk:pin-cleared(action, payload)
showing ─────pin.verified(userId) [mismatch]─────────────────▶ showing (ignored)
showing ─────cancel click────────────────────────────────────▶ hidden (no re-emit)
```

### 6.3 Component

```php
namespace App\Livewire\Kiosk;

use App\Services\KioskSession;
use Livewire\Attributes\On;
use Livewire\Component;

class PinGateModal extends Component
{
    public bool $visible = false;
    public ?int $userId = null;
    public ?string $action = null;
    public array $payload = [];

    #[On('kiosk:pin-required')]
    public function open(string $action, ?array $payload = [], ?int $userId = null): void
    {
        $this->userId = $userId ?? app(KioskSession::class)->actingUserId();
        $this->action = $action;
        $this->payload = $payload ?? [];
        $this->visible = true;
    }

    #[On('pin.verified')]
    public function onVerified(int $userId): void
    {
        if (! $this->visible || $this->userId !== $userId) return;
        $action = $this->action;
        $payload = $this->payload;
        $this->visible = false;
        $this->reset(['action', 'payload', 'userId']);
        $this->dispatch('kiosk:pin-cleared', action: $action, payload: $payload);
    }

    public function cancel(): void
    {
        $this->visible = false;
        $this->reset(['action', 'payload', 'userId']);
    }

    public function render()
    {
        return view('livewire.kiosk.pin-gate-modal');
    }
}
```

### 6.4 Blade

`resources/views/livewire/kiosk/pin-gate-modal.blade.php` renders an Alpine-transition-wrapped overlay. When `$visible`, it mounts `<livewire:kiosk.pin-prompt :user-id="$userId" wire:key="pin-prompt-{{ $userId }}" />` (the existing 1A component, unchanged) plus a Cancel button calling `cancel()`. Focus traps on the PIN input via Alpine `x-trap`.

The nested `PinPrompt` dispatches `pin.verified` on success; Livewire 3's event bus delivers it to the parent `PinGateModal`.

### 6.5 Action-site pattern

Every gated action is updated to the same shape. For `Livewire\Rewards\Catalog::request()` (already has `KioskPinGate::ensure()` from 1B) this is a pure replay-listener addition. For the other four action sites (`Chores\Index::uncomplete`, `Calendar\EventForm::save` in create and update branches, `Calendar\EventForm::delete`) 1C₁ **both** adds the `KioskPinGate::ensure()` call **and** wires the replay listener.

Example for `Catalog::request()`:

```php
public function request(int $rewardId): void
{
    $actor = request()->attributes->get('acting_user') ?? auth()->user();
    abort_unless($actor !== null, 403);

    $reward = Reward::findOrFail($rewardId);
    abort_unless(
        Gate::forUser($actor)->allows('request-reward', [$reward, $actor]),
        403
    );

    try {
        app(KioskPinGate::class)->ensure('reward.request');
    } catch (PinRequiredException) {
        $this->dispatch('kiosk:pin-required',
            action: 'reward.request',
            payload: ['rewardId' => $rewardId]);
        return;
    }

    // … existing validate / insert / dispatch RewardRequested logic …
}

#[On('kiosk:pin-cleared')]
public function onPinCleared(string $action, array $payload): void
{
    if ($action !== 'reward.request') return;
    $this->request($payload['rewardId']);
}
```

Sites updated in 1C₁:

| Site | Action key | Payload | Gate call status |
|---|---|---|---|
| `Livewire\Rewards\Catalog::request` | `reward.request` | `{rewardId}` | Already present (1B); 1C₁ only adds the replay listener. |
| `Livewire\Chores\Index::uncomplete` | `chore.uncomplete` | `{choreId}` | 1C₁ adds both. |
| `Livewire\Calendar\EventForm::save` (create branch) | `event.create` | `{formData}` | 1C₁ adds both. |
| `Livewire\Calendar\EventForm::save` (update branch) | `event.update` | `{eventId, formData}` | 1C₁ adds both. |
| `Livewire\Calendar\EventForm::delete` | `event.delete` | `{eventId}` | 1C₁ adds both. |

`formData` rides through the dispatch as an associative array — Livewire 3 serializes nested arrays without issue.

**"own.edit" / "own.delete" are not separate action keys** in 1C₁. 1B §10.2 mentioned them as gate-key concepts; in practice, kid-owned event mutation on a kiosk is already `event.update` / `event.delete` with `EventPolicy::update|delete` deciding authorization (adult OR owner-kid). The PIN gate fires the same whether the actor is editing their own event or another kid's event (the latter is blocked by policy before PIN even matters). Separate `own.*` keys would only be needed if a future entity distinguishes "edit any" from "edit own" within a single component — not applicable in 1B's surfaces. Re-evaluate in 1C₂ or later if a new surface introduces the distinction.

### 6.6 Race and timing

- **User switches mid-modal:** kid A opens the PIN modal, then kid B taps their own avatar and becomes the acting user. When A's PIN verifies, `pin.verified(userIdA)` no longer matches `$this->userId` (which was captured at modal open). The `onVerified` guard drops the event; modal stays visible until explicit Cancel. Rare case, acceptable behavior.
- **30-second reverify window:** `KioskSession::markPinVerified()` runs *before* `PinPrompt` dispatches `pin.verified`. So after a successful verify, if the user closes via Cancel and retries the same action within 30 s, `KioskPinGate::ensure()` no-ops — no second prompt. Tested explicitly.
- **Rate-limit lockout:** `PinPrompt` already enforces 5-wrong-attempts lockout via cache. Unchanged in 1C₁. Tested explicitly.

---

## 7. Toast Component

### 7.1 Contract

Per spec §10. Consumers emit `$this->dispatch('toast', type: ..., message: ...)`. Types: `success`, `info`, `warn`, `error`. Stack max 5; auto-dismiss 4 s (non-error) or 8 s (error); click-to-dismiss always available.

### 7.2 Component

```php
namespace App\Livewire;

use Illuminate\Support\Str;
use Livewire\Attributes\On;
use Livewire\Component;

class Toasts extends Component
{
    public array $toasts = [];

    #[On('toast')]
    public function push(string $type, string $message): void
    {
        $this->toasts[] = [
            'id' => (string) Str::uuid(),
            'type' => in_array($type, ['success', 'info', 'warn', 'error'], true) ? $type : 'info',
            'message' => $message,
        ];
        if (count($this->toasts) > 5) array_shift($this->toasts);
    }

    public function dismiss(string $id): void
    {
        $this->toasts = array_values(array_filter($this->toasts, fn($t) => $t['id'] !== $id));
    }

    public function render()
    {
        return view('livewire.toasts');
    }
}
```

### 7.3 Blade + Alpine

`resources/views/livewire/toasts.blade.php` — fixed-position region (`top-right` on tablet/phone, `top-center` on kiosk via responsive Tailwind classes). Each toast is an Alpine `x-data` island with `x-init` scheduling a `setTimeout` that calls `$wire.dismiss(id)`. Type drives background/border color classes.

### 7.4 Existing emission sweep

Grep every `$this->dispatch(` in `app/Livewire/` and classify:

- **User-feedback** → convert to `dispatch('toast', type: ..., message: ...)`. Inventory:
  - `rewards:request-submitted` → `toast(success, "Request sent for approval.")`
  - Grocery dup ("Already on the list.") → currently `addError`; add a toast alongside (inline error stays for a11y).
  - Rewards approval race error → `toast(error, "Balance changed — can no longer afford this.")`
  - Rewards denial / approval / fulfillment success paths → appropriate toasts.
- **Component re-render signals** → leave untouched. Inventory:
  - `rewards:catalog-changed` — local refresh trigger.
  - `pin.verified` — consumed by `PinGateModal`.
  - `kiosk:pin-required`, `kiosk:pin-cleared` — §6.

### 7.5 Modal interaction

The PIN modal's Cancel, wrong-PIN, and lockout messages stay *inside the modal* as inline errors. Toast-over-modal is visually noisy; inline belongs.

---

## 8. Kiosk Dashboard Widget Host

### 8.1 Replace the placeholder

`App\Livewire\Dashboard\Placeholder` becomes `App\Livewire\Dashboard\Index`. Route remains `/` with the same middleware stack from 1B §11.1:

```php
Route::get('/', Dashboard\Index::class)->name('home');
```

### 8.2 Layout resolution

```php
namespace App\Livewire\Dashboard;

use App\Services\DeviceContext;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.skynet')]
class Index extends Component
{
    public array $layoutConfig = [];
    public string $preset = '';

    public function mount(): void
    {
        $device = app(DeviceContext::class)->current();
        abort_unless($device !== null, 403);
        $this->layoutConfig = $device->dashboardLayout->config ?? [];
        $this->preset = $device->kind;
    }

    public function render()
    {
        return view('livewire.dashboard.index');
    }
}
```

### 8.3 View dispatch

`resources/views/livewire/dashboard/index.blade.php`:

```blade
@if ($preset === 'kiosk')
    <div class="kiosk-grid">
        @foreach ($layoutConfig as $slot)
            @switch($slot['widget'] ?? null)
                @case('grocery_peek')
                    <livewire:widgets.grocery-peek
                        :size="$slot['size'] ?? 'small'"
                        :limit="$slot['limit'] ?? 8"
                        wire:key="grocery-peek" />
                    @break
                @case('avatar_strip')
                    <livewire:kiosk.avatar-strip wire:key="avatar-strip" />
                    @break
                @default
                    <x-widget-placeholder :name="$slot['widget'] ?? 'unknown'" :size="$slot['size'] ?? 'medium'" />
            @endswitch
        @endforeach
    </div>
@else
    <x-dashboard-coming-soon :preset="$preset" />
@endif
```

- `<x-widget-placeholder>` — dimmed card with the widget name and a "Coming soon" label. Preserves visual structure so the kiosk isn't broken during 1C₁'s partial state.
- `<x-dashboard-coming-soon>` — full-page placeholder for personal / tablet-personal devices. Explains that dashboards land in 1C₂ and links to the working feature pages (`/chores`, `/rewards`, `/grocery`, `/calendar`).

### 8.4 `GroceryPeek` widget

```php
namespace App\Livewire\Widgets;

use App\Models\GroceryItem;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

class GroceryPeek extends Component
{
    public string $size = 'small';
    public int $limit = 8;

    #[Computed]
    public function items(): Collection
    {
        return GroceryItem::query()
            ->whereNull('completed_at')
            ->orderByDesc('created_at')
            ->limit($this->limit)
            ->get(['id', 'name', 'added_by_user_id']);
    }

    #[On('echo:household,GroceryItemAdded')]
    #[On('echo:household,GroceryItemCompleted')]
    #[On('echo:household,GroceryItemReopened')]
    public function onGroceryChanged(): void
    {
        unset($this->items); // invalidate the computed cache
    }

    public function render()
    {
        return view('livewire.widgets.grocery-peek');
    }
}
```

### 8.5 Widget view

`resources/views/livewire/widgets/grocery-peek.blade.php` — Tailwind card with:
- Header "Grocery"
- Empty state "Grocery list is clear." when `$this->items->isEmpty()`.
- Otherwise `<ul>` of items with names and added-by avatar dots (using existing `<x-user-avatar>` component from 1A / 1B).
- Entire card wrapped in an anchor to `/grocery`.

### 8.6 Seed check

1A's `DeviceRegistration` seeds `dashboard_layouts.config` for kiosk devices per spec §8.2. Verify the seeded config for kiosk devices includes `grocery_peek` and `avatar_strip`. If not, a one-line tweak is part of step 8 of the build sequence.

---

## 9. Testing

### 9.1 Unit (Pest, `tests/Unit`)

- **`BroadcastShapeTest`** — parameterized over all 13 event classes per §5.6.
- **`ToastsTest`** — push/stack-overflow/dismiss/invalid-type coercion; direct method calls, no HTTP.

### 9.2 Feature (Pest, `tests/Feature`)

- **`PinGateModalTest`**
  - `kiosk:pin-required` with `action` + `payload` + `userId` opens the modal with matching state.
  - `pin.verified` for the matching `userId` closes and re-emits `kiosk:pin-cleared` with the original `action` + `payload`.
  - `pin.verified` for a non-matching `userId` is ignored; modal stays open.
  - `cancel()` closes and does not re-emit.
- **`ActionSiteReplayTest`** (one shape, parameterized over the five action sites in §6.5)
  - Pre-condition: kiosk acting-kid with PIN, `settings.kiosk.require_pin_for_sensitive_actions = true`, outside 30 s reverify window.
  - Invoke the gated method; assert no mutation; assert `kiosk:pin-required` dispatched with correct `action` + `payload`.
  - Simulate `kiosk:pin-cleared` dispatch on the same component; assert the mutation happens and the expected domain event (`ChoreUncompleted` / `EventCreated` / `EventUpdated` / `EventDeleted` / `RewardRequested`) dispatches.
  - Inverse: actor is adult, or setting is off, or within 30 s reverify window → mutation happens on first call, no `kiosk:pin-required` dispatched.
- **`ToastEmissionSweepTest`** — one test per converted 1B emission site: triggering the action dispatches the expected `toast` event.
- **`GroceryPeekTest`** — mount with three open items; assert rendered list + order; assert `#[On(...)]` attributes exist on `onGroceryChanged` via reflection.
- **`DashboardIndexTest`**
  - Kiosk device with layout `[grocery_peek, avatar_strip, unknown1, unknown2]` → assert both real widgets render, two placeholders render.
  - Personal device → assert `<x-dashboard-coming-soon>` renders, no widget host.
- **`QueueBroadcastHandoffTest`** — dispatch `ChoreCompleted` with real `Event::dispatch` (no `Event::fake`); set `QUEUE_CONNECTION=database`; assert a `jobs` row appears; `Artisan::call('queue:work --once')`; assert the row clears. Regression for the queue-worker wiring.

### 9.3 Dusk (`tests/Browser`)

- **`AdultRewardFlowWithPinTest`** — closes 1B carry-over Tasks 4.2/4.3.
  - Seed kid with PIN, adult, reward, kid balance ≥ cost.
  - Browser: visit `/` on a kiosk device, tap kid avatar, navigate to `/rewards`, tap Request on the reward.
  - Assert PIN modal appears, enter correct PIN, assert modal dismisses, assert "Request sent for approval." toast.
  - Assert `reward_redemptions` row in `requested` state.
  - Second browser session as authenticated adult: navigate to `/rewards/approvals`, tap Approve.
  - Assert `reward_redemptions.status = approved`, `points_ledger` debit row exists with `reason = reward_redeemed`.
  - Kiosk session navigates to `/rewards`, asserts reduced balance.
- **`PinModalBehaviorTest`**
  - Wrong PIN once → inline error "Incorrect PIN."
  - Five wrong PINs → lockout message.
  - Clear lockout via cache flush (test helper); correct PIN → modal dismisses.
  - Same gated action attempted within 30 s after a successful verify → no re-prompt.
- **`KioskGroceryPeekBroadcastTest`** — automated cross-browser proof.
  - `setUp`: start `php artisan reverb:start --host=127.0.0.1 --port=8080 --env=dusk.local` as a `Symfony\Component\Process\Process`. Poll port 8080 for readiness (timeout 10 s).
  - `this->browse(function ($bA, $bB) { ... })` — two browsers.
  - `$bA` → `/grocery`, authenticate as adult.
  - `$bB` → `/` on kiosk device (which renders `grocery_peek`).
  - `$bA` types "bread" in QuickAdd, submits. Assert row inserted.
  - `$bB->waitForText('bread', 10)` inside the grocery-peek widget.
  - `tearDown`: stop the Reverb process.
  - **Windows robustness:** the Reverb start command includes `--no-interaction`; stop via `$process->stop(5)`; `setUp` accommodates port-already-in-use by reusing an externally-started Reverb if it responds. Documented in the plan as a likely debugging-session area.

### 9.4 Manual smoke (runbook in the plan, executable via SSH)

- **Container health**: `docker compose up -d`; `docker compose ps` shows four healthy services (`app`, `scheduler`, `queue`, `reverb`).
- **Queue worker sanity**: `docker compose exec app php artisan tinker` → `ChoreCompleted::dispatch(1, 2, 3)`; `docker compose logs queue --tail 20` shows the job processed.
- **SWAG WS upgrade**: `wscat -c wss://skynet-ws.<household-domain>/app/<REVERB_APP_KEY>` handshakes successfully (connection stays open; Reverb responds with a connection-established payload).
- **Cross-browser broadcast** is fully automated by `KioskGroceryPeekBroadcastTest` and does not require manual verification.

### 9.5 CI

`php artisan test` is unchanged as the one-command entry. Dusk remains on-demand via the 1B-established Windows workflow. In-memory SQLite for Pest. The new `QueueBroadcastHandoffTest` uses a file-based SQLite to accommodate the `jobs` table round-trip.

---

## 10. Error Handling

Extends 1B §13:

- **Reverb unavailable on page load** — Livewire Echo configuration retries silently. Widgets render from DB on mount; missed updates re-reconcile on the next user interaction (next page navigation, next polling tick). Spec §11's "lost websocket connection" behavior applies: Livewire auto-reconnects; widgets do not display explicit error UI.
- **Queue worker dies** — jobs pile up in `jobs` table. `restart: unless-stopped` on the container recovers. Manual recovery command: `docker compose restart queue`. Surfaced as a future diagnostics-page metric; for 1C₁, the container log is the trace.
- **PIN modal dismissed without submit** — originating component never receives `kiosk:pin-cleared`; public form properties preserved; the user retries manually. Acceptable.
- **PIN verified but acting user switched mid-flow** — §6.6.
- **Broadcast arrives for a closed page** — Livewire subscription disposed on teardown; browser's WebSocket drops the frame. No state leak.
- **Clock skew on the 30 s reverify window** — window is server-side (`KioskSession::markPinVerified()` stamps `now()`); client cannot influence it.

---

## 11. Build Sequence

Nine steps, each green-at-HEAD before moving on:

1. **Toast sweep** — add `App\Livewire\Toasts`, mount in layout, convert existing user-feedback dispatches, add `ToastsTest` + `ToastEmissionSweepTest`.
2. **PIN modal + action-site replay** — add `PinGateModal`, mount in layout. Add missing `KioskPinGate::ensure()` calls at `Chores\Index::uncomplete`, `Calendar\EventForm::save` (create + update branches), and `Calendar\EventForm::delete`. Update all five gated-action sites (the four new + `Rewards\Catalog::request`) to dispatch `kiosk:pin-required` with payload and listen for `kiosk:pin-cleared`. `PinGateModalTest` + `ActionSiteReplayTest` green.
3. **Dusk `AdultRewardFlowWithPinTest` + `PinModalBehaviorTest`** — closes 1B carry-over. Uses 1B's Dusk workflow unchanged.
4. **Event class `ShouldBroadcast` flip** — sweep all 13 classes; add `BroadcastShapeTest`; audit the 212-test Pest suite for any missing `Event::fake()` calls. No behavior change observable yet.
5. **Queue worker container** — `docker-compose.yml` change; add `QueueBroadcastHandoffTest`; manual smoke via `docker compose exec app php artisan tinker`.
6. **Reverb container + SWAG proxy-conf + `.env` additions** — compose change, commit `swag/proxy-confs/skynet-ws.subdomain.conf`, document in `.env.example`. Smoke: `docker compose up -d && docker compose logs reverb` shows "Reverb started."
7. **Client Echo + Pusher JS** — `composer require laravel/reverb`, `npm install laravel-echo pusher-js`, create `resources/js/echo.js`, import from `app.js`, `npm run build` sanity-checks bundle.
8. **`grocery_peek` widget + `Dashboard\Index` kiosk renderer** — replace `Dashboard\Placeholder`; add `Widgets\GroceryPeek`, placeholder `<x-widget-placeholder>`, `<x-dashboard-coming-soon>`; `GroceryPeekTest`, `DashboardIndexTest` green.
9. **Dusk `KioskGroceryPeekBroadcastTest`** — implement Reverb side-process harness; Windows debugging likely.

Rationale for ordering:
- Steps 1–3 land zero-infra value and close the 1B carry-over first. This ships even if the Reverb work blows up.
- Steps 4–5 introduce the queue worker and broadcasting interface without consumers — a low-risk intermediate checkpoint.
- Steps 6–7 stand up the transport.
- Step 8 is the first consumer.
- Step 9 is the automated proof and the most likely source of iteration time — intentionally last.

---

## 12. Decision Log

Decisions made during brainstorming (2026-04-24) that are not otherwise derivable from spec or code:

- **1C is split into 1C₁ and 1C₂.** 1C₁ proves the real-time transport with one widget and closes 1B carry-overs; 1C₂ builds the widget catalog and layout editor on top.
- **`grocery_peek` is the 1C₁ proof widget.** Smallest surface, three events, no cross-widget dependencies.
- **Only the `household` channel in 1C₁.** Private `user.{id}` / `device.{id}` defer to 1C₂ when personal-device widgets need them.
- **Queue worker container added alongside Reverb.** `ShouldBroadcast` (not `...Now`); jobs flow through `database` queue; async broadcasting is the better default shape for future async work.
- **PIN modal is a root-level singleton in `layouts.skynet`.** Dispatch carries the action name and payload; originating components own replay via `#[On('kiosk:pin-cleared')]`.
- **Kiosk dashboard host scaffolded in 1C₁; personal / tablet-personal defer to 1C₂.** Preserves the kiosk marquee demo without pulling 1C₂'s widget scope forward.
- **Widgets re-query on signal, not hydrate from payload.** 1C₂ can tune payload shape later if a widget proves hot.
- **`broadcastAs()` returns class basename.** Decouples listener markup from namespace.
- **Cross-browser broadcast test is automated** (`KioskGroceryPeekBroadcastTest`), not manual, because the primary developer cannot eyeball it in person during rollout.
- **Toast-over-modal conflicts are avoided** — PIN modal's errors stay inline.
