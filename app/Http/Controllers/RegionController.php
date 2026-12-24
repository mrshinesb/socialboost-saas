<?php

namespace App\Http\Controllers;

use App\Services\Region;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RegionController extends Controller
{
    public function show(Request $request, Region $region)
    {
        $user = $request->user();
        abort_if($user->isAdmin(), 403);

        return response()->json([
            'language' => $user->language,
            'currency' => $user->shop_currency,
            'default_language' => $region->defaults->language,
            'default_currency' => $region->defaults->currency,
            'languages' => Region::LANGUAGES,
            'currencies' => Region::SYMBOLS,
        ]);
    }

    public function defaults(Request $request)
    {
        $data = $request->validateWithBag('region', [
            'language' => ['required', Rule::in(array_keys(Region::LANGUAGES))],
            'currency' => ['required', Rule::in(array_keys(Region::SYMBOLS))],
        ]);

        DB::table('regional_settings')->where('id', 1)->update($data);

        return to_route('admin.settings.edit')->with('status', 'Language and currency defaults saved.');
    }

    public function preferences(Request $request)
    {
        $user = $request->user();
        abort_if($user->isAdmin(), 403);
        $data = $request->validate([
            'language' => ['present', 'nullable', Rule::in(array_keys(Region::LANGUAGES))],
            'currency' => ['present', 'nullable', Rule::in(array_keys(Region::SYMBOLS))],
        ]);

        $user->language = $data['language'];
        $user->shop_currency = $data['currency'];
        $user->save();

        return $request->routeIs('api.v1.*')
            ? $this->show($request, app(Region::class))
            : to_route('profile')->with('saved', 'Preferences saved.');
    }
}
