<?php

namespace App\Http\Controllers;

use App\Models\DeliveryArea;
use App\Models\FestivalTheme;
use App\Models\ReservationDepositRule;
use App\Models\Setting;
use App\Services\RealtimeBroadcaster;
use App\Services\ReservationDepositService;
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
            'taxEnabled' => Setting::isTaxEnabled(),
            'taxRate' => Setting::taxRate(),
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

    public function updatePaymentsTax(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tax_enabled' => ['nullable', 'boolean'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        Setting::setValue(Setting::TAX_ENABLED_KEY, $request->boolean('tax_enabled') ? '1' : '0');
        Setting::setValue(Setting::TAX_RATE_KEY, number_format((float) $data['tax_rate'], 2, '.', ''));

        return redirect()
            ->route('admin.settings.payments')
            ->with('success', 'Order tax settings updated successfully.');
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

    public function reservations(ReservationDepositService $depositService): View
    {
        return view('admin.settings.reservations', [
            'reservationEnabled' => Setting::isReservationEnabled(),
            'durationMinutes' => Setting::reservationDurationMinutes(),
            'bufferMinutes' => Setting::reservationBufferMinutes(),
            'holdExpiryMinutes' => Setting::reservationHoldExpiryMinutes(),
            'depositBillPolicy' => Setting::reservationDepositBillPolicy(),
            'cancellationPolicy' => Setting::reservationCancellationPolicy(),
            'fallbackDepositEnabled' => Setting::isReservationFallbackDepositEnabled(),
            'fallbackDepositAmount' => Setting::reservationFallbackDepositAmount(),
            'openTime' => Setting::reservationOpenTime(),
            'closeTime' => Setting::reservationCloseTime(),
            'slotIntervalMinutes' => Setting::reservationSlotIntervalMinutes(),
            'coverageGaps' => $depositService->coverageGaps(),
            'depositRules' => ReservationDepositRule::query()
                ->orderBy('min_duration_minutes')
                ->orderBy('max_duration_minutes')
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
            'reservation_hold_expiry_minutes' => ['required', 'integer', 'min:5', 'max:1440'],
            'reservation_deposit_bill_policy' => ['required', Rule::in(['deduct_from_final_bill', 'separate_fee'])],
            'reservation_cancellation_policy' => ['required', 'string', 'max:500'],
            'reservation_fallback_deposit_enabled' => ['nullable', 'boolean'],
            'reservation_fallback_deposit_amount' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'reservation_open_time' => ['required', 'date_format:H:i'],
            'reservation_close_time' => ['required', 'date_format:H:i', 'after:reservation_open_time'],
            'reservation_slot_interval_minutes' => ['required', 'integer', Rule::in(Setting::RESERVATION_SLOT_INTERVALS)],
        ]);

        Setting::setValue(Setting::RESERVATION_ENABLED_KEY, $request->boolean('reservation_enabled') ? '1' : '0');
        Setting::setValue(Setting::RESERVATION_DURATION_MINUTES_KEY, (string) $data['reservation_duration_minutes']);
        Setting::setValue(Setting::RESERVATION_BUFFER_MINUTES_KEY, (string) $data['reservation_buffer_minutes']);
        Setting::setValue(Setting::RESERVATION_HOLD_EXPIRY_MINUTES_KEY, (string) $data['reservation_hold_expiry_minutes']);
        Setting::setValue(Setting::RESERVATION_DEPOSIT_BILL_POLICY_KEY, $data['reservation_deposit_bill_policy']);
        Setting::setValue(Setting::RESERVATION_CANCELLATION_POLICY_KEY, trim($data['reservation_cancellation_policy']));
        Setting::setValue(Setting::RESERVATION_FALLBACK_DEPOSIT_ENABLED_KEY, $request->boolean('reservation_fallback_deposit_enabled') ? '1' : '0');
        Setting::setValue(Setting::RESERVATION_OPEN_TIME_KEY, $data['reservation_open_time']);
        Setting::setValue(Setting::RESERVATION_CLOSE_TIME_KEY, $data['reservation_close_time']);
        Setting::setValue(Setting::RESERVATION_SLOT_INTERVAL_MINUTES_KEY, (string) $data['reservation_slot_interval_minutes']);
        if (isset($data['reservation_fallback_deposit_amount'])) {
            Setting::setValue(
                Setting::RESERVATION_FALLBACK_DEPOSIT_AMOUNT_KEY,
                number_format((float) $data['reservation_fallback_deposit_amount'], 2, '.', '')
            );
        }
        RealtimeBroadcaster::availability('reservation_settings_changed');

        return redirect()
            ->route('admin.settings.reservations')
            ->with('success', 'Reservation settings updated successfully.');
    }

    public function storeReservationDepositRule(Request $request): RedirectResponse
    {
        $data = $this->validateDepositRuleRequest($request);
        $isActive = $request->has('is_active') ? $request->boolean('is_active') : true;

        if ($isActive && ReservationDepositRule::hasActiveOverlap(
            $data['min_party_size'],
            $data['max_party_size'],
            $data['min_duration_minutes'],
            $data['max_duration_minutes'],
        )) {
            return back()
                ->withInput()
                ->withErrors(['min_party_size' => 'This party-size and duration range overlaps an existing active deposit rule.']);
        }

        ReservationDepositRule::create([
            'label' => $data['label'],
            'min_party_size' => $data['min_party_size'],
            'max_party_size' => $data['max_party_size'],
            'duration_minutes' => $data['min_duration_minutes'],
            'min_duration_minutes' => $data['min_duration_minutes'],
            'max_duration_minutes' => $data['max_duration_minutes'],
            'deposit_amount' => number_format($data['deposit_amount'], 2, '.', ''),
            'is_active' => $isActive,
        ]);

        return redirect()
            ->route('admin.settings.reservations')
            ->with('success', 'Reservation deposit rule added.');
    }

    public function updateReservationDepositRule(Request $request, ReservationDepositRule $rule): RedirectResponse
    {
        $data = $this->validateDepositRuleRequest($request);

        if ($rule->is_active && ReservationDepositRule::hasActiveOverlap(
            $data['min_party_size'],
            $data['max_party_size'],
            $data['min_duration_minutes'],
            $data['max_duration_minutes'],
            $rule->id,
        )) {
            return back()
                ->withInput()
                ->withErrors(['min_party_size' => 'Updated range overlaps another active deposit rule for the same duration.']);
        }

        $rule->update([
            'label' => $data['label'],
            'min_party_size' => $data['min_party_size'],
            'max_party_size' => $data['max_party_size'],
            'duration_minutes' => $data['min_duration_minutes'],
            'min_duration_minutes' => $data['min_duration_minutes'],
            'max_duration_minutes' => $data['max_duration_minutes'],
            'deposit_amount' => number_format($data['deposit_amount'], 2, '.', ''),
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
            (int) ($rule->min_duration_minutes ?: $rule->duration_minutes),
            (int) ($rule->max_duration_minutes ?: $rule->duration_minutes),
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

    /**
     * @return array{
     *     label: ?string,
     *     min_party_size: int,
     *     max_party_size: int,
     *     min_duration_minutes: int,
     *     max_duration_minutes: int,
     *     deposit_amount: float
     * }
     */
    private function validateDepositRuleRequest(Request $request): array
    {
        $hasRange = $request->filled('min_duration_minutes') || $request->filled('max_duration_minutes');

        $rules = [
            'label' => ['nullable', 'string', 'max:120'],
            'min_party_size' => ['required', 'integer', 'min:1', 'max:200'],
            'max_party_size' => ['required', 'integer', 'gte:min_party_size', 'max:200'],
            'deposit_amount' => ['required', 'numeric', 'min:0', 'max:10000000'],
        ];

        if ($hasRange) {
            $rules['min_duration_minutes'] = ['required', 'integer', 'min:30', 'max:360'];
            $rules['max_duration_minutes'] = ['required', 'integer', 'gte:min_duration_minutes', 'max:360'];
        } else {
            $rules['duration_minutes'] = ['required', 'integer', 'min:30', 'max:360'];
        }

        $data = $request->validate($rules);

        $minDuration = (int) ($hasRange ? $data['min_duration_minutes'] : $data['duration_minutes']);
        $maxDuration = (int) ($hasRange ? $data['max_duration_minutes'] : $data['duration_minutes']);

        return [
            'label' => filled($data['label'] ?? null) ? trim($data['label']) : null,
            'min_party_size' => (int) $data['min_party_size'],
            'max_party_size' => (int) $data['max_party_size'],
            'min_duration_minutes' => $minDuration,
            'max_duration_minutes' => $maxDuration,
            'deposit_amount' => (float) $data['deposit_amount'],
        ];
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
            'defaultOrderSound' => Setting::defaultNotificationSoundFor('order'),
            'defaultReservationSound' => Setting::defaultNotificationSoundFor('reservation'),
            'defaultLowStockSound' => Setting::defaultNotificationSoundFor('low_stock'),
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
