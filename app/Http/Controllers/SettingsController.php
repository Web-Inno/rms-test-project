<?php

namespace App\Http\Controllers;

use App\Models\FestivalTheme;
use App\Models\Setting;
use App\Models\UserNotificationPreference;
use App\Services\StaffNotificationService;
use App\Support\PublicStorageMirror;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function general(): View
    {
        return view('admin.settings.general', [
            'siteName' => Setting::siteName(),
            'siteLogoUrl' => Setting::siteLogoUrl(),
            'siteLogoPath' => Setting::siteLogoPath(),
            'contactPhone' => Setting::contactPhone(),
            'contactEmail' => Setting::contactEmail(),
            'contactAddress' => Setting::contactAddress(),
        ]);
    }

    public function updateGeneral(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'site_name' => ['required', 'string', 'max:80'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'contact_email' => ['nullable', 'email', 'max:120'],
            'contact_address' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
        ]);

        Setting::setValue(Setting::SITE_NAME_KEY, trim($data['site_name']));
        Setting::setValue(Setting::CONTACT_PHONE_KEY, filled($data['contact_phone'] ?? null) ? trim($data['contact_phone']) : null);
        Setting::setValue(Setting::CONTACT_EMAIL_KEY, filled($data['contact_email'] ?? null) ? trim($data['contact_email']) : null);
        Setting::setValue(Setting::CONTACT_ADDRESS_KEY, filled($data['contact_address'] ?? null) ? trim($data['contact_address']) : null);

        $previousLogo = Setting::getValue(Setting::SITE_LOGO_KEY);

        if ($request->boolean('remove_logo')) {
            $this->deleteSiteLogo($previousLogo);
            Setting::setValue(Setting::SITE_LOGO_KEY, null);
        } elseif ($request->hasFile('logo')) {
            $newLogoPath = $request->file('logo')->store('site-logos', 'public');
            PublicStorageMirror::sync($newLogoPath);
            if ($previousLogo && $previousLogo !== $newLogoPath) {
                $this->deleteSiteLogo($previousLogo);
            }
            Setting::setValue(Setting::SITE_LOGO_KEY, $newLogoPath);
        }

        return redirect()
            ->route('admin.settings.general')
            ->with('success', 'Site identity settings updated successfully.');
    }

    public function payments(): View
    {
        return view('admin.settings.payments', [
            'qrUrl' => Setting::paymentQrUrl(),
            'qrPath' => Setting::paymentQrPath(),
        ]);
    }

    public function operations(): View
    {
        return view('admin.settings.operations', [
            'storeIsOpen' => Setting::isStoreOpen(),
            'deliveryFee' => Setting::deliveryFee(),
            'minDeliveryOrder' => Setting::minDeliveryOrder(),
        ]);
    }

    public function appearance(): View
    {
        return view('admin.settings.appearance', [
            'theme' => FestivalTheme::current(),
            'presets' => FestivalTheme::PRESETS,
        ]);
    }

    public function updateAppearance(Request $request): RedirectResponse
    {
        $presetKeys = array_keys(FestivalTheme::PRESETS);

        $data = $request->validate([
            'preset' => ['required', Rule::in($presetKeys)],
            'is_enabled' => ['nullable', 'boolean'],
            'effects_enabled' => ['nullable', 'boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);

        $theme = FestivalTheme::query()->latest('id')->first() ?? new FestivalTheme;
        $theme->fill([
            'preset' => $data['preset'],
            'is_enabled' => $request->boolean('is_enabled') && $data['preset'] !== 'none',
            'effects_enabled' => $request->boolean('effects_enabled'),
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
            'updated_by' => $request->user()?->id,
        ]);
        $theme->save();

        return redirect()
            ->route('admin.settings.appearance')
            ->with('success', 'Festival appearance settings updated successfully.');
    }

    public function notifications(Request $request): View
    {
        return view('admin.settings.notifications', [
            'notificationSoundEnabled' => Setting::notificationSoundEnabled(),
            'defaultNotificationSound' => Setting::defaultNotificationSound(),
            'builtInSounds' => UserNotificationPreference::availableSounds(),
            'personalPref' => UserNotificationPreference::where('user_id', $request->user()->id)->first(),
            'resolvedSound' => StaffNotificationService::resolveSoundPreferences($request->user()),
        ]);
    }

    private function deleteSiteLogo(?string $path): void
    {
        if ($path && str_starts_with($path, 'site-logos/')) {
            Storage::disk('public')->delete($path);
            PublicStorageMirror::delete($path);
        }
    }
}
