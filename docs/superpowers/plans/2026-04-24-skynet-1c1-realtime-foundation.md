# SkyNet 1C₁ — Real-time Foundation, PIN Modal, Kiosk Widget Host — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use `superpowers:subagent-driven-development` (recommended) or `superpowers:executing-plans` to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Prove the Laravel Reverb WebSocket transport end-to-end with exactly one widget (`grocery_peek`) subscribed on the `household` channel, wire the singleton root-level PIN modal so gated kiosk actions display the PIN prompt and replay after verification, ship the spec §10 toast component, and close 1B carry-over Dusk tests 4.2/4.3.

**Architecture:** The thirteen existing 1B event classes gain `implements ShouldBroadcast` with stable `broadcastAs()` and `broadcastWith()`. A new `queue` worker container drains the resulting jobs from the database queue into a new `reverb` container, which SWAG fronts as the `skynet-ws` subdomain. Laravel Echo + Pusher JS on the client subscribes kiosk pages to `household`. A new `App\Livewire\Widgets\GroceryPeek` component on a new `App\Livewire\Dashboard\Index` kiosk renderer demonstrates live updates. In parallel, a new `App\Livewire\Kiosk\PinGateModal` root component listens for `kiosk:pin-required` dispatches and re-emits `kiosk:pin-cleared` on successful verification; each gated action site (five in total — one present from 1B, four added in this plan) uses a `try/catch(PinRequiredException) { dispatch } + #[On('kiosk:pin-cleared')] replay` shape.

**Tech Stack:** Laravel 12, Livewire 3, Laravel Reverb, Pusher JS, Laravel Echo, Vite, Tailwind CSS, Alpine.js, SQLite, Pest, Laravel Dusk (on ChromeDriver), Docker Compose, SWAG reverse proxy.

**Spec reference:** [`docs/superpowers/specs/2026-04-24-skynet-1c1-realtime-foundation-design.md`](../specs/2026-04-24-skynet-1c1-realtime-foundation-design.md)

---

## Working Assumptions

- You are working from a fresh clone of `main` at `bd91d78` (Plan 1B merged) or a worktree thereof. `php artisan test` shows 212 Pest green + 4 Dusk green on the baseline.
- Windows host with PHP 8.3 + Composer + Node 20 + Docker Desktop is available, matching the 1B Dusk workflow documented in `memory/plan_1b_progress.md`.
- Port 8080 inside the `reverb` container does not conflict with the existing `web` container (`web` binds host 8080 → container 80; `reverb` exposes container 8080 only to the compose network — SWAG reaches it by service name).
- You will commit after every task. Every commit must pass `php artisan test` unless the task explicitly notes otherwise.

---

## File Structure

### Created (new files)

| Path | Responsibility |
|---|---|
| `app/Livewire/Toasts.php` | Root-mounted Livewire component; consumes `toast` events and renders stack. |
| `resources/views/livewire/toasts.blade.php` | Toast stack view (Tailwind + Alpine auto-dismiss). |
| `app/Livewire/Kiosk/PinGateModal.php` | Root-mounted Livewire component; mediates `kiosk:pin-required` → `PinPrompt` → `kiosk:pin-cleared`. |
| `resources/views/livewire/kiosk/pin-gate-modal.blade.php` | Modal overlay view wrapping the existing `PinPrompt`. |
| `app/Livewire/Dashboard/Index.php` | Replaces `Placeholder`; reads device layout, dispatches widget rendering per preset. |
| `resources/views/livewire/dashboard/index.blade.php` | Kiosk widget host + "Coming in 1C₂" branch for personal/tablet presets. |
| `app/View/Components/WidgetPlaceholder.php` | Blade component for unknown-widget slots on the kiosk dashboard. |
| `resources/views/components/widget-placeholder.blade.php` | Dimmed card view. |
| `app/View/Components/DashboardComingSoon.php` | Blade component for personal/tablet preset placeholder. |
| `resources/views/components/dashboard-coming-soon.blade.php` | Explains 1C₂ scope; links to feature pages. |
| `app/Livewire/Widgets/GroceryPeek.php` | The 1C₁ proof widget; listens for three grocery broadcasts. |
| `resources/views/livewire/widgets/grocery-peek.blade.php` | Grocery peek card view. |
| `resources/js/echo.js` | Laravel Echo + Pusher JS bootstrap. |
| `docker/reverb/Dockerfile` | Optional; reuses main Dockerfile if the base image suffices. See Task 13. |
| `swag/proxy-confs/skynet-ws.subdomain.conf` | SWAG vhost for the Reverb WS subdomain. |
| `docs/superpowers/notes/reverb-windows-dev-loop.md` | Developer reference for running Reverb on the Windows host. |
| `tests/Unit/ToastsTest.php` | Unit test for push/overflow/dismiss. |
| `tests/Unit/BroadcastShapeTest.php` | Parameterized reflection test over all 13 event classes. |
| `tests/Feature/PinGateModalTest.php` | Open/verify/cancel/race tests. |
| `tests/Feature/ActionSiteReplayTest.php` | Parameterized over the five gated action sites. |
| `tests/Feature/ToastEmissionSweepTest.php` | Asserts each converted site dispatches a `toast` event. |
| `tests/Feature/GroceryPeekTest.php` | Widget rendering + listener attribute tests. |
| `tests/Feature/DashboardIndexTest.php` | Kiosk renderer + personal/tablet placeholder tests. |
| `tests/Feature/QueueBroadcastHandoffTest.php` | Database queue → `queue:work --once` drains event. |
| `tests/Browser/AdultRewardFlowWithPinTest.php` | Dusk 4.2/4.3 — kid PIN-gated reward → adult approve. |
| `tests/Browser/PinModalBehaviorTest.php` | Dusk error / lockout / 30s reverify. |
| `tests/Browser/KioskGroceryPeekBroadcastTest.php` | Dusk two-browser live-broadcast proof (starts Reverb in `setUp`). |
| `tests/Browser/Concerns/ReverbProcess.php` | Trait — manages `php artisan reverb:start` side-process for Dusk. |

### Modified (existing files)

| Path | Change |
|---|---|
| `routes/web.php` | `DashboardPlaceholder::class` → `Dashboard\Index::class`. |
| `resources/views/layouts/skynet.blade.php` | Mount `<livewire:kiosk.pin-gate-modal />` and `<livewire:toasts />`. |
| `resources/js/app.js` | `import './echo';` after `./bootstrap`. |
| `resources/js/bootstrap.js` | No change required unless it does not exist — see Task 14. |
| `package.json` | Add `laravel-echo`, `pusher-js`. |
| `composer.json` | Add `laravel/reverb`. |
| `config/broadcasting.php` | Add `reverb` connection stanza (published by `reverb:install`). |
| `config/reverb.php` | Published by `reverb:install`; committed verbatim with one `REVERB_HOST` tweak. |
| `routes/channels.php` | File may be newly created by `reverb:install`; add a comment anchoring 1C₂'s private-channel additions. |
| `.env.example` | Reverb + queue connection env additions. |
| `.env.dusk.local` | Reverb localhost env for Task 19. |
| `docker-compose.yml` | Add `queue` and `reverb` services; add Reverb env to `app`. |
| `app/Services/LayoutPresetService.php` | Kiosk preset adds `grocery_peek`. |
| `app/Livewire/Dashboard/Placeholder.php` | Deleted; replaced by `Index.php`. |
| `resources/views/livewire/dashboard/placeholder.blade.php` | Deleted; replaced by `index.blade.php`. |
| `app/Livewire/Rewards/Catalog.php` | Add `#[On('kiosk:pin-cleared')]` replay; convert `rewards:request-submitted` to `toast`. |
| `app/Livewire/Rewards/Approvals.php` | Convert balance-changed error-flash to toast. |
| `app/Livewire/Rewards/Fulfillment.php` | Convert status-change dispatch to toast. |
| `app/Livewire/Rewards/Adjustment.php` | Convert save dispatch to toast. |
| `app/Livewire/Chores/Index.php` | Add `KioskPinGate::ensure('chore.uncomplete')` + `#[On('kiosk:pin-cleared')]` replay. |
| `app/Livewire/Calendar/EventForm.php` | Add `KioskPinGate::ensure('event.create|update|delete')` per branch + replay. |
| `app/Livewire/Grocery/QuickAdd.php` | Emit `toast` alongside inline `dupMessage`. |
| All 13 `app/Events/*.php` | Add `implements ShouldBroadcast`, `broadcastOn`, `broadcastAs`, `broadcastWith`; import channel classes + traits. |
| `resources/views/livewire/rewards/catalog.blade.php` | `dusk="..."` selectors for the Dusk flow. |
| `resources/views/livewire/rewards/approvals.blade.php` | `dusk="..."` selectors. |
| `resources/views/livewire/kiosk/avatar-strip.blade.php` | `dusk="avatar-{id}"` on avatars (if not present from 1B). |

### Deleted

- `app/Livewire/Dashboard/Placeholder.php`
- `resources/views/livewire/dashboard/placeholder.blade.php`

---

## Task 0: Preflight

**Files:**
- None (verification only)

- [ ] **Step 1: Confirm baseline is green**

Run:
```bash
php artisan test
```
Expected: 212 passing. Zero failures. If anything is red, stop and reconcile before proceeding — 1C₁ assumes a clean 1B baseline.

- [ ] **Step 2: Confirm branch hygiene**

Run:
```bash
git status
git log --oneline -3
```
Expected:
- `git status` shows `nothing to commit, working tree clean`.
- `git log` top entry is `bd91d78 test(dusk): 4 browser tests covering adult CRUD, kiosk filtering, chore completion, approval flow` or later.

- [ ] **Step 3: Create plan branch**

Run:
```bash
git switch -c plan-1c1-realtime-foundation
```
Expected: switched to new branch.

- [ ] **Step 4: Ensure `.env.dusk.local` still exists**

Run:
```bash
test -f .env.dusk.local && echo "ok" || echo "MISSING"
```
Expected: `ok`. If `MISSING`, create it per the template in `memory/plan_1b_progress.md` — Task 19 depends on it.

---

## Task 1: Toasts component — unit test

**Files:**
- Test: `tests/Unit/ToastsTest.php`

- [ ] **Step 1: Write the failing unit test**

Create `tests/Unit/ToastsTest.php`:

```php
<?php

use App\Livewire\Toasts;
use Livewire\Livewire;

it('pushes a toast and assigns a unique id', function () {
    $component = Livewire::test(Toasts::class)
        ->call('push', 'success', 'Saved!')
        ->assertSet('toasts', function (array $toasts) {
            expect($toasts)->toHaveCount(1);
            expect($toasts[0]['type'])->toBe('success');
            expect($toasts[0]['message'])->toBe('Saved!');
            expect($toasts[0]['id'])->toBeString()->not->toBeEmpty();
            return true;
        });
});

it('coerces an invalid type to info', function () {
    Livewire::test(Toasts::class)
        ->call('push', 'explosion', 'Uh oh')
        ->assertSet('toasts.0.type', 'info');
});

it('drops the oldest toast when pushing a sixth', function () {
    $c = Livewire::test(Toasts::class);
    for ($i = 1; $i <= 6; $i++) {
        $c->call('push', 'info', "message {$i}");
    }
    $c->assertSet('toasts', function (array $toasts) {
        expect($toasts)->toHaveCount(5);
        expect($toasts[0]['message'])->toBe('message 2');
        expect($toasts[4]['message'])->toBe('message 6');
        return true;
    });
});

it('dismisses a toast by id', function () {
    $c = Livewire::test(Toasts::class)
        ->call('push', 'info', 'one')
        ->call('push', 'info', 'two');

    $firstId = $c->get('toasts.0.id');
    $c->call('dismiss', $firstId)
        ->assertSet('toasts', function (array $toasts) {
            expect($toasts)->toHaveCount(1);
            expect($toasts[0]['message'])->toBe('two');
            return true;
        });
});

it('listens for the toast event', function () {
    Livewire::test(Toasts::class)
        ->dispatch('toast', type: 'error', message: 'Boom')
        ->assertSet('toasts.0.type', 'error')
        ->assertSet('toasts.0.message', 'Boom');
});
```

- [ ] **Step 2: Run the test and confirm it fails**

Run:
```bash
php artisan test tests/Unit/ToastsTest.php
```
Expected: FAIL with `Class "App\Livewire\Toasts" not found`.

- [ ] **Step 3: Commit the failing test**

```bash
git add tests/Unit/ToastsTest.php
git commit -m "test(1c1): toast component unit specs (red)"
```

---

## Task 2: Toasts component — implementation

**Files:**
- Create: `app/Livewire/Toasts.php`
- Create: `resources/views/livewire/toasts.blade.php`

- [ ] **Step 1: Implement the component class**

Create `app/Livewire/Toasts.php`:

```php
<?php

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
        $allowed = ['success', 'info', 'warn', 'error'];
        $this->toasts[] = [
            'id' => (string) Str::uuid(),
            'type' => in_array($type, $allowed, true) ? $type : 'info',
            'message' => $message,
        ];
        if (count($this->toasts) > 5) {
            array_shift($this->toasts);
            $this->toasts = array_values($this->toasts);
        }
    }

    public function dismiss(string $id): void
    {
        $this->toasts = array_values(array_filter(
            $this->toasts,
            fn (array $t) => $t['id'] !== $id,
        ));
    }

    public function render()
    {
        return view('livewire.toasts');
    }
}
```

- [ ] **Step 2: Create the view**

Create `resources/views/livewire/toasts.blade.php`:

```blade
<div
    class="pointer-events-none fixed top-4 right-4 z-[100] flex flex-col gap-2 w-[min(22rem,calc(100vw-2rem))]"
    aria-live="polite"
    aria-atomic="true"
>
    @foreach ($toasts as $toast)
        <div
            wire:key="toast-{{ $toast['id'] }}"
            x-data="{
                autoDismissMs: @js($toast['type'] === 'error' ? 8000 : 4000),
                id: @js($toast['id'])
            }"
            x-init="setTimeout(() => $wire.dismiss(id), autoDismissMs)"
            @click="$wire.dismiss(id)"
            class="pointer-events-auto cursor-pointer rounded-lg shadow-lg border px-4 py-3 text-sm
                @class([
                    'bg-emerald-50 border-emerald-200 text-emerald-900' => $toast['type'] === 'success',
                    'bg-sky-50 border-sky-200 text-sky-900'             => $toast['type'] === 'info',
                    'bg-amber-50 border-amber-200 text-amber-900'       => $toast['type'] === 'warn',
                    'bg-rose-50 border-rose-200 text-rose-900'          => $toast['type'] === 'error',
                ])"
            role="status"
        >
            {{ $toast['message'] }}
        </div>
    @endforeach
</div>
```

- [ ] **Step 3: Run the unit test and confirm green**

Run:
```bash
php artisan test tests/Unit/ToastsTest.php
```
Expected: all five assertions pass.

- [ ] **Step 4: Commit**

```bash
git add app/Livewire/Toasts.php resources/views/livewire/toasts.blade.php
git commit -m "feat(1c1): Toasts livewire component (push/stack/dismiss)"
```

---

## Task 3: Convert 1B user-feedback dispatches to toasts

**Files:**
- Modify: `app/Livewire/Rewards/Catalog.php`
- Modify: `app/Livewire/Rewards/Approvals.php`
- Modify: `app/Livewire/Rewards/Fulfillment.php`
- Modify: `app/Livewire/Rewards/Adjustment.php`
- Modify: `app/Livewire/Grocery/QuickAdd.php`
- Test: `tests/Feature/ToastEmissionSweepTest.php`

- [ ] **Step 1: Audit existing user-feedback dispatches**

Run:
```bash
grep -rn "this->dispatch(" app/Livewire/ | grep -viE "(changed|refresh|pin-|catalog-)"
```
Expected output lists (at least):
- `Rewards/Catalog.php:104:    $this->dispatch('rewards:request-submitted');`
- Equivalent signals in Approvals, Fulfillment, Adjustment.

If your grep shows others that could be user feedback, evaluate: does a human expect visual confirmation? If yes, include below. If it's a local refresh trigger, leave it.

- [ ] **Step 2: Write the failing ToastEmissionSweepTest**

Create `tests/Feature/ToastEmissionSweepTest.php`:

```php
<?php

use App\Enums\DeviceKind;
use App\Enums\RedemptionStatus;
use App\Enums\UserRole;
use App\Livewire\Grocery\QuickAdd;
use App\Livewire\Rewards\Adjustment;
use App\Livewire\Rewards\Approvals;
use App\Livewire\Rewards\Catalog;
use App\Livewire\Rewards\Fulfillment;
use App\Models\Device;
use App\Models\GroceryItem;
use App\Models\Reward;
use App\Models\RewardRedemption;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Livewire\Livewire;

beforeEach(function () {
    $this->adult = User::factory()->create(['role' => UserRole::Adult]);
    $this->kid = User::factory()->create(['role' => UserRole::Kid, 'pin' => null]);
    $this->device = Device::create([
        'name' => 'Personal',
        'kind' => DeviceKind::Personal,
        'last_seen_at' => now(),
    ]);
    $cookie = Crypt::encryptString(json_encode(['device_id' => $this->device->id]));
    $this->withCookie(config('skynet.device.cookie_name'), $cookie);
    $this->actingAs($this->adult);
});

it('Catalog::request emits a success toast after a successful request', function () {
    $reward = Reward::factory()->create(['cost_points' => 1, 'active' => true]);
    \App\Services\PointsLedger::class; // warm autoload
    app(\App\Services\PointsLedger::class)->credit($this->kid, 10, \App\Enums\LedgerReason::Adjustment, null, 'test');

    Livewire::actingAs($this->kid)
        ->test(Catalog::class)
        ->call('request', $reward->id)
        ->assertDispatched('toast', type: 'success', message: 'Request sent for approval.');
});

it('QuickAdd emits a warn toast on a duplicate open item', function () {
    GroceryItem::create(['name' => 'milk', 'added_by_user_id' => $this->adult->id]);

    Livewire::test(QuickAdd::class)
        ->set('input', 'milk')
        ->call('submit')
        ->assertDispatched('toast', type: 'warn', message: 'Already on the list.');
});

it('Approvals::deny emits an info toast', function () {
    $reward = Reward::factory()->create(['cost_points' => 1]);
    $redemption = RewardRedemption::create([
        'user_id' => $this->kid->id,
        'reward_id' => $reward->id,
        'status' => RedemptionStatus::Requested->value,
        'requested_at' => now(),
    ]);

    Livewire::actingAs($this->adult)
        ->test(Approvals::class)
        ->call('deny', $redemption->id)
        ->assertDispatched('toast', type: 'info', message: 'Request denied.');
});

it('Approvals::approve emits a success toast', function () {
    $reward = Reward::factory()->create(['cost_points' => 1]);
    app(\App\Services\PointsLedger::class)
        ->credit($this->kid, 5, \App\Enums\LedgerReason::Adjustment, null, 'seed');
    $redemption = RewardRedemption::create([
        'user_id' => $this->kid->id,
        'reward_id' => $reward->id,
        'status' => RedemptionStatus::Requested->value,
        'requested_at' => now(),
    ]);

    Livewire::actingAs($this->adult)
        ->test(Approvals::class)
        ->call('approve', $redemption->id)
        ->assertDispatched('toast', type: 'success', message: 'Request approved.');
});

it('Fulfillment::fulfill emits a success toast', function () {
    $reward = Reward::factory()->create(['cost_points' => 1]);
    $redemption = RewardRedemption::create([
        'user_id' => $this->kid->id,
        'reward_id' => $reward->id,
        'status' => RedemptionStatus::Approved->value,
        'requested_at' => now(),
        'decided_at' => now(),
        'decided_by_user_id' => $this->adult->id,
    ]);

    Livewire::actingAs($this->adult)
        ->test(Fulfillment::class)
        ->call('fulfill', $redemption->id)
        ->assertDispatched('toast', type: 'success', message: 'Marked as fulfilled.');
});

it('Adjustment::save emits a success toast', function () {
    Livewire::actingAs($this->adult)
        ->test(Adjustment::class, ['userId' => $this->kid->id])
        ->set('delta', 5)
        ->set('note', 'test bonus')
        ->call('save')
        ->assertDispatched('toast', type: 'success', message: 'Points adjusted.');
});
```

- [ ] **Step 3: Run the sweep test and confirm it fails**

Run:
```bash
php artisan test tests/Feature/ToastEmissionSweepTest.php
```
Expected: six red specs. Each reports either an undispatched-event assertion failure or a missing-toast shape.

- [ ] **Step 4: Update `Rewards/Catalog.php` — success toast on request**

In `app/Livewire/Rewards/Catalog.php`, locate the line:

```php
$this->dispatch('rewards:request-submitted');
```

Replace with:

```php
$this->dispatch('toast', type: 'success', message: 'Request sent for approval.');
```

- [ ] **Step 5: Update `Grocery/QuickAdd.php` — warn toast on dup**

In `app/Livewire/Grocery/QuickAdd.php`, inside the `submit()` method, locate the `$dup` branch:

```php
if ($dup) {
    $this->input = '';
    $this->dupMessage = 'Already on the list.';
    $this->dropdownOpen = false;
    return;
}
```

Add a toast dispatch before `return;`:

```php
if ($dup) {
    $this->input = '';
    $this->dupMessage = 'Already on the list.';
    $this->dropdownOpen = false;
    $this->dispatch('toast', type: 'warn', message: 'Already on the list.');
    return;
}
```

(Keep the inline `dupMessage` for accessibility — the toast is ambient feedback; the inline message remains the authoritative a11y signal.)

- [ ] **Step 6: Update `Rewards/Approvals.php`**

Read `app/Livewire/Rewards/Approvals.php`. Locate the `approve()` method's success path (after `PointsLedger::debit(...)` + `RewardDecided::dispatch(..., 'approved', ...)`); add:

```php
$this->dispatch('toast', type: 'success', message: 'Request approved.');
```

Locate the `deny()` method's success path (after `RewardDecided::dispatch(..., 'denied', ...)`); add:

```php
$this->dispatch('toast', type: 'info', message: 'Request denied.');
```

Locate any existing "Balance changed" / race-safety error path and add:

```php
$this->dispatch('toast', type: 'error', message: 'Balance changed — can no longer afford this.');
```

(If the file already uses `addError` for these, keep `addError` alongside the toast — error flash is the a11y-authoritative signal; the toast is ambient.)

- [ ] **Step 7: Update `Rewards/Fulfillment.php`**

Read `app/Livewire/Rewards/Fulfillment.php`. Inside the `fulfill()` method's success path, after `RewardFulfilled::dispatch(...)`, add:

```php
$this->dispatch('toast', type: 'success', message: 'Marked as fulfilled.');
```

- [ ] **Step 8: Update `Rewards/Adjustment.php`**

Read `app/Livewire/Rewards/Adjustment.php`. Inside the `save()` method's success path, after `PointsAdjusted::dispatch(...)`, add:

```php
$this->dispatch('toast', type: 'success', message: 'Points adjusted.');
```

- [ ] **Step 9: Run the sweep test and confirm green**

Run:
```bash
php artisan test tests/Feature/ToastEmissionSweepTest.php
```
Expected: six green specs. If any fails because the existing component's method body differs from this plan's assumptions (e.g., method name is `approveRequest` not `approve`), adapt the test's `->call()` argument accordingly — the assertion about the dispatched toast is the load-bearing part.

- [ ] **Step 10: Run the full suite to catch regressions**

Run:
```bash
php artisan test
```
Expected: 212 + 6 new = 218 green. Zero failures. (Dusk is on-demand; don't run it here.)

- [ ] **Step 11: Commit**

```bash
git add app/Livewire/Rewards/Catalog.php \
        app/Livewire/Rewards/Approvals.php \
        app/Livewire/Rewards/Fulfillment.php \
        app/Livewire/Rewards/Adjustment.php \
        app/Livewire/Grocery/QuickAdd.php \
        tests/Feature/ToastEmissionSweepTest.php
git commit -m "feat(1c1): user-feedback dispatches emit toast events"
```

---

## Task 4: PinGateModal component — tests

**Files:**
- Test: `tests/Feature/PinGateModalTest.php`

- [ ] **Step 1: Write the failing feature test**

Create `tests/Feature/PinGateModalTest.php`:

```php
<?php

use App\Livewire\Kiosk\PinGateModal;
use App\Models\User;
use Livewire\Livewire;

it('starts hidden with no action or payload', function () {
    Livewire::test(PinGateModal::class)
        ->assertSet('visible', false)
        ->assertSet('action', null)
        ->assertSet('userId', null)
        ->assertSet('payload', []);
});

it('opens on kiosk:pin-required and captures the triple', function () {
    $user = User::factory()->create();

    Livewire::test(PinGateModal::class)
        ->dispatch('kiosk:pin-required',
            action: 'reward.request',
            payload: ['rewardId' => 7],
            userId: $user->id)
        ->assertSet('visible', true)
        ->assertSet('action', 'reward.request')
        ->assertSet('payload', ['rewardId' => 7])
        ->assertSet('userId', $user->id);
});

it('closes on a matching pin.verified and emits kiosk:pin-cleared', function () {
    $user = User::factory()->create();

    Livewire::test(PinGateModal::class)
        ->dispatch('kiosk:pin-required',
            action: 'chore.uncomplete',
            payload: ['choreId' => 42],
            userId: $user->id)
        ->dispatch('pin.verified', userId: $user->id)
        ->assertSet('visible', false)
        ->assertSet('action', null)
        ->assertSet('payload', [])
        ->assertDispatched('kiosk:pin-cleared',
            action: 'chore.uncomplete',
            payload: ['choreId' => 42]);
});

it('ignores pin.verified for a non-matching userId', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    Livewire::test(PinGateModal::class)
        ->dispatch('kiosk:pin-required',
            action: 'reward.request',
            payload: ['rewardId' => 1],
            userId: $user->id)
        ->dispatch('pin.verified', userId: $other->id)
        ->assertSet('visible', true)
        ->assertSet('action', 'reward.request')
        ->assertNotDispatched('kiosk:pin-cleared');
});

it('cancel closes without re-emitting', function () {
    $user = User::factory()->create();

    Livewire::test(PinGateModal::class)
        ->dispatch('kiosk:pin-required',
            action: 'event.create',
            payload: ['formData' => ['title' => 'x']],
            userId: $user->id)
        ->call('cancel')
        ->assertSet('visible', false)
        ->assertSet('action', null)
        ->assertSet('payload', [])
        ->assertNotDispatched('kiosk:pin-cleared');
});
```

- [ ] **Step 2: Run and confirm it fails**

Run:
```bash
php artisan test tests/Feature/PinGateModalTest.php
```
Expected: FAIL — `Class "App\Livewire\Kiosk\PinGateModal" not found`.

- [ ] **Step 3: Commit the failing test**

```bash
git add tests/Feature/PinGateModalTest.php
git commit -m "test(1c1): PinGateModal specs (red)"
```

---

## Task 5: PinGateModal component — implementation

**Files:**
- Create: `app/Livewire/Kiosk/PinGateModal.php`
- Create: `resources/views/livewire/kiosk/pin-gate-modal.blade.php`

- [ ] **Step 1: Implement the component**

Create `app/Livewire/Kiosk/PinGateModal.php`:

```php
<?php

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
    public function open(string $action, ?array $payload = null, ?int $userId = null): void
    {
        $this->action = $action;
        $this->payload = $payload ?? [];
        $this->userId = $userId ?? app(KioskSession::class)->actingUserId();
        $this->visible = true;
    }

    #[On('pin.verified')]
    public function onVerified(int $userId): void
    {
        if (! $this->visible || $this->userId !== $userId) {
            return;
        }

        $action = $this->action;
        $payload = $this->payload;

        $this->visible = false;
        $this->action = null;
        $this->payload = [];
        $this->userId = null;

        $this->dispatch('kiosk:pin-cleared', action: $action, payload: $payload);
    }

    public function cancel(): void
    {
        $this->visible = false;
        $this->action = null;
        $this->payload = [];
        $this->userId = null;
    }

    public function render()
    {
        return view('livewire.kiosk.pin-gate-modal');
    }
}
```

- [ ] **Step 2: Create the modal view**

Create `resources/views/livewire/kiosk/pin-gate-modal.blade.php`:

```blade
<div>
    @if ($visible && $userId !== null)
        <div
            class="fixed inset-0 z-[90] bg-black/50 flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
            aria-label="Enter PIN"
            x-data
            x-on:keydown.escape.window="$wire.cancel()"
        >
            <div class="bg-white rounded-2xl shadow-xl p-6 w-full max-w-sm">
                <livewire:kiosk.pin-prompt
                    :user-id="$userId"
                    wire:key="{{ 'pin-prompt-' . $userId }}"
                />
                <button
                    type="button"
                    wire:click="cancel"
                    class="mt-4 w-full text-sm text-gray-500 hover:text-gray-700"
                    dusk="pin-modal-cancel"
                >
                    Cancel
                </button>
            </div>
        </div>
    @endif
</div>
```

- [ ] **Step 3: Run the modal tests and confirm green**

Run:
```bash
php artisan test tests/Feature/PinGateModalTest.php
```
Expected: five green specs.

- [ ] **Step 4: Commit**

```bash
git add app/Livewire/Kiosk/PinGateModal.php resources/views/livewire/kiosk/pin-gate-modal.blade.php
git commit -m "feat(1c1): Kiosk\\PinGateModal singleton component"
```

---

## Task 6: Mount PinGateModal + Toasts in the layout

**Files:**
- Modify: `resources/views/layouts/skynet.blade.php`

- [ ] **Step 1: Add the mounts**

Open `resources/views/layouts/skynet.blade.php`. Replace:

```blade
<body class="h-full bg-gray-50 text-gray-900 antialiased">
    <x-skynet-nav />
    <main>{{ $slot }}</main>
    @livewireScripts
</body>
```

with:

```blade
<body class="h-full bg-gray-50 text-gray-900 antialiased">
    <x-skynet-nav />
    <main>{{ $slot }}</main>
    <livewire:kiosk.pin-gate-modal />
    <livewire:toasts />
    @livewireScripts
</body>
```

- [ ] **Step 2: Smoke-test with the full suite**

Run:
```bash
php artisan test
```
Expected: all previously green tests remain green. Mounting a hidden modal + empty toast stack on every layout-using page is inert at render time and should not affect any assertions.

- [ ] **Step 3: Commit**

```bash
git add resources/views/layouts/skynet.blade.php
git commit -m "feat(1c1): mount PinGateModal and Toasts in skynet layout"
```

---

## Task 7: Action-site replay — test scaffold

**Files:**
- Test: `tests/Feature/ActionSiteReplayTest.php`

- [ ] **Step 1: Write the failing feature test**

Create `tests/Feature/ActionSiteReplayTest.php`:

```php
<?php

use App\Enums\DeviceKind;
use App\Enums\RedemptionStatus;
use App\Enums\UserRole;
use App\Events\ChoreUncompleted;
use App\Events\EventCreated;
use App\Events\EventDeleted;
use App\Events\EventUpdated;
use App\Events\RewardRequested;
use App\Livewire\Calendar\EventForm;
use App\Livewire\Chores\Index as ChoresIndex;
use App\Livewire\Rewards\Catalog;
use App\Models\Chore;
use App\Models\ChoreTemplate;
use App\Models\Device;
use App\Models\Event as CalendarEvent;
use App\Models\Reward;
use App\Models\User;
use App\Services\PointsLedger;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

beforeEach(function () {
    $this->adult = User::factory()->create(['role' => UserRole::Adult]);
    $this->kid = User::factory()->create([
        'role' => UserRole::Kid,
        'pin' => bcrypt('1234'),
    ]);

    $this->kiosk = Device::create([
        'name' => 'Kitchen Kiosk',
        'kind' => DeviceKind::Kiosk,
        'last_seen_at' => now(),
    ]);
    $cookie = Crypt::encryptString(json_encode(['device_id' => $this->kiosk->id]));
    $this->withCookie(config('skynet.device.cookie_name'), $cookie);

    // Set acting-user + PIN setting so KioskPinGate::ensure throws.
    session([
        'skynet.kiosk.acting_user_id' => $this->kid->id,
        'skynet.kiosk.acting_set_at' => now()->timestamp,
    ]);
    app(\App\Services\SettingsService::class)->set('kiosk.require_pin_for_sensitive_actions', true);

    Cache::forget('pin_failures_user:' . $this->kid->id);
});

it('Catalog::request dispatches kiosk:pin-required and replays on kiosk:pin-cleared', function () {
    $reward = Reward::factory()->create(['cost_points' => 1, 'active' => true]);
    app(PointsLedger::class)
        ->credit($this->kid, 5, \App\Enums\LedgerReason::Adjustment, null, 'seed');

    Event::fake([RewardRequested::class]);

    $c = Livewire::withSession([
        'skynet.kiosk.acting_user_id' => $this->kid->id,
        'skynet.kiosk.acting_set_at' => now()->timestamp,
    ])
    ->test(Catalog::class)
    ->call('request', $reward->id)
    ->assertDispatched('kiosk:pin-required',
        action: 'reward.request',
        payload: ['rewardId' => $reward->id]);

    Event::assertNotDispatched(RewardRequested::class);

    $c->dispatch('kiosk:pin-cleared',
        action: 'reward.request',
        payload: ['rewardId' => $reward->id]);

    Event::assertDispatched(RewardRequested::class);
});

it('Chores\\Index::uncomplete dispatches pin-required and replays', function () {
    $template = ChoreTemplate::factory()->create();
    $chore = Chore::factory()->create([
        'chore_template_id' => $template->id,
        'assigned_user_id' => $this->kid->id,
        'title' => 'Dishes',
        'points' => 3,
        'due_at' => now()->addDay(),
        'completed_at' => now()->subMinutes(2),
        'completed_by_user_id' => $this->kid->id,
    ]);

    Event::fake([ChoreUncompleted::class]);

    $c = Livewire::withSession([
        'skynet.kiosk.acting_user_id' => $this->kid->id,
        'skynet.kiosk.acting_set_at' => now()->timestamp,
    ])
    ->test(ChoresIndex::class)
    ->call('uncomplete', $chore->id)
    ->assertDispatched('kiosk:pin-required',
        action: 'chore.uncomplete',
        payload: ['choreId' => $chore->id]);

    Event::assertNotDispatched(ChoreUncompleted::class);

    $c->dispatch('kiosk:pin-cleared',
        action: 'chore.uncomplete',
        payload: ['choreId' => $chore->id]);

    Event::assertDispatched(ChoreUncompleted::class);
});

it('EventForm::save (create branch) dispatches pin-required and replays', function () {
    Event::fake([EventCreated::class]);

    $c = Livewire::withSession([
        'skynet.kiosk.acting_user_id' => $this->kid->id,
        'skynet.kiosk.acting_set_at' => now()->timestamp,
    ])
    ->test(EventForm::class)
    ->set('title', 'Soccer practice')
    ->set('startDate', now()->addDays(3)->toDateString())
    ->set('startTime', '16:00')
    ->call('save');

    $c->assertDispatched('kiosk:pin-required',
        action: 'event.create');

    Event::assertNotDispatched(EventCreated::class);

    $dispatched = $c->dispatches();
    $pinRequired = collect($dispatched)->first(
        fn ($e) => ($e['name'] ?? '') === 'kiosk:pin-required'
    );
    expect($pinRequired)->not->toBeNull();

    $c->dispatch('kiosk:pin-cleared',
        action: 'event.create',
        payload: $pinRequired['params']['payload']);

    Event::assertDispatched(EventCreated::class);
});

it('EventForm::save (update branch) dispatches pin-required and replays', function () {
    $existing = CalendarEvent::factory()->create([
        'created_by_user_id' => $this->kid->id,
        'title' => 'Old title',
    ]);

    Event::fake([EventUpdated::class]);

    $c = Livewire::withSession([
        'skynet.kiosk.acting_user_id' => $this->kid->id,
        'skynet.kiosk.acting_set_at' => now()->timestamp,
    ])
    ->test(EventForm::class, ['eventId' => $existing->id])
    ->set('title', 'New title')
    ->call('save')
    ->assertDispatched('kiosk:pin-required',
        action: 'event.update');

    Event::assertNotDispatched(EventUpdated::class);

    $c->dispatch('kiosk:pin-cleared',
        action: 'event.update',
        payload: ['eventId' => $existing->id, 'formData' => ['title' => 'New title']]);

    Event::assertDispatched(EventUpdated::class);
});

it('EventForm::delete dispatches pin-required and replays', function () {
    $existing = CalendarEvent::factory()->create([
        'created_by_user_id' => $this->kid->id,
    ]);

    Event::fake([EventDeleted::class]);

    $c = Livewire::withSession([
        'skynet.kiosk.acting_user_id' => $this->kid->id,
        'skynet.kiosk.acting_set_at' => now()->timestamp,
    ])
    ->test(EventForm::class, ['eventId' => $existing->id])
    ->call('delete')
    ->assertDispatched('kiosk:pin-required',
        action: 'event.delete',
        payload: ['eventId' => $existing->id]);

    Event::assertNotDispatched(EventDeleted::class);

    $c->dispatch('kiosk:pin-cleared',
        action: 'event.delete',
        payload: ['eventId' => $existing->id]);

    Event::assertDispatched(EventDeleted::class);
});

it('skips the PIN gate entirely when acting-user is an adult', function () {
    $reward = Reward::factory()->create(['cost_points' => 1, 'active' => true]);
    app(PointsLedger::class)
        ->credit($this->adult, 5, \App\Enums\LedgerReason::Adjustment, null, 'seed');

    Event::fake([RewardRequested::class]);

    Livewire::withSession([
        'skynet.kiosk.acting_user_id' => $this->adult->id,
        'skynet.kiosk.acting_set_at' => now()->timestamp,
    ])
    ->test(Catalog::class)
    ->call('request', $reward->id)
    ->assertNotDispatched('kiosk:pin-required');

    Event::assertDispatched(RewardRequested::class);
});
```

- [ ] **Step 2: Run and confirm tests fail**

Run:
```bash
php artisan test tests/Feature/ActionSiteReplayTest.php
```
Expected: `Catalog::request` test will likely PASS for the pin-required branch (1B already wrote this dispatch) but FAIL on the replay branch (no `#[On('kiosk:pin-cleared')]` listener exists yet). `Chores\Index::uncomplete` and both `EventForm::save` branches plus `EventForm::delete` will FAIL because those methods don't even call `KioskPinGate::ensure()` yet.

- [ ] **Step 3: Commit the failing test**

```bash
git add tests/Feature/ActionSiteReplayTest.php
git commit -m "test(1c1): action-site replay specs across 5 gated sites (red)"
```

---

## Task 8: Action-site replay — Catalog replay listener

**Files:**
- Modify: `app/Livewire/Rewards/Catalog.php`

- [ ] **Step 1: Add the replay listener**

In `app/Livewire/Rewards/Catalog.php`, add the `use` for the `On` attribute at the top of the file:

```php
use Livewire\Attributes\On;
```

At the end of the class body (before the closing `}`), add:

```php
#[On('kiosk:pin-cleared')]
public function onPinCleared(string $action, array $payload = []): void
{
    if ($action !== 'reward.request') {
        return;
    }
    $rewardId = $payload['rewardId'] ?? null;
    if (! is_int($rewardId)) {
        return;
    }
    $this->request($rewardId);
}
```

- [ ] **Step 2: Run the Catalog replay spec and confirm green**

Run:
```bash
php artisan test tests/Feature/ActionSiteReplayTest.php --filter='Catalog::request'
```
Expected: green.

- [ ] **Step 3: Commit**

```bash
git add app/Livewire/Rewards/Catalog.php
git commit -m "feat(1c1): Catalog.request replays on kiosk:pin-cleared"
```

---

## Task 9: Action-site replay — Chores\\Index::uncomplete

**Files:**
- Modify: `app/Livewire/Chores/Index.php`

- [ ] **Step 1: Add the gate + replay**

In `app/Livewire/Chores/Index.php`, add the required imports near the top:

```php
use App\Exceptions\PinRequiredException;
use App\Services\KioskPinGate;
```

Replace the entire `uncomplete()` method with:

```php
public function uncomplete(int $choreId): void
{
    $actor = request()->attributes->get('acting_user') ?? auth()->user();
    abort_unless($actor !== null, 403);

    try {
        app(KioskPinGate::class)->ensure('chore.uncomplete');
    } catch (PinRequiredException) {
        $this->dispatch('kiosk:pin-required',
            action: 'chore.uncomplete',
            payload: ['choreId' => $choreId]);
        return;
    }

    $chore = Chore::findOrFail($choreId);
    try {
        app(ChoreCompletion::class)->uncomplete($chore, $actor);
    } catch (AuthorizationException) {
        abort(403);
    }

    $this->dispatch('chores:changed');
}

#[On('kiosk:pin-cleared')]
public function onPinCleared(string $action, array $payload = []): void
{
    if ($action !== 'chore.uncomplete') {
        return;
    }
    $choreId = $payload['choreId'] ?? null;
    if (! is_int($choreId)) {
        return;
    }
    $this->uncomplete($choreId);
}
```

- [ ] **Step 2: Run the Chores replay spec and confirm green**

Run:
```bash
php artisan test tests/Feature/ActionSiteReplayTest.php --filter='uncomplete'
```
Expected: green.

- [ ] **Step 3: Run existing ChoresIndex tests to catch regressions**

Run:
```bash
php artisan test --filter='Chores'
```
Expected: all Chores feature tests still pass. If any test around `uncomplete` relied on the old non-gated path, and that test does NOT use a kid-on-kiosk setup, the new gate still short-circuits to no-op (because actor is adult or device is not a kiosk) so the test should remain green.

- [ ] **Step 4: Commit**

```bash
git add app/Livewire/Chores/Index.php
git commit -m "feat(1c1): Chores\\Index.uncomplete PIN-gate + replay"
```

---

## Task 10: Action-site replay — Calendar\\EventForm

**Files:**
- Modify: `app/Livewire/Calendar/EventForm.php`

- [ ] **Step 1: Add the imports**

In `app/Livewire/Calendar/EventForm.php`, add near the top:

```php
use App\Exceptions\PinRequiredException;
use App\Services\KioskPinGate;
use Livewire\Attributes\On;
```

- [ ] **Step 2: Gate the `save()` method and capture branch**

Inside `save()`, immediately after `abort_unless(Gate::forUser($actor)->allows($ability, $target), 403);`, insert:

```php
$action = $this->eventId ? 'event.update' : 'event.create';
try {
    app(KioskPinGate::class)->ensure($action);
} catch (PinRequiredException) {
    $payload = [
        'formData' => $this->snapshotFormData(),
    ];
    if ($this->eventId) {
        $payload['eventId'] = $this->eventId;
    }
    $this->dispatch('kiosk:pin-required', action: $action, payload: $payload);
    return;
}
```

- [ ] **Step 3: Gate the `delete()` method**

Inside `delete()`, immediately after `abort_unless(Gate::forUser($actor)->allows('delete', $event), 403);`, insert:

```php
try {
    app(KioskPinGate::class)->ensure('event.delete');
} catch (PinRequiredException) {
    $this->dispatch('kiosk:pin-required',
        action: 'event.delete',
        payload: ['eventId' => $event->id]);
    return;
}
```

- [ ] **Step 4: Add the form-snapshot helper and replay listener**

At the bottom of the class (before closing `}`), add:

```php
private function snapshotFormData(): array
{
    return [
        'title' => $this->title,
        'description' => $this->description,
        'startDate' => $this->startDate,
        'startTime' => $this->startTime,
        'endDate' => $this->endDate,
        'endTime' => $this->endTime,
        'allDay' => $this->allDay,
        'location' => $this->location,
        'categoryId' => $this->categoryId,
        'attendees' => $this->attendees,
    ];
}

private function hydrateFromPayload(array $formData): void
{
    $this->title = $formData['title'] ?? $this->title;
    $this->description = $formData['description'] ?? $this->description;
    $this->startDate = $formData['startDate'] ?? $this->startDate;
    $this->startTime = $formData['startTime'] ?? $this->startTime;
    $this->endDate = $formData['endDate'] ?? $this->endDate;
    $this->endTime = $formData['endTime'] ?? $this->endTime;
    $this->allDay = (bool) ($formData['allDay'] ?? $this->allDay);
    $this->location = $formData['location'] ?? $this->location;
    $this->categoryId = $formData['categoryId'] ?? $this->categoryId;
    $this->attendees = $formData['attendees'] ?? $this->attendees;
}

#[On('kiosk:pin-cleared')]
public function onPinCleared(string $action, array $payload = []): void
{
    if (! in_array($action, ['event.create', 'event.update', 'event.delete'], true)) {
        return;
    }

    if ($action === 'event.delete') {
        $eventId = $payload['eventId'] ?? null;
        if (! is_int($eventId)) {
            return;
        }
        $this->eventId = $eventId;
        $this->delete();
        return;
    }

    // create / update
    if ($action === 'event.update') {
        $eventId = $payload['eventId'] ?? null;
        if (is_int($eventId)) {
            $this->eventId = $eventId;
        }
    }

    if (isset($payload['formData']) && is_array($payload['formData'])) {
        $this->hydrateFromPayload($payload['formData']);
    }

    $this->save();
}
```

Rationale for the hydrate step: after a PIN prompt, the modal-wait may span seconds; the form public properties survive the wait (Livewire state is server-hydrated on every round-trip), but passing the snapshot through the payload defends against any future change that resets form state on modal-open.

- [ ] **Step 5: Run the EventForm replay specs and confirm green**

Run:
```bash
php artisan test tests/Feature/ActionSiteReplayTest.php --filter='EventForm'
```
Expected: three green specs (create, update, delete).

- [ ] **Step 6: Run calendar regression**

Run:
```bash
php artisan test --filter='Calendar'
```
Expected: all existing calendar feature + policy tests remain green.

- [ ] **Step 7: Run the full replay test + full suite**

Run:
```bash
php artisan test tests/Feature/ActionSiteReplayTest.php
php artisan test
```
Expected: all specs green, including the new "adult skips the gate" spec from Task 7.

- [ ] **Step 8: Commit**

```bash
git add app/Livewire/Calendar/EventForm.php
git commit -m "feat(1c1): Calendar\\EventForm PIN-gate + replay across create/update/delete"
```

---

## Task 11: Dusk selectors — add `dusk=` attributes where Dusk 8/9 need them

**Files:**
- Modify: `resources/views/livewire/kiosk/avatar-strip.blade.php`
- Modify: `resources/views/livewire/kiosk/pin-prompt.blade.php`
- Modify: `resources/views/livewire/rewards/catalog.blade.php`
- Modify: `resources/views/livewire/rewards/approvals.blade.php`
- Modify: `resources/views/toasts.blade.php` (none — already has `role="status"`; no dusk tag needed here)

- [ ] **Step 1: Audit current state**

Run:
```bash
grep -rn 'dusk=' resources/views/livewire/kiosk/ resources/views/livewire/rewards/
```
Expected: shows any existing `dusk=` attributes. The 1B Dusk tests already added some (see the four merged tests); the new Dusk tests need additional selectors.

- [ ] **Step 2: Avatar strip — per-avatar selector**

Open `resources/views/livewire/kiosk/avatar-strip.blade.php`. Each rendered avatar button (the one that calls `wire:click="act($user->id)"` or similar) needs `dusk="avatar-{{ $user->id }}"`. If the attribute is already present, leave it.

- [ ] **Step 3: PIN prompt — input selector**

Open `resources/views/livewire/kiosk/pin-prompt.blade.php`. The `<input type="password" wire:model="pin">` needs `dusk="pin-input"`. The submit button (if any) needs `dusk="pin-submit"`. If the form submits on keydown.enter, the input alone is enough.

- [ ] **Step 4: Rewards catalog — request button**

Open `resources/views/livewire/rewards/catalog.blade.php`. Each reward's Request button needs `dusk="request-reward-{{ $reward->id }}"`.

- [ ] **Step 5: Rewards approvals — approve / deny buttons**

Open `resources/views/livewire/rewards/approvals.blade.php`. Each pending redemption row's Approve button needs `dusk="approve-{{ $redemption->id }}"`; Deny needs `dusk="deny-{{ $redemption->id }}"`.

- [ ] **Step 6: Run the full (non-Dusk) suite**

Run:
```bash
php artisan test
```
Expected: no regressions — `dusk=` is a regular HTML attribute and has no runtime effect in Pest tests.

- [ ] **Step 7: Commit**

```bash
git add resources/views/livewire/kiosk/avatar-strip.blade.php \
        resources/views/livewire/kiosk/pin-prompt.blade.php \
        resources/views/livewire/rewards/catalog.blade.php \
        resources/views/livewire/rewards/approvals.blade.php
git commit -m "test(1c1): add dusk selectors for adult-reward and pin-modal flows"
```

---

## Task 12: Dusk — `AdultRewardFlowWithPinTest`

**Files:**
- Create: `tests/Browser/AdultRewardFlowWithPinTest.php`

- [ ] **Step 1: Write the test**

Create `tests/Browser/AdultRewardFlowWithPinTest.php`:

```php
<?php

namespace Tests\Browser;

use App\Enums\DeviceKind;
use App\Enums\UserRole;
use App\Models\Device;
use App\Models\Reward;
use App\Models\User;
use App\Services\PointsLedger;
use Illuminate\Support\Facades\Crypt;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class AdultRewardFlowWithPinTest extends DuskTestCase
{
    public function test_kid_requests_reward_with_pin_and_adult_approves(): void
    {
        $this->resetDuskData();

        $kid = User::factory()->create([
            'role' => UserRole::Kid,
            'name' => 'Sam',
            'pin' => bcrypt('1234'),
        ]);
        $adult = User::factory()->create([
            'role' => UserRole::Adult,
            'email' => 'parent@example.com',
            'password' => bcrypt('password'),
        ]);
        $reward = Reward::factory()->create([
            'title' => 'Ice cream',
            'cost_points' => 3,
            'active' => true,
        ]);
        app(PointsLedger::class)
            ->credit($kid, 10, \App\Enums\LedgerReason::Adjustment, null, 'seed');

        $kiosk = Device::create([
            'name' => 'Kitchen Kiosk',
            'kind' => DeviceKind::Kiosk,
            'last_seen_at' => now(),
        ]);
        $kioskCookie = Crypt::encryptString(json_encode(['device_id' => $kiosk->id]));

        $personal = Device::create([
            'name' => 'Adult Phone',
            'kind' => DeviceKind::Personal,
            'last_seen_at' => now(),
        ]);
        $personalCookie = Crypt::encryptString(json_encode(['device_id' => $personal->id]));

        $this->browse(function (Browser $browser) use ($kioskCookie, $kid, $reward) {
            $browser->visit('/')
                ->addCookie(config('skynet.device.cookie_name'), $kioskCookie, encrypt: false)
                ->visit('/')
                ->click('@avatar-' . $kid->id)
                ->visit('/rewards')
                ->click('@request-reward-' . $reward->id)
                ->waitFor('@pin-input', 5)
                ->type('@pin-input', '1234')
                ->keys('@pin-input', '{enter}')
                ->waitForText('Request sent for approval.', 5);
        });

        $this->assertDatabaseHas('reward_redemptions', [
            'user_id' => $kid->id,
            'reward_id' => $reward->id,
            'status' => 'requested',
        ]);

        $this->browse(function (Browser $browser) use ($personalCookie, $adult, $reward) {
            $redemptionId = \App\Models\RewardRedemption::where('reward_id', $reward->id)->value('id');

            $browser->visit('/')
                ->addCookie(config('skynet.device.cookie_name'), $personalCookie, encrypt: false)
                ->visit('/login')
                ->type('email', $adult->email)
                ->type('password', 'password')
                ->press('Log in')
                ->visit('/rewards/approvals')
                ->click('@approve-' . $redemptionId)
                ->waitForText('Request approved.', 5);
        });

        $this->assertDatabaseHas('reward_redemptions', [
            'user_id' => $kid->id,
            'reward_id' => $reward->id,
            'status' => 'approved',
        ]);

        $this->assertDatabaseHas('points_ledger', [
            'user_id' => $kid->id,
            'delta' => -$reward->cost_points,
            'reason' => 'reward_redeemed',
        ]);
    }
}
```

- [ ] **Step 2: Run Dusk against a live server**

Ensure a Dusk-isolated serve is running:

```bash
DB_DATABASE=database/database.dusk.sqlite php artisan serve --port=8001 --host=127.0.0.1 &
SERVE_PID=$!
```

Then run:

```bash
php artisan dusk tests/Browser/AdultRewardFlowWithPinTest.php
```

Expected: 1 passing. Browser screenshots on failure land in `tests/Browser/screenshots/`.

When done:

```bash
kill $SERVE_PID
```

- [ ] **Step 3: Commit**

```bash
git add tests/Browser/AdultRewardFlowWithPinTest.php
git commit -m "test(1c1): dusk AdultRewardFlowWithPinTest closes 1B tasks 4.2/4.3"
```

---

## Task 13: Dusk — `PinModalBehaviorTest`

**Files:**
- Create: `tests/Browser/PinModalBehaviorTest.php`

- [ ] **Step 1: Write the test**

Create `tests/Browser/PinModalBehaviorTest.php`:

```php
<?php

namespace Tests\Browser;

use App\Enums\DeviceKind;
use App\Enums\UserRole;
use App\Models\Device;
use App\Models\Reward;
use App\Models\User;
use App\Services\PointsLedger;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PinModalBehaviorTest extends DuskTestCase
{
    public function test_wrong_pin_shows_error_and_lockout_and_reverify_works(): void
    {
        $this->resetDuskData();

        $kid = User::factory()->create([
            'role' => UserRole::Kid,
            'name' => 'Sam',
            'pin' => bcrypt('1234'),
        ]);
        $reward1 = Reward::factory()->create(['title' => 'Candy', 'cost_points' => 1, 'active' => true]);
        $reward2 = Reward::factory()->create(['title' => 'Movie', 'cost_points' => 1, 'active' => true]);
        app(PointsLedger::class)
            ->credit($kid, 5, \App\Enums\LedgerReason::Adjustment, null, 'seed');

        $kiosk = Device::create([
            'name' => 'Kitchen Kiosk',
            'kind' => DeviceKind::Kiosk,
            'last_seen_at' => now(),
        ]);
        $cookie = Crypt::encryptString(json_encode(['device_id' => $kiosk->id]));

        Cache::forget('pin_failures_user:' . $kid->id);

        $this->browse(function (Browser $browser) use ($cookie, $kid, $reward1, $reward2) {
            $browser->visit('/')
                ->addCookie(config('skynet.device.cookie_name'), $cookie, encrypt: false)
                ->visit('/')
                ->click('@avatar-' . $kid->id)
                ->visit('/rewards')

                // Wrong PIN → error
                ->click('@request-reward-' . $reward1->id)
                ->waitFor('@pin-input', 5)
                ->type('@pin-input', '0000')
                ->keys('@pin-input', '{enter}')
                ->waitForText('Incorrect PIN.', 5)

                // 4 more wrong → lockout
                ->clear('@pin-input')->type('@pin-input', '0001')->keys('@pin-input', '{enter}')->pause(200)
                ->clear('@pin-input')->type('@pin-input', '0002')->keys('@pin-input', '{enter}')->pause(200)
                ->clear('@pin-input')->type('@pin-input', '0003')->keys('@pin-input', '{enter}')->pause(200)
                ->clear('@pin-input')->type('@pin-input', '0004')->keys('@pin-input', '{enter}')
                ->waitForText('Too many wrong attempts', 5);
        });

        // Clear lockout cache server-side
        Cache::forget('pin_failures_user:' . $kid->id);

        // Now correct PIN within one test flow + a second gated action under 30s
        $this->browse(function (Browser $browser) use ($cookie, $kid, $reward1, $reward2) {
            $browser->visit('/')
                ->addCookie(config('skynet.device.cookie_name'), $cookie, encrypt: false)
                ->visit('/rewards')
                ->click('@request-reward-' . $reward1->id)
                ->waitFor('@pin-input', 5)
                ->type('@pin-input', '1234')
                ->keys('@pin-input', '{enter}')
                ->waitForText('Request sent for approval.', 5)

                // Second action within 30s — no PIN prompt
                ->click('@request-reward-' . $reward2->id)
                ->pause(500)
                ->assertMissing('@pin-input')
                ->waitForText('Request sent for approval.', 5);
        });
    }
}
```

- [ ] **Step 2: Run Dusk**

(Same serve pattern as Task 12.)

Run:
```bash
DB_DATABASE=database/database.dusk.sqlite php artisan serve --port=8001 --host=127.0.0.1 &
SERVE_PID=$!
php artisan dusk tests/Browser/PinModalBehaviorTest.php
kill $SERVE_PID
```

Expected: 1 passing.

- [ ] **Step 3: Commit**

```bash
git add tests/Browser/PinModalBehaviorTest.php
git commit -m "test(1c1): dusk PinModalBehaviorTest (error/lockout/reverify)"
```

---

## Task 14: Event class flip — `BroadcastShapeTest` (red)

**Files:**
- Test: `tests/Unit/BroadcastShapeTest.php`

- [ ] **Step 1: Write the unit test**

Create `tests/Unit/BroadcastShapeTest.php`:

```php
<?php

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

$eventClasses = [
    \App\Events\ChoreAdded::class,
    \App\Events\ChoreCompleted::class,
    \App\Events\ChoreUncompleted::class,
    \App\Events\RewardRequested::class,
    \App\Events\RewardDecided::class,
    \App\Events\RewardFulfilled::class,
    \App\Events\PointsAdjusted::class,
    \App\Events\EventCreated::class,
    \App\Events\EventUpdated::class,
    \App\Events\EventDeleted::class,
    \App\Events\GroceryItemAdded::class,
    \App\Events\GroceryItemCompleted::class,
    \App\Events\GroceryItemReopened::class,
];

dataset('event classes', array_map(fn ($c) => [$c], $eventClasses));

it('implements ShouldBroadcast', function (string $class) {
    expect(is_subclass_of($class, ShouldBroadcast::class))->toBeTrue();
})->with('event classes');

it('broadcasts on the household channel', function (string $class) {
    $instance = buildEventInstance($class);
    $channels = $instance->broadcastOn();
    expect($channels)->toBeArray()->toHaveCount(1);
    expect($channels[0])->toBeInstanceOf(Channel::class);
    expect($channels[0]->name)->toBe('household');
})->with('event classes');

it('broadcastAs returns the class basename', function (string $class) {
    $instance = buildEventInstance($class);
    expect($instance->broadcastAs())->toBe(class_basename($class));
})->with('event classes');

it('broadcastWith keys match constructor promoted-property names', function (string $class) {
    $instance = buildEventInstance($class);
    $payload = $instance->broadcastWith();

    $reflection = new ReflectionClass($class);
    $ctor = $reflection->getConstructor();
    expect($ctor)->not->toBeNull();

    $propertyNames = collect($ctor->getParameters())
        ->map(fn (ReflectionParameter $p) => $p->getName())
        ->all();

    expect(array_keys($payload))->toEqualCanonicalizing($propertyNames);

    foreach ($propertyNames as $name) {
        expect($payload[$name])->toBe($instance->{$name});
    }
})->with('event classes');

function buildEventInstance(string $class): object
{
    $reflection = new ReflectionClass($class);
    $ctor = $reflection->getConstructor();
    $args = array_map(function (ReflectionParameter $p) {
        return match ((string) $p->getType()) {
            'int' => 1,
            'string' => 'x',
            '?string', 'string|null' => null,
            default => 1,
        };
    }, $ctor->getParameters());
    return $reflection->newInstanceArgs($args);
}
```

- [ ] **Step 2: Run and confirm it fails**

Run:
```bash
php artisan test tests/Unit/BroadcastShapeTest.php
```
Expected: 52 of 52 assertions FAIL (13 classes × 4 specs). Each reports `is_subclass_of(...) returned false` or `broadcastOn method does not exist`.

- [ ] **Step 3: Commit the failing test**

```bash
git add tests/Unit/BroadcastShapeTest.php
git commit -m "test(1c1): BroadcastShapeTest over 13 event classes (red)"
```

---

## Task 15: Event class flip — implementation sweep

**Files:**
- Modify: all 13 `app/Events/*.php` classes

- [ ] **Step 1: Apply the pattern to `ChoreCompleted.php`**

Open `app/Events/ChoreCompleted.php`. Current contents (assumed from 1B):

```php
<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class ChoreCompleted
{
    use Dispatchable;

    public function __construct(
        public readonly int $choreId,
        public readonly int $assigneeId,
        public readonly int $completedByUserId,
    ) {}
}
```

Replace with:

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

- [ ] **Step 2: Apply the same transform to the other 12 classes**

For each of:
- `ChoreAdded` — constructor: `(int $choreId, int $assigneeId, Carbon $dueAt, string $source)`; payload keys: `choreId`, `assigneeId`, `dueAt` (use `->toIso8601String()`), `source`.
- `ChoreUncompleted` — `(int $choreId, int $assigneeId, int $uncompletedByUserId)`.
- `RewardRequested` — `(int $redemptionId, int $userId, int $rewardId)`.
- `RewardDecided` — `(int $redemptionId, string $decision, int $decidedByUserId)`.
- `RewardFulfilled` — `(int $redemptionId, int $userId, int $decidedByUserId)`.
- `PointsAdjusted` — `(int $userId, int $delta, string $note, int $adjustedByUserId)`.
- `EventCreated` — `(int $eventId, int $createdByUserId)`.
- `EventUpdated` — `(int $eventId)`.
- `EventDeleted` — `(int $eventId)`.
- `GroceryItemAdded` — `(int $itemId, string $name, int $addedByUserId)`.
- `GroceryItemCompleted` — `(int $itemId, int $completedByUserId)`.
- `GroceryItemReopened` — `(int $itemId, int $reopenedByUserId)`.

For each, apply the same structural transform:
1. Add `use` imports for `Channel`, `InteractsWithSockets`, `ShouldBroadcast`, `SerializesModels`.
2. Add `implements ShouldBroadcast` to the class declaration.
3. Add `InteractsWithSockets, SerializesModels` to the `use Dispatchable;` trait line.
4. Add `broadcastOn`, `broadcastAs`, `broadcastWith` methods. Payload key order matches constructor parameter order.

**Special case: `ChoreAdded`** — the `$dueAt` parameter is a `Carbon\CarbonInterface`. In `broadcastWith()`, cast:
```php
'dueAt' => $this->dueAt->toIso8601String(),
```
Update `BroadcastShapeTest` Step 1's property-name spec accordingly: the assertion `$payload[$name] === $instance->{$name}` will fail for `dueAt` because the payload is a string and the property is a Carbon. **Adjust the test before committing**: wrap the loose-equality check for non-scalar property types. Replace the inner `foreach` in the last spec with:

```php
foreach ($propertyNames as $name) {
    $prop = $instance->{$name};
    if ($prop instanceof \Carbon\CarbonInterface) {
        expect($payload[$name])->toBe($prop->toIso8601String());
    } else {
        expect($payload[$name])->toBe($prop);
    }
}
```

Update the `buildEventInstance` helper to pass a Carbon for `Carbon\CarbonInterface` typed parameters:

```php
$args = array_map(function (ReflectionParameter $p) {
    $type = (string) $p->getType();
    return match (true) {
        $type === 'int' => 1,
        $type === 'string' => 'x',
        str_contains($type, 'CarbonInterface'), str_contains($type, 'Carbon\\Carbon') => \Carbon\CarbonImmutable::parse('2026-04-24T00:00:00Z'),
        $p->allowsNull() => null,
        default => 1,
    };
}, $ctor->getParameters());
```

- [ ] **Step 3: Run BroadcastShapeTest and confirm green**

Run:
```bash
php artisan test tests/Unit/BroadcastShapeTest.php
```
Expected: 52 green (or 52+ depending on the helper adjustment count).

- [ ] **Step 4: Run the full non-Dusk suite and confirm green**

Run:
```bash
php artisan test
```
Expected: all green. Every 1B `Event::fake()` test continues to pass unchanged — `Event::fake()` intercepts before broadcasting.

- [ ] **Step 5: Audit for missing Event::fake() calls**

Run:
```bash
grep -rn "Event::dispatched\|Event::assertDispatched" tests/ | head -30
```

Scan the output. For each test that asserts `Event::assertDispatched(...)`, verify its `beforeEach`/`setUp` includes `Event::fake([EventClass::class])` (or `Event::fake()` global). If a test is asserting dispatch but not faking first, the test was passing by lucky order under 1B (no queue worker, sync dispatch) but will drop the dispatch into the jobs table under 1C₁'s world and the assertion will fail.

If you find any, add the appropriate `Event::fake(...)` at the top of the test's `beforeEach`/`setUp`.

- [ ] **Step 6: Commit**

```bash
git add app/Events/ tests/Unit/BroadcastShapeTest.php
git commit -m "feat(1c1): 13 event classes implement ShouldBroadcast on household channel"
```

---

## Task 16: Queue worker container + `QueueBroadcastHandoffTest`

**Files:**
- Modify: `docker-compose.yml`
- Test: `tests/Feature/QueueBroadcastHandoffTest.php`

- [ ] **Step 1: Write the failing feature test**

Create `tests/Feature/QueueBroadcastHandoffTest.php`:

```php
<?php

use App\Events\ChoreCompleted;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    config()->set('queue.default', 'database');
    config()->set('broadcasting.default', 'null');
    DB::table('jobs')->delete();
});

it('dispatches a ShouldBroadcast event as a database job and drains with queue:work --once', function () {
    ChoreCompleted::dispatch(1, 2, 3);

    expect(DB::table('jobs')->count())->toBe(1);

    Artisan::call('queue:work', [
        '--once' => true,
        '--queue' => 'default',
        '--tries' => 1,
    ]);

    expect(DB::table('jobs')->count())->toBe(0);
    expect(DB::table('failed_jobs')->count())->toBe(0);
});
```

- [ ] **Step 2: Run and confirm it fails**

Run:
```bash
php artisan test tests/Feature/QueueBroadcastHandoffTest.php
```

Expected: FAIL — likely "Table 'jobs' does not exist" if Laravel's default queue migration isn't present, or the assertion `toBe(1)` fails because in `:memory:` SQLite the queue driver defaults differently. Resolve by:

1. Verifying `database/migrations/0001_01_01_000002_create_jobs_table.php` (or equivalent) exists — it ships with Laravel default. If missing, run:
   ```bash
   php artisan queue:table
   ```
   (This creates the migration; then `php artisan migrate`.)
2. Confirming `config/queue.php` default is `env('QUEUE_CONNECTION', 'database')` — it is in Laravel 12 default.

If both are OK, the test should fail only because the broadcasting driver defaults to `log`, which IS what we want for this test (we're testing the queue-worker drain, not the Reverb publish). Note: the `config()->set('broadcasting.default', 'null')` line above prevents the broadcast step from erroring when no Reverb is running.

- [ ] **Step 3: Add the queue worker service to docker-compose.yml**

Open `docker-compose.yml`. Add a new service between `app` and `web`:

```yaml
  queue:
    build:
      context: .
      dockerfile: Dockerfile
    container_name: skynet-queue
    restart: unless-stopped
    command: php artisan queue:work --tries=3 --timeout=60 --sleep=3
    depends_on:
      - app
    environment:
      APP_ENV: production
      APP_DEBUG: "false"
      DB_CONNECTION: sqlite
      DB_DATABASE: /var/www/html/database/database.sqlite
      DB_FOREIGN_KEYS: "true"
      SESSION_DRIVER: database
      CACHE_STORE: database
      QUEUE_CONNECTION: database
      BROADCAST_CONNECTION: reverb
      LOG_CHANNEL: stderr
    env_file:
      - .env
    volumes:
      - skynet_db:/var/www/html/database
      - ./database/migrations:/var/www/html/database/migrations:ro
      - skynet_storage:/var/www/html/storage
    networks:
      - skynet
```

Note: the `queue` container does NOT need the `swag` network or `skynet_public` volume — it runs only jobs against the SQLite file.

- [ ] **Step 4: Run the test and confirm green**

Run:
```bash
php artisan test tests/Feature/QueueBroadcastHandoffTest.php
```
Expected: green. Zero jobs remaining, zero failures.

- [ ] **Step 5: Run the full suite**

Run:
```bash
php artisan test
```
Expected: all green.

- [ ] **Step 6: Commit**

```bash
git add docker-compose.yml tests/Feature/QueueBroadcastHandoffTest.php
git commit -m "feat(1c1): queue worker container + QueueBroadcastHandoff test"
```

---

## Task 17: Install `laravel/reverb` + publish config

**Files:**
- Modify: `composer.json`, `composer.lock`
- Create: `config/reverb.php` (published)
- Create: `routes/channels.php` (may be created by install)
- Modify: `config/broadcasting.php` (add `reverb` stanza if not present)

- [ ] **Step 1: Install the package**

Run:
```bash
composer require laravel/reverb
```

Expected: `composer.json` and `composer.lock` updated. Laravel auto-discovery registers the package's service provider.

- [ ] **Step 2: Publish the Reverb config**

Run:
```bash
php artisan reverb:install --no-interaction
```

Expected:
- `config/reverb.php` created.
- `config/broadcasting.php` gains a `reverb` connection stanza if not already present.
- `routes/channels.php` may be created (if it doesn't exist) or left alone.
- `.env` updated with Reverb placeholders — **revert these**, we manage `.env` via `.env.example` per Task 18.

- [ ] **Step 3: Revert any `reverb:install` edits to `.env`**

Run:
```bash
git diff .env
```

If anything was added to `.env` by the installer, selectively keep only lines that weren't already there from 1A/1B work, then re-apply from Task 18's additions.

Actually the simplest path: check out `.env` and re-add Reverb env in Task 18 systematically.

```bash
git checkout -- .env
```

- [ ] **Step 4: Verify `config/broadcasting.php` has a `reverb` connection**

Open `config/broadcasting.php`. Confirm there is a `'reverb' => [...]` entry under `'connections'`. If missing, add:

```php
'reverb' => [
    'driver' => 'reverb',
    'key' => env('REVERB_APP_KEY'),
    'secret' => env('REVERB_APP_SECRET'),
    'app_id' => env('REVERB_APP_ID'),
    'options' => [
        'host' => env('REVERB_HOST'),
        'port' => env('REVERB_PORT', 443),
        'scheme' => env('REVERB_SCHEME', 'https'),
        'useTLS' => env('REVERB_SCHEME', 'https') === 'https',
    ],
    'client_options' => [
        // Guzzle options for the broadcaster
    ],
],
```

- [ ] **Step 5: Annotate `routes/channels.php`**

If it doesn't exist, create `routes/channels.php`:

```php
<?php

use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| `household` is a public channel. No auth callback is required — any
| connected client subscribes to it. Private channels (`user.{id}`,
| `device.{id}`) are deferred to Plan 1C₂; their `Broadcast::channel(...)`
| callbacks will live here.
|
*/

// (Plan 1C₂: Broadcast::channel('user.{id}', fn ($user, $id) => $user->id === $id);)
```

If it already exists, add the comment block above at the top without touching existing code.

- [ ] **Step 6: Run the full suite**

Run:
```bash
php artisan test
```
Expected: all green. Publishing config files should be inert.

- [ ] **Step 7: Commit**

```bash
git add composer.json composer.lock config/reverb.php config/broadcasting.php routes/channels.php
git commit -m "feat(1c1): install laravel/reverb + publish config + annotate channels.php"
```

---

## Task 18: Reverb container + `.env` updates + SWAG config

**Files:**
- Modify: `docker-compose.yml`
- Modify: `.env.example`
- Modify: `.env`
- Create: `swag/proxy-confs/skynet-ws.subdomain.conf`

- [ ] **Step 1: Add the reverb container to docker-compose.yml**

Open `docker-compose.yml`. Add a new service after `queue`:

```yaml
  reverb:
    build:
      context: .
      dockerfile: Dockerfile
    container_name: skynet-reverb
    restart: unless-stopped
    command: php artisan reverb:start --host=0.0.0.0 --port=8080
    depends_on:
      - app
    environment:
      APP_ENV: production
      APP_DEBUG: "false"
      APP_KEY: ${APP_KEY}
      DB_CONNECTION: sqlite
      DB_DATABASE: /var/www/html/database/database.sqlite
      DB_FOREIGN_KEYS: "true"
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
    env_file:
      - .env
    volumes:
      - skynet_db:/var/www/html/database
    networks:
      - skynet
      - swag
```

Also update the `app` service — add Reverb env so `broadcast()` publishes on the right connection:

```yaml
  app:
    # … existing config …
    environment:
      APP_ENV: production
      APP_DEBUG: "false"
      DB_CONNECTION: sqlite
      DB_DATABASE: /var/www/html/database/database.sqlite
      DB_FOREIGN_KEYS: "true"
      SESSION_DRIVER: database
      CACHE_STORE: database
      QUEUE_CONNECTION: database
      BROADCAST_CONNECTION: reverb
      REVERB_APP_ID: ${REVERB_APP_ID}
      REVERB_APP_KEY: ${REVERB_APP_KEY}
      REVERB_APP_SECRET: ${REVERB_APP_SECRET}
      REVERB_HOST: ${REVERB_HOST}
      REVERB_PORT: 443
      REVERB_SCHEME: https
      LOG_CHANNEL: stderr
```

Add the same additions to the `queue` container (already has `BROADCAST_CONNECTION: reverb` from Task 16; add the five `REVERB_*` lines).

- [ ] **Step 2: Add Reverb env to `.env.example`**

Open `.env.example`. Append at the end:

```
# --- Broadcasting / Reverb (Plan 1C₁) ---
BROADCAST_CONNECTION=reverb

REVERB_APP_ID=skynet
REVERB_APP_KEY=
REVERB_APP_SECRET=
REVERB_HOST=skynet-ws.your-domain.example
REVERB_PORT=443
REVERB_SCHEME=https

# These mirror the above and are exposed to the browser by Vite:
VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"
VITE_REVERB_HOST="${REVERB_HOST}"
VITE_REVERB_PORT="${REVERB_PORT}"
VITE_REVERB_SCHEME="${REVERB_SCHEME}"
```

- [ ] **Step 3: Add Reverb env to `.env`**

Open `.env`. Append the same block, replacing `REVERB_APP_KEY=` and `REVERB_APP_SECRET=` with generated values:

```bash
# Run to generate suggested values:
php -r "echo bin2hex(random_bytes(8));" # use for APP_KEY
php -r "echo bin2hex(random_bytes(16));" # use for APP_SECRET
```

Populate `REVERB_APP_KEY` with the first output and `REVERB_APP_SECRET` with the second.

If you're running the local dev host PHP loop (not Docker), set:
```
REVERB_HOST=127.0.0.1
REVERB_PORT=8080
REVERB_SCHEME=http
VITE_REVERB_HOST=127.0.0.1
VITE_REVERB_PORT=8080
VITE_REVERB_SCHEME=http
```

- [ ] **Step 4: Create the SWAG proxy-conf**

Create `swag/proxy-confs/skynet-ws.subdomain.conf`:

```nginx
## Version 2026/04/24
# SkyNet 1C₁ — Reverb WebSocket upstream
# Requires the `skynet` docker-compose project to be on the shared `swag` network.

server {
    listen 443 ssl;
    listen [::]:443 ssl;
    server_name skynet-ws.*;

    include /config/nginx/ssl.conf;
    client_max_body_size 0;

    location / {
        include /config/nginx/proxy.conf;
        include /config/nginx/resolver.conf;
        set $upstream_app skynet-reverb;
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

(The container name `skynet-reverb` matches `docker-compose.yml`'s `container_name`.)

- [ ] **Step 5: Run the test suite**

Run:
```bash
php artisan test
```
Expected: all green. The new compose services don't run during PHP tests.

- [ ] **Step 6: Commit**

```bash
git add docker-compose.yml .env.example .env swag/proxy-confs/skynet-ws.subdomain.conf
git commit -m "feat(1c1): reverb container + SWAG proxy-conf + env wiring"
```

**Note on `.env` committing:** if your `.env` is in `.gitignore` (it normally is), the `git add .env` above will be a no-op and that's fine. The operator populates `.env` from `.env.example` during deployment.

---

## Task 19: Client Echo + Pusher JS + `bootstrap.js`

**Files:**
- Modify: `package.json`, `package-lock.json` (or `yarn.lock` / `pnpm-lock.yaml`)
- Create: `resources/js/echo.js`
- Modify: `resources/js/app.js`
- Possibly modify: `resources/js/bootstrap.js` (create if absent)

- [ ] **Step 1: Install npm deps**

Run:
```bash
npm install --save-dev laravel-echo pusher-js
```

Expected: `package.json` `devDependencies` gains both packages; lockfile updated.

- [ ] **Step 2: Create `resources/js/echo.js`**

```js
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;
window.Echo = new Echo({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: import.meta.env.VITE_REVERB_HOST,
    wsPort: import.meta.env.VITE_REVERB_PORT ?? 80,
    wssPort: import.meta.env.VITE_REVERB_PORT ?? 443,
    forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
    enabledTransports: ['ws', 'wss'],
});
```

- [ ] **Step 3: Import it from `resources/js/app.js`**

Open `resources/js/app.js`. It currently contains:

```js
import './bootstrap';
```

Replace with:

```js
import './bootstrap';
import './echo';
```

- [ ] **Step 4: Verify `resources/js/bootstrap.js` exists**

Run:
```bash
test -f resources/js/bootstrap.js && echo ok || echo "MISSING - create it"
```

If `MISSING`, create `resources/js/bootstrap.js`:

```js
import axios from 'axios';
window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
```

- [ ] **Step 5: Build the JS bundle to confirm no errors**

Run:
```bash
npm run build
```

Expected: Vite build completes. If `@vitejs/plugin-vue` or similar complains about env vars, confirm `.env` has `VITE_REVERB_*` values (Task 18 Step 3).

- [ ] **Step 6: Run the test suite**

Run:
```bash
php artisan test
```
Expected: all green. Client JS changes don't affect server tests.

- [ ] **Step 7: Commit**

```bash
git add package.json package-lock.json resources/js/
git commit -m "feat(1c1): laravel-echo + pusher-js client wired for household subscriptions"
```

---

## Task 20: Dashboard\\Index replaces Placeholder

**Files:**
- Create: `app/Livewire/Dashboard/Index.php`
- Create: `resources/views/livewire/dashboard/index.blade.php`
- Create: `app/View/Components/WidgetPlaceholder.php`
- Create: `resources/views/components/widget-placeholder.blade.php`
- Create: `app/View/Components/DashboardComingSoon.php`
- Create: `resources/views/components/dashboard-coming-soon.blade.php`
- Modify: `routes/web.php`
- Delete: `app/Livewire/Dashboard/Placeholder.php`
- Delete: `resources/views/livewire/dashboard/placeholder.blade.php`

- [ ] **Step 1: Create `WidgetPlaceholder` blade component**

Create `app/View/Components/WidgetPlaceholder.php`:

```php
<?php

namespace App\View\Components;

use Illuminate\View\Component;

class WidgetPlaceholder extends Component
{
    public function __construct(
        public string $name = 'unknown',
        public string $size = 'medium',
    ) {}

    public function render()
    {
        return view('components.widget-placeholder');
    }
}
```

Create `resources/views/components/widget-placeholder.blade.php`:

```blade
<div
    @class([
        'rounded-xl border border-dashed border-gray-300 bg-gray-50 text-gray-400 p-6 flex items-center justify-center text-sm',
        'min-h-[6rem]'  => $size === 'small',
        'min-h-[10rem]' => $size === 'medium',
        'min-h-[16rem]' => $size === 'large',
    ])
    role="region"
    aria-label="{{ $name }} widget — coming soon"
>
    <span class="font-mono uppercase tracking-wide">{{ $name }}</span>
    <span class="mx-2">·</span>
    <span>Coming in 1C₂</span>
</div>
```

- [ ] **Step 2: Create `DashboardComingSoon` blade component**

Create `app/View/Components/DashboardComingSoon.php`:

```php
<?php

namespace App\View\Components;

use Illuminate\View\Component;

class DashboardComingSoon extends Component
{
    public function __construct(public string $preset) {}

    public function render()
    {
        return view('components.dashboard-coming-soon');
    }
}
```

Create `resources/views/components/dashboard-coming-soon.blade.php`:

```blade
<div class="max-w-2xl mx-auto my-12 px-6 text-center">
    <h1 class="text-2xl font-semibold">Your dashboard is coming soon.</h1>
    <p class="mt-3 text-gray-600">
        Personalized {{ $preset }} dashboards land in <strong>Plan 1C₂</strong>. In the meantime,
        everything you need is reachable from the main nav:
    </p>
    <ul class="mt-6 flex flex-wrap gap-3 justify-center text-sm">
        <li><a class="text-sky-600 hover:underline" href="/chores">Chores</a></li>
        <li><a class="text-sky-600 hover:underline" href="/rewards">Rewards</a></li>
        <li><a class="text-sky-600 hover:underline" href="/grocery">Grocery</a></li>
        <li><a class="text-sky-600 hover:underline" href="/calendar">Calendar</a></li>
    </ul>
</div>
```

- [ ] **Step 3: Create `Dashboard\Index` component**

Create `app/Livewire/Dashboard/Index.php`:

```php
<?php

namespace App\Livewire\Dashboard;

use App\Enums\DeviceKind;
use App\Models\Device;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.skynet')]
class Index extends Component
{
    public Device $device;
    public ?User $actingUser = null;
    public string $preset = 'personal';
    public array $layoutConfig = [];

    public function mount(): void
    {
        $this->device = request()->attributes->get('skynet_device');
        $this->actingUser = request()->attributes->get('acting_user');

        $this->preset = match ($this->device->kind) {
            DeviceKind::Kiosk => 'kiosk',
            DeviceKind::TabletPersonal => 'tablet_personal',
            default => 'personal',
        };

        $layout = $this->device->dashboardLayout;
        $this->layoutConfig = $layout?->config ?? [];
    }

    public function render()
    {
        return view('livewire.dashboard.index');
    }
}
```

- [ ] **Step 4: Create the Index view**

Create `resources/views/livewire/dashboard/index.blade.php`:

```blade
<div>
    @if ($preset === 'kiosk')
        <div class="p-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($layoutConfig as $slot)
                @switch($slot['widget'] ?? null)
                    @case('grocery_peek')
                        <livewire:widgets.grocery-peek
                            :size="$slot['size'] ?? 'small'"
                            :limit="$slot['limit'] ?? 8"
                            wire:key="grocery-peek"
                        />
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
</div>
```

- [ ] **Step 5: Update the home route**

Open `routes/web.php`. Replace the import:

```php
use App\Livewire\Dashboard\Placeholder as DashboardPlaceholder;
```

with:

```php
use App\Livewire\Dashboard\Index as DashboardIndex;
```

And replace the route line:

```php
Route::get('/',                 DashboardPlaceholder::class)->name('home');
```

with:

```php
Route::get('/',                 DashboardIndex::class)->name('home');
```

- [ ] **Step 6: Delete the old placeholder files**

Run:
```bash
git rm app/Livewire/Dashboard/Placeholder.php resources/views/livewire/dashboard/placeholder.blade.php
```

- [ ] **Step 7: Run the test suite**

Run:
```bash
php artisan test
```
Expected: mostly green. Any tests that targeted `DashboardPlaceholder` will fail — locate and retarget to `DashboardIndex`. Likely locations:
- `tests/Feature/Dashboard*Test.php`
- Any middleware integration test that hits `/`.

For each failing test, substitute the component class reference, re-run, confirm green.

- [ ] **Step 8: Commit**

```bash
git add app/Livewire/Dashboard/Index.php \
        resources/views/livewire/dashboard/index.blade.php \
        app/View/Components/WidgetPlaceholder.php \
        resources/views/components/widget-placeholder.blade.php \
        app/View/Components/DashboardComingSoon.php \
        resources/views/components/dashboard-coming-soon.blade.php \
        routes/web.php
git rm -f app/Livewire/Dashboard/Placeholder.php resources/views/livewire/dashboard/placeholder.blade.php 2>/dev/null || true
git commit -m "feat(1c1): Dashboard\\Index replaces Placeholder with kiosk widget host"
```

---

## Task 21: Widgets\\GroceryPeek + layout preset update

**Files:**
- Create: `app/Livewire/Widgets/GroceryPeek.php`
- Create: `resources/views/livewire/widgets/grocery-peek.blade.php`
- Modify: `app/Services/LayoutPresetService.php`
- Test: `tests/Feature/GroceryPeekTest.php`

- [ ] **Step 1: Write the failing widget test**

Create `tests/Feature/GroceryPeekTest.php`:

```php
<?php

use App\Events\GroceryItemAdded;
use App\Events\GroceryItemCompleted;
use App\Events\GroceryItemReopened;
use App\Livewire\Widgets\GroceryPeek;
use App\Models\GroceryItem;
use App\Models\User;
use Livewire\Livewire;

it('renders open grocery items newest first, limited to `$limit`', function () {
    $user = User::factory()->create();
    foreach (range(1, 12) as $n) {
        GroceryItem::create([
            'name' => "item {$n}",
            'added_by_user_id' => $user->id,
            'created_at' => now()->subMinutes(13 - $n),
        ]);
    }

    $rendered = Livewire::test(GroceryPeek::class, ['limit' => 8])->html();

    // Newest items visible; oldest three (items 1-4) are out of the limit.
    foreach (['item 12', 'item 11', 'item 10', 'item 9', 'item 8', 'item 7', 'item 6', 'item 5'] as $name) {
        expect($rendered)->toContain($name);
    }
    expect($rendered)->not->toContain('item 4');

    // Order check: 12 appears before 11, 11 before 10, etc.
    $positions = collect(['item 12', 'item 11', 'item 10', 'item 9'])
        ->map(fn ($n) => strpos($rendered, $n));
    expect($positions->toArray())->toEqual($positions->sort()->values()->toArray());
});

it('shows empty-state when no open items', function () {
    Livewire::test(GroceryPeek::class)
        ->assertSeeText('Grocery list is clear.');
});

it('skips completed items', function () {
    $user = User::factory()->create();
    GroceryItem::create(['name' => 'milk', 'added_by_user_id' => $user->id]);
    GroceryItem::create(['name' => 'bread', 'added_by_user_id' => $user->id, 'completed_at' => now()]);

    Livewire::test(GroceryPeek::class)
        ->assertSeeText('milk')
        ->assertDontSeeText('bread');
});

it('declares echo listeners for the three grocery events', function () {
    $reflection = new ReflectionClass(GroceryPeek::class);
    $method = $reflection->getMethod('onGroceryChanged');
    $attributes = collect($method->getAttributes(\Livewire\Attributes\On::class))
        ->map(fn ($a) => $a->newInstance()->event);

    expect($attributes)->toEqualCanonicalizing([
        'echo:household,GroceryItemAdded',
        'echo:household,GroceryItemCompleted',
        'echo:household,GroceryItemReopened',
    ]);
});
```

- [ ] **Step 2: Run and confirm failure**

```bash
php artisan test tests/Feature/GroceryPeekTest.php
```
Expected: FAIL — `Class "App\Livewire\Widgets\GroceryPeek" not found`.

- [ ] **Step 3: Create the widget**

Create `app/Livewire/Widgets/GroceryPeek.php`:

```php
<?php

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
        unset($this->items);
    }

    public function render()
    {
        return view('livewire.widgets.grocery-peek');
    }
}
```

- [ ] **Step 4: Create the widget view**

Create `resources/views/livewire/widgets/grocery-peek.blade.php`:

```blade
<a href="{{ route('grocery.index') }}"
   class="block rounded-xl bg-white shadow-sm border border-gray-200 p-4 hover:shadow-md transition">
    <div class="flex items-baseline justify-between">
        <h3 class="font-semibold text-gray-800">Grocery</h3>
        <span class="text-xs text-gray-400">peek</span>
    </div>

    @if ($this->items->isEmpty())
        <p class="mt-3 text-sm text-gray-500">Grocery list is clear.</p>
    @else
        <ul class="mt-3 space-y-1 text-sm text-gray-700">
            @foreach ($this->items as $item)
                <li class="flex items-center gap-2" wire:key="peek-{{ $item->id }}">
                    <span class="inline-block w-1.5 h-1.5 rounded-full bg-sky-500"></span>
                    <span class="truncate">{{ $item->name }}</span>
                </li>
            @endforeach
        </ul>
    @endif
</a>
```

- [ ] **Step 5: Run widget tests — green**

```bash
php artisan test tests/Feature/GroceryPeekTest.php
```
Expected: all four green.

- [ ] **Step 6: Update `LayoutPresetService` to seed `grocery_peek` on kiosks**

Open `app/Services/LayoutPresetService.php`. Replace the Kiosk case:

```php
DashboardPreset::KioskDefault => [
    ['widget' => 'placeholder', 'label' => 'Kitchen Kiosk'],
    ['widget' => 'avatar_strip'],
],
```

with:

```php
DashboardPreset::KioskDefault => [
    ['widget' => 'avatar_strip'],
    ['widget' => 'grocery_peek', 'size' => 'small', 'limit' => 8],
    ['widget' => 'today_events', 'size' => 'large'],
    ['widget' => 'family_chores', 'size' => 'medium'],
],
```

Why `today_events` / `family_chores` remain in the seed: the widget host renders them as `<x-widget-placeholder>` "Coming in 1C₂" cards (per spec §8.3); this keeps the kiosk layout visually complete and gives 1C₂ a natural drop-in site.

- [ ] **Step 7: Run LayoutPresetService tests to confirm no regression**

```bash
php artisan test --filter='LayoutPreset'
```

If any existing spec asserts the old kiosk shape, update it to the new shape. (Likely `tests/Unit/LayoutPresetServiceTest.php` if it exists.)

- [ ] **Step 8: Run full suite**

```bash
php artisan test
```
Expected: all green.

- [ ] **Step 9: Commit**

```bash
git add app/Livewire/Widgets/GroceryPeek.php \
        resources/views/livewire/widgets/grocery-peek.blade.php \
        app/Services/LayoutPresetService.php \
        tests/Feature/GroceryPeekTest.php
git commit -m "feat(1c1): Widgets\\GroceryPeek subscribes to household grocery events"
```

---

## Task 22: DashboardIndex feature test

**Files:**
- Test: `tests/Feature/DashboardIndexTest.php`

- [ ] **Step 1: Write the test**

Create `tests/Feature/DashboardIndexTest.php`:

```php
<?php

use App\Enums\DashboardPreset;
use App\Enums\DeviceKind;
use App\Livewire\Dashboard\Index as DashboardIndex;
use App\Models\DashboardLayout;
use App\Models\Device;
use Illuminate\Support\Facades\Crypt;

beforeEach(function () {
    app(\App\Services\SettingsService::class)->set('skynet.setup_completed', true);
});

it('renders kiosk preset with grocery_peek live and unknown slots placeheld', function () {
    $device = Device::create([
        'name' => 'Kiosk',
        'kind' => DeviceKind::Kiosk,
        'last_seen_at' => now(),
    ]);
    DashboardLayout::create([
        'device_id' => $device->id,
        'preset' => DashboardPreset::KioskDefault->value,
        'config' => [
            ['widget' => 'avatar_strip'],
            ['widget' => 'grocery_peek', 'size' => 'small', 'limit' => 8],
            ['widget' => 'today_events', 'size' => 'large'],
            ['widget' => 'family_chores', 'size' => 'medium'],
        ],
    ]);

    $cookie = Crypt::encryptString(json_encode(['device_id' => $device->id]));
    $this->withCookie(config('skynet.device.cookie_name'), $cookie);

    $response = $this->get('/');
    $response->assertOk()
        ->assertSeeText('Grocery')                       // grocery_peek widget
        ->assertSeeText('today_events')                  // placeholder
        ->assertSeeText('Coming in 1C₂')                 // placeholder body
        ->assertSeeText('family_chores');                // placeholder
});

it('renders personal preset as dashboard-coming-soon', function () {
    $device = Device::create([
        'name' => 'Phone',
        'kind' => DeviceKind::Personal,
        'last_seen_at' => now(),
    ]);
    DashboardLayout::create([
        'device_id' => $device->id,
        'preset' => DashboardPreset::PersonalDefault->value,
        'config' => [['widget' => 'placeholder']],
    ]);

    $cookie = Crypt::encryptString(json_encode(['device_id' => $device->id]));
    $this->withCookie(config('skynet.device.cookie_name'), $cookie);

    $response = $this->get('/');
    $response->assertOk()
        ->assertSeeText('Your dashboard is coming soon.')
        ->assertSeeText('personal');
});

it('renders tablet-personal preset as dashboard-coming-soon', function () {
    $device = Device::create([
        'name' => 'iPad',
        'kind' => DeviceKind::TabletPersonal,
        'last_seen_at' => now(),
    ]);
    DashboardLayout::create([
        'device_id' => $device->id,
        'preset' => DashboardPreset::TabletDefault->value,
        'config' => [['widget' => 'placeholder']],
    ]);

    $cookie = Crypt::encryptString(json_encode(['device_id' => $device->id]));
    $this->withCookie(config('skynet.device.cookie_name'), $cookie);

    $response = $this->get('/');
    $response->assertOk()
        ->assertSeeText('Your dashboard is coming soon.')
        ->assertSeeText('tablet_personal');
});
```

- [ ] **Step 2: Run the test**

```bash
php artisan test tests/Feature/DashboardIndexTest.php
```
Expected: all three green. If kiosk preset test fails because `avatar_strip` view needs `acting_user` in session, set it in the test's request cookies/session as needed — inspect the rendered response to see the exact error.

- [ ] **Step 3: Run full suite**

```bash
php artisan test
```
Expected: all green.

- [ ] **Step 4: Commit**

```bash
git add tests/Feature/DashboardIndexTest.php
git commit -m "test(1c1): Dashboard\\Index preset-routing coverage"
```

---

## Task 23: Dusk `KioskGroceryPeekBroadcastTest`

**Files:**
- Create: `tests/Browser/Concerns/ReverbProcess.php`
- Create: `tests/Browser/KioskGroceryPeekBroadcastTest.php`
- Modify: `.env.dusk.local`

- [ ] **Step 1: Add Reverb env to `.env.dusk.local`**

Open `.env.dusk.local`. Append:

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

- [ ] **Step 2: Rebuild the Vite bundle with Dusk env**

Because `VITE_REVERB_*` values are inlined at build time, the build used by Dusk's served app must see the Dusk values. The 1B workflow uses `DB_DATABASE=database/database.dusk.sqlite php artisan serve --port=8001` which runs the same compiled Vite build. For Reverb tests we need a Dusk-specific build.

Run:
```bash
cp .env.dusk.local .env.vite-dusk
npm run build  # will pick up .env, not .env.vite-dusk — so we need a different approach
```

Alternative and recommended: use Vite **dev mode** during Dusk broadcast tests. Add to the test harness trait:

- [ ] **Step 3: Create the Reverb-process trait**

Create `tests/Browser/Concerns/ReverbProcess.php`:

```php
<?php

namespace Tests\Browser\Concerns;

use Symfony\Component\Process\Process;

trait ReverbProcess
{
    protected ?Process $reverbProcess = null;

    protected function startReverb(): void
    {
        $this->reverbProcess = new Process(
            [
                PHP_BINARY,
                base_path('artisan'),
                'reverb:start',
                '--host=127.0.0.1',
                '--port=8080',
                '--no-interaction',
            ],
            base_path(),
            array_merge($_ENV, [
                'APP_ENV' => 'dusk.local',
                'DB_DATABASE' => base_path('database/database.dusk.sqlite'),
                'BROADCAST_CONNECTION' => 'reverb',
                'REVERB_APP_ID' => 'skynet-dusk',
                'REVERB_APP_KEY' => 'dusklocalkey',
                'REVERB_APP_SECRET' => 'dusklocalsecret',
                'REVERB_SERVER_HOST' => '127.0.0.1',
                'REVERB_SERVER_PORT' => '8080',
                'REVERB_HOST' => '127.0.0.1',
                'REVERB_PORT' => '8080',
                'REVERB_SCHEME' => 'http',
            ]),
            null,
            30.0
        );
        $this->reverbProcess->start();

        $deadline = time() + 10;
        while (time() < $deadline) {
            $fp = @fsockopen('127.0.0.1', 8080, $errno, $errstr, 0.5);
            if ($fp) {
                fclose($fp);
                return;
            }
            usleep(200_000);
        }

        $stderr = $this->reverbProcess->getErrorOutput();
        $stdout = $this->reverbProcess->getOutput();
        $this->reverbProcess->stop(1);
        $this->fail("Reverb did not become ready on 127.0.0.1:8080 within 10s.\nSTDOUT:\n{$stdout}\nSTDERR:\n{$stderr}");
    }

    protected function stopReverb(): void
    {
        if ($this->reverbProcess && $this->reverbProcess->isRunning()) {
            $this->reverbProcess->stop(3);
        }
        $this->reverbProcess = null;
    }
}
```

- [ ] **Step 4: Write the Dusk test**

Create `tests/Browser/KioskGroceryPeekBroadcastTest.php`:

```php
<?php

namespace Tests\Browser;

use App\Enums\DashboardPreset;
use App\Enums\DeviceKind;
use App\Enums\UserRole;
use App\Models\DashboardLayout;
use App\Models\Device;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\ReverbProcess;
use Tests\DuskTestCase;

class KioskGroceryPeekBroadcastTest extends DuskTestCase
{
    use ReverbProcess;

    protected function setUp(): void
    {
        parent::setUp();
        $this->startReverb();
    }

    protected function tearDown(): void
    {
        $this->stopReverb();
        parent::tearDown();
    }

    public function test_adding_grocery_in_one_browser_updates_kiosk_peek_in_another(): void
    {
        $this->resetDuskData();

        $adult = User::factory()->create([
            'role' => UserRole::Adult,
            'email' => 'adult@example.com',
            'password' => bcrypt('password'),
        ]);

        $kiosk = Device::create([
            'name' => 'Kiosk',
            'kind' => DeviceKind::Kiosk,
            'last_seen_at' => now(),
        ]);
        DashboardLayout::create([
            'device_id' => $kiosk->id,
            'preset' => DashboardPreset::KioskDefault->value,
            'config' => [
                ['widget' => 'grocery_peek', 'size' => 'small', 'limit' => 8],
                ['widget' => 'avatar_strip'],
            ],
        ]);
        $kioskCookie = Crypt::encryptString(json_encode(['device_id' => $kiosk->id]));

        $personal = Device::create([
            'name' => 'Phone',
            'kind' => DeviceKind::Personal,
            'last_seen_at' => now(),
        ]);
        $personalCookie = Crypt::encryptString(json_encode(['device_id' => $personal->id]));

        $this->browse(function (Browser $kioskBrowser, Browser $adultBrowser) use (
            $kioskCookie,
            $personalCookie,
            $adult
        ) {
            // Kiosk browser: load dashboard; grocery_peek starts empty.
            $kioskBrowser->visit('/')
                ->addCookie(config('skynet.device.cookie_name'), $kioskCookie, encrypt: false)
                ->visit('/')
                ->waitForText('Grocery list is clear.', 10);

            // Adult browser: log in + add an item.
            $adultBrowser->visit('/')
                ->addCookie(config('skynet.device.cookie_name'), $personalCookie, encrypt: false)
                ->visit('/login')
                ->type('email', $adult->email)
                ->type('password', 'password')
                ->press('Log in')
                ->visit('/grocery')
                ->type('input[wire\\:model\\.live\\.debounce\\.200ms="input"], input[name="input"]', 'bread')
                ->keys('input[name="input"]', '{enter}');

            // Kiosk browser: within 10s the peek should show "bread".
            $kioskBrowser->waitForText('bread', 10)
                ->assertSee('bread');
        });
    }
}
```

- [ ] **Step 5: Run the Dusk broadcast test**

Ensure a Vite dev server is running with Dusk env, for `VITE_REVERB_*` to be live-injected:

```bash
# Terminal 1: serve app
DB_DATABASE=database/database.dusk.sqlite php artisan serve --port=8001 --host=127.0.0.1 &
SERVE_PID=$!

# Terminal 2: Vite dev server pointing at Dusk env (so VITE_REVERB_* are correct)
# Option A: temporary .env swap (safe because .env is gitignored)
cp .env .env.bak
cp .env.dusk.local .env
npm run build

# Terminal 3: run Dusk
php artisan dusk tests/Browser/KioskGroceryPeekBroadcastTest.php

# cleanup
kill $SERVE_PID
cp .env.bak .env
rm .env.bak
```

Expected: 1 passing. The test's `setUp` starts Reverb on 127.0.0.1:8080; `tearDown` kills it. Widget updates within 10 s.

**If the test flakes** — common causes:
1. Reverb boot race: increase the `deadline` in `startReverb()` from 10 to 20.
2. Vite bundle using wrong Reverb env: confirm `npm run build` ran against `.env.dusk.local` contents. In the browser DevTools Network → WS tab, check the WebSocket target — if it's not `ws://127.0.0.1:8080/app/dusklocalkey` the bundle is wrong.
3. `npm run dev` alternative: if `build` proves fiddly, run `npm run dev` with `.env.dusk.local` symlinked as `.env` — Vite serves assets live at `http://localhost:5173` and picks up env at request time.
4. Queue worker not draining the broadcast: Reverb container + queue worker both need the same SQLite DB. For the Dusk test, the `php artisan serve` runs in-process for feature work BUT broadcasts are queued; you ALSO need a queue worker in a fourth terminal:
   ```bash
   DB_DATABASE=database/database.dusk.sqlite php artisan queue:work --once &
   ```
   or, simpler, set `BROADCAST_CONNECTION=null` in `.env.dusk.local` and temporarily make the 13 events implement `ShouldBroadcastNow` for Dusk. Cleaner alternative: set `QUEUE_CONNECTION=sync` for Dusk only.
   
   **Recommended:** add `QUEUE_CONNECTION=sync` to `.env.dusk.local`. This sidesteps the worker entirely for Dusk runs and is the minimal change with no production impact.

- [ ] **Step 6: Apply the Dusk queue-sync recommendation**

Open `.env.dusk.local`. Append or replace:

```
QUEUE_CONNECTION=sync
```

Re-run the test. Expected: green within 10 s of the grocery add.

- [ ] **Step 7: Commit**

```bash
git add tests/Browser/Concerns/ReverbProcess.php \
        tests/Browser/KioskGroceryPeekBroadcastTest.php \
        .env.dusk.local
git commit -m "test(1c1): dusk cross-browser grocery_peek live-broadcast proof"
```

(`.env.dusk.local` may be gitignored; if so the `git add` is a no-op. Document the required values in Task 24's runbook.)

---

## Task 24: Runbook + developer notes

**Files:**
- Create: `docs/superpowers/notes/reverb-windows-dev-loop.md`

- [ ] **Step 1: Write the Reverb Windows dev loop note**

Create `docs/superpowers/notes/reverb-windows-dev-loop.md`:

```markdown
# Reverb on Windows — dev loop

For iterating on `grocery_peek`, `PinGateModal`, or any other 1C₁ + 1C₂ surface that depends on WebSocket broadcasting.

## Prerequisites
- Host PHP 8.3 with the `zip` extension and `cacert.pem` configured (per 1B Windows setup — see `memory/plan_1b_progress.md`).
- `.env` contains the Reverb local-dev values:
  ```
  BROADCAST_CONNECTION=reverb
  REVERB_APP_ID=skynet
  REVERB_APP_KEY=<any 16-hex>
  REVERB_APP_SECRET=<any 32-hex>
  REVERB_HOST=127.0.0.1
  REVERB_PORT=8080
  REVERB_SCHEME=http
  VITE_REVERB_APP_KEY=${REVERB_APP_KEY}
  VITE_REVERB_HOST=127.0.0.1
  VITE_REVERB_PORT=8080
  VITE_REVERB_SCHEME=http
  QUEUE_CONNECTION=database   # (or `sync` — see below)
  ```

## Four-terminal loop

1. **Laravel app**: `php artisan serve --host=127.0.0.1 --port=8000`
2. **Queue worker** (only needed if `QUEUE_CONNECTION=database`):
   ```
   php artisan queue:work --tries=3
   ```
   Alternative: set `QUEUE_CONNECTION=sync` in `.env` to skip this terminal. Broadcasting will be synchronous with the dispatching request — fine for dev.
3. **Reverb server**:
   ```
   php artisan reverb:start --host=127.0.0.1 --port=8080
   ```
4. **Vite dev server** (for hot-reloading frontend with Reverb env values):
   ```
   npm run dev
   ```
   The Vite dev server bakes `VITE_REVERB_*` at request time, not build time, so env edits take effect on next browser reload.

## Smoke procedure

Open `http://127.0.0.1:8000` in two Chrome tabs. On tab A, navigate to `/grocery` (authenticate if needed); on tab B, navigate to `/` on a kiosk device (use DevTools → Application → Cookies to inject a `skynet_device` cookie for a seeded kiosk Device row).

- DevTools → Network → WS: a WebSocket connection to `ws://127.0.0.1:8080/app/<REVERB_APP_KEY>` opens on both tabs.
- Add an item in tab A. Tab B's `grocery_peek` card updates within 2 s.

If the WS connection is missing: check that `window.Echo` is populated (DevTools console). If it fails to connect: confirm `reverb:start` is running and that `REVERB_APP_KEY` matches between `.env` (server) and `VITE_REVERB_APP_KEY` (client build).

## Container smoke (deployment)

Once SWAG is configured with `skynet-ws.subdomain.conf`:

```
docker compose up -d
docker compose ps                # all four services healthy: app, web, queue, reverb
docker compose exec app php artisan tinker
> \App\Events\ChoreCompleted::dispatch(1, 2, 3);
> exit
docker compose logs queue --tail 20 # shows the broadcast job processed
wscat -c wss://skynet-ws.<household-domain>/app/<REVERB_APP_KEY>   # handshake succeeds
```

If SWAG rejects the WS upgrade, confirm the `Upgrade`/`Connection: upgrade` headers in `swag/proxy-confs/skynet-ws.subdomain.conf` and that the `skynet` compose project is on the `swag` network (required — the proxy resolves `skynet-reverb` by service name over the shared network).
```

- [ ] **Step 2: Run the full suite one more time**

```bash
php artisan test
```
Expected: all green.

- [ ] **Step 3: Commit**

```bash
git add docs/superpowers/notes/reverb-windows-dev-loop.md
git commit -m "docs(1c1): Reverb Windows dev loop + container smoke runbook"
```

---

## Task 25: Final verification + merge prep

**Files:**
- None (verification only)

- [ ] **Step 1: Run the full Pest suite**

```bash
php artisan test
```
Expected: **all green**. Target count: 212 (1B baseline) + approximately:
- 5 `ToastsTest` (Task 1)
- 6 `ToastEmissionSweepTest` (Task 3)
- 5 `PinGateModalTest` (Task 4)
- 6 `ActionSiteReplayTest` (Task 7)
- 1 `QueueBroadcastHandoffTest` (Task 16)
- 52 `BroadcastShapeTest` (Task 14)
- 4 `GroceryPeekTest` (Task 21)
- 3 `DashboardIndexTest` (Task 22)

Approximate total: ~294 Pest tests green.

- [ ] **Step 2: Run all Dusk tests**

```bash
DB_DATABASE=database/database.dusk.sqlite php artisan serve --port=8001 --host=127.0.0.1 &
SERVE_PID=$!
php artisan dusk
kill $SERVE_PID
```

Expected: all Dusk tests passing:
- 1B's 4 existing Dusk tests
- `AdultRewardFlowWithPinTest` (Task 12)
- `PinModalBehaviorTest` (Task 13)
- `KioskGroceryPeekBroadcastTest` (Task 23)

Total: 7 Dusk tests passing.

- [ ] **Step 3: Manual container smoke**

Run:
```bash
docker compose build
docker compose up -d
docker compose ps
```

Expected: four services in "healthy" or "running" state: `app`, `web`, `queue`, `reverb`. If `reverb` restarts, check `docker compose logs reverb` — the most common failure is missing `REVERB_APP_KEY`/`SECRET` env.

Then:
```bash
docker compose exec app php artisan tinker
> \App\Events\ChoreCompleted::dispatch(1, 2, 3);
> exit
docker compose logs queue --tail 30
```

Expected: the broadcast job is processed (a line mentioning `Illuminate\Broadcasting\BroadcastEvent` with the event name).

Tear down:
```bash
docker compose down
```

- [ ] **Step 4: Update the memory file with the merge**

Once Step 1 + Step 2 + Step 3 all pass, update `memory/plan_1c1_progress.md` (create if absent):

```markdown
---
name: Plan 1C₁ — implementation in progress
description: 1C₁ on branch plan-1c1-realtime-foundation; all tasks complete; pending merge.
type: project
---
All 25 tasks green. Pest ~294 green, Dusk 7 green. Ready for fast-forward merge.
Carry-forward to 1C₂:
- Remaining widgets (today_events, upcoming_events, my_chores, family_chores, grocery_list, approvals, points)
- Personal + tablet-personal preset renderers
- Dashboard layout editor UI (adult settings)
- Private channels `user.{id}` and `device.{id}` with auth callbacks in `routes/channels.php`
```

Add a pointer in `memory/MEMORY.md` (replacing or alongside the 1B line):

```
- [Plan 1C₁ in progress](plan_1c1_progress.md) — branch `plan-1c1-realtime-foundation`; 25 tasks green; ready for merge
```

- [ ] **Step 5: Offer the merge**

```bash
git log --oneline main..HEAD
```

Expected: the list of ~24-25 commits from the 25 tasks. If ready:

```bash
git checkout main
git merge --ff-only plan-1c1-realtime-foundation
git log --oneline -5
```

Expected: fast-forward merge succeeds; the top commit is the runbook docs from Task 24.

If the merge is not a fast-forward (`main` advanced during development), rebase the feature branch onto main first.

---

## Self-Review Checklist (for the plan author — not executor)

After writing this plan, verify against the spec:

- [x] Spec §2.1 Goals — each goal has a task: Reverb container (18), SWAG config (18), 13 events ShouldBroadcast (14,15), Echo client (19), `grocery_peek` subscribes (21), kiosk dashboard host (20), PinGateModal (5), five gated sites wired (7,8,9,10), toasts (1,2,3), Dusk coverage (12,13,23).
- [x] Spec §4 Infrastructure — Reverb container (18), SWAG config (18), `.env` (18), client wiring (19), composer dep (17), routes/channels.php (17), Windows dev loop (24).
- [x] Spec §5 Event flip — 13 classes (15), queue worker (16), regression safety audit (15 step 5), BroadcastShapeTest (14).
- [x] Spec §6 PIN modal — component (5), blade (5), action-site pattern (8,9,10), race/timing tests (4 + 13).
- [x] Spec §7 Toasts — component (2), contract (1,2), emission sweep (3), modal-interaction note honored (toast-over-modal avoided in blade).
- [x] Spec §8 Kiosk dashboard host — Dashboard\Index (20), widget switch/dispatch in blade (20), WidgetPlaceholder (20), DashboardComingSoon (20), GroceryPeek widget (21), seed update (21 step 6), tests (22).
- [x] Spec §9 Testing — unit (1, 14), feature (3, 4, 7, 16, 22), Dusk (12, 13, 23), manual smoke runbook (24).
- [x] Spec §10 Error handling — queue worker restart policy (18), Reverb unavailable handled by Livewire reconnect (covered implicitly by not adding explicit error UI), PIN modal dismiss preserves state (6.6 + test 4).
- [x] Spec §11 Build sequence — plan tasks mirror the 9-step sequence: toast (1-3), PIN (4-10), Dusk 4.2/4.3 (12-13), event flip (14-15), queue worker (16), Reverb (17-18), Echo (19), widget host (20-22), Dusk broadcast (23), docs (24), verify (25).
- [x] Spec §12 Decision log — every decision is honored: 1C₁/1C₂ split, grocery_peek proof widget, household-only channel, queue worker added, PinGateModal singleton, kiosk-only renderer, widgets re-query on signal, broadcastAs basename, cross-browser Dusk automated, toast-over-modal avoided.

---

## Execution Handoff

This plan is complete and will be committed to `docs/superpowers/plans/2026-04-24-skynet-1c1-realtime-foundation.md`.

**Two execution options:**

1. **Subagent-Driven (recommended)** — dispatch a fresh subagent per task, review between tasks, fast iteration. Ideal for this plan because: (a) each task is self-contained; (b) the Dusk broadcast task (#23) is genuinely novel and benefits from a fresh context window when iterating on Reverb+Windows fiddliness; (c) the PIN modal work and the event flip are independently verifiable.

2. **Inline Execution** — execute tasks in the current session using `superpowers:executing-plans`, batch-execution with checkpoints for review.

**Which approach do you prefer?**
