<?php

namespace App\Actions;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RegisterCustomer
{
    public function handle(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'status' => 'active',
                'category' => $data['category'] ?? 'personal',
            ]);

            $data['workspace_name'] ??= $data['name'];
            $base = Str::slug($data['workspace_name']) ?: 'workspace';
            $slug = $base.'-'.Str::lower(Str::random(6));

            $workspace = Workspace::create([
                'owner_id' => $user->id,
                'name' => $data['workspace_name'],
                'slug' => $slug,
                'status' => 'active',
            ]);

            $workspace->members()->attach($user->id, ['role' => 'owner', 'status' => 'active']);

            $workspace->startFreePlan();

            return [$user, $workspace];
        });

    }
}
