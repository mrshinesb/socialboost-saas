<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListRequest;
use App\Models\Workspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DraftController extends Controller
{
    private function workspace(Request $request, int $id, bool $write = false): Workspace
    {
        $user = $request->user();
        abort_if($user->isAdmin(), 403);

        $workspaces = $user->activeWorkspaces();
        if ($write) {
            $workspaces->wherePivotIn('role', ['owner', 'admin']);
        }

        return $workspaces->findOrFail($id);
    }

    private function validateDraft(Request $request): array
    {
        return $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'caption' => ['required', 'string', 'max:5000'],
        ]);
    }

    public function index(ListRequest $request, int $workspace)
    {
        return $this->workspace($request, $workspace)->posts()
            ->where('status', 'draft')->latest('id')
            ->paginate($request->pageSize())->withQueryString();
    }

    public function show(Request $request, int $workspace, int $draft)
    {
        return response()->json(['data' => $this->workspace($request, $workspace)->posts()
            ->where('status', 'draft')->findOrFail($draft)]);
    }

    public function store(Request $request, int $workspace)
    {
        $workspace = $this->workspace($request, $workspace, write: true);
        $draft = $workspace->posts()->create($this->validateDraft($request) + [
            'created_by' => $request->user()->id,
            'status' => 'draft',
        ]);

        return $request->routeIs('api.v1.*')
            ? response()->json(['data' => $draft->refresh()], 201)
            : to_route('dashboard', ['workspace_id' => $workspace->id])->with('saved', true);
    }

    public function update(Request $request, int $workspace, int $draft)
    {
        $workspace = $this->workspace($request, $workspace, write: true);
        $data = $this->validateDraft($request);
        $draft = DB::transaction(function () use ($workspace, $draft, $data) {
            $draft = $workspace->posts()->where('status', 'draft')->lockForUpdate()->findOrFail($draft);
            $draft->update($data);

            return $draft;
        });

        return response()->json(['data' => $draft]);
    }

    public function destroy(Request $request, int $workspace, int $draft)
    {
        $workspace = $this->workspace($request, $workspace, write: true);
        $deleted = $workspace->posts()->where('status', 'draft')->whereKey($draft)->delete();
        abort_unless($deleted, 404);

        return response()->noContent();
    }
}
