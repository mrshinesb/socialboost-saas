<?php

namespace Database\Seeders;

use App\Models\SocialPlatform;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'users.view','users.manage','workspaces.view','workspaces.manage',
            'subscriptions.view','subscriptions.manage','payments.view','payments.manage',
            'support.manage','settings.manage','audit.view',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $rolePermissions = [
            'Super Admin' => $permissions,
            'Admin' => ['users.view','users.manage','workspaces.view','workspaces.manage','subscriptions.view','subscriptions.manage','settings.manage','audit.view'],
            'Finance Manager' => ['subscriptions.view','payments.view','payments.manage'],
            'Support Manager' => ['users.view','workspaces.view','support.manage'],
        ];

        foreach ($rolePermissions as $roleName => $items) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $role->syncPermissions($items);
        }

        $adminEmail = env('SOCIALBOOST_ADMIN_EMAIL', 'mrshinesb@gmail.com');
        $adminPassword = env('SOCIALBOOST_ADMIN_PASSWORD');

        if (!$adminPassword) {
            throw new \RuntimeException('Set SOCIALBOOST_ADMIN_PASSWORD in .env before running database seeders.');
        }

        $admin = User::firstOrCreate(
            ['email' => $adminEmail],
            [
                'username' => 'admin'.strtolower(\Illuminate\Support\Str::random(10)),
                'name' => env('SOCIALBOOST_ADMIN_NAME', 'CloudFolio Admin'),
                'password' => Hash::make($adminPassword),
                'status' => 'active',
            ]
        );
        if (!$admin->wasRecentlyCreated && !$admin->hasRole('Super Admin')) {
            throw new \RuntimeException('The configured admin email belongs to an existing non-admin account. Choose a different email.');
        }

        $admin->assignRole('Super Admin');

        foreach ([
            ['Facebook', 'facebook', ['publishing' => true, 'analytics' => true]],
            ['Instagram', 'instagram', ['publishing' => true, 'analytics' => true]],
            ['YouTube', 'youtube', ['publishing' => true, 'analytics' => true]],
            ['TikTok', 'tiktok', ['publishing' => 'approval_required', 'analytics' => 'limited']],
        ] as [$name, $slug, $capabilities]) {
            SocialPlatform::firstOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'is_active' => true, 'capabilities' => $capabilities]
            );
        }

        $plans = [
            ['name'=>'Free','slug'=>'free','price_minor'=>0,'billing_interval'=>'month','trial_days'=>0,'features'=>['social_accounts'=>1,'scheduled_posts_month'=>5,'analytics'=>'basic']],
            ['name'=>'Pro','slug'=>'pro','price_minor'=>1900,'billing_interval'=>'month','trial_days'=>7,'features'=>['social_accounts'=>5,'scheduled_posts_month'=>100,'analytics'=>'advanced']],
            ['name'=>'Business','slug'=>'business','price_minor'=>4900,'billing_interval'=>'month','trial_days'=>7,'features'=>['social_accounts'=>15,'scheduled_posts_month'=>500,'analytics'=>'advanced','team_members'=>5]],
        ];

        foreach ($plans as $plan) {
            SubscriptionPlan::firstOrCreate(['slug' => $plan['slug']], $plan + [
                'currency' => 'EUR', 'description' => null, 'is_active' => true,
            ]);
        }
    }
}
