<?php

namespace Tests;

use App\Enums\DeviceKind;
use App\Enums\UserRole;
use App\Models\Device;
use App\Models\User;
use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Laravel\Dusk\TestCase as BaseTestCase;
use PHPUnit\Framework\Attributes\BeforeClass;

abstract class DuskTestCase extends BaseTestCase
{
    #[BeforeClass]
    public static function prepare(): void
    {
        if (! static::runningInSail()) {
            static::startChromeDriver(['--port=9515']);
        }
    }

    protected function driver(): RemoteWebDriver
    {
        $options = (new ChromeOptions)->addArguments(collect([
            $this->shouldStartMaximized() ? '--start-maximized' : '--window-size=1920,1080',
            '--disable-search-engine-choice-screen',
            '--disable-smooth-scrolling',
        ])->unless($this->hasHeadlessDisabled(), function (Collection $items) {
            return $items->merge([
                '--disable-gpu',
                '--headless=new',
            ]);
        })->all());

        return RemoteWebDriver::create(
            $_ENV['DUSK_DRIVER_URL'] ?? env('DUSK_DRIVER_URL') ?? 'http://localhost:9515',
            DesiredCapabilities::chrome()->setCapability(
                ChromeOptions::CAPABILITY, $options
            )
        );
    }

    /**
     * Wipe app-data tables while leaving schema + Laravel-internal tables intact.
     * Safe to run against the live Dusk serve process — DELETE not DROP.
     */
    protected function resetDuskData(): void
    {
        $tables = [
            'reward_redemptions',
            'rewards',
            'chores',
            'chore_templates',
            'points_ledger',
            'event_attendees',
            'events',
            'event_categories',
            'grocery_items',
            'dashboard_layouts',
            'devices',
            'users',
            'settings',
            'sessions',
            'cache',
            'cache_locks',
        ];
        foreach ($tables as $t) {
            DB::table($t)->delete();
        }
    }

    protected function seedAdult(array $attrs = []): User
    {
        return User::factory()->adult()->create(array_merge([
            'name' => 'TestAdult',
            'email' => 'adult@test.local',
            'password' => bcrypt('password'),
        ], $attrs));
    }

    protected function seedKid(array $attrs = []): User
    {
        return User::factory()->kid()->create(array_merge([
            'name' => 'TestKid',
        ], $attrs));
    }

    protected function seedPersonalDevice(User $owner): Device
    {
        return Device::factory()->personal($owner)->create(['name' => 'Test Personal']);
    }

    protected function seedKioskDevice(User $owner): Device
    {
        return Device::factory()->kiosk($owner)->create(['name' => 'Test Kiosk']);
    }

    /**
     * Encrypted cookie value for the skynet.device middleware to pick up the device.
     */
    protected function deviceCookieValue(Device $device): string
    {
        return Crypt::encryptString(json_encode(['device_id' => $device->id]));
    }
}
