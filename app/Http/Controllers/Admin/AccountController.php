<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccountController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', 'in:personal,cafe'],
            'status' => ['nullable', 'in:active,suspended,live'],
        ]);
        $query = User::customers()->with('pages');
        if ($term = $filters['q'] ?? null) {
            $like = "%{$term}%";
            $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('email', 'like', $like)
                ->orWhereHas('pages', fn ($pages) => $pages->whereColumn('customer_pages.category', 'users.category')
                    ->where('published', true)->where('display_name', 'like', $like)));
        }
        if ($category = $filters['category'] ?? null) {
            $query->where('category', $category);
        }
        if ($status = $filters['status'] ?? null) {
            $status === 'live' ? $query->published() : $query->where('status', $status);
        }
        $customers = $query->latest('id')->paginate(15)->withQueryString();

        return view('admin.customers.index', compact('customers'));
    }

    public function show(Request $request, int $id)
    {
        $customer = User::customers()->findOrFail($id);
        $page = $customer->pages()->where('category', $customer->category)->withCount('items')->first();
        $history = $request->user()->can('audit.view')
            ? AuditLog::with('user')->where('subject_type', User::class)->where('subject_id', $id)
                ->whereIn('action', ['customer.category', 'customer.status', 'customer.unpublish'])->latest('id')->limit(10)->get()
            : null;

        $workspace = $request->user()->can('subscriptions.view') ? $customer->billingWorkspace() : null;
        $plans = $workspace ? \App\Models\SubscriptionPlan::available()->get() : [];

        return view('admin.customers.show', compact('customer', 'page', 'history', 'workspace', 'plans'));
    }

    public function qr(int $id)
    {
        $customer = User::customers()->published()->findOrFail($id);

        return $customer->pages()->where('category', $customer->category)->where('published', true)->firstOrFail()->qrResponse();
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'action' => ['required', 'in:category,status,unpublish'],
            'category' => ['required_if:action,category', 'in:personal,cafe'],
            'status' => ['required_if:action,status', 'in:active,suspended'],
            'page_id' => ['required_if:action,unpublish', 'integer'],
        ]);
        DB::transaction(function () use ($request, $data, $id) {
            $customer = User::customers()->lockForUpdate()->findOrFail($id);
            $action = $data['action'];
            $before = $customer->only('category', 'status');
            if ($action === 'category') {
                $customer->switchCategory($data['category']);
            } elseif ($action === 'status') {
                $customer->update(['status' => $data['status']]);
            } else {
                $page = $customer->pages()->where('category', $customer->category)->where('published', true)
                    ->findOrFail($data['page_id']);
                $page->update(['published' => false]);
            }
            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => "customer.$action",
                'subject_type' => User::class,
                'subject_id' => $id,
                'metadata' => ['before' => $before, 'after' => $customer->only('category', 'status'), 'page_id' => $data['page_id'] ?? null],
            ]);
        });

        return to_route('admin.customers.show', $id)->with('saved', 'Customer updated.');
    }
}
