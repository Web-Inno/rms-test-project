<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PaymentSettingController extends Controller
{
    public function index(): View
    {
        $qrUrl = Setting::paymentQrUrl();
        $qrPath = Setting::paymentQrPath();
        $storeIsOpen = Setting::isStoreOpen();
        $deliveryFee = Setting::deliveryFee();
        $minDeliveryOrder = Setting::minDeliveryOrder();

        return view('admin.payment-qr.index', compact('qrUrl', 'qrPath', 'storeIsOpen', 'deliveryFee', 'minDeliveryOrder'));
    }

    public function updateStoreSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'store_is_open' => ['nullable', 'boolean'],
            'delivery_fee' => ['required', 'numeric', 'min:0', 'max:9999'],
            'min_delivery_order' => ['required', 'numeric', 'min:0', 'max:9999'],
        ]);

        Setting::setValue(Setting::STORE_OPEN_KEY, $request->boolean('store_is_open') ? '1' : '0');
        Setting::setValue(Setting::DELIVERY_FEE_KEY, number_format((float) $data['delivery_fee'], 2, '.', ''));
        Setting::setValue(Setting::MIN_DELIVERY_ORDER_KEY, number_format((float) $data['min_delivery_order'], 2, '.', ''));

        return redirect()
            ->route('admin.payment-qr')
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

        return redirect()
            ->route('admin.payment-qr')
            ->with('success', 'Payment QR image updated successfully.');
    }
}
