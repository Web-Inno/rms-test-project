<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\UserNotificationPreference;
use App\Services\StaffNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaymentSettingController extends Controller
{
    public function index(Request $request): View
    {
        $qrUrl = Setting::paymentQrUrl();
        $qrPath = Setting::paymentQrPath();
        $storeIsOpen = Setting::isStoreOpen();
        $deliveryFee = Setting::deliveryFee();
        $minDeliveryOrder = Setting::minDeliveryOrder();
        $notificationSoundEnabled = Setting::notificationSoundEnabled();
        $defaultNotificationSound = Setting::defaultNotificationSound();
        $builtInSounds = UserNotificationPreference::availableSounds();
        $personalPref = UserNotificationPreference::where('user_id', $request->user()->id)->first();
        $resolvedSound = StaffNotificationService::resolveSoundPreferences($request->user());

        return view('admin.payment-qr.index', compact(
            'qrUrl',
            'qrPath',
            'storeIsOpen',
            'deliveryFee',
            'minDeliveryOrder',
            'notificationSoundEnabled',
            'defaultNotificationSound',
            'builtInSounds',
            'personalPref',
            'resolvedSound',
        ));
    }

    public function updateNotificationSettings(Request $request): RedirectResponse
    {
        $soundKeys = array_keys(UserNotificationPreference::availableSounds());

        $data = $request->validate([
            'notification_sound_enabled' => ['nullable', 'boolean'],
            'default_notification_sound' => empty($soundKeys)
                ? ['nullable', 'string']
                : ['required', Rule::in($soundKeys)],
        ]);

        Setting::setValue(
            Setting::NOTIFICATION_SOUND_ENABLED_KEY,
            $request->boolean('notification_sound_enabled') ? '1' : '0'
        );
        if (! empty($data['default_notification_sound'])) {
            Setting::setValue(Setting::DEFAULT_NOTIFICATION_SOUND_KEY, $data['default_notification_sound']);
        }

        return redirect()
            ->back()
            ->with('success', 'Restaurant notification defaults updated successfully.');
    }

    public function updateStoreSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'store_is_open' => ['nullable', 'boolean'],
            'delivery_fee' => ['required', 'numeric', 'min:0', 'max:10000000'],
            'min_delivery_order' => ['required', 'numeric', 'min:0', 'max:10000000'],
        ]);

        Setting::setValue(Setting::STORE_OPEN_KEY, $request->boolean('store_is_open') ? '1' : '0');
        Setting::setValue(Setting::DELIVERY_FEE_KEY, number_format((float) $data['delivery_fee'], 2, '.', ''));
        Setting::setValue(Setting::MIN_DELIVERY_ORDER_KEY, number_format((float) $data['min_delivery_order'], 2, '.', ''));

        $targetRoute = str_contains((string) url()->previous(), '/admin/settings/operations')
            ? 'admin.settings.operations'
            : 'admin.payment-qr';

        return redirect()
            ->route($targetRoute)
            ->with('success', 'Store and delivery settings updated successfully.');
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'qr_image' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
        ]);

        $previousPath = Setting::getValue(Setting::PAYMENT_QR_KEY);
        $newPath = $request->file('qr_image')->store('payment-qr', 'public');
        \App\Support\PublicStorageMirror::sync($newPath);

        if ($previousPath && $previousPath !== $newPath && $previousPath !== Setting::DEFAULT_PAYMENT_QR_PATH) {
            Storage::disk('public')->delete($previousPath);
            \App\Support\PublicStorageMirror::delete($previousPath);
        }

        Setting::setValue(Setting::PAYMENT_QR_KEY, $newPath);

        $targetRoute = str_contains((string) url()->previous(), '/admin/settings/payments')
            ? 'admin.settings.payments'
            : 'admin.payment-qr';

        return redirect()
            ->route($targetRoute)
            ->with('success', 'Payment QR image updated successfully.');
    }
}
