<?php

namespace Tests\Feature;

use App\Models\FestivalTheme;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SettingsAndFestivalThemeTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_pages_require_admin_authorization(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $routes = ['admin.settings', 'admin.settings.general', 'admin.settings.payments', 'admin.settings.operations', 'admin.settings.appearance', 'admin.settings.notifications'];

        foreach ($routes as $routeName) {
            $this->get(route($routeName))->assertRedirect(route('login'));
        }

        foreach ($routes as $routeName) {
            $this->actingAs($customer)->get(route($routeName))->assertForbidden();
        }

        $this->actingAs($customer)
            ->post(route('admin.settings.general.update'), ['site_name' => 'Hacked'])
            ->assertForbidden();

        $this->actingAs($customer)
            ->post(route('admin.settings.appearance.update'), ['preset' => 'christmas'])
            ->assertForbidden();
    }

    public function test_admin_can_update_site_identity_and_safely_replace_or_remove_logo(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('menu-images/keep-me.jpg', 'menu-bytes');

        $admin = User::factory()->create(['role' => 'admin']);
        $firstLogo = UploadedFile::fake()->image('logo1.png', 200, 200);

        $this->actingAs($admin)
            ->post(route('admin.settings.general.update'), [
                'site_name' => 'Golden Myanmar Kitchen',
                'contact_phone' => '09-999888777',
                'contact_email' => 'hello@golden.mm',
                'contact_address' => 'Pyay Road, Yangon',
                'logo' => $firstLogo,
            ])
            ->assertRedirect(route('admin.settings.general'));

        $firstPath = Setting::siteLogoPath();
        $this->assertNotNull($firstPath);
        Storage::disk('public')->assertExists($firstPath);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Golden Myanmar Kitchen')
            ->assertSee('09-999888777')
            ->assertSee($firstPath);

        // Replace logo -> old logo deleted, unrelated files untouched
        $secondLogo = UploadedFile::fake()->image('logo2.png', 200, 200);
        $this->actingAs($admin)
            ->post(route('admin.settings.general.update'), [
                'site_name' => 'Golden Myanmar Kitchen',
                'logo' => $secondLogo,
            ])
            ->assertRedirect(route('admin.settings.general'));

        $secondPath = Setting::siteLogoPath();
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);
        Storage::disk('public')->assertExists('menu-images/keep-me.jpg');

        // Remove logo -> falls back cleanly
        $this->actingAs($admin)
            ->post(route('admin.settings.general.update'), [
                'site_name' => 'Golden Myanmar Kitchen',
                'remove_logo' => '1',
            ])
            ->assertRedirect(route('admin.settings.general'));

        Storage::disk('public')->assertMissing($secondPath);
        $this->assertNull(Setting::siteLogoPath());
    }

    public function test_festival_theme_validation_activation_and_scheduling(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        // Invalid preset & end date before start date rejected
        $this->actingAs($admin)
            ->post(route('admin.settings.appearance.update'), [
                'preset' => 'halloween',
                'starts_at' => '2026-12-20',
                'ends_at' => '2026-12-10',
            ])
            ->assertSessionHasErrors(['preset', 'ends_at']);

        // Future schedule stays inactive today
        $this->actingAs($admin)
            ->post(route('admin.settings.appearance.update'), [
                'preset' => 'thingyan',
                'is_enabled' => '1',
                'effects_enabled' => '1',
                'starts_at' => now()->addDays(5)->format('Y-m-d'),
                'ends_at' => now()->addDays(10)->format('Y-m-d'),
            ])
            ->assertRedirect(route('admin.settings.appearance'));

        $this->assertNull(FestivalTheme::activeForVisitor());
        $this->get(route('home'))->assertOk()->assertDontSee('data-festival-banner', false);

        // Active schedule renders banner + particle layer
        $this->actingAs($admin)
            ->post(route('admin.settings.appearance.update'), [
                'preset' => 'thadingyut',
                'is_enabled' => '1',
                'effects_enabled' => '1',
                'starts_at' => now()->subDay()->format('Y-m-d'),
                'ends_at' => now()->addDays(2)->format('Y-m-d'),
            ])
            ->assertRedirect(route('admin.settings.appearance'));

        $this->assertSame('thadingyut', FestivalTheme::activeForVisitor()?->preset);
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Happy Thadingyut')
            ->assertSee('id="festival-effects-layer"', false);

        // Disabling effects hides particle layer while keeping banner
        $this->actingAs($admin)
            ->post(route('admin.settings.appearance.update'), [
                'preset' => 'christmas',
                'is_enabled' => '1',
            ])
            ->assertRedirect(route('admin.settings.appearance'));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-festival-banner="christmas"', false)
            ->assertDontSee('id="festival-effects-layer"', false);
    }
}
