<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Delivery;
use App\Models\DeliveryOtp;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class DeliveryController extends Controller
{
    public function dashboard(Request $request)
    {
        $user = $request->user();

        $assigned = $user->assignedDeliveries()
            ->with(['delivery', 'buyer:id,name,phone', 'seller:id,name'])
            ->latest('delivery_assigned_at')
            ->latest()
            ->paginate(12);

        $pendingCount = $user->assignedDeliveries()
            ->whereIn('status', ['paid', 'shipped'])
            ->count();
        $deliveredCount = $user->assignedDeliveries()
            ->where('status', 'completed')
            ->count();

        return view('delivery.dashboard', compact('assigned', 'pendingCount', 'deliveredCount'));
    }

    public function show(Request $request, Transaction $transaction)
    {
        abort_unless($transaction->delivery_user_id === $request->user()->id, 403);

        $transaction->load(['delivery', 'buyer:id,name,phone', 'seller:id,name', 'seller.sellerProfile:id,user_id,display_name', 'disputes']);

        return view('delivery.show', compact('transaction'));
    }

    public function updateDelivery(Request $request, Transaction $transaction)
    {
        abort_unless($transaction->delivery_user_id === $request->user()->id, 403);

        $data = $request->validate([
            'delivery_status' => ['required', 'in:preparing,shipped,in_transit,out_for_delivery,delivered'],
            'tracking_info' => ['nullable', 'string', 'max:255'],
        ]);

        abort_if($transaction->hasOpenDispute(), 422, 'Delivery cannot be changed while a dispute is open.');
        abort_unless(in_array($transaction->status, ['paid', 'shipped'], true), 422,
            'Delivery can only be updated for paid or shipped transactions.');

        $labels = [
            'preparing' => 'Preparing',
            'shipped' => 'Shipped',
            'in_transit' => 'In transit',
            'out_for_delivery' => 'Out for Delivery',
            'delivered' => 'Delivered',
        ];
        $newStatusLabel = $labels[$data['delivery_status']];

        $delivery = $transaction->delivery ?: Delivery::create(['transaction_id' => $transaction->id]);
        $wasDelivered = $delivery->status === 'delivered';
        $newTrackingInfo = $data['tracking_info'] ?? $delivery->tracking_info;
        $statusChanged = $data['delivery_status'] !== $delivery->status;
        $trackingChanged = $newTrackingInfo !== $delivery->tracking_info;

        if (! $statusChanged && ! $trackingChanged) {
            return back()->with('info', "No changes submitted. Delivery status remains {$newStatusLabel}.");
        }

        $delivery->update([
            'status' => $data['delivery_status'],
            'tracking_info' => $newTrackingInfo,
            'delivered_at' => $data['delivery_status'] === 'delivered' ? now() : $delivery->delivered_at,
        ]);

        if (in_array($data['delivery_status'], ['shipped', 'in_transit', 'out_for_delivery'], true)
            && $transaction->status === 'paid') {
            $transaction->update(['status' => 'shipped']);
        }

        if ($transaction->buyer) {
            AppNotification::notifyUser($transaction->buyer, 'Delivery update',
                "Delivery for transaction #{$transaction->id} is now: {$delivery->status}.",
                route('transactions.show', $transaction));
        }

        $otpGenerated = false;
        if (! $wasDelivered && $data['delivery_status'] === 'delivered') {
            $otpGenerated = $this->createDemoDeliveryOtp($transaction);
        }

        $success = $statusChanged
            ? "Delivery status updated to {$newStatusLabel}."
            : 'Tracking information updated.';
        if ($otpGenerated) {
            $success .= ' An in-app confirmation OTP has been sent to the buyer.';
        }

        return back()->with('success', $success);
    }

    public function confirmDelivery(Request $request, Transaction $transaction)
    {
        abort_unless($transaction->delivery_user_id === $request->user()->id, 403);

        $data = $request->validate([
            'otp' => ['required', 'string', 'size:6'],
        ]);

        abort_if($transaction->hasOpenDispute(), 422, 'Cannot confirm delivery while a dispute is open.');
        abort_unless(in_array($transaction->status, ['paid', 'shipped'], true), 422,
            'This transaction cannot be confirmed now.');
        abort_unless($transaction->delivery && $transaction->delivery->status === 'delivered', 422,
            'Please mark this order as delivered before confirming with the OTP.');

        $otp = DeliveryOtp::where('transaction_id', $transaction->id)
            ->where('buyer_id', $transaction->buyer_id)
            ->whereNull('used_at')
            ->latest()
            ->first();

        abort_unless($otp && $otp->isUsable(), 422, 'No valid code. Ask the buyer to request a new code.');

        if (! Hash::check($data['otp'], $otp->code_hash)) {
            $otp->increment('attempts');
            if ($otp->fresh()->attempts >= 5) {
                return back()->withErrors(['otp' => 'Too many incorrect attempts. Ask the buyer to request a new code.']);
            }

            return back()->withErrors(['otp' => 'Incorrect code. Please verify the 6-digit OTP with the buyer.']);
        }

        $otp->update(['used_at' => now()]);

        $delivery = $transaction->delivery ?: Delivery::create(['transaction_id' => $transaction->id]);
        $delivery->update([
            'status' => 'delivered',
            'delivered_at' => $delivery->delivered_at ?? now(),
            'confirmed_at' => now(),
        ]);

        $transaction->update(['status' => 'completed', 'completed_at' => now()]);

        $payment = $transaction->payment;
        if ($payment && $payment->status === 'held') {
            $payment->update(['status' => 'released', 'released_at' => now()]);
        }

        if ($transaction->seller) {
            AppNotification::notifyUser($transaction->seller, 'Delivery confirmed',
                "Transaction #{$transaction->id} was completed. Payment marked released.",
                route('transactions.show', $transaction));
        }
        if ($transaction->buyer) {
            AppNotification::notifyUser($transaction->buyer, 'Delivery confirmed',
                "Transaction #{$transaction->id} was completed. Thank you for confirming delivery.",
                route('transactions.show', $transaction));
        }

        return back()->with('success', 'Delivery confirmed with OTP. Transaction completed and payment released.');
    }

    // Generate one 6-digit OTP for the buyer (no real email sent) and notify them in-app.
    // Never creates duplicate active OTPs if one is already usable for this delivery event.
    private function createDemoDeliveryOtp(Transaction $transaction): bool
    {
        $buyer = $transaction->buyer;
        if (! $buyer) {
            return false;
        }

        $existing = DeliveryOtp::where('transaction_id', $transaction->id)
            ->where('buyer_id', $buyer->id)
            ->whereNull('used_at')
            ->latest()
            ->first();

        if ($existing && $existing->isUsable()) {
            return false;
        }

        DeliveryOtp::where('transaction_id', $transaction->id)
            ->whereNull('used_at')
            ->update(['used_at' => now()]);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        DeliveryOtp::create([
            'transaction_id' => $transaction->id,
            'buyer_id' => $buyer->id,
            'code_hash' => Hash::make($code),
            'code_encrypted' => $code,
            'expires_at' => now()->addMinutes(10),
        ]);

        AppNotification::notifyUser(
            $buyer,
            'Safe Cart Delivery Confirmation',
            "Your order for transaction #{$transaction->id} ({$transaction->title}) was marked delivered. Open the transaction page to view your 6-digit OTP.",
            route('transactions.show', $transaction)
        );

        return true;
    }
}
