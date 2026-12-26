<?php

namespace App\Http\Controllers;

use App\Mail\DeliveryOtpMail;
use App\Models\AppNotification;
use App\Models\Delivery;
use App\Models\DeliveryOtp;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TransactionController extends Controller
{
    // Seller: list own transactions. Buyer: history. Admin: everything.
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Transaction::with(['seller.sellerProfile', 'buyer', 'product', 'payment', 'delivery'])->latest();

        if ($user->role === 'seller') {
            $query->where('seller_id', $user->id)->excludeCatalogSamples();
        } elseif ($user->role === 'buyer') {
            $query->where('buyer_id', $user->id);
        }

        if ($request->filled('status')) {
            $status = (string) $request->status;
            if ($status === 'pending') {
                $query->whereIn('status', ['pending_agreement', 'awaiting_payment']);
            } elseif ($status === 'on_hold') {
                $query->whereIn('status', ['paid', 'shipped']);
            } else {
                $query->where('status', $status);
            }
        }

        if ($request->filled('q')) {
            $term = trim((string) $request->q);
            $idTerm = ltrim($term, '#');
            $query->where(function ($q) use ($term, $idTerm) {
                $q->where('title', 'like', "%{$term}%")
                    ->orWhereHas('buyer', fn ($bq) => $bq->where('name', 'like', "%{$term}%"));
                if (ctype_digit($idTerm)) {
                    $q->orWhere('id', (int) $idTerm);
                }
            });
        }

        $transactions = $query->paginate(10)->withQueryString();

        return view('transactions.index', compact('transactions'));
    }

    public function create(Request $request)
    {
        $products = $request->user()->sellerOwnedProducts()
            ->latest()
            ->get();

        return view('transactions.create', compact('products'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['nullable', 'exists:products,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'expected_delivery_date' => ['required', 'date', 'after_or_equal:today'],
            'conditions' => ['nullable', 'string', 'max:2000'],
        ]);

        // A seller may only build a transaction from their own non-sample product.
        if (! empty($data['product_id'])) {
            $product = Product::findOrFail($data['product_id']);
            abort_unless($product->seller_id === $request->user()->id && ! $product->is_sample, 403);
        }

        $transaction = Transaction::create([
            'token' => Str::random(40),
            'seller_id' => $request->user()->id,
            'product_id' => $data['product_id'] ?? null,
            'buyer_id' => null,
            'title' => $data['title'],
            'description' => $data['description'],
            'amount' => $data['amount'],
            'expected_delivery_date' => $data['expected_delivery_date'],
            'conditions' => $data['conditions'] ?? null,
            'status' => 'pending_agreement',
        ]);

        Delivery::create(['transaction_id' => $transaction->id]);

        return redirect()->route('transactions.show', $transaction)
            ->with('success', 'Transaction created. Share the link below with your buyer.');
    }

    // Buyer-initiated purchase for sample/demo catalog products only.
    public function buySample(Request $request, Product $product)
    {
        abort_unless($request->user()->role === 'buyer', 403);
        abort_unless($product->is_sample, 403, 'Only sample products can be purchased from the catalog.');

        $data = $request->validate([
            'expected_delivery_date' => ['required', 'date', 'after_or_equal:today'],
        ]);

        $transaction = Transaction::create([
            'token' => Str::random(40),
            'seller_id' => $product->seller_id,
            'product_id' => $product->id,
            'buyer_id' => $request->user()->id,
            'title' => $product->title,
            'description' => $product->description,
            'amount' => $product->price,
            'expected_delivery_date' => $data['expected_delivery_date'],
            'conditions' => null,
            'status' => 'pending_agreement',
        ]);

        Delivery::create(['transaction_id' => $transaction->id]);

        return redirect()->route('transactions.show', $transaction)
            ->with('success', 'Sample product selected. Please review and accept the agreement to continue.');
    }

    // Buyer-initiated transaction for a product found outside Safe Cart.
    public function createExternal(Request $request)
    {
        abort_unless($request->user()->role === 'buyer', 403);

        return view('transactions.external-create');
    }

    public function storeExternal(Request $request)
    {
        abort_unless($request->user()->role === 'buyer', 403);

        $data = $request->validate([
            'external_url' => ['required', 'string', 'max:2048', 'url', 'regex:/^https?:\/\//i'],
            'title' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'seller_email' => ['required', 'email', 'max:255'],
            'expected_delivery_date' => ['required', 'date', 'after_or_equal:today'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $seller = User::where('email', trim($data['seller_email']))->first();

        if (! $seller || $seller->role !== 'seller') {
            throw ValidationException::withMessages(['seller_email' => 'No seller account was found with that email address.']);
        }
        if ($seller->id === $request->user()->id) {
            throw ValidationException::withMessages(['seller_email' => 'You cannot enter your own email as the seller.']);
        }
        if (! $this->sellerCanSell($seller)) {
            throw ValidationException::withMessages(['seller_email' => 'The seller account for this email is not verified yet.']);
        }

        // Same agreement snapshot, delivery record and status as every other transaction.
        $transaction = Transaction::create([
            'token' => Str::random(40),
            'seller_id' => $seller->id,
            'buyer_id' => $request->user()->id,
            'product_id' => null,
            'external_url' => $data['external_url'],
            'title' => $data['title'],
            'description' => $data['description'] ?? '',
            'amount' => $data['amount'],
            'expected_delivery_date' => $data['expected_delivery_date'],
            'conditions' => null,
            'status' => 'pending_agreement',
        ]);

        Delivery::create(['transaction_id' => $transaction->id]);

        return redirect()->route('transactions.show', $transaction)
            ->with('success', 'Transaction created. Review and accept the agreement to continue.');
    }

    // Matches EnsureVerifiedSellerMiddleware: verified sellers may sell transactions.
    private function sellerCanSell(User $seller): bool
    {
        $profile = $seller->sellerProfile;

        return (bool) $profile && ($profile->isReallyVerified()
            || (in_array(app()->environment(), ['local', 'testing'], true) && $profile->isDemoVerified()));
    }

    // Detail page by id (owner, assigned buyer, or admin only).
    public function show(Request $request, Transaction $transaction)
    {
        $this->authorizeAccess($request, $transaction);
        $transaction->load(['seller.sellerProfile', 'buyer', 'product', 'payment', 'delivery', 'deliveryUser', 'disputes']);

        $user = $request->user();
        $deliveryUsers = $user->role === 'admin'
            ? User::where('role', 'delivery')->where('is_active', true)->orderBy('name')->get()
            : collect();

        $activeDemoOtp = null;
        if ($user->id === $transaction->buyer_id
            && in_array($transaction->status, ['paid', 'shipped'], true)
            && $transaction->delivery
            && $transaction->delivery->status === 'delivered'
            && ! $transaction->hasOpenDispute()) {
            $candidate = DeliveryOtp::where('transaction_id', $transaction->id)
                ->where('buyer_id', $user->id)
                ->whereNull('used_at')
                ->latest()
                ->first();
            if ($candidate && $candidate->isUsable()) {
                $activeDemoOtp = $candidate;
            }
        }

        return view('transactions.show', compact('transaction', 'deliveryUsers', 'activeDemoOtp'));
    }

    // Shared link page: /t/{token}
    public function showByToken(Request $request, string $token)
    {
        $transaction = Transaction::where('token', $token)
            ->with(['seller.sellerProfile', 'buyer', 'product', 'payment', 'delivery', 'disputes'])
            ->firstOrFail();

        $user = $request->user();

        // Guests must log in first (Laravel sends them back here after login).
        if (! $user) {
            return redirect()->guest(route('transactions.byToken', $token));
        }

        // The seller or an admin can open their own link to preview / copy it.
        if ($user->role === 'admin' || $transaction->seller_id === $user->id) {
            return view('transactions.show', compact('transaction'));
        }

        abort_unless($user->role === 'buyer', 403);

        // First buyer to open the link becomes the buyer on this transaction.
        if ($transaction->buyer_id === null) {
            $transaction->update(['buyer_id' => $user->id]);
            $transaction->refresh();
        }

        abort_unless($transaction->buyer_id === $user->id, 403, 'This transaction belongs to another buyer.');

        return view('transactions.show', compact('transaction'));
    }

    public function accept(Request $request, Transaction $transaction)
    {
        abort_unless($transaction->buyer_id === $request->user()->id, 403);
        abort_unless($transaction->status === 'pending_agreement', 422, 'This agreement can no longer be accepted.');

        $transaction->update([
            'status' => 'awaiting_payment',
            'accepted_at' => now(),
        ]);

        AppNotification::notifyUser($transaction->seller, 'Agreement accepted',
            "The buyer accepted transaction #{$transaction->id}.", route('transactions.show', $transaction));

        return back()->with('success', 'Agreement accepted. You can now proceed to checkout.');
    }

    public function reject(Request $request, Transaction $transaction)
    {
        abort_unless($transaction->buyer_id === $request->user()->id, 403);
        abort_unless($transaction->status === 'pending_agreement', 422, 'This agreement can no longer be rejected.');

        $transaction->update([
            'status' => 'rejected',
            'rejected_at' => now(),
        ]);

        AppNotification::notifyUser($transaction->seller, 'Agreement rejected',
            "The buyer rejected transaction #{$transaction->id}.", route('transactions.show', $transaction));

        return back()->with('success', 'Agreement rejected.');
    }

    // Seller updates delivery progress.
    public function updateDelivery(Request $request, Transaction $transaction)
    {
        abort_unless($transaction->seller_id === $request->user()->id, 403);

        $data = $request->validate([
            'delivery_status' => ['required', 'in:preparing,shipped,in_transit,out_for_delivery,delivered'],
            'tracking_info' => ['nullable', 'string', 'max:255'],
        ]);

        abort_if($transaction->hasOpenDispute(), 422, 'Delivery cannot be changed while a dispute is open.');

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

        // Nothing actually changed: inform the seller, do not notify the buyer.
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

        // Becoming "delivered" creates the buyer's in-app simulated email OTP once.
        $otpCreated = false;
        if (! $wasDelivered && $data['delivery_status'] === 'delivered') {
            $otpCreated = $this->sendNewDeliveryOtp($transaction, false);
        }

        $success = $statusChanged
            ? "Delivery status updated to {$newStatusLabel}."
            : 'Tracking information updated.';
        if ($otpCreated) {
            $success .= ' An in-app confirmation OTP has been sent to the buyer.';
        }

        return back()->with('success', $success);
    }

    // Buyer asks for a new confirmation code (invalidates any previous unused OTP).
    public function requestOtp(Request $request, Transaction $transaction)
    {
        abort_unless($transaction->buyer_id === $request->user()->id, 403);
        abort_unless(in_array($transaction->status, ['paid', 'shipped'], true), 422,
            'A confirmation code is only available after payment and shipment.');
        abort_unless($transaction->delivery && $transaction->delivery->status === 'delivered', 422,
            'The delivery has not been marked as delivered yet.');
        abort_if($transaction->hasOpenDispute(), 422, 'Cannot request a confirmation code while a dispute is open.');

        if (! $this->sendNewDeliveryOtp($transaction, true)) {
            return back()->with('error', 'Could not generate a new confirmation code.');
        }

        return back()->with('success', 'A new 6-digit confirmation code is now available in your Safe Cart Delivery Confirmation notice below. It expires in 10 minutes.');
    }

    // Buyer confirms receipt with the OTP. This completes the transaction.
    public function confirmDelivery(Request $request, Transaction $transaction)
    {
        abort_unless($transaction->buyer_id === $request->user()->id, 403);

        $data = $request->validate([
            'otp' => ['required', 'string', 'size:6'],
        ]);

        abort_if($transaction->hasOpenDispute(), 422, 'Cannot confirm delivery while a dispute is open.');
        abort_unless(in_array($transaction->status, ['paid', 'shipped'], true), 422,
            'This transaction cannot be confirmed now.');
        abort_unless($transaction->delivery && $transaction->delivery->status === 'delivered', 422,
            'The seller has not marked this order as delivered yet.');

        $otp = DeliveryOtp::where('transaction_id', $transaction->id)
            ->where('buyer_id', $request->user()->id)
            ->whereNull('used_at')
            ->latest()
            ->first();

        abort_unless($otp && $otp->isUsable(), 422, 'No valid code. Please request a new code.');

        if (! Hash::check($data['otp'], $otp->code_hash)) {
            $otp->increment('attempts');
            abort(422, 'Incorrect code.');
        }

        $otp->update(['used_at' => now()]);

        $delivery = $transaction->delivery ?: Delivery::create(['transaction_id' => $transaction->id]);
        $delivery->update([
            'status' => 'delivered',
            'delivered_at' => now(),
            'confirmed_at' => now(),
        ]);

        // No open dispute => the held payment can be released to the seller.
        $transaction->update(['status' => 'completed', 'completed_at' => now()]);

        $payment = $transaction->payment;
        if ($payment && $payment->status === 'held') {
            $payment->update(['status' => 'released', 'released_at' => now()]);
        }

        AppNotification::notifyUser($transaction->seller, 'Delivery confirmed',
            "Transaction #{$transaction->id} was completed. Payment marked released.",
            route('transactions.show', $transaction));
        AppNotification::notifyUser($transaction->buyer, 'Delivery confirmed',
            "Transaction #{$transaction->id} was completed. Thank you for confirming delivery.",
            route('transactions.show', $transaction));

        return back()->with('success', 'Delivery confirmed. Transaction completed and payment released.');
    }

    // Create a fresh 6-digit OTP for this transaction's buyer (simulated email, no SMTP).
    // Stores both bcrypt hash (for verification) and encrypted copy (for buyer display).
    private function sendNewDeliveryOtp(Transaction $transaction, bool $forceNew = true): bool
    {
        $buyer = $transaction->buyer;
        if (! $buyer) {
            return false;
        }

        if (! $forceNew) {
            $existing = DeliveryOtp::where('transaction_id', $transaction->id)
                ->where('buyer_id', $buyer->id)
                ->whereNull('used_at')
                ->latest()
                ->first();
            if ($existing && $existing->isUsable()) {
                return false;
            }
        }

        // Invalidate any previous unused codes for this transaction.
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

    private function authorizeAccess(Request $request, Transaction $transaction): void
    {
        $user = $request->user();

        if ($user->role === 'admin') {
            return;
        }

        abort_unless($transaction->involves($user->id), 403);
    }
}
