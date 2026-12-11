<?php

namespace App\Http\Controllers;

use App\Models\DeliveryArea;
use App\Models\FestivalTheme;
use App\Models\ReservationDepositRule;
use App\Models\Setting;
use App\Services\RealtimeBroadcaster;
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
            'loginOtpEnabled' => Setting::isLoginOtpEnabled(),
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
            'auth_otp_enabled' => ['nullable', 'boolean'],
        ]);

        Setting::setValue(Setting::SITE_NAME_KEY, trim($data['site_name']));
        Setting::setValue(Setting::CONTACT_PHONE_KEY, filled($data['contact_phone'] ?? null) ? trim($data['contact_phone']) : null);
        Setting::setValue(Setting::CONTACT_EMAIL_KEY, filled($data['contact_email'] ?? null) ? trim($data['contact_email']) : null);
        Setting::setValue(Setting::CONTACT_ADDRESS_KEY, filled($data['contact_address'] ?? null) ? trim($data['contact_address']) : null);
        Setting::setValue(Setting::AUTH_OTP_ENABLED_KEY, $request->boolean('auth_otp_enabled') ? '1' : '0');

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
            'walletPhone' => Setting::paymentWalletPhone(),
            'walletAccountName' => Setting::paymentWalletAccountName(),
        ]);
    }

    public function updatePaymentsWallet(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'payment_wallet_phone' => ['nullable', 'string', 'max:40'],
            'payment_wallet_account_name' => ['nullable', 'string', 'max:120'],
        ]);

        Setting::setValue(
            Setting::PAYMENT_WALLET_PHONE_KEY,
            filled($data['payment_wallet_phone'] ?? null) ? trim($data['payment_wallet_phone']) : null
        );
        Setting::setValue(
            Setting::PAYMENT_WALLET_ACCOUNT_NAME_KEY,
            filled($data['payment_wallet_account_name'] ?? null) ? trim($data['payment_wallet_account_name']) : null
        );

        return redirect()
            ->route('admin.settings.payments')
            ->with('success', 'Mobile wallet account details updated successfully.');
    }

    public function operations(): View
    {
        return view('admin.settings.operations', [
            'storeIsOpen' => Setting::isStoreOpen(),
            'deliveryFee' => Setting::deliveryFee(),
            'minDeliveryOrder' => Setting::minDeliveryOrder(),
        ]);
    }

    public function delivery(): View
    {
        return view('admin.settings.delivery', [
            'deliveryEnabled' => Setting::isDeliveryEnabled(),
            'deliveryFee' => Setting::deliveryFee(),
            'minDeliveryOrder' => Setting::minDeliveryOrder(),
            'areas' => DeliveryArea::withCount('orders')->orderBy('name')->get(),
        ]);
    }

    public function updateDelivery(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'delivery_enabled' => ['nullable', 'boolean'],
            'delivery_fee' => ['required', 'numeric', 'min:0', 'max:10000000'],
            'min_delivery_order' => ['required', 'numeric', 'min:0', 'max:10000000'],
        ]);

        Setting::setValue(Setting::DELIVERY_ENABLED_KEY, $request->boolean('delivery_enabled') ? '1' : '0');
        Setting::setValue(Setting::DELIVERY_FEE_KEY, number_format((float) $data['delivery_fee'], 2, '.', ''));
        Setting::setValue(Setting::MIN_DELIVERY_ORDER_KEY, number_format((float) $data['min_delivery_order'], 2, '.', ''));

        return redirect()
            ->route('admin.settings.delivery')
            ->with('success', 'Delivery settings updated successfully.');
    }

    public function storeDeliveryArea(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('delivery_areas', 'name')],
            'is_active' => ['nullable', 'boolean'],
        ]);

        DeliveryArea::create([
            'name' => trim($data['name']),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);

        return redirect()
            ->route('admin.settings.delivery')
            ->with('success', 'Delivery area added successfully.');
    }

    public function updateDeliveryArea(Request $request, DeliveryArea $deliveryArea): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('delivery_areas', 'name')->ignore($deliveryArea->id)],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $deliveryArea->update([
            'name' => trim($data['name']),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $deliveryArea->is_active,
        ]);

        return redirect()
            ->route('admin.settings.delivery')
            ->with('success', "Delivery area \"{$deliveryArea->name}\" updated.");
    }

    public function toggleDeliveryArea(DeliveryArea $deliveryArea): RedirectResponse
    {
        $deliveryArea->update(['is_active' => ! $deliveryArea->is_active]);
        $state = $deliveryArea->is_active ? 'activated' : 'deactivated';

        return redirect()
            ->route('admin.settings.delivery')
            ->with('success', "Delivery area \"{$deliveryArea->name}\" {$state}.");
    }

    public function destroyDeliveryArea(DeliveryArea $deliveryArea): RedirectResponse
    {
        if ($deliveryArea->orders()->exists()) {
            $deliveryArea->update(['is_active' => false]);

            return redirect()
                ->route('admin.settings.delivery')
                ->with('success', "Area \"{$deliveryArea->name}\" is linked to existing orders, so it was deactivated instead of deleted to preserve order history.");
        }

        $name = $deliveryArea->name;
        $deliveryArea->delete();

        return redirect()
            ->route('admin.settings.delivery')
            ->with('success', "Delivery area \"{$name}\" removed.");
    }

    public function reservations(): View
    {
        return view('admin.settings.reservations', [
            'reservationEnabled' => Setting::isReservationEnabled(),
            'durationMinutes' => Setting::reservationDurationMinutes(),
            'bufferMinutes' => Setting::reservationBufferMinutes(),
            'depositMode' => Setting::reservationDepositMode(),
            'depositAmount' => Setting::reservationDepositAmount(),
            'holdExpiryMinutes' => Setting::reservationHoldExpiryMinutes(),
            'depositBillPolicy' => Setting::reservationDepositBillPolicy(),
            'cancellationPolicy' => Setting::reservationCancellationPolicy(),
            'depositRules' => ReservationDepositRule::query()
                ->orderBy('duration_minutes')
                ->orderBy('min_party_size')
                ->get(),
        ]);
    }

    public function updateReservations(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'reservation_enabled' => ['nullable', 'boolean'],
            'reservation_duration_minutes' => ['required', 'integer', 'min:30', 'max:360'],
            'reservation_buffer_minutes' => ['required', 'integer', 'min:0', 'max:120'],
            'reservation_deposit_mode' => ['required', Rule::in(['none', 'fixed', 'per_guest', 'per_table'])],
            'reservation_deposit_amount' => ['required', 'numeric', 'min:0', 'max:10000000'],
            'reservation_hold_expiry_minutes' => ['required', 'integer', 'min:5', 'max:1440'],
            'reservation_deposit_bill_policy' => ['required', Rule::in(['deduct_from_final_bill', 'separate_fee'])],
            'reservation_cancellation_policy' => ['required', 'string', 'max:500'],
        ]);

        Setting::setValue(Setting::RESERVATION_ENABLED_KEY, $request->boolean('reservation_enabled') ? '1' : '0');
        Setting::setValue(Setting::RESERVATION_DURATION_MINUTES_KEY, (string) $data['reservation_duration_minutes']);
        Setting::setValue(Setting::RESERVATION_BUFFER_MINUTES_KEY, (string) $data['reservation_buffer_minutes']);
        Setting::setValue(Setting::RESERVATION_DEPOSIT_MODE_KEY, $data['reservation_deposit_mode']);
        Setting::setValue(Setting::RESERVATION_DEPOSIT_AMOUNT_KEY, number_format((float) $data['reservation_deposit_amount'], 2, '.', ''));
        Setting::setValue(Setting::RESERVATION_HOLD_EXPIRY_MINUTES_KEY, (string) $data['reservation_hold_expiry_minutes']);
        Setting::setValue(Setting::RESERVATION_DEPOSIT_BILL_POLICY_KEY, $data['reservation_deposit_bill_policy']);
        Setting::setValue(Setting::RESERVATION_CANCELLATION_POLICY_KEY, trim($data['reservation_cancellation_policy']));
        RealtimeBroadcaster::availability('reservation_settings_changed');

        return redirect()
            ->route('admin.settings.reservations')
            ->with('success', 'Reservation settings updated successfully.');
    }

    public function storeReservationDepositRule(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'label' => ['nullable', 'string', 'max:120'],
            'min_party_size' => ['required', 'integer', 'min:1', 'max:50'],
            'max_party_size' => ['required', 'integer', 'gte:min_party_size', 'max:50'],
            'duration_minutes' => ['required', 'integer', 'min:30', 'max:360'],
            'deposit_amount' => ['required', 'numeric', 'min:0', 'max:10000000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $isActive = $request->has('is_active') ? $request->boolean('is_active') : true;

        if ($isActive && ReservationDepositRule::hasActiveOverlap(
            (int) $data['min_party_size'],
            (int) $data['max_party_size'],
            (int) $data['duration_minutes']
        )) {
            return back()
                ->withInput()
                ->withErrors(['min_party_size' => 'This party-size range overlaps an existing active deposit rule for the same duration.']);
        }

        ReservationDepositRule::create([
            'label' => filled($data['label'] ?? null) ? trim($data['label']) : null,
            'min_party_size' => (int) $data['min_party_size'],
            'max_party_size' => (int) $data['max_party_size'],
            'duration_minutes' => (int) $data['duration_minutes'],
            'deposit_amount' => number_format((float) $data['deposit_amount'], 2, '.', ''),
            'is_active' => $isActive,
        ]);

        return redirect()
            ->route('admin.settings.reservations')
            ->with('success', 'Reservation deposit rule added.');
    }

    public function updateReservationDepositRule(Request $request, ReservationDepositRule $rule): RedirectResponse
    {
        $data = $request->validate([
            'label' => ['nullable', 'string', 'max:120'],
            'min_party_size' => ['required', 'integer', 'min:1', 'max:50'],
            'max_party_size' => ['required', 'integer', 'gte:min_party_size', 'max:50'],
            'duration_minutes' => ['required', 'integer', 'min:30', 'max:360'],
            'deposit_amount' => ['required', 'numeric', 'min:0', 'max:10000000'],
        ]);

        if ($rule->is_active && ReservationDepositRule::hasActiveOverlap(
            (int) $data['min_party_size'],
            (int) $data['max_party_size'],
            (int) $data['duration_minutes'],
            $rule->id
        )) {
            return back()
                ->withInput()
                ->withErrors(['min_party_size' => 'Updated range overlaps another active deposit rule for the same duration.']);
        }

        $rule->update([
            'label' => filled($data['label'] ?? null) ? trim($data['label']) : null,
            'min_party_size' => (int) $data['min_party_size'],
            'max_party_size' => (int) $data['max_party_size'],
            'duration_minutes' => (int) $data['duration_minutes'],
            'deposit_amount' => number_format((float) $data['deposit_amount'], 2, '.', ''),
        ]);

        return redirect()
            ->route('admin.settings.reservations')
            ->with('success', 'Reservation deposit rule updated.');
    }

    public function toggleReservationDepositRule(ReservationDepositRule $rule): RedirectResponse
    {
        $nextActive = ! $rule->is_active;

        if ($nextActive && ReservationDepositRule::hasActiveOverlap(
            $rule->min_party_size,
            $rule->max_party_size,
            $rule->duration_minutes,
            $rule->id
        )) {
            return back()->withErrors([
                'rule' => 'Cannot activate this rule because it overlaps another active deposit rule for the same duration.',
            ]);
        }

        $rule->update(['is_active' => $nextActive]);
        $state = $nextActive ? 'activated' : 'deactivated';

        return redirect()
            ->route('admin.settings.reservations')
            ->with('success', "Deposit rule {$state}.");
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
