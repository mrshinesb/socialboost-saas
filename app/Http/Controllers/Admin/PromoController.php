<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\PromoCode;
use App\Models\SubscriptionPlan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PromoController extends Controller
{
    public function index(Request $request)
    {
        $batch = $request->validate(['batch' => ['nullable', 'uuid']])['batch'] ?? null;
        $promos = PromoCode::withExists('pendingRequests')->latest('id');
        $showUsers = $request->user()->can('users.view');
        if ($showUsers) {
            $promos->with(['redemptions' => fn ($query) => $query
                ->select('promo_code_id', 'user_id')
                ->selectRaw('MAX(redeemed_at) as redeemed_at')
                ->groupBy('promo_code_id', 'user_id')
                ->orderByDesc('redeemed_at')]);
        }
        if ($batch) {
            $promos->where('batch_id', $batch);
        }

        return view('admin.promos.index', [
            'showUsers' => $showUsers,
            'batch' => $batch,
            'promos' => $promos->paginate(20)->withQueryString(),
            'names' => SubscriptionPlan::pluck('name', 'slug'),
        ]);
    }

    public function form(?PromoCode $promo = null)
    {
        return view('admin.promos.form', [
            'bulk' => request()->routeIs('admin.promos.bulk'),
            'promo' => $promo ?? new PromoCode(['is_active' => true, 'per_user_limit' => 1]),
            'plans' => SubscriptionPlan::orderBy('price_minor')->get(),
        ]);
    }

    private function fields(Request $request, ?PromoCode $promo = null, bool $bulk = false): array
    {
        $single = $bulk || $promo?->batch_id;
        $percent = $request->input('discount_type') === 'percentage';
        if (is_string($request->input('code'))) {
            $request->merge(['code' => strtoupper(trim($request->input('code')))]);
        }
        $data = $request->validate([
            'code' => ($bulk || $promo) ? ['exclude'] : ['required', 'string', 'regex:/^[A-Z0-9_-]{3,40}$/', 'unique:promo_codes,code'],
            'discount_type' => ['required', 'in:percentage,fixed'],
            'value' => $percent ? ['required', 'integer', 'between:1,100'] : ['required', 'numeric', 'decimal:0,2', 'between:0.01,999999.99'],
            'starts_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'expires_at' => ['nullable', 'date_format:Y-m-d\TH:i', Rule::when($request->filled('starts_at'), 'after:starts_at')],
            'max_redemptions' => $single ? ['exclude'] : ['nullable', 'integer', 'between:1,10000000'],
            'per_user_limit' => $single ? ['exclude'] : ['required', 'integer', 'between:1,10000000'],
            'is_active' => ['required', 'boolean'],
            'plan_slugs' => ['nullable', 'array'],
            'plan_slugs.*' => ['required', 'string', 'distinct', 'exists:subscription_plans,slug'],
        ]);
        $data['discount_value'] = $percent ? (int) $data['value'] : (int) round($data['value'] * 100);
        unset($data['value']);
        $data['plan_slugs'] = $data['plan_slugs'] ?? null;
        if ($single) {
            $data['max_redemptions'] = $data['per_user_limit'] = 1;
        }

        return $data;
    }

    public function generate(Request $request)
    {
        $options = $request->validate([
            'quantity' => ['required', 'integer', 'between:1,1000'],
            'prefix' => ['nullable', 'string', 'regex:/^[A-Za-z][A-Za-z0-9_]{0,15}$/'],
        ]);
        $data = $this->fields($request, bulk: true);
        $batch = (string) Str::uuid();
        $prefix = strtoupper($options['prefix'] ?? 'SB');
        $quantity = (int) $options['quantity'];
        $base = (new PromoCode($data))->getAttributes() + ['batch_id' => $batch, 'created_at' => now(), 'updated_at' => now()];
        $rows = [];
        while (count($rows) < $quantity) {
            $suffix = '';
            for ($i = 0; $i < 16; $i++) {
                $suffix .= 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'[random_int(0, 31)];
            }
            $code = $prefix.'-'.implode('-', str_split($suffix, 4));
            $rows[$code] = ['code' => $code] + $base;
        }

        DB::transaction(function () use ($rows, $batch, $request, $quantity) {
            foreach (array_chunk($rows, 50) as $chunk) {
                PromoCode::insert($chunk);
            }
            AuditLog::create(['user_id' => $request->user()->id, 'action' => 'promo.generated', 'subject_type' => PromoCode::class,
                'metadata' => ['batch_id' => $batch, 'quantity' => $quantity]]);
        });

        return to_route('admin.promos.index', ['batch' => $batch])->with('saved', "Generated $quantity single-use promo codes.");
    }

    public function download(string $batch)
    {
        $codes = PromoCode::where('batch_id', $batch)->withExists('pendingRequests')->orderBy('id')->get();
        abort_if($codes->isEmpty(), 404);

        return response()->streamDownload(function () use ($codes) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Code', 'Discount', 'Eligible plan slugs', 'Starts', 'Expires', 'Timezone', 'Status'], ',', '"', '');
            foreach ($codes as $promo) {
                $plans = implode(' | ', $promo->plan_slugs ?? []) ?: 'All paid plans';
                fputcsv($out, [$promo->code, $promo->discountLabel(), preg_match('/^[=+@-]/', $plans) ? "'".$plans : $plans,
                    $promo->starts_at, $promo->expires_at, config('app.timezone'), $promo->statusLabel()], ',', '"', '');
            }
            fclose($out);
        }, "promo-$batch.csv", ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    public function save(Request $request, ?PromoCode $promo = null)
    {
        $data = $this->fields($request, $promo);
        DB::transaction(function () use ($promo, $data, $request) {
            $code = $promo ? PromoCode::lockForUpdate()->findOrFail($promo->id) : new PromoCode;
            $code->fill($data)->save();
            AuditLog::create(['user_id' => $request->user()->id, 'action' => 'promo.saved', 'subject_type' => PromoCode::class, 'subject_id' => $code->id]);
        });

        return to_route('admin.promos.index')->with('saved', 'Promo code saved.');
    }
}
