<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Delivery;
use App\Models\Dispute;
use App\Models\Payment;
use App\Models\SellerVerification;
use App\Models\SellerVerificationDocument;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    public function dashboard()
    {
        $deliveryAccounts = User::where('role', 'delivery') 
            ->withCount('assignedDeliveries')
            ->latest()
            ->take(6)
            ->get();

        return view('admin.dashboard', [
            'usersCount' => User::count(),
            'transactionsCount' => Transaction::count(),
            'openDisputesCount' => Dispute::where('status', '!=', 'resolved')->count(),
            'completedCount' => Transaction::where('status', 'completed')->count(),
            'deliveryUsersCount' => User::where('role', 'delivery')->count(),
            'recentTransactions' => Transaction::with(['seller.sellerProfile', 'buyer', 'delivery', 'deliveryUser'])->latest()->take(8)->get(),
            'recentDisputes' => Dispute::with(['transaction', 'opener'])->latest()->take(8)->get(),
            'deliveryAccounts' => $deliveryAccounts,
        ]);
    }

    public function users(Request $request)
    {
        $query = User::latest();

        $role = $request->query('role');
        if (in_array($role, ['buyer', 'seller', 'admin', 'delivery'], true)) {
            $query->where('role', $role);
        }

        $users = $query->paginate(15)->withQueryString();

        return view('admin.users', compact('users'));
    }

    public function updateUserRole(Request $request, User $user)
    {
        $data = $request->validate(['role' => ['required', 'in:buyer,seller,admin,delivery']]);
        $user->update($data);

        return back()->with('success', "Role for {$user->name} changed to {$data['role']}.");
    }

    public function transactions(Request $request)
    {
        $query = Transaction::with(['seller.sellerProfile', 'buyer', 'payment', 'delivery', 'deliveryUser', 'disputes'])->latest();
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        $transactions = $query->paginate(15)->withQueryString();
        $deliveryUsers = User::where('role', 'delivery')->where('is_active', true)->orderBy('name')->get();
        return view('admin.transactions', compact('transactions', 'deliveryUsers'));
    }

    // ---- Delivery Account Management ----
    public function deliveries()
    {
        $deliveryAccounts = User::where('role', 'delivery')
            ->withCount([
                'assignedDeliveries',
                'assignedDeliveries as delivered_count' => fn ($q) => $q->where('status', 'completed'),
                'assignedDeliveries as pending_count' => fn ($q) => $q->whereIn('status', ['paid', 'shipped']),
            ])
            ->latest()
            ->get();

        return view('admin.deliveries', compact('deliveryAccounts'));
    }

    public function storeDelivery(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['required', Password::min(8)],
        ]);

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password' => Hash::make($data['password']),
            'role' => 'delivery',
            'is_active' => true,
        ]);

        return redirect()->route('admin.deliveries')->with('success', 'Delivery account created.');
    }

    public function toggleDeliveryStatus(User $user)
    {
        abort_unless($user->role === 'delivery', 404);

        $user->update(['is_active' => ! $user->is_active]);
        $state = $user->is_active ? 'activated' : 'deactivated';

        return back()->with('success', "Delivery account for {$user->name} {$state}.");
    }

    // ---- Assign Delivery to Transaction ----
    public function assignDelivery(Request $request, Transaction $transaction)
    {
        abort_unless($transaction->isEligibleForDelivery(), 422,
            'Only paid or shipped transactions without an open dispute can be assigned for delivery.');

        $data = $request->validate([
            'delivery_user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(fn ($q) => $q->where('role', 'delivery')->where('is_active', true)),
            ],
        ]);

        $deliveryUser = User::where('id', $data['delivery_user_id'])
            ->where('role', 'delivery')
            ->where('is_active', true)
            ->firstOrFail();

        $transaction->update([
            'delivery_user_id' => $deliveryUser->id,
            'delivery_assigned_at' => now(),
        ]);

        if (! $transaction->delivery) {
            Delivery::create(['transaction_id' => $transaction->id]);
        }

        AppNotification::notifyUser(
            $deliveryUser,
            'New delivery assigned',
            "Transaction #{$transaction->id} ({$transaction->title}) has been assigned to you.",
            route('delivery.transactions.show', $transaction)
        );

        return back()->with('success', "Transaction #{$transaction->id} assigned to {$deliveryUser->name}.");
    }

    // ---- Admin Reports & CSV Export ----
    public function reports(Request $request)
    {
        $filters = $this->reportFilters($request);
        $txQuery = $this->filteredTransactionsQuery($filters);

        $overview = [
            'total_transactions' => (clone $txQuery)->count(),
            'completed_transactions' => (clone $txQuery)->where('status', 'completed')->count(),
            'in_progress_transactions' => (clone $txQuery)->whereIn('status', ['pending_agreement', 'awaiting_payment', 'paid', 'shipped'])->count(),
            'held_payments' => (clone $txQuery)->whereHas('payment', fn ($q) => $q->where('status', 'held'))->count(),
            'released_payments' => (clone $txQuery)->whereHas('payment', fn ($q) => $q->where('status', 'released'))->count(),
            'refunded_payments' => (clone $txQuery)->whereHas('payment', fn ($q) => $q->where('status', 'refunded'))->count(),
        ];

        $transactions = (clone $txQuery)
            ->with(['buyer', 'seller.sellerProfile', 'delivery', 'deliveryUser', 'payment'])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $disputeQuery = Dispute::query();
        if ($filters['from']) {
            $disputeQuery->whereDate('created_at', '>=', $filters['from']);
        }
        if ($filters['to']) {
            $disputeQuery->whereDate('created_at', '<=', $filters['to']);
        }

        $disputesReport = [
            'total' => (clone $disputeQuery)->count(),
            'open' => (clone $disputeQuery)->whereIn('status', ['open', 'under_review'])->count(),
            'resolved' => (clone $disputeQuery)->where('status', 'resolved')->count(),
            'release_seller' => (clone $disputeQuery)->where('decision', 'release_seller')->count(),
            'refund_buyer' => (clone $disputeQuery)->where('decision', 'refund_buyer')->count(),
            'no_action' => (clone $disputeQuery)->where('decision', 'no_action')->count(),
        ];

        $deliveryAccounts = User::where('role', 'delivery')
            ->withCount([
                'assignedDeliveries as assigned_count' => fn ($q) => $this->applyDateRange($q, $filters),
                'assignedDeliveries as delivered_count' => fn ($q) => $this->applyDateRange($q, $filters)
                    ->where(fn ($iq) => $iq->where('status', 'completed')
                        ->orWhereHas('delivery', fn ($dq) => $dq->where('status', 'delivered'))),
                'assignedDeliveries as pending_count' => fn ($q) => $this->applyDateRange($q, $filters)
                    ->whereIn('status', ['paid', 'shipped']),
            ])
            ->orderBy('name')
            ->get();

        return view('admin.reports', compact('overview', 'transactions', 'disputesReport', 'deliveryAccounts', 'filters'));
    }

    public function exportReportsCsv(Request $request)
    {
        $filters = $this->reportFilters($request);
        $rows = $this->filteredTransactionsQuery($filters)
            ->with(['buyer', 'seller.sellerProfile', 'delivery', 'deliveryUser', 'payment'])
            ->latest()
            ->get();

        $filename = 'safe-cart-report-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Transaction ID',
                'Product',
                'Buyer',
                'Seller',
                'Amount (EGP)',
                'Transaction Status',
                'Payment Status',
                'Delivery Status',
                'Assigned Delivery',
                'Created At',
            ]);

            foreach ($rows as $tx) {
                fputcsv($out, [
                    $tx->id,
                    $tx->title,
                    $tx->buyer?->name ?? '—',
                    $tx->seller?->displayName() ?? '—',
                    number_format((float) $tx->amount, 2, '.', ''),
                    $tx->status,
                    $tx->payment?->status ?? 'unpaid',
                    $tx->delivery?->status ?? 'none',
                    $tx->deliveryUser?->name ?? 'Unassigned',
                    $tx->created_at?->format('Y-m-d H:i') ?? '',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function reportFilters(Request $request): array
    {
        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'status' => ['nullable', 'in:pending_agreement,awaiting_payment,paid,shipped,disputed,completed,rejected,cancelled'],
            'delivery_status' => ['nullable', 'in:preparing,shipped,in_transit,out_for_delivery,delivered'],
        ]);

        return [
            'from' => $data['from'] ?? null,
            'to' => $data['to'] ?? null,
            'status' => $data['status'] ?? null,
            'delivery_status' => $data['delivery_status'] ?? null,
        ];
    }

    private function filteredTransactionsQuery(array $filters)
    {
        $query = Transaction::query();
        $this->applyDateRange($query, $filters);

        if ($filters['status']) {
            $query->where('status', $filters['status']);
        }
        if ($filters['delivery_status']) {
            $query->whereHas('delivery', fn ($dq) => $dq->where('status', $filters['delivery_status']));
        }

        return $query;
    }

    private function applyDateRange($query, array $filters)
    {
        if ($filters['from']) {
            $query->whereDate('created_at', '>=', $filters['from']);
        }
        if ($filters['to']) {
            $query->whereDate('created_at', '<=', $filters['to']);
        }

        return $query;
    }

    // List verification requests that are still open for review
    // (submitted or under_review).
    public function verifications(Request $request)
    {
        $user = $request->user();
        abort_unless($user && $user->role === 'admin', 403);

        $verifications = SellerVerification::whereIn('status', ['submitted', 'under_review'])
            ->with(['sellerProfile.user', 'submitter'])
            ->latest()
            ->paginate(15);

        return view('admin.verifications', compact('verifications'));
    }

    // Show one verification request with seller details and documents.
    public function verificationShow(Request $request, SellerVerification $verification)
    {
        $user = $request->user();
        abort_unless($user && $user->role === 'admin', 403);

        $verification->loadMissing(['sellerProfile.user', 'submitter', 'reviewer', 'documents.uploader']);

        return view('admin.verification-show', compact('verification'));
    }

    // Download a verification document from the private verification disk.
    // The document must belong to the requested verification.
    public function verificationDocument(Request $request, SellerVerification $verification, SellerVerificationDocument $document)
    {
        $user = $request->user();
        abort_unless($user && $user->role === 'admin', 403);

        abort_unless($document->seller_verification_id === $verification->id, 404);

        return Storage::disk('verification')->download($document->file_path);
    }

    // Approve or reject a verification request.
    public function review(Request $request, SellerVerification $verification)
    {
        $user = $request->user();
        abort_unless($user && $user->role === 'admin', 403);

        // Only submitted/under_review requests can be reviewed.
        if (! in_array($verification->status, ['submitted', 'under_review'], true)) {
            abort(422, 'This verification request has already been reviewed.');
        }

        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'feedback' => ['required', 'string', 'max:2000'],
        ]);

        // Transaction with row lock to prevent conflicting review actions.
        $verification = DB::transaction(function () use ($verification, $data, $user) {
            SellerVerification::whereKey($verification->id)->lockForUpdate();
            $verification = $verification->fresh();

            // Re-check status under lock.
            if (! in_array($verification->status, ['submitted', 'under_review'], true)) {
                abort(422, 'This verification request has already been reviewed.');
            }

            // Approval requires all required documents:
            // individual: government_id + proof_of_address; business: business_license + proof_of_address.
            if ($data['decision'] === 'approved') {
                $required = $verification->sellerProfile && $verification->sellerProfile->seller_type === 'business'
                    ? ['business_license', 'proof_of_address']
                    : ['government_id', 'proof_of_address'];

                $types = $verification->documents()->pluck('type')->all();
                $missing = array_values(array_diff($required, $types));

                if ($missing) {
                    throw ValidationException::withMessages([
                        'decision' => 'Missing required document(s): ' . implode(', ', $missing),
                    ]);
                }
            }

            $verification->update([
                'status' => $data['decision'],
                'reviewer_id' => $user->id,
                'reviewed_at' => now(),
                'seller_visible_notes' => $data['feedback'],
            ]);

            if ($data['decision'] === 'approved') {
                // Enable the real-verified state on the seller profile.
                $verification->sellerProfile->update([
                    'status' => 'verified',
                    'verification_source' => 'manual_review',
                    'verified_at' => now(),
                ]);
            } else {
                // Rejected: profile is marked rejected so it does not count as verified.
                $verification->sellerProfile->update([
                    'status' => 'rejected',
                ]);
            }

            return $verification;
        });

        // Notify the seller (submitter) about the decision.
        $seller = $verification->submitter;
        if ($seller) {
            AppNotification::notifyUser($seller, $data['decision'] === 'approved' ? 'Verification approved' : 'Verification rejected',
                "Your verification request #{$verification->id} was " . $data['decision'] . '.',
                route('seller.verification'));
        }

        return back()->with('success', 'Verification request ' . $data['decision'] . '.');
    }
}
