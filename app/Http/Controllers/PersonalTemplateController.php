<?php

namespace App\Http\Controllers;

use App\Models\CustomerPage;
use App\Support\PersonalPageTemplates;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PersonalTemplateController extends Controller
{
    public function index(Request $request)
    {
        $page = $request->user()->currentPage();
        $catalog = [];
        foreach (PersonalPageTemplates::OPTIONS as $kind => $options) {
            $catalog[$kind] = [
                'selected' => $page->personalTemplate($kind),
                'options' => $options,
            ];
        }

        return response()->json(['data' => $catalog])->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $request, string $kind)
    {
        $options = PersonalPageTemplates::OPTIONS[$kind];
        $data = $request->validate(['template' => ['required', Rule::in(array_keys($options))]]);
        $page = $request->user()->currentPage();
        $page->{CustomerPage::personalTemplateColumn($kind)} = $data['template'];
        $page->save();

        if ($request->routeIs('api.v1.*')) {
            return response()->json(['template' => $page->personalTemplate($kind)]);
        }

        $url = $kind === 'visiting-card'
            ? route('visiting-card.manage')
            : ($request->user()->hasPublicUsername() ? $page->wikiUrl() : route('wiki.manage'));

        return redirect()->to($url)->with('saved', 'Template saved.');
    }
}
