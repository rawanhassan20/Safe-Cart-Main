<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Dispute;
use App\Models\DisputeEvidence;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DisputeController extends Controller
{
    // List disputes: admin sees all; buyer/seller see disputes they opened,
    // disputes filed against them, and disputes on their transactions.
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Dispute::with([
            'transaction.seller.sellerProfile',
            'transaction.buyer',
            'transaction.product',
            'opener',
            'againstUser.sellerProfile',
        ])->withCount('evidence')->latest();

        if ($user->role === 'buyer') {
            $query->where(function ($q) use ($user) {
                $q->where('opened_by', $user->id)
                    ->orWhere('against_user_id', $user->id)
                    ->orWhereHas('transaction', fn ($tq) => $tq->where('buyer_id', $user->id));
            });
        } elseif ($user->role === 'seller') {
            $query->where(function ($q) use ($user) {
                $q->where('opened_by', $user->id)
                    ->orWhere('against_user_id', $user->id)
                    ->orWhereHas('transaction', fn ($tq) => $tq->where('seller_id', $user->id));
            });
        }

        $currentType = $user->role === 'seller' ? (string) $request->query('type', '') : '';
        $currentStatus = (string) $request->query('status', '');

        if ($user->role === 'seller' && $currentType !== '') {
            if ($currentType === 'created') {
                $query->where('opened_by', $user->id);
            } elseif ($currentType === 'against') {
                $query->where('opened_by', '!=', $user->id)
                    ->where(function ($q) use ($user) {
                        $q->where('against_user_id', $user->id)
                            ->orWhereHas('transaction', fn ($tq) => $tq->where('seller_id', $user->id));
                    });
            }
        }

        if ($currentStatus !== '') {
            if ($currentStatus === 'open') {
                $query->whereIn('status', ['open', 'under_review']);
            } elseif ($currentStatus === 'resolved') {
                $query->where('status', 'resolved');
            } else {
                $query->where('status', $currentStatus);
            }
        }

        $disputes = $query->paginate(10)->withQueryString();

        $complaintTargets = collect();
        $eligibleTransactions = collect();
        if (in_array($user->role, ['buyer', 'seller'], true)) {
            $complaintTargets = User::whereIn('role', ['buyer', 'seller'])
                ->where('id', '!=', $user->id)
                ->with('sellerProfile')
                ->orderBy('role')
                ->orderBy('name')
                ->get();

            $txQuery = Transaction::where(fn ($q) => $q->where('buyer_id', $user->id)->orWhere('seller_id', $user->id))
                ->whereNotIn('status', ['pending_agreement', 'rejected', 'cancelled', 'completed'])
                ->whereDoesntHave('disputes', fn ($dq) => $dq->where('status', '!=', 'resolved'))
                ->with(['buyer', 'seller.sellerProfile'])
                ->latest();

            if ($user->role === 'seller') {
                $txQuery->excludeCatalogSamples();
            }

            $eligibleTransactions = $txQuery->get();
        }

        $showOpenForm = $request->boolean('open');

        return view('disputes.index', compact(
            'disputes',
            'currentStatus',
            'currentType',
            'complaintTargets',
            'eligibleTransactions',
            'showOpenForm'
        ));
    }

    // Unified Open Dispute / Submit Complaint handler for Buyers and Sellers.
    // Supports either a transaction-linked dispute (when transaction_id is chosen)
    // or a direct user-to-user complaint (when transaction_id is omitted).
    public function storeUnified(Request $request)
    {
        $user = $request->user();
        abort_unless($user && in_array($user->role, ['buyer', 'seller'], true), 403);

        $data = $request->validate([
            'transaction_id' => ['nullable', 'integer', 'exists:transactions,id'],
            'against_user_id' => [
                'nullable',
                'required_without:transaction_id',
                'integer',
                Rule::exists('users', 'id')->where(fn ($q) => $q->whereIn('role', ['buyer', 'seller'])),
                'not_in:' . $user->id,
            ],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'evidence' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'evidence_note' => ['nullable', 'string', 'max:255'],
        ]);

        $transaction = null;
        $againstUser = null;

        if (! empty($data['transaction_id'])) {
            $transaction = Transaction::with(['buyer', 'seller'])->findOrFail($data['transaction_id']);
            abort_unless($transaction->involves($user->id), 403);
            abort_if($transaction->hasOpenDispute(), 422, 'There is already an open dispute for this transaction.');
            abort_if($transaction->status === 'completed', 422, 'A dispute cannot be opened on a completed transaction.');
            abort_if(in_array($transaction->status, ['pending_agreement', 'rejected', 'cancelled'], true), 422,
                'A dispute cannot be opened before the agreement is accepted.');

            $againstUser = $transaction->seller_id === $user->id ? $transaction->buyer : $transaction->seller;
        } else {
            $againstUser = User::findOrFail($data['against_user_id']);
        }

        $dispute = Dispute::create([
            'transaction_id' => $transaction?->id,
            'opened_by' => $user->id,
            'against_user_id' => $againstUser?->id,
            'title' => $data['title'],
            'description' => $data['description'],
            'status' => 'open',
        ]);

        if ($request->hasFile('evidence')) {
            $file = $request->file('evidence');
            DisputeEvidence::create([
                'dispute_id' => $dispute->id,
                'user_id' => $user->id,
                'file_path' => $file->store('evidence', 'public'),
                'file_name' => $file->getClientOriginalName(),
                'note' => $data['evidence_note'] ?? null,
            ]);
        }

        if ($transaction && $transaction->status !== 'completed') {
            $transaction->update(['status' => 'disputed']);
        }

        if ($againstUser) {
            AppNotification::notifyUser(
                $againstUser,
                $transaction ? 'Dispute opened' : 'Complaint filed against you',
                $transaction
                    ? "A dispute was opened on transaction #{$transaction->id}."
                    : "{$user->name} filed a complaint: {$dispute->title}.",
                route('disputes.show', $dispute)
            );
        }

        User::where('role', 'admin')->each(fn ($admin) => AppNotification::notifyUser(
            $admin,
            'New dispute',
            "Dispute #{$dispute->id} needs review.",
            route('disputes.show', $dispute)
        ));

        return redirect()
            ->route('disputes.show', $dispute)
            ->with('success', 'Dispute submitted successfully.');
    }

    // Seller submits a direct complaint against another registered user (Buyer or Seller),
    // without requiring an eligible transaction.
    public function storeSellerComplaint(Request $request)
    {
        $user = $request->user();
        abort_unless($user && $user->role === 'seller', 403);

        $data = $request->validate([
            'seller_name' => ['required', 'string', 'max:255'],
            'against_user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(fn ($q) => $q->whereIn('role', ['buyer', 'seller'])),
                'not_in:' . $user->id,
            ],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'evidence' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'evidence_note' => ['nullable', 'string', 'max:255'],
        ]);

        $againstUser = User::findOrFail($data['against_user_id']);

        $dispute = Dispute::create([
            'transaction_id' => null,
            'opened_by' => $user->id,
            'against_user_id' => $againstUser->id,
            'title' => $data['title'],
            'description' => $data['description'],
            'status' => 'open',
        ]);

        if ($request->hasFile('evidence')) {
            $file = $request->file('evidence');
            DisputeEvidence::create([
                'dispute_id' => $dispute->id,
                'user_id' => $user->id,
                'file_path' => $file->store('evidence', 'public'),
                'file_name' => $file->getClientOriginalName(),
                'note' => $data['evidence_note'] ?? null,
            ]);
        }

        AppNotification::notifyUser(
            $againstUser,
            'Complaint filed against you',
            "{$data['seller_name']} filed a complaint: {$dispute->title}.",
            route('disputes.show', $dispute)
        );

        User::where('role', 'admin')->each(fn ($admin) => AppNotification::notifyUser(
            $admin,
            'New dispute',
            "Dispute #{$dispute->id} needs review.",
            route('disputes.show', $dispute)
        ));

        return redirect()
            ->route('disputes.index', ['type' => 'created'])
            ->with('success', 'Complaint submitted successfully.');
    }

    // Only the buyer who owns the transaction can open a transaction-linked dispute.
    public function create(Request $request, Transaction $transaction)
    {
        abort_unless($transaction->buyer_id === $request->user()->id, 403);
        abort_if($transaction->status === 'completed', 422,
            'A dispute cannot be opened on a completed transaction.');

        return view('disputes.create', compact('transaction'));
    }

    public function store(Request $request, Transaction $transaction)
    {
        abort_unless($transaction->buyer_id === $request->user()->id, 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'evidence' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'evidence_note' => ['nullable', 'string', 'max:255'],
        ]);

        abort_if($transaction->hasOpenDispute(), 422, 'There is already an open dispute for this transaction.');
        abort_if($transaction->status === 'completed', 422,
            'A dispute cannot be opened on a completed transaction.');
        abort_if(in_array($transaction->status, ['pending_agreement', 'rejected', 'cancelled'], true), 422,
            'A dispute cannot be opened before the agreement is accepted.');

        $dispute = Dispute::create([
            'transaction_id' => $transaction->id,
            'opened_by' => $request->user()->id,
            'against_user_id' => $transaction->seller_id,
            'title' => $data['title'],
            'description' => $data['description'],
            'status' => 'open',
        ]);

        if ($request->hasFile('evidence')) {
            $file = $request->file('evidence');
            DisputeEvidence::create([
                'dispute_id' => $dispute->id,
                'user_id' => $request->user()->id,
                'file_path' => $file->store('evidence', 'public'),
                'file_name' => $file->getClientOriginalName(),
                'note' => $data['evidence_note'] ?? null,
            ]);
        }

        // Block completion / payment release while this dispute is open.
        if ($transaction->status !== 'completed') {
            $transaction->update(['status' => 'disputed']);
        }

        $other = $transaction->seller_id === $request->user()->id ? $transaction->buyer : $transaction->seller;
        if ($other) {
            AppNotification::notifyUser($other, 'Dispute opened',
                "A dispute was opened on transaction #{$transaction->id}.", route('disputes.show', $dispute));
        }

        User::where('role', 'admin')->each(fn ($admin) => AppNotification::notifyUser(
            $admin, 'New dispute', "Dispute #{$dispute->id} needs review.", route('disputes.show', $dispute)
        ));

        return redirect()->route('disputes.show', $dispute)->with('success', 'Dispute opened. Please add your response and evidence.');
    }

    public function show(Request $request, Dispute $dispute)
    {
        $user = $request->user();
        $transaction = $dispute->transaction;

        abort_unless(
            $user->role === 'admin' || $dispute->involvesUser($user->id),
            403
        );

        $dispute->load([
            'transaction.seller.sellerProfile',
            'transaction.buyer',
            'transaction.payment',
            'opener',
            'againstUser.sellerProfile',
            'resolver',
            'evidence.user',
            'messages.user',
        ]);

        return view('disputes.show', compact('dispute', 'transaction'));
    }

    // Buyer/seller response message.
    public function respond(Request $request, Dispute $dispute)
    {
        abort_unless($dispute->involvesUser($request->user()->id), 403);
        abort_if($dispute->status === 'resolved', 422, 'This dispute is already resolved.');

        $data = $request->validate(['message' => ['required', 'string']]);
        $dispute->messages()->create(['user_id' => $request->user()->id, 'message' => $data['message']]);

        return back()->with('success', 'Response posted.');
    }

    // Upload an evidence file (image or PDF, max 5 MB).
    public function uploadEvidence(Request $request, Dispute $dispute)
    {
        abort_unless($dispute->involvesUser($request->user()->id), 403);
        abort_if($dispute->status === 'resolved', 422, 'This dispute is already resolved.');

        $data = $request->validate([
            'evidence' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $file = $request->file('evidence');
        DisputeEvidence::create([
            'dispute_id' => $dispute->id,
            'user_id' => $request->user()->id,
            'file_path' => $file->store('evidence', 'public'),
            'file_name' => $file->getClientOriginalName(),
            'note' => $data['note'] ?? null,
        ]);

        return back()->with('success', 'Evidence uploaded.');
    }

    // Admin records a decision. This settles the payment status when linked to a transaction.
    public function resolve(Request $request, Dispute $dispute)
    {
        abort_unless($request->user()->role === 'admin', 403);
        abort_if($dispute->status === 'resolved', 422, 'This dispute is already resolved.');

        $data = $request->validate([
            'decision' => ['required', 'in:refund_buyer,release_seller,no_action'],
            'admin_notes' => ['required', 'string'],
        ]);

        $dispute->update([
            'status' => 'resolved',
            'decision' => $data['decision'],
            'admin_notes' => $data['admin_notes'],
            'resolved_by' => $request->user()->id,
            'resolved_at' => now(),
        ]);

        $transaction = $dispute->transaction;
        if ($transaction) {
            $transaction->loadMissing('payment');
            $payment = $transaction->payment;

            if ($data['decision'] === 'refund_buyer' && $payment) {
                $payment->update(['status' => 'refunded', 'refunded_at' => now()]);
                $transaction->update(['status' => 'cancelled']);
            } elseif ($data['decision'] === 'release_seller' && $payment) {
                $payment->update(['status' => 'released', 'released_at' => now()]);
                $transaction->update(['status' => 'completed', 'completed_at' => now()]);
            } elseif ($data['decision'] === 'no_action') {
                // Restore the pre-dispute stage based on payment/delivery state.
                $restored = $payment && $payment->status === 'held' ? 'paid' : 'awaiting_payment';
                if ($payment && $payment->status === 'released') {
                    $restored = 'completed';
                }
                $transaction->update(['status' => $restored]);
            }

            $parties = collect([$transaction->buyer, $transaction->seller])->filter();
        } else {
            $parties = collect([$dispute->opener, $dispute->againstUser])->filter();
        }

        foreach ($parties->unique('id') as $party) {
            AppNotification::notifyUser($party, 'Dispute resolved',
                "Dispute #{$dispute->id} was resolved: {$data['decision']}.", route('disputes.show', $dispute));
        }

        return back()->with('success', $transaction
            ? 'Decision recorded and transaction settled (payment status updated).'
            : 'Decision recorded and parties notified.');
    }
}
