# SkyNet Plan 1B — Core Features Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Ship the three user-facing features that give SkyNet its reason to exist — calendar, chores with a points/rewards economy, and a shared grocery list — as standalone full pages on top of the 1A foundation. End state: a family can add events, assign and complete chores, redeem rewards, and keep a grocery list, entirely from the URL bar. Every mutation dispatches a domain event (plain `Dispatchable`, not yet `ShouldBroadcast`) so Plan 1C becomes a Reverb-wiring exercise rather than a retrofit.

**Architecture:** Monolithic Laravel 11 app (continuing from 1A). Three feature verticals (Grocery, Calendar, Chores+Rewards) ship in sequence, each end-to-end (migration → model → factory → service → policy → Livewire component → route → tests) before the next begins. An initial "Phase 0" lands the broadcast event class scaffolding so feature tasks can dispatch events from day one. A final "Phase 4" lands the navigation shell and two Dusk browser tests that exercise the two highest-value end-to-end flows.

**Tech Stack:** PHP 8.3 · Laravel 11 · SQLite (WAL) · Livewire 3 · Alpine.js 3 · Tailwind CSS 3 · Pest 2 · Laravel Dusk 8 · Carbon 3.

**Spec reference:** [`docs/superpowers/specs/2026-04-23-skynet-1b-core-features-design.md`](../specs/2026-04-23-skynet-1b-core-features-design.md). Section numbers referenced below come from that spec.

**Prior plan:** [`docs/superpowers/plans/2026-04-22-skynet-1a-foundation.md`](2026-04-22-skynet-1a-foundation.md) — every file and pattern used here extends what 1A built.

---

## End State Verification (read first)

When every task in this plan is complete, the following manual smoke test passes on a fresh clone:

1. `docker compose up -d` on a fresh clone boots the app.
2. Complete the 1A setup wizard (two adults, three kids with PINs, pick a timezone, register this browser as a `personal` device).
3. `/grocery` shows an empty list. Type "milk" in the quick-add input → hit Enter → row appears "added by <you>". Tick the checkbox — row moves to "Done today" with strikethrough. Un-tick within the minute — row reappears in the active list.
4. Type "milk" again in the quick-add input — inline "Already on the list." message appears; no duplicate row.
5. `/calendar` shows an empty agenda + a month strip for the current month. Tap "+" → fill the form (title "Dinner with Grandma", all-day off, tomorrow 6 PM–8 PM, category Family, attendees: all adults + one kid). Submit. The event appears in the agenda under tomorrow's header; the month strip shows a dot on tomorrow's cell.
6. `/chores/templates` (as an adult) lets you create a `daily` template "Clear dishes" · 5 points · rotation `[kid1, kid2, kid3]`. Save.
7. `php artisan chores:generate` fills the next 7 days of chores. `/chores` shows seven "Clear dishes" rows — one per day — each assigned to one of the three kids in rotation order.
8. On a second browser registered as a `kiosk`, tap a kid's avatar → `/chores` → tap "Done" on today's chore. The row moves to completed; `/rewards` (for that kid) shows their balance = 5.
9. `/rewards` (as an adult): create a reward "30 min screen time" · cost 10 points. Kid earns more chores, balance reaches 10. Kid taps Request on the reward → PIN prompt modal → correct PIN → status = `requested`. `/rewards/approvals` (adult) shows the request. Tap "Approve & fulfill" → `reward_redemptions.status = fulfilled`, `points_ledger` has a -10 debit, kid's balance = 0.
10. `php artisan test` runs the full Pest suite (unit + feature + policy) with **all tests green**. `php artisan dusk` runs the two new browser tests green against a real server.
11. `Event::assertDispatched(ChoreCompleted::class, …)` (and companions for all 13 events) is verified by the Pest suite — this is the 1C-readiness contract.

---

## File Structure Map

Files created or modified by this plan (alphabetical within each group).

**Config**
- Modify: `bootstrap/app.php` — schedule wiring via `->withSchedule(...)` closure (Laravel 11 style)
- Modify: `config/skynet.php` — add `kiosk.pin_reverify_seconds`, `grocery.archive_days`, `grocery.visible_done_hours`, `chores.generation_window_days`

**Enums** (`app/Enums/`)
- Create: `CadenceType.php` — `daily | weekdays | weekly | every_n_days`
- Create: `AssignmentType.php` — `fixed | rotation`
- Create: `LedgerReason.php` — `chore_completed | chore_uncompleted | reward_redeemed | adjustment`
- Create: `RedemptionStatus.php` — `requested | approved | denied | fulfilled`

**Migrations** (`database/migrations/`)
- Create: `2026_04_23_000100_create_grocery_items_table.php`
- Create: `2026_04_23_000200_create_events_table.php`
- Create: `2026_04_23_000300_create_event_attendees_table.php`
- Create: `2026_04_23_000400_create_points_ledger_table.php`
- Create: `2026_04_23_000500_create_chore_templates_table.php`
- Create: `2026_04_23_000600_create_chores_table.php`
- Create: `2026_04_23_000700_create_rewards_table.php`
- Create: `2026_04_23_000800_create_reward_redemptions_table.php`

**Models** (`app/Models/`)
- Create: `GroceryItem.php`, `Event.php`, `EventAttendee.php` (if needed as pivot model), `PointsLedgerEntry.php`, `ChoreTemplate.php`, `Chore.php`, `Reward.php`, `RewardRedemption.php`

**Factories** (`database/factories/`)
- Create: one per model above (`GroceryItemFactory.php` … `RewardRedemptionFactory.php`)

**Events** (`app/Events/` — created all at once in Phase 0)
- Create: `ChoreAdded.php`, `ChoreCompleted.php`, `ChoreUncompleted.php`, `RewardRequested.php`, `RewardDecided.php`, `RewardFulfilled.php`, `PointsAdjusted.php`, `EventCreated.php`, `EventUpdated.php`, `EventDeleted.php`, `GroceryItemAdded.php`, `GroceryItemCompleted.php`, `GroceryItemReopened.php`

**Exceptions** (`app/Exceptions/`)
- Create: `PinRequiredException.php`

**Services** (`app/Services/`)
- Create: `GroceryAutocomplete.php`, `GroceryCleanup.php`, `PointsLedger.php`, `CadencePlanner.php`, `RotationAdvancer.php`, `ChoreScheduler.php`, `ChoreCompletion.php`, `KioskPinGate.php`

**Policies** (`app/Policies/`)
- Create: `GroceryItemPolicy.php`, `EventPolicy.php`, `ChorePolicy.php`, `ChoreTemplatePolicy.php`, `RewardPolicy.php`, `RedemptionPolicy.php`, `LedgerPolicy.php`
- Modify: `app/Providers/AppServiceProvider.php` — register the seven policies

**Console commands** (`app/Console/Commands/`)
- Create: `GenerateScheduledChores.php`, `CleanupGroceryArchive.php`

**Livewire components** (`app/Livewire/`)
- Create: `Grocery/ListComponent.php`, `Grocery/QuickAdd.php`
- Create: `Calendar/Index.php`, `Calendar/MonthStrip.php`, `Calendar/Agenda.php`, `Calendar/EventForm.php`
- Create: `Chores/Index.php`, `Chores/Templates.php`, `Chores/AdHocForm.php`
- Create: `Rewards/Catalog.php`, `Rewards/Approvals.php`, `Rewards/Fulfillment.php`, `Rewards/Adjustment.php`
- Modify: `Dashboard/Placeholder.php` — grow into the real nav container

**Blade views** (`resources/views/`)
- Create: `livewire/grocery/list.blade.php`, `livewire/grocery/quick-add.blade.php`
- Create: `livewire/calendar/index.blade.php`, `livewire/calendar/month-strip.blade.php`, `livewire/calendar/agenda.blade.php`, `livewire/calendar/event-form.blade.php`
- Create: `livewire/chores/index.blade.php`, `livewire/chores/templates.blade.php`, `livewire/chores/ad-hoc-form.blade.php`
- Create: `livewire/rewards/catalog.blade.php`, `livewire/rewards/approvals.blade.php`, `livewire/rewards/fulfillment.blade.php`, `livewire/rewards/adjustment.blade.php`
- Modify: `layouts/skynet.blade.php` — add top nav
- Create: `components/nav.blade.php` — rendered by `layouts/skynet.blade.php`

**Routes**
- Modify: `routes/web.php` — add `/grocery`, `/calendar`, `/chores`, `/chores/templates`, `/rewards`, `/rewards/approvals`, `/rewards/fulfillment`

**Seeders / test helpers** (`database/seeders/`)
- Create: `WeekOfActivitySeeder.php` — test-only helper used in feature tests that want realistic state

**Tests** (`tests/`)
- Unit: `tests/Unit/CadencePlannerTest.php`, `RotationAdvancerTest.php`, `ChoreSchedulerTest.php`, `PointsLedgerTest.php`, `GroceryAutocompleteTest.php`, `LedgerReasonEnumTest.php`, `CadenceTypeEnumTest.php`, `AssignmentTypeEnumTest.php`, `RedemptionStatusEnumTest.php`
- Feature: `tests/Feature/EventClassesScaffoldTest.php`, `GroceryListTest.php`, `GroceryAddDedupeTest.php`, `GroceryCompleteReopenTest.php`, `GroceryCleanupCommandTest.php`, `CalendarCreateEventTest.php`, `CalendarEditDeleteTest.php`, `CalendarMonthStripTest.php`, `ChoreTemplateCrudTest.php`, `ChoreGenerationCommandTest.php`, `ChoreCompletionTest.php`, `ChoreUncompletionTest.php`, `ChoreAdHocTest.php`, `RewardCatalogTest.php`, `RewardRedemptionRequestTest.php`, `RewardApprovalRaceTest.php`, `RewardFulfillmentTest.php`, `PointsAdjustmentTest.php`, `KioskPinGateTest.php`, `NavShellTest.php`
- Policy: `tests/Feature/Policies/GroceryItemPolicyTest.php`, `EventPolicyTest.php`, `ChorePolicyTest.php`, `ChoreTemplatePolicyTest.php`, `RewardPolicyTest.php`, `RedemptionPolicyTest.php`, `LedgerPolicyTest.php`
- Browser: `tests/Browser/KidRewardFlowTest.php`, `ChoreCompletionLedgerTest.php`

---

## Conventions used in this plan

- **"Run tests" commands assume** `php artisan test --filter=<ClassName>` from project root. CI-style full runs use `php artisan test` with no filter.
- **Every task ends with a commit** on the current branch. Commit messages follow the Conventional Commits style already used by 1A (`feat:`, `fix:`, `test:`, `chore:`, `docs:`).
- **Event dispatch assertions** use `Event::fake([…explicit class list…])` at the top of tests rather than `Event::fake()` with no args, so Livewire's internal events stay live.
- **When tasks reference "the acting user"**, that's `request()->attributes->get('acting_user')` — set by the `skynet.acting` middleware from 1A (`TrackActingUser`). Adults on personal devices: `Auth::user()`. Kiosks: `KioskSession::actingUser()`. Can be null.
- **All new Livewire components** use `#[Layout('layouts.skynet')]` (same layout 1A's components use).
- **Factories take explicit role states** (`User::factory()->adult()`, `User::factory()->kid(pin: '1234')`) — see `database/factories/UserFactory.php` from 1A for pattern.

---

## Phase 0 — Shared Setup

One task. Lands the 13 broadcast event classes upfront so every subsequent feature can dispatch events on the first commit that touches it. No interfaces yet — these are plain `Dispatchable` data carriers. 1C will add `ShouldBroadcast` + `broadcastOn()` + `broadcastWith()`.

---

## Task 0.1: Broadcast event class scaffolding (all 13)

**Files:**
- Create: `app/Events/ChoreAdded.php`
- Create: `app/Events/ChoreCompleted.php`
- Create: `app/Events/ChoreUncompleted.php`
- Create: `app/Events/RewardRequested.php`
- Create: `app/Events/RewardDecided.php`
- Create: `app/Events/RewardFulfilled.php`
- Create: `app/Events/PointsAdjusted.php`
- Create: `app/Events/EventCreated.php`
- Create: `app/Events/EventUpdated.php`
- Create: `app/Events/EventDeleted.php`
- Create: `app/Events/GroceryItemAdded.php`
- Create: `app/Events/GroceryItemCompleted.php`
- Create: `app/Events/GroceryItemReopened.php`
- Create: `tests/Feature/EventClassesScaffoldTest.php`

- [ ] **Step 1: Write the failing scaffold test**

Create `tests/Feature/EventClassesScaffoldTest.php`:

```php
<?php

use App\Events\ChoreAdded;
use App\Events\ChoreCompleted;
use App\Events\ChoreUncompleted;
use App\Events\EventCreated;
use App\Events\EventDeleted;
use App\Events\EventUpdated;
use App\Events\GroceryItemAdded;
use App\Events\GroceryItemCompleted;
use App\Events\GroceryItemReopened;
use App\Events\PointsAdjusted;
use App\Events\RewardDecided;
use App\Events\RewardFulfilled;
use App\Events\RewardRequested;

it('instantiates every 1B event class with a payload', function () {
    expect(new ChoreAdded(choreId: 1, assigneeId: 2, dueAt: now(), source: 'template'))
        ->choreId->toBe(1)
        ->source->toBe('template');

    expect(new ChoreCompleted(choreId: 1, assigneeId: 2, completedByUserId: 3))->choreId->toBe(1);
    expect(new ChoreUncompleted(choreId: 1, assigneeId: 2, uncompletedByUserId: 3))->choreId->toBe(1);
    expect(new RewardRequested(redemptionId: 1, userId: 2, rewardId: 3))->redemptionId->toBe(1);
    expect(new RewardDecided(redemptionId: 1, decision: 'approved', decidedByUserId: 2))->decision->toBe('approved');
    expect(new RewardFulfilled(redemptionId: 1, userId: 2, decidedByUserId: 3))->redemptionId->toBe(1);
    expect(new PointsAdjusted(userId: 1, delta: -5, note: 'Lost remote', adjustedByUserId: 2))->delta->toBe(-5);
    expect(new EventCreated(eventId: 1, createdByUserId: 2))->eventId->toBe(1);
    expect(new EventUpdated(eventId: 1))->eventId->toBe(1);
    expect(new EventDeleted(eventId: 1))->eventId->toBe(1);
    expect(new GroceryItemAdded(itemId: 1, name: 'Milk', addedByUserId: 2))->name->toBe('Milk');
    expect(new GroceryItemCompleted(itemId: 1, completedByUserId: 2))->itemId->toBe(1);
    expect(new GroceryItemReopened(itemId: 1, reopenedByUserId: 2))->itemId->toBe(1);
});

it('every event class uses Dispatchable trait', function () {
    $classes = [
        ChoreAdded::class, ChoreCompleted::class, ChoreUncompleted::class,
        RewardRequested::class, RewardDecided::class, RewardFulfilled::class, PointsAdjusted::class,
        EventCreated::class, EventUpdated::class, EventDeleted::class,
        GroceryItemAdded::class, GroceryItemCompleted::class, GroceryItemReopened::class,
    ];

    foreach ($classes as $class) {
        expect(trait_uses_recursive($class))
            ->toHaveKey(\Illuminate\Foundation\Events\Dispatchable::class);
    }
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=EventClassesScaffoldTest
```

Expected: FAIL — all 13 event classes don't exist yet.

- [ ] **Step 3: Create all 13 event classes**

Each uses the same skeleton: `use Dispatchable`, constructor-promoted readonly public fields. Create each file.

`app/Events/ChoreAdded.php`:

```php
<?php

namespace App\Events;

use Carbon\CarbonInterface;
use Illuminate\Foundation\Events\Dispatchable;

final class ChoreAdded
{
    use Dispatchable;

    public function __construct(
        public readonly int $choreId,
        public readonly int $assigneeId,
        public readonly CarbonInterface $dueAt,
        public readonly string $source, // 'template' | 'ad_hoc'
    ) {}
}
```

`app/Events/ChoreCompleted.php`:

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

`app/Events/ChoreUncompleted.php`:

```php
<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class ChoreUncompleted
{
    use Dispatchable;

    public function __construct(
        public readonly int $choreId,
        public readonly int $assigneeId,
        public readonly int $uncompletedByUserId,
    ) {}
}
```

`app/Events/RewardRequested.php`:

```php
<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class RewardRequested
{
    use Dispatchable;

    public function __construct(
        public readonly int $redemptionId,
        public readonly int $userId,
        public readonly int $rewardId,
    ) {}
}
```

`app/Events/RewardDecided.php`:

```php
<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class RewardDecided
{
    use Dispatchable;

    public function __construct(
        public readonly int $redemptionId,
        public readonly string $decision, // 'approved' | 'denied'
        public readonly int $decidedByUserId,
    ) {}
}
```

`app/Events/RewardFulfilled.php`:

```php
<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class RewardFulfilled
{
    use Dispatchable;

    public function __construct(
        public readonly int $redemptionId,
        public readonly int $userId,
        public readonly int $decidedByUserId,
    ) {}
}
```

`app/Events/PointsAdjusted.php`:

```php
<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class PointsAdjusted
{
    use Dispatchable;

    public function __construct(
        public readonly int $userId,
        public readonly int $delta,
        public readonly string $note,
        public readonly int $adjustedByUserId,
    ) {}
}
```

`app/Events/EventCreated.php`:

```php
<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class EventCreated
{
    use Dispatchable;

    public function __construct(
        public readonly int $eventId,
        public readonly int $createdByUserId,
    ) {}
}
```

`app/Events/EventUpdated.php`:

```php
<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class EventUpdated
{
    use Dispatchable;

    public function __construct(
        public readonly int $eventId,
    ) {}
}
```

`app/Events/EventDeleted.php`:

```php
<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class EventDeleted
{
    use Dispatchable;

    public function __construct(
        public readonly int $eventId,
    ) {}
}
```

`app/Events/GroceryItemAdded.php`:

```php
<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class GroceryItemAdded
{
    use Dispatchable;

    public function __construct(
        public readonly int $itemId,
        public readonly string $name,
        public readonly int $addedByUserId,
    ) {}
}
```

`app/Events/GroceryItemCompleted.php`:

```php
<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class GroceryItemCompleted
{
    use Dispatchable;

    public function __construct(
        public readonly int $itemId,
        public readonly int $completedByUserId,
    ) {}
}
```

`app/Events/GroceryItemReopened.php`:

```php
<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class GroceryItemReopened
{
    use Dispatchable;

    public function __construct(
        public readonly int $itemId,
        public readonly int $reopenedByUserId,
    ) {}
}
```

- [ ] **Step 4: Run the test to confirm it passes**

```bash
php artisan test --filter=EventClassesScaffoldTest
```

Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add app/Events tests/Feature/EventClassesScaffoldTest.php
git commit -m "feat: scaffold 13 broadcast event classes for 1B (plain Dispatchable)"
```

---

## Phase 1 — Grocery

The smallest feature. Establishes the pattern — migration → model → factory → service → policy → Livewire → route → tests with `Event::assertDispatched` — before heavier features. Six tasks.

---

## Task 1.1: `grocery_items` migration, model, factory

**Files:**
- Create: `database/migrations/2026_04_23_000100_create_grocery_items_table.php`
- Create: `app/Models/GroceryItem.php`
- Create: `database/factories/GroceryItemFactory.php`
- Create: `tests/Feature/GroceryListTest.php`

- [ ] **Step 1: Write the failing model test**

Create `tests/Feature/GroceryListTest.php` (seed with model-level checks only for now; Livewire component tests land in Task 1.5):

```php
<?php

use App\Models\GroceryItem;
use App\Models\User;

it('creates a grocery item with added_by_user relationship', function () {
    $adult = User::factory()->adult()->create();
    $item = GroceryItem::factory()->for($adult, 'addedBy')->create(['name' => 'Milk']);

    expect($item->name)->toBe('Milk')
        ->and($item->completed_at)->toBeNull()
        ->and($item->addedBy->id)->toBe($adult->id);
});

it('marks an item completed and exposes an isOpen helper', function () {
    $item = GroceryItem::factory()->create();
    expect($item->isOpen())->toBeTrue();

    $item->update(['completed_at' => now(), 'completed_by_user_id' => User::factory()->adult()->create()->id]);
    expect($item->fresh()->isOpen())->toBeFalse();
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=GroceryListTest
```

Expected: FAIL — `GroceryItem` model does not exist.

- [ ] **Step 3: Write the migration**

Create `database/migrations/2026_04_23_000100_create_grocery_items_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('grocery_items', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->foreignId('added_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('completed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable()->index();
            $table->timestamps();

            $table->index(['completed_at', 'name']); // powers autocomplete + recency queries
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grocery_items');
    }
};
```

- [ ] **Step 4: Write the model**

Create `app/Models/GroceryItem.php`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GroceryItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'added_by_user_id',
        'completed_by_user_id',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
        ];
    }

    public function addedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by_user_id');
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by_user_id');
    }

    public function isOpen(): bool
    {
        return $this->completed_at === null;
    }
}
```

- [ ] **Step 5: Write the factory**

Create `database/factories/GroceryItemFactory.php`:

```php
<?php

namespace Database\Factories;

use App\Models\GroceryItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class GroceryItemFactory extends Factory
{
    protected $model = GroceryItem::class;

    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Milk', 'Eggs', 'Bread', 'Apples', 'Rice', 'Chicken', 'Pasta', 'Yogurt']),
            'added_by_user_id' => User::factory()->adult(),
            'completed_by_user_id' => null,
            'completed_at' => null,
        ];
    }

    public function completed(?User $by = null): static
    {
        return $this->state(function (array $attrs) use ($by) {
            return [
                'completed_at' => now(),
                'completed_by_user_id' => $by?->id ?? User::factory()->adult(),
            ];
        });
    }
}
```

- [ ] **Step 6: Run tests to confirm they pass**

```bash
php artisan test --filter=GroceryListTest
```

Expected: PASS (two tests green).

- [ ] **Step 7: Commit**

```bash
git add database/migrations/2026_04_23_000100_create_grocery_items_table.php \
        app/Models/GroceryItem.php \
        database/factories/GroceryItemFactory.php \
        tests/Feature/GroceryListTest.php
git commit -m "feat: grocery_items table with model and factory"
```

---

## Task 1.2: `GroceryAutocomplete` service

**Files:**
- Create: `app/Services/GroceryAutocomplete.php`
- Create: `tests/Unit/GroceryAutocompleteTest.php`

- [ ] **Step 1: Write the failing unit test**

Create `tests/Unit/GroceryAutocompleteTest.php`:

```php
<?php

use App\Models\GroceryItem;
use App\Models\User;
use App\Services\GroceryAutocomplete;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->adult = User::factory()->adult()->create();
});

it('returns top 20 distinct names by recency when query is empty', function () {
    // 25 items; we expect at most 20 in output, most recent first.
    foreach (range(1, 25) as $i) {
        GroceryItem::factory()->for($this->adult, 'addedBy')->create([
            'name' => "Item $i",
            'created_at' => now()->subMinutes(25 - $i),
        ]);
    }

    $service = app(GroceryAutocomplete::class);
    $results = $service->suggest('');

    expect($results)->toHaveCount(20);
    expect($results->first()['name'])->toBe('Item 25'); // most recent
});

it('case-insensitively groups identical names and ranks by most recent appearance', function () {
    GroceryItem::factory()->for($this->adult, 'addedBy')->create(['name' => 'Milk', 'created_at' => now()->subHours(5)]);
    GroceryItem::factory()->for($this->adult, 'addedBy')->create(['name' => 'MILK', 'created_at' => now()->subMinute()]);
    GroceryItem::factory()->for($this->adult, 'addedBy')->create(['name' => 'Eggs', 'created_at' => now()->subHour()]);

    $service = app(GroceryAutocomplete::class);
    $results = $service->suggest('');

    // Only two distinct (case-insensitive) entries.
    expect($results)->toHaveCount(2);
    // Milk ranks first because its most recent occurrence is newer.
    expect($results->first()['name'])->toBe('MILK');
});

it('prefix-matches case-insensitively', function () {
    GroceryItem::factory()->for($this->adult, 'addedBy')->create(['name' => 'Milk']);
    GroceryItem::factory()->for($this->adult, 'addedBy')->create(['name' => 'Milk chocolate']);
    GroceryItem::factory()->for($this->adult, 'addedBy')->create(['name' => 'Bread']);

    $service = app(GroceryAutocomplete::class);
    $results = $service->suggest('mi');

    expect($results->pluck('name')->all())
        ->toContain('Milk')
        ->toContain('Milk chocolate')
        ->not->toContain('Bread');
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=GroceryAutocompleteTest
```

Expected: FAIL — `GroceryAutocomplete` does not exist.

- [ ] **Step 3: Implement the service**

Create `app/Services/GroceryAutocomplete.php`:

```php
<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GroceryAutocomplete
{
    /**
     * Return up to 20 distinct grocery names grouped case-insensitively,
     * ranked by most recent creation. Optional prefix filter.
     *
     * @return Collection<int, array{name: string, last_used_at: string}>
     */
    public function suggest(string $query = ''): Collection
    {
        $q = trim($query);
        $builder = DB::table('grocery_items')
            ->selectRaw('name, MAX(created_at) AS last_used_at')
            ->groupByRaw('LOWER(name)')
            ->orderByDesc('last_used_at')
            ->limit(20);

        if ($q !== '') {
            // Prefix match, case-insensitive
            $builder->whereRaw('LOWER(name) LIKE ?', [strtolower($q) . '%']);
        }

        return collect($builder->get())->map(fn ($row) => [
            'name' => $row->name,
            'last_used_at' => $row->last_used_at,
        ]);
    }
}
```

- [ ] **Step 4: Run tests to confirm they pass**

```bash
php artisan test --filter=GroceryAutocompleteTest
```

Expected: PASS (three tests green).

- [ ] **Step 5: Commit**

```bash
git add app/Services/GroceryAutocomplete.php tests/Unit/GroceryAutocompleteTest.php
git commit -m "feat: GroceryAutocomplete service (case-insensitive, recency-ranked)"
```

---

## Task 1.3: `GroceryCleanup` + `grocery:cleanup` command + kernel schedule

**Files:**
- Create: `app/Services/GroceryCleanup.php`
- Create: `app/Console/Commands/CleanupGroceryArchive.php`
- Modify: `bootstrap/app.php` — add `->withSchedule(...)` closure
- Modify: `config/skynet.php` — add `grocery.archive_days` default = 30
- Create: `tests/Feature/GroceryCleanupCommandTest.php`

- [ ] **Step 1: Write the failing command test**

Create `tests/Feature/GroceryCleanupCommandTest.php`:

```php
<?php

use App\Models\GroceryItem;
use App\Models\User;

it('deletes completed items older than the archive window', function () {
    $adult = User::factory()->adult()->create();

    $old = GroceryItem::factory()->for($adult, 'addedBy')->create([
        'name' => 'Ancient cheese',
        'completed_at' => now()->subDays(35),
        'completed_by_user_id' => $adult->id,
    ]);
    $recentCompleted = GroceryItem::factory()->for($adult, 'addedBy')->create([
        'name' => 'Recent bread',
        'completed_at' => now()->subDays(10),
        'completed_by_user_id' => $adult->id,
    ]);
    $openAncient = GroceryItem::factory()->for($adult, 'addedBy')->create([
        'name' => 'Never done',
        'created_at' => now()->subDays(60),
    ]);

    $this->artisan('grocery:cleanup')
        ->expectsOutputToContain('1 item deleted')
        ->assertOk();

    expect(GroceryItem::whereKey($old->id)->exists())->toBeFalse()
        ->and(GroceryItem::whereKey($recentCompleted->id)->exists())->toBeTrue()
        ->and(GroceryItem::whereKey($openAncient->id)->exists())->toBeTrue();
});

it('respects the grocery.archive_days config override', function () {
    config(['skynet.grocery.archive_days' => 7]);
    $adult = User::factory()->adult()->create();

    GroceryItem::factory()->for($adult, 'addedBy')->create([
        'name' => 'Day 10',
        'completed_at' => now()->subDays(10),
        'completed_by_user_id' => $adult->id,
    ]);

    $this->artisan('grocery:cleanup')->assertOk();

    expect(GroceryItem::where('name', 'Day 10')->exists())->toBeFalse();
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=GroceryCleanupCommandTest
```

Expected: FAIL — command and service don't exist.

- [ ] **Step 3: Add config key**

Modify `config/skynet.php`. Add the `grocery` block inside the returned array so it becomes:

```php
<?php

return [
    'device' => [
        'cookie_name' => 'skynet_device',
        'cookie_days' => 365,
    ],
    'kiosk' => [
        'acting_user_idle_timeout_seconds' => 300,
        'maintenance_mode_idle_minutes' => 10,
        'pin_lockout_threshold' => 5,
        'pin_lockout_minutes' => 5,
        'pin_reverify_seconds' => 30,
    ],
    'grocery' => [
        'archive_days' => 30,
        'visible_done_hours' => 24,
    ],
    'chores' => [
        'generation_window_days' => 7,
    ],
];
```

(We add all 1B config keys at once rather than threading incrementally; the kiosk PIN reverify window and chores window are referenced in later tasks.)

- [ ] **Step 4: Implement the service**

Create `app/Services/GroceryCleanup.php`:

```php
<?php

namespace App\Services;

use App\Models\GroceryItem;

class GroceryCleanup
{
    public function run(): int
    {
        $days = (int) config('skynet.grocery.archive_days', 30);

        return GroceryItem::query()
            ->whereNotNull('completed_at')
            ->where('completed_at', '<', now()->subDays($days))
            ->delete();
    }
}
```

- [ ] **Step 5: Implement the command**

Create `app/Console/Commands/CleanupGroceryArchive.php`:

```php
<?php

namespace App\Console\Commands;

use App\Services\GroceryCleanup;
use Illuminate\Console\Command;

class CleanupGroceryArchive extends Command
{
    protected $signature = 'grocery:cleanup';
    protected $description = 'Hard-delete completed grocery items older than the archive window';

    public function handle(GroceryCleanup $cleanup): int
    {
        $deleted = $cleanup->run();
        $this->info("{$deleted} item" . ($deleted === 1 ? '' : 's') . ' deleted.');
        return self::SUCCESS;
    }
}
```

- [ ] **Step 6: Wire the schedule**

Modify `bootstrap/app.php`. Add `->withSchedule(...)` between `->withMiddleware(...)` and `->withExceptions(...)`:

```php
<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'skynet.device' => \App\Http\Middleware\EnsureDeviceRegistered::class,
            'skynet.setup'  => \App\Http\Middleware\RequireSetup::class,
            'skynet.acting' => \App\Http\Middleware\TrackActingUser::class,
        ]);
    })
    ->withSchedule(function (Schedule $schedule) {
        $schedule->command('grocery:cleanup')->dailyAt('03:00');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
```

(The `chores:generate` schedule entry gets added in Task 3.9.)

- [ ] **Step 7: Run tests to confirm they pass**

```bash
php artisan test --filter=GroceryCleanupCommandTest
```

Expected: PASS (two tests green).

- [ ] **Step 8: Commit**

```bash
git add app/Services/GroceryCleanup.php \
        app/Console/Commands/CleanupGroceryArchive.php \
        bootstrap/app.php \
        config/skynet.php \
        tests/Feature/GroceryCleanupCommandTest.php
git commit -m "feat: grocery:cleanup command (30-day archive) + schedule wiring"
```

---

## Task 1.4: `GroceryItemPolicy` + registration

**Files:**
- Create: `app/Policies/GroceryItemPolicy.php`
- Modify: `app/Providers/AppServiceProvider.php`
- Create: `tests/Feature/Policies/GroceryItemPolicyTest.php`

- [ ] **Step 1: Write the failing policy test**

Create `tests/Feature/Policies/GroceryItemPolicyTest.php`:

```php
<?php

use App\Models\GroceryItem;
use App\Models\User;
use App\Policies\GroceryItemPolicy;
use App\Services\SettingsService;

beforeEach(function () {
    $this->policy = app(GroceryItemPolicy::class);
    $this->settings = app(SettingsService::class);
});

it('lets any role view grocery items', function () {
    $adult = User::factory()->adult()->create();
    $kid = User::factory()->kid()->create();

    expect($this->policy->viewAny($adult))->toBeTrue()
        ->and($this->policy->viewAny($kid))->toBeTrue();
});

it('always lets adults add items', function () {
    $this->settings->set('grocery.kids_can_add', false);
    $adult = User::factory()->adult()->create();
    expect($this->policy->create($adult))->toBeTrue();
});

it('gates kid adds on settings.grocery.kids_can_add', function () {
    $kid = User::factory()->kid()->create();

    $this->settings->set('grocery.kids_can_add', true);
    expect($this->policy->create($kid))->toBeTrue();

    $this->settings->set('grocery.kids_can_add', false);
    expect($this->policy->create($kid))->toBeFalse();
});

it('lets anyone complete or reopen', function () {
    $kid = User::factory()->kid()->create();
    $adult = User::factory()->adult()->create();
    $item = GroceryItem::factory()->for($adult, 'addedBy')->create();

    expect($this->policy->complete($kid, $item))->toBeTrue()
        ->and($this->policy->complete($adult, $item))->toBeTrue()
        ->and($this->policy->reopen($kid, $item))->toBeTrue()
        ->and($this->policy->reopen($adult, $item))->toBeTrue();
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=GroceryItemPolicyTest
```

Expected: FAIL — policy class does not exist.

- [ ] **Step 3: Implement the policy**

Create `app/Policies/GroceryItemPolicy.php`:

```php
<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\GroceryItem;
use App\Models\User;
use App\Services\SettingsService;

class GroceryItemPolicy
{
    public function __construct(private SettingsService $settings) {}

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        if ($user->role === UserRole::Adult) {
            return true;
        }

        if ($user->role === UserRole::Kid) {
            return (bool) $this->settings->get('grocery.kids_can_add', true);
        }

        return false;
    }

    public function complete(User $user, GroceryItem $item): bool
    {
        return $user->role->isHuman();
    }

    public function reopen(User $user, GroceryItem $item): bool
    {
        return $user->role->isHuman();
    }
}
```

Note: constructor DI works because policy classes are resolved from the container when Laravel auto-resolves them via the `Gate::policy(...)` registration below.

- [ ] **Step 4: Register the policy**

Modify `app/Providers/AppServiceProvider.php`. Replace `boot()` with:

```php
public function boot(): void
{
    \Illuminate\Support\Facades\Gate::policy(
        \App\Models\GroceryItem::class,
        \App\Policies\GroceryItemPolicy::class,
    );
}
```

(Other policies will be added to this method as they're introduced.)

- [ ] **Step 5: Run tests to confirm they pass**

```bash
php artisan test --filter=GroceryItemPolicyTest
```

Expected: PASS (four tests green).

- [ ] **Step 6: Commit**

```bash
git add app/Policies/GroceryItemPolicy.php \
        app/Providers/AppServiceProvider.php \
        tests/Feature/Policies/GroceryItemPolicyTest.php
git commit -m "feat: GroceryItemPolicy (kid-add gated by setting)"
```

---

## Task 1.5: `Livewire\Grocery\ListComponent` + `Livewire\Grocery\QuickAdd` + views

**Files:**
- Create: `app/Livewire/Grocery/ListComponent.php`
- Create: `app/Livewire/Grocery/QuickAdd.php`
- Create: `resources/views/livewire/grocery/list.blade.php`
- Create: `resources/views/livewire/grocery/quick-add.blade.php`
- Create: `tests/Feature/GroceryAddDedupeTest.php`
- Create: `tests/Feature/GroceryCompleteReopenTest.php`

The Livewire layer has two components so the quick-add can live inside both the `/grocery` page and (eventually in 1C) a widget. `ListComponent` owns the list rendering + complete/reopen actions; `QuickAdd` owns the input + autocomplete dropdown + add action.

- [ ] **Step 1: Write the failing dedupe test**

Create `tests/Feature/GroceryAddDedupeTest.php`:

```php
<?php

use App\Events\GroceryItemAdded;
use App\Livewire\Grocery\QuickAdd;
use App\Models\GroceryItem;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

beforeEach(function () {
    $this->adult = User::factory()->adult()->create();
    Auth::login($this->adult);
});

it('adds a new item and dispatches GroceryItemAdded', function () {
    Event::fake([GroceryItemAdded::class]);

    Livewire::test(QuickAdd::class)
        ->set('input', 'Milk')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('input', '')
        ->assertSet('dupMessage', '');

    expect(GroceryItem::where('name', 'Milk')->count())->toBe(1);

    Event::assertDispatched(GroceryItemAdded::class, function ($event) {
        return $event->name === 'Milk' && $event->addedByUserId === $this->adult->id;
    });
});

it('silently dedupes against open items with same name (case-insensitive, trimmed)', function () {
    GroceryItem::factory()->for($this->adult, 'addedBy')->create(['name' => 'Milk']);
    Event::fake([GroceryItemAdded::class]);

    Livewire::test(QuickAdd::class)
        ->set('input', '  milk  ')
        ->call('submit')
        ->assertSet('input', '')
        ->assertSet('dupMessage', 'Already on the list.');

    expect(GroceryItem::where('name', 'like', 'milk')->count())->toBe(1);
    Event::assertNotDispatched(GroceryItemAdded::class);
});

it('allows re-adding a completed item', function () {
    GroceryItem::factory()->for($this->adult, 'addedBy')->completed($this->adult)->create(['name' => 'Milk']);
    Event::fake([GroceryItemAdded::class]);

    Livewire::test(QuickAdd::class)
        ->set('input', 'Milk')
        ->call('submit')
        ->assertSet('input', '')
        ->assertSet('dupMessage', '');

    expect(GroceryItem::whereNull('completed_at')->where('name', 'Milk')->count())->toBe(1);
    Event::assertDispatched(GroceryItemAdded::class);
});

it('blocks kid adds when settings.grocery.kids_can_add = false', function () {
    app(\App\Services\SettingsService::class)->set('grocery.kids_can_add', false);

    $kid = User::factory()->kid()->create();
    Auth::logout();

    // Kid is acting via kiosk (simulated): we set the attribute TrackActingUser would set.
    $this->withRequestAttributes(['acting_user' => $kid]); // helper defined below if needed

    Livewire::test(QuickAdd::class)
        ->set('input', 'Candy')
        ->call('submit')
        ->assertForbidden();
});
```

> If `withRequestAttributes` doesn't exist as a helper, replace the last `it(...)` block with explicit request setup using `app('request')->attributes->set('acting_user', $kid)` before the `Livewire::test` call. Both approaches exercise the same code path.

- [ ] **Step 2: Write the failing complete/reopen test**

Create `tests/Feature/GroceryCompleteReopenTest.php`:

```php
<?php

use App\Events\GroceryItemCompleted;
use App\Events\GroceryItemReopened;
use App\Livewire\Grocery\ListComponent;
use App\Models\GroceryItem;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

beforeEach(function () {
    $this->adult = User::factory()->adult()->create();
    Auth::login($this->adult);
});

it('completes an item, setting completed_at + completer, and dispatches event', function () {
    $item = GroceryItem::factory()->for($this->adult, 'addedBy')->create(['name' => 'Milk']);
    Event::fake([GroceryItemCompleted::class]);

    Livewire::test(ListComponent::class)
        ->call('complete', $item->id)
        ->assertHasNoErrors();

    $item->refresh();
    expect($item->completed_at)->not->toBeNull()
        ->and($item->completed_by_user_id)->toBe($this->adult->id);

    Event::assertDispatched(GroceryItemCompleted::class, fn ($e) => $e->itemId === $item->id);
});

it('reopens an item within 24h of completion and dispatches event', function () {
    $item = GroceryItem::factory()->for($this->adult, 'addedBy')->completed($this->adult)->create([
        'name' => 'Milk',
        'completed_at' => now()->subHours(2),
    ]);
    Event::fake([GroceryItemReopened::class]);

    Livewire::test(ListComponent::class)
        ->call('reopen', $item->id)
        ->assertHasNoErrors();

    $item->refresh();
    expect($item->completed_at)->toBeNull()
        ->and($item->completed_by_user_id)->toBeNull();

    Event::assertDispatched(GroceryItemReopened::class, fn ($e) => $e->itemId === $item->id);
});

it('refuses to reopen an item older than 24h', function () {
    $item = GroceryItem::factory()->for($this->adult, 'addedBy')->completed($this->adult)->create([
        'completed_at' => now()->subHours(25),
    ]);

    Livewire::test(ListComponent::class)
        ->call('reopen', $item->id)
        ->assertHasErrors('reopen');

    $item->refresh();
    expect($item->completed_at)->not->toBeNull();
});
```

- [ ] **Step 3: Run tests to confirm they fail**

```bash
php artisan test --filter=Grocery
```

Expected: FAIL — Livewire classes don't exist.

- [ ] **Step 4: Implement `QuickAdd`**

Create `app/Livewire/Grocery/QuickAdd.php`:

```php
<?php

namespace App\Livewire\Grocery;

use App\Events\GroceryItemAdded;
use App\Models\GroceryItem;
use App\Services\GroceryAutocomplete;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;

class QuickAdd extends Component
{
    public string $input = '';
    public string $dupMessage = '';
    public bool $dropdownOpen = false;

    public function updatedInput(): void
    {
        $this->dupMessage = '';
        $this->dropdownOpen = true;
    }

    #[Computed(persist: false)]
    public function suggestions()
    {
        return app(GroceryAutocomplete::class)->suggest($this->input);
    }

    public function pickSuggestion(string $name): void
    {
        $this->input = $name;
        $this->submit();
    }

    public function submit(): void
    {
        $actor = request()->attributes->get('acting_user') ?? auth()->user();
        abort_unless($actor !== null, 403);
        abort_unless(Gate::forUser($actor)->allows('create', GroceryItem::class), 403);

        $name = trim(preg_replace('/\s+/', ' ', $this->input));
        if ($name === '') {
            return;
        }

        $dup = GroceryItem::query()
            ->whereNull('completed_at')
            ->whereRaw('LOWER(name) = ?', [strtolower($name)])
            ->exists();

        if ($dup) {
            $this->input = '';
            $this->dupMessage = 'Already on the list.';
            $this->dropdownOpen = false;
            return;
        }

        $item = GroceryItem::create([
            'name' => $name,
            'added_by_user_id' => $actor->id,
        ]);

        GroceryItemAdded::dispatch($item->id, $item->name, $actor->id);

        $this->input = '';
        $this->dupMessage = '';
        $this->dropdownOpen = false;

        $this->dispatch('grocery:item-added');
    }

    public function render()
    {
        return view('livewire.grocery.quick-add');
    }
}
```

- [ ] **Step 5: Implement `ListComponent`**

Create `app/Livewire/Grocery/ListComponent.php`:

```php
<?php

namespace App\Livewire\Grocery;

use App\Events\GroceryItemCompleted;
use App\Events\GroceryItemReopened;
use App\Models\GroceryItem;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

#[Layout('layouts.skynet')]
class ListComponent extends Component
{
    public bool $showHistorical = false; // toggles the 24h–30d window

    #[On('grocery:item-added')]
    public function refresh(): void {}

    public function complete(int $itemId): void
    {
        $item = GroceryItem::findOrFail($itemId);
        $actor = request()->attributes->get('acting_user') ?? auth()->user();
        abort_unless($actor !== null, 403);
        abort_unless(Gate::forUser($actor)->allows('complete', $item), 403);

        if ($item->completed_at !== null) {
            return; // idempotent
        }

        $item->update([
            'completed_at' => now(),
            'completed_by_user_id' => $actor->id,
        ]);

        GroceryItemCompleted::dispatch($item->id, $actor->id);
    }

    public function reopen(int $itemId): void
    {
        $item = GroceryItem::findOrFail($itemId);
        $actor = request()->attributes->get('acting_user') ?? auth()->user();
        abort_unless($actor !== null, 403);
        abort_unless(Gate::forUser($actor)->allows('reopen', $item), 403);

        if ($item->completed_at === null) {
            return;
        }

        if ($item->completed_at->lt(now()->subHours((int) config('skynet.grocery.visible_done_hours', 24)))) {
            $this->addError('reopen', 'This item was completed more than 24 hours ago — re-add it instead.');
            return;
        }

        $item->update(['completed_at' => null, 'completed_by_user_id' => null]);

        GroceryItemReopened::dispatch($item->id, $actor->id);
    }

    public function toggleHistorical(): void
    {
        $this->showHistorical = ! $this->showHistorical;
    }

    public function render()
    {
        $visibleHours = (int) config('skynet.grocery.visible_done_hours', 24);
        $archiveDays = (int) config('skynet.grocery.archive_days', 30);

        $open = GroceryItem::query()
            ->whereNull('completed_at')
            ->with('addedBy')
            ->orderByDesc('created_at')
            ->get();

        $doneToday = GroceryItem::query()
            ->whereNotNull('completed_at')
            ->where('completed_at', '>=', now()->subHours($visibleHours))
            ->with('addedBy', 'completedBy')
            ->orderByDesc('completed_at')
            ->get();

        $historical = $this->showHistorical
            ? GroceryItem::query()
                ->whereNotNull('completed_at')
                ->where('completed_at', '<', now()->subHours($visibleHours))
                ->where('completed_at', '>=', now()->subDays($archiveDays))
                ->with('addedBy', 'completedBy')
                ->orderByDesc('completed_at')
                ->get()
            : collect();

        return view('livewire.grocery.list', [
            'open' => $open,
            'doneToday' => $doneToday,
            'historical' => $historical,
        ]);
    }
}
```

- [ ] **Step 6: Implement the quick-add view**

Create `resources/views/livewire/grocery/quick-add.blade.php`:

```blade
<div class="w-full">
    <div class="relative">
        <input
            type="text"
            wire:model.live.debounce.200ms="input"
            wire:keydown.enter.prevent="submit"
            @focus="$wire.dropdownOpen = true"
            placeholder="Add something to the list…"
            class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
            aria-label="Grocery item name"
        />

        @if($dropdownOpen && $this->suggestions->isNotEmpty())
            <div class="absolute left-0 right-0 mt-1 max-h-60 overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg z-10">
                @foreach($this->suggestions as $s)
                    <button
                        type="button"
                        wire:click="pickSuggestion('{{ addslashes($s['name']) }}')"
                        class="block w-full px-4 py-2 text-left hover:bg-gray-100"
                    >
                        {{ $s['name'] }}
                    </button>
                @endforeach
            </div>
        @endif
    </div>

    <div class="mt-2 flex items-center gap-2">
        <button
            wire:click="submit"
            class="rounded bg-blue-600 px-3 py-1 text-white hover:bg-blue-700 disabled:opacity-50"
        >Add</button>

        @if($dupMessage !== '')
            <span class="text-sm text-amber-600" wire:remove.after="2000">{{ $dupMessage }}</span>
        @endif
    </div>
</div>
```

- [ ] **Step 7: Implement the list view**

Create `resources/views/livewire/grocery/list.blade.php`:

```blade
<div class="mx-auto max-w-2xl p-4">
    <h1 class="mb-4 text-2xl font-semibold">Grocery List</h1>

    <div class="mb-6">
        <livewire:grocery.quick-add />
    </div>

    @error('reopen')
        <div class="mb-3 rounded bg-amber-50 px-3 py-2 text-sm text-amber-700">{{ $message }}</div>
    @enderror

    <section aria-label="Open items">
        @forelse($open as $item)
            <label class="flex items-center gap-3 border-b border-gray-100 py-2">
                <input type="checkbox" wire:click="complete({{ $item->id }})" class="h-5 w-5" />
                <span class="flex-1">{{ $item->name }}</span>
                <span class="text-xs text-gray-500">added by {{ $item->addedBy?->name }}</span>
            </label>
        @empty
            <p class="py-4 text-center text-sm text-gray-500">Nothing on the list. Add something above.</p>
        @endforelse
    </section>

    @if($doneToday->isNotEmpty())
        <details class="mt-6" open>
            <summary class="cursor-pointer text-sm font-semibold text-gray-700">Done today ({{ $doneToday->count() }})</summary>
            @foreach($doneToday as $item)
                <label class="flex items-center gap-3 border-b border-gray-50 py-2 text-gray-400 line-through">
                    <input type="checkbox" checked wire:click="reopen({{ $item->id }})" class="h-5 w-5" />
                    <span class="flex-1">{{ $item->name }}</span>
                </label>
            @endforeach
        </details>
    @endif

    <div class="mt-8">
        <button wire:click="toggleHistorical" class="text-sm text-blue-600 hover:underline">
            {{ $showHistorical ? 'Hide' : 'Show' }} older completed items
        </button>
        @if($showHistorical)
            <ul class="mt-3 space-y-1">
                @foreach($historical as $item)
                    <li class="text-sm text-gray-500 line-through">{{ $item->name }} <span class="text-xs">({{ $item->completed_at->diffForHumans() }})</span></li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
```

- [ ] **Step 8: Run tests to confirm they pass**

```bash
php artisan test --filter=Grocery
```

Expected: PASS (all grocery-related tests green).

- [ ] **Step 9: Commit**

```bash
git add app/Livewire/Grocery \
        resources/views/livewire/grocery \
        tests/Feature/GroceryAddDedupeTest.php \
        tests/Feature/GroceryCompleteReopenTest.php
git commit -m "feat: grocery QuickAdd + ListComponent with dedupe and 24h reopen window"
```

---

## Task 1.6: `/grocery` route + full-page smoke test

**Files:**
- Modify: `routes/web.php`
- Create: `tests/Feature/GroceryPageTest.php`

- [ ] **Step 1: Write the failing route test**

Create `tests/Feature/GroceryPageTest.php`:

```php
<?php

use App\Models\Device;
use App\Models\GroceryItem;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

beforeEach(function () {
    // Minimum setup so skynet.setup + skynet.device middleware pass.
    $adult = User::factory()->adult()->create();
    $device = Device::factory()->personal($adult)->create();
    $this->withCookie(config('skynet.device.cookie_name'),
        \Illuminate\Support\Facades\Crypt::encryptString(json_encode(['device_id' => $device->id])));
    Auth::login($adult);
    $this->adult = $adult;
});

it('renders /grocery with current open items', function () {
    GroceryItem::factory()->for($this->adult, 'addedBy')->create(['name' => 'Milk']);
    GroceryItem::factory()->for($this->adult, 'addedBy')->create(['name' => 'Eggs']);

    $this->get('/grocery')
        ->assertOk()
        ->assertSeeLivewire(\App\Livewire\Grocery\ListComponent::class)
        ->assertSee('Milk')
        ->assertSee('Eggs');
});
```

> Requires `Device::factory()->personal($adult)` — if 1A's DeviceFactory doesn't have that state, add it in 1A's DeviceFactory as a patch in this task. Check first; if it exists, no patch needed.

- [ ] **Step 2: Check the device factory for a `personal()` state**

```bash
grep -n "personal" database/factories/DeviceFactory.php
```

If a `personal()` state exists that takes an owner User, skip the next step. Otherwise, add it.

- [ ] **Step 3: (Conditional) Add `personal()` state to `DeviceFactory`**

Modify `database/factories/DeviceFactory.php`. Inside the class, add:

```php
public function personal(?\App\Models\User $owner = null): static
{
    return $this->state(function () use ($owner) {
        $owner ??= \App\Models\User::factory()->adult()->create();
        return [
            'name' => "{$owner->name}'s phone",
            'kind' => \App\Enums\DeviceKind::Personal->value,
            'owner_user_id' => $owner->id,
            'registered_by_user_id' => $owner->id,
        ];
    });
}

public function kiosk(?\App\Models\User $registeredBy = null): static
{
    return $this->state(function () use ($registeredBy) {
        $registeredBy ??= \App\Models\User::factory()->adult()->create();
        return [
            'name' => 'Kitchen Wall',
            'kind' => \App\Enums\DeviceKind::Kiosk->value,
            'owner_user_id' => null,
            'registered_by_user_id' => $registeredBy->id,
        ];
    });
}
```

Optional user args + eager fallback resolution in both branches. Keeps 1A's no-arg call sites working while supporting the owner-explicit form used throughout Plan 1B. These states are reused by many tests across Phases 1–4.

- [ ] **Step 4: Run the test to confirm it fails with "route not defined"**

```bash
php artisan test --filter=GroceryPageTest
```

Expected: FAIL — `/grocery` returns 404.

- [ ] **Step 5: Add the route**

Modify `routes/web.php`. Replace the entire `Route::get('/', ...)` block with a group so we can add siblings:

```php
<?php

use App\Livewire\Dashboard\Placeholder as DashboardPlaceholder;
use App\Livewire\Devices\Register as DeviceRegister;
use App\Livewire\Grocery\ListComponent as GroceryList;
use App\Livewire\Setup\Wizard;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'skynet.setup', 'skynet.device', 'skynet.acting'])->group(function () {
    Route::get('/',         DashboardPlaceholder::class)->name('home');
    Route::get('/grocery',  GroceryList::class)          ->name('grocery.index');
});

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

Route::get('/setup', Wizard::class)->middleware(['web', 'skynet.setup'])->name('setup');

Route::get('/register-device', DeviceRegister::class)
    ->middleware(['web', 'skynet.setup'])
    ->name('devices.register');

require __DIR__.'/auth.php';
```

- [ ] **Step 6: Run the test to confirm it passes**

```bash
php artisan test --filter=GroceryPageTest
```

Expected: PASS.

- [ ] **Step 7: Phase-end regression sweep**

```bash
php artisan test
```

Expected: every test green (1A tests unchanged, Phase 0 + Phase 1 tests all passing).

- [ ] **Step 8: Commit**

```bash
git add routes/web.php database/factories/DeviceFactory.php tests/Feature/GroceryPageTest.php
git commit -m "feat: mount /grocery route under skynet middleware group"
```

---

## Phase 2 — Calendar

Agenda-first calendar with a month strip. Six tasks.

---

## Task 2.1: `events` + `event_attendees` migrations, models, factories

**Files:**
- Create: `database/migrations/2026_04_23_000200_create_events_table.php`
- Create: `database/migrations/2026_04_23_000300_create_event_attendees_table.php`
- Create: `app/Models/Event.php`
- Create: `database/factories/EventFactory.php`
- Create: `tests/Feature/EventModelTest.php`

We use a plain pivot table for `event_attendees` without a model class — Laravel's `belongsToMany` handles it. No surrogate id; composite primary key.

- [ ] **Step 1: Write the failing model test**

Create `tests/Feature/EventModelTest.php`:

```php
<?php

use App\Models\Event;
use App\Models\EventCategory;
use App\Models\User;

it('creates an event with creator and category', function () {
    $adult = User::factory()->adult()->create();
    $category = EventCategory::first() ?? EventCategory::create(['name' => 'Family', 'color' => '#ff8800']);

    $event = Event::factory()
        ->for($adult, 'createdBy')
        ->for($category, 'category')
        ->create([
            'title' => 'Dinner with Grandma',
            'start_at' => now()->addDay()->setTime(18, 0),
            'end_at' => now()->addDay()->setTime(20, 0),
            'all_day' => false,
        ]);

    expect($event->title)->toBe('Dinner with Grandma')
        ->and($event->createdBy->id)->toBe($adult->id)
        ->and($event->category->id)->toBe($category->id)
        ->and($event->all_day)->toBeFalse();
});

it('supports attendees via many-to-many on a composite-PK pivot', function () {
    $adult = User::factory()->adult()->create();
    $kid1 = User::factory()->kid()->create();
    $kid2 = User::factory()->kid()->create();
    $event = Event::factory()->for($adult, 'createdBy')->create();

    $event->attendees()->sync([$kid1->id, $kid2->id]);

    expect($event->attendees()->count())->toBe(2)
        ->and($event->attendees->pluck('id')->all())->toEqualCanonicalizing([$kid1->id, $kid2->id]);
});

it('casts all_day to bool and start_at/end_at to Carbon', function () {
    $event = Event::factory()->create(['all_day' => 1]);
    expect($event->all_day)->toBeTrue()
        ->and($event->start_at)->toBeInstanceOf(\Carbon\CarbonInterface::class);
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=EventModelTest
```

Expected: FAIL — no `Event` model.

- [ ] **Step 3: Write the events migration**

Create `database/migrations/2026_04_23_000200_create_events_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->timestamp('start_at')->index();
            $table->timestamp('end_at')->nullable();
            $table->boolean('all_day')->default(false);
            $table->string('location', 200)->nullable();
            $table->foreignId('category_id')->nullable()->constrained('event_categories')->nullOnDelete();
            $table->foreignId('created_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
```

- [ ] **Step 4: Write the event_attendees migration**

Create `database/migrations/2026_04_23_000300_create_event_attendees_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('event_attendees', function (Blueprint $table) {
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->primary(['event_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_attendees');
    }
};
```

- [ ] **Step 5: Write the Event model**

Create `app/Models/Event.php`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Event extends Model
{
    use HasFactory;

    protected $fillable = [
        'title', 'description',
        'start_at', 'end_at',
        'all_day', 'location',
        'category_id', 'created_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'all_day' => 'bool',
        ];
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(EventCategory::class);
    }

    public function attendees(): BelongsToMany
    {
        // No ->withTimestamps() call — Laravel's default for belongsToMany is
        // to NOT manage pivot timestamps, which matches our minimal
        // (event_id, user_id) composite-PK pivot. Don't add ->withTimestamps(false);
        // that form gets interpreted as "enable with column name 'false'".
        return $this->belongsToMany(User::class, 'event_attendees');
    }

    public function spansMultipleDays(): bool
    {
        if ($this->end_at === null) {
            return false;
        }
        return $this->start_at->toDateString() !== $this->end_at->toDateString();
    }
}
```

- [ ] **Step 6: Write the Event factory**

Create `database/factories/EventFactory.php`:

```php
<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\EventCategory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class EventFactory extends Factory
{
    protected $model = Event::class;

    public function definition(): array
    {
        $start = fake()->dateTimeBetween('+0 days', '+21 days');
        $end = (clone $start)->modify('+1 hour');

        return [
            'title' => fake()->randomElement(['Dentist', 'Soccer practice', 'Family movie', 'School play', 'Grocery run']),
            'description' => null,
            'start_at' => $start,
            'end_at' => $end,
            'all_day' => false,
            'location' => null,
            'category_id' => EventCategory::inRandomOrder()->first()?->id,
            'created_by_user_id' => User::factory()->adult(),
        ];
    }

    public function allDay(): static
    {
        return $this->state(function (array $attrs) {
            $date = \Carbon\Carbon::parse($attrs['start_at'])->startOfDay();
            return [
                'all_day' => true,
                'start_at' => $date,
                'end_at' => $date->copy()->endOfDay(),
            ];
        });
    }

    public function multiDay(int $days = 2): static
    {
        return $this->state(function (array $attrs) use ($days) {
            return [
                'start_at' => \Carbon\Carbon::parse($attrs['start_at']),
                'end_at' => \Carbon\Carbon::parse($attrs['start_at'])->addDays($days),
            ];
        });
    }
}
```

- [ ] **Step 7: Run the test to confirm it passes**

```bash
php artisan test --filter=EventModelTest
```

Expected: PASS (three tests green).

- [ ] **Step 8: Commit**

```bash
git add database/migrations/2026_04_23_000200_create_events_table.php \
        database/migrations/2026_04_23_000300_create_event_attendees_table.php \
        app/Models/Event.php \
        database/factories/EventFactory.php \
        tests/Feature/EventModelTest.php
git commit -m "feat: events + event_attendees tables with model and factory"
```

---

## Task 2.2: `EventPolicy`

**Files:**
- Create: `app/Policies/EventPolicy.php`
- Modify: `app/Providers/AppServiceProvider.php`
- Create: `tests/Feature/Policies/EventPolicyTest.php`

- [ ] **Step 1: Write the failing policy test**

Create `tests/Feature/Policies/EventPolicyTest.php`:

```php
<?php

use App\Models\Event;
use App\Models\User;
use App\Policies\EventPolicy;
use App\Services\SettingsService;

beforeEach(function () {
    $this->policy = new EventPolicy(app(SettingsService::class));
    $this->settings = app(SettingsService::class);
    $this->adult = User::factory()->adult()->create();
    $this->kid = User::factory()->kid()->create();
});

it('lets anyone view any event', function () {
    $event = Event::factory()->for($this->adult, 'createdBy')->create();
    expect($this->policy->viewAny($this->adult))->toBeTrue()
        ->and($this->policy->view($this->kid, $event))->toBeTrue();
});

it('always lets adults create', function () {
    $this->settings->set('calendar.kids_can_create_events', false);
    expect($this->policy->create($this->adult))->toBeTrue();
});

it('gates kid creation on settings.calendar.kids_can_create_events', function () {
    $this->settings->set('calendar.kids_can_create_events', true);
    expect($this->policy->create($this->kid))->toBeTrue();

    $this->settings->set('calendar.kids_can_create_events', false);
    expect($this->policy->create($this->kid))->toBeFalse();
});

it('lets adults edit any event', function () {
    $event = Event::factory()->for(User::factory()->adult()->create(), 'createdBy')->create();
    expect($this->policy->update($this->adult, $event))->toBeTrue()
        ->and($this->policy->delete($this->adult, $event))->toBeTrue();
});

it('lets a kid edit only their own events', function () {
    $kidEvent = Event::factory()->for($this->kid, 'createdBy')->create();
    $otherEvent = Event::factory()->for(User::factory()->adult()->create(), 'createdBy')->create();

    expect($this->policy->update($this->kid, $kidEvent))->toBeTrue()
        ->and($this->policy->update($this->kid, $otherEvent))->toBeFalse()
        ->and($this->policy->delete($this->kid, $kidEvent))->toBeTrue()
        ->and($this->policy->delete($this->kid, $otherEvent))->toBeFalse();
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=EventPolicyTest
```

Expected: FAIL — no policy class.

- [ ] **Step 3: Implement the policy**

Create `app/Policies/EventPolicy.php`:

```php
<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Event;
use App\Models\User;
use App\Services\SettingsService;

class EventPolicy
{
    public function __construct(private SettingsService $settings) {}

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Event $event): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        if ($user->role === UserRole::Adult) {
            return true;
        }
        if ($user->role === UserRole::Kid) {
            return (bool) $this->settings->get('calendar.kids_can_create_events', false);
        }
        return false;
    }

    public function update(User $user, Event $event): bool
    {
        if ($user->role === UserRole::Adult) {
            return true;
        }
        if ($user->role === UserRole::Kid) {
            return $event->created_by_user_id === $user->id;
        }
        return false;
    }

    public function delete(User $user, Event $event): bool
    {
        return $this->update($user, $event);
    }
}
```

- [ ] **Step 4: Register the policy**

Modify `app/Providers/AppServiceProvider.php`. Extend `boot()`:

```php
public function boot(): void
{
    \Illuminate\Support\Facades\Gate::policy(
        \App\Models\GroceryItem::class,
        \App\Policies\GroceryItemPolicy::class,
    );
    \Illuminate\Support\Facades\Gate::policy(
        \App\Models\Event::class,
        \App\Policies\EventPolicy::class,
    );
}
```

- [ ] **Step 5: Run tests to confirm they pass**

```bash
php artisan test --filter=EventPolicyTest
```

Expected: PASS (five tests green).

- [ ] **Step 6: Commit**

```bash
git add app/Policies/EventPolicy.php \
        app/Providers/AppServiceProvider.php \
        tests/Feature/Policies/EventPolicyTest.php
git commit -m "feat: EventPolicy (kids gated by setting, own-event edit only)"
```

---

## Task 2.3: `Livewire\Calendar\EventForm` + view

**Files:**
- Create: `app/Livewire/Calendar/EventForm.php`
- Create: `resources/views/livewire/calendar/event-form.blade.php`
- Create: `tests/Feature/CalendarCreateEventTest.php`
- Create: `tests/Feature/CalendarEditDeleteTest.php`

- [ ] **Step 1: Write the failing create-event test**

Create `tests/Feature/CalendarCreateEventTest.php`:

```php
<?php

use App\Events\EventCreated;
use App\Livewire\Calendar\EventForm;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event as EventFacade;
use Livewire\Livewire;

beforeEach(function () {
    $this->adult = User::factory()->adult()->create();
    Auth::login($this->adult);
    $this->category = EventCategory::first() ?? EventCategory::create(['name' => 'Family', 'color' => '#ff8800']);
});

it('creates a timed event and dispatches EventCreated', function () {
    EventFacade::fake([EventCreated::class]);

    Livewire::test(EventForm::class)
        ->set('title', 'Dinner with Grandma')
        ->set('startDate', now()->addDay()->toDateString())
        ->set('startTime', '18:00')
        ->set('endDate', now()->addDay()->toDateString())
        ->set('endTime', '20:00')
        ->set('allDay', false)
        ->set('categoryId', $this->category->id)
        ->set('attendees', [$this->adult->id])
        ->call('save')
        ->assertHasNoErrors();

    $event = Event::latest('id')->first();
    expect($event->title)->toBe('Dinner with Grandma')
        ->and($event->all_day)->toBeFalse()
        ->and($event->start_at->format('H:i'))->toBe('18:00')
        ->and($event->end_at->format('H:i'))->toBe('20:00')
        ->and($event->attendees->pluck('id')->all())->toBe([$this->adult->id]);

    EventFacade::assertDispatched(EventCreated::class, fn ($e) => $e->eventId === $event->id);
});

it('creates an all-day event stored 00:00 → 23:59:59', function () {
    EventFacade::fake([EventCreated::class]);

    Livewire::test(EventForm::class)
        ->set('title', 'Sophie birthday')
        ->set('startDate', '2026-05-10')
        ->set('allDay', true)
        ->call('save')
        ->assertHasNoErrors();

    $event = Event::latest('id')->first();
    expect($event->all_day)->toBeTrue()
        ->and($event->start_at->format('H:i:s'))->toBe('00:00:00')
        ->and($event->end_at->format('H:i:s'))->toBe('23:59:59');
});

it('defaults end_at to start_at + 1 hour when omitted on a timed event', function () {
    Livewire::test(EventForm::class)
        ->set('title', 'Quick call')
        ->set('startDate', '2026-05-10')
        ->set('startTime', '14:30')
        ->set('allDay', false)
        ->call('save')
        ->assertHasNoErrors();

    $event = Event::latest('id')->first();
    expect($event->end_at->format('H:i'))->toBe('15:30');
});

it('rejects end_at before start_at', function () {
    Livewire::test(EventForm::class)
        ->set('title', 'Backwards event')
        ->set('startDate', '2026-05-10')
        ->set('startTime', '14:00')
        ->set('endDate', '2026-05-10')
        ->set('endTime', '13:00')
        ->set('allDay', false)
        ->call('save')
        ->assertHasErrors(['endTime']);
});

it('forbids kid creation when setting is off', function () {
    app(\App\Services\SettingsService::class)->set('calendar.kids_can_create_events', false);
    $kid = User::factory()->kid()->create();
    Auth::logout();
    app('request')->attributes->set('acting_user', $kid);

    Livewire::test(EventForm::class)
        ->set('title', 'Treehouse meeting')
        ->set('startDate', '2026-05-10')
        ->set('startTime', '14:00')
        ->set('allDay', false)
        ->call('save')
        ->assertForbidden();
});
```

- [ ] **Step 2: Write the failing edit/delete test**

Create `tests/Feature/CalendarEditDeleteTest.php`:

```php
<?php

use App\Events\EventDeleted;
use App\Events\EventUpdated;
use App\Livewire\Calendar\EventForm;
use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event as EventFacade;
use Livewire\Livewire;

beforeEach(function () {
    $this->adult = User::factory()->adult()->create();
});

it('loads an existing event and dispatches EventUpdated on save', function () {
    Auth::login($this->adult);
    $event = Event::factory()->for($this->adult, 'createdBy')->create(['title' => 'Old title']);
    EventFacade::fake([EventUpdated::class]);

    Livewire::test(EventForm::class, ['eventId' => $event->id])
        ->assertSet('title', 'Old title')
        ->set('title', 'New title')
        ->call('save')
        ->assertHasNoErrors();

    expect($event->fresh()->title)->toBe('New title');
    EventFacade::assertDispatched(EventUpdated::class, fn ($e) => $e->eventId === $event->id);
});

it('adults can delete any event and dispatches EventDeleted', function () {
    Auth::login($this->adult);
    $creator = User::factory()->adult()->create();
    $event = Event::factory()->for($creator, 'createdBy')->create();
    EventFacade::fake([EventDeleted::class]);

    Livewire::test(EventForm::class, ['eventId' => $event->id])
        ->call('delete')
        ->assertHasNoErrors();

    expect(Event::whereKey($event->id)->exists())->toBeFalse();
    EventFacade::assertDispatched(EventDeleted::class);
});

it('kid cannot edit an event they did not create', function () {
    app(\App\Services\SettingsService::class)->set('calendar.kids_can_create_events', true);
    $kid = User::factory()->kid()->create();
    $event = Event::factory()->for($this->adult, 'createdBy')->create();
    Auth::logout();
    app('request')->attributes->set('acting_user', $kid);

    Livewire::test(EventForm::class, ['eventId' => $event->id])
        ->set('title', 'Hacked')
        ->call('save')
        ->assertForbidden();
});
```

- [ ] **Step 3: Run tests to confirm they fail**

```bash
php artisan test --filter=Calendar
```

Expected: FAIL — no `EventForm` class.

- [ ] **Step 4: Implement `EventForm`**

Create `app/Livewire/Calendar/EventForm.php`:

```php
<?php

namespace App\Livewire\Calendar;

use App\Enums\UserRole;
use App\Events\EventCreated;
use App\Events\EventDeleted;
use App\Events\EventUpdated;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class EventForm extends Component
{
    public ?int $eventId = null;

    public string $title = '';
    public string $description = '';
    public string $startDate = '';
    public string $startTime = '';
    public string $endDate = '';
    public string $endTime = '';
    public bool $allDay = false;
    public string $location = '';
    public ?int $categoryId = null;
    public array $attendees = [];

    public bool $showDeleteConfirm = false;

    public function mount(?int $eventId = null): void
    {
        $this->eventId = $eventId;

        if ($eventId) {
            $event = Event::with('attendees')->findOrFail($eventId);
            $this->title = $event->title;
            $this->description = $event->description ?? '';
            $this->startDate = $event->start_at->toDateString();
            $this->startTime = $event->start_at->format('H:i');
            $this->endDate = $event->end_at?->toDateString() ?? '';
            $this->endTime = $event->end_at?->format('H:i') ?? '';
            $this->allDay = $event->all_day;
            $this->location = $event->location ?? '';
            $this->categoryId = $event->category_id;
            $this->attendees = $event->attendees->pluck('id')->all();
        } else {
            // Only seed startDate; leave end* and startTime empty so computeStartEnd()
            // can apply the sensible "all-day = same day" and "timed = start+1h" defaults.
            $this->startDate = now()->toDateString();
        }
    }

    public function save(): void
    {
        $actor = $this->actor();
        abort_unless($actor !== null, 403);

        $ability = $this->eventId ? 'update' : 'create';
        $target = $this->eventId ? Event::findOrFail($this->eventId) : Event::class;
        abort_unless(Gate::forUser($actor)->allows($ability, $target), 403);

        $this->validate([
            'title' => ['required', 'string', 'max:200'],
            'startDate' => ['required', 'date'],
            'startTime' => ['nullable', 'date_format:H:i'],
            'endDate' => ['nullable', 'date'],
            'endTime' => ['nullable', 'date_format:H:i'],
            'location' => ['nullable', 'string', 'max:200'],
            'categoryId' => ['nullable', 'exists:event_categories,id'],
            'attendees' => ['array'],
            'attendees.*' => ['integer', 'exists:users,id'],
        ]);

        [$start, $end] = $this->computeStartEnd();

        if ($end->lt($start)) {
            $this->addError('endTime', 'End must be at or after start.');
            return;
        }

        DB::transaction(function () use ($start, $end, $actor) {
            $data = [
                'title' => $this->title,
                'description' => $this->description !== '' ? $this->description : null,
                'start_at' => $start,
                'end_at' => $end,
                'all_day' => $this->allDay,
                'location' => $this->location !== '' ? $this->location : null,
                'category_id' => $this->categoryId,
                'created_by_user_id' => $actor->id,
            ];

            if ($this->eventId) {
                $event = Event::findOrFail($this->eventId);
                unset($data['created_by_user_id']); // preserve original creator
                $event->update($data);
                $event->attendees()->sync($this->attendees);
                EventUpdated::dispatch($event->id);
            } else {
                $event = Event::create($data);
                $event->attendees()->sync($this->attendees);
                $this->eventId = $event->id;
                EventCreated::dispatch($event->id, $actor->id);
            }
        });

        $this->dispatch('calendar:changed');
    }

    public function delete(): void
    {
        abort_unless($this->eventId !== null, 404);

        $actor = $this->actor();
        abort_unless($actor !== null, 403);

        $event = Event::findOrFail($this->eventId);
        abort_unless(Gate::forUser($actor)->allows('delete', $event), 403);

        $eventId = $event->id;
        $event->delete(); // cascades event_attendees
        EventDeleted::dispatch($eventId);

        $this->dispatch('calendar:changed');
    }

    private function computeStartEnd(): array
    {
        if ($this->allDay) {
            $start = Carbon::parse($this->startDate)->startOfDay();
            $end = Carbon::parse($this->endDate !== '' ? $this->endDate : $this->startDate)->endOfDay();
            return [$start, $end];
        }

        $start = Carbon::parse($this->startDate . ' ' . ($this->startTime ?: '09:00'));
        if ($this->endDate === '' && $this->endTime === '') {
            $end = $start->copy()->addHour();
        } else {
            $end = Carbon::parse(
                ($this->endDate ?: $this->startDate) . ' ' . ($this->endTime ?: $start->copy()->addHour()->format('H:i'))
            );
        }
        return [$start, $end];
    }

    private function actor(): ?User
    {
        return request()->attributes->get('acting_user') ?? auth()->user();
    }

    public function render()
    {
        return view('livewire.calendar.event-form', [
            'categories' => EventCategory::orderBy('name')->get(),
            'family' => User::query()
                ->whereIn('role', [UserRole::Adult->value, UserRole::Kid->value])
                ->orderBy('name')
                ->get(),
        ]);
    }
}
```

- [ ] **Step 5: Implement the view**

Create `resources/views/livewire/calendar/event-form.blade.php`:

```blade
<div class="w-full max-w-lg rounded-lg border border-gray-200 bg-white p-6">
    <h2 class="mb-4 text-lg font-semibold">
        {{ $eventId ? 'Edit event' : 'New event' }}
    </h2>

    <div class="space-y-3">
        <label class="block">
            <span class="text-sm font-medium">Title</span>
            <input wire:model="title" class="mt-1 w-full rounded border-gray-300" />
            @error('title') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
        </label>

        <label class="block">
            <span class="text-sm font-medium">Description</span>
            <textarea wire:model="description" rows="2" class="mt-1 w-full rounded border-gray-300"></textarea>
        </label>

        <div class="flex items-center gap-2">
            <input type="checkbox" wire:model.live="allDay" id="allDay" class="h-4 w-4" />
            <label for="allDay" class="text-sm">All day</label>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <label class="block">
                <span class="text-sm font-medium">Start date</span>
                <input type="date" wire:model="startDate" class="mt-1 w-full rounded border-gray-300" />
                @error('startDate') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
            </label>
            <label class="block" @if($allDay) style="display:none" @endif>
                <span class="text-sm font-medium">Start time</span>
                <input type="time" wire:model="startTime" class="mt-1 w-full rounded border-gray-300" />
            </label>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <label class="block">
                <span class="text-sm font-medium">End date</span>
                <input type="date" wire:model="endDate" class="mt-1 w-full rounded border-gray-300" />
            </label>
            <label class="block" @if($allDay) style="display:none" @endif>
                <span class="text-sm font-medium">End time</span>
                <input type="time" wire:model="endTime" class="mt-1 w-full rounded border-gray-300" />
                @error('endTime') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
            </label>
        </div>

        <label class="block">
            <span class="text-sm font-medium">Location</span>
            <input wire:model="location" class="mt-1 w-full rounded border-gray-300" />
        </label>

        <label class="block">
            <span class="text-sm font-medium">Category</span>
            <select wire:model="categoryId" class="mt-1 w-full rounded border-gray-300">
                <option value="">None</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                @endforeach
            </select>
        </label>

        <fieldset>
            <legend class="text-sm font-medium">Attendees (leave empty = Everyone)</legend>
            <div class="mt-1 grid grid-cols-2 gap-1">
                @foreach($family as $u)
                    <label class="flex items-center gap-2">
                        <input type="checkbox" wire:model="attendees" value="{{ $u->id }}" class="h-4 w-4" />
                        <span class="text-sm">{{ $u->avatar_emoji }} {{ $u->name }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>
    </div>

    <div class="mt-5 flex justify-between">
        <div>
            @if($eventId)
                <button wire:click="delete" class="rounded bg-red-600 px-3 py-1 text-white hover:bg-red-700">Delete</button>
            @endif
        </div>
        <div class="flex gap-2">
            <button wire:click="$dispatch('calendar:close-form')" class="rounded border border-gray-300 px-3 py-1">Cancel</button>
            <button wire:click="save" class="rounded bg-blue-600 px-3 py-1 text-white hover:bg-blue-700">Save</button>
        </div>
    </div>
</div>
```

- [ ] **Step 6: Run tests to confirm they pass**

```bash
php artisan test --filter=Calendar
```

Expected: PASS.

- [ ] **Step 7: Commit**

```bash
git add app/Livewire/Calendar/EventForm.php \
        resources/views/livewire/calendar/event-form.blade.php \
        tests/Feature/CalendarCreateEventTest.php \
        tests/Feature/CalendarEditDeleteTest.php
git commit -m "feat: Calendar EventForm (create/edit/delete with all-day, attendees)"
```

---

## Task 2.4: `Livewire\Calendar\Agenda` + view

**Files:**
- Create: `app/Livewire/Calendar/Agenda.php`
- Create: `resources/views/livewire/calendar/agenda.blade.php`
- Create: `tests/Feature/CalendarAgendaTest.php`

- [ ] **Step 1: Write the failing agenda test**

Create `tests/Feature/CalendarAgendaTest.php`:

```php
<?php

use App\Livewire\Calendar\Agenda;
use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;

beforeEach(function () {
    $this->adult = User::factory()->adult()->create();
    Auth::login($this->adult);
});

it('lists events in the default 30-day window, grouped by day and sorted by start_at', function () {
    Event::factory()->for($this->adult, 'createdBy')->create([
        'title' => 'Tomorrow morning', 'start_at' => now()->addDay()->setTime(9, 0), 'end_at' => now()->addDay()->setTime(10, 0), 'all_day' => false,
    ]);
    Event::factory()->for($this->adult, 'createdBy')->create([
        'title' => 'Tomorrow evening', 'start_at' => now()->addDay()->setTime(19, 0), 'end_at' => now()->addDay()->setTime(20, 0), 'all_day' => false,
    ]);
    Event::factory()->for($this->adult, 'createdBy')->create([
        'title' => 'Next week', 'start_at' => now()->addDays(7)->setTime(12, 0), 'end_at' => now()->addDays(7)->setTime(13, 0), 'all_day' => false,
    ]);
    Event::factory()->for($this->adult, 'createdBy')->create([
        'title' => 'Way out', 'start_at' => now()->addDays(60)->setTime(9, 0), 'all_day' => true,
    ]);

    $test = Livewire::test(Agenda::class);

    $grouped = $test->viewData('grouped');
    expect($grouped)->toHaveCount(2); // tomorrow + next-week
    $keys = array_keys($grouped);
    $firstDayEvents = $grouped[$keys[0]];
    expect($firstDayEvents[0]->title)->toBe('Tomorrow morning')
        ->and($firstDayEvents[1]->title)->toBe('Tomorrow evening');
});

it('places all-day events before timed events within the same day', function () {
    Event::factory()->for($this->adult, 'createdBy')->create([
        'title' => 'Timed', 'start_at' => now()->addDay()->setTime(10, 0), 'end_at' => now()->addDay()->setTime(11, 0), 'all_day' => false,
    ]);
    Event::factory()->for($this->adult, 'createdBy')->create([
        'title' => 'All day', 'start_at' => now()->addDay()->startOfDay(), 'end_at' => now()->addDay()->endOfDay(), 'all_day' => true,
    ]);

    $grouped = Livewire::test(Agenda::class)->viewData('grouped');
    $firstDay = array_values($grouped)[0];
    expect($firstDay[0]->title)->toBe('All day');
});

it('honors the range selector', function () {
    Event::factory()->for($this->adult, 'createdBy')->create(['start_at' => now()->addDays(45)->setTime(9, 0), 'all_day' => false]);

    $grouped30 = Livewire::test(Agenda::class)->viewData('grouped');
    expect($grouped30)->toBeEmpty();

    $grouped90 = Livewire::test(Agenda::class)->set('rangeDays', 90)->viewData('grouped');
    expect($grouped90)->toHaveCount(1);
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=CalendarAgendaTest
```

Expected: FAIL — `Agenda` component doesn't exist.

- [ ] **Step 3: Implement the component**

Create `app/Livewire/Calendar/Agenda.php`:

```php
<?php

namespace App\Livewire\Calendar;

use App\Models\Event;
use Livewire\Attributes\On;
use Livewire\Component;

class Agenda extends Component
{
    public int $rangeDays = 30;
    public ?string $focusDate = null; // ISO date; when set, only this day renders

    #[On('calendar:changed')]
    public function refresh(): void {}

    #[On('calendar:focus-date')]
    public function focus(string $date): void
    {
        $this->focusDate = $date;
    }

    public function setRange(int $days): void
    {
        $this->rangeDays = in_array($days, [7, 30, 90], true) ? $days : 30;
        $this->focusDate = null;
    }

    public function clearFocus(): void
    {
        $this->focusDate = null;
    }

    public function render()
    {
        $start = now()->startOfDay();
        $end = $this->focusDate
            ? \Carbon\Carbon::parse($this->focusDate)->endOfDay()
            : $start->copy()->addDays($this->rangeDays)->endOfDay();
        $windowStart = $this->focusDate
            ? \Carbon\Carbon::parse($this->focusDate)->startOfDay()
            : $start;

        $events = Event::query()
            ->with(['category', 'attendees', 'createdBy'])
            ->where(function ($q) use ($windowStart, $end) {
                // An event intersects [windowStart, end] if start_at <= end AND (end_at IS NULL OR end_at >= windowStart).
                $q->where('start_at', '<=', $end)
                  ->where(function ($q) use ($windowStart) {
                      $q->whereNull('end_at')->orWhere('end_at', '>=', $windowStart);
                  });
            })
            ->get();

        $grouped = [];
        foreach ($events as $event) {
            $dayKey = $event->start_at->toDateString();
            $grouped[$dayKey][] = $event;
        }

        ksort($grouped);
        foreach ($grouped as $day => $list) {
            usort($list, function ($a, $b) {
                if ($a->all_day !== $b->all_day) {
                    return $a->all_day ? -1 : 1;
                }
                return $a->start_at <=> $b->start_at;
            });
            $grouped[$day] = $list;
        }

        return view('livewire.calendar.agenda', [
            'grouped' => $grouped,
        ]);
    }
}
```

- [ ] **Step 4: Implement the view**

Create `resources/views/livewire/calendar/agenda.blade.php`:

```blade
<div class="mx-auto max-w-2xl p-4">
    <div class="mb-4 flex items-center gap-2">
        <label class="text-sm font-medium">Range:</label>
        <button wire:click="setRange(7)" class="rounded px-2 py-1 text-sm {{ $rangeDays === 7 ? 'bg-blue-600 text-white' : 'border border-gray-300' }}">7 days</button>
        <button wire:click="setRange(30)" class="rounded px-2 py-1 text-sm {{ $rangeDays === 30 ? 'bg-blue-600 text-white' : 'border border-gray-300' }}">30 days</button>
        <button wire:click="setRange(90)" class="rounded px-2 py-1 text-sm {{ $rangeDays === 90 ? 'bg-blue-600 text-white' : 'border border-gray-300' }}">90 days</button>
        @if($focusDate)
            <button wire:click="clearFocus" class="ml-auto text-sm text-blue-600">Clear focus ({{ $focusDate }})</button>
        @endif
    </div>

    @forelse($grouped as $day => $events)
        <div class="mb-5">
            <h3 class="mb-1 text-sm font-semibold text-gray-600">
                {{ \Carbon\Carbon::parse($day)->isToday() ? 'Today' : (\Carbon\Carbon::parse($day)->isTomorrow() ? 'Tomorrow' : \Carbon\Carbon::parse($day)->format('D M j')) }}
            </h3>
            @foreach($events as $event)
                <button
                    wire:click="$dispatch('calendar:edit-event', { eventId: {{ $event->id }} })"
                    class="mb-1 flex w-full items-start gap-3 rounded border-l-4 bg-white p-3 text-left shadow-sm hover:bg-gray-50"
                    style="border-left-color: {{ $event->category?->color ?? '#888' }}"
                >
                    <div class="flex-1">
                        <div class="font-medium">{{ $event->title }}</div>
                        <div class="text-sm text-gray-500">
                            @if($event->all_day)
                                All day
                            @elseif($event->spansMultipleDays())
                                {{ $event->start_at->format('D g A') }} → {{ $event->end_at->format('D g A') }}
                            @else
                                {{ $event->start_at->format('g:i A') }}@if($event->end_at) – {{ $event->end_at->format('g:i A') }}@endif
                            @endif
                            @if($event->location) · {{ $event->location }} @endif
                        </div>
                    </div>
                    <div class="flex -space-x-1">
                        @foreach($event->attendees->take(4) as $a)
                            <span class="inline-block h-6 w-6 rounded-full text-center text-xs leading-6" style="background: {{ $a->avatar_color }}">{{ $a->avatar_emoji }}</span>
                        @endforeach
                        @if($event->attendees->count() > 4)
                            <span class="text-xs text-gray-500">+{{ $event->attendees->count() - 4 }}</span>
                        @endif
                    </div>
                </button>
            @endforeach
        </div>
    @empty
        <p class="py-8 text-center text-gray-500">No events in this window.</p>
    @endforelse
</div>
```

- [ ] **Step 5: Run the tests to confirm they pass**

```bash
php artisan test --filter=CalendarAgendaTest
```

Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add app/Livewire/Calendar/Agenda.php \
        resources/views/livewire/calendar/agenda.blade.php \
        tests/Feature/CalendarAgendaTest.php
git commit -m "feat: Calendar Agenda (7/30/90 ranges, all-day first, focus-date)"
```

---

## Task 2.5: `Livewire\Calendar\MonthStrip` + view

**Files:**
- Create: `app/Livewire/Calendar/MonthStrip.php`
- Create: `resources/views/livewire/calendar/month-strip.blade.php`
- Create: `tests/Feature/CalendarMonthStripTest.php`

- [ ] **Step 1: Write the failing month-strip test**

Create `tests/Feature/CalendarMonthStripTest.php`:

```php
<?php

use App\Livewire\Calendar\MonthStrip;
use App\Models\Event;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;

beforeEach(function () {
    Carbon::setTestNow('2026-05-15 12:00:00');
    $this->adult = User::factory()->adult()->create();
    Auth::login($this->adult);
});

afterEach(fn () => Carbon::setTestNow());

it('renders dots on days with events in the current month', function () {
    Event::factory()->for($this->adult, 'createdBy')->create(['start_at' => '2026-05-17 14:00', 'end_at' => '2026-05-17 15:00', 'all_day' => false]);
    Event::factory()->for($this->adult, 'createdBy')->create(['start_at' => '2026-05-22 00:00', 'end_at' => '2026-05-22 23:59', 'all_day' => true]);

    $test = Livewire::test(MonthStrip::class);
    $daysWithEvents = $test->viewData('daysWithEvents');

    expect($daysWithEvents)->toContain('2026-05-17')
        ->and($daysWithEvents)->toContain('2026-05-22')
        ->and($daysWithEvents)->not->toContain('2026-05-16');
});

it('includes every day a multi-day event spans', function () {
    Event::factory()->for($this->adult, 'createdBy')->create([
        'start_at' => '2026-05-18 09:00',
        'end_at' => '2026-05-20 17:00',
        'all_day' => false,
    ]);

    $days = Livewire::test(MonthStrip::class)->viewData('daysWithEvents');
    expect($days)->toContain('2026-05-18', '2026-05-19', '2026-05-20');
});

it('advances to next month via step', function () {
    Event::factory()->for($this->adult, 'createdBy')->create(['start_at' => '2026-06-05 10:00', 'end_at' => '2026-06-05 11:00', 'all_day' => false]);

    $test = Livewire::test(MonthStrip::class)->call('step', 1);
    expect($test->viewData('monthCursor')->format('Y-m'))->toBe('2026-06')
        ->and($test->viewData('daysWithEvents'))->toContain('2026-06-05');
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=CalendarMonthStripTest
```

Expected: FAIL.

- [ ] **Step 3: Implement the component**

Create `app/Livewire/Calendar/MonthStrip.php`:

```php
<?php

namespace App\Livewire\Calendar;

use App\Models\Event;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Livewire\Attributes\On;
use Livewire\Component;

class MonthStrip extends Component
{
    public string $monthCursorIso; // YYYY-MM-01

    public function mount(): void
    {
        $this->monthCursorIso = now()->startOfMonth()->toDateString();
    }

    #[On('calendar:changed')]
    public function refresh(): void {}

    public function step(int $delta): void
    {
        $this->monthCursorIso = CarbonImmutable::parse($this->monthCursorIso)
            ->addMonths($delta)
            ->startOfMonth()
            ->toDateString();
    }

    public function pickDay(string $date): void
    {
        $this->dispatch('calendar:focus-date', date: $date);
    }

    public function render()
    {
        $monthCursor = CarbonImmutable::parse($this->monthCursorIso);
        $monthStart = $monthCursor->startOfMonth();
        $monthEnd = $monthCursor->endOfMonth();

        $events = Event::query()
            ->where('start_at', '<=', $monthEnd)
            ->where(function ($q) use ($monthStart) {
                $q->whereNull('end_at')->orWhere('end_at', '>=', $monthStart);
            })
            ->get(['id', 'start_at', 'end_at', 'all_day']);

        $daysWithEvents = [];
        foreach ($events as $event) {
            $from = Carbon::parse($event->start_at)->max($monthStart)->startOfDay();
            $to = ($event->end_at ? Carbon::parse($event->end_at) : Carbon::parse($event->start_at))->min($monthEnd)->startOfDay();
            for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
                $daysWithEvents[$d->toDateString()] = true;
            }
        }

        $daysWithEvents = array_keys($daysWithEvents);

        $grid = [];
        for ($d = $monthStart->copy(); $d->lte($monthEnd); $d = $d->addDay()) {
            $grid[] = $d;
        }

        return view('livewire.calendar.month-strip', [
            'monthCursor' => $monthCursor,
            'daysWithEvents' => $daysWithEvents,
            'grid' => $grid,
        ]);
    }
}
```

- [ ] **Step 4: Implement the view**

Create `resources/views/livewire/calendar/month-strip.blade.php`:

```blade
<div class="mx-auto max-w-2xl px-4 pt-4">
    <div class="mb-2 flex items-center justify-between">
        <button wire:click="step(-1)" class="rounded border border-gray-300 px-2 py-1 text-sm">‹</button>
        <span class="text-sm font-semibold">{{ $monthCursor->format('F Y') }}</span>
        <button wire:click="step(1)" class="rounded border border-gray-300 px-2 py-1 text-sm">›</button>
    </div>
    <div class="grid grid-cols-7 gap-1 text-center text-xs">
        @foreach(['S','M','T','W','T','F','S'] as $d)
            <div class="font-medium text-gray-500">{{ $d }}</div>
        @endforeach

        {{-- Blank cells for the day-of-week alignment of the 1st --}}
        @for($i = 0; $i < $monthCursor->dayOfWeek; $i++)
            <div></div>
        @endfor

        @foreach($grid as $day)
            @php
                $iso = $day->toDateString();
                $hasEvent = in_array($iso, $daysWithEvents, true);
                $isToday = $day->isToday();
            @endphp
            <button
                wire:click="pickDay('{{ $iso }}')"
                class="flex aspect-square flex-col items-center justify-center rounded {{ $isToday ? 'ring-2 ring-blue-500' : '' }} hover:bg-gray-100"
            >
                <span class="text-sm">{{ $day->day }}</span>
                @if($hasEvent)
                    <span class="mt-0.5 block h-1 w-1 rounded-full bg-blue-500"></span>
                @endif
            </button>
        @endforeach
    </div>
</div>
```

- [ ] **Step 5: Run the test to confirm it passes**

```bash
php artisan test --filter=CalendarMonthStripTest
```

Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add app/Livewire/Calendar/MonthStrip.php \
        resources/views/livewire/calendar/month-strip.blade.php \
        tests/Feature/CalendarMonthStripTest.php
git commit -m "feat: Calendar MonthStrip with multi-day spans and focus dispatch"
```

---

## Task 2.6: `/calendar` page + `Index` wrapper

**Files:**
- Create: `app/Livewire/Calendar/Index.php`
- Create: `resources/views/livewire/calendar/index.blade.php`
- Modify: `routes/web.php`
- Create: `tests/Feature/CalendarPageTest.php`

The `Index` Livewire component is a thin shell that composes `MonthStrip`, `Agenda`, and a modal host for `EventForm`.

- [ ] **Step 1: Write the failing page test**

Create `tests/Feature/CalendarPageTest.php`:

```php
<?php

use App\Livewire\Calendar\Index;
use App\Models\Device;
use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;

beforeEach(function () {
    $adult = User::factory()->adult()->create();
    $device = Device::factory()->personal($adult)->create();
    $this->withCookie(config('skynet.device.cookie_name'),
        Crypt::encryptString(json_encode(['device_id' => $device->id])));
    Auth::login($adult);
    $this->adult = $adult;
});

it('renders /calendar with MonthStrip, Agenda, and add button', function () {
    Event::factory()->for($this->adult, 'createdBy')->create(['title' => 'My Event', 'start_at' => now()->addDay()->setTime(10, 0), 'end_at' => now()->addDay()->setTime(11, 0), 'all_day' => false]);

    $this->get('/calendar')
        ->assertOk()
        ->assertSeeLivewire(Index::class)
        ->assertSeeLivewire(\App\Livewire\Calendar\MonthStrip::class)
        ->assertSeeLivewire(\App\Livewire\Calendar\Agenda::class)
        ->assertSee('My Event');
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=CalendarPageTest
```

Expected: FAIL — route + Index don't exist.

- [ ] **Step 3: Implement the Index component**

Create `app/Livewire/Calendar/Index.php`:

```php
<?php

namespace App\Livewire\Calendar;

use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

#[Layout('layouts.skynet')]
class Index extends Component
{
    public bool $formOpen = false;
    public ?int $editingEventId = null;

    public function openNew(): void
    {
        $this->editingEventId = null;
        $this->formOpen = true;
    }

    #[On('calendar:edit-event')]
    public function openEdit(int $eventId): void
    {
        $this->editingEventId = $eventId;
        $this->formOpen = true;
    }

    #[On('calendar:close-form')]
    #[On('calendar:changed')]
    public function closeForm(): void
    {
        $this->formOpen = false;
        $this->editingEventId = null;
    }

    public function render()
    {
        return view('livewire.calendar.index');
    }
}
```

- [ ] **Step 4: Implement the Index view**

Create `resources/views/livewire/calendar/index.blade.php`:

```blade
<div class="relative">
    <livewire:calendar.month-strip />
    <livewire:calendar.agenda />

    <button
        wire:click="openNew"
        class="fixed bottom-6 right-6 h-12 w-12 rounded-full bg-blue-600 text-2xl text-white shadow-lg hover:bg-blue-700"
        aria-label="New event"
    >+</button>

    @if($formOpen)
        <div class="fixed inset-0 z-20 flex items-center justify-center bg-black/40" wire:click.self="closeForm">
            <livewire:calendar.event-form :event-id="$editingEventId" :key="'form-' . ($editingEventId ?? 'new')" />
        </div>
    @endif
</div>
```

- [ ] **Step 5: Wire the route**

Modify `routes/web.php`. Inside the middleware group, add:

```php
use App\Livewire\Calendar\Index as CalendarIndex;
// ... within the Route::middleware([...])->group(function () {
Route::get('/calendar', CalendarIndex::class)->name('calendar.index');
```

Full updated block:

```php
Route::middleware(['web', 'skynet.setup', 'skynet.device', 'skynet.acting'])->group(function () {
    Route::get('/',         DashboardPlaceholder::class)->name('home');
    Route::get('/grocery',  GroceryList::class)          ->name('grocery.index');
    Route::get('/calendar', CalendarIndex::class)        ->name('calendar.index');
});
```

Remember to add the `use` at the top of the file.

- [ ] **Step 6: Run tests to confirm they pass**

```bash
php artisan test --filter=Calendar
```

Expected: PASS across all calendar tests.

- [ ] **Step 7: Phase-end regression sweep**

```bash
php artisan test
```

Expected: every test green.

- [ ] **Step 8: Commit**

```bash
git add app/Livewire/Calendar/Index.php \
        resources/views/livewire/calendar/index.blade.php \
        routes/web.php \
        tests/Feature/CalendarPageTest.php
git commit -m "feat: mount /calendar route with MonthStrip + Agenda + modal EventForm"
```

---

## Phase 3 — Chores + Rewards

The heaviest phase: a full points-based chore/reward economy with a scheduler that generates chores on a 7-day rolling window, history-based rotation, auto-credit on completion, compensating un-completes, reward redemption with approval flow, and adult adjustments. Twenty-three tasks, ordered so data-model and services land before UI.

---

## Task 3.1: `LedgerReason` enum + `points_ledger` migration, model, factory

**Files:**
- Create: `app/Enums/LedgerReason.php`
- Create: `database/migrations/2026_04_23_000400_create_points_ledger_table.php`
- Create: `app/Models/PointsLedgerEntry.php`
- Create: `database/factories/PointsLedgerEntryFactory.php`
- Create: `tests/Unit/LedgerReasonEnumTest.php`

- [ ] **Step 1: Write the failing enum test**

Create `tests/Unit/LedgerReasonEnumTest.php`:

```php
<?php

use App\Enums\LedgerReason;

it('has four cases', function () {
    expect(LedgerReason::cases())->toHaveCount(4);
    expect(LedgerReason::ChoreCompleted->value)->toBe('chore_completed');
    expect(LedgerReason::ChoreUncompleted->value)->toBe('chore_uncompleted');
    expect(LedgerReason::RewardRedeemed->value)->toBe('reward_redeemed');
    expect(LedgerReason::Adjustment->value)->toBe('adjustment');
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=LedgerReasonEnumTest
```

Expected: FAIL.

- [ ] **Step 3: Create the enum**

Create `app/Enums/LedgerReason.php`:

```php
<?php

namespace App\Enums;

enum LedgerReason: string
{
    case ChoreCompleted = 'chore_completed';
    case ChoreUncompleted = 'chore_uncompleted';
    case RewardRedeemed = 'reward_redeemed';
    case Adjustment = 'adjustment';
}
```

- [ ] **Step 4: Write the migration**

Create `database/migrations/2026_04_23_000400_create_points_ledger_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('points_ledger', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete()->index();
            $table->integer('delta'); // +earn / -spend
            $table->string('reason')->index();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('points_ledger');
    }
};
```

- [ ] **Step 5: Write the model**

Create `app/Models/PointsLedgerEntry.php`:

```php
<?php

namespace App\Models;

use App\Enums\LedgerReason;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PointsLedgerEntry extends Model
{
    use HasFactory;

    protected $table = 'points_ledger';

    protected $fillable = [
        'user_id', 'delta', 'reason', 'reference_id', 'note',
    ];

    protected function casts(): array
    {
        return [
            'reason' => LedgerReason::class,
            'delta' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
```

- [ ] **Step 6: Write the factory**

Create `database/factories/PointsLedgerEntryFactory.php`:

```php
<?php

namespace Database\Factories;

use App\Enums\LedgerReason;
use App\Models\PointsLedgerEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class PointsLedgerEntryFactory extends Factory
{
    protected $model = PointsLedgerEntry::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->kid(),
            'delta' => 5,
            'reason' => LedgerReason::ChoreCompleted->value,
            'reference_id' => null,
            'note' => null,
        ];
    }

    public function credit(int $amount, LedgerReason $reason = LedgerReason::ChoreCompleted): static
    {
        return $this->state(fn () => ['delta' => abs($amount), 'reason' => $reason->value]);
    }

    public function debit(int $amount, LedgerReason $reason = LedgerReason::RewardRedeemed): static
    {
        return $this->state(fn () => ['delta' => -abs($amount), 'reason' => $reason->value]);
    }
}
```

- [ ] **Step 7: Run the enum test to confirm it passes**

```bash
php artisan test --filter=LedgerReasonEnumTest
```

Expected: PASS.

- [ ] **Step 8: Commit**

```bash
git add app/Enums/LedgerReason.php \
        database/migrations/2026_04_23_000400_create_points_ledger_table.php \
        app/Models/PointsLedgerEntry.php \
        database/factories/PointsLedgerEntryFactory.php \
        tests/Unit/LedgerReasonEnumTest.php
git commit -m "feat: points_ledger table + LedgerReason enum (incl chore_uncompleted)"
```

---

## Task 3.2: `PointsLedger` service

**Files:**
- Create: `app/Services/PointsLedger.php`
- Create: `tests/Unit/PointsLedgerTest.php`

The service handles `credit`, `debit`, `balance`, and the on-demand `reserved` / `available` calculations. `reserved` queries `reward_redemptions` which doesn't exist yet (lands in Task 3.18) — this task tests credit/debit/balance now and adds a `reserved` test stub that skips until the reward tables exist (we'll add it in 3.18).

- [ ] **Step 1: Write the failing ledger test**

Create `tests/Unit/PointsLedgerTest.php`:

```php
<?php

use App\Enums\LedgerReason;
use App\Models\User;
use App\Services\PointsLedger;

beforeEach(function () {
    $this->ledger = app(PointsLedger::class);
    $this->kid = User::factory()->kid()->create();
});

it('credits positive delta and computes balance', function () {
    $this->ledger->credit($this->kid, 5, LedgerReason::ChoreCompleted, 1);
    $this->ledger->credit($this->kid, 3, LedgerReason::ChoreCompleted, 2);

    expect($this->ledger->balance($this->kid))->toBe(8);
});

it('debits (stores negative delta) and reduces balance', function () {
    $this->ledger->credit($this->kid, 10, LedgerReason::ChoreCompleted, 1);
    $this->ledger->debit($this->kid, 6, LedgerReason::RewardRedeemed, 42);

    expect($this->ledger->balance($this->kid))->toBe(4);
});

it('rejects zero or negative amount to credit()', function () {
    expect(fn () => $this->ledger->credit($this->kid, 0, LedgerReason::ChoreCompleted, 1))
        ->toThrow(\InvalidArgumentException::class);
    expect(fn () => $this->ledger->credit($this->kid, -3, LedgerReason::ChoreCompleted, 1))
        ->toThrow(\InvalidArgumentException::class);
});

it('rejects zero or negative amount to debit()', function () {
    expect(fn () => $this->ledger->debit($this->kid, 0, LedgerReason::RewardRedeemed, 1))
        ->toThrow(\InvalidArgumentException::class);
    expect(fn () => $this->ledger->debit($this->kid, -3, LedgerReason::RewardRedeemed, 1))
        ->toThrow(\InvalidArgumentException::class);
});

it('adjustment rows support negative deltas when using the adjust() sugar', function () {
    $this->ledger->credit($this->kid, 10, LedgerReason::ChoreCompleted, 1);
    $this->ledger->adjust($this->kid, -4, 'Lost remote', 99);

    expect($this->ledger->balance($this->kid))->toBe(6);
});

it('available equals balance when no reserved redemptions exist', function () {
    $this->ledger->credit($this->kid, 7, LedgerReason::ChoreCompleted, 1);
    expect($this->ledger->available($this->kid))->toBe(7)
        ->and($this->ledger->reserved($this->kid))->toBe(0);
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=PointsLedgerTest
```

Expected: FAIL — service doesn't exist.

- [ ] **Step 3: Implement the service**

Create `app/Services/PointsLedger.php`:

```php
<?php

namespace App\Services;

use App\Enums\LedgerReason;
use App\Models\PointsLedgerEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PointsLedger
{
    public function credit(User $user, int $points, LedgerReason $reason, ?int $referenceId = null, ?string $note = null): PointsLedgerEntry
    {
        if ($points <= 0) {
            throw new \InvalidArgumentException('credit() requires a positive integer.');
        }

        return $this->write($user, $points, $reason, $referenceId, $note);
    }

    public function debit(User $user, int $points, LedgerReason $reason, ?int $referenceId = null, ?string $note = null): PointsLedgerEntry
    {
        if ($points <= 0) {
            throw new \InvalidArgumentException('debit() requires a positive integer.');
        }

        return $this->write($user, -$points, $reason, $referenceId, $note);
    }

    public function adjust(User $user, int $delta, string $note, ?int $adjustedByUserId = null): PointsLedgerEntry
    {
        if ($delta === 0) {
            throw new \InvalidArgumentException('adjust() delta must be non-zero.');
        }
        if (trim($note) === '') {
            throw new \InvalidArgumentException('adjust() requires a note.');
        }

        return $this->write($user, $delta, LedgerReason::Adjustment, $adjustedByUserId, $note);
    }

    public function balance(User $user): int
    {
        return (int) PointsLedgerEntry::where('user_id', $user->id)->sum('delta');
    }

    public function reserved(User $user): int
    {
        // reward_redemptions table lands in Task 3.18; return 0 until it exists.
        if (! \Schema::hasTable('reward_redemptions')) {
            return 0;
        }

        return (int) DB::table('reward_redemptions')
            ->join('rewards', 'reward_redemptions.reward_id', '=', 'rewards.id')
            ->where('reward_redemptions.user_id', $user->id)
            ->where('reward_redemptions.status', 'requested')
            ->sum('rewards.cost_points');
    }

    public function available(User $user): int
    {
        return $this->balance($user) - $this->reserved($user);
    }

    private function write(User $user, int $delta, LedgerReason $reason, ?int $referenceId, ?string $note): PointsLedgerEntry
    {
        return PointsLedgerEntry::create([
            'user_id' => $user->id,
            'delta' => $delta,
            'reason' => $reason->value,
            'reference_id' => $referenceId,
            'note' => $note,
        ]);
    }
}
```

- [ ] **Step 4: Run the test to confirm it passes**

```bash
php artisan test --filter=PointsLedgerTest
```

Expected: PASS (six tests green).

- [ ] **Step 5: Commit**

```bash
git add app/Services/PointsLedger.php tests/Unit/PointsLedgerTest.php
git commit -m "feat: PointsLedger service (credit, debit, adjust, balance, reserved, available)"
```

---

## Task 3.3: `LedgerPolicy` + registration

**Files:**
- Create: `app/Policies/LedgerPolicy.php`
- Modify: `app/Providers/AppServiceProvider.php`
- Create: `tests/Feature/Policies/LedgerPolicyTest.php`

The ledger policy is dead simple — only `adjust` is user-facing and only adults can do it. The policy's `$target` is the `User` whose balance is being adjusted, not a ledger entry.

- [ ] **Step 1: Write the failing policy test**

Create `tests/Feature/Policies/LedgerPolicyTest.php`:

```php
<?php

use App\Models\User;
use App\Policies\LedgerPolicy;

beforeEach(function () {
    $this->policy = new LedgerPolicy();
    $this->adult = User::factory()->adult()->create();
    $this->kid = User::factory()->kid()->create();
});

it('allows adults to adjust any user', function () {
    expect($this->policy->adjust($this->adult, $this->kid))->toBeTrue()
        ->and($this->policy->adjust($this->adult, User::factory()->adult()->create()))->toBeTrue();
});

it('forbids kids from adjusting', function () {
    expect($this->policy->adjust($this->kid, $this->kid))->toBeFalse()
        ->and($this->policy->adjust($this->kid, $this->adult))->toBeFalse();
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=LedgerPolicyTest
```

Expected: FAIL.

- [ ] **Step 3: Implement the policy**

Create `app/Policies/LedgerPolicy.php`:

```php
<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class LedgerPolicy
{
    public function adjust(User $actor, User $target): bool
    {
        return $actor->role === UserRole::Adult;
    }
}
```

- [ ] **Step 4: Register it via a Gate alias**

Since ledger isn't a model, we register an explicit gate rather than `Gate::policy()`. Modify `app/Providers/AppServiceProvider.php` `boot()`:

```php
public function boot(): void
{
    \Illuminate\Support\Facades\Gate::policy(
        \App\Models\GroceryItem::class,
        \App\Policies\GroceryItemPolicy::class,
    );
    \Illuminate\Support\Facades\Gate::policy(
        \App\Models\Event::class,
        \App\Policies\EventPolicy::class,
    );

    \Illuminate\Support\Facades\Gate::define('adjust-points', function (\App\Models\User $actor, \App\Models\User $target) {
        return (new \App\Policies\LedgerPolicy())->adjust($actor, $target);
    });
}
```

- [ ] **Step 5: Run the test to confirm it passes**

```bash
php artisan test --filter=LedgerPolicyTest
```

Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add app/Policies/LedgerPolicy.php \
        app/Providers/AppServiceProvider.php \
        tests/Feature/Policies/LedgerPolicyTest.php
git commit -m "feat: LedgerPolicy + adjust-points gate (adult-only)"
```

---

## Task 3.4: `CadenceType` + `AssignmentType` enums

**Files:**
- Create: `app/Enums/CadenceType.php`
- Create: `app/Enums/AssignmentType.php`
- Create: `tests/Unit/CadenceTypeEnumTest.php`
- Create: `tests/Unit/AssignmentTypeEnumTest.php`

- [ ] **Step 1: Write the failing enum tests**

Create `tests/Unit/CadenceTypeEnumTest.php`:

```php
<?php

use App\Enums\CadenceType;

it('has four cases', function () {
    expect(CadenceType::cases())->toHaveCount(4);
    expect(CadenceType::Daily->value)->toBe('daily');
    expect(CadenceType::Weekdays->value)->toBe('weekdays');
    expect(CadenceType::Weekly->value)->toBe('weekly');
    expect(CadenceType::EveryNDays->value)->toBe('every_n_days');
});
```

Create `tests/Unit/AssignmentTypeEnumTest.php`:

```php
<?php

use App\Enums\AssignmentType;

it('has two cases', function () {
    expect(AssignmentType::cases())->toHaveCount(2);
    expect(AssignmentType::Fixed->value)->toBe('fixed');
    expect(AssignmentType::Rotation->value)->toBe('rotation');
});
```

- [ ] **Step 2: Run them to confirm they fail**

```bash
php artisan test --filter="CadenceTypeEnum|AssignmentTypeEnum"
```

Expected: FAIL.

- [ ] **Step 3: Create the enums**

Create `app/Enums/CadenceType.php`:

```php
<?php

namespace App\Enums;

enum CadenceType: string
{
    case Daily = 'daily';
    case Weekdays = 'weekdays';
    case Weekly = 'weekly';
    case EveryNDays = 'every_n_days';
}
```

Create `app/Enums/AssignmentType.php`:

```php
<?php

namespace App\Enums;

enum AssignmentType: string
{
    case Fixed = 'fixed';
    case Rotation = 'rotation';
}
```

- [ ] **Step 4: Run the tests to confirm they pass**

```bash
php artisan test --filter="CadenceTypeEnum|AssignmentTypeEnum"
```

Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add app/Enums/CadenceType.php app/Enums/AssignmentType.php \
        tests/Unit/CadenceTypeEnumTest.php tests/Unit/AssignmentTypeEnumTest.php
git commit -m "feat: CadenceType and AssignmentType enums"
```

---

## Task 3.5: `chore_templates` migration, model, factory

**Files:**
- Create: `database/migrations/2026_04_23_000500_create_chore_templates_table.php`
- Create: `app/Models/ChoreTemplate.php`
- Create: `database/factories/ChoreTemplateFactory.php`
- Create: `tests/Feature/ChoreTemplateModelTest.php`

- [ ] **Step 1: Write the failing model test**

Create `tests/Feature/ChoreTemplateModelTest.php`:

```php
<?php

use App\Enums\AssignmentType;
use App\Enums\CadenceType;
use App\Models\ChoreTemplate;
use App\Models\User;

it('creates a fixed-assignment daily template', function () {
    $kid = User::factory()->kid()->create();

    $template = ChoreTemplate::factory()->create([
        'title' => 'Feed the dog',
        'points' => 5,
        'cadence_type' => CadenceType::Daily->value,
        'cadence_config' => [],
        'assignment_type' => AssignmentType::Fixed->value,
        'assignment_config' => ['user_id' => $kid->id],
    ]);

    expect($template->title)->toBe('Feed the dog')
        ->and($template->points)->toBe(5)
        ->and($template->cadence_type)->toBe(CadenceType::Daily)
        ->and($template->assignment_type)->toBe(AssignmentType::Fixed)
        ->and($template->assignment_config)->toBe(['user_id' => $kid->id])
        ->and($template->active)->toBeTrue();
});

it('creates a rotation weekly template', function () {
    [$a, $b, $c] = User::factory()->count(3)->kid()->create();

    $template = ChoreTemplate::factory()->rotation([$a->id, $b->id, $c->id])->create([
        'title' => 'Take out recycling',
        'points' => 10,
        'cadence_type' => CadenceType::Weekly->value,
        'cadence_config' => ['day_of_week' => 'thursday'],
    ]);

    expect($template->assignment_type)->toBe(AssignmentType::Rotation)
        ->and($template->assignment_config['rotation'])->toBe([$a->id, $b->id, $c->id])
        ->and($template->cadence_config['day_of_week'])->toBe('thursday');
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=ChoreTemplateModelTest
```

Expected: FAIL.

- [ ] **Step 3: Write the migration**

Create `database/migrations/2026_04_23_000500_create_chore_templates_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('chore_templates', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120);
            $table->string('description', 500)->nullable();
            $table->integer('points');
            $table->string('category', 60)->nullable();
            $table->string('cadence_type')->index();
            $table->json('cadence_config');
            $table->string('assignment_type');
            $table->json('assignment_config');
            $table->boolean('active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chore_templates');
    }
};
```

- [ ] **Step 4: Write the model**

Create `app/Models/ChoreTemplate.php`:

```php
<?php

namespace App\Models;

use App\Enums\AssignmentType;
use App\Enums\CadenceType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChoreTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'title', 'description', 'points', 'category',
        'cadence_type', 'cadence_config',
        'assignment_type', 'assignment_config',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'cadence_type' => CadenceType::class,
            'assignment_type' => AssignmentType::class,
            'cadence_config' => 'array',
            'assignment_config' => 'array',
            'active' => 'bool',
            'points' => 'integer',
        ];
    }

    public function chores()
    {
        return $this->hasMany(Chore::class);
    }
}
```

- [ ] **Step 5: Write the factory**

Create `database/factories/ChoreTemplateFactory.php`:

```php
<?php

namespace Database\Factories;

use App\Enums\AssignmentType;
use App\Enums\CadenceType;
use App\Models\ChoreTemplate;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ChoreTemplateFactory extends Factory
{
    protected $model = ChoreTemplate::class;

    public function definition(): array
    {
        return [
            'title' => fake()->randomElement(['Clear dishes', 'Feed dog', 'Take out trash', 'Set table', 'Make bed']),
            'description' => null,
            'points' => fake()->randomElement([5, 10, 15]),
            'category' => null,
            'cadence_type' => CadenceType::Daily->value,
            'cadence_config' => [],
            'assignment_type' => AssignmentType::Fixed->value,
            'assignment_config' => ['user_id' => User::factory()->kid()->create()->id],
            'active' => true,
        ];
    }

    public function rotation(array $userIds): static
    {
        return $this->state(fn () => [
            'assignment_type' => AssignmentType::Rotation->value,
            'assignment_config' => ['rotation' => array_values($userIds)],
        ]);
    }

    public function weekly(string $dayOfWeek): static
    {
        return $this->state(fn () => [
            'cadence_type' => CadenceType::Weekly->value,
            'cadence_config' => ['day_of_week' => strtolower($dayOfWeek)],
        ]);
    }

    public function everyNDays(int $n, ?string $anchorDate = null): static
    {
        return $this->state(fn () => [
            'cadence_type' => CadenceType::EveryNDays->value,
            'cadence_config' => array_filter(['n' => $n, 'anchor_date' => $anchorDate]),
        ]);
    }
}
```

- [ ] **Step 6: Run the test to confirm it passes**

```bash
php artisan test --filter=ChoreTemplateModelTest
```

Expected: PASS.

- [ ] **Step 7: Commit**

```bash
git add database/migrations/2026_04_23_000500_create_chore_templates_table.php \
        app/Models/ChoreTemplate.php \
        database/factories/ChoreTemplateFactory.php \
        tests/Feature/ChoreTemplateModelTest.php
git commit -m "feat: chore_templates table with model and factory"
```

---

## Task 3.6: `chores` migration, model, factory

**Files:**
- Create: `database/migrations/2026_04_23_000600_create_chores_table.php`
- Create: `app/Models/Chore.php`
- Create: `database/factories/ChoreFactory.php`
- Create: `tests/Feature/ChoreModelTest.php`

- [ ] **Step 1: Write the failing model test**

Create `tests/Feature/ChoreModelTest.php`:

```php
<?php

use App\Models\Chore;
use App\Models\ChoreTemplate;
use App\Models\User;

it('creates a chore with template + assignee', function () {
    $kid = User::factory()->kid()->create();
    $template = ChoreTemplate::factory()->create();

    $chore = Chore::factory()->for($template, 'template')->for($kid, 'assignee')->create([
        'title' => 'Clear dishes',
        'points' => 5,
    ]);

    expect($chore->template->id)->toBe($template->id)
        ->and($chore->assignee->id)->toBe($kid->id)
        ->and($chore->title)->toBe('Clear dishes')
        ->and($chore->points)->toBe(5)
        ->and($chore->completed_at)->toBeNull();
});

it('supports ad-hoc chores with no template', function () {
    $kid = User::factory()->kid()->create();

    $chore = Chore::factory()->for($kid, 'assignee')->create([
        'chore_template_id' => null,
        'title' => 'Help move the couch',
        'points' => 15,
    ]);

    expect($chore->template)->toBeNull()
        ->and($chore->title)->toBe('Help move the couch');
});

it('isOverdue returns true when due_at in past and not completed', function () {
    $chore = Chore::factory()->create([
        'due_at' => now()->subDay(),
        'completed_at' => null,
    ]);
    expect($chore->isOverdue())->toBeTrue();

    $chore->update(['completed_at' => now()]);
    expect($chore->fresh()->isOverdue())->toBeFalse();
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=ChoreModelTest
```

Expected: FAIL.

- [ ] **Step 3: Write the migration**

Create `database/migrations/2026_04_23_000600_create_chores_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('chores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chore_template_id')->nullable()->constrained('chore_templates')->nullOnDelete();
            $table->string('title', 120);
            $table->integer('points');
            $table->foreignId('assigned_user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('due_at')->index();
            $table->timestamp('completed_at')->nullable()->index();
            $table->foreignId('completed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // Idempotency key for daily generation.
            $table->unique(['chore_template_id', 'due_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chores');
    }
};
```

- [ ] **Step 4: Write the model**

Create `app/Models/Chore.php`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Chore extends Model
{
    use HasFactory;

    protected $fillable = [
        'chore_template_id', 'title', 'points',
        'assigned_user_id', 'due_at',
        'completed_at', 'completed_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'completed_at' => 'datetime',
            'points' => 'integer',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(ChoreTemplate::class, 'chore_template_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by_user_id');
    }

    public function isOverdue(): bool
    {
        return $this->completed_at === null && $this->due_at->isPast();
    }

    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }
}
```

- [ ] **Step 5: Write the factory**

Create `database/factories/ChoreFactory.php`:

```php
<?php

namespace Database\Factories;

use App\Models\Chore;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ChoreFactory extends Factory
{
    protected $model = Chore::class;

    public function definition(): array
    {
        return [
            'chore_template_id' => null,
            'title' => fake()->randomElement(['Clear dishes', 'Feed dog', 'Take out trash']),
            'points' => fake()->randomElement([5, 10]),
            'assigned_user_id' => User::factory()->kid(),
            'due_at' => now()->endOfDay(),
            'completed_at' => null,
            'completed_by_user_id' => null,
        ];
    }

    public function completed(?User $by = null): static
    {
        return $this->state(function (array $attrs) use ($by) {
            return [
                'completed_at' => now(),
                'completed_by_user_id' => $by?->id ?? $attrs['assigned_user_id'],
            ];
        });
    }

    public function overdue(): static
    {
        return $this->state(fn () => [
            'due_at' => now()->subDay()->endOfDay(),
            'completed_at' => null,
        ]);
    }
}
```

- [ ] **Step 6: Run the test to confirm it passes**

```bash
php artisan test --filter=ChoreModelTest
```

Expected: PASS.

- [ ] **Step 7: Commit**

```bash
git add database/migrations/2026_04_23_000600_create_chores_table.php \
        app/Models/Chore.php \
        database/factories/ChoreFactory.php \
        tests/Feature/ChoreModelTest.php
git commit -m "feat: chores table with model, factory, and template+assignee idempotency index"
```

---

## Task 3.7: `ChoreTemplatePolicy` + `ChorePolicy`

**Files:**
- Create: `app/Policies/ChoreTemplatePolicy.php`
- Create: `app/Policies/ChorePolicy.php`
- Modify: `app/Providers/AppServiceProvider.php`
- Create: `tests/Feature/Policies/ChoreTemplatePolicyTest.php`
- Create: `tests/Feature/Policies/ChorePolicyTest.php`

- [ ] **Step 1: Write the failing template policy test**

Create `tests/Feature/Policies/ChoreTemplatePolicyTest.php`:

```php
<?php

use App\Models\User;
use App\Policies\ChoreTemplatePolicy;

beforeEach(function () {
    $this->policy = new ChoreTemplatePolicy();
    $this->adult = User::factory()->adult()->create();
    $this->kid = User::factory()->kid()->create();
});

it('lets anyone viewAny templates', function () {
    expect($this->policy->viewAny($this->adult))->toBeTrue()
        ->and($this->policy->viewAny($this->kid))->toBeTrue();
});

it('only adults can create/update/delete templates', function () {
    expect($this->policy->create($this->adult))->toBeTrue()
        ->and($this->policy->create($this->kid))->toBeFalse()
        ->and($this->policy->update($this->adult, new \App\Models\ChoreTemplate))->toBeTrue()
        ->and($this->policy->update($this->kid, new \App\Models\ChoreTemplate))->toBeFalse()
        ->and($this->policy->delete($this->adult, new \App\Models\ChoreTemplate))->toBeTrue()
        ->and($this->policy->delete($this->kid, new \App\Models\ChoreTemplate))->toBeFalse();
});
```

- [ ] **Step 2: Write the failing chore policy test**

Create `tests/Feature/Policies/ChorePolicyTest.php`:

```php
<?php

use App\Models\Chore;
use App\Models\User;
use App\Policies\ChorePolicy;

beforeEach(function () {
    $this->policy = new ChorePolicy();
    $this->adult = User::factory()->adult()->create();
    $this->assignee = User::factory()->kid()->create();
    $this->otherKid = User::factory()->kid()->create();
});

it('lets anyone view', function () {
    $chore = Chore::factory()->for($this->assignee, 'assignee')->create();
    expect($this->policy->view($this->adult, $chore))->toBeTrue()
        ->and($this->policy->view($this->otherKid, $chore))->toBeTrue();
});

it('lets assignee or adult complete', function () {
    $chore = Chore::factory()->for($this->assignee, 'assignee')->create();

    expect($this->policy->complete($this->assignee, $chore))->toBeTrue()
        ->and($this->policy->complete($this->adult, $chore))->toBeTrue()
        ->and($this->policy->complete($this->otherKid, $chore))->toBeFalse();
});

it('lets adults un-complete any completed chore', function () {
    $chore = Chore::factory()->for($this->assignee, 'assignee')->completed()->create([
        'completed_at' => now()->subHour(), // outside 5-min window
    ]);

    expect($this->policy->uncomplete($this->adult, $chore))->toBeTrue()
        ->and($this->policy->uncomplete($this->otherKid, $chore))->toBeFalse()
        ->and($this->policy->uncomplete($this->assignee, $chore))->toBeFalse(); // past 5 min
});

it('lets assignee un-complete within 5-minute grace window', function () {
    $chore = Chore::factory()->for($this->assignee, 'assignee')->completed()->create([
        'completed_at' => now()->subMinutes(2),
    ]);

    expect($this->policy->uncomplete($this->assignee, $chore))->toBeTrue();
});

it('refuses to un-complete a chore that is not completed', function () {
    $chore = Chore::factory()->for($this->assignee, 'assignee')->create(['completed_at' => null]);
    expect($this->policy->uncomplete($this->adult, $chore))->toBeFalse()
        ->and($this->policy->uncomplete($this->assignee, $chore))->toBeFalse();
});
```

- [ ] **Step 3: Run tests to confirm they fail**

```bash
php artisan test --filter="ChoreTemplatePolicyTest|ChorePolicyTest"
```

Expected: FAIL.

- [ ] **Step 4: Implement `ChoreTemplatePolicy`**

Create `app/Policies/ChoreTemplatePolicy.php`:

```php
<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\ChoreTemplate;
use App\Models\User;

class ChoreTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::Adult;
    }

    public function update(User $user, ChoreTemplate $template): bool
    {
        return $user->role === UserRole::Adult;
    }

    public function delete(User $user, ChoreTemplate $template): bool
    {
        return $user->role === UserRole::Adult;
    }
}
```

- [ ] **Step 5: Implement `ChorePolicy`**

Create `app/Policies/ChorePolicy.php`:

```php
<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Chore;
use App\Models\User;

class ChorePolicy
{
    public function view(User $user, Chore $chore): bool
    {
        return $user->role->isHuman();
    }

    public function viewAny(User $user): bool
    {
        return $user->role->isHuman();
    }

    public function complete(User $user, Chore $chore): bool
    {
        if ($chore->completed_at !== null) {
            return false;
        }
        if ($user->role === UserRole::Adult) {
            return true;
        }
        return $user->id === $chore->assigned_user_id;
    }

    public function uncomplete(User $user, Chore $chore): bool
    {
        if ($chore->completed_at === null) {
            return false;
        }
        if ($user->role === UserRole::Adult) {
            return true;
        }
        if ($user->id === $chore->assigned_user_id) {
            return $chore->completed_at->gte(now()->subMinutes(5));
        }
        return false;
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::Adult;
    }
}
```

- [ ] **Step 6: Register both policies**

Modify `app/Providers/AppServiceProvider.php` `boot()`:

```php
public function boot(): void
{
    \Illuminate\Support\Facades\Gate::policy(\App\Models\GroceryItem::class, \App\Policies\GroceryItemPolicy::class);
    \Illuminate\Support\Facades\Gate::policy(\App\Models\Event::class, \App\Policies\EventPolicy::class);
    \Illuminate\Support\Facades\Gate::policy(\App\Models\Chore::class, \App\Policies\ChorePolicy::class);
    \Illuminate\Support\Facades\Gate::policy(\App\Models\ChoreTemplate::class, \App\Policies\ChoreTemplatePolicy::class);

    \Illuminate\Support\Facades\Gate::define('adjust-points', function (\App\Models\User $actor, \App\Models\User $target) {
        return (new \App\Policies\LedgerPolicy())->adjust($actor, $target);
    });
}
```

- [ ] **Step 7: Run tests to confirm they pass**

```bash
php artisan test --filter="ChoreTemplatePolicyTest|ChorePolicyTest"
```

Expected: PASS.

- [ ] **Step 8: Commit**

```bash
git add app/Policies/ChoreTemplatePolicy.php \
        app/Policies/ChorePolicy.php \
        app/Providers/AppServiceProvider.php \
        tests/Feature/Policies/ChoreTemplatePolicyTest.php \
        tests/Feature/Policies/ChorePolicyTest.php
git commit -m "feat: ChorePolicy + ChoreTemplatePolicy with 5-min un-complete grace"
```

---

## Task 3.8: `CadencePlanner` helper

**Files:**
- Create: `app/Services/CadencePlanner.php`
- Create: `tests/Unit/CadencePlannerTest.php`

Enumerates the exact dates a template should fire within a window, for each cadence type. Used by `ChoreScheduler`.

- [ ] **Step 1: Write the failing test**

Create `tests/Unit/CadencePlannerTest.php`:

```php
<?php

use App\Enums\CadenceType;
use App\Models\ChoreTemplate;
use App\Services\CadencePlanner;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->planner = new CadencePlanner();
    $this->start = CarbonImmutable::parse('2026-05-11'); // a Monday
    $this->end = $this->start->addDays(6);              // through Sunday
});

function template(array $overrides = []): ChoreTemplate
{
    return ChoreTemplate::factory()->make(array_merge([
        'cadence_type' => CadenceType::Daily->value,
        'cadence_config' => [],
    ], $overrides));
}

it('daily emits every date in the window', function () {
    $dates = $this->planner->datesFor(template(), $this->start, $this->end);
    expect($dates)->toHaveCount(7);
    expect($dates[0]->toDateString())->toBe('2026-05-11');
    expect($dates[6]->toDateString())->toBe('2026-05-17');
});

it('weekdays emits Mon–Fri only', function () {
    $t = template(['cadence_type' => CadenceType::Weekdays->value]);
    $dates = $this->planner->datesFor($t, $this->start, $this->end);
    expect(array_map(fn ($d) => $d->dayOfWeekName, $dates))
        ->toEqualCanonicalizing(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday']);
});

it('weekly emits only the configured day_of_week', function () {
    $t = template([
        'cadence_type' => CadenceType::Weekly->value,
        'cadence_config' => ['day_of_week' => 'thursday'],
    ]);
    $dates = $this->planner->datesFor($t, $this->start, $this->end);
    expect($dates)->toHaveCount(1);
    expect($dates[0]->toDateString())->toBe('2026-05-14'); // Thursday
});

it('every_n_days emits dates offset by n from anchor', function () {
    $t = template([
        'cadence_type' => CadenceType::EveryNDays->value,
        'cadence_config' => ['n' => 3, 'anchor_date' => '2026-05-11'],
    ]);
    $dates = $this->planner->datesFor($t, $this->start, $this->end);
    expect(array_map(fn ($d) => $d->toDateString(), $dates))
        ->toBe(['2026-05-11', '2026-05-14', '2026-05-17']);
});

it('every_n_days without anchor defaults to template created_at date', function () {
    $t = template([
        'cadence_type' => CadenceType::EveryNDays->value,
        'cadence_config' => ['n' => 2],
    ]);
    $t->created_at = CarbonImmutable::parse('2026-05-10'); // Sunday before window
    $dates = $this->planner->datesFor($t, $this->start, $this->end);
    expect(array_map(fn ($d) => $d->toDateString(), $dates))
        ->toBe(['2026-05-12', '2026-05-14', '2026-05-16']);
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=CadencePlannerTest
```

Expected: FAIL.

- [ ] **Step 3: Implement the planner**

Create `app/Services/CadencePlanner.php`:

```php
<?php

namespace App\Services;

use App\Enums\CadenceType;
use App\Models\ChoreTemplate;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class CadencePlanner
{
    /**
     * @return CarbonImmutable[]
     */
    public function datesFor(ChoreTemplate $template, CarbonInterface $windowStart, CarbonInterface $windowEnd): array
    {
        $start = CarbonImmutable::parse($windowStart)->startOfDay();
        $end = CarbonImmutable::parse($windowEnd)->startOfDay();

        $dates = [];

        for ($d = $start; $d->lte($end); $d = $d->addDay()) {
            if ($this->matches($template, $d)) {
                $dates[] = $d;
            }
        }

        return $dates;
    }

    private function matches(ChoreTemplate $template, CarbonImmutable $date): bool
    {
        return match ($template->cadence_type) {
            CadenceType::Daily => true,
            CadenceType::Weekdays => !$date->isWeekend(),
            CadenceType::Weekly => $this->matchesWeekly($template, $date),
            CadenceType::EveryNDays => $this->matchesEveryN($template, $date),
        };
    }

    private function matchesWeekly(ChoreTemplate $template, CarbonImmutable $date): bool
    {
        $target = strtolower($template->cadence_config['day_of_week'] ?? 'monday');
        return strtolower($date->dayOfWeekName) === $target;
    }

    private function matchesEveryN(ChoreTemplate $template, CarbonImmutable $date): bool
    {
        $n = max(1, (int) ($template->cadence_config['n'] ?? 1));
        $anchorStr = $template->cadence_config['anchor_date']
            ?? $template->created_at?->toDateString()
            ?? $date->toDateString();
        $anchor = CarbonImmutable::parse($anchorStr)->startOfDay();

        $diff = $anchor->diffInDays($date, absolute: false);
        if ($diff < 0) {
            return false; // date is before anchor
        }
        return (int) $diff % $n === 0;
    }
}
```

- [ ] **Step 4: Run the test to confirm it passes**

```bash
php artisan test --filter=CadencePlannerTest
```

Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add app/Services/CadencePlanner.php tests/Unit/CadencePlannerTest.php
git commit -m "feat: CadencePlanner (date enumeration for daily/weekdays/weekly/every_n_days)"
```

---

## Task 3.9: `RotationAdvancer` service

**Files:**
- Create: `app/Services/RotationAdvancer.php`
- Create: `tests/Unit/RotationAdvancerTest.php`

- [ ] **Step 1: Write the failing test**

Create `tests/Unit/RotationAdvancerTest.php`:

```php
<?php

use App\Models\Chore;
use App\Models\ChoreTemplate;
use App\Models\User;
use App\Services\RotationAdvancer;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->advancer = new RotationAdvancer();
    $this->a = User::factory()->kid()->create(['name' => 'Alex']);
    $this->b = User::factory()->kid()->create(['name' => 'Bea']);
    $this->c = User::factory()->kid()->create(['name' => 'Cam']);
    $this->template = ChoreTemplate::factory()->rotation([$this->a->id, $this->b->id, $this->c->id])->create();
});

it('returns rotation[0] for the first generation', function () {
    $user = $this->advancer->next($this->template, CarbonImmutable::today());
    expect($user->id)->toBe($this->a->id);
});

it('advances to the next user based on the most recent chore', function () {
    Chore::factory()->for($this->template, 'template')->for($this->a, 'assignee')->create(['due_at' => now()->subDay()]);
    $user = $this->advancer->next($this->template, CarbonImmutable::today());
    expect($user->id)->toBe($this->b->id);
});

it('wraps at the end of the rotation', function () {
    Chore::factory()->for($this->template, 'template')->for($this->c, 'assignee')->create(['due_at' => now()->subDay()]);
    $user = $this->advancer->next($this->template, CarbonImmutable::today());
    expect($user->id)->toBe($this->a->id);
});

it('returns rotation[0] when the last assignee is no longer in the rotation', function () {
    $orphan = User::factory()->kid()->create();
    Chore::factory()->for($this->template, 'template')->for($orphan, 'assignee')->create(['due_at' => now()->subDay()]);
    $user = $this->advancer->next($this->template, CarbonImmutable::today());
    expect($user->id)->toBe($this->a->id);
});

it('walks past deleted users in the rotation', function () {
    $this->b->delete();
    Chore::factory()->for($this->template, 'template')->for($this->a, 'assignee')->create(['due_at' => now()->subDay()]);
    // Next would be Bea (index 1), but she's deleted — walk to Cam.
    $user = $this->advancer->next($this->template, CarbonImmutable::today());
    expect($user?->id)->toBe($this->c->id);
});

it('returns null when the entire rotation is empty', function () {
    $template = ChoreTemplate::factory()->rotation([])->create();
    expect($this->advancer->next($template, CarbonImmutable::today()))->toBeNull();
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=RotationAdvancerTest
```

Expected: FAIL.

- [ ] **Step 3: Implement the service**

Create `app/Services/RotationAdvancer.php`:

```php
<?php

namespace App\Services;

use App\Models\Chore;
use App\Models\ChoreTemplate;
use App\Models\User;
use Carbon\CarbonInterface;

class RotationAdvancer
{
    public function next(ChoreTemplate $template, CarbonInterface $generationDate): ?User
    {
        $rotation = $template->assignment_config['rotation'] ?? [];
        if (empty($rotation)) {
            return null;
        }

        $lastChore = Chore::query()
            ->where('chore_template_id', $template->id)
            ->orderByDesc('due_at')
            ->first(['assigned_user_id']);

        $startIndex = 0;
        if ($lastChore !== null) {
            $lastIdx = array_search($lastChore->assigned_user_id, $rotation, true);
            if ($lastIdx !== false) {
                $startIndex = ($lastIdx + 1) % count($rotation);
            }
        }

        // Walk up to count($rotation) positions to find an existing user.
        $len = count($rotation);
        for ($step = 0; $step < $len; $step++) {
            $idx = ($startIndex + $step) % $len;
            $user = User::find($rotation[$idx]);
            if ($user !== null) {
                return $user;
            }
        }

        return null;
    }
}
```

- [ ] **Step 4: Run the test to confirm it passes**

```bash
php artisan test --filter=RotationAdvancerTest
```

Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add app/Services/RotationAdvancer.php tests/Unit/RotationAdvancerTest.php
git commit -m "feat: RotationAdvancer (history-based round-robin with deletion-safe walk)"
```

---

## Task 3.10: `ChoreScheduler` service

**Files:**
- Create: `app/Services/ChoreScheduler.php`
- Create: `tests/Unit/ChoreSchedulerTest.php`

Uses `CadencePlanner` + `RotationAdvancer` to idempotently populate the 7-day rolling window. Emits `ChoreAdded` per new row.

- [ ] **Step 1: Write the failing test**

Create `tests/Unit/ChoreSchedulerTest.php`:

```php
<?php

use App\Enums\AssignmentType;
use App\Enums\CadenceType;
use App\Events\ChoreAdded;
use App\Models\Chore;
use App\Models\ChoreTemplate;
use App\Models\User;
use App\Services\ChoreScheduler;
use Carbon\Carbon;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    Carbon::setTestNow('2026-05-11 08:00:00'); // Monday morning
    $this->scheduler = app(ChoreScheduler::class);
    $this->kid = User::factory()->kid()->create();
});

afterEach(fn () => Carbon::setTestNow());

it('generates 7 daily chores for a daily fixed template', function () {
    Event::fake([ChoreAdded::class]);

    $template = ChoreTemplate::factory()->create([
        'title' => 'Clear dishes',
        'points' => 5,
        'cadence_type' => CadenceType::Daily->value,
        'cadence_config' => [],
        'assignment_type' => AssignmentType::Fixed->value,
        'assignment_config' => ['user_id' => $this->kid->id],
    ]);

    $result = $this->scheduler->generate();

    expect($result['created'])->toBe(7)
        ->and(Chore::count())->toBe(7)
        ->and(Chore::first()->title)->toBe('Clear dishes')
        ->and(Chore::first()->points)->toBe(5);

    Event::assertDispatched(ChoreAdded::class, fn ($e) => $e->source === 'template');
});

it('is idempotent (second run creates zero new chores)', function () {
    Event::fake([ChoreAdded::class]);
    ChoreTemplate::factory()->create([
        'cadence_type' => CadenceType::Daily->value,
        'cadence_config' => [],
        'assignment_type' => AssignmentType::Fixed->value,
        'assignment_config' => ['user_id' => $this->kid->id],
    ]);

    $first = $this->scheduler->generate();
    $second = $this->scheduler->generate();

    expect($first['created'])->toBe(7)
        ->and($second['created'])->toBe(0);
});

it('skips inactive templates', function () {
    ChoreTemplate::factory()->create([
        'cadence_type' => CadenceType::Daily->value,
        'cadence_config' => [],
        'assignment_type' => AssignmentType::Fixed->value,
        'assignment_config' => ['user_id' => $this->kid->id],
        'active' => false,
    ]);

    $result = $this->scheduler->generate();
    expect($result['created'])->toBe(0);
});

it('generates rotation chores in rotation order', function () {
    [$a, $b, $c] = User::factory()->count(3)->kid()->create();

    ChoreTemplate::factory()->rotation([$a->id, $b->id, $c->id])->create([
        'cadence_type' => CadenceType::Daily->value,
        'cadence_config' => [],
    ]);

    $this->scheduler->generate();

    $assignees = Chore::orderBy('due_at')->pluck('assigned_user_id')->take(4)->all();
    expect($assignees)->toBe([$a->id, $b->id, $c->id, $a->id]); // wrap on day 4
});

it('catches up one day of missed tick capped at today', function () {
    // Template existed for weeks; scheduler last ran N days ago.
    Carbon::setTestNow('2026-05-11 08:00:00');

    ChoreTemplate::factory()->create([
        'cadence_type' => CadenceType::Daily->value,
        'cadence_config' => [],
        'assignment_type' => AssignmentType::Fixed->value,
        'assignment_config' => ['user_id' => $this->kid->id],
        'created_at' => Carbon::parse('2026-04-01'),
    ]);

    // Simulate that yesterday's generation was missed by running today.
    // The scheduler should create yesterday's chore capped at "today 23:59" plus today's + 5 future days.
    $result = $this->scheduler->generate();

    // Window: today through +6 days = 7 rows, plus one catchup for yesterday.
    expect($result['created'])->toBe(8);

    // The catchup row should have due_at within today (cap).
    $catchup = Chore::orderBy('due_at')->first();
    expect($catchup->due_at->lte(now()->endOfDay()))->toBeTrue();
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=ChoreSchedulerTest
```

Expected: FAIL.

- [ ] **Step 3: Implement the scheduler**

Create `app/Services/ChoreScheduler.php`:

```php
<?php

namespace App\Services;

use App\Events\ChoreAdded;
use App\Models\Chore;
use App\Models\ChoreTemplate;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ChoreScheduler
{
    public function __construct(
        private CadencePlanner $planner,
        private RotationAdvancer $rotator,
    ) {}

    public function generate(): array
    {
        $today = CarbonImmutable::today();
        $windowDays = (int) config('skynet.chores.generation_window_days', 7);
        $windowEnd = $today->addDays($windowDays - 1);
        $globalCatchupStart = $today->subDay(); // one-day catchup per spec

        $created = 0;
        $skipped = 0;

        foreach (ChoreTemplate::query()->where('active', true)->get() as $template) {
            try {
                // Catchup can't reach back before the template was created — a template born today
                // didn't "miss" yesterday, so we don't fabricate a yesterday chore for it.
                $perTemplateCatchupStart = ($template->created_at && CarbonImmutable::parse($template->created_at)->startOfDay()->gt($globalCatchupStart))
                    ? CarbonImmutable::parse($template->created_at)->startOfDay()
                    : $globalCatchupStart;

                $dates = $this->planner->datesFor($template, $perTemplateCatchupStart, $windowEnd);
                foreach ($dates as $date) {
                    $isCatchup = $date->lt($today);
                    $dueAt = $isCatchup ? $today->endOfDay() : $date->endOfDay();

                    // Idempotency: skip if a row already exists for this template/date.
                    $exists = Chore::query()
                        ->where('chore_template_id', $template->id)
                        ->whereDate('due_at', $date->toDateString())
                        ->exists();
                    if ($exists) {
                        $skipped++;
                        continue;
                    }

                    $assignee = $this->resolveAssignee($template, $date);
                    if ($assignee === null) {
                        Log::warning('Chore generation skipped: no valid assignee', [
                            'template_id' => $template->id,
                            'assignment_config' => $template->assignment_config,
                        ]);
                        $skipped++;
                        continue;
                    }

                    $chore = Chore::create([
                        'chore_template_id' => $template->id,
                        'title' => $template->title,
                        'points' => $template->points,
                        'assigned_user_id' => $assignee->id,
                        'due_at' => $dueAt,
                    ]);

                    ChoreAdded::dispatch($chore->id, $assignee->id, $chore->due_at, 'template');
                    $created++;
                }
            } catch (\Throwable $e) {
                Log::error('Chore template generation failed', [
                    'template_id' => $template->id,
                    'error' => $e->getMessage(),
                ]);
                // Continue with other templates.
            }
        }

        return ['created' => $created, 'skipped' => $skipped];
    }

    private function resolveAssignee(ChoreTemplate $template, CarbonImmutable $date)
    {
        if ($template->assignment_type->value === 'fixed') {
            $userId = $template->assignment_config['user_id'] ?? null;
            return $userId ? \App\Models\User::find($userId) : null;
        }

        return $this->rotator->next($template, $date);
    }
}
```

- [ ] **Step 4: Run the test to confirm it passes**

```bash
php artisan test --filter=ChoreSchedulerTest
```

Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add app/Services/ChoreScheduler.php tests/Unit/ChoreSchedulerTest.php
git commit -m "feat: ChoreScheduler (7-day window, idempotent, one-day catchup, event dispatch)"
```

---

## Task 3.11: `chores:generate` artisan command + kernel schedule

**Files:**
- Create: `app/Console/Commands/GenerateScheduledChores.php`
- Modify: `bootstrap/app.php`
- Create: `tests/Feature/ChoreGenerationCommandTest.php`

- [ ] **Step 1: Write the failing command test**

Create `tests/Feature/ChoreGenerationCommandTest.php`:

```php
<?php

use App\Enums\AssignmentType;
use App\Enums\CadenceType;
use App\Models\Chore;
use App\Models\ChoreTemplate;
use App\Models\User;
use Carbon\Carbon;

beforeEach(function () {
    Carbon::setTestNow('2026-05-11 00:06:00');
});

afterEach(fn () => Carbon::setTestNow());

it('populates the 7-day window on first run', function () {
    $kid = User::factory()->kid()->create();
    ChoreTemplate::factory()->create([
        'cadence_type' => CadenceType::Daily->value,
        'cadence_config' => [],
        'assignment_type' => AssignmentType::Fixed->value,
        'assignment_config' => ['user_id' => $kid->id],
    ]);

    $this->artisan('chores:generate')
        ->expectsOutputToContain('7 chore')
        ->assertOk();

    expect(Chore::count())->toBe(7);
});

it('is idempotent across repeated invocations', function () {
    $kid = User::factory()->kid()->create();
    ChoreTemplate::factory()->create([
        'cadence_type' => CadenceType::Daily->value,
        'cadence_config' => [],
        'assignment_type' => AssignmentType::Fixed->value,
        'assignment_config' => ['user_id' => $kid->id],
    ]);

    $this->artisan('chores:generate')->assertOk();
    $this->artisan('chores:generate')->expectsOutputToContain('0 chore')->assertOk();

    expect(Chore::count())->toBe(7);
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=ChoreGenerationCommandTest
```

Expected: FAIL.

- [ ] **Step 3: Implement the command**

Create `app/Console/Commands/GenerateScheduledChores.php`:

```php
<?php

namespace App\Console\Commands;

use App\Services\ChoreScheduler;
use Illuminate\Console\Command;

class GenerateScheduledChores extends Command
{
    protected $signature = 'chores:generate {--force : Run even if already run today}';
    protected $description = 'Populate the rolling 7-day chores window from active chore_templates';

    public function handle(ChoreScheduler $scheduler): int
    {
        $result = $scheduler->generate();
        $n = $result['created'];
        $this->info("{$n} chore" . ($n === 1 ? '' : 's') . ' generated.');
        return self::SUCCESS;
    }
}
```

- [ ] **Step 4: Wire the schedule**

Modify `bootstrap/app.php` `->withSchedule(...)`:

```php
->withSchedule(function (Schedule $schedule) {
    $schedule->command('grocery:cleanup')->dailyAt('03:00');
    $schedule->command('chores:generate')
        ->dailyAt('00:05')
        ->timezone(config('app.timezone'));
})
```

- [ ] **Step 5: Run the test to confirm it passes**

```bash
php artisan test --filter=ChoreGenerationCommandTest
```

Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add app/Console/Commands/GenerateScheduledChores.php \
        bootstrap/app.php \
        tests/Feature/ChoreGenerationCommandTest.php
git commit -m "feat: chores:generate command scheduled daily at 00:05"
```

---

## Task 3.12: `ChoreCompletion` service (complete + un-complete)

**Files:**
- Create: `app/Services/ChoreCompletion.php`
- Create: `tests/Feature/ChoreCompletionTest.php`
- Create: `tests/Feature/ChoreUncompletionTest.php`

- [ ] **Step 1: Write the failing completion test**

Create `tests/Feature/ChoreCompletionTest.php`:

```php
<?php

use App\Enums\LedgerReason;
use App\Events\ChoreCompleted;
use App\Models\Chore;
use App\Models\PointsLedgerEntry;
use App\Models\User;
use App\Services\ChoreCompletion;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    $this->completion = app(ChoreCompletion::class);
    $this->kid = User::factory()->kid()->create();
    $this->adult = User::factory()->adult()->create();
});

it('credits the assignee and dispatches ChoreCompleted when assignee taps Done', function () {
    $chore = Chore::factory()->for($this->kid, 'assignee')->create(['points' => 7]);
    Event::fake([ChoreCompleted::class]);

    $this->completion->complete($chore, $this->kid);

    expect($chore->fresh()->completed_at)->not->toBeNull()
        ->and($chore->fresh()->completed_by_user_id)->toBe($this->kid->id);

    $entry = PointsLedgerEntry::latest('id')->first();
    expect($entry->user_id)->toBe($this->kid->id)
        ->and($entry->delta)->toBe(7)
        ->and($entry->reason)->toBe(LedgerReason::ChoreCompleted)
        ->and($entry->reference_id)->toBe($chore->id);

    Event::assertDispatched(ChoreCompleted::class, fn ($e) =>
        $e->choreId === $chore->id &&
        $e->assigneeId === $this->kid->id &&
        $e->completedByUserId === $this->kid->id
    );
});

it('credits assignee (not adult) when an adult completes on their behalf', function () {
    $chore = Chore::factory()->for($this->kid, 'assignee')->create(['points' => 5]);
    Event::fake([ChoreCompleted::class]);

    $this->completion->complete($chore, $this->adult);

    $entry = PointsLedgerEntry::latest('id')->first();
    expect($entry->user_id)->toBe($this->kid->id) // assignee
        ->and($entry->delta)->toBe(5);
});

it('is idempotent (second complete is a no-op)', function () {
    $chore = Chore::factory()->for($this->kid, 'assignee')->create(['points' => 5]);

    $this->completion->complete($chore, $this->kid);
    $this->completion->complete($chore->fresh(), $this->kid);

    expect(PointsLedgerEntry::count())->toBe(1);
});

it('refuses when policy denies (another kid)', function () {
    $otherKid = User::factory()->kid()->create();
    $chore = Chore::factory()->for($this->kid, 'assignee')->create();

    expect(fn () => $this->completion->complete($chore, $otherKid))
        ->toThrow(\Illuminate\Auth\Access\AuthorizationException::class);
});
```

- [ ] **Step 2: Write the failing un-completion test**

Create `tests/Feature/ChoreUncompletionTest.php`:

```php
<?php

use App\Enums\LedgerReason;
use App\Events\ChoreUncompleted;
use App\Models\Chore;
use App\Models\PointsLedgerEntry;
use App\Models\User;
use App\Services\ChoreCompletion;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    $this->completion = app(ChoreCompletion::class);
    $this->kid = User::factory()->kid()->create();
    $this->adult = User::factory()->adult()->create();
});

it('writes a compensating negative row and dispatches ChoreUncompleted', function () {
    $chore = Chore::factory()->for($this->kid, 'assignee')->create(['points' => 7]);
    $this->completion->complete($chore, $this->kid);

    Event::fake([ChoreUncompleted::class]);
    $this->completion->uncomplete($chore->fresh(), $this->adult);

    expect($chore->fresh()->completed_at)->toBeNull()
        ->and($chore->fresh()->completed_by_user_id)->toBeNull();

    $rows = PointsLedgerEntry::orderBy('id')->get();
    expect($rows)->toHaveCount(2)
        ->and($rows[0]->delta)->toBe(7)
        ->and($rows[1]->delta)->toBe(-7)
        ->and($rows[1]->reason)->toBe(LedgerReason::ChoreUncompleted)
        ->and($rows[1]->reference_id)->toBe($chore->id);

    Event::assertDispatched(ChoreUncompleted::class);
});

it('allows assignee to un-complete within 5 minutes', function () {
    $chore = Chore::factory()->for($this->kid, 'assignee')->create(['points' => 5]);
    $this->completion->complete($chore, $this->kid);

    // Still within 5 minutes.
    $this->completion->uncomplete($chore->fresh(), $this->kid);
    expect($chore->fresh()->completed_at)->toBeNull();
});

it('refuses assignee un-complete past 5 minutes', function () {
    $chore = Chore::factory()->for($this->kid, 'assignee')->create(['points' => 5]);
    $this->completion->complete($chore, $this->kid);

    // Wind the clock forward 6 minutes.
    \Carbon\Carbon::setTestNow(now()->addMinutes(6));

    expect(fn () => $this->completion->uncomplete($chore->fresh(), $this->kid))
        ->toThrow(\Illuminate\Auth\Access\AuthorizationException::class);

    \Carbon\Carbon::setTestNow();
});
```

- [ ] **Step 3: Run tests to confirm they fail**

```bash
php artisan test --filter="ChoreCompletionTest|ChoreUncompletionTest"
```

Expected: FAIL.

- [ ] **Step 4: Implement the service**

Create `app/Services/ChoreCompletion.php`:

```php
<?php

namespace App\Services;

use App\Enums\LedgerReason;
use App\Events\ChoreCompleted;
use App\Events\ChoreUncompleted;
use App\Models\Chore;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ChoreCompletion
{
    public function __construct(private PointsLedger $ledger) {}

    public function complete(Chore $chore, User $actor): void
    {
        if (! Gate::forUser($actor)->allows('complete', $chore)) {
            throw new AuthorizationException('Cannot complete this chore.');
        }

        if ($chore->completed_at !== null) {
            return; // idempotent
        }

        DB::transaction(function () use ($chore, $actor) {
            $chore->update([
                'completed_at' => now(),
                'completed_by_user_id' => $actor->id,
            ]);

            $this->ledger->credit(
                $chore->assignee,
                $chore->points,
                LedgerReason::ChoreCompleted,
                $chore->id,
            );

            ChoreCompleted::dispatch($chore->id, $chore->assigned_user_id, $actor->id);
        });
    }

    public function uncomplete(Chore $chore, User $actor): void
    {
        if (! Gate::forUser($actor)->allows('uncomplete', $chore)) {
            throw new AuthorizationException('Cannot un-complete this chore.');
        }

        if ($chore->completed_at === null) {
            return;
        }

        DB::transaction(function () use ($chore, $actor) {
            $this->ledger->debit(
                $chore->assignee,
                $chore->points,
                LedgerReason::ChoreUncompleted,
                $chore->id,
            );

            $chore->update([
                'completed_at' => null,
                'completed_by_user_id' => null,
            ]);

            ChoreUncompleted::dispatch($chore->id, $chore->assigned_user_id, $actor->id);
        });
    }
}
```

- [ ] **Step 5: Run tests to confirm they pass**

```bash
php artisan test --filter="ChoreCompletionTest|ChoreUncompletionTest"
```

Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add app/Services/ChoreCompletion.php \
        tests/Feature/ChoreCompletionTest.php \
        tests/Feature/ChoreUncompletionTest.php
git commit -m "feat: ChoreCompletion service (auto-credit + compensating un-complete)"
```

---

## Task 3.13: `Livewire\Chores\Templates` component + view

**Files:**
- Create: `app/Livewire/Chores/Templates.php`
- Create: `resources/views/livewire/chores/templates.blade.php`
- Create: `tests/Feature/ChoreTemplateCrudTest.php`

Adult-only CRUD surface for templates. Kids hitting this page see 403.

- [ ] **Step 1: Write the failing CRUD test**

Create `tests/Feature/ChoreTemplateCrudTest.php`:

```php
<?php

use App\Enums\AssignmentType;
use App\Enums\CadenceType;
use App\Livewire\Chores\Templates;
use App\Models\ChoreTemplate;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;

beforeEach(function () {
    $this->adult = User::factory()->adult()->create();
    Auth::login($this->adult);
});

it('creates a fixed daily template', function () {
    $kid = User::factory()->kid()->create();

    Livewire::test(Templates::class)
        ->set('form.title', 'Feed dog')
        ->set('form.points', 5)
        ->set('form.cadence_type', CadenceType::Daily->value)
        ->set('form.assignment_type', AssignmentType::Fixed->value)
        ->set('form.assignment_user_id', $kid->id)
        ->call('save')
        ->assertHasNoErrors();

    $t = ChoreTemplate::latest('id')->first();
    expect($t->title)->toBe('Feed dog')
        ->and($t->points)->toBe(5)
        ->and($t->assignment_config)->toBe(['user_id' => $kid->id])
        ->and($t->active)->toBeTrue();
});

it('creates a rotation weekly template', function () {
    [$a, $b, $c] = User::factory()->count(3)->kid()->create();

    Livewire::test(Templates::class)
        ->set('form.title', 'Take out trash')
        ->set('form.points', 10)
        ->set('form.cadence_type', CadenceType::Weekly->value)
        ->set('form.weekly_day', 'thursday')
        ->set('form.assignment_type', AssignmentType::Rotation->value)
        ->set('form.rotation', [$a->id, $b->id, $c->id])
        ->call('save')
        ->assertHasNoErrors();

    $t = ChoreTemplate::latest('id')->first();
    expect($t->cadence_config)->toBe(['day_of_week' => 'thursday'])
        ->and($t->assignment_config['rotation'])->toBe([$a->id, $b->id, $c->id]);
});

it('soft-deactivates a template (active = false)', function () {
    $template = ChoreTemplate::factory()->create(['active' => true]);

    Livewire::test(Templates::class)->call('deactivate', $template->id);

    expect($template->fresh()->active)->toBeFalse();
});

it('blocks non-adult actors', function () {
    Auth::logout();
    $kid = User::factory()->kid()->create();
    app('request')->attributes->set('acting_user', $kid);

    Livewire::test(Templates::class)
        ->set('form.title', 'Sneaky')
        ->set('form.points', 99)
        ->call('save')
        ->assertForbidden();
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=ChoreTemplateCrudTest
```

Expected: FAIL.

- [ ] **Step 3: Implement the component**

Create `app/Livewire/Chores/Templates.php`:

```php
<?php

namespace App\Livewire\Chores;

use App\Enums\AssignmentType;
use App\Enums\CadenceType;
use App\Enums\UserRole;
use App\Models\ChoreTemplate;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class Templates extends Component
{
    public array $form = [
        'id' => null,
        'title' => '',
        'description' => '',
        'points' => 5,
        'category' => '',
        'cadence_type' => 'daily',
        'weekly_day' => 'monday',
        'every_n' => 2,
        'assignment_type' => 'fixed',
        'assignment_user_id' => null,
        'rotation' => [],
    ];

    public function edit(int $templateId): void
    {
        $t = ChoreTemplate::findOrFail($templateId);
        $this->form = [
            'id' => $t->id,
            'title' => $t->title,
            'description' => $t->description ?? '',
            'points' => $t->points,
            'category' => $t->category ?? '',
            'cadence_type' => $t->cadence_type->value,
            'weekly_day' => $t->cadence_config['day_of_week'] ?? 'monday',
            'every_n' => $t->cadence_config['n'] ?? 2,
            'assignment_type' => $t->assignment_type->value,
            'assignment_user_id' => $t->assignment_config['user_id'] ?? null,
            'rotation' => $t->assignment_config['rotation'] ?? [],
        ];
    }

    public function resetForm(): void
    {
        $this->form = [
            'id' => null, 'title' => '', 'description' => '', 'points' => 5, 'category' => '',
            'cadence_type' => 'daily', 'weekly_day' => 'monday', 'every_n' => 2,
            'assignment_type' => 'fixed', 'assignment_user_id' => null, 'rotation' => [],
        ];
    }

    public function save(): void
    {
        $actor = request()->attributes->get('acting_user') ?? auth()->user();
        abort_unless($actor !== null, 403);
        abort_unless(Gate::forUser($actor)->allows('create', ChoreTemplate::class), 403);

        $this->validate([
            'form.title' => ['required', 'string', 'max:120'],
            'form.points' => ['required', 'integer', 'min:1', 'max:1000'],
            'form.cadence_type' => ['required', 'in:daily,weekdays,weekly,every_n_days'],
            'form.assignment_type' => ['required', 'in:fixed,rotation'],
        ]);

        $cadenceConfig = match ($this->form['cadence_type']) {
            'weekly' => ['day_of_week' => $this->form['weekly_day']],
            'every_n_days' => ['n' => (int) $this->form['every_n']],
            default => [],
        };

        $assignmentConfig = match ($this->form['assignment_type']) {
            'fixed' => ['user_id' => (int) $this->form['assignment_user_id']],
            'rotation' => ['rotation' => array_values(array_map('intval', $this->form['rotation']))],
        };

        $data = [
            'title' => $this->form['title'],
            'description' => $this->form['description'] !== '' ? $this->form['description'] : null,
            'points' => (int) $this->form['points'],
            'category' => $this->form['category'] !== '' ? $this->form['category'] : null,
            'cadence_type' => $this->form['cadence_type'],
            'cadence_config' => $cadenceConfig,
            'assignment_type' => $this->form['assignment_type'],
            'assignment_config' => $assignmentConfig,
        ];

        if ($this->form['id']) {
            ChoreTemplate::findOrFail($this->form['id'])->update($data);
        } else {
            ChoreTemplate::create($data + ['active' => true]);
        }

        $this->resetForm();
        $this->dispatch('chores:templates-changed');
    }

    public function deactivate(int $templateId): void
    {
        $template = ChoreTemplate::findOrFail($templateId);
        $actor = request()->attributes->get('acting_user') ?? auth()->user();
        abort_unless($actor !== null, 403);
        abort_unless(Gate::forUser($actor)->allows('delete', $template), 403);

        $template->update(['active' => false]);
        $this->dispatch('chores:templates-changed');
    }

    public function render()
    {
        return view('livewire.chores.templates', [
            'templates' => ChoreTemplate::orderByDesc('active')->orderBy('title')->get(),
            'family' => User::query()
                ->whereIn('role', [UserRole::Adult->value, UserRole::Kid->value])
                ->orderBy('name')->get(),
        ]);
    }
}
```

- [ ] **Step 4: Implement the view**

Create `resources/views/livewire/chores/templates.blade.php`:

```blade
<div class="mx-auto max-w-3xl p-4">
    <h1 class="mb-4 text-2xl font-semibold">Chore templates</h1>

    <div class="mb-6 rounded border border-gray-200 bg-white p-4">
        <h2 class="mb-2 text-lg font-semibold">{{ $form['id'] ? 'Edit template' : 'New template' }}</h2>

        <div class="grid grid-cols-2 gap-3">
            <label class="block col-span-2">
                <span class="text-sm font-medium">Title</span>
                <input wire:model="form.title" class="mt-1 w-full rounded border-gray-300" />
                @error('form.title') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
            </label>

            <label class="block">
                <span class="text-sm font-medium">Points</span>
                <input type="number" wire:model="form.points" class="mt-1 w-full rounded border-gray-300" />
                @error('form.points') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
            </label>

            <label class="block">
                <span class="text-sm font-medium">Category (optional)</span>
                <input wire:model="form.category" class="mt-1 w-full rounded border-gray-300" />
            </label>

            <label class="block">
                <span class="text-sm font-medium">Cadence</span>
                <select wire:model.live="form.cadence_type" class="mt-1 w-full rounded border-gray-300">
                    <option value="daily">Daily</option>
                    <option value="weekdays">Weekdays</option>
                    <option value="weekly">Weekly</option>
                    <option value="every_n_days">Every N days</option>
                </select>
            </label>

            @if($form['cadence_type'] === 'weekly')
                <label class="block">
                    <span class="text-sm font-medium">Day of week</span>
                    <select wire:model="form.weekly_day" class="mt-1 w-full rounded border-gray-300">
                        @foreach(['monday','tuesday','wednesday','thursday','friday','saturday','sunday'] as $d)
                            <option value="{{ $d }}">{{ ucfirst($d) }}</option>
                        @endforeach
                    </select>
                </label>
            @elseif($form['cadence_type'] === 'every_n_days')
                <label class="block">
                    <span class="text-sm font-medium">Every N days</span>
                    <input type="number" min="1" wire:model="form.every_n" class="mt-1 w-full rounded border-gray-300" />
                </label>
            @else
                <div></div>
            @endif

            <label class="block">
                <span class="text-sm font-medium">Assignment</span>
                <select wire:model.live="form.assignment_type" class="mt-1 w-full rounded border-gray-300">
                    <option value="fixed">Fixed</option>
                    <option value="rotation">Rotation</option>
                </select>
            </label>

            @if($form['assignment_type'] === 'fixed')
                <label class="block">
                    <span class="text-sm font-medium">Assigned to</span>
                    <select wire:model="form.assignment_user_id" class="mt-1 w-full rounded border-gray-300">
                        <option value="">—</option>
                        @foreach($family as $u)
                            <option value="{{ $u->id }}">{{ $u->name }}</option>
                        @endforeach
                    </select>
                </label>
            @else
                <fieldset class="col-span-2">
                    <legend class="text-sm font-medium">Rotation order</legend>
                    <div class="mt-1 grid grid-cols-3 gap-1">
                        @foreach($family as $u)
                            <label class="flex items-center gap-2">
                                <input type="checkbox" wire:model="form.rotation" value="{{ $u->id }}" class="h-4 w-4" />
                                <span class="text-sm">{{ $u->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endif
        </div>

        <div class="mt-4 flex gap-2">
            <button wire:click="save" class="rounded bg-blue-600 px-3 py-1 text-white hover:bg-blue-700">
                {{ $form['id'] ? 'Update' : 'Create' }}
            </button>
            @if($form['id'])
                <button wire:click="resetForm" class="rounded border border-gray-300 px-3 py-1">Cancel</button>
            @endif
        </div>
    </div>

    <section>
        <h2 class="mb-2 text-lg font-semibold">All templates</h2>
        @forelse($templates as $t)
            <div class="flex items-center justify-between border-b border-gray-100 py-2 {{ $t->active ? '' : 'opacity-50' }}">
                <div>
                    <div class="font-medium">{{ $t->title }} <span class="text-sm text-gray-500">({{ $t->points }}pt)</span></div>
                    <div class="text-xs text-gray-500">{{ $t->cadence_type->value }} · {{ $t->assignment_type->value }}</div>
                </div>
                <div class="flex gap-2">
                    <button wire:click="edit({{ $t->id }})" class="text-sm text-blue-600 hover:underline">Edit</button>
                    @if($t->active)
                        <button wire:click="deactivate({{ $t->id }})" class="text-sm text-red-600 hover:underline">Deactivate</button>
                    @endif
                </div>
            </div>
        @empty
            <p class="py-4 text-sm text-gray-500">No templates yet.</p>
        @endforelse
    </section>
</div>
```

- [ ] **Step 5: Run tests to confirm they pass**

```bash
php artisan test --filter=ChoreTemplateCrudTest
```

Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add app/Livewire/Chores/Templates.php \
        resources/views/livewire/chores/templates.blade.php \
        tests/Feature/ChoreTemplateCrudTest.php
git commit -m "feat: Livewire Chores\\Templates (adult CRUD for chore templates)"
```

---

## Task 3.14: `Livewire\Chores\AdHocForm` component + view

**Files:**
- Create: `app/Livewire/Chores/AdHocForm.php`
- Create: `resources/views/livewire/chores/ad-hoc-form.blade.php`
- Create: `tests/Feature/ChoreAdHocTest.php`

- [ ] **Step 1: Write the failing ad-hoc test**

Create `tests/Feature/ChoreAdHocTest.php`:

```php
<?php

use App\Events\ChoreAdded;
use App\Livewire\Chores\AdHocForm;
use App\Models\Chore;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

beforeEach(function () {
    $this->adult = User::factory()->adult()->create();
    $this->kid = User::factory()->kid()->create();
    Auth::login($this->adult);
});

it('creates an ad-hoc chore with chore_template_id = null and dispatches ChoreAdded(source=ad_hoc)', function () {
    Event::fake([ChoreAdded::class]);

    Livewire::test(AdHocForm::class)
        ->set('title', 'Move the couch')
        ->set('points', 15)
        ->set('assigneeId', $this->kid->id)
        ->set('dueDate', now()->addDay()->toDateString())
        ->set('dueTime', '18:00')
        ->call('save')
        ->assertHasNoErrors();

    $chore = Chore::latest('id')->first();
    expect($chore->chore_template_id)->toBeNull()
        ->and($chore->title)->toBe('Move the couch')
        ->and($chore->points)->toBe(15)
        ->and($chore->assigned_user_id)->toBe($this->kid->id);

    Event::assertDispatched(ChoreAdded::class, fn ($e) => $e->source === 'ad_hoc' && $e->choreId === $chore->id);
});

it('refuses creation by a kid', function () {
    Auth::logout();
    app('request')->attributes->set('acting_user', $this->kid);

    Livewire::test(AdHocForm::class)
        ->set('title', 'Sneaky')
        ->set('points', 99)
        ->set('assigneeId', $this->kid->id)
        ->set('dueDate', now()->toDateString())
        ->call('save')
        ->assertForbidden();
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=ChoreAdHocTest
```

Expected: FAIL.

- [ ] **Step 3: Implement the component**

Create `app/Livewire/Chores/AdHocForm.php`:

```php
<?php

namespace App\Livewire\Chores;

use App\Enums\UserRole;
use App\Events\ChoreAdded;
use App\Models\Chore;
use App\Models\ChoreTemplate;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class AdHocForm extends Component
{
    public string $title = '';
    public int $points = 5;
    public ?int $assigneeId = null;
    public string $dueDate = '';
    public string $dueTime = '';

    public function mount(): void
    {
        $this->dueDate = now()->toDateString();
    }

    public function save(): void
    {
        $actor = request()->attributes->get('acting_user') ?? auth()->user();
        abort_unless($actor !== null, 403);
        abort_unless(Gate::forUser($actor)->allows('create', ChoreTemplate::class), 403);

        $this->validate([
            'title' => ['required', 'string', 'max:120'],
            'points' => ['required', 'integer', 'min:1'],
            'assigneeId' => ['required', 'exists:users,id'],
            'dueDate' => ['required', 'date'],
            'dueTime' => ['nullable', 'date_format:H:i'],
        ]);

        $dueAt = $this->dueTime
            ? Carbon::parse("{$this->dueDate} {$this->dueTime}")
            : Carbon::parse($this->dueDate)->endOfDay();

        $chore = Chore::create([
            'chore_template_id' => null,
            'title' => $this->title,
            'points' => $this->points,
            'assigned_user_id' => $this->assigneeId,
            'due_at' => $dueAt,
        ]);

        ChoreAdded::dispatch($chore->id, $chore->assigned_user_id, $chore->due_at, 'ad_hoc');

        $this->reset(['title']);
        $this->points = 5;
        $this->dispatch('chores:changed');
    }

    public function render()
    {
        return view('livewire.chores.ad-hoc-form', [
            'family' => User::query()
                ->whereIn('role', [UserRole::Adult->value, UserRole::Kid->value])
                ->orderBy('name')->get(),
        ]);
    }
}
```

- [ ] **Step 4: Implement the view**

Create `resources/views/livewire/chores/ad-hoc-form.blade.php`:

```blade
<div class="rounded border border-gray-200 bg-white p-4">
    <h3 class="mb-2 text-sm font-semibold">New one-off chore</h3>
    <div class="grid grid-cols-2 gap-3">
        <label class="col-span-2 block">
            <span class="text-sm">Title</span>
            <input wire:model="title" class="mt-1 w-full rounded border-gray-300" />
            @error('title') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
        </label>
        <label class="block">
            <span class="text-sm">Points</span>
            <input type="number" min="1" wire:model="points" class="mt-1 w-full rounded border-gray-300" />
        </label>
        <label class="block">
            <span class="text-sm">Assign to</span>
            <select wire:model="assigneeId" class="mt-1 w-full rounded border-gray-300">
                <option value="">—</option>
                @foreach($family as $u)
                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                @endforeach
            </select>
            @error('assigneeId') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
        </label>
        <label class="block">
            <span class="text-sm">Due date</span>
            <input type="date" wire:model="dueDate" class="mt-1 w-full rounded border-gray-300" />
        </label>
        <label class="block">
            <span class="text-sm">Due time (optional)</span>
            <input type="time" wire:model="dueTime" class="mt-1 w-full rounded border-gray-300" />
        </label>
    </div>
    <div class="mt-3">
        <button wire:click="save" class="rounded bg-blue-600 px-3 py-1 text-white hover:bg-blue-700">Add chore</button>
    </div>
</div>
```

- [ ] **Step 5: Run tests to confirm they pass**

```bash
php artisan test --filter=ChoreAdHocTest
```

Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add app/Livewire/Chores/AdHocForm.php \
        resources/views/livewire/chores/ad-hoc-form.blade.php \
        tests/Feature/ChoreAdHocTest.php
git commit -m "feat: Livewire Chores\\AdHocForm (adult one-off chore create)"
```

---

## Task 3.15: `Livewire\Chores\Index` component + view + `/chores` route

**Files:**
- Create: `app/Livewire/Chores/Index.php`
- Create: `resources/views/livewire/chores/index.blade.php`
- Modify: `routes/web.php`
- Create: `tests/Feature/ChoresPageTest.php`

- [ ] **Step 1: Write the failing page test**

Create `tests/Feature/ChoresPageTest.php`:

```php
<?php

use App\Events\ChoreCompleted;
use App\Livewire\Chores\Index;
use App\Models\Chore;
use App\Models\Device;
use App\Models\PointsLedgerEntry;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

beforeEach(function () {
    $adult = User::factory()->adult()->create();
    $device = Device::factory()->personal($adult)->create();
    $this->withCookie(config('skynet.device.cookie_name'),
        Crypt::encryptString(json_encode(['device_id' => $device->id])));
    Auth::login($adult);
    $this->adult = $adult;
});

it('renders /chores with overdue chores first', function () {
    $kid = User::factory()->kid()->create();
    Chore::factory()->for($kid, 'assignee')->create(['title' => 'Today', 'due_at' => now()->endOfDay()]);
    Chore::factory()->for($kid, 'assignee')->overdue()->create(['title' => 'Overdue!']);

    $response = $this->get('/chores');
    $response->assertOk()->assertSeeLivewire(Index::class);

    // Overdue section appears before today section.
    $body = $response->getContent();
    expect(strpos($body, 'Overdue!'))->toBeLessThan(strpos($body, 'Today'));
});

it('complete button credits assignee and dispatches ChoreCompleted', function () {
    $kid = User::factory()->kid()->create();
    $chore = Chore::factory()->for($kid, 'assignee')->create(['points' => 6]);
    Event::fake([ChoreCompleted::class]);

    Livewire::test(Index::class)
        ->call('complete', $chore->id)
        ->assertHasNoErrors();

    expect($chore->fresh()->completed_at)->not->toBeNull();
    expect(PointsLedgerEntry::where('user_id', $kid->id)->sum('delta'))->toBe(6);
    Event::assertDispatched(ChoreCompleted::class);
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=ChoresPageTest
```

Expected: FAIL.

- [ ] **Step 3: Implement the component**

Create `app/Livewire/Chores/Index.php`:

```php
<?php

namespace App\Livewire\Chores;

use App\Models\Chore;
use App\Models\User;
use App\Services\ChoreCompletion;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Attributes\On;
use Livewire\Component;

class Index extends Component
{
    public ?int $filterUserId = null; // null = everyone

    #[On('chores:changed')]
    public function refresh(): void {}

    public function complete(int $choreId): void
    {
        $actor = request()->attributes->get('acting_user') ?? auth()->user();
        abort_unless($actor !== null, 403);

        $chore = Chore::findOrFail($choreId);
        try {
            app(ChoreCompletion::class)->complete($chore, $actor);
        } catch (AuthorizationException) {
            abort(403);
        }

        $this->dispatch('chores:changed');
    }

    public function uncomplete(int $choreId): void
    {
        $actor = request()->attributes->get('acting_user') ?? auth()->user();
        abort_unless($actor !== null, 403);

        $chore = Chore::findOrFail($choreId);
        try {
            app(ChoreCompletion::class)->uncomplete($chore, $actor);
        } catch (AuthorizationException) {
            abort(403);
        }

        $this->dispatch('chores:changed');
    }

    public function render()
    {
        $now = now();
        $windowEnd = now()->endOfDay()->addDays((int) config('skynet.chores.generation_window_days', 7) - 1);

        $all = Chore::query()
            ->whereBetween('due_at', [$now->copy()->startOfDay()->subDay(), $windowEnd])
            ->orWhereNull('completed_at')
            ->with('assignee', 'completedBy')
            ->orderBy('due_at')
            ->get();

        $overdue = $all->filter(fn ($c) => $c->isOverdue())->values();
        $upcoming = $all->filter(fn ($c) => ! $c->isOverdue())->groupBy(fn ($c) => $c->due_at->toDateString())->sortKeys();

        return view('livewire.chores.index', [
            'overdue' => $overdue,
            'upcoming' => $upcoming,
            'family' => User::query()->whereIn('role', ['adult', 'kid'])->orderBy('name')->get(),
        ]);
    }
}
```

- [ ] **Step 4: Implement the view**

Create `resources/views/livewire/chores/index.blade.php`:

```blade
<div class="mx-auto max-w-3xl p-4">
    <h1 class="mb-4 text-2xl font-semibold">Chores</h1>

    @auth
        @if(auth()->user()->role->value === 'adult')
            <details class="mb-6">
                <summary class="cursor-pointer text-sm text-blue-600">+ Add a one-off chore</summary>
                <div class="mt-2">
                    <livewire:chores.ad-hoc-form />
                </div>
            </details>
        @endif
    @endauth

    @if($overdue->isNotEmpty())
        <section class="mb-6">
            <h2 class="mb-2 text-sm font-semibold text-red-700">Overdue</h2>
            @foreach($overdue as $c)
                <div class="flex items-center justify-between border-b border-red-100 bg-red-50 py-2 px-3">
                    <div>
                        <div class="font-medium">{{ $c->title }}</div>
                        <div class="text-xs text-red-700">Due {{ $c->due_at->diffForHumans() }} · {{ $c->assignee->name }}</div>
                    </div>
                    <button wire:click="complete({{ $c->id }})" class="rounded bg-green-600 px-3 py-1 text-white">Done</button>
                </div>
            @endforeach
        </section>
    @endif

    @foreach($upcoming as $day => $chores)
        <section class="mb-5">
            <h2 class="mb-1 text-sm font-semibold text-gray-600">
                {{ \Carbon\Carbon::parse($day)->isToday() ? 'Today' : \Carbon\Carbon::parse($day)->format('D M j') }}
            </h2>
            @foreach($chores as $c)
                <div class="flex items-center justify-between border-b border-gray-100 py-2 {{ $c->isCompleted() ? 'opacity-50 line-through' : '' }}">
                    <div>
                        <div class="font-medium">{{ $c->title }}</div>
                        <div class="text-xs text-gray-500">{{ $c->points }}pt · {{ $c->assignee->name }}</div>
                    </div>
                    @if($c->isCompleted())
                        <button wire:click="uncomplete({{ $c->id }})" class="text-xs text-amber-600">Undo</button>
                    @else
                        <button wire:click="complete({{ $c->id }})" class="rounded bg-green-600 px-3 py-1 text-white">Done</button>
                    @endif
                </div>
            @endforeach
        </section>
    @endforeach
</div>
```

- [ ] **Step 5: Add the route**

Modify `routes/web.php`. Inside the middleware group:

```php
use App\Livewire\Chores\Index as ChoresIndex;
use App\Livewire\Chores\Templates as ChoresTemplates;
// ... inside Route::middleware([...])->group(function () {
Route::get('/chores',           ChoresIndex::class)    ->name('chores.index');
Route::get('/chores/templates', ChoresTemplates::class)->name('chores.templates');
```

- [ ] **Step 6: Run tests to confirm they pass**

```bash
php artisan test --filter=Chores
```

Expected: PASS.

- [ ] **Step 7: Commit**

```bash
git add app/Livewire/Chores/Index.php \
        resources/views/livewire/chores/index.blade.php \
        routes/web.php \
        tests/Feature/ChoresPageTest.php
git commit -m "feat: /chores page with overdue-first grouping + complete/uncomplete"
```

---

## Task 3.16: `RedemptionStatus` enum + `rewards` migration, model, factory + `RewardPolicy`

**Files:**
- Create: `app/Enums/RedemptionStatus.php`
- Create: `database/migrations/2026_04_23_000700_create_rewards_table.php`
- Create: `app/Models/Reward.php`
- Create: `database/factories/RewardFactory.php`
- Create: `app/Policies/RewardPolicy.php`
- Modify: `app/Providers/AppServiceProvider.php`
- Create: `tests/Unit/RedemptionStatusEnumTest.php`
- Create: `tests/Feature/RewardCatalogTest.php`
- Create: `tests/Feature/Policies/RewardPolicyTest.php`

This task bundles several small pieces (enum + reward CRUD) since each is tiny and they share tight coupling.

- [ ] **Step 1: Write the failing enum test**

Create `tests/Unit/RedemptionStatusEnumTest.php`:

```php
<?php

use App\Enums\RedemptionStatus;

it('has four cases', function () {
    expect(RedemptionStatus::cases())->toHaveCount(4);
    expect(RedemptionStatus::Requested->value)->toBe('requested');
    expect(RedemptionStatus::Approved->value)->toBe('approved');
    expect(RedemptionStatus::Denied->value)->toBe('denied');
    expect(RedemptionStatus::Fulfilled->value)->toBe('fulfilled');
});
```

- [ ] **Step 2: Write the failing policy test**

Create `tests/Feature/Policies/RewardPolicyTest.php`:

```php
<?php

use App\Models\Reward;
use App\Models\User;
use App\Policies\RewardPolicy;

beforeEach(function () {
    $this->policy = new RewardPolicy();
    $this->adult = User::factory()->adult()->create();
    $this->kid = User::factory()->kid()->create();
});

it('lets anyone view the catalog', function () {
    expect($this->policy->viewAny($this->adult))->toBeTrue()
        ->and($this->policy->viewAny($this->kid))->toBeTrue();
});

it('only adults can CUD rewards', function () {
    $reward = new Reward();
    expect($this->policy->create($this->adult))->toBeTrue()
        ->and($this->policy->create($this->kid))->toBeFalse()
        ->and($this->policy->update($this->adult, $reward))->toBeTrue()
        ->and($this->policy->update($this->kid, $reward))->toBeFalse()
        ->and($this->policy->delete($this->adult, $reward))->toBeTrue()
        ->and($this->policy->delete($this->kid, $reward))->toBeFalse();
});
```

- [ ] **Step 3: Write the failing catalog test**

Create `tests/Feature/RewardCatalogTest.php`:

```php
<?php

use App\Livewire\Rewards\Catalog;
use App\Models\Reward;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;

beforeEach(function () {
    $this->adult = User::factory()->adult()->create();
});

it('adult creates a reward', function () {
    Auth::login($this->adult);
    Livewire::test(Catalog::class)
        ->set('form.title', '30 min screen time')
        ->set('form.description', 'Any device, any game (with parent approval).')
        ->set('form.cost_points', 10)
        ->call('save')
        ->assertHasNoErrors();

    $reward = Reward::latest('id')->first();
    expect($reward->title)->toBe('30 min screen time')
        ->and($reward->cost_points)->toBe(10)
        ->and($reward->active)->toBeTrue();
});

it('kid cannot create a reward', function () {
    $kid = User::factory()->kid()->create();
    app('request')->attributes->set('acting_user', $kid);

    Livewire::test(Catalog::class)
        ->set('form.title', 'Candy')
        ->set('form.cost_points', 1)
        ->call('save')
        ->assertForbidden();
});

it('deactivate hides reward from kid view (active = false)', function () {
    $reward = Reward::factory()->create(['active' => true]);
    Auth::login($this->adult);

    Livewire::test(Catalog::class)->call('deactivate', $reward->id);

    expect($reward->fresh()->active)->toBeFalse();
});
```

- [ ] **Step 4: Run tests to confirm they fail**

```bash
php artisan test --filter="RedemptionStatusEnumTest|RewardPolicyTest|RewardCatalogTest"
```

Expected: FAIL.

- [ ] **Step 5: Create the enum**

Create `app/Enums/RedemptionStatus.php`:

```php
<?php

namespace App\Enums;

enum RedemptionStatus: string
{
    case Requested = 'requested';
    case Approved = 'approved';
    case Denied = 'denied';
    case Fulfilled = 'fulfilled';
}
```

- [ ] **Step 6: Write the rewards migration**

Create `database/migrations/2026_04_23_000700_create_rewards_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('rewards', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120);
            $table->string('description', 500)->nullable();
            $table->integer('cost_points');
            $table->boolean('active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rewards');
    }
};
```

- [ ] **Step 7: Write the model + factory**

Create `app/Models/Reward.php`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Reward extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'description', 'cost_points', 'active'];

    protected function casts(): array
    {
        return [
            'cost_points' => 'integer',
            'active' => 'bool',
        ];
    }
}
```

Create `database/factories/RewardFactory.php`:

```php
<?php

namespace Database\Factories;

use App\Models\Reward;
use Illuminate\Database\Eloquent\Factories\Factory;

class RewardFactory extends Factory
{
    protected $model = Reward::class;

    public function definition(): array
    {
        return [
            'title' => fake()->randomElement(['30 min screen time', 'Movie night pick', 'Ice cream', 'Stay up 30 min late', 'New book']),
            'description' => null,
            'cost_points' => fake()->randomElement([5, 10, 20, 50]),
            'active' => true,
        ];
    }
}
```

- [ ] **Step 8: Implement `RewardPolicy`**

Create `app/Policies/RewardPolicy.php`:

```php
<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Reward;
use App\Models\User;

class RewardPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::Adult;
    }

    public function update(User $user, Reward $reward): bool
    {
        return $user->role === UserRole::Adult;
    }

    public function delete(User $user, Reward $reward): bool
    {
        return $user->role === UserRole::Adult;
    }
}
```

- [ ] **Step 9: Register the policy**

Modify `app/Providers/AppServiceProvider.php` `boot()`:

```php
\Illuminate\Support\Facades\Gate::policy(\App\Models\Reward::class, \App\Policies\RewardPolicy::class);
```

(Add after the existing `Gate::policy` calls.)

- [ ] **Step 10: Implement `Livewire\Rewards\Catalog` (stub form + list; full functionality lands here)**

Create `app/Livewire/Rewards/Catalog.php`:

```php
<?php

namespace App\Livewire\Rewards;

use App\Models\Reward;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class Catalog extends Component
{
    public array $form = [
        'id' => null, 'title' => '', 'description' => '', 'cost_points' => 10,
    ];

    public function edit(int $rewardId): void
    {
        $r = Reward::findOrFail($rewardId);
        $this->form = [
            'id' => $r->id,
            'title' => $r->title,
            'description' => $r->description ?? '',
            'cost_points' => $r->cost_points,
        ];
    }

    public function resetForm(): void
    {
        $this->form = ['id' => null, 'title' => '', 'description' => '', 'cost_points' => 10];
    }

    public function save(): void
    {
        $actor = request()->attributes->get('acting_user') ?? auth()->user();
        abort_unless($actor !== null, 403);
        abort_unless(Gate::forUser($actor)->allows('create', Reward::class), 403);

        $this->validate([
            'form.title' => ['required', 'string', 'max:120'],
            'form.cost_points' => ['required', 'integer', 'min:1'],
        ]);

        $data = [
            'title' => $this->form['title'],
            'description' => $this->form['description'] !== '' ? $this->form['description'] : null,
            'cost_points' => (int) $this->form['cost_points'],
        ];

        if ($this->form['id']) {
            Reward::findOrFail($this->form['id'])->update($data);
        } else {
            Reward::create($data + ['active' => true]);
        }

        $this->resetForm();
        $this->dispatch('rewards:catalog-changed');
    }

    public function deactivate(int $rewardId): void
    {
        $actor = request()->attributes->get('acting_user') ?? auth()->user();
        $reward = Reward::findOrFail($rewardId);
        abort_unless(Gate::forUser($actor)->allows('delete', $reward), 403);

        $reward->update(['active' => false]);
        $this->dispatch('rewards:catalog-changed');
    }

    public function render()
    {
        // Redemption request UI (the "Request" button on active rewards) is added in Task 3.19 once the redemptions table exists.
        return view('livewire.rewards.catalog', [
            'rewards' => Reward::orderByDesc('active')->orderBy('title')->get(),
        ]);
    }
}
```

- [ ] **Step 11: Create the catalog view (stub without request-button)**

Create `resources/views/livewire/rewards/catalog.blade.php`:

```blade
<div class="mx-auto max-w-3xl p-4">
    <h1 class="mb-4 text-2xl font-semibold">Rewards</h1>

    @auth
        @if(auth()->user()->role->value === 'adult')
            <div class="mb-6 rounded border border-gray-200 bg-white p-4">
                <h2 class="mb-2 text-sm font-semibold">{{ $form['id'] ? 'Edit reward' : 'New reward' }}</h2>
                <div class="grid grid-cols-2 gap-3">
                    <label class="block col-span-2">
                        <span class="text-sm">Title</span>
                        <input wire:model="form.title" class="mt-1 w-full rounded border-gray-300" />
                        @error('form.title') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
                    </label>
                    <label class="block col-span-2">
                        <span class="text-sm">Description</span>
                        <textarea wire:model="form.description" rows="2" class="mt-1 w-full rounded border-gray-300"></textarea>
                    </label>
                    <label class="block">
                        <span class="text-sm">Cost (points)</span>
                        <input type="number" wire:model="form.cost_points" class="mt-1 w-full rounded border-gray-300" />
                    </label>
                </div>
                <div class="mt-3 flex gap-2">
                    <button wire:click="save" class="rounded bg-blue-600 px-3 py-1 text-white">{{ $form['id'] ? 'Update' : 'Create' }}</button>
                    @if($form['id']) <button wire:click="resetForm" class="rounded border border-gray-300 px-3 py-1">Cancel</button> @endif
                </div>
            </div>
        @endif
    @endauth

    <section>
        <h2 class="mb-2 text-lg font-semibold">Catalog</h2>
        @forelse($rewards as $r)
            <div class="flex items-center justify-between border-b border-gray-100 py-2 {{ $r->active ? '' : 'opacity-50' }}">
                <div>
                    <div class="font-medium">{{ $r->title }} <span class="text-sm text-gray-500">({{ $r->cost_points }}pt)</span></div>
                    @if($r->description) <div class="text-xs text-gray-500">{{ $r->description }}</div> @endif
                </div>
                @auth
                    @if(auth()->user()->role->value === 'adult')
                        <div class="flex gap-2">
                            <button wire:click="edit({{ $r->id }})" class="text-sm text-blue-600">Edit</button>
                            @if($r->active)
                                <button wire:click="deactivate({{ $r->id }})" class="text-sm text-red-600">Deactivate</button>
                            @endif
                        </div>
                    @endif
                @endauth
            </div>
        @empty
            <p class="py-4 text-sm text-gray-500">No rewards yet.</p>
        @endforelse
    </section>
</div>
```

> The "Request" button for kids is deliberately omitted here. It depends on the `reward_redemptions` table and `KioskPinGate`, both of which land in Task 3.17 and 3.18. This task ships the adult catalog surface only.

- [ ] **Step 12: Run tests to confirm they pass**

```bash
php artisan test --filter="RedemptionStatusEnumTest|RewardPolicyTest|RewardCatalogTest"
```

Expected: PASS.

- [ ] **Step 13: Commit**

```bash
git add app/Enums/RedemptionStatus.php \
        database/migrations/2026_04_23_000700_create_rewards_table.php \
        app/Models/Reward.php \
        database/factories/RewardFactory.php \
        app/Policies/RewardPolicy.php \
        app/Providers/AppServiceProvider.php \
        app/Livewire/Rewards/Catalog.php \
        resources/views/livewire/rewards/catalog.blade.php \
        tests/Unit/RedemptionStatusEnumTest.php \
        tests/Feature/Policies/RewardPolicyTest.php \
        tests/Feature/RewardCatalogTest.php
git commit -m "feat: rewards catalog (enum, migration, model, policy, adult CRUD Livewire)"
```

---

## Task 3.17: `reward_redemptions` migration, model, factory + `RedemptionPolicy`

**Files:**
- Create: `database/migrations/2026_04_23_000800_create_reward_redemptions_table.php`
- Create: `app/Models/RewardRedemption.php`
- Create: `database/factories/RewardRedemptionFactory.php`
- Create: `app/Policies/RedemptionPolicy.php`
- Modify: `app/Providers/AppServiceProvider.php`
- Create: `tests/Feature/Policies/RedemptionPolicyTest.php`

- [ ] **Step 1: Write the failing policy test**

Create `tests/Feature/Policies/RedemptionPolicyTest.php`:

```php
<?php

use App\Models\Reward;
use App\Models\RewardRedemption;
use App\Models\User;
use App\Policies\RedemptionPolicy;
use App\Services\SettingsService;

beforeEach(function () {
    $this->policy = new RedemptionPolicy(app(SettingsService::class));
    $this->settings = app(SettingsService::class);
    $this->adult = User::factory()->adult()->create();
    $this->kid = User::factory()->kid()->create();
});

it('lets a kid request when setting is on and request is for self', function () {
    $this->settings->set('chores.kids_can_request_rewards', true);
    $reward = Reward::factory()->create();
    expect($this->policy->request($this->kid, $reward, $this->kid))->toBeTrue();
});

it('denies a kid request when setting is off', function () {
    $this->settings->set('chores.kids_can_request_rewards', false);
    $reward = Reward::factory()->create();
    expect($this->policy->request($this->kid, $reward, $this->kid))->toBeFalse();
});

it('denies a kid requesting for another kid', function () {
    $this->settings->set('chores.kids_can_request_rewards', true);
    $reward = Reward::factory()->create();
    $other = User::factory()->kid()->create();
    expect($this->policy->request($this->kid, $reward, $other))->toBeFalse();
});

it('adults can request for anyone', function () {
    $reward = Reward::factory()->create();
    expect($this->policy->request($this->adult, $reward, $this->kid))->toBeTrue();
});

it('only adults decide or fulfill', function () {
    $reward = Reward::factory()->create();
    $redemption = RewardRedemption::factory()->for($this->kid)->for($reward)->create();

    expect($this->policy->decide($this->adult, $redemption))->toBeTrue()
        ->and($this->policy->decide($this->kid, $redemption))->toBeFalse()
        ->and($this->policy->fulfill($this->adult, $redemption))->toBeTrue()
        ->and($this->policy->fulfill($this->kid, $redemption))->toBeFalse();
});

it('kid viewOwn but not viewAll', function () {
    $reward = Reward::factory()->create();
    $ownR = RewardRedemption::factory()->for($this->kid)->for($reward)->create();
    $otherR = RewardRedemption::factory()->for(User::factory()->kid()->create())->for($reward)->create();

    expect($this->policy->view($this->kid, $ownR))->toBeTrue()
        ->and($this->policy->view($this->kid, $otherR))->toBeFalse()
        ->and($this->policy->view($this->adult, $otherR))->toBeTrue();
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=RedemptionPolicyTest
```

Expected: FAIL.

- [ ] **Step 3: Write the migration**

Create `database/migrations/2026_04_23_000800_create_reward_redemptions_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('reward_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reward_id')->constrained('rewards')->cascadeOnDelete();
            $table->string('status')->index();
            $table->timestamp('requested_at');
            $table->timestamp('decided_at')->nullable();
            $table->foreignId('decided_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reward_redemptions');
    }
};
```

- [ ] **Step 4: Write the model + factory**

Create `app/Models/RewardRedemption.php`:

```php
<?php

namespace App\Models;

use App\Enums\RedemptionStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RewardRedemption extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'reward_id', 'status',
        'requested_at', 'decided_at', 'decided_by_user_id',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'status' => RedemptionStatus::class,
            'requested_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function reward(): BelongsTo { return $this->belongsTo(Reward::class); }
    public function decidedBy(): BelongsTo { return $this->belongsTo(User::class, 'decided_by_user_id'); }
}
```

Create `database/factories/RewardRedemptionFactory.php`:

```php
<?php

namespace Database\Factories;

use App\Enums\RedemptionStatus;
use App\Models\Reward;
use App\Models\RewardRedemption;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class RewardRedemptionFactory extends Factory
{
    protected $model = RewardRedemption::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->kid(),
            'reward_id' => Reward::factory(),
            'status' => RedemptionStatus::Requested->value,
            'requested_at' => now(),
            'decided_at' => null,
            'decided_by_user_id' => null,
            'note' => null,
        ];
    }

    public function approved(?User $by = null): static
    {
        return $this->state(fn () => [
            'status' => RedemptionStatus::Approved->value,
            'decided_at' => now(),
            'decided_by_user_id' => $by?->id ?? User::factory()->adult(),
        ]);
    }

    public function fulfilled(?User $by = null): static
    {
        return $this->state(fn () => [
            'status' => RedemptionStatus::Fulfilled->value,
            'decided_at' => now(),
            'decided_by_user_id' => $by?->id ?? User::factory()->adult(),
        ]);
    }
}
```

- [ ] **Step 5: Implement `RedemptionPolicy`**

Create `app/Policies/RedemptionPolicy.php`:

```php
<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Reward;
use App\Models\RewardRedemption;
use App\Models\User;
use App\Services\SettingsService;

class RedemptionPolicy
{
    public function __construct(private SettingsService $settings) {}

    public function request(User $actor, Reward $reward, User $target): bool
    {
        if ($actor->role === UserRole::Adult) {
            return true;
        }
        if ($actor->role === UserRole::Kid) {
            $selfOnly = $actor->id === $target->id;
            $allowed = (bool) $this->settings->get('chores.kids_can_request_rewards', true);
            return $selfOnly && $allowed;
        }
        return false;
    }

    public function view(User $user, RewardRedemption $redemption): bool
    {
        if ($user->role === UserRole::Adult) {
            return true;
        }
        if ($user->role === UserRole::Kid) {
            return $redemption->user_id === $user->id;
        }
        return false;
    }

    public function decide(User $user, RewardRedemption $redemption): bool
    {
        return $user->role === UserRole::Adult;
    }

    public function fulfill(User $user, RewardRedemption $redemption): bool
    {
        return $user->role === UserRole::Adult;
    }
}
```

- [ ] **Step 6: Register the policy + the `request-reward` named gate**

Modify `app/Providers/AppServiceProvider.php` `boot()`:

```php
\Illuminate\Support\Facades\Gate::policy(\App\Models\RewardRedemption::class, \App\Policies\RedemptionPolicy::class);

// Named gate for the multi-model request ability (actor + reward + target-user).
\Illuminate\Support\Facades\Gate::define('request-reward', function (\App\Models\User $actor, \App\Models\Reward $reward, \App\Models\User $target) {
    return (new \App\Policies\RedemptionPolicy(app(\App\Services\SettingsService::class)))->request($actor, $reward, $target);
});
```

The named gate is used by `Livewire\Rewards\Catalog::request()` in Task 3.19 — that task calls `Gate::forUser($actor)->allows('request-reward', [$reward, $actor])`.

- [ ] **Step 7: Run tests to confirm they pass**

```bash
php artisan test --filter=RedemptionPolicyTest
```

Expected: PASS.

- [ ] **Step 8: Commit**

```bash
git add database/migrations/2026_04_23_000800_create_reward_redemptions_table.php \
        app/Models/RewardRedemption.php \
        database/factories/RewardRedemptionFactory.php \
        app/Policies/RedemptionPolicy.php \
        app/Providers/AppServiceProvider.php \
        tests/Feature/Policies/RedemptionPolicyTest.php
git commit -m "feat: reward_redemptions table + RedemptionPolicy (self-only request, adult-only decide)"
```

---

## Task 3.18: `KioskPinGate` helper + `PinRequiredException`

**Files:**
- Create: `app/Exceptions/PinRequiredException.php`
- Create: `app/Services/KioskPinGate.php`
- Modify: `app/Services/KioskSession.php` — add `markPinVerified()` + `hasRecentPinVerification()` (reverify window)
- Create: `tests/Feature/KioskPinGateTest.php`

The gate is a tiny service that throws `PinRequiredException` when the acting kid on a kiosk needs to present a PIN before the current sensitive action proceeds. It consults settings, kid's PIN presence, and a short "recently verified" window stored in the kiosk session.

- [ ] **Step 1: Write the failing gate test**

Create `tests/Feature/KioskPinGateTest.php`:

```php
<?php

use App\Enums\DeviceKind;
use App\Exceptions\PinRequiredException;
use App\Models\Device;
use App\Models\User;
use App\Services\KioskPinGate;
use App\Services\KioskSession;
use App\Services\SettingsService;

beforeEach(function () {
    $this->gate = app(KioskPinGate::class);
    $this->session = app(KioskSession::class);
    $this->settings = app(SettingsService::class);
});

it('no-ops on a non-kiosk device', function () {
    $kid = User::factory()->kid(pin: '1234')->create();
    $adult = User::factory()->adult()->create();
    $device = Device::factory()->personal($adult)->create();
    $this->settings->set('kiosk.require_pin_for_sensitive_actions', true);

    app('request')->attributes->set('skynet_device', $device);
    app('request')->attributes->set('acting_user', $kid);

    // Expect no exception.
    $this->gate->ensure('reward.request');
    expect(true)->toBeTrue();
});

it('no-ops for an adult actor even on a kiosk', function () {
    $adult = User::factory()->adult()->create();
    $device = Device::factory()->kiosk($adult)->create();
    $this->settings->set('kiosk.require_pin_for_sensitive_actions', true);

    app('request')->attributes->set('skynet_device', $device);
    app('request')->attributes->set('acting_user', $adult);

    $this->gate->ensure('event.create');
    expect(true)->toBeTrue();
});

it('no-ops when the setting is disabled', function () {
    $kid = User::factory()->kid(pin: '1234')->create();
    $adult = User::factory()->adult()->create();
    $device = Device::factory()->kiosk($adult)->create();

    $this->settings->set('kiosk.require_pin_for_sensitive_actions', false);

    app('request')->attributes->set('skynet_device', $device);
    app('request')->attributes->set('acting_user', $kid);

    $this->gate->ensure('reward.request');
    expect(true)->toBeTrue();
});

it('no-ops when the kid has no PIN set', function () {
    $kid = User::factory()->kid(pin: null)->create();
    $adult = User::factory()->adult()->create();
    $device = Device::factory()->kiosk($adult)->create();
    $this->settings->set('kiosk.require_pin_for_sensitive_actions', true);

    app('request')->attributes->set('skynet_device', $device);
    app('request')->attributes->set('acting_user', $kid);

    $this->gate->ensure('reward.request');
    expect(true)->toBeTrue();
});

it('throws PinRequiredException for a gated kid-on-kiosk action', function () {
    $kid = User::factory()->kid(pin: '1234')->create();
    $adult = User::factory()->adult()->create();
    $device = Device::factory()->kiosk($adult)->create();
    $this->settings->set('kiosk.require_pin_for_sensitive_actions', true);

    app('request')->attributes->set('skynet_device', $device);
    app('request')->attributes->set('acting_user', $kid);

    expect(fn () => $this->gate->ensure('reward.request'))->toThrow(PinRequiredException::class);
});

it('honors the 30s re-verify window after a successful PIN', function () {
    $kid = User::factory()->kid(pin: '1234')->create();
    $adult = User::factory()->adult()->create();
    $device = Device::factory()->kiosk($adult)->create();
    $this->settings->set('kiosk.require_pin_for_sensitive_actions', true);

    app('request')->attributes->set('skynet_device', $device);
    app('request')->attributes->set('acting_user', $kid);

    $this->session->markPinVerified($kid->id);

    $this->gate->ensure('reward.request');
    expect(true)->toBeTrue(); // no throw within window

    // Past the reverify window.
    \Carbon\Carbon::setTestNow(now()->addSeconds(31));
    expect(fn () => $this->gate->ensure('reward.request'))->toThrow(PinRequiredException::class);
    \Carbon\Carbon::setTestNow();
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=KioskPinGateTest
```

Expected: FAIL.

- [ ] **Step 3: Create the exception**

Create `app/Exceptions/PinRequiredException.php`:

```php
<?php

namespace App\Exceptions;

class PinRequiredException extends \RuntimeException
{
    public function __construct(public readonly string $actionKey, string $message = 'PIN required')
    {
        parent::__construct($message);
    }
}
```

- [ ] **Step 4: Extend `KioskSession` with PIN verification tracking**

Modify `app/Services/KioskSession.php`. Add two new private keys + two methods. Replace the existing file content with:

```php
<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;

class KioskSession
{
    private const SESSION_KEY_USER = 'skynet.kiosk.acting_user_id';
    private const SESSION_KEY_TIME = 'skynet.kiosk.acting_set_at';
    private const SESSION_KEY_PIN_USER = 'skynet.kiosk.pin_verified_user_id';
    private const SESSION_KEY_PIN_TIME = 'skynet.kiosk.pin_verified_at';

    public function __construct(private SettingsService $settings) {}

    public function actingUser(): ?User
    {
        $userId = session()->get(self::SESSION_KEY_USER);
        $setAt  = session()->get(self::SESSION_KEY_TIME);

        if ($userId === null || $setAt === null) {
            return null;
        }

        if ($this->isExpired($setAt)) {
            $this->clear();
            return null;
        }

        $user = User::find($userId);
        if ($user === null || ! $user->role->isHuman()) {
            $this->clear();
            return null;
        }

        return $user;
    }

    public function setActing(int $userId): void
    {
        session()->put(self::SESSION_KEY_USER, $userId);
        session()->put(self::SESSION_KEY_TIME, now()->timestamp);
    }

    public function touch(): void
    {
        if (session()->has(self::SESSION_KEY_USER)) {
            session()->put(self::SESSION_KEY_TIME, now()->timestamp);
        }
    }

    public function clear(): void
    {
        session()->forget([
            self::SESSION_KEY_USER, self::SESSION_KEY_TIME,
            self::SESSION_KEY_PIN_USER, self::SESSION_KEY_PIN_TIME,
        ]);
    }

    public function markPinVerified(int $userId): void
    {
        session()->put(self::SESSION_KEY_PIN_USER, $userId);
        session()->put(self::SESSION_KEY_PIN_TIME, now()->timestamp);
    }

    public function hasRecentPinVerification(int $userId): bool
    {
        $vUser = session()->get(self::SESSION_KEY_PIN_USER);
        $vAt = session()->get(self::SESSION_KEY_PIN_TIME);

        if ($vUser !== $userId || $vAt === null) {
            return false;
        }

        $window = (int) config('skynet.kiosk.pin_reverify_seconds', 30);
        return (now()->timestamp - (int) $vAt) <= $window;
    }

    private function isExpired(int $setAtTs): bool
    {
        $timeoutSeconds = (int) $this->settings->get(
            'kiosk.acting_user_idle_timeout_seconds',
            config('skynet.kiosk.acting_user_idle_timeout_seconds', 300),
        );

        return now()->timestamp - $setAtTs > $timeoutSeconds;
    }
}
```

- [ ] **Step 5: Implement the gate**

Create `app/Services/KioskPinGate.php`:

```php
<?php

namespace App\Services;

use App\Enums\DeviceKind;
use App\Enums\UserRole;
use App\Exceptions\PinRequiredException;
use App\Models\Device;

class KioskPinGate
{
    public function __construct(
        private KioskSession $session,
        private SettingsService $settings,
    ) {}

    public function ensure(string $actionKey): void
    {
        $request = request();

        /** @var Device|null $device */
        $device = $request->attributes->get('skynet_device');
        if (! $device instanceof Device || $device->kind !== DeviceKind::Kiosk) {
            return;
        }

        $actor = $request->attributes->get('acting_user');
        if ($actor === null || $actor->role !== UserRole::Kid) {
            return;
        }

        if (! (bool) $this->settings->get('kiosk.require_pin_for_sensitive_actions', true)) {
            return;
        }

        if ($actor->pin === null) {
            return;
        }

        if ($this->session->hasRecentPinVerification($actor->id)) {
            return;
        }

        throw new PinRequiredException($actionKey);
    }
}
```

- [ ] **Step 6: Run tests to confirm they pass**

```bash
php artisan test --filter=KioskPinGateTest
```

Expected: PASS.

- [ ] **Step 7: Commit**

```bash
git add app/Exceptions/PinRequiredException.php \
        app/Services/KioskPinGate.php \
        app/Services/KioskSession.php \
        tests/Feature/KioskPinGateTest.php
git commit -m "feat: KioskPinGate + 30s reverify window for sensitive kid-on-kiosk actions"
```

---

## Task 3.19: Reward "Request" flow on `Catalog`

**Files:**
- Modify: `app/Livewire/Rewards/Catalog.php` — add `request($rewardId)` method
- Modify: `resources/views/livewire/rewards/catalog.blade.php` — render Request button + balance
- Create: `tests/Feature/RewardRedemptionRequestTest.php`

- [ ] **Step 1: Write the failing request test**

Create `tests/Feature/RewardRedemptionRequestTest.php`:

```php
<?php

use App\Enums\RedemptionStatus;
use App\Events\RewardRequested;
use App\Livewire\Rewards\Catalog;
use App\Models\PointsLedgerEntry;
use App\Models\Reward;
use App\Models\RewardRedemption;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

beforeEach(function () {
    $this->kid = User::factory()->kid(pin: '1234')->create();
    $this->reward = Reward::factory()->create(['cost_points' => 10, 'active' => true]);
});

it('creates a requested redemption and dispatches RewardRequested', function () {
    // Kid has 15 points.
    PointsLedgerEntry::factory()->credit(15)->create(['user_id' => $this->kid->id]);
    Auth::loginUsingId($this->kid->id); // pretending kid is on personal (no PIN gating in that case)
    Event::fake([RewardRequested::class]);

    Livewire::test(Catalog::class)
        ->call('request', $this->reward->id)
        ->assertHasNoErrors();

    $r = RewardRedemption::latest('id')->first();
    expect($r->user_id)->toBe($this->kid->id)
        ->and($r->reward_id)->toBe($this->reward->id)
        ->and($r->status)->toBe(RedemptionStatus::Requested);

    Event::assertDispatched(RewardRequested::class, fn ($e) => $e->redemptionId === $r->id);
});

it('rejects when available balance is insufficient', function () {
    // Kid has 4 points; reward costs 10.
    PointsLedgerEntry::factory()->credit(4)->create(['user_id' => $this->kid->id]);
    Auth::loginUsingId($this->kid->id);

    Livewire::test(Catalog::class)
        ->call('request', $this->reward->id)
        ->assertHasErrors('request');
});

it('reserved points block double-spending', function () {
    // Kid has 15 points; requests reward1 (10) — reserves 10; tries reward2 (10) — must fail.
    PointsLedgerEntry::factory()->credit(15)->create(['user_id' => $this->kid->id]);
    Auth::loginUsingId($this->kid->id);
    $reward2 = Reward::factory()->create(['cost_points' => 10, 'active' => true]);

    Livewire::test(Catalog::class)->call('request', $this->reward->id)->assertHasNoErrors();
    Livewire::test(Catalog::class)->call('request', $reward2->id)->assertHasErrors('request');
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=RewardRedemptionRequestTest
```

Expected: FAIL — `request` method doesn't exist.

- [ ] **Step 3: Extend `Catalog` with the `request` method**

Modify `app/Livewire/Rewards/Catalog.php`. Add the following method (and `use` statements):

```php
use App\Events\RewardRequested;
use App\Exceptions\PinRequiredException;
use App\Models\RewardRedemption;
use App\Services\KioskPinGate;
use App\Services\PointsLedger;
```

And inside the class, add this method (the `request-reward` named gate was already registered in Task 3.17):

```php
public function request(int $rewardId): void
{
    $actor = request()->attributes->get('acting_user') ?? auth()->user();
    abort_unless($actor !== null, 403);

    $reward = \App\Models\Reward::findOrFail($rewardId);
    abort_unless(
        \Illuminate\Support\Facades\Gate::forUser($actor)->allows('request-reward', [$reward, $actor]),
        403
    );

    try {
        app(KioskPinGate::class)->ensure('reward.request');
    } catch (PinRequiredException) {
        $this->dispatch('kiosk:pin-required', action: 'reward.request', redirect: null);
        return;
    }

    if (! $reward->active) {
        $this->addError('request', 'This reward is not available.');
        return;
    }

    $ledger = app(PointsLedger::class);
    if ($ledger->available($actor) < $reward->cost_points) {
        $this->addError('request', 'Not enough points available to request this reward.');
        return;
    }

    $redemption = RewardRedemption::create([
        'user_id' => $actor->id,
        'reward_id' => $reward->id,
        'status' => \App\Enums\RedemptionStatus::Requested->value,
        'requested_at' => now(),
    ]);

    RewardRequested::dispatch($redemption->id, $actor->id, $reward->id);

    $this->dispatch('rewards:request-submitted');
}
```

- [ ] **Step 4: Update the catalog view to show Request button + balance**

Modify `resources/views/livewire/rewards/catalog.blade.php`. Inside the `@forelse($rewards as $r)` loop, before the adult buttons, add for a non-adult:

```blade
@if(! auth()->user() || auth()->user()->role->value !== 'adult')
    @php
        $actor = request()->attributes->get('acting_user') ?? auth()->user();
        $available = $actor ? app(\App\Services\PointsLedger::class)->available($actor) : 0;
    @endphp
    <div class="flex items-center gap-3">
        <span class="text-sm text-gray-500">Balance: {{ $available }}</span>
        <button
            wire:click="request({{ $r->id }})"
            class="rounded bg-purple-600 px-3 py-1 text-white disabled:opacity-50"
            @disabled(! $r->active || $available < $r->cost_points)
        >Request</button>
    </div>
@endif
@error('request') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
```

- [ ] **Step 5: Run tests to confirm they pass**

```bash
php artisan test --filter=RewardRedemptionRequestTest
```

Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add app/Livewire/Rewards/Catalog.php \
        resources/views/livewire/rewards/catalog.blade.php \
        tests/Feature/RewardRedemptionRequestTest.php
git commit -m "feat: Catalog.request() creates pending redemption with balance guard"
```

---

## Task 3.20: `Livewire\Rewards\Approvals` + `/rewards/approvals` route + race test

**Files:**
- Create: `app/Livewire/Rewards/Approvals.php`
- Create: `resources/views/livewire/rewards/approvals.blade.php`
- Modify: `routes/web.php`
- Create: `tests/Feature/RewardApprovalRaceTest.php`

- [ ] **Step 1: Write the failing approvals test**

Create `tests/Feature/RewardApprovalRaceTest.php`:

```php
<?php

use App\Enums\LedgerReason;
use App\Enums\RedemptionStatus;
use App\Events\RewardDecided;
use App\Events\RewardFulfilled;
use App\Livewire\Rewards\Approvals;
use App\Models\PointsLedgerEntry;
use App\Models\Reward;
use App\Models\RewardRedemption;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

beforeEach(function () {
    $this->adult = User::factory()->adult()->create();
    $this->kid = User::factory()->kid()->create();
    Auth::login($this->adult);
});

it('approve writes a ledger debit and dispatches RewardDecided', function () {
    PointsLedgerEntry::factory()->credit(20)->create(['user_id' => $this->kid->id]);
    $reward = Reward::factory()->create(['cost_points' => 10]);
    $r = RewardRedemption::factory()->for($this->kid)->for($reward)->create();

    Event::fake([RewardDecided::class]);

    Livewire::test(Approvals::class)
        ->call('approve', $r->id)
        ->assertHasNoErrors();

    expect($r->fresh()->status)->toBe(RedemptionStatus::Approved);

    $debit = PointsLedgerEntry::where('user_id', $this->kid->id)->where('reason', LedgerReason::RewardRedeemed->value)->first();
    expect($debit->delta)->toBe(-10)
        ->and($debit->reference_id)->toBe($r->id);

    Event::assertDispatched(RewardDecided::class, fn ($e) =>
        $e->redemptionId === $r->id && $e->decision === 'approved'
    );
});

it('deny does NOT write a ledger row and flips status only', function () {
    $reward = Reward::factory()->create(['cost_points' => 10]);
    $r = RewardRedemption::factory()->for($this->kid)->for($reward)->create();

    Event::fake([RewardDecided::class]);

    Livewire::test(Approvals::class)->call('deny', $r->id)->assertHasNoErrors();

    expect($r->fresh()->status)->toBe(RedemptionStatus::Denied);
    expect(PointsLedgerEntry::count())->toBe(0);
    Event::assertDispatched(RewardDecided::class, fn ($e) => $e->decision === 'denied');
});

it('approve & fulfill flips to fulfilled and dispatches both RewardDecided and RewardFulfilled', function () {
    PointsLedgerEntry::factory()->credit(20)->create(['user_id' => $this->kid->id]);
    $reward = Reward::factory()->create(['cost_points' => 10]);
    $r = RewardRedemption::factory()->for($this->kid)->for($reward)->create();

    Event::fake([RewardDecided::class, RewardFulfilled::class]);

    Livewire::test(Approvals::class)->call('approveAndFulfill', $r->id)->assertHasNoErrors();

    expect($r->fresh()->status)->toBe(RedemptionStatus::Fulfilled);
    Event::assertDispatched(RewardDecided::class);
    Event::assertDispatched(RewardFulfilled::class);
});

it('race: second approve fails cleanly when balance dropped', function () {
    PointsLedgerEntry::factory()->credit(10)->create(['user_id' => $this->kid->id]);
    $reward = Reward::factory()->create(['cost_points' => 10]);
    $r1 = RewardRedemption::factory()->for($this->kid)->for($reward)->create();
    $r2 = RewardRedemption::factory()->for($this->kid)->for($reward)->create();

    Livewire::test(Approvals::class)->call('approve', $r1->id)->assertHasNoErrors();
    // Balance is now 0; second approve must fail with a validation error.
    Livewire::test(Approvals::class)
        ->call('approve', $r2->id)
        ->assertHasErrors('approve');

    expect($r2->fresh()->status)->toBe(RedemptionStatus::Requested);
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=RewardApprovalRaceTest
```

Expected: FAIL.

- [ ] **Step 3: Implement the component**

Create `app/Livewire/Rewards/Approvals.php`:

```php
<?php

namespace App\Livewire\Rewards;

use App\Enums\LedgerReason;
use App\Enums\RedemptionStatus;
use App\Events\RewardDecided;
use App\Events\RewardFulfilled;
use App\Models\RewardRedemption;
use App\Services\PointsLedger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
use Livewire\Component;

class Approvals extends Component
{
    #[On('rewards:request-submitted')]
    public function refresh(): void {}

    public function approve(int $redemptionId): void
    {
        $actor = request()->attributes->get('acting_user') ?? auth()->user();
        abort_unless($actor !== null, 403);

        $r = RewardRedemption::with('reward', 'user')->findOrFail($redemptionId);
        abort_unless(Gate::forUser($actor)->allows('decide', $r), 403);

        if ($r->status !== RedemptionStatus::Requested) {
            $this->addError('approve', 'This redemption has already been decided.');
            return;
        }

        $ledger = app(PointsLedger::class);

        try {
            DB::transaction(function () use ($r, $actor, $ledger) {
                // Re-check available. Reserved is computed excluding this redemption (we're about to leave "requested" state).
                // Concretely: available >= cost means balance - (reserved excluding self) >= cost.
                // Since `reserved` sums all `requested` rows including self, we add cost back before the comparison.
                $available = $ledger->balance($r->user) - ($ledger->reserved($r->user) - $r->reward->cost_points);
                if ($available < $r->reward->cost_points) {
                    throw new \RuntimeException('Balance changed.');
                }

                $r->update([
                    'status' => RedemptionStatus::Approved->value,
                    'decided_at' => now(),
                    'decided_by_user_id' => $actor->id,
                ]);
                $ledger->debit($r->user, $r->reward->cost_points, LedgerReason::RewardRedeemed, $r->id);
            });
        } catch (\RuntimeException $e) {
            $this->addError('approve', 'Balance changed — can no longer afford this. Deny instead.');
            return;
        }

        RewardDecided::dispatch($r->id, 'approved', $actor->id);
    }

    public function deny(int $redemptionId): void
    {
        $actor = request()->attributes->get('acting_user') ?? auth()->user();
        abort_unless($actor !== null, 403);

        $r = RewardRedemption::findOrFail($redemptionId);
        abort_unless(Gate::forUser($actor)->allows('decide', $r), 403);

        if ($r->status !== RedemptionStatus::Requested) {
            return;
        }

        $r->update([
            'status' => RedemptionStatus::Denied->value,
            'decided_at' => now(),
            'decided_by_user_id' => $actor->id,
        ]);

        RewardDecided::dispatch($r->id, 'denied', $actor->id);
    }

    public function approveAndFulfill(int $redemptionId): void
    {
        $this->approve($redemptionId);

        $r = RewardRedemption::find($redemptionId);
        if (! $r || $r->status !== RedemptionStatus::Approved) {
            return;
        }

        $actor = request()->attributes->get('acting_user') ?? auth()->user();
        $r->update(['status' => RedemptionStatus::Fulfilled->value]);
        RewardFulfilled::dispatch($r->id, $r->user_id, $actor->id);
    }

    public function render()
    {
        return view('livewire.rewards.approvals', [
            'pending' => RewardRedemption::with('user', 'reward')
                ->where('status', RedemptionStatus::Requested->value)
                ->orderByDesc('requested_at')
                ->get(),
        ]);
    }
}
```

- [ ] **Step 4: Implement the view**

Create `resources/views/livewire/rewards/approvals.blade.php`:

```blade
<div class="mx-auto max-w-3xl p-4">
    <h1 class="mb-4 text-2xl font-semibold">Reward approvals</h1>

    @error('approve') <div class="mb-3 rounded bg-amber-50 px-3 py-2 text-sm text-amber-700">{{ $message }}</div> @enderror

    @forelse($pending as $r)
        <div class="mb-3 rounded border border-gray-200 bg-white p-3">
            <div class="flex items-center justify-between">
                <div>
                    <div class="font-medium">
                        {{ $r->user->avatar_emoji }} {{ $r->user->name }} wants
                        <em>{{ $r->reward->title }}</em>
                        <span class="text-sm text-gray-500">({{ $r->reward->cost_points }}pt)</span>
                    </div>
                    <div class="text-xs text-gray-500">requested {{ $r->requested_at->diffForHumans() }}</div>
                </div>
                <div class="flex gap-2">
                    <button wire:click="approveAndFulfill({{ $r->id }})" class="rounded bg-green-600 px-3 py-1 text-white">Approve &amp; fulfill</button>
                    <button wire:click="approve({{ $r->id }})" class="rounded border border-green-600 px-3 py-1 text-green-700">Approve</button>
                    <button wire:click="deny({{ $r->id }})" class="rounded border border-red-600 px-3 py-1 text-red-700">Deny</button>
                </div>
            </div>
        </div>
    @empty
        <p class="py-8 text-center text-gray-500">No pending requests.</p>
    @endforelse
</div>
```

- [ ] **Step 5: Add the route**

Modify `routes/web.php`. Inside the middleware group:

```php
use App\Livewire\Rewards\Catalog as RewardsCatalog;
use App\Livewire\Rewards\Approvals as RewardsApprovals;
// ... inside Route::middleware([...])->group(function () {
Route::get('/rewards',           RewardsCatalog::class)  ->name('rewards.index');
Route::get('/rewards/approvals', RewardsApprovals::class)->name('rewards.approvals');
```

- [ ] **Step 6: Run tests to confirm they pass**

```bash
php artisan test --filter="RewardApprovalRaceTest|RewardRedemptionRequestTest|RewardCatalogTest"
```

Expected: PASS.

- [ ] **Step 7: Commit**

```bash
git add app/Livewire/Rewards/Approvals.php \
        resources/views/livewire/rewards/approvals.blade.php \
        routes/web.php \
        tests/Feature/RewardApprovalRaceTest.php
git commit -m "feat: Rewards Approvals (approve/deny/A&F) with race-safe balance check"
```

---

## Task 3.21: `Livewire\Rewards\Fulfillment` + `/rewards/fulfillment` route

**Files:**
- Create: `app/Livewire/Rewards/Fulfillment.php`
- Create: `resources/views/livewire/rewards/fulfillment.blade.php`
- Modify: `routes/web.php`
- Create: `tests/Feature/RewardFulfillmentTest.php`

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/RewardFulfillmentTest.php`:

```php
<?php

use App\Enums\RedemptionStatus;
use App\Events\RewardFulfilled;
use App\Livewire\Rewards\Fulfillment;
use App\Models\Reward;
use App\Models\RewardRedemption;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

beforeEach(function () {
    $this->adult = User::factory()->adult()->create();
    $this->kid = User::factory()->kid()->create();
    Auth::login($this->adult);
});

it('lists approved-but-unfulfilled redemptions and marks them fulfilled', function () {
    $reward = Reward::factory()->create(['cost_points' => 5]);
    $r = RewardRedemption::factory()->for($this->kid)->for($reward)->approved($this->adult)->create();

    Event::fake([RewardFulfilled::class]);

    $test = Livewire::test(Fulfillment::class);
    expect($test->viewData('approved'))->toHaveCount(1);

    $test->call('fulfill', $r->id)->assertHasNoErrors();

    expect($r->fresh()->status)->toBe(RedemptionStatus::Fulfilled);
    Event::assertDispatched(RewardFulfilled::class, fn ($e) => $e->redemptionId === $r->id);
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=RewardFulfillmentTest
```

Expected: FAIL.

- [ ] **Step 3: Implement the component**

Create `app/Livewire/Rewards/Fulfillment.php`:

```php
<?php

namespace App\Livewire\Rewards;

use App\Enums\RedemptionStatus;
use App\Events\RewardFulfilled;
use App\Models\RewardRedemption;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class Fulfillment extends Component
{
    public function fulfill(int $redemptionId): void
    {
        $actor = request()->attributes->get('acting_user') ?? auth()->user();
        abort_unless($actor !== null, 403);

        $r = RewardRedemption::findOrFail($redemptionId);
        abort_unless(Gate::forUser($actor)->allows('fulfill', $r), 403);

        if ($r->status !== RedemptionStatus::Approved) {
            return;
        }

        $r->update(['status' => RedemptionStatus::Fulfilled->value]);

        RewardFulfilled::dispatch($r->id, $r->user_id, $actor->id);
    }

    public function render()
    {
        return view('livewire.rewards.fulfillment', [
            'approved' => RewardRedemption::with('user', 'reward')
                ->where('status', RedemptionStatus::Approved->value)
                ->orderByDesc('decided_at')
                ->get(),
        ]);
    }
}
```

- [ ] **Step 4: Implement the view**

Create `resources/views/livewire/rewards/fulfillment.blade.php`:

```blade
<div class="mx-auto max-w-3xl p-4">
    <h1 class="mb-4 text-2xl font-semibold">To be fulfilled</h1>

    @forelse($approved as $r)
        <div class="mb-2 flex items-center justify-between border-b border-gray-100 py-2">
            <div>
                <div class="font-medium">{{ $r->user->name }} — {{ $r->reward->title }}</div>
                <div class="text-xs text-gray-500">approved {{ $r->decided_at?->diffForHumans() }}</div>
            </div>
            <button wire:click="fulfill({{ $r->id }})" class="rounded bg-green-600 px-3 py-1 text-white">Mark fulfilled</button>
        </div>
    @empty
        <p class="py-8 text-center text-gray-500">Nothing waiting to be fulfilled.</p>
    @endforelse
</div>
```

- [ ] **Step 5: Add the route**

Modify `routes/web.php`. Inside the middleware group:

```php
use App\Livewire\Rewards\Fulfillment as RewardsFulfillment;
// ... inside the group:
Route::get('/rewards/fulfillment', RewardsFulfillment::class)->name('rewards.fulfillment');
```

- [ ] **Step 6: Run tests to confirm they pass**

```bash
php artisan test --filter=RewardFulfillmentTest
```

Expected: PASS.

- [ ] **Step 7: Commit**

```bash
git add app/Livewire/Rewards/Fulfillment.php \
        resources/views/livewire/rewards/fulfillment.blade.php \
        routes/web.php \
        tests/Feature/RewardFulfillmentTest.php
git commit -m "feat: Rewards Fulfillment page (adult marks approved redemptions as fulfilled)"
```

---

## Task 3.22: `Livewire\Rewards\Adjustment` modal (bonus/penalty)

**Files:**
- Create: `app/Livewire/Rewards/Adjustment.php`
- Create: `resources/views/livewire/rewards/adjustment.blade.php`
- Create: `tests/Feature/PointsAdjustmentTest.php`

The adjustment modal is mountable anywhere — for 1B we wire it to a button on the Approvals page (via event dispatch) and from the `Chores\Index` adult toolbar. No dedicated route.

- [ ] **Step 1: Write the failing adjustment test**

Create `tests/Feature/PointsAdjustmentTest.php`:

```php
<?php

use App\Enums\LedgerReason;
use App\Events\PointsAdjusted;
use App\Livewire\Rewards\Adjustment;
use App\Models\PointsLedgerEntry;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

beforeEach(function () {
    $this->adult = User::factory()->adult()->create();
    $this->kid = User::factory()->kid()->create();
    Auth::login($this->adult);
});

it('writes a positive adjustment row with a note and dispatches PointsAdjusted', function () {
    Event::fake([PointsAdjusted::class]);

    Livewire::test(Adjustment::class)
        ->set('targetUserId', $this->kid->id)
        ->set('delta', 5)
        ->set('note', 'Helped without being asked')
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('adjustment:saved');

    $entry = PointsLedgerEntry::latest('id')->first();
    expect($entry->user_id)->toBe($this->kid->id)
        ->and($entry->delta)->toBe(5)
        ->and($entry->reason)->toBe(LedgerReason::Adjustment)
        ->and($entry->note)->toBe('Helped without being asked');

    Event::assertDispatched(PointsAdjusted::class, fn ($e) => $e->userId === $this->kid->id && $e->delta === 5);
});

it('supports negative delta as a penalty', function () {
    PointsLedgerEntry::factory()->credit(10)->create(['user_id' => $this->kid->id]);

    Livewire::test(Adjustment::class)
        ->set('targetUserId', $this->kid->id)
        ->set('delta', -3)
        ->set('note', 'Lost remote')
        ->call('save')
        ->assertHasNoErrors();

    expect(app(\App\Services\PointsLedger::class)->balance($this->kid))->toBe(7);
});

it('requires a note', function () {
    Livewire::test(Adjustment::class)
        ->set('targetUserId', $this->kid->id)
        ->set('delta', 5)
        ->set('note', '')
        ->call('save')
        ->assertHasErrors('note');
});

it('refuses non-adult actors', function () {
    Auth::logout();
    app('request')->attributes->set('acting_user', $this->kid);

    Livewire::test(Adjustment::class)
        ->set('targetUserId', $this->kid->id)
        ->set('delta', 99)
        ->set('note', 'Self-reward')
        ->call('save')
        ->assertForbidden();
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=PointsAdjustmentTest
```

Expected: FAIL.

- [ ] **Step 3: Implement the component**

Create `app/Livewire/Rewards/Adjustment.php`:

```php
<?php

namespace App\Livewire\Rewards;

use App\Enums\UserRole;
use App\Events\PointsAdjusted;
use App\Models\User;
use App\Services\PointsLedger;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class Adjustment extends Component
{
    public ?int $targetUserId = null;
    public int $delta = 0;
    public string $note = '';

    public function save(): void
    {
        $actor = request()->attributes->get('acting_user') ?? auth()->user();
        abort_unless($actor !== null, 403);

        $target = User::findOrFail($this->targetUserId);
        abort_unless(Gate::forUser($actor)->allows('adjust-points', $target), 403);

        $this->validate([
            'targetUserId' => ['required', 'exists:users,id'],
            'delta' => ['required', 'integer', 'not_in:0'],
            'note' => ['required', 'string', 'max:500'],
        ]);

        app(PointsLedger::class)->adjust($target, $this->delta, $this->note, $actor->id);

        PointsAdjusted::dispatch($target->id, $this->delta, $this->note, $actor->id);

        $this->reset(['targetUserId', 'delta', 'note']);
        $this->dispatch('adjustment:saved');
    }

    public function render()
    {
        return view('livewire.rewards.adjustment', [
            'family' => User::query()
                ->whereIn('role', [UserRole::Adult->value, UserRole::Kid->value])
                ->orderBy('name')->get(),
        ]);
    }
}
```

- [ ] **Step 4: Implement the view**

Create `resources/views/livewire/rewards/adjustment.blade.php`:

```blade
<div class="w-full max-w-md rounded-lg border border-gray-200 bg-white p-4">
    <h3 class="mb-2 text-sm font-semibold">Give or remove points</h3>
    <div class="space-y-3">
        <label class="block">
            <span class="text-sm">User</span>
            <select wire:model="targetUserId" class="mt-1 w-full rounded border-gray-300">
                <option value="">—</option>
                @foreach($family as $u)
                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                @endforeach
            </select>
            @error('targetUserId') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
        </label>
        <label class="block">
            <span class="text-sm">Delta (+ earn / − penalty)</span>
            <input type="number" wire:model="delta" class="mt-1 w-full rounded border-gray-300" />
            @error('delta') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
        </label>
        <label class="block">
            <span class="text-sm">Note (required)</span>
            <input wire:model="note" class="mt-1 w-full rounded border-gray-300" placeholder="Why?" />
            @error('note') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
        </label>
    </div>
    <div class="mt-3 flex gap-2">
        <button wire:click="save" class="rounded bg-blue-600 px-3 py-1 text-white">Apply</button>
    </div>
</div>
```

- [ ] **Step 5: Run tests to confirm they pass**

```bash
php artisan test --filter=PointsAdjustmentTest
```

Expected: PASS.

- [ ] **Step 6: Phase-end regression sweep**

```bash
php artisan test
```

Expected: every test green.

- [ ] **Step 7: Commit**

```bash
git add app/Livewire/Rewards/Adjustment.php \
        resources/views/livewire/rewards/adjustment.blade.php \
        tests/Feature/PointsAdjustmentTest.php
git commit -m "feat: Rewards Adjustment modal (adult bonus/penalty with required note)"
```

---

## Phase 4 — Integration

Four tasks that glue the three features together: a navigation shell, two Dusk browser tests for the two highest-value flows, and a final full-sweep checkpoint.

---

## Task 4.1: Navigation shell

**Files:**
- Modify: `resources/views/layouts/skynet.blade.php` — include the nav
- Create: `resources/views/components/skynet-nav.blade.php` — the nav component
- Modify: `app/Livewire/Dashboard/Placeholder.php` — stop pretending to be a dashboard; it stays as the `/` landing page with a welcome message
- Create: `tests/Feature/NavShellTest.php`

- [ ] **Step 1: Write the failing nav test**

Create `tests/Feature/NavShellTest.php`:

```php
<?php

use App\Models\Device;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;

function loggedInAsAdultOnPersonalDevice(): User
{
    $adult = User::factory()->adult()->create();
    $device = Device::factory()->personal($adult)->create();
    test()->withCookie(config('skynet.device.cookie_name'),
        Crypt::encryptString(json_encode(['device_id' => $device->id])));
    Auth::login($adult);
    return $adult;
}

function kioskWithActingKid(): User
{
    $adult = User::factory()->adult()->create();
    $device = Device::factory()->kiosk($adult)->create();
    $kid = User::factory()->kid()->create();
    test()->withCookie(config('skynet.device.cookie_name'),
        Crypt::encryptString(json_encode(['device_id' => $device->id])));
    app(\App\Services\KioskSession::class)->setActing($kid->id);
    return $kid;
}

it('renders the full adult nav on /grocery', function () {
    loggedInAsAdultOnPersonalDevice();

    $response = $this->get('/grocery');
    $response->assertOk()
        ->assertSee('Home', false)
        ->assertSee('Chores', false)
        ->assertSee('Grocery', false)
        ->assertSee('Calendar', false)
        ->assertSee('Rewards', false)
        ->assertSee('Templates', false)
        ->assertSee('Approvals', false)
        ->assertSee('Fulfillment', false);
});

it('hides adult-only nav items when acting as kid on kiosk', function () {
    kioskWithActingKid();

    $response = $this->get('/grocery');
    $response->assertOk()
        ->assertSee('Home', false)
        ->assertSee('Chores', false)
        ->assertSee('Grocery', false)
        ->assertSee('Calendar', false)
        ->assertSee('Rewards', false)
        ->assertDontSee('Templates', false)
        ->assertDontSee('Approvals', false)
        ->assertDontSee('Fulfillment', false);
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=NavShellTest
```

Expected: FAIL — nav links aren't rendered yet.

- [ ] **Step 3: Create the nav component**

Create `resources/views/components/skynet-nav.blade.php`:

```blade
@php
    $actor = request()->attributes->get('acting_user') ?? auth()->user();
    $isAdult = auth()->check() && auth()->user()->role->value === 'adult';
@endphp

<nav class="border-b border-gray-200 bg-white">
    <div class="mx-auto max-w-5xl px-4 py-2 flex flex-wrap items-center gap-3">
        <a href="/" class="text-lg font-semibold mr-4">SkyNet</a>
        <a href="/" class="text-sm hover:underline">Home</a>
        <a href="/chores" class="text-sm hover:underline">Chores</a>
        <a href="/grocery" class="text-sm hover:underline">Grocery</a>
        <a href="/calendar" class="text-sm hover:underline">Calendar</a>
        <a href="/rewards" class="text-sm hover:underline">Rewards</a>

        @if($isAdult)
            <span class="mx-2 text-gray-300">|</span>
            <a href="/chores/templates" class="text-sm hover:underline">Templates</a>
            <a href="/rewards/approvals" class="text-sm hover:underline">Approvals</a>
            <a href="/rewards/fulfillment" class="text-sm hover:underline">Fulfillment</a>
        @endif

        <span class="ml-auto text-sm text-gray-500">
            @if($actor)
                {{ $actor->avatar_emoji }} {{ $actor->name }}
            @endif
        </span>
    </div>
</nav>
```

- [ ] **Step 4: Include the nav in the layout**

Find the current layout file with:

```bash
find resources/views/layouts -type f
```

It should include `skynet.blade.php` (created in 1A). Open that file and, immediately after the `<body ...>` tag, add:

```blade
<x-skynet-nav />
```

If the layout file doesn't exist, create `resources/views/layouts/skynet.blade.php` with:

```blade
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SkyNet</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-gray-50 text-gray-900">
    <x-skynet-nav />
    <main>{{ $slot ?? '' }}</main>
    @livewireScripts
</body>
</html>
```

…and ensure existing Livewire components use this layout via `#[Layout('layouts.skynet')]` (1A's Wizard already does).

- [ ] **Step 5: Run the test to confirm it passes**

```bash
php artisan test --filter=NavShellTest
```

Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add resources/views/layouts/skynet.blade.php \
        resources/views/components/skynet-nav.blade.php \
        tests/Feature/NavShellTest.php
git commit -m "feat: nav shell with adult-only sections (Templates/Approvals/Fulfillment)"
```

---

## Task 4.2: Dusk browser test — kid reward request → adult approval flow

**Files:**
- Create: `tests/Browser/KidRewardFlowTest.php`
- Prerequisite check: `tests/DuskTestCase.php` from Dusk install exists

Dusk tests run against a real HTTP server with a real browser driver. They require `php artisan dusk` to be set up (via `composer require --dev laravel/dusk && php artisan dusk:install`). If Dusk isn't already installed, install it first.

- [ ] **Step 1: Ensure Dusk is installed**

```bash
composer show laravel/dusk 2>/dev/null || composer require --dev laravel/dusk
php artisan dusk:install --no-interaction
```

This creates `tests/DuskTestCase.php`, `tests/Browser/Pages/`, and a `.env.dusk.local`. Copy appropriate settings:

```bash
cp .env .env.dusk.local
```

And modify `.env.dusk.local` to set `APP_URL=http://127.0.0.1:8000` and `DB_DATABASE` to a dedicated dusk sqlite file (`database/database.dusk.sqlite`).

- [ ] **Step 2: Write the Dusk test**

Create `tests/Browser/KidRewardFlowTest.php`:

```php
<?php

namespace Tests\Browser;

use App\Enums\DeviceKind;
use App\Models\DashboardLayout;
use App\Models\Device;
use App\Models\PointsLedgerEntry;
use App\Models\Reward;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class KidRewardFlowTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_kid_requests_reward_and_adult_approves(): void
    {
        $adult = User::factory()->adult()->create(['name' => 'Mom', 'email' => 'mom@example.test', 'password' => bcrypt('password')]);
        $kid = User::factory()->kid(pin: '1234')->create(['name' => 'Sophie']);

        $kiosk = Device::factory()->kiosk($adult)->create();
        DashboardLayout::factory()->create(['device_id' => $kiosk->id, 'preset' => 'kiosk_default']);

        $personal = Device::factory()->personal($adult)->create();
        DashboardLayout::factory()->create(['device_id' => $personal->id, 'preset' => 'personal_default']);

        app(SettingsService::class)->set('kiosk.require_pin_for_sensitive_actions', true);
        app(SettingsService::class)->set('chores.kids_can_request_rewards', true);

        // Seed Sophie with 20 points and a reward catalog entry.
        PointsLedgerEntry::factory()->credit(20)->create(['user_id' => $kid->id]);
        $reward = Reward::factory()->create(['title' => 'Ice cream', 'cost_points' => 10, 'active' => true]);

        $cookieName = config('skynet.device.cookie_name');
        $kioskCookieValue = urlencode(\Illuminate\Support\Facades\Crypt::encryptString(json_encode(['device_id' => $kiosk->id])));
        $personalCookieValue = urlencode(\Illuminate\Support\Facades\Crypt::encryptString(json_encode(['device_id' => $personal->id])));

        $this->browse(function (Browser $kiosk, Browser $mom) use ($kid, $reward, $cookieName, $kioskCookieValue, $personalCookieValue, $adult) {
            // ---- Kiosk: Sophie taps her avatar then requests the reward ----
            $kiosk->visit('/')->addCookie($cookieName, $kioskCookieValue, null, ['secure' => false])->visit('/')
                ->click('@avatar-' . $kid->id) // avatar strip (seeded by 1A)
                ->visit('/rewards')
                ->assertSee('Ice cream')
                ->press('Request')
                ->waitForText('Enter PIN')
                ->type('@pin-input', '1234')
                ->press('Submit')
                ->waitForText('Request submitted');

            // ---- Mom on personal device: approves ----
            $mom->visit('/login')
                ->type('email', 'mom@example.test')
                ->type('password', 'password')
                ->press('Log in')
                ->waitForLocation('/')
                ->addCookie($cookieName, $personalCookieValue, null, ['secure' => false])
                ->visit('/rewards/approvals')
                ->assertSee('Sophie')
                ->press('Approve & fulfill');
        });

        // Ledger assertion outside the browser closure.
        $debit = PointsLedgerEntry::where('user_id', $kid->id)->where('delta', -10)->first();
        $this->assertNotNull($debit);
    }
}
```

> The test assumes selectors `@avatar-{id}` on the kiosk avatar strip, `@pin-input` on the PIN modal, and `Request submitted` toast text. These selectors need to be present — if the 1A avatar strip template doesn't have a `dusk="avatar-{id}"` attribute on each avatar button, add it at this time (a one-line change in `resources/views/livewire/kiosk/avatar-strip.blade.php`).

- [ ] **Step 3: Add any missing Dusk selectors**

```bash
grep -r 'dusk=' resources/views/livewire/kiosk/ 2>/dev/null
```

If no selectors exist, edit `resources/views/livewire/kiosk/avatar-strip.blade.php` and `resources/views/livewire/kiosk/pin-prompt.blade.php` to add `dusk="avatar-{{ $user->id }}"` to the avatar buttons and `dusk="pin-input"` to the PIN input. Similarly, add `dusk="Request submitted"` or a Flash message with that text to the catalog's request flow on successful dispatch.

- [ ] **Step 4: Run the Dusk test against a running server**

```bash
php artisan serve --env=dusk.local &
sleep 2
php artisan dusk --filter=KidRewardFlowTest
kill %1
```

Expected: PASS. If it fails, inspect the saved screenshot under `tests/Browser/screenshots/`.

- [ ] **Step 5: Commit**

```bash
git add tests/Browser/KidRewardFlowTest.php \
        resources/views/livewire/kiosk/*.blade.php \
        resources/views/livewire/rewards/catalog.blade.php
git commit -m "test(dusk): kid requests reward with PIN → adult approves → ledger debit"
```

---

## Task 4.3: Dusk browser test — chore completion → points ledger → balance

**Files:**
- Create: `tests/Browser/ChoreCompletionLedgerTest.php`

- [ ] **Step 1: Write the Dusk test**

Create `tests/Browser/ChoreCompletionLedgerTest.php`:

```php
<?php

namespace Tests\Browser;

use App\Models\Chore;
use App\Models\DashboardLayout;
use App\Models\Device;
use App\Models\PointsLedgerEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ChoreCompletionLedgerTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_scheduler_generated_chore_can_be_completed_and_credits_the_ledger(): void
    {
        $adult = User::factory()->adult()->create(['email' => 'dad@example.test', 'password' => bcrypt('password')]);
        $kid = User::factory()->kid(pin: '5678')->create(['name' => 'Lex']);

        $personal = Device::factory()->personal($adult)->create();
        DashboardLayout::factory()->create(['device_id' => $personal->id, 'preset' => 'personal_default']);

        // Seed a chore as if the scheduler generated it (today's "Clear dishes" for Lex).
        $chore = Chore::factory()->for($kid, 'assignee')->create([
            'title' => 'Clear dishes',
            'points' => 7,
            'due_at' => now()->endOfDay(),
        ]);

        $cookieName = config('skynet.device.cookie_name');
        $cookieValue = urlencode(\Illuminate\Support\Facades\Crypt::encryptString(json_encode(['device_id' => $personal->id])));

        $this->browse(function (Browser $b) use ($adult, $cookieName, $cookieValue) {
            $b->visit('/login')
                ->type('email', 'dad@example.test')
                ->type('password', 'password')
                ->press('Log in')
                ->waitForLocation('/')
                ->addCookie($cookieName, $cookieValue, null, ['secure' => false])
                ->visit('/chores')
                ->assertSee('Clear dishes')
                ->press('Done')
                ->waitUntilMissingText('Clear dishes')
                ->visit('/rewards')
                ->assertSee('Balance: 7');
        });

        $entry = PointsLedgerEntry::where('user_id', $kid->id)->first();
        $this->assertSame(7, $entry->delta);
    }
}
```

- [ ] **Step 2: Run the Dusk test**

```bash
php artisan serve --env=dusk.local &
sleep 2
php artisan dusk --filter=ChoreCompletionLedgerTest
kill %1
```

Expected: PASS.

- [ ] **Step 3: Commit**

```bash
git add tests/Browser/ChoreCompletionLedgerTest.php
git commit -m "test(dusk): adult completes kid's chore → ledger credit → balance shows on /rewards"
```

---

## Task 4.4: Full test sweep + smoke checklist

**Files:**
- No new code. This task is the verification gate.

- [ ] **Step 1: Run the full test suite**

```bash
php artisan test
```

Expected: every Pest test green — unit, feature, policy, event scaffold, nav shell.

- [ ] **Step 2: Run the full Dusk suite**

```bash
php artisan serve --env=dusk.local &
sleep 2
php artisan dusk
kill %1
```

Expected: both browser tests green.

- [ ] **Step 3: Walk the End State Verification steps by hand**

Follow the numbered list at the top of this plan (steps 1–11) against a `docker compose up -d` fresh install. Record any deviations.

- [ ] **Step 4: Spot-check event dispatch across the suite**

```bash
php artisan test --filter=Test | grep -i 'assertDispatched' | wc -l
```

Expected: a non-trivial number of assertions. Each mutation pathway should have at least one `Event::assertDispatched` in its test.

- [ ] **Step 5: Verify schedule entries**

```bash
php artisan schedule:list
```

Expected output includes:
- `grocery:cleanup` daily at 03:00
- `chores:generate` daily at 00:05

- [ ] **Step 6: Commit the plan's completion marker (update README)**

Modify `README.md`'s Roadmap section:

```md
- [x] 1A — Foundation & Auth
- [x] 1B — Core Features (calendar, chores, rewards, grocery)
- [ ] 1C — Dashboards & Real-Time
- [ ] 1D — PWA & Deployment polish
```

Then:

```bash
git add README.md
git commit -m "docs: mark Plan 1B complete in roadmap"
```

- [ ] **Step 7: Sign-off**

At this point the project passes the End State Verification. Plan 1B is complete. 1C's starting line is "events are dispatched; wire up Reverb and add widgets."

---

## Appendix — Running reminders for the implementer

- **Filter-based testing** (`php artisan test --filter=Name`) speeds iteration. Full sweep at task end of each phase.
- **`Event::fake([…explicit class list…])`** — do not use `Event::fake()` without args; Livewire itself publishes internal events that would silence.
- **Transaction discipline** — every action that combines a domain mutation + a ledger write uses `DB::transaction(...)`. Rolls back together, surfaces errors together.
- **Idempotency** — the `chores:generate` upsert and `grocery:cleanup` DELETE are both idempotent. Running them twice is cheap and safe.
- **Policy registration** — every new policy added to `AppServiceProvider::boot()` via `Gate::policy(...)` or `Gate::define(...)`. No auto-discovery in Laravel 11.
- **Livewire component path → route mapping** — `App\Livewire\Grocery\ListComponent` (note: `ListComponent`, not `List` — `List` is a PHP reserved word in some contexts and will confuse Laravel 11's Livewire v3 autoloader. We use `ListComponent` and reference it explicitly in routes.)
- **Tailwind classes used are from Laravel 11 + Breeze defaults** — no `@apply` needed in custom CSS.
