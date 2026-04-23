# SkyNet Plan 1A — Foundation & Auth Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Stand up the Laravel 11 + SQLite + Livewire skeleton behind SWAG with a working first-run setup wizard, adult login, device registration, kiosk acting-user mechanism, and a placeholder dashboard. End state: fresh `docker compose up` boots to `/setup`, you create a family and register a device, and subsequent visits land on a dashboard page that correctly identifies the device and acting user. No features yet — this is the spine for 1B/1C/1D.

**Architecture:** Monolithic Laravel 11 app with SQLite in WAL mode, served via php-fpm behind a minimal nginx inside the compose (SWAG fronts TLS). Device identity is a long-lived signed cookie checked by middleware. Adults use Breeze-provided login. Kiosk devices track an "acting user" in a short-lived server session, set by tapping an avatar; kid PINs gate sensitive actions. Setup wizard and device registration are Livewire components.

**Tech Stack:** PHP 8.3 · Laravel 11 · SQLite (WAL) · Livewire 3 · Alpine.js 3 · Tailwind CSS 3 (Breeze default) · Pest 2 · Laravel Breeze (Livewire variant) · Docker + docker-compose.

**Spec reference:** `docs/superpowers/specs/2026-04-22-skynet-design.md`. All section numbers referenced below come from that spec.

---

## End State Verification (read first)

When every task in this plan is complete, the following manual smoke test passes:

1. `docker compose up -d` on a fresh clone boots the app.
2. Visit `https://skynet.<your-domain>/` in a browser.
3. You're redirected to `/setup` because no users exist.
4. You complete the wizard: create first adult (email, password, name, color, emoji), add a second adult (optional), add three kids (with PINs for the older two), pick timezone, register the current browser as a device (e.g., name "Dad's phone", kind `personal`, owner = yourself).
5. You land on `/` — a placeholder dashboard that shows your device name and the logged-in user's name.
6. Log out, close the browser, revisit. You're at `/login`, log in again, land on `/`.
7. Open a second browser (private window) — treated as an unknown device → redirected to `/register-device`. Log in as the adult, name the device "Kitchen Wall", kind `kiosk`. You land on `/`.
8. On the kiosk view, five avatar bubbles show. Tap a kid's avatar → the page header updates to "Acting as: <name>". Wait five minutes idle → acting user resets.
9. `php artisan test` passes all tests.

---

## File Structure Map

Files created or modified across this plan (alphabetical within each section):

**Project root**
- `.dockerignore` — Docker build context filter
- `.env.example` — environment template
- `Dockerfile` — app image (php:8.3-fpm-alpine + composer + node deps pre-built)
- `docker-compose.yml` — local dev composition (app + web + placeholder services)
- `docker/nginx/default.conf` — nginx vhost pointing at php-fpm
- `docker/php/php.ini` — php runtime tweaks
- `README.md` — setup, run, and test instructions
- `phpunit.xml` — test config (sqlite :memory:)
- `pint.json` — code style config (Laravel default)
- `tailwind.config.js` — include Livewire paths
- `vite.config.js` — default Breeze config plus PWA scaffolding stub (real PWA in Plan 1D)

**Migrations** (database/migrations/)
- `0001_01_01_000000_create_users_table.php` — standard Laravel + our extra columns
- `0001_01_01_000001_create_cache_table.php` — Laravel default
- `0001_01_01_000002_create_jobs_table.php` — Laravel default
- `0001_01_01_000003_create_sessions_table.php` — Laravel default
- `2026_04_22_000100_create_settings_table.php`
- `2026_04_22_000200_create_event_categories_table.php`
- `2026_04_22_000300_create_devices_table.php`
- `2026_04_22_000400_create_dashboard_layouts_table.php`

**Models** (app/Models/)
- `User.php` — with role enum, avatar fields, pin hashing
- `Setting.php`
- `EventCategory.php`
- `Device.php`
- `DashboardLayout.php`

**Enums** (app/Enums/)
- `UserRole.php` — `adult` | `kid` | `system`
- `DeviceKind.php` — `kiosk` | `personal` | `tablet_personal`
- `DashboardPreset.php` — `kiosk_default` | `personal_default` | `tablet_default` | `custom`

**Services** (app/Services/)
- `SettingsService.php` — typed getter/setter over the key/value table
- `KioskSession.php` — server-side "who's acting on this kiosk" state, TTL-bound
- `LayoutPresetService.php` — returns the preset config JSON for a given `DeviceKind`

**Middleware** (app/Http/Middleware/)
- `RequireSetup.php` — redirect to `/setup` when `users.count() == 0`
- `EnsureDeviceRegistered.php` — redirect to `/register-device` when cookie missing/invalid
- `TrackActingUser.php` — attach the acting user to the request (from auth OR kiosk session)

**Livewire components** (app/Livewire/)
- `Setup/Wizard.php` — multi-step first-run wizard
- `Devices/Register.php` — device registration after setup
- `Kiosk/AvatarStrip.php` — avatar picker on kiosk pages
- `Kiosk/PinPrompt.php` — PIN entry for sensitive actions
- `Dashboard/Placeholder.php` — the minimal landing page for this plan

**Blade views** (resources/views/)
- `livewire/setup/wizard.blade.php`
- `livewire/devices/register.blade.php`
- `livewire/kiosk/avatar-strip.blade.php`
- `livewire/kiosk/pin-prompt.blade.php`
- `livewire/dashboard/placeholder.blade.php`
- `layouts/app.blade.php` — shared layout with Tailwind + Alpine + Livewire scripts

**Routes**
- `routes/web.php` — setup, register-device, dashboard routes grouped under middleware

**Config**
- `config/skynet.php` — app-specific config (device cookie name, kiosk timeouts, etc.)

**Seeders** (database/seeders/)
- `DatabaseSeeder.php` — runs the three below
- `SystemUserSeeder.php` — seeds the "Unassigned" system user
- `DefaultSettingsSeeder.php` — seeds household settings
- `EventCategorySeeder.php` — seeds School/Sports/Work/Family/Personal

**Factories** (database/factories/)
- `UserFactory.php` — with `adult()`, `kid()`, `system()` states

**Tests** (tests/)
- `tests/Feature/SetupWizardTest.php`
- `tests/Feature/DeviceRegistrationTest.php`
- `tests/Feature/AdultLoginTest.php`
- `tests/Feature/KioskActingUserTest.php`
- `tests/Feature/UserConstraintsTest.php`
- `tests/Feature/SettingsServiceTest.php`
- `tests/Unit/LayoutPresetServiceTest.php`
- `tests/Unit/KioskSessionTest.php`
- `tests/Browser/SkyNetSmokeTest.php` — Dusk, run manually against a real server

---

## Prerequisites (one-time, per dev machine)

You need PHP 8.3+, Composer, Node 20+, Docker, and Git. All tasks below assume you run commands from the project root.

---

## Task 1: Laravel 11 scaffold + Breeze (Livewire)

**Files:**
- Create: entire Laravel skeleton via installer
- Modify: none yet

- [ ] **Step 1: Create the Laravel app in-place**

The repo already exists (empty except for `docs/`). Scaffold Laravel into it by creating a tmp directory, running the installer, and merging:

```bash
cd /tmp
composer create-project laravel/laravel skynet-tmp "^11.0" --prefer-dist
rsync -a --exclude '.git' --exclude 'docs' --exclude '.gitignore' skynet-tmp/ /f/GIT/SkyNet/
rm -rf skynet-tmp
cd /f/GIT/SkyNet
```

- [ ] **Step 2: Install Breeze with Livewire stack**

```bash
composer require laravel/breeze --dev
php artisan breeze:install livewire --pest --no-interaction
npm install
npm run build
```

This adds login/register/forgot/reset flows using Livewire + Tailwind, and sets Pest as the test framework.

- [ ] **Step 3: Verify it boots**

```bash
php artisan serve &
sleep 2
curl -sI http://127.0.0.1:8000/ | head -1
kill %1
```

Expected: `HTTP/1.1 200 OK`.

- [ ] **Step 4: Verify tests pass out of the box**

```bash
php artisan test
```

Expected: All tests pass (Breeze ships a handful).

- [ ] **Step 5: Commit**

```bash
git add -A
git commit -m "chore: scaffold Laravel 11 + Breeze (Livewire) + Pest"
```

---

## Task 2: SQLite + WAL mode configuration

**Files:**
- Modify: `.env.example`
- Modify: `config/database.php`
- Create: `database/database.sqlite` (empty file)

- [ ] **Step 1: Point the default connection at SQLite**

In `.env.example`, replace the `DB_*` block with:

```env
DB_CONNECTION=sqlite
DB_DATABASE=/var/www/html/database/database.sqlite
DB_FOREIGN_KEYS=true
```

Then copy to `.env`:

```bash
cp .env.example .env
php artisan key:generate
```

For local (non-Docker) dev, override `DB_DATABASE` in `.env` to the absolute host path:

```bash
sed -i.bak 's|DB_DATABASE=.*|DB_DATABASE='"$(pwd)"'/database/database.sqlite|' .env
rm .env.bak
```

- [ ] **Step 2: Enable WAL mode on every connection**

Modify `config/database.php`. Find the `'sqlite'` connection array and change it to:

```php
'sqlite' => [
    'driver' => 'sqlite',
    'url' => env('DB_URL'),
    'database' => env('DB_DATABASE', database_path('database.sqlite')),
    'prefix' => '',
    'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true),
    'journal_mode' => 'WAL',
    'busy_timeout' => 5000,
    'synchronous' => 'NORMAL',
],
```

Laravel 11's SQLite driver honors `journal_mode`, `busy_timeout`, and `synchronous` directly.

- [ ] **Step 3: Create the SQLite file**

```bash
touch database/database.sqlite
```

- [ ] **Step 4: Run migrations and confirm WAL is active**

```bash
php artisan migrate
php -r 'echo (new PDO("sqlite:".__DIR__."/database/database.sqlite"))->query("PRAGMA journal_mode")->fetchColumn();' && echo
```

Expected: migrations run cleanly, the pragma prints `wal`.

- [ ] **Step 5: Commit**

```bash
git add .env.example config/database.php database/database.sqlite
git commit -m "chore: configure SQLite with WAL mode"
```

---

## Task 3: Pest test config (in-memory SQLite)

**Files:**
- Modify: `phpunit.xml`
- Modify: `tests/TestCase.php`
- Create: `tests/CreatesApplication.php` (if missing — Pest 2 usually has it in `tests/Pest.php`)

- [ ] **Step 1: Set the test database to `:memory:`**

In `phpunit.xml`, inside the `<php>` element, add or replace:

```xml
<env name="DB_CONNECTION" value="sqlite"/>
<env name="DB_DATABASE" value=":memory:"/>
<env name="DB_FOREIGN_KEYS" value="true"/>
```

Remove any existing `DB_CONNECTION` / `DB_DATABASE` test env vars that conflict.

- [ ] **Step 2: Force migrations to run for every test**

Edit `tests/Pest.php` (created by Breeze). At the top, after the `uses(...)` call for `TestCase`, add:

```php
uses(Illuminate\Foundation\Testing\RefreshDatabase::class)->in('Feature', 'Unit');
```

(If this line already exists from Breeze, leave it.)

- [ ] **Step 3: Run tests to verify the in-memory setup**

```bash
php artisan test
```

Expected: Same tests pass, but noticeably faster (no disk I/O).

- [ ] **Step 4: Commit**

```bash
git add phpunit.xml tests/Pest.php
git commit -m "test: use in-memory SQLite for tests"
```

---

## Task 4: `app/Enums` scaffolding + `UserRole`

**Files:**
- Create: `app/Enums/UserRole.php`
- Create: `tests/Unit/UserRoleEnumTest.php`

- [ ] **Step 1: Write the failing enum test**

Create `tests/Unit/UserRoleEnumTest.php`:

```php
<?php

use App\Enums\UserRole;

it('has three cases: adult, kid, system', function () {
    expect(UserRole::cases())->toHaveCount(3);
    expect(UserRole::Adult->value)->toBe('adult');
    expect(UserRole::Kid->value)->toBe('kid');
    expect(UserRole::System->value)->toBe('system');
});

it('classifies which roles can authenticate', function () {
    expect(UserRole::Adult->canAuthenticate())->toBeTrue();
    expect(UserRole::Kid->canAuthenticate())->toBeFalse();
    expect(UserRole::System->canAuthenticate())->toBeFalse();
});

it('classifies which roles appear in avatar pickers', function () {
    expect(UserRole::Adult->isHuman())->toBeTrue();
    expect(UserRole::Kid->isHuman())->toBeTrue();
    expect(UserRole::System->isHuman())->toBeFalse();
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=UserRoleEnumTest
```

Expected: FAIL — `App\Enums\UserRole` not found.

- [ ] **Step 3: Create the enum**

Create `app/Enums/UserRole.php`:

```php
<?php

namespace App\Enums;

enum UserRole: string
{
    case Adult = 'adult';
    case Kid = 'kid';
    case System = 'system';

    public function canAuthenticate(): bool
    {
        return $this === self::Adult;
    }

    public function isHuman(): bool
    {
        return $this === self::Adult || $this === self::Kid;
    }
}
```

- [ ] **Step 4: Run the test to confirm it passes**

```bash
php artisan test --filter=UserRoleEnumTest
```

Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add app/Enums/UserRole.php tests/Unit/UserRoleEnumTest.php
git commit -m "feat: add UserRole enum (adult/kid/system)"
```

---

## Task 5: Users migration + model

**Files:**
- Modify: `database/migrations/0001_01_01_000000_create_users_table.php` (Laravel default)
- Modify: `app/Models/User.php`
- Modify: `database/factories/UserFactory.php`
- Create: `tests/Feature/UserConstraintsTest.php`

- [ ] **Step 1: Write the failing user constraints test**

Create `tests/Feature/UserConstraintsTest.php`:

```php
<?php

use App\Enums\UserRole;
use App\Models\User;

it('creates an adult with email and password', function () {
    $user = User::factory()->adult()->create();

    expect($user->role)->toBe(UserRole::Adult);
    expect($user->email)->not->toBeNull();
    expect($user->password)->not->toBeNull();
    expect($user->avatar_color)->toMatch('/^#[0-9a-fA-F]{6}$/');
    expect($user->avatar_emoji)->not->toBeEmpty();
});

it('creates a kid with a hashed pin and no email', function () {
    $user = User::factory()->kid(pin: '1234')->create();

    expect($user->role)->toBe(UserRole::Kid);
    expect($user->email)->toBeNull();
    expect($user->password)->toBeNull();
    expect($user->pin)->not->toBe('1234');
    expect($user->verifyPin('1234'))->toBeTrue();
    expect($user->verifyPin('0000'))->toBeFalse();
});

it('creates the system user without authentication material', function () {
    $user = User::factory()->system()->create(['name' => 'Unassigned']);

    expect($user->role)->toBe(UserRole::System);
    expect($user->email)->toBeNull();
    expect($user->password)->toBeNull();
    expect($user->pin)->toBeNull();
});

it('rejects an adult saved without email', function () {
    expect(fn () => User::factory()->adult()->create(['email' => null]))
        ->toThrow(\InvalidArgumentException::class);
});

it('rejects a kid saved with an email', function () {
    expect(fn () => User::factory()->kid()->create(['email' => 'x@y.z']))
        ->toThrow(\InvalidArgumentException::class);
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=UserConstraintsTest
```

Expected: FAIL — several errors about missing columns and methods.

- [ ] **Step 3: Rewrite the users migration**

Open `database/migrations/0001_01_01_000000_create_users_table.php`. Replace the body of the `up()` method with:

```php
Schema::create('users', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->string('role')->index();
    $table->string('email')->unique()->nullable();
    $table->timestamp('email_verified_at')->nullable();
    $table->string('password')->nullable();
    $table->string('pin')->nullable();
    $table->string('avatar_color', 7); // #RRGGBB
    $table->string('avatar_emoji', 16);
    $table->date('birthday')->nullable();
    $table->rememberToken();
    $table->timestamps();
});
```

Leave the `password_reset_tokens` and `sessions` tables in the same file untouched.

- [ ] **Step 4: Rewrite the User model**

Replace the entire contents of `app/Models/User.php`:

```php
<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'role',
        'email',
        'password',
        'pin',
        'avatar_color',
        'avatar_emoji',
        'birthday',
    ];

    protected $hidden = [
        'password',
        'pin',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'birthday' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            $user->enforceRoleConstraints();
        });

        static::creating(function (User $user): void {
            if ($user->pin !== null && ! self::looksHashed($user->pin)) {
                $user->pin = Hash::make($user->pin);
            }
        });

        static::updating(function (User $user): void {
            if ($user->isDirty('pin') && $user->pin !== null && ! self::looksHashed($user->pin)) {
                $user->pin = Hash::make($user->pin);
            }
        });
    }

    public function verifyPin(string $plainPin): bool
    {
        if ($this->pin === null) {
            return false;
        }

        return Hash::check($plainPin, $this->pin);
    }

    private function enforceRoleConstraints(): void
    {
        $role = $this->role instanceof UserRole ? $this->role : UserRole::from($this->role);

        if ($role === UserRole::Adult && ($this->email === null || $this->password === null)) {
            throw new \InvalidArgumentException('Adults require email and password.');
        }

        if ($role === UserRole::Kid && ($this->email !== null || $this->password !== null)) {
            throw new \InvalidArgumentException('Kids cannot have email or password.');
        }

        if ($role === UserRole::System && ($this->email !== null || $this->password !== null || $this->pin !== null)) {
            throw new \InvalidArgumentException('System users cannot have email, password, or pin.');
        }
    }

    private static function looksHashed(string $value): bool
    {
        return str_starts_with($value, '$2y$') || str_starts_with($value, '$argon');
    }
}
```

- [ ] **Step 5: Rewrite the UserFactory with role states**

Replace the entire contents of `database/factories/UserFactory.php`:

```php
<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        // Default is adult. Override via ->kid() / ->system().
        return [
            'name' => fake()->firstName(),
            'role' => UserRole::Adult->value,
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => 'password',
            'pin' => null,
            'avatar_color' => '#' . Str::padLeft(dechex(random_int(0, 0xFFFFFF)), 6, '0'),
            'avatar_emoji' => fake()->randomElement(['🐶', '🐱', '🦊', '🐻', '🐼', '🦄']),
            'birthday' => null,
            'remember_token' => Str::random(10),
        ];
    }

    public function adult(): static
    {
        return $this->state(fn () => [
            'role' => UserRole::Adult->value,
        ]);
    }

    public function kid(?string $pin = null): static
    {
        return $this->state(fn () => [
            'role' => UserRole::Kid->value,
            'email' => null,
            'email_verified_at' => null,
            'password' => null,
            'pin' => $pin,
        ]);
    }

    public function system(): static
    {
        return $this->state(fn () => [
            'role' => UserRole::System->value,
            'email' => null,
            'email_verified_at' => null,
            'password' => null,
            'pin' => null,
        ]);
    }
}
```

- [ ] **Step 6: Run the test to confirm it passes**

```bash
php artisan test --filter=UserConstraintsTest
```

Expected: PASS (5 tests).

- [ ] **Step 7: Commit**

```bash
git add database/migrations/0001_01_01_000000_create_users_table.php app/Models/User.php database/factories/UserFactory.php tests/Feature/UserConstraintsTest.php
git commit -m "feat: users table with role enum and pin hashing"
```

---

## Task 6: Settings table + SettingsService

**Files:**
- Create: `database/migrations/2026_04_22_000100_create_settings_table.php`
- Create: `app/Models/Setting.php`
- Create: `app/Services/SettingsService.php`
- Create: `tests/Feature/SettingsServiceTest.php`

- [ ] **Step 1: Write the failing settings service test**

Create `tests/Feature/SettingsServiceTest.php`:

```php
<?php

use App\Services\SettingsService;

beforeEach(function () {
    $this->svc = app(SettingsService::class);
});

it('returns a default for an unknown key', function () {
    expect($this->svc->get('nope.nothing', 'fallback'))->toBe('fallback');
});

it('stores and retrieves scalar values', function () {
    $this->svc->set('grocery.kids_can_add', true);
    expect($this->svc->get('grocery.kids_can_add', false))->toBeTrue();

    $this->svc->set('kiosk.idle_timeout_seconds', 300);
    expect($this->svc->get('kiosk.idle_timeout_seconds', 0))->toBe(300);

    $this->svc->set('timezone', 'America/Chicago');
    expect($this->svc->get('timezone'))->toBe('America/Chicago');
});

it('stores and retrieves array values', function () {
    $this->svc->set('foo', ['a', 'b', 'c']);
    expect($this->svc->get('foo'))->toBe(['a', 'b', 'c']);
});

it('returns booleans with the boolean helper', function () {
    $this->svc->set('flag', true);
    expect($this->svc->bool('flag'))->toBeTrue();

    $this->svc->set('flag', false);
    expect($this->svc->bool('flag'))->toBeFalse();

    expect($this->svc->bool('missing', true))->toBeTrue();
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=SettingsServiceTest
```

Expected: FAIL — service class not found.

- [ ] **Step 3: Write the migration**

Create `database/migrations/2026_04_22_000100_create_settings_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->json('value');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
```

- [ ] **Step 4: Write the model**

Create `app/Models/Setting.php`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    protected function casts(): array
    {
        return ['value' => 'array'];
    }
}
```

Laravel's `array` cast JSON-encodes scalars wrapped in an array, so we need to wrap/unwrap in the service.

- [ ] **Step 5: Write the service**

Create `app/Services/SettingsService.php`:

```php
<?php

namespace App\Services;

use App\Models\Setting;

class SettingsService
{
    public function get(string $key, mixed $default = null): mixed
    {
        $row = Setting::find($key);

        if ($row === null) {
            return $default;
        }

        // We store values wrapped in a single-key array to preserve scalar types through JSON cast.
        return $row->value['v'] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        Setting::updateOrCreate(
            ['key' => $key],
            ['value' => ['v' => $value]],
        );
    }

    public function bool(string $key, bool $default = false): bool
    {
        $v = $this->get($key, $default);
        return is_bool($v) ? $v : (bool) $v;
    }
}
```

- [ ] **Step 6: Run the test to confirm it passes**

```bash
php artisan test --filter=SettingsServiceTest
```

Expected: PASS (4 tests).

- [ ] **Step 7: Commit**

```bash
git add database/migrations/2026_04_22_000100_create_settings_table.php app/Models/Setting.php app/Services/SettingsService.php tests/Feature/SettingsServiceTest.php
git commit -m "feat: settings table and SettingsService"
```

---

## Task 7: Event categories table + seeder

**Files:**
- Create: `database/migrations/2026_04_22_000200_create_event_categories_table.php`
- Create: `app/Models/EventCategory.php`
- Create: `database/seeders/EventCategorySeeder.php`
- Create: `tests/Feature/EventCategorySeederTest.php`

Event categories are MVP-level (Section 6.4 of the spec) and seeding them here means later plans can rely on them existing.

- [ ] **Step 1: Write the failing seeder test**

Create `tests/Feature/EventCategorySeederTest.php`:

```php
<?php

use App\Models\EventCategory;
use Database\Seeders\EventCategorySeeder;

it('seeds the five default categories with unique colors', function () {
    $this->seed(EventCategorySeeder::class);

    $names = EventCategory::pluck('name')->sort()->values()->all();
    expect($names)->toBe(['Family', 'Personal', 'School', 'Sports', 'Work']);

    $colors = EventCategory::pluck('color')->all();
    expect($colors)->toHaveCount(5)
        ->and(array_unique($colors))->toHaveCount(5);

    foreach ($colors as $color) {
        expect($color)->toMatch('/^#[0-9a-fA-F]{6}$/');
    }
});

it('is idempotent', function () {
    $this->seed(EventCategorySeeder::class);
    $this->seed(EventCategorySeeder::class);

    expect(EventCategory::count())->toBe(5);
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=EventCategorySeederTest
```

Expected: FAIL — class not found.

- [ ] **Step 3: Write the migration**

Create `database/migrations/2026_04_22_000200_create_event_categories_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('event_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('color', 7);
            $table->string('icon')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_categories');
    }
};
```

- [ ] **Step 4: Write the model**

Create `app/Models/EventCategory.php`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EventCategory extends Model
{
    protected $fillable = ['name', 'color', 'icon'];
}
```

- [ ] **Step 5: Write the seeder**

Create `database/seeders/EventCategorySeeder.php`:

```php
<?php

namespace Database\Seeders;

use App\Models\EventCategory;
use Illuminate\Database\Seeder;

class EventCategorySeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            ['name' => 'School',   'color' => '#4aa3ff', 'icon' => 'academic-cap'],
            ['name' => 'Sports',   'color' => '#7dd87d', 'icon' => 'trophy'],
            ['name' => 'Work',     'color' => '#ff9f4a', 'icon' => 'briefcase'],
            ['name' => 'Family',   'color' => '#9f7bff', 'icon' => 'home'],
            ['name' => 'Personal', 'color' => '#ffd24a', 'icon' => 'user'],
        ];

        foreach ($defaults as $cat) {
            EventCategory::updateOrCreate(['name' => $cat['name']], $cat);
        }
    }
}
```

- [ ] **Step 6: Run the test to confirm it passes**

```bash
php artisan test --filter=EventCategorySeederTest
```

Expected: PASS.

- [ ] **Step 7: Commit**

```bash
git add database/migrations/2026_04_22_000200_create_event_categories_table.php app/Models/EventCategory.php database/seeders/EventCategorySeeder.php tests/Feature/EventCategorySeederTest.php
git commit -m "feat: event_categories table and seeder"
```

---

## Task 8: Default settings + system user seeders

**Files:**
- Create: `database/seeders/DefaultSettingsSeeder.php`
- Create: `database/seeders/SystemUserSeeder.php`
- Modify: `database/seeders/DatabaseSeeder.php`
- Create: `tests/Feature/DefaultSettingsSeederTest.php`

- [ ] **Step 1: Write the failing seeder test**

Create `tests/Feature/DefaultSettingsSeederTest.php`:

```php
<?php

use App\Enums\UserRole;
use App\Models\User;
use App\Services\SettingsService;
use Database\Seeders\DefaultSettingsSeeder;
use Database\Seeders\SystemUserSeeder;

it('seeds expected household settings with defaults', function () {
    $this->seed(DefaultSettingsSeeder::class);
    $svc = app(SettingsService::class);

    expect($svc->bool('grocery.kids_can_add'))->toBeTrue();
    expect($svc->bool('calendar.kids_can_create_events'))->toBeFalse();
    expect($svc->bool('chores.kids_can_request_rewards'))->toBeTrue();
    expect($svc->bool('dashboard.show_overdue_publicly'))->toBeTrue();
    expect($svc->get('kiosk.acting_user_idle_timeout_seconds'))->toBe(300);
    expect($svc->bool('kiosk.require_pin_for_sensitive_actions'))->toBeTrue();
    expect($svc->get('timezone'))->toBe('UTC'); // placeholder; wizard writes actual TZ
});

it('seeds the Unassigned system user exactly once', function () {
    $this->seed(SystemUserSeeder::class);
    $this->seed(SystemUserSeeder::class);

    $count = User::where('role', UserRole::System->value)->count();
    expect($count)->toBe(1);

    $u = User::where('role', UserRole::System->value)->first();
    expect($u->name)->toBe('Unassigned');
    expect($u->email)->toBeNull();
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=DefaultSettingsSeederTest
```

Expected: FAIL — seeders not found.

- [ ] **Step 3: Write DefaultSettingsSeeder**

Create `database/seeders/DefaultSettingsSeeder.php`:

```php
<?php

namespace Database\Seeders;

use App\Services\SettingsService;
use Illuminate\Database\Seeder;

class DefaultSettingsSeeder extends Seeder
{
    public function run(SettingsService $settings): void
    {
        $defaults = [
            'grocery.kids_can_add'                     => true,
            'calendar.kids_can_create_events'          => false,
            'chores.kids_can_request_rewards'          => true,
            'dashboard.show_overdue_publicly'          => true,
            'kiosk.acting_user_idle_timeout_seconds'   => 300,
            'kiosk.require_pin_for_sensitive_actions'  => true,
            'timezone'                                 => 'UTC',
        ];

        foreach ($defaults as $key => $value) {
            if ($settings->get($key, '__missing__') === '__missing__') {
                $settings->set($key, $value);
            }
        }
    }
}
```

Note: only writes settings that don't already exist, so re-seeding preserves anything the wizard set.

- [ ] **Step 4: Write SystemUserSeeder**

Create `database/seeders/SystemUserSeeder.php`:

```php
<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class SystemUserSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['role' => UserRole::System->value, 'name' => 'Unassigned'],
            [
                'avatar_color' => '#888888',
                'avatar_emoji' => '👻',
            ],
        );
    }
}
```

- [ ] **Step 5: Register both in DatabaseSeeder**

Replace `database/seeders/DatabaseSeeder.php`:

```php
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SystemUserSeeder::class,
            DefaultSettingsSeeder::class,
            EventCategorySeeder::class,
        ]);
    }
}
```

- [ ] **Step 6: Run the test to confirm it passes**

```bash
php artisan test --filter=DefaultSettingsSeederTest
```

Expected: PASS.

- [ ] **Step 7: Confirm `php artisan db:seed` works end-to-end**

```bash
php artisan migrate:fresh --seed
```

Expected: succeeds, no errors.

- [ ] **Step 8: Commit**

```bash
git add database/seeders/DefaultSettingsSeeder.php database/seeders/SystemUserSeeder.php database/seeders/DatabaseSeeder.php tests/Feature/DefaultSettingsSeederTest.php
git commit -m "feat: default settings + system user seeders"
```

---

## Task 9: Devices & dashboard_layouts — migrations + enums

**Files:**
- Create: `app/Enums/DeviceKind.php`
- Create: `app/Enums/DashboardPreset.php`
- Create: `database/migrations/2026_04_22_000300_create_devices_table.php`
- Create: `database/migrations/2026_04_22_000400_create_dashboard_layouts_table.php`
- Create: `app/Models/Device.php`
- Create: `app/Models/DashboardLayout.php`
- Create: `database/factories/DeviceFactory.php`
- Create: `tests/Feature/DeviceModelTest.php`

- [ ] **Step 1: Write the failing device model test**

Create `tests/Feature/DeviceModelTest.php`:

```php
<?php

use App\Enums\DashboardPreset;
use App\Enums\DeviceKind;
use App\Models\DashboardLayout;
use App\Models\Device;
use App\Models\User;

it('creates a kiosk device with no owner', function () {
    $registrar = User::factory()->adult()->create();
    $device = Device::factory()->kiosk()->create([
        'registered_by_user_id' => $registrar->id,
    ]);

    expect($device->kind)->toBe(DeviceKind::Kiosk);
    expect($device->owner_user_id)->toBeNull();
    expect($device->registeredBy->id)->toBe($registrar->id);
});

it('creates a personal device with an owner', function () {
    $owner = User::factory()->adult()->create();
    $device = Device::factory()->personal()->create([
        'owner_user_id' => $owner->id,
        'registered_by_user_id' => $owner->id,
    ]);

    expect($device->kind)->toBe(DeviceKind::Personal);
    expect($device->owner->id)->toBe($owner->id);
});

it('has a one-to-one layout relation', function () {
    $owner = User::factory()->adult()->create();
    $device = Device::factory()->personal()->create(['owner_user_id' => $owner->id, 'registered_by_user_id' => $owner->id]);

    $layout = DashboardLayout::create([
        'device_id' => $device->id,
        'preset' => DashboardPreset::PersonalDefault->value,
        'config' => [['widget' => 'placeholder']],
    ]);

    expect($device->fresh()->layout->id)->toBe($layout->id);
    expect($device->fresh()->layout->config)->toBe([['widget' => 'placeholder']]);
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=DeviceModelTest
```

Expected: FAIL — classes not found.

- [ ] **Step 3: Create the enums**

Create `app/Enums/DeviceKind.php`:

```php
<?php

namespace App\Enums;

enum DeviceKind: string
{
    case Kiosk = 'kiosk';
    case Personal = 'personal';
    case TabletPersonal = 'tablet_personal';

    public function isKiosk(): bool
    {
        return $this === self::Kiosk;
    }

    public function requiresOwner(): bool
    {
        return $this !== self::Kiosk;
    }
}
```

Create `app/Enums/DashboardPreset.php`:

```php
<?php

namespace App\Enums;

enum DashboardPreset: string
{
    case KioskDefault = 'kiosk_default';
    case PersonalDefault = 'personal_default';
    case TabletDefault = 'tablet_default';
    case Custom = 'custom';

    public static function forKind(DeviceKind $kind): self
    {
        return match ($kind) {
            DeviceKind::Kiosk => self::KioskDefault,
            DeviceKind::Personal => self::PersonalDefault,
            DeviceKind::TabletPersonal => self::TabletDefault,
        };
    }
}
```

- [ ] **Step 4: Write the devices migration**

Create `database/migrations/2026_04_22_000300_create_devices_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('kind')->index();
            $table->foreignId('owner_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('registered_by_user_id')->constrained('users');
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
```

- [ ] **Step 5: Write the dashboard_layouts migration**

Create `database/migrations/2026_04_22_000400_create_dashboard_layouts_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('dashboard_layouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('preset');
            $table->json('config');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dashboard_layouts');
    }
};
```

- [ ] **Step 6: Write the Device model**

Create `app/Models/Device.php`:

```php
<?php

namespace App\Models;

use App\Enums\DeviceKind;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Device extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'kind',
        'owner_user_id',
        'registered_by_user_id',
        'last_seen_at',
    ];

    protected function casts(): array
    {
        return [
            'kind' => DeviceKind::class,
            'last_seen_at' => 'datetime',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by_user_id');
    }

    public function layout(): HasOne
    {
        return $this->hasOne(DashboardLayout::class);
    }
}
```

- [ ] **Step 7: Write the DashboardLayout model**

Create `app/Models/DashboardLayout.php`:

```php
<?php

namespace App\Models;

use App\Enums\DashboardPreset;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DashboardLayout extends Model
{
    protected $fillable = ['device_id', 'preset', 'config'];

    protected function casts(): array
    {
        return [
            'preset' => DashboardPreset::class,
            'config' => 'array',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }
}
```

- [ ] **Step 8: Write the DeviceFactory**

Create `database/factories/DeviceFactory.php`:

```php
<?php

namespace Database\Factories;

use App\Enums\DeviceKind;
use App\Models\Device;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class DeviceFactory extends Factory
{
    protected $model = Device::class;

    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true) . ' Device',
            'kind' => DeviceKind::Personal->value,
            'owner_user_id' => User::factory()->adult(),
            'registered_by_user_id' => User::factory()->adult(),
            'last_seen_at' => null,
        ];
    }

    public function kiosk(): static
    {
        return $this->state(fn () => [
            'kind' => DeviceKind::Kiosk->value,
            'owner_user_id' => null,
        ]);
    }

    public function personal(): static
    {
        return $this->state(fn () => [
            'kind' => DeviceKind::Personal->value,
        ]);
    }

    public function tabletPersonal(): static
    {
        return $this->state(fn () => [
            'kind' => DeviceKind::TabletPersonal->value,
        ]);
    }
}
```

- [ ] **Step 9: Run the test to confirm it passes**

```bash
php artisan test --filter=DeviceModelTest
```

Expected: PASS.

- [ ] **Step 10: Commit**

```bash
git add app/Enums/DeviceKind.php app/Enums/DashboardPreset.php database/migrations/2026_04_22_000300_create_devices_table.php database/migrations/2026_04_22_000400_create_dashboard_layouts_table.php app/Models/Device.php app/Models/DashboardLayout.php database/factories/DeviceFactory.php tests/Feature/DeviceModelTest.php
git commit -m "feat: devices and dashboard_layouts with enums and factories"
```

---

## Task 10: LayoutPresetService (preset JSON definitions)

**Files:**
- Create: `app/Services/LayoutPresetService.php`
- Create: `tests/Unit/LayoutPresetServiceTest.php`

Preset configs live in one place so later plans (1C) can extend the widget vocabulary without touching migrations.

- [ ] **Step 1: Write the failing test**

Create `tests/Unit/LayoutPresetServiceTest.php`:

```php
<?php

use App\Enums\DashboardPreset;
use App\Enums\DeviceKind;
use App\Services\LayoutPresetService;

it('returns a non-empty config for every preset', function () {
    $svc = new LayoutPresetService();

    foreach (DashboardPreset::cases() as $preset) {
        if ($preset === DashboardPreset::Custom) {
            continue;
        }

        $cfg = $svc->configFor($preset);
        expect($cfg)->toBeArray()->not->toBeEmpty();

        foreach ($cfg as $entry) {
            expect($entry)->toHaveKey('widget');
        }
    }
});

it('returns the placeholder widget for every preset in 1A', function () {
    $svc = new LayoutPresetService();
    foreach ([DashboardPreset::KioskDefault, DashboardPreset::PersonalDefault, DashboardPreset::TabletDefault] as $p) {
        $widgets = collect($svc->configFor($p))->pluck('widget');
        expect($widgets)->toContain('placeholder');
    }
});

it('maps device kind to preset correctly', function () {
    expect(DashboardPreset::forKind(DeviceKind::Kiosk))->toBe(DashboardPreset::KioskDefault);
    expect(DashboardPreset::forKind(DeviceKind::Personal))->toBe(DashboardPreset::PersonalDefault);
    expect(DashboardPreset::forKind(DeviceKind::TabletPersonal))->toBe(DashboardPreset::TabletDefault);
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=LayoutPresetServiceTest
```

Expected: FAIL — service not found.

- [ ] **Step 3: Implement the service**

Create `app/Services/LayoutPresetService.php`:

```php
<?php

namespace App\Services;

use App\Enums\DashboardPreset;

class LayoutPresetService
{
    /**
     * Returns the widget list for a preset.
     * In 1A, every preset contains only the `placeholder` widget —
     * the real widget vocabulary lands in plan 1C.
     */
    public function configFor(DashboardPreset $preset): array
    {
        return match ($preset) {
            DashboardPreset::KioskDefault => [
                ['widget' => 'placeholder', 'label' => 'Kitchen Kiosk'],
                ['widget' => 'avatar_strip'],
            ],
            DashboardPreset::PersonalDefault => [
                ['widget' => 'placeholder', 'label' => 'Personal'],
            ],
            DashboardPreset::TabletDefault => [
                ['widget' => 'placeholder', 'label' => 'Tablet'],
            ],
            DashboardPreset::Custom => [],
        };
    }
}
```

- [ ] **Step 4: Run the test to confirm it passes**

```bash
php artisan test --filter=LayoutPresetServiceTest
```

Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add app/Services/LayoutPresetService.php tests/Unit/LayoutPresetServiceTest.php
git commit -m "feat: LayoutPresetService with placeholder presets"
```

---

## Task 11: `config/skynet.php` + device cookie name

**Files:**
- Create: `config/skynet.php`

- [ ] **Step 1: Create the config**

Create `config/skynet.php`:

```php
<?php

return [
    'device' => [
        'cookie_name' => 'skynet_device',
        'cookie_days' => 365,
    ],
    'kiosk' => [
        // Overridable by settings table; config is the fallback for tests.
        'acting_user_idle_timeout_seconds' => 300,
        'maintenance_mode_idle_minutes' => 10,
        'pin_lockout_threshold' => 5,
        'pin_lockout_minutes' => 5,
    ],
];
```

- [ ] **Step 2: Clear & verify config**

```bash
php artisan config:clear
php -r 'echo config("skynet.device.cookie_name");' --define bootstrap=bootstrap/app.php 2>/dev/null || php artisan tinker --execute='echo config("skynet.device.cookie_name");'
```

Expected: `skynet_device` (tinker output may vary).

- [ ] **Step 3: Commit**

```bash
git add config/skynet.php
git commit -m "chore: add skynet config namespace"
```

---

## Task 12: EnsureDeviceRegistered middleware

**Files:**
- Create: `app/Http/Middleware/EnsureDeviceRegistered.php`
- Modify: `bootstrap/app.php`
- Create: `tests/Feature/EnsureDeviceRegisteredTest.php`

- [ ] **Step 1: Write the failing middleware test**

Create `tests/Feature/EnsureDeviceRegisteredTest.php`:

```php
<?php

use App\Models\Device;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::middleware(['web', 'skynet.device'])->get('/_test/device', function () {
        return response()->json(['device_id' => request()->attributes->get('skynet_device')?->id]);
    });
});

it('redirects to /register-device when no cookie is set', function () {
    $this->get('/_test/device')->assertRedirect('/register-device');
});

it('redirects when the cookie is present but the device no longer exists', function () {
    $payload = Crypt::encryptString(json_encode(['device_id' => 9999]));

    $this->withCookie(config('skynet.device.cookie_name'), $payload)
        ->get('/_test/device')
        ->assertRedirect('/register-device');
});

it('passes through when the cookie points at an existing device', function () {
    $adult = User::factory()->adult()->create();
    $device = Device::factory()->personal()->create([
        'owner_user_id' => $adult->id,
        'registered_by_user_id' => $adult->id,
    ]);

    $payload = Crypt::encryptString(json_encode(['device_id' => $device->id]));

    $this->withCookie(config('skynet.device.cookie_name'), $payload)
        ->get('/_test/device')
        ->assertOk()
        ->assertJson(['device_id' => $device->id]);
});

it('updates last_seen_at on successful pass-through', function () {
    $adult = User::factory()->adult()->create();
    $device = Device::factory()->personal()->create([
        'owner_user_id' => $adult->id,
        'registered_by_user_id' => $adult->id,
        'last_seen_at' => null,
    ]);

    $payload = Crypt::encryptString(json_encode(['device_id' => $device->id]));
    $this->withCookie(config('skynet.device.cookie_name'), $payload)->get('/_test/device');

    expect($device->fresh()->last_seen_at)->not->toBeNull();
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=EnsureDeviceRegisteredTest
```

Expected: FAIL — middleware alias unresolved.

- [ ] **Step 3: Write the middleware**

Create `app/Http/Middleware/EnsureDeviceRegistered.php`:

```php
<?php

namespace App\Http\Middleware;

use App\Models\Device;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Symfony\Component\HttpFoundation\Response;

class EnsureDeviceRegistered
{
    public function handle(Request $request, Closure $next): Response
    {
        $cookieName = config('skynet.device.cookie_name');
        $raw = $request->cookie($cookieName);

        $device = $this->resolveDevice($raw);

        if ($device === null) {
            return redirect('/register-device');
        }

        $device->forceFill(['last_seen_at' => now()])->saveQuietly();
        $request->attributes->set('skynet_device', $device);

        return $next($request);
    }

    private function resolveDevice(?string $raw): ?Device
    {
        if ($raw === null) {
            return null;
        }

        try {
            $payload = json_decode(Crypt::decryptString($raw), true, flags: JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            return null;
        }

        $id = $payload['device_id'] ?? null;
        if (! is_int($id)) {
            return null;
        }

        return Device::find($id);
    }
}
```

- [ ] **Step 4: Register the middleware alias**

Modify `bootstrap/app.php`. Find the `->withMiddleware(function (Middleware $middleware) { ... })` block. Inside it, add:

```php
$middleware->alias([
    'skynet.device' => \App\Http\Middleware\EnsureDeviceRegistered::class,
]);
```

If there's already an `->alias([...])` call, merge the entry into it.

- [ ] **Step 5: Run the test to confirm it passes**

```bash
php artisan test --filter=EnsureDeviceRegisteredTest
```

Expected: PASS (4 tests).

- [ ] **Step 6: Commit**

```bash
git add app/Http/Middleware/EnsureDeviceRegistered.php bootstrap/app.php tests/Feature/EnsureDeviceRegisteredTest.php
git commit -m "feat: EnsureDeviceRegistered middleware + device cookie"
```

---

## Task 13: RequireSetup middleware

**Files:**
- Create: `app/Http/Middleware/RequireSetup.php`
- Modify: `bootstrap/app.php`
- Create: `tests/Feature/RequireSetupTest.php`

- [ ] **Step 1: Write the failing middleware test**

Create `tests/Feature/RequireSetupTest.php`:

```php
<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::middleware(['web', 'skynet.setup'])->get('/_test/setup', fn () => response('ok'));
});

it('redirects to /setup when no human users exist', function () {
    // System user doesn't count.
    User::factory()->system()->create(['name' => 'Unassigned']);

    $this->get('/_test/setup')->assertRedirect('/setup');
});

it('allows through when at least one adult exists', function () {
    User::factory()->adult()->create();

    $this->get('/_test/setup')->assertOk();
});

it('does not redirect when already on /setup', function () {
    // Simulate being on /setup by registering that route explicitly.
    Route::middleware(['web', 'skynet.setup'])->get('/setup', fn () => response('wizard'));

    $this->get('/setup')->assertOk();
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=RequireSetupTest
```

Expected: FAIL — middleware alias unresolved.

- [ ] **Step 3: Write the middleware**

Create `app/Http/Middleware/RequireSetup.php`:

```php
<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireSetup
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->setupComplete()) {
            return $next($request);
        }

        if ($request->is('setup') || $request->is('setup/*')) {
            return $next($request);
        }

        return redirect('/setup');
    }

    private function setupComplete(): bool
    {
        return User::whereIn('role', [UserRole::Adult->value, UserRole::Kid->value])->exists();
    }
}
```

- [ ] **Step 4: Register the middleware alias**

In `bootstrap/app.php`, extend the alias list:

```php
$middleware->alias([
    'skynet.device' => \App\Http\Middleware\EnsureDeviceRegistered::class,
    'skynet.setup'  => \App\Http\Middleware\RequireSetup::class,
]);
```

- [ ] **Step 5: Run the test to confirm it passes**

```bash
php artisan test --filter=RequireSetupTest
```

Expected: PASS (3 tests).

- [ ] **Step 6: Commit**

```bash
git add app/Http/Middleware/RequireSetup.php bootstrap/app.php tests/Feature/RequireSetupTest.php
git commit -m "feat: RequireSetup middleware (redirect to /setup when empty)"
```

---

## Task 14: KioskSession service

**Files:**
- Create: `app/Services/KioskSession.php`
- Create: `tests/Unit/KioskSessionTest.php`

The kiosk session tracks which family member tapped their avatar most recently, TTL-bound. We intentionally keep it in the *server* session (tied to the device cookie's session ID), not the client — so a refresh doesn't reset it and neither does closing/reopening the app.

- [ ] **Step 1: Write the failing unit test**

Create `tests/Unit/KioskSessionTest.php`:

```php
<?php

use App\Models\User;
use App\Services\KioskSession;

beforeEach(function () {
    session()->flush();
    $this->svc = app(KioskSession::class);
});

it('returns null acting user when nothing is set', function () {
    expect($this->svc->actingUser())->toBeNull();
});

it('sets and reads the acting user', function () {
    $kid = User::factory()->kid()->create();

    $this->svc->setActing($kid->id);

    $actor = $this->svc->actingUser();
    expect($actor)->not->toBeNull();
    expect($actor->id)->toBe($kid->id);
});

it('clears the acting user after idle timeout', function () {
    config()->set('skynet.kiosk.acting_user_idle_timeout_seconds', 60);
    $kid = User::factory()->kid()->create();

    $this->svc->setActing($kid->id);
    expect($this->svc->actingUser()->id)->toBe($kid->id);

    $this->travel(61)->seconds();

    expect($this->svc->actingUser())->toBeNull();
});

it('refreshes the timeout on explicit touch', function () {
    config()->set('skynet.kiosk.acting_user_idle_timeout_seconds', 60);
    $kid = User::factory()->kid()->create();

    $this->svc->setActing($kid->id);
    $this->travel(30)->seconds();
    $this->svc->touch();
    $this->travel(45)->seconds();

    expect($this->svc->actingUser()->id)->toBe($kid->id);
});

it('clears explicitly', function () {
    $kid = User::factory()->kid()->create();
    $this->svc->setActing($kid->id);
    $this->svc->clear();
    expect($this->svc->actingUser())->toBeNull();
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=KioskSessionTest
```

Expected: FAIL — service not found.

- [ ] **Step 3: Implement the service**

Create `app/Services/KioskSession.php`:

```php
<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\SettingsService;

class KioskSession
{
    private const SESSION_KEY_USER = 'skynet.kiosk.acting_user_id';
    private const SESSION_KEY_TIME = 'skynet.kiosk.acting_set_at';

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
        session()->forget([self::SESSION_KEY_USER, self::SESSION_KEY_TIME]);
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

- [ ] **Step 4: Run the test to confirm it passes**

```bash
php artisan test --filter=KioskSessionTest
```

Expected: PASS (5 tests).

- [ ] **Step 5: Commit**

```bash
git add app/Services/KioskSession.php tests/Unit/KioskSessionTest.php
git commit -m "feat: KioskSession service with idle timeout"
```

---

## Task 15: TrackActingUser middleware

**Files:**
- Create: `app/Http/Middleware/TrackActingUser.php`
- Modify: `bootstrap/app.php`
- Create: `tests/Feature/TrackActingUserMiddlewareTest.php`

The middleware attaches an `acting_user` attribute to the request: on personal devices this is `Auth::user()`; on kiosk devices it's `KioskSession::actingUser()`.

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/TrackActingUserMiddlewareTest.php`:

```php
<?php

use App\Models\Device;
use App\Models\User;
use App\Services\KioskSession;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::middleware(['web', 'skynet.device', 'skynet.acting'])->get('/_test/acting', function () {
        return response()->json([
            'acting_id' => request()->attributes->get('acting_user')?->id,
        ]);
    });
});

function cookieForDevice(Device $d): string {
    return Crypt::encryptString(json_encode(['device_id' => $d->id]));
}

it('sets acting_user from auth on a personal device', function () {
    $adult = User::factory()->adult()->create();
    $device = Device::factory()->personal()->create([
        'owner_user_id' => $adult->id,
        'registered_by_user_id' => $adult->id,
    ]);

    $this->actingAs($adult)
        ->withCookie(config('skynet.device.cookie_name'), cookieForDevice($device))
        ->get('/_test/acting')
        ->assertOk()
        ->assertJson(['acting_id' => $adult->id]);
});

it('sets acting_user from KioskSession on a kiosk device', function () {
    $adult = User::factory()->adult()->create();
    $kid = User::factory()->kid()->create();
    $device = Device::factory()->kiosk()->create(['registered_by_user_id' => $adult->id]);

    app(KioskSession::class)->setActing($kid->id);

    $this->withCookie(config('skynet.device.cookie_name'), cookieForDevice($device))
        ->get('/_test/acting')
        ->assertOk()
        ->assertJson(['acting_id' => $kid->id]);
});

it('leaves acting_user null on a kiosk with no selection', function () {
    $adult = User::factory()->adult()->create();
    $device = Device::factory()->kiosk()->create(['registered_by_user_id' => $adult->id]);

    $this->withCookie(config('skynet.device.cookie_name'), cookieForDevice($device))
        ->get('/_test/acting')
        ->assertOk()
        ->assertJson(['acting_id' => null]);
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=TrackActingUserMiddlewareTest
```

Expected: FAIL — alias unresolved.

- [ ] **Step 3: Write the middleware**

Create `app/Http/Middleware/TrackActingUser.php`:

```php
<?php

namespace App\Http\Middleware;

use App\Enums\DeviceKind;
use App\Models\Device;
use App\Services\KioskSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class TrackActingUser
{
    public function __construct(private KioskSession $kiosk) {}

    public function handle(Request $request, Closure $next): Response
    {
        /** @var Device|null $device */
        $device = $request->attributes->get('skynet_device');

        $acting = match (true) {
            $device?->kind === DeviceKind::Kiosk => $this->kiosk->actingUser(),
            default => Auth::user(),
        };

        $request->attributes->set('acting_user', $acting);

        if ($acting !== null && $device?->kind === DeviceKind::Kiosk) {
            $this->kiosk->touch();
        }

        return $next($request);
    }
}
```

- [ ] **Step 4: Register the alias**

In `bootstrap/app.php`, extend the alias list:

```php
$middleware->alias([
    'skynet.device'  => \App\Http\Middleware\EnsureDeviceRegistered::class,
    'skynet.setup'   => \App\Http\Middleware\RequireSetup::class,
    'skynet.acting'  => \App\Http\Middleware\TrackActingUser::class,
]);
```

- [ ] **Step 5: Run the test to confirm it passes**

```bash
php artisan test --filter=TrackActingUserMiddlewareTest
```

Expected: PASS (3 tests).

- [ ] **Step 6: Commit**

```bash
git add app/Http/Middleware/TrackActingUser.php bootstrap/app.php tests/Feature/TrackActingUserMiddlewareTest.php
git commit -m "feat: TrackActingUser middleware"
```

---

## Task 16: Setup Wizard Livewire component

**Files:**
- Create: `app/Livewire/Setup/Wizard.php`
- Create: `resources/views/livewire/setup/wizard.blade.php`
- Modify: `routes/web.php`
- Create: `tests/Feature/SetupWizardTest.php`

The wizard is a single Livewire component with a `step` property (1..5) and form state held across steps. On save it creates the adult(s), kids, settings, and the registering device, then logs the first adult in.

- [ ] **Step 1: Write the failing feature test**

Create `tests/Feature/SetupWizardTest.php`:

```php
<?php

use App\Enums\DeviceKind;
use App\Enums\UserRole;
use App\Livewire\Setup\Wizard;
use App\Models\Device;
use App\Models\User;
use App\Services\SettingsService;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(\Database\Seeders\SystemUserSeeder::class);
    $this->seed(\Database\Seeders\DefaultSettingsSeeder::class);
    $this->seed(\Database\Seeders\EventCategorySeeder::class);
});

it('shows the wizard when no humans exist', function () {
    $this->get('/setup')->assertOk()->assertSeeText('Welcome to SkyNet');
});

it('creates adults, kids, timezone, and first device in one submit', function () {
    Livewire::test(Wizard::class)
        ->set('firstAdult.name', 'Alex')
        ->set('firstAdult.email', 'alex@example.com')
        ->set('firstAdult.password', 'correct-horse-battery')
        ->set('firstAdult.avatar_color', '#4aa3ff')
        ->set('firstAdult.avatar_emoji', '🦊')
        ->call('advance')               // from step 1 (adult) to step 2 (extras)
        ->call('advance')               // skip extras
        ->set('kids', [
            ['name' => 'Jake',   'avatar_color' => '#7dd87d', 'avatar_emoji' => '🐶', 'pin' => '1234'],
            ['name' => 'Sophie', 'avatar_color' => '#ff9f4a', 'avatar_emoji' => '🐱', 'pin' => '5678'],
            ['name' => 'Emma',   'avatar_color' => '#9f7bff', 'avatar_emoji' => '🐻', 'pin' => ''],
        ])
        ->call('advance')               // to step 4 (tz)
        ->set('timezone', 'America/Chicago')
        ->call('advance')               // to step 5 (first device)
        ->set('firstDevice.name', "Alex's phone")
        ->set('firstDevice.kind', DeviceKind::Personal->value)
        ->call('finish')
        ->assertRedirect('/');

    expect(User::where('role', UserRole::Adult->value)->count())->toBe(1);
    expect(User::where('role', UserRole::Kid->value)->count())->toBe(3);

    $alex = User::where('email', 'alex@example.com')->first();
    expect(auth()->user()->id)->toBe($alex->id);

    $emma = User::where('name', 'Emma')->first();
    expect($emma->pin)->toBeNull();

    $jake = User::where('name', 'Jake')->first();
    expect($jake->verifyPin('1234'))->toBeTrue();

    $device = Device::first();
    expect($device->name)->toBe("Alex's phone");
    expect($device->kind)->toBe(DeviceKind::Personal);
    expect($device->owner_user_id)->toBe($alex->id);
    expect($device->layout)->not->toBeNull();

    expect(app(SettingsService::class)->get('timezone'))->toBe('America/Chicago');
});

it('blocks access to /setup after setup is complete', function () {
    User::factory()->adult()->create();

    $this->get('/setup')->assertRedirect('/');
});

it('validates required fields on step 1', function () {
    Livewire::test(Wizard::class)
        ->set('firstAdult.email', 'not-an-email')
        ->call('advance')
        ->assertHasErrors(['firstAdult.name', 'firstAdult.email', 'firstAdult.password']);
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=SetupWizardTest
```

Expected: FAIL — component and route not found.

- [ ] **Step 3: Write the Wizard component**

Create `app/Livewire/Setup/Wizard.php`:

```php
<?php

namespace App\Livewire\Setup;

use App\Enums\DashboardPreset;
use App\Enums\DeviceKind;
use App\Enums\UserRole;
use App\Models\DashboardLayout;
use App\Models\Device;
use App\Models\User;
use App\Services\LayoutPresetService;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Wizard extends Component
{
    public int $step = 1;

    public array $firstAdult = [
        'name' => '',
        'email' => '',
        'password' => '',
        'avatar_color' => '#4aa3ff',
        'avatar_emoji' => '🦊',
    ];

    public array $kids = [];

    public string $timezone = 'UTC';

    public array $firstDevice = [
        'name' => '',
        'kind' => DeviceKind::Personal->value,
    ];

    public function mount(): void
    {
        if (User::whereIn('role', [UserRole::Adult->value, UserRole::Kid->value])->exists()) {
            redirect('/');
            return;
        }

        $this->kids = [
            ['name' => '', 'avatar_color' => '#7dd87d', 'avatar_emoji' => '🐶', 'pin' => ''],
        ];
    }

    public function addKid(): void
    {
        $this->kids[] = ['name' => '', 'avatar_color' => '#888888', 'avatar_emoji' => '🐼', 'pin' => ''];
    }

    public function removeKid(int $index): void
    {
        unset($this->kids[$index]);
        $this->kids = array_values($this->kids);
    }

    public function advance(): void
    {
        match ($this->step) {
            1 => $this->validateStep1(),
            2 => null, // extras optional, no validation required
            3 => $this->validateKids(),
            4 => $this->validateTimezone(),
            default => null,
        };

        $this->step = min(5, $this->step + 1);
    }

    public function back(): void
    {
        $this->step = max(1, $this->step - 1);
    }

    public function finish(SettingsService $settings, LayoutPresetService $presets): void
    {
        $this->validateStep1();
        $this->validateKids();
        $this->validateTimezone();
        $this->validateFirstDevice();

        $adult = DB::transaction(function () use ($settings) {
            $adult = User::create([
                'name' => $this->firstAdult['name'],
                'role' => UserRole::Adult->value,
                'email' => $this->firstAdult['email'],
                'password' => $this->firstAdult['password'],
                'avatar_color' => $this->firstAdult['avatar_color'],
                'avatar_emoji' => $this->firstAdult['avatar_emoji'],
            ]);

            foreach ($this->kids as $k) {
                if (trim($k['name']) === '') {
                    continue;
                }
                User::create([
                    'name' => $k['name'],
                    'role' => UserRole::Kid->value,
                    'pin' => $k['pin'] !== '' ? $k['pin'] : null,
                    'avatar_color' => $k['avatar_color'],
                    'avatar_emoji' => $k['avatar_emoji'],
                ]);
            }

            $settings->set('timezone', $this->timezone);

            return $adult;
        });

        $kind = DeviceKind::from($this->firstDevice['kind']);

        $device = Device::create([
            'name' => $this->firstDevice['name'],
            'kind' => $kind->value,
            'owner_user_id' => $kind->requiresOwner() ? $adult->id : null,
            'registered_by_user_id' => $adult->id,
            'last_seen_at' => now(),
        ]);

        $preset = DashboardPreset::forKind($kind);
        DashboardLayout::create([
            'device_id' => $device->id,
            'preset' => $preset->value,
            'config' => $presets->configFor($preset),
        ]);

        Auth::login($adult, remember: true);

        Cookie::queue(
            config('skynet.device.cookie_name'),
            Crypt::encryptString(json_encode(['device_id' => $device->id])),
            60 * 24 * config('skynet.device.cookie_days'),
        );

        redirect('/');
    }

    public function render()
    {
        return view('livewire.setup.wizard');
    }

    private function validateStep1(): void
    {
        $this->validate([
            'firstAdult.name' => ['required', 'string', 'max:100'],
            'firstAdult.email' => ['required', 'email', Rule::unique('users', 'email')],
            'firstAdult.password' => ['required', 'string', 'min:8'],
            'firstAdult.avatar_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'firstAdult.avatar_emoji' => ['required', 'string', 'max:16'],
        ]);
    }

    private function validateKids(): void
    {
        $rules = [];
        foreach ($this->kids as $i => $k) {
            $rules["kids.$i.name"] = ['required', 'string', 'max:100'];
            $rules["kids.$i.avatar_color"] = ['required', 'regex:/^#[0-9a-fA-F]{6}$/'];
            $rules["kids.$i.avatar_emoji"] = ['required', 'string', 'max:16'];
            $rules["kids.$i.pin"] = ['nullable', 'digits:4'];
        }
        // Allow zero kids (blank-named rows are stripped at finish()).
        $filtered = array_filter($this->kids, fn ($k) => trim($k['name']) !== '');
        if ($filtered === []) {
            return;
        }

        $this->validate($rules);
    }

    private function validateTimezone(): void
    {
        $this->validate([
            'timezone' => ['required', 'timezone'],
        ]);
    }

    private function validateFirstDevice(): void
    {
        $this->validate([
            'firstDevice.name' => ['required', 'string', 'max:80'],
            'firstDevice.kind' => ['required', Rule::in(array_column(DeviceKind::cases(), 'value'))],
        ]);
    }
}
```

- [ ] **Step 4: Write the Blade view**

Create `resources/views/livewire/setup/wizard.blade.php`:

```blade
<div class="max-w-2xl mx-auto py-10 px-6">
    <h1 class="text-3xl font-bold mb-2">Welcome to SkyNet</h1>
    <p class="text-gray-600 mb-8">Let's set up your household. Step {{ $step }} of 5.</p>

    @if ($step === 1)
        <section class="space-y-4">
            <h2 class="text-xl font-semibold">First adult</h2>

            <label class="block">
                <span class="text-sm">Name</span>
                <input type="text" wire:model="firstAdult.name" class="mt-1 block w-full rounded border-gray-300">
                @error('firstAdult.name') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </label>

            <label class="block">
                <span class="text-sm">Email</span>
                <input type="email" wire:model="firstAdult.email" class="mt-1 block w-full rounded border-gray-300">
                @error('firstAdult.email') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </label>

            <label class="block">
                <span class="text-sm">Password</span>
                <input type="password" wire:model="firstAdult.password" class="mt-1 block w-full rounded border-gray-300">
                @error('firstAdult.password') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </label>

            <div class="grid grid-cols-2 gap-4">
                <label class="block">
                    <span class="text-sm">Avatar color</span>
                    <input type="color" wire:model="firstAdult.avatar_color" class="mt-1 block w-full h-10 rounded">
                </label>
                <label class="block">
                    <span class="text-sm">Emoji</span>
                    <input type="text" wire:model="firstAdult.avatar_emoji" class="mt-1 block w-full rounded border-gray-300" maxlength="4">
                </label>
            </div>
        </section>
    @elseif ($step === 2)
        <section class="space-y-4">
            <h2 class="text-xl font-semibold">Other adults (optional)</h2>
            <p class="text-sm text-gray-600">You can invite more adults later from settings.</p>
        </section>
    @elseif ($step === 3)
        <section class="space-y-4">
            <h2 class="text-xl font-semibold">Kids</h2>
            @foreach ($kids as $i => $kid)
                <div class="border rounded p-3 space-y-2">
                    <label class="block">
                        <span class="text-sm">Name</span>
                        <input type="text" wire:model="kids.{{ $i }}.name" class="mt-1 block w-full rounded border-gray-300">
                        @error("kids.$i.name") <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    </label>
                    <div class="grid grid-cols-3 gap-2">
                        <label class="block">
                            <span class="text-sm">Color</span>
                            <input type="color" wire:model="kids.{{ $i }}.avatar_color" class="mt-1 block w-full h-10 rounded">
                        </label>
                        <label class="block">
                            <span class="text-sm">Emoji</span>
                            <input type="text" wire:model="kids.{{ $i }}.avatar_emoji" class="mt-1 block w-full rounded border-gray-300" maxlength="4">
                        </label>
                        <label class="block">
                            <span class="text-sm">PIN (4 digits, optional)</span>
                            <input type="text" wire:model="kids.{{ $i }}.pin" class="mt-1 block w-full rounded border-gray-300" maxlength="4" inputmode="numeric">
                        </label>
                    </div>
                    <button type="button" wire:click="removeKid({{ $i }})" class="text-sm text-red-600">Remove kid</button>
                </div>
            @endforeach
            <button type="button" wire:click="addKid" class="text-sm text-blue-600">+ Add another kid</button>
        </section>
    @elseif ($step === 4)
        <section class="space-y-4">
            <h2 class="text-xl font-semibold">Timezone</h2>
            <label class="block">
                <span class="text-sm">IANA timezone (e.g. America/Chicago)</span>
                <input type="text" wire:model="timezone" class="mt-1 block w-full rounded border-gray-300">
                @error('timezone') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </label>
        </section>
    @elseif ($step === 5)
        <section class="space-y-4">
            <h2 class="text-xl font-semibold">Register this device</h2>
            <label class="block">
                <span class="text-sm">Device name (e.g. "Kitchen Wall" or "Alex's phone")</span>
                <input type="text" wire:model="firstDevice.name" class="mt-1 block w-full rounded border-gray-300">
                @error('firstDevice.name') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </label>
            <label class="block">
                <span class="text-sm">Device kind</span>
                <select wire:model="firstDevice.kind" class="mt-1 block w-full rounded border-gray-300">
                    <option value="personal">Personal (phone)</option>
                    <option value="tablet_personal">Personal tablet (iPad)</option>
                    <option value="kiosk">Kiosk (shared wall tablet)</option>
                </select>
                @error('firstDevice.kind') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </label>
        </section>
    @endif

    <div class="mt-8 flex justify-between">
        <button type="button" wire:click="back" @disabled($step === 1) class="px-4 py-2 rounded bg-gray-200 disabled:opacity-50">Back</button>
        @if ($step < 5)
            <button type="button" wire:click="advance" class="px-4 py-2 rounded bg-blue-600 text-white">Next</button>
        @else
            <button type="button" wire:click="finish" class="px-4 py-2 rounded bg-green-600 text-white">Finish setup</button>
        @endif
    </div>
</div>
```

- [ ] **Step 5: Register the route**

Modify `routes/web.php`. At the top, add:

```php
use App\Livewire\Setup\Wizard;
```

At the end of the file, append:

```php
Route::get('/setup', Wizard::class)->middleware(['web', 'skynet.setup'])->name('setup');
```

- [ ] **Step 6: Ensure `layouts.app` exists**

If `resources/views/layouts/app.blade.php` doesn't exist (Breeze's default layout is `layouts.guest` or `layouts.app` depending on version — Breeze Livewire creates `components/layouts/app.blade.php`), create it at `resources/views/layouts/app.blade.php`:

```blade
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'SkyNet' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="h-full bg-gray-50 text-gray-900 antialiased">
    {{ $slot }}
    @livewireScripts
</body>
</html>
```

- [ ] **Step 7: Run the test to confirm it passes**

```bash
php artisan test --filter=SetupWizardTest
```

Expected: PASS (4 tests).

- [ ] **Step 8: Commit**

```bash
git add app/Livewire/Setup/Wizard.php resources/views/livewire/setup/wizard.blade.php resources/views/layouts/app.blade.php routes/web.php tests/Feature/SetupWizardTest.php
git commit -m "feat: setup wizard Livewire component"
```

---

## Task 17: Device Registration Livewire component

**Files:**
- Create: `app/Livewire/Devices/Register.php`
- Create: `resources/views/livewire/devices/register.blade.php`
- Modify: `routes/web.php`
- Create: `tests/Feature/DeviceRegistrationTest.php`

Post-setup, a new browser reaching the app has no device cookie → `EnsureDeviceRegistered` redirects it to `/register-device`. The page requires an adult to authenticate, then names the device and picks a kind.

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/DeviceRegistrationTest.php`:

```php
<?php

use App\Enums\DeviceKind;
use App\Livewire\Devices\Register;
use App\Models\Device;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(\Database\Seeders\SystemUserSeeder::class);
    $this->seed(\Database\Seeders\DefaultSettingsSeeder::class);
    $this->seed(\Database\Seeders\EventCategorySeeder::class);
});

it('shows the registration page when no device cookie is set', function () {
    User::factory()->adult()->create(['email' => 'a@b.c', 'password' => 'password']);

    $this->get('/register-device')
        ->assertOk()
        ->assertSeeText('Register this device');
});

it('registers a personal device and redirects home', function () {
    $adult = User::factory()->adult()->create();

    Livewire::actingAs($adult)
        ->test(Register::class)
        ->set('email', $adult->email)
        ->set('password', 'password')
        ->set('name', 'Alex iPhone')
        ->set('kind', DeviceKind::Personal->value)
        ->call('register')
        ->assertRedirect('/');

    expect(Device::count())->toBe(1);
    $device = Device::first();
    expect($device->name)->toBe('Alex iPhone');
    expect($device->kind)->toBe(DeviceKind::Personal);
    expect($device->owner_user_id)->toBe($adult->id);
    expect($device->registered_by_user_id)->toBe($adult->id);
    expect($device->layout)->not->toBeNull();
});

it('registers a kiosk device with no owner', function () {
    $adult = User::factory()->adult()->create();

    Livewire::test(Register::class)
        ->set('email', $adult->email)
        ->set('password', 'password')
        ->set('name', 'Kitchen Wall')
        ->set('kind', DeviceKind::Kiosk->value)
        ->call('register')
        ->assertRedirect('/');

    $device = Device::first();
    expect($device->owner_user_id)->toBeNull();
    expect($device->kind)->toBe(DeviceKind::Kiosk);
});

it('rejects wrong password', function () {
    User::factory()->adult()->create(['email' => 'a@b.c']);

    Livewire::test(Register::class)
        ->set('email', 'a@b.c')
        ->set('password', 'wrong')
        ->set('name', 'X')
        ->set('kind', DeviceKind::Personal->value)
        ->call('register')
        ->assertHasErrors(['email']);

    expect(Device::count())->toBe(0);
});

it('rejects non-adult users', function () {
    User::factory()->kid(pin: '1234')->create(['name' => 'Jake']);
    $adult = User::factory()->adult()->create(['email' => 'mom@x.y']);

    Livewire::test(Register::class)
        ->set('email', 'nope@x.y')
        ->set('password', 'password')
        ->set('name', 'X')
        ->set('kind', DeviceKind::Personal->value)
        ->call('register')
        ->assertHasErrors(['email']);
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=DeviceRegistrationTest
```

Expected: FAIL.

- [ ] **Step 3: Write the component**

Create `app/Livewire/Devices/Register.php`:

```php
<?php

namespace App\Livewire\Devices;

use App\Enums\DashboardPreset;
use App\Enums\DeviceKind;
use App\Enums\UserRole;
use App\Models\DashboardLayout;
use App\Models\Device;
use App\Models\User;
use App\Services\LayoutPresetService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Register extends Component
{
    public string $email = '';
    public string $password = '';
    public string $name = '';
    public string $kind = DeviceKind::Personal->value;

    public function register(LayoutPresetService $presets): void
    {
        $this->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
            'name' => ['required', 'string', 'max:80'],
            'kind' => ['required', Rule::in(array_column(DeviceKind::cases(), 'value'))],
        ]);

        $user = User::where('email', $this->email)
            ->where('role', UserRole::Adult->value)
            ->first();

        if ($user === null || ! Hash::check($this->password, $user->password)) {
            $this->addError('email', 'Email or password is incorrect.');
            return;
        }

        $kind = DeviceKind::from($this->kind);

        $device = Device::create([
            'name' => $this->name,
            'kind' => $kind->value,
            'owner_user_id' => $kind->requiresOwner() ? $user->id : null,
            'registered_by_user_id' => $user->id,
            'last_seen_at' => now(),
        ]);

        $preset = DashboardPreset::forKind($kind);
        DashboardLayout::create([
            'device_id' => $device->id,
            'preset' => $preset->value,
            'config' => $presets->configFor($preset),
        ]);

        if (! Auth::check() && $kind->requiresOwner() && $device->owner_user_id === $user->id) {
            Auth::login($user, remember: true);
        }

        Cookie::queue(
            config('skynet.device.cookie_name'),
            Crypt::encryptString(json_encode(['device_id' => $device->id])),
            60 * 24 * config('skynet.device.cookie_days'),
        );

        redirect('/');
    }

    public function render()
    {
        return view('livewire.devices.register');
    }
}
```

- [ ] **Step 4: Write the Blade view**

Create `resources/views/livewire/devices/register.blade.php`:

```blade
<div class="max-w-md mx-auto py-10 px-6">
    <h1 class="text-2xl font-bold mb-4">Register this device</h1>
    <p class="text-gray-600 mb-6">An adult must authenticate to add a device.</p>

    <div class="space-y-4">
        <label class="block">
            <span class="text-sm">Adult email</span>
            <input type="email" wire:model="email" class="mt-1 block w-full rounded border-gray-300">
            @error('email') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </label>

        <label class="block">
            <span class="text-sm">Password</span>
            <input type="password" wire:model="password" class="mt-1 block w-full rounded border-gray-300">
            @error('password') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </label>

        <label class="block">
            <span class="text-sm">Device name (e.g. "Kitchen Wall")</span>
            <input type="text" wire:model="name" class="mt-1 block w-full rounded border-gray-300">
            @error('name') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </label>

        <label class="block">
            <span class="text-sm">Device kind</span>
            <select wire:model="kind" class="mt-1 block w-full rounded border-gray-300">
                <option value="personal">Personal (phone)</option>
                <option value="tablet_personal">Personal tablet (iPad)</option>
                <option value="kiosk">Kiosk (shared wall tablet)</option>
            </select>
        </label>

        <button type="button" wire:click="register" class="w-full px-4 py-2 rounded bg-blue-600 text-white">Register</button>
    </div>
</div>
```

- [ ] **Step 5: Register the route**

In `routes/web.php`, add:

```php
use App\Livewire\Devices\Register as DeviceRegister;

Route::get('/register-device', DeviceRegister::class)
    ->middleware(['web', 'skynet.setup'])
    ->name('devices.register');
```

Note: `skynet.device` middleware is NOT applied to this route — that would infinite-redirect.

- [ ] **Step 6: Run the test to confirm it passes**

```bash
php artisan test --filter=DeviceRegistrationTest
```

Expected: PASS (5 tests).

- [ ] **Step 7: Commit**

```bash
git add app/Livewire/Devices/Register.php resources/views/livewire/devices/register.blade.php routes/web.php tests/Feature/DeviceRegistrationTest.php
git commit -m "feat: device registration Livewire component"
```

---

## Task 18: Avatar strip Livewire component (kiosk)

**Files:**
- Create: `app/Livewire/Kiosk/AvatarStrip.php`
- Create: `resources/views/livewire/kiosk/avatar-strip.blade.php`
- Create: `tests/Feature/KioskActingUserTest.php`

- [ ] **Step 1: Write the failing feature test**

Create `tests/Feature/KioskActingUserTest.php`:

```php
<?php

use App\Enums\DeviceKind;
use App\Livewire\Kiosk\AvatarStrip;
use App\Models\Device;
use App\Models\User;
use App\Services\KioskSession;
use Livewire\Livewire;

it('lists only human users', function () {
    $adult = User::factory()->adult()->create(['name' => 'Mom']);
    $kid = User::factory()->kid()->create(['name' => 'Jake']);
    User::factory()->system()->create(['name' => 'Unassigned']);

    Livewire::test(AvatarStrip::class)
        ->assertSeeText('Mom')
        ->assertSeeText('Jake')
        ->assertDontSeeText('Unassigned');
});

it('sets acting user when an avatar is selected', function () {
    $kid = User::factory()->kid()->create(['name' => 'Jake']);

    Livewire::test(AvatarStrip::class)
        ->call('select', $kid->id);

    expect(app(KioskSession::class)->actingUser()->id)->toBe($kid->id);
});

it('clears acting user via clear action', function () {
    $kid = User::factory()->kid()->create();
    app(KioskSession::class)->setActing($kid->id);

    Livewire::test(AvatarStrip::class)
        ->call('clear');

    expect(app(KioskSession::class)->actingUser())->toBeNull();
});

it('shows the currently acting user as selected', function () {
    $kid = User::factory()->kid()->create(['name' => 'Jake']);
    app(KioskSession::class)->setActing($kid->id);

    Livewire::test(AvatarStrip::class)
        ->assertSet('actingId', $kid->id);
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=KioskActingUserTest
```

Expected: FAIL.

- [ ] **Step 3: Write the component**

Create `app/Livewire/Kiosk/AvatarStrip.php`:

```php
<?php

namespace App\Livewire\Kiosk;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\KioskSession;
use Livewire\Component;

class AvatarStrip extends Component
{
    public ?int $actingId = null;

    public function mount(KioskSession $kiosk): void
    {
        $this->actingId = $kiosk->actingUser()?->id;
    }

    public function select(int $userId, KioskSession $kiosk): void
    {
        $user = User::find($userId);
        if ($user === null || ! $user->role->isHuman()) {
            return;
        }

        $kiosk->setActing($user->id);
        $this->actingId = $user->id;
    }

    public function clear(KioskSession $kiosk): void
    {
        $kiosk->clear();
        $this->actingId = null;
    }

    public function render()
    {
        $users = User::whereIn('role', [UserRole::Adult->value, UserRole::Kid->value])
            ->orderBy('name')
            ->get(['id', 'name', 'avatar_color', 'avatar_emoji']);

        return view('livewire.kiosk.avatar-strip', [
            'users' => $users,
        ]);
    }
}
```

- [ ] **Step 4: Write the Blade view**

Create `resources/views/livewire/kiosk/avatar-strip.blade.php`:

```blade
<div class="flex items-center gap-3 p-3 bg-gray-900 text-white rounded">
    <span class="text-xs opacity-60 mr-2 uppercase tracking-wider">Who's using this?</span>

    @foreach ($users as $user)
        <button
            type="button"
            wire:click="select({{ $user->id }})"
            class="w-12 h-12 rounded-full flex items-center justify-center text-lg border-2 {{ $actingId === $user->id ? 'border-yellow-400 ring-2 ring-yellow-300' : 'border-transparent' }}"
            style="background: {{ $user->avatar_color }}"
            title="{{ $user->name }}"
        >
            {{ $user->avatar_emoji }}
        </button>
    @endforeach

    @if ($actingId !== null)
        <button type="button" wire:click="clear" class="ml-auto text-xs opacity-60 hover:opacity-100">Clear</button>
    @endif
</div>
```

- [ ] **Step 5: Run the test to confirm it passes**

```bash
php artisan test --filter=KioskActingUserTest
```

Expected: PASS (4 tests).

- [ ] **Step 6: Commit**

```bash
git add app/Livewire/Kiosk/AvatarStrip.php resources/views/livewire/kiosk/avatar-strip.blade.php tests/Feature/KioskActingUserTest.php
git commit -m "feat: kiosk avatar strip sets acting user"
```

---

## Task 19: PIN prompt component + rate limit

**Files:**
- Create: `app/Livewire/Kiosk/PinPrompt.php`
- Create: `resources/views/livewire/kiosk/pin-prompt.blade.php`
- Create: `tests/Feature/KioskPinPromptTest.php`

The prompt is not yet wired into any action (1B will hook it into reward redemption); here we just prove it works and rate-limits.

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/KioskPinPromptTest.php`:

```php
<?php

use App\Livewire\Kiosk\PinPrompt;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;

beforeEach(function () {
    Cache::flush();
});

it('confirms a correct pin', function () {
    $kid = User::factory()->kid(pin: '1234')->create();

    Livewire::test(PinPrompt::class, ['userId' => $kid->id])
        ->set('pin', '1234')
        ->call('verify')
        ->assertDispatched('pin.verified', userId: $kid->id);
});

it('rejects an incorrect pin and counts failures', function () {
    $kid = User::factory()->kid(pin: '1234')->create();

    Livewire::test(PinPrompt::class, ['userId' => $kid->id])
        ->set('pin', '0000')
        ->call('verify')
        ->assertHasErrors(['pin'])
        ->assertNotDispatched('pin.verified');
});

it('locks out after 5 consecutive failures', function () {
    $kid = User::factory()->kid(pin: '1234')->create();

    $component = Livewire::test(PinPrompt::class, ['userId' => $kid->id]);

    for ($i = 1; $i <= 5; $i++) {
        $component->set('pin', '0000')->call('verify');
    }

    $component->set('pin', '1234')->call('verify')
        ->assertHasErrors(['pin'])
        ->assertNotDispatched('pin.verified');
});

it('returns false for users with no pin', function () {
    $kid = User::factory()->kid()->create(); // no pin

    Livewire::test(PinPrompt::class, ['userId' => $kid->id])
        ->set('pin', '0000')
        ->call('verify')
        ->assertHasErrors(['pin']);
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=KioskPinPromptTest
```

Expected: FAIL.

- [ ] **Step 3: Write the component**

Create `app/Livewire/Kiosk/PinPrompt.php`:

```php
<?php

namespace App\Livewire\Kiosk;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Livewire\Component;

class PinPrompt extends Component
{
    public int $userId;
    public string $pin = '';

    public function mount(int $userId): void
    {
        $this->userId = $userId;
    }

    public function verify(): void
    {
        $this->validate([
            'pin' => ['required', 'digits:4'],
        ]);

        if ($this->isLockedOut()) {
            $this->addError('pin', 'Too many wrong attempts — try again in a few minutes.');
            return;
        }

        $user = User::find($this->userId);
        if ($user === null || $user->pin === null || ! $user->verifyPin($this->pin)) {
            $this->recordFailure();
            $this->addError('pin', 'Incorrect PIN.');
            return;
        }

        $this->resetFailures();
        $this->dispatch('pin.verified', userId: $user->id);
        $this->pin = '';
    }

    public function render()
    {
        return view('livewire.kiosk.pin-prompt');
    }

    private function cacheKey(): string
    {
        return "pin_failures_user:{$this->userId}";
    }

    private function isLockedOut(): bool
    {
        $threshold = (int) config('skynet.kiosk.pin_lockout_threshold', 5);
        return (int) Cache::get($this->cacheKey(), 0) >= $threshold;
    }

    private function recordFailure(): void
    {
        $minutes = (int) config('skynet.kiosk.pin_lockout_minutes', 5);
        Cache::put(
            $this->cacheKey(),
            ((int) Cache::get($this->cacheKey(), 0)) + 1,
            now()->addMinutes($minutes),
        );
    }

    private function resetFailures(): void
    {
        Cache::forget($this->cacheKey());
    }
}
```

- [ ] **Step 4: Write the Blade view**

Create `resources/views/livewire/kiosk/pin-prompt.blade.php`:

```blade
<div class="max-w-xs mx-auto p-6 bg-gray-100 rounded">
    <h3 class="text-lg font-semibold mb-3">Enter PIN</h3>
    <input
        type="text"
        inputmode="numeric"
        maxlength="4"
        wire:model="pin"
        class="block w-full text-2xl tracking-widest text-center rounded border-gray-300"
        autofocus
    >
    @error('pin') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
    <button
        type="button"
        wire:click="verify"
        class="mt-3 w-full px-4 py-2 rounded bg-blue-600 text-white"
    >Confirm</button>
</div>
```

- [ ] **Step 5: Run the test to confirm it passes**

```bash
php artisan test --filter=KioskPinPromptTest
```

Expected: PASS (4 tests).

- [ ] **Step 6: Commit**

```bash
git add app/Livewire/Kiosk/PinPrompt.php resources/views/livewire/kiosk/pin-prompt.blade.php tests/Feature/KioskPinPromptTest.php
git commit -m "feat: kiosk PIN prompt with rate-limit lockout"
```

---

## Task 20: Placeholder Dashboard page

**Files:**
- Create: `app/Livewire/Dashboard/Placeholder.php`
- Create: `resources/views/livewire/dashboard/placeholder.blade.php`
- Modify: `routes/web.php`
- Create: `tests/Feature/PlaceholderDashboardTest.php`

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/PlaceholderDashboardTest.php`:

```php
<?php

use App\Enums\DeviceKind;
use App\Models\Device;
use App\Models\User;
use App\Services\KioskSession;
use Illuminate\Support\Facades\Crypt;

beforeEach(function () {
    $this->seed(\Database\Seeders\SystemUserSeeder::class);
    $this->seed(\Database\Seeders\DefaultSettingsSeeder::class);
    $this->seed(\Database\Seeders\EventCategorySeeder::class);
});

function cookieForDevice2(Device $d): string {
    return Crypt::encryptString(json_encode(['device_id' => $d->id]));
}

it('shows the device name and authenticated user on a personal device', function () {
    $adult = User::factory()->adult()->create(['name' => 'Alex']);
    $device = Device::factory()->personal()->create([
        'name' => "Alex's phone",
        'owner_user_id' => $adult->id,
        'registered_by_user_id' => $adult->id,
    ]);

    $this->actingAs($adult)
        ->withCookie(config('skynet.device.cookie_name'), cookieForDevice2($device))
        ->get('/')
        ->assertOk()
        ->assertSeeText("Alex's phone")
        ->assertSeeText('Alex');
});

it('shows the avatar strip on a kiosk device', function () {
    $adult = User::factory()->adult()->create(['name' => 'Alex']);
    User::factory()->kid()->create(['name' => 'Jake']);
    $device = Device::factory()->kiosk()->create([
        'name' => 'Kitchen Wall',
        'registered_by_user_id' => $adult->id,
    ]);

    $this->withCookie(config('skynet.device.cookie_name'), cookieForDevice2($device))
        ->get('/')
        ->assertOk()
        ->assertSeeText('Kitchen Wall')
        ->assertSeeText('Jake')
        ->assertSeeText("Who's using this?");
});

it('reflects the acting user on a kiosk after selection', function () {
    $adult = User::factory()->adult()->create();
    $kid = User::factory()->kid()->create(['name' => 'Jake']);
    $device = Device::factory()->kiosk()->create(['registered_by_user_id' => $adult->id]);

    app(KioskSession::class)->setActing($kid->id);

    $this->withCookie(config('skynet.device.cookie_name'), cookieForDevice2($device))
        ->get('/')
        ->assertOk()
        ->assertSeeText('Acting as: Jake');
});
```

- [ ] **Step 2: Run it to confirm it fails**

```bash
php artisan test --filter=PlaceholderDashboardTest
```

Expected: FAIL.

- [ ] **Step 3: Write the component**

Create `app/Livewire/Dashboard/Placeholder.php`:

```php
<?php

namespace App\Livewire\Dashboard;

use App\Enums\DeviceKind;
use App\Models\Device;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Placeholder extends Component
{
    public Device $device;
    public ?User $actingUser = null;

    public function mount(): void
    {
        $this->device = request()->attributes->get('skynet_device');
        $this->actingUser = request()->attributes->get('acting_user');
    }

    public function render()
    {
        return view('livewire.dashboard.placeholder');
    }
}
```

- [ ] **Step 4: Write the Blade view**

Create `resources/views/livewire/dashboard/placeholder.blade.php`:

```blade
<div class="max-w-4xl mx-auto py-10 px-6 space-y-6">
    <header class="flex items-center justify-between">
        <div>
            <h1 class="text-3xl font-bold">{{ $device->name }}</h1>
            <p class="text-sm text-gray-600">Kind: {{ $device->kind->value }} · Preset: {{ $device->layout?->preset?->value ?? 'none' }}</p>
        </div>
        <div class="text-right text-sm">
            @if ($actingUser)
                <p>Acting as: <strong>{{ $actingUser->name }}</strong></p>
            @else
                <p class="text-gray-500">No acting user</p>
            @endif
        </div>
    </header>

    @if ($device->kind === \App\Enums\DeviceKind::Kiosk)
        <livewire:kiosk.avatar-strip />
    @endif

    <section class="p-8 bg-white rounded shadow">
        <p class="text-gray-700">SkyNet foundation is up.</p>
        <p class="text-sm text-gray-500 mt-2">Widgets land in Plan 1B and 1C.</p>
    </section>
</div>
```

- [ ] **Step 5: Wire up the route**

In `routes/web.php`, add:

```php
use App\Livewire\Dashboard\Placeholder as DashboardPlaceholder;

Route::get('/', DashboardPlaceholder::class)
    ->middleware(['web', 'skynet.setup', 'skynet.device', 'skynet.acting'])
    ->name('dashboard');
```

- [ ] **Step 6: Run the test to confirm it passes**

```bash
php artisan test --filter=PlaceholderDashboardTest
```

Expected: PASS (3 tests).

- [ ] **Step 7: Commit**

```bash
git add app/Livewire/Dashboard/Placeholder.php resources/views/livewire/dashboard/placeholder.blade.php routes/web.php tests/Feature/PlaceholderDashboardTest.php
git commit -m "feat: placeholder dashboard page with device + acting-user header"
```

---

## Task 21: Adult login end-to-end (Breeze plumbing check)

**Files:**
- Modify: `routes/web.php` — remove Breeze's register route
- Create: `tests/Feature/AdultLoginTest.php`

Breeze already ships login. We just verify it works with our User model and remove the public register route (setup wizard replaces it; invite flow arrives in a future plan).

- [ ] **Step 1: Remove the register route from Breeze auth routes**

Breeze generated `routes/auth.php` with register / password / etc. routes. Open `routes/auth.php` and delete the register block:

```php
// DELETE these three lines:
Route::get('register', [RegisteredUserController::class, 'create'])->name('register');
Route::post('register', [RegisteredUserController::class, 'store']);
```

Also delete the `RegisteredUserController` import at the top if no other reference remains.

- [ ] **Step 2: Write the adult login test**

Create `tests/Feature/AdultLoginTest.php`:

```php
<?php

use App\Models\User;

beforeEach(function () {
    $this->seed(\Database\Seeders\SystemUserSeeder::class);
    $this->seed(\Database\Seeders\DefaultSettingsSeeder::class);
    $this->seed(\Database\Seeders\EventCategorySeeder::class);
});

it('logs an adult in with correct credentials', function () {
    $adult = User::factory()->adult()->create([
        'email' => 'mom@example.com',
        'password' => 'correct-horse-battery',
    ]);

    $this->post('/login', [
        'email' => 'mom@example.com',
        'password' => 'correct-horse-battery',
    ])->assertRedirect('/register-device'); // no device cookie → redirected

    $this->assertAuthenticatedAs($adult);
});

it('rejects login for a kid (no password to attempt)', function () {
    User::factory()->kid(pin: '1234')->create(['name' => 'Jake']);

    $this->post('/login', [
        'email' => 'jake@nope.com',
        'password' => 'anything',
    ])->assertSessionHasErrors(['email']);

    $this->assertGuest();
});

it('no longer exposes the register route', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register', [])->assertNotFound();
});
```

- [ ] **Step 3: Run the test**

```bash
php artisan test --filter=AdultLoginTest
```

Expected: PASS (3 tests).

- [ ] **Step 4: Commit**

```bash
git add routes/auth.php tests/Feature/AdultLoginTest.php
git commit -m "feat: adult login only; remove public register route"
```

---

## Task 22: Dockerfile (single image, reused by all services)

**Files:**
- Create: `Dockerfile`
- Create: `.dockerignore`
- Create: `docker/php/php.ini`
- Create: `docker/nginx/default.conf`

- [ ] **Step 1: Write .dockerignore**

Create `.dockerignore`:

```
.git
.github
node_modules
vendor
storage/logs/*
storage/framework/cache/*
storage/framework/sessions/*
storage/framework/views/*
database/database.sqlite
.env
.env.*
tests/Browser/screenshots/*
tests/Browser/console/*
docs
.superpowers
```

- [ ] **Step 2: Write docker/php/php.ini**

Create `docker/php/php.ini`:

```ini
memory_limit = 256M
upload_max_filesize = 32M
post_max_size = 32M
date.timezone = UTC
```

- [ ] **Step 3: Write docker/nginx/default.conf**

Create `docker/nginx/default.conf`:

```nginx
server {
    listen 80 default_server;
    server_name _;
    root /var/www/html/public;
    index index.php;

    client_max_body_size 32M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass app:9000;
        fastcgi_index index.php;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_read_timeout 120;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

- [ ] **Step 4: Write the Dockerfile**

Create `Dockerfile`:

```dockerfile
# --- Build stage for front-end assets ---
FROM node:20-alpine AS frontend
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
RUN npm run build

# --- App image ---
FROM php:8.3-fpm-alpine

RUN apk add --no-cache \
        bash git curl unzip tzdata icu-dev libzip-dev sqlite sqlite-dev \
        oniguruma-dev autoconf g++ make libpng-dev \
    && docker-php-ext-install -j"$(nproc)" \
        intl pdo_sqlite zip mbstring bcmath opcache \
    && apk del autoconf g++ make

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/php/php.ini /usr/local/etc/php/conf.d/skynet.ini

WORKDIR /var/www/html

# Copy app source
COPY . /var/www/html

# Install PHP deps
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

# Copy pre-built front-end assets
COPY --from=frontend /app/public/build /var/www/html/public/build

# Ensure storage + bootstrap/cache writable
RUN mkdir -p storage/framework/{cache,sessions,views} storage/logs database \
    && chown -R www-data:www-data /var/www/html

USER www-data
EXPOSE 9000
CMD ["php-fpm"]
```

- [ ] **Step 5: Verify it builds**

```bash
docker build -t skynet:dev .
```

Expected: successful build. (This may take several minutes the first time.)

- [ ] **Step 6: Commit**

```bash
git add Dockerfile .dockerignore docker/php/php.ini docker/nginx/default.conf
git commit -m "feat: Dockerfile + nginx + php config for app image"
```

---

## Task 23: docker-compose.yml (minimal 1A shape)

**Files:**
- Create: `docker-compose.yml`
- Create: `.env.docker.example`

The 1A compose boots the app (php-fpm + nginx) and persists the SQLite file. Queue + scheduler + Reverb services come in plan 1D.

- [ ] **Step 1: Write the compose**

Create `docker-compose.yml`:

```yaml
services:
  app:
    build:
      context: .
      dockerfile: Dockerfile
    container_name: skynet-app
    restart: unless-stopped
    environment:
      APP_ENV: production
      APP_DEBUG: "false"
      DB_CONNECTION: sqlite
      DB_DATABASE: /var/www/html/database/database.sqlite
      DB_FOREIGN_KEYS: "true"
      SESSION_DRIVER: database
      CACHE_STORE: database
      QUEUE_CONNECTION: database
      LOG_CHANNEL: stderr
    env_file:
      - .env
    volumes:
      - skynet_db:/var/www/html/database
      - skynet_storage:/var/www/html/storage
    networks:
      - skynet
      - swag

  web:
    image: nginx:1.27-alpine
    container_name: skynet-web
    restart: unless-stopped
    depends_on:
      - app
    volumes:
      - ./docker/nginx/default.conf:/etc/nginx/conf.d/default.conf:ro
      - skynet_storage:/var/www/html/storage:ro
    networks:
      - skynet
      - swag

volumes:
  skynet_db:
  skynet_storage:

networks:
  skynet:
    driver: bridge
  swag:
    external: true
```

The `swag` external network is the one your existing SWAG container is attached to. (If yours has a different name, adjust — check with `docker network ls | grep swag`.)

- [ ] **Step 2: Write .env.docker.example**

Create `.env.docker.example`:

```env
APP_NAME=SkyNet
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://skynet.example.com
APP_TIMEZONE=UTC

LOG_CHANNEL=stderr

DB_CONNECTION=sqlite
DB_DATABASE=/var/www/html/database/database.sqlite
DB_FOREIGN_KEYS=true

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=true

CACHE_STORE=database
QUEUE_CONNECTION=database
BROADCAST_CONNECTION=log

VITE_APP_NAME="${APP_NAME}"
```

Document in README: `cp .env.docker.example .env && php artisan key:generate` before first `docker compose up`.

- [ ] **Step 3: Smoke-boot the stack**

```bash
cp .env.docker.example .env
docker run --rm -v "$(pwd):/app" -w /app composer:2 composer install --no-interaction --quiet
docker compose build
docker compose up -d
sleep 5
docker compose exec -T app php artisan key:generate --force
docker compose exec -T app php artisan migrate --seed --force
docker compose ps
```

Expected: both `app` and `web` services show `running`.

- [ ] **Step 4: Tear it down**

```bash
docker compose down
```

- [ ] **Step 5: Commit**

```bash
git add docker-compose.yml .env.docker.example
git commit -m "feat: docker-compose for 1A (app + web, SWAG external network)"
```

---

## Task 24: SWAG proxy-conf (HTTP only — WebSocket conf lands in 1C)

**Files:**
- Create: `docker/swag/skynet.subdomain.conf` — for user to copy into SWAG

Document, don't install. The engineer copies this into their SWAG container's `/config/nginx/proxy-confs/` directory manually.

- [ ] **Step 1: Write the proxy-conf**

Create `docker/swag/skynet.subdomain.conf`:

```nginx
## SkyNet subdomain
## Drop into SWAG's /config/nginx/proxy-confs/ directory.

server {
    listen 443 ssl;
    listen [::]:443 ssl;

    server_name skynet.*;

    include /config/nginx/ssl.conf;

    client_max_body_size 32M;

    # Use the container name + port inside the shared Docker network.
    location / {
        include /config/nginx/proxy.conf;
        include /config/nginx/resolver.conf;

        set $upstream_app skynet-web;
        set $upstream_port 80;
        set $upstream_proto http;

        proxy_pass $upstream_proto://$upstream_app:$upstream_port;
    }
}
```

- [ ] **Step 2: Document the install step in README (done in Task 25)**

- [ ] **Step 3: Commit**

```bash
git add docker/swag/skynet.subdomain.conf
git commit -m "docs: SWAG proxy-conf for HTTP (WebSocket lands in 1C)"
```

---

## Task 25: README

**Files:**
- Create: `README.md`

- [ ] **Step 1: Write the README**

Create `README.md`:

```markdown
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
3. Generate an app key:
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
2. (Optional) Add other adults.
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
```

- [ ] **Step 2: Commit**

```bash
git add README.md
git commit -m "docs: add README with local dev + Docker+SWAG instructions"
```

---

## Task 26: Full test sweep + smoke checklist

This isn't a new feature — it's a verification pass.

- [ ] **Step 1: Run the full suite**

```bash
php artisan test
```

Expected: all tests pass. The count should be approximately: UserRoleEnumTest (3) + UserConstraintsTest (5) + SettingsServiceTest (4) + EventCategorySeederTest (2) + DefaultSettingsSeederTest (2) + DeviceModelTest (3) + LayoutPresetServiceTest (3) + KioskSessionTest (5) + EnsureDeviceRegisteredTest (4) + RequireSetupTest (3) + TrackActingUserMiddlewareTest (3) + SetupWizardTest (4) + DeviceRegistrationTest (5) + KioskActingUserTest (4) + KioskPinPromptTest (4) + PlaceholderDashboardTest (3) + AdultLoginTest (3) + any Breeze defaults still in place. **Target: ~60+ passing tests, 0 failures.**

- [ ] **Step 2: Manual smoke test (local, no Docker)**

```bash
php artisan migrate:fresh --seed
php artisan serve &
sleep 2
```

- Visit http://localhost:8000 — should redirect to `/setup`.
- Complete the wizard with realistic data (1 adult, 3 kids).
- Land on `/` → see your device name and your name.
- Open a second browser (or incognito) → should redirect to `/register-device`. Authenticate as the adult, register a kiosk. Land on `/` → see the avatar strip. Tap a kid → header shows "Acting as: <kid>". Click "Clear" → header shows "No acting user".
- Kill the serve process.

- [ ] **Step 3: Manual smoke test (Docker)**

Per Task 23 + README. Confirm the app boots behind SWAG at `https://skynet.yourdomain.tld/`.

- [ ] **Step 4: Commit the final state of the plan execution** (if any loose changes snuck in — probably none).

```bash
git status
# If clean, nothing to commit. Otherwise:
git add -A
git commit -m "chore: final sweep for plan 1A"
```

- [ ] **Step 5: Tag the milestone**

```bash
git tag -a v0.1a-foundation -m "SkyNet 1A — foundation & auth"
```

(Push the tag after the remote repo exists: `git push --tags`.)

---

## What's NOT in Plan 1A (deferred)

- Calendar / events CRUD → **Plan 1B**
- Chores, points, rewards, redemption → **Plan 1B**
- Grocery list → **Plan 1B**
- Widget system, presets beyond placeholder, layout editor → **Plan 1C**
- Laravel Reverb + broadcasts + Livewire `#[On]` listeners → **Plan 1C**
- In-app toast Alpine component → **Plan 1C**
- PWA manifest + service worker + device-aware manifest → **Plan 1D**
- Queue worker, scheduler service, backups → **Plan 1D**
- Browser (Dusk) smoke test → **Plan 1D** (runs against a deployed instance)

## Open items surfaced while writing this plan

- Breeze's default layout file location varies between versions. Task 16 falls back to creating `resources/views/layouts/app.blade.php` explicitly, which takes precedence over Breeze's component. If Breeze shipped `resources/views/components/layouts/app.blade.php` in your version, you may want to delete the duplicate after Plan 1A is done.
- `php artisan test --filter` is used throughout for iteration speed. In CI, drop the filter and run the whole suite.
- The `database.sqlite` file is git-ignored via `.dockerignore`; add it to `.gitignore` in 1D if not already.
