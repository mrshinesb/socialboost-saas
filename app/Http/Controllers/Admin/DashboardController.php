<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\SocialAccount;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'users' => User::count(),
            'active_users' => User::where('status', 'active')->count(),
            'subscriptions' => Subscription::whereIn('status', ['active','trialing'])->count(),
            'social_accounts' => SocialAccount::where('status', 'connected')->count(),
            'successful_payments' => Payment::where('status', 'succeeded')->count(),
            'revenue_minor' => (int) Payment::where('status', 'succeeded')->sum('amount_minor'),
        ];

        $recentPayments = Payment::with('workspace')->latest()->limit(8)->get();

        return view('admin.dashboard', compact('stats', 'recentPayments'));
    }
}
