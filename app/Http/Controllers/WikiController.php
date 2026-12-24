<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListRequest;
use App\Models\WikiEntry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WikiController extends Controller
{
    public function index(ListRequest $request)
    {
        $entries = $request->user()->wikiEntries()->latest('updated_at')->latest('id')
            ->paginate($request->pageSize())->withQueryString()
            ->through(fn (WikiEntry $entry) => $entry->only(['id', 'title', 'updated_at']) + [
                'excerpt' => Str::limit(Str::squish($entry->content), 160),
            ]);

        return response()->json($entries)->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, int $entry)
    {
        return $this->entryResponse($request->user()->wikiEntries()->findOrFail($entry));
    }

    public function edit(Request $request, int $entry)
    {
        $page = $request->user()->currentPage();
        $entry = $request->user()->wikiEntries()->findOrFail($entry);

        return response()->view('customer.wiki-edit', compact('page', 'entry'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function create(Request $request)
    {
        return response()->view('customer.wiki-edit', ['page' => $request->user()->currentPage(), 'entry' => null])
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request)
    {
        $entry = $request->user()->wikiEntries()->create($this->validateEntry($request));

        return $request->routeIs('api.v1.*')
            ? $this->entryResponse($entry, 201)
            : to_route('wiki.manage')->with('saved', 'Wiki entry created.');
    }

    public function update(Request $request, int $entry)
    {
        $data = $this->validateEntry($request);
        $entry = DB::transaction(function () use ($request, $entry, $data) {
            $record = $request->user()->wikiEntries()->lockForUpdate()->findOrFail($entry);
            $record->update($data);

            return $record;
        });

        return $request->routeIs('api.v1.*')
            ? $this->entryResponse($entry)
            : redirect()->to($request->user()->hasPublicUsername() ? $request->user()->currentPage()->wikiUrl() : route('wiki.manage'))
                ->with('saved', 'Wiki entry saved.');
    }

    public function destroy(Request $request, int $entry)
    {
        $deleted = $request->user()->wikiEntries()->whereKey($entry)->delete();
        abort_unless($deleted, 404);

        return $request->routeIs('api.v1.*')
            ? response()->noContent()
            : to_route('wiki.manage')->with('saved', 'Wiki entry deleted.');
    }

    public function visibility(Request $request)
    {
        $owner = $request->user();
        abort_unless($owner->hasPublicUsername(), 404);
        $request->validate(['published' => ['required', 'boolean']]);
        $published = $request->boolean('published');

        // Serialize publishing with category changes so a café account stays private.
        $page = DB::transaction(function () use ($owner, $published) {
            $account = $owner->newQuery()->lockForUpdate()->findOrFail($owner->id);
            abort_unless($account->category === 'personal', 403);
            $page = $account->currentPage();
            $page->wiki_published = $published;
            $page->save();

            return $page;
        });

        return $request->routeIs('api.v1.*')
            ? response()->json(['wiki_published' => $published, 'wiki_url' => $page->wikiUrl()])
            : redirect()->to($page->wikiUrl())->with('saved', $published ? 'Wiki published.' : 'Wiki made private.');
    }

    private function validateEntry(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'content' => ['required', 'string', 'max:20000'],
        ]);
    }

    private function entryResponse(WikiEntry $entry, int $status = 200)
    {
        return response()->json(['data' => $entry->only(['id', 'title', 'content', 'updated_at'])], $status)
            ->header('Cache-Control', 'private, no-store');
    }
}
