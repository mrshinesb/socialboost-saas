<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Branding;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function icon(Branding $branding)
    {
        return response()->file($branding->path(), ['Cache-Control' => 'public, max-age=3600']);
    }

    public function edit(Branding $branding)
    {
        return view('admin.settings', compact('branding'));
    }

    public function update(Request $request, Branding $branding)
    {
        $request->validate([
            'favicon' => ['required', 'file', 'max:2048', 'mimes:png,jpg,jpeg', 'dimensions:ratio=1/1,min_width=32,max_width=2048,max_height=2048'],
        ]);

        $branding->save($request->file('favicon'));

        return to_route('admin.settings.edit')->with('status', 'Favicon and email logo updated.');
    }

    public function reset(Branding $branding)
    {
        $branding->reset();

        return to_route('admin.settings.edit')->with('status', 'SocialBoost logo restored.');
    }
}
