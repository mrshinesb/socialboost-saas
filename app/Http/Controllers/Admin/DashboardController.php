<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $stats = [];
        $customers = null;
        $recentPayments = null;

        if ($user->can('users.view')) {
            $stats['Customers'] = User::customers()->count();
            $stats['Personal'] = User::customers()->where('category', 'personal')->count();
            $stats['Cafés'] = User::customers()->where('category', 'cafe')->count();
            $stats['Live pages'] = User::customers()->published()->count();
            $customers = User::customers()->with('pages')->latest('id')->limit(6)->get();
        }

        if ($user->can('subscriptions.view')) {
            $stats['Active subscriptions'] = Subscription::current()->count();
            $stats['Plan requests'] = Subscription::where('status', 'pending')->count();
        }

        if ($user->can('payments.view')) {
            $stats['Successful payments'] = Payment::where('status', 'succeeded')->count();
            $recentPayments = Payment::with('workspace')->latest()->limit(8)->get();
        }

        return view('admin.dashboard', compact('stats', 'recentPayments', 'customers'));
    }
}
