# SkyNet Plan 1B — Core Features (Calendar, Chores + Points/Rewards, Grocery)

**Design document**
Date: 2026-04-23
Status: Approved for planning
Spec reference: [`docs/superpowers/specs/2026-04-22-skynet-design.md`](2026-04-22-skynet-design.md) — section numbers below refer to that spec.
Prior plan: [`docs/superpowers/plans/2026-04-22-skynet-1a-foundation.md`](../plans/2026-04-22-skynet-1a-foundation.md)

---

## 1. Summary

1B builds the three user-facing features that give SkyNet its reason to exist — the family calendar, chores with a points/rewards economy, and a shared grocery list — on top of the foundation laid in 1A (users + devices + setup wizard + kiosk acting-user + placeholder dashboard). Each feature ships as a standalone full page (`/calendar`, `/chores`, `/rewards`, `/grocery`), wired with Livewire 3 and backed by Laravel policies that consult household settings for kid-permission toggles.

Broadcast events (`ChoreCompleted`, `GroceryItemAdded`, etc.) are **defined and dispatched** in 1B but do **not** yet implement `ShouldBroadcast`. This is the key handoff to 1C: 1B proves — via `Event::dispatched()` assertions in Pest — that every mutation fires the right event with the right payload, so 1C becomes a wiring exercise (add the interface, start Reverb, add Livewire listeners) rather than a retrofit that has to revisit every call site.

1B adds eight new tables, six services (`ChoreScheduler`, `RotationAdvancer`, `ChoreCompletion`, `PointsLedger`, `GroceryAutocomplete`, `GroceryCleanup`) plus the `KioskPinGate` helper, thirteen event classes, seven policies, and two artisan commands (daily chore generation + daily grocery cleanup), plus the Livewire components and views for the three feature areas.

---

## 2. Goals and Non-Goals

### 2.1 Goals
- Calendar, chores + points/rewards, and grocery all work end-to-end from the URL bar.
- The chore economy (generation → assignment → completion → points → redemption → approval) is complete and auditable.
- Every mutation dispatches a domain event, so 1C can wire Reverb without modifying 1B code.
- Authorization is driven by `settings` reads (kid-toggles) + Laravel policies — no hardcoded per-action rules.
- Kiosk sensitive actions (reward request, event create/edit/delete, un-complete chore, edit own-created items) gate behind the 1A PIN prompt.
- Full Pest coverage for every Livewire public action, every policy (parameterized over settings states), and the scheduler / ledger / rotation / autocomplete services. Two Dusk browser tests cover the two highest-value end-to-end flows.

### 2.2 Non-Goals (deferred to later phases)

**Deferred to 1C (Dashboards & Real-Time):**
- All widget components (`today_events`, `family_chores`, `my_chores`, `grocery_peek`, `grocery_list`, `approvals`, `points`, `avatar_strip`).
- Dashboard layout editor UI.
- Reverb container + `skynet-ws.subdomain.conf` + client-side Echo config.
- Flipping event classes to `ShouldBroadcast`; adding `broadcastOn()` + `broadcastWith()`.
- Household-channel Livewire listeners (`#[On('echo:household,…')]`).

**Deferred to 1D (PWA & Deployment polish):**
- PWA manifest per device, service worker, offline page, update banner.
- Docker-compose + SWAG runbook hardening.

**Deferred to later phases (per roadmap):**
- Home Assistant integration (phase 2).
- Google Calendar sync, event recurrence (phase 3).
- Web Push notifications (phase 4).
- Kitchen timers and alarms (phase 5).

**Deferred to phase 6 / polish (no phase assigned):**
- Calendar full month grid.
- Multi-day event bar rendering across day cells.
- Grocery quantity field; grocery hard-delete UI.
- Reward catalog images.
- Chore category taxonomy (category stays free-string in 1B).
- Drag-and-drop widget builder; weekly family digest email.

---

## 3. Relationship to 1A and 1C

### 3.1 Prerequisites from 1A (already shipped)

- Users with `adult` / `kid` / `system` roles, avatar color + emoji, nullable PIN.
- Devices with kind (`kiosk` / `personal` / `tablet_personal`), dashboard_layouts, signed device cookie.
- Settings key/value store + `SettingsService`.
- `EventCategory` seeded with School / Sports / Work / Family / Personal.
- Middleware: `RequireSetup`, `EnsureDeviceRegistered`, `TrackActingUser`.
- `KioskSession` service (acting user, idle timeout).
- Kiosk avatar strip, PIN prompt modal, PIN rate-limit lockout.
- Setup wizard + device registration Livewire components.
- Scheduler container in `docker-compose.yml` running `schedule:work` — currently has nothing scheduled; 1B wires the first two entries.

### 3.2 Handoff contract to 1C

1C will:
- Add `implements ShouldBroadcast` to all 13 event classes from §10, plus `broadcastOn()` and `broadcastWith()`.
- Start the `reverb` container + add `skynet-ws.subdomain.conf` to SWAG.
- Configure Laravel Echo + Pusher JS on the client.
- Build widget Livewire components (each listens via `#[On('echo:household,<EventClass>')]`).
- Build the dashboard layout editor UI.

1B's Pest suite will `Event::assertDispatched(...)` on every mutation so 1C's starting position is "every fuse is pulled and verified."

---

## 4. Data Model Additions

Eight new tables (exactly matching spec §6). Field names and types defer to that spec; this section covers only **deltas and clarifications**.

### 4.1 New tables
- `chore_templates` (spec §6.3)
- `chores` (spec §6.3)
- `points_ledger` (spec §6.3)
- `rewards` (spec §6.3)
- `reward_redemptions` (spec §6.3)
- `events` (spec §6.4)
- `event_attendees` (spec §6.4) — composite PK `(event_id, user_id)`, no surrogate `id`
- `grocery_items` (spec §6.5)

### 4.2 Enum additions
- `ChoreTemplate::cadence_type`: `daily` | `weekdays` | `weekly` | `every_n_days` (per spec).
- `ChoreTemplate::assignment_type`: `fixed` | `rotation` (per spec).
- `RewardRedemption::status`: `requested` | `approved` | `denied` | `fulfilled` (per spec).
- **`PointsLedger::reason`**: spec §6.3 lists three values (`chore_completed` | `reward_redeemed` | `adjustment`). 1B adds a fourth, **`chore_uncompleted`**, so compensating rows from un-complete actions are self-describing rather than inferred from delta sign.

### 4.3 `cadence_config` JSON shape (by cadence_type)
- `daily`: `{}`.
- `weekdays`: `{}`.
- `weekly`: `{"day_of_week": "thursday"}` — lowercase English day name.
- `every_n_days`: `{"n": 3, "anchor_date": "2026-04-23"}` — `anchor_date` is optional; defaults to `chore_templates.created_at::date` in household TZ.

### 4.4 `assignment_config` JSON shape (by assignment_type)
- `fixed`: `{"user_id": 4}`.
- `rotation`: `{"rotation": [3, 4, 5]}` — array of `users.id` in intended turn order. **No `next_index` field** — rotation advancement is history-based (see §5.3).

### 4.5 `chores` denormalization
Per spec §6.3, `chores.title` and `chores.points` are denormalized from `chore_templates` at generation time. This is the "frozen on generation" guarantee: template edits affect future generations only, never already-created rows. Enforced by the generation path; no DB trigger, just service discipline.

### 4.6 Migrations
Created under `database/migrations/2026_04_23_*` in the order they reference each other:
1. `2026_04_23_000100_create_chore_templates_table.php`
2. `2026_04_23_000200_create_chores_table.php`
3. `2026_04_23_000300_create_rewards_table.php`
4. `2026_04_23_000400_create_reward_redemptions_table.php`
5. `2026_04_23_000500_create_points_ledger_table.php`
6. `2026_04_23_000600_create_events_table.php`
7. `2026_04_23_000700_create_event_attendees_table.php`
8. `2026_04_23_000800_create_grocery_items_table.php`

All are idempotent and reversible.

---

## 5. Chores Subsystem

### 5.1 Template lifecycle (`Livewire\Chores\Template`)
Adult-only. Fields per spec §6.3. `active = false` soft-deactivates (preserves ledger references). Hard-delete cascades only to not-yet-due, not-yet-completed chores per spec §6.8. Template edits take effect on future generations only — no retroactive rewrite of pending chores.

### 5.2 Daily generation (`ChoreScheduler` + `chores:generate` command)
Kernel schedule: `command('chores:generate')->dailyAt('00:05')->timezone(config('skynet.timezone'))`. 00:05 avoids midnight clock-skew edge cases.

`ChoreScheduler::generate()`:
1. Compute window `[today 00:00, today+6 23:59:59]` in household TZ — 7-day rolling lookahead.
2. For each `active = true` template, enumerate dates in the window matching its cadence.
3. For each date, upsert a `chores` row keyed on `(chore_template_id, due_at::date)` — idempotent. Default `due_at` = date at 23:59 local (chore is "due by end of day"; no time-of-day field in MVP).
4. Missed-tick catchup: if yesterday or earlier has no row but cadence said there should have been one, generate with `due_at` capped at today 23:59. Do **not** back-fill further than one day (avoids flood after week-long outage).
5. Resolve assignee via `RotationAdvancer::next()` (rotation templates) or `assignment_config.user_id` (fixed templates).
6. Denormalize `title` and `points` from template onto the new row.
7. Dispatch `ChoreAdded` per new row.
8. Return `['created' => N, 'skipped' => M]` for logging.

The command is fully idempotent. `php artisan chores:generate` twice in a row creates nothing new. `--force` flag exists for manual testing but has no schedule-bypass behavior.

### 5.3 `RotationAdvancer` (round-robin by history)
```
next(ChoreTemplate $t, CarbonDate $generationDate): User
```
Algorithm:
1. `$rotation = $t->assignment_config['rotation']` — array of user IDs.
2. Query: most recent chore for this template — `SELECT assigned_user_id FROM chores WHERE chore_template_id = ? ORDER BY due_at DESC LIMIT 1`.
3. If none: return `User::find(rotation[0])`.
4. Else, locate that user in current `rotation` array.
5. Not found (removed from rotation or from `users` altogether): return `User::find(rotation[0])`.
6. Else: return `User::find(rotation[(idx + 1) % len])`.
7. If the resolved user_id doesn't exist in `users`, walk to the next rotation index and retry. If the whole rotation resolves to no existing users, log a warning and skip generation of this chore — surfaced on a future diagnostics page.

Rotation state is fully derived from history; no column on `chore_templates` tracks position. Adult-side edit of the rotation list has immediate effect on the next generation (because the lookup consults the *current* list).

### 5.4 Ad-hoc chores (`Livewire\Chores\AdHocForm`)
Adult-gated. Fields: `title`, `points`, `assigned_user_id`, `due_at` (date + optional time). Inserts directly into `chores` with `chore_template_id = null`. Dispatches `ChoreAdded` with `source = 'ad_hoc'`.

### 5.5 Completion (`ChoreCompletion::complete`)
```
complete(Chore $chore, User $actor): void
```
Transaction:
1. Policy check: `$actor` is assignee OR adult.
2. Update `chore`: `completed_at = now()`, `completed_by_user_id = $actor->id`.
3. `PointsLedger::credit($chore->assigned_user_id, +$chore->points, reason: chore_completed, reference_id: $chore->id)`.
4. Dispatch `ChoreCompleted($chore->id, $chore->assigned_user_id, $actor->id)`.

**Points always credit the assignee**, regardless of who taps Done. An adult marking on behalf of a distracted kid still credits the kid — if abused, the adult reverses via un-complete or writes an adjustment.

### 5.6 Un-completion (`ChoreCompletion::uncomplete`)
Allowed if `$actor == $chore->assignee AND $chore->completed_at > now() - 5 minutes`, OR `$actor->isAdult()`.
Transaction:
1. Policy check per above.
2. Update `chore`: `completed_at = null`, `completed_by_user_id = null`.
3. `PointsLedger::debit($chore->assigned_user_id, $chore->points, reason: chore_uncompleted, reference_id: $chore->id)` — compensating row with same `reference_id`, new `reason` enum value.
4. Dispatch `ChoreUncompleted($chore->id, $chore->assigned_user_id, $actor->id)`.

The original positive row is not updated or deleted. Ledger remains append-only.

### 5.7 Pages
- `/chores` — everyone. 7-day agenda grouped by day; overdue chores (`due_at < now() AND completed_at IS NULL`) pinned at the top in red. Complete/un-complete buttons per row, gated by policy. Top-of-page "New chore" button visible to adults.
- `/chores/templates` — adult-only. List + create + edit + deactivate templates.

---

## 6. Rewards Subsystem

### 6.1 `PointsLedger` service
Append-only. API:
- `credit(User $u, int $points, Reason $reason, ?int $refId, ?string $note = null): PointsLedgerEntry` — asserts `$points > 0`.
- `debit(User $u, int $points, Reason $reason, ?int $refId, ?string $note = null): PointsLedgerEntry` — asserts `$points > 0`; stores delta as negative.
- `balance(User $u): int` — `SUM(delta) WHERE user_id`.
- `reserved(User $u): int` — `SUM(r.cost_points) FROM reward_redemptions r JOIN rewards w ON r.reward_id = w.id WHERE r.user_id = ? AND r.status = 'requested'`. Computed on demand.
- `available(User $u): int` — `balance - reserved`. This is the number shown to kids and used for the request-time validation.

### 6.2 Reward catalog (`Livewire\Rewards\Catalog`)
CRUD adult-gated. Kids view the catalog and tap Request. `active = false` hides from kid view but preserves the row for historical redemption references. No images in MVP.

### 6.3 Redemption lifecycle
**Request** (kid on kiosk, PIN-gated):
1. Policy + PIN gate.
2. Validate `reward.active && PointsLedger::available(kid) >= reward.cost_points`.
3. Insert `reward_redemptions` row: `status = requested`, `requested_at = now()`.
4. Dispatch `RewardRequested($redemptionId, $userId, $rewardId)`.
5. **No ledger write** at this stage; "reserved" is a computed overlay on balance.

**Decide** (`Livewire\Rewards\Approvals`, adult):
- **Approve** — transaction: re-check `available(kid) >= cost`. If fails, error with "Balance changed — can no longer afford this." If passes: `status = approved`, `decided_at = now()`, `decided_by_user_id`; `PointsLedger::debit(kid, cost, reward_redeemed, redemption.id)`; dispatch `RewardDecided($redemptionId, 'approved', $adultId)`.
- **Deny** — `status = denied`, `decided_at`, `decided_by_user_id`; no ledger write; dispatch `RewardDecided($redemptionId, 'denied', $adultId)`.
- **Approve & fulfill** shortcut — approve path as above, then immediately flip `status = fulfilled` and dispatch `RewardFulfilled` after `RewardDecided`.

**Fulfill** (`Livewire\Rewards\Fulfillment`, adult): status flip only, no ledger. For delayed rewards ("movie on Saturday"). Dispatches `RewardFulfilled($redemptionId, $userId, $adultId)`.

### 6.4 Adjustments (`Livewire\Rewards\Adjustment`)
Adult-only modal, opened from user profile or from "Give points" buttons on `/chores` and `/rewards`. Target user + signed integer delta + required note. Writes `points_ledger` row with `reason = adjustment`, `reference_id = null`, `note` populated. Dispatches `PointsAdjusted($userId, $delta, $note, $adultId)`. Same mechanism covers bonus points (`delta > 0`) and penalties (`delta < 0`).

### 6.5 Pages
- `/rewards` — everyone. Catalog + own balance + Request buttons. Kids see own points only; adults see a kid-selector at the top.
- `/rewards/approvals` — adult-only. Pending (`requested`) redemptions, newest first, with Approve / Deny / Approve & Fulfill actions.
- `/rewards/fulfillment` — adult-only. Approved-but-unfulfilled queue. Separate page (not a tab on approvals) to keep the "needs decision" queue visually clean.

---

## 7. Calendar Subsystem

### 7.1 Page layout (`/calendar`)
Two stacked Livewire components:
- `Livewire\Calendar\MonthStrip` — horizontal month view of the currently-selected month, arrows for prev/next, "today" ring, dots on days that have events (any event touching that day, respecting multi-day spans). Tap a day to filter the agenda below.
- `Livewire\Calendar\Agenda` — list grouped by day.

Agenda defaults to next 30 days. Range selector: 7 / 30 / 90. State on the component, not the URL (no deep-link requirement in MVP).

Day headers: `"Today · Thu Apr 23"`, `"Tomorrow · Fri Apr 24"`, `"Mon Apr 27"` for farther dates. Within a day: all-day events first, then timed events sorted by `start_at`.

Each event row: 4px category color stripe (left border) · title · time (`"7:00 PM"` / `"All day"` / `"Fri 7 PM → Sun 3 PM"`) · attendee avatars (max 4 with `+N` overflow) · location (truncated to ~20 chars with tooltip). Tap → edit modal if policy allows, read-only detail otherwise.

Add button: FAB bottom-right on phone, top-right button on tablet. Opens `Livewire\Calendar\EventForm` as a modal.

### 7.2 Multi-day spans
Displayed as a single row on their start date with `"Fri 7 PM → Sun 3 PM"` formatting. **Not repeated on days 2..N in the agenda list.** The month strip shows dots on every day the event covers (so coverage remains visible). Continuous multi-day bar rendering is grid territory — deferred.

### 7.3 Event form (`Livewire\Calendar\EventForm`)
Fields:
- `title` — required.
- `start_at` — datetime input, required.
- `all_day` — toggle. When on: time inputs hide; `start_at` stored at 00:00 and `end_at` at 23:59:59 in household TZ.
- `end_at` — optional. Defaults to `start_at + 1 hour` on save when empty and `all_day = false`. Validation: `end_at >= start_at`.
- `category_id` — dropdown of seeded categories plus "None".
- `location` — optional, free text.
- `description` — optional, textarea.
- `attendees` — checkboxes of all non-system users. Empty selection is valid and displays as "Everyone" (simpler than forcing a select-all).

Submit dispatches `EventCreated` / `EventUpdated`. Delete dispatches `EventDeleted`. Delete also cascades `event_attendees` per spec §6.8.

### 7.4 Permissions
| Action | Adult | Kid (settings.calendar.kids_can_create_events = true) | Kid (setting = false) |
|---|---|---|---|
| View events | ✓ | ✓ | ✓ |
| Create event | ✓ | ✓ | ✗ |
| Edit / delete any event | ✓ | ✗ | ✗ |
| Edit / delete own event | — | ✓ | ✗ |

Kiosk create/edit/delete actions PIN-gate per §11. View does not.

---

## 8. Grocery Subsystem

### 8.1 Page layout (`/grocery`)
Single Livewire root `Livewire\Grocery\List` with an embedded `QuickAdd` at the top:

1. **Quick-add input** — sticky, full-width.
2. **Chip row** — shown only when input is empty; top 10 recent distinct names from `GroceryAutocomplete::suggest('')`; one-tap add.
3. **Active list** — open items (`completed_at IS NULL`), newest first. Checkbox · name · small "added by X" annotation.
4. **Done today** — collapsible header, open by default. Items with `completed_at >= now() - 24h`, strikethrough + muted. Un-check to reopen (within 24h only).
5. **Show completed** toggle — reveals items 24h–30d old, read-only (no reopen after 24h to keep the UI model simple).

### 8.2 Autocomplete (`GroceryAutocomplete` service)
- Query: `SELECT name, MAX(created_at) AS last_used_at FROM grocery_items WHERE LOWER(name) LIKE LOWER(? || '%') GROUP BY LOWER(name) ORDER BY last_used_at DESC LIMIT 20`.
- Prefix match (leading `%` omitted). Infix can be added post-dogfood if prefix proves too restrictive; it's a one-line change.
- Empty query returns top 20 by recency (used for both an empty dropdown and the chip row).

### 8.3 Add flow (`Livewire\Grocery\QuickAdd`)
`wire:model.live.debounce.200ms` on the input renders the dropdown. On Enter / Add tap:
1. Normalize: trim, collapse internal whitespace, preserve original casing for display.
2. Dup check against **open items only**: `WHERE completed_at IS NULL AND LOWER(name) = LOWER(?)`.
3. Dup exists → clear input, show 2-second inline "Already on the list." **Do not dispatch an event.**
4. No dup → insert row with `added_by_user_id = acting user`, dispatch `GroceryItemAdded($itemId, $name, $addedByUserId)`.

Clicking an autocomplete suggestion fills the input and immediately submits (two-tap pattern on kiosk is avoidable annoyance).

### 8.4 Complete / reopen / cleanup
- Check → `completed_at = now()`, dispatch `GroceryItemCompleted($itemId, $completedByUserId)`.
- Un-check within 24h of `completed_at` → `completed_at = null`, dispatch `GroceryItemReopened($itemId, $reopenedByUserId)`. Beyond 24h, re-open button is absent; users re-add (and the open-dup check naturally permits it since the old row is past the visible-to-active window).
- `GroceryCleanup` service + `grocery:cleanup` artisan command scheduled daily at 03:00: `DELETE FROM grocery_items WHERE completed_at < now() - INTERVAL '30 days'` (SQLite flavor: `completed_at < datetime('now', '-30 days')`).

### 8.5 Permissions
- View: anyone.
- Add: anyone; kid add gated by `settings.grocery.kids_can_add`.
- Complete / reopen: anyone who can view (the whole family is tidying up at the store).
- **No delete UI in 1B.** Intentional — mistakes get fixed by completing.

---

## 9. Broadcast Events (defined in 1B, not yet broadcasting)

### 9.1 Event class pattern
Plain PHP class + `Dispatchable` trait. No `ShouldBroadcast` in 1B.

```php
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

1C adds `implements ShouldBroadcast`, `broadcastOn(): array { return [new Channel('household')]; }`, and `broadcastWith()` for any client-consumable payload shaping. The 1B → 1C diff per event is ~8 lines.

### 9.2 Full inventory (13 classes)
Household-channel events per spec §9.1 plus the additions driven by our design decisions.

| Event | Dispatched from | Payload |
|---|---|---|
| `ChoreAdded` | `ChoreScheduler`, `AdHocForm` | `choreId`, `assigneeId`, `dueAt`, `source` (`template`\|`ad_hoc`) |
| `ChoreCompleted` | `ChoreCompletion::complete` | `choreId`, `assigneeId`, `completedByUserId` |
| `ChoreUncompleted` | `ChoreCompletion::uncomplete` | `choreId`, `assigneeId`, `uncompletedByUserId` |
| `RewardRequested` | redemption request | `redemptionId`, `userId`, `rewardId` |
| `RewardDecided` | approve / deny | `redemptionId`, `decision` (`approved`\|`denied`), `decidedByUserId` |
| `RewardFulfilled` | fulfill | `redemptionId`, `userId`, `decidedByUserId` |
| `PointsAdjusted` | adjustment action | `userId`, `delta`, `note`, `adjustedByUserId` |
| `EventCreated` | event form save | `eventId`, `createdByUserId` |
| `EventUpdated` | event form save | `eventId` |
| `EventDeleted` | delete action | `eventId` |
| `GroceryItemAdded` | quick-add | `itemId`, `name`, `addedByUserId` |
| `GroceryItemCompleted` | checkbox | `itemId`, `completedByUserId` |
| `GroceryItemReopened` | un-check within 24h | `itemId`, `reopenedByUserId` |

### 9.3 Test contract
Every Pest feature test for a mutation asserts `Event::dispatched($class, $matcher)`. This is what turns 1C from a scavenger hunt into a wiring task.

---

## 10. Authorization and PIN Gating

### 10.1 Policies
Nine policies, registered in `AppServiceProvider`. Each consults `SettingsService` for dynamic kid-toggle reads. Policies enforce role + ownership rules from spec §7.4; they do **not** enforce PIN gating (§10.2).

| Policy | Rules |
|---|---|
| `ChorePolicy` | `view`: any · `complete`: assignee OR adult · `uncomplete`: (assignee within 5 min) OR adult |
| `ChoreTemplatePolicy` | `viewAny`: any · `create` / `update` / `delete`: adult |
| `RewardPolicy` | `viewAny`: any · `create` / `update` / `delete`: adult |
| `RedemptionPolicy` | `viewOwn`: kid for own · `viewAll`: adult · `request`: self (kid gated by `settings.chores.kids_can_request_rewards`) · `decide` / `fulfill`: adult |
| `EventPolicy` | `viewAny`: any · `create`: adult OR (kid AND `settings.calendar.kids_can_create_events`) · `update` / `delete`: adult OR owner-kid |
| `GroceryItemPolicy` | `viewAny`: any · `create`: adult OR (kid AND `settings.grocery.kids_can_add`) · `complete` / `reopen`: any |
| `LedgerPolicy` | `adjust`: adult |

### 10.2 Kiosk PIN gate (sensitive actions)
Reuses 1A's `KioskSession` + PIN prompt UI + rate-limit lockout. New helper:

```php
KioskPinGate::ensure('reward.request');
```

Called at the top of the Livewire action method. Behavior:
- No-op if: not a kiosk device, acting user is adult, acting user is null, `settings.kiosk.require_pin_for_sensitive_actions = false`, or acting kid has no PIN set.
- Otherwise: check the kiosk session for a recent successful PIN verification (within 30 seconds). If present → no-op. If absent → throw `PinRequiredException`, caught at the Livewire layer to open the PIN modal, which on success replays the action.

Gated action keys in 1B:
- `reward.request` — redemption request
- `chore.uncomplete` — un-completing a chore (kid within 5 min only; adults on kiosk use maintenance mode)
- `event.create`, `event.update`, `event.delete` — calendar mutations
- `own.edit`, `own.delete` — editing/deleting anything the acting kid previously created

Not gated (keep the kiosk tappy):
- Tap own avatar to become acting user
- Complete own chore
- Add / complete / reopen grocery items
- View anything

Adults on kiosks use maintenance mode (adult password) per spec §7.5 — unchanged from 1A.

---

## 11. Routes and Navigation

### 11.1 Routes
All new routes share the middleware stack used by `/` in 1A. Page-level access control is enforced by policy + view (403 page for unauthorized), not middleware (no redirect loops).

```php
Route::middleware(['web', 'skynet.setup', 'skynet.device', 'skynet.acting'])->group(function () {
    Route::get('/',                    Dashboard\Placeholder::class)   ->name('home');
    Route::get('/chores',              Chores\Index::class)            ->name('chores.index');
    Route::get('/chores/templates',    Chores\Templates::class)        ->name('chores.templates');      // adult-only via policy
    Route::get('/rewards',             Rewards\Catalog::class)         ->name('rewards.index');
    Route::get('/rewards/approvals',   Rewards\Approvals::class)       ->name('rewards.approvals');     // adult-only via policy
    Route::get('/rewards/fulfillment', Rewards\Fulfillment::class)     ->name('rewards.fulfillment');   // adult-only via policy
    Route::get('/calendar',            Calendar\Index::class)          ->name('calendar.index');
    Route::get('/grocery',             Grocery\Index::class)           ->name('grocery.index');
});
```

Existing `/setup`, `/register-device`, and Breeze auth routes are untouched.

### 11.2 Navigation shell
The placeholder dashboard from 1A grows a real nav so all routes are reachable. Visibility:

- **Anyone** (kiosk acting-as-kid, personal adult, personal no-auth): Home · Chores · Grocery · Calendar · Rewards
- **Adult (requires real `auth()->user()->isAdult()`, not just acting):** adds Templates · Approvals · Fulfillment · "Give points" quick action

Layout: horizontal top nav ≥ tablet, collapsible hamburger on phone. Tailwind stock navbar pattern. Nav component reads auth + acting user from the request on each render — same data source as policies.

---

## 12. Testing

### 12.1 Unit (Pest, `tests/Unit`)
- `ChoreSchedulerTest` — each `cadence_type`, window enumeration, missed-tick catchup capping, title/points denormalization.
- `RotationAdvancerTest` — no-history start, wrap-around, user removed from rotation, user deleted from `users`, empty rotation.
- `PointsLedgerTest` — credit/debit sign enforcement, balance math, `reserved` computation, `available` under pending redemptions.
- `GroceryAutocompleteTest` — recency ordering, case-insensitive grouping, prefix behavior, empty-query ranking.

### 12.2 Policies (Pest, `tests/Feature/Policies`)
One file per policy, settings-state parameterized via Pest datasets:
```php
dataset('kids_can_add_grocery', [[true, true], [false, false]]);
it('permits add per setting', fn($val, $expected) => /*…*/)->with('kids_can_add_grocery');
```
Covers every row of spec §7.4 times every relevant kid-toggle state.

### 12.3 Features (Pest, `tests/Feature`)
Every Livewire public action:
- Executes the action
- Asserts DB state (row created / updated / deleted; ledger row with correct delta + reason; redemption status transition; grocery dup rejected)
- Asserts `Event::dispatched($class, $matcher)` — the 1C-readiness contract

Cross-case: redemption approval race — two adults approving the same request twice → second receives "Balance changed — can no longer afford this."

### 12.4 Kiosk PIN gate (Pest, `tests/Feature/KioskPinGateTest`)
- `ensure()` is a no-op for: non-kiosk device, adult actor, null actor, setting off, kid with no PIN.
- `ensure()` throws `PinRequiredException` under the gated conditions.
- Respects 30s re-verify window.
- Integrates with 1A's 5-attempt rate-limit lockout.

### 12.5 Artisan commands
- `chores:generate` — `Artisan::call()` + `Carbon::setTestNow()` → verify idempotency, 7-day window rolling, missed-tick catchup one-day cap.
- `grocery:cleanup` — verify deletion threshold + that incomplete rows are never deleted.

### 12.6 Dusk browser (`tests/Browser`)
Two new tests in 1B. The other spec-listed Dusk flows either belong to 1A (device reg, kiosk acting-user) or are adequately covered by Livewire feature tests (grocery autocomplete, event create).
- `KidRewardFlowTest` — avatar tap → `/rewards` → Request → PIN modal → correct PIN → `requested` state → adult on separate device sees `/rewards/approvals` → Approve → ledger debit → kid's displayed balance drops.
- `ChoreCompletionLedgerTest` — scheduler-generated chore visible on `/chores` → assignee taps Done → ledger credit → balance on `/rewards` reflects.

### 12.7 Factories and seeders
New factories: `ChoreTemplateFactory`, `ChoreFactory`, `RewardFactory`, `RewardRedemptionFactory`, `PointsLedgerEntryFactory`, `EventFactory`, `EventAttendeeFactory`, `GroceryItemFactory`. Test-only seeder `WeekOfActivitySeeder` scripts a realistic week of state for feature tests that want environment rather than setup spam.

### 12.8 CI
In-memory SQLite workflow from 1A; unchanged. Migrations stay idempotent. `php artisan test` remains the one-command entry.

---

## 13. Error Handling

Extends spec §11 for the new surfaces:

- **Chore scheduler fails mid-run** — each template's generation is wrapped in its own try/catch; a failing template logs an error and the scheduler continues with remaining templates. Partial success is acceptable; the next run re-attempts.
- **Rotation resolves to no valid user** — logged as a warning (Laravel log, with template ID + rotation contents) and that template skips generation for the current run. Other templates continue. Surfaces as a future adult-facing diagnostics page; for 1B the log is the only trace.
- **Redemption approval race** — transaction re-checks available balance; second approver gets "Balance changed" toast + error; request stays `requested` and re-appears on approvals page.
- **Ledger writes never fail silently** — all writes are inside DB transactions with the parent action (complete, un-complete, approve, adjust). A DB error rolls back both the domain change and the ledger row.
- **Grocery dup on add** — inline "Already on the list." message; input clears; no event dispatched.
- **Multi-day event with `end_at < start_at`** — form validation error, save blocked.
- **Invalid `cadence_config` or `assignment_config` JSON** — validated at template create/edit; malformed shape rejects with field-specific errors.
- **PIN prompt cancelled** — action does not execute; form state preserved so the user can retry.

---

## 14. Build Sequence

Features ship in this order, each fully end-to-end (migration → model → factory → service → policy → Livewire component + view → Pest tests with event-dispatch assertions → route → nav entry) before moving to the next:

1. **Broadcast event class scaffolding** — all 13 `app/Events/*.php` classes created up-front as no-op Dispatchable data carriers. Cheap, and each feature can `Event::dispatch(new X(...))` from day one.
2. **Grocery** — smallest surface, exercises the broadcast-dispatch pattern end-to-end before heavier features.
3. **Calendar** — medium, independent of points/ledger.
4. **Chores + Rewards** — largest slice; nothing else depends on it. Build ledger + chore generation + completion first, then reward catalog, then redemption + approvals + fulfillment, then adjustments last.
5. **Navigation shell** — after all three feature areas have routes, wire the nav component and integrate into the placeholder dashboard layout.
6. **Dusk tests** — last, after all feature surfaces exist.

Rationale: build momentum with the cheapest feature; heavy feature's design doesn't carry the risk of "we got the broadcast pattern wrong halfway through" because the pattern is proven in grocery first. The scaffolding-first step ensures every mutation has an event class to dispatch on the first commit that touches its feature.

---

## 15. Decision Log

Decisions made during brainstorming (2026-04-23) that are not otherwise derivable from the spec:

- **1B ships standalone pages; widgets + real-time are 1C.** Dispatch domain events in 1B (plain `Dispatchable`, no `ShouldBroadcast`) so 1C is wiring, not retrofit. Every feature test asserts `Event::dispatched(...)`.
- **Ad-hoc chores are in 1B.** Table already supports; UI is cheap; use case hits week one.
- **Chore generation is a rolling 7-day window.** Daily scheduler run at 00:05 household-local, idempotent upsert keyed on `(template_id, due_at::date)`, missed-tick catchup capped at one day. 7-day window gives `/chores` a useful "this week" view.
- **Chore `title` and `points` freeze at generation.** Template edits affect future generations only. Enforced in service layer (no DB trigger).
- **Auto-credit on chore completion, always to the assignee.** No adult-approval step for completion. Un-complete is adult-or-assignee-within-5min, writes a compensating ledger row, does not modify the original row.
- **`chore_uncompleted` added to `PointsLedger::reason` enum.** Keeps audit trail self-describing vs. inferring from delta sign.
- **Rotation advancement is history-based, not stateful.** No `next_index` on templates. Scheduler queries the most recent chore for a template and picks the next rotation slot. Rotation list edits take effect immediately on the next generation.
- **Reward redemption debits the ledger on approval, not on request.** Kids' request-time validation uses `available = balance - reserved` where `reserved` is a computed sum over pending requests. Approval transaction re-checks `available >= cost` for race safety.
- **`fulfilled` status is preserved as a "delivered IRL" marker.** Adults get an "Approve & fulfill" one-tap shortcut for instant rewards.
- **Adults can issue `adjustment` ledger rows (bonus or penalty) with a required note.** Surfaced from user profile + "Give points" buttons on `/chores` and `/rewards`.
- **Calendar view is agenda + month strip.** Month grid is deferred; multi-day bar rendering is deferred.
- **Event form: empty attendees = "Everyone".** Simpler than forcing select-all.
- **Grocery add silently de-duplicates against open items.** Inline "Already on the list." message; no warning modal; no event dispatched on dup.
- **Grocery has no delete UI in MVP.** Completion is the mistake-fix. Hard-delete via the daily cleanup job at `completed_at < now() - 30 days`.
- **PIN-gated kiosk actions (for acting kids with PIN set, when setting is on):** request reward, un-complete chore, create/edit/delete event, edit/delete own-created items. Completing own chore is explicitly not gated.
- **Nav shell for 1B**: Home · Chores · Grocery · Calendar · Rewards (everyone); Templates · Approvals · Fulfillment · Give-points (adult-only real auth, not just acting).
