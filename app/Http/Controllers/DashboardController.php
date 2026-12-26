<?php

namespace App\Http\Controllers;

use App\Models\Dispute;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function buyer(Request $request)
    {
        $user = $request->user();

        $transactions = $user->purchases()
            ->with(['seller.sellerProfile', 'payment', 'delivery'])
            ->latest()
            ->take(10)
            ->get();

        return view('buyer.dashboard', [
            'transactions' => $transactions,
            'pendingCount' => $user->purchases()->where('status', 'pending_agreement')->count(),
            'activeCount' => $user->purchases()->whereIn('status', ['awaiting_payment', 'paid', 'shipped'])->count(),
            'completedCount' => $user->purchases()->where('status', 'completed')->count(),
        ]);
    }

    public function seller(Request $request)
    {
        $user = $request->user();

        $sellerSales = $user->sales()->excludeCatalogSamples();

        $transactions = (clone $sellerSales)
            ->with(['buyer', 'product', 'payment', 'delivery'])
            ->latest()
            ->take(10)
            ->get();

        $openDisputesCount = Dispute::whereIn('status', ['open', 'under_review'])
            ->where(function ($q) use ($user) {
                $q->where('opened_by', $user->id)
                    ->orWhere('against_user_id', $user->id)
                    ->orWhereHas('transaction', fn ($tq) => $tq->where('seller_id', $user->id));
            })
            ->count();

        return view('seller.dashboard', [
            'transactions' => $transactions,
            'productsCount' => $user->sellerOwnedProducts()->count(),
            'pendingCount' => (clone $sellerSales)->where('status', 'pending_agreement')->count(),
            'completedCount' => (clone $sellerSales)->where('status', 'completed')->count(),
            'openDisputesCount' => $openDisputesCount,
            'sellerProfile' => $user->sellerProfile,
        ]);
    }
}
