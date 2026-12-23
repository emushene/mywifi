<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');

        $payments = Payment::with(['location', 'package', 'wifiSession'])
            ->when(
                in_array($status, ['pending', 'paid', 'failed'], true),
                fn ($query) => $query->where('status', $status)
            )
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $summary = [
            'revenue_total' => (float) Payment::where('status', 'paid')->sum('amount'),
            'revenue_today' => (float) Payment::where('status', 'paid')
                ->whereDate('paid_at', today())
                ->sum('amount'),
            'paid_count' => Payment::where('status', 'paid')->count(),
            'pending_count' => Payment::where('status', 'pending')->count(),
        ];

        return view('admin.payments.index', compact('payments', 'summary', 'status'));
    }
}
