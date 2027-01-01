<?php

namespace App\Services;

use App\Models\PageItem;
use App\Models\PortfolioDesign;
use App\Models\PostMedia;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;

class AccountDeletion
{
    public function matches(User $user, string $confirmation): bool
    {
        return ! $user->isAdmin() && hash_equals($this->confirmation($user), $confirmation);
    }

    public function confirmation(User $user): string
    {
        return hash_hmac('sha256', $user->email.'|'.$user->getAuthPassword(), config('app.key'));
    }

    public function delete(User $user, string $confirmation): bool
    {
        return DB::transaction(function () use ($user, $confirmation) {
            $user = User::customers()->lockForUpdate()->findOrFail($user->getKey());
            abort_unless($this->matches($user, $confirmation), 403);

            $workspaces = $user->ownedWorkspaces()->withTrashed()->lockForUpdate()->pluck('id');
            if (DB::table('payments')->whereIn('workspace_id', $workspaces)->exists()
                || DB::table('subscriptions')->whereIn('workspace_id', $workspaces)->whereNotNull('provider_subscription_id')->exists()
                || DB::table('workspace_members')->whereIn('workspace_id', $workspaces)->where('user_id', '!=', $user->id)->exists()
                || DB::table('posts')->where('created_by', $user->id)->whereNotIn('workspace_id', $workspaces)->exists()) {
                return false;
            }

            $pages = $user->pages()->pluck('id');
            $videos = $user->pages()->whereNotNull('profile_video')->pluck('profile_video');
            $photos = PageItem::whereIn('customer_page_id', $pages)->whereNotNull('image')->pluck('image');
            $designPhotos = PortfolioDesign::whereIn('customer_page_id', $pages)->get()->flatMap(
                fn (PortfolioDesign $design) => array_values($design->settings['photos'] ?? [])
            );
            $files = $videos->concat($photos)->concat($designPhotos)->filter()->map(
                fn (string $path) => ['disk' => 'local', 'path' => $path]
            );
            $postIds = DB::table('posts')->whereIn('workspace_id', $workspaces)->select('id');
            $files = $files->concat(PostMedia::whereIn('post_id', $postIds)->get(['disk', 'file_path'])->map(
                fn (PostMedia $media) => ['disk' => $media->disk, 'path' => $media->file_path]
            ));
            foreach ($files->chunk(100) as $chunk) {
                DB::table('account_deletion_files')->insertOrIgnore($chunk->all());
            }

            // Delete posts first because their author reference restricts user deletion.
            DB::table('posts')->whereIn('workspace_id', $workspaces)->delete();
            DB::table('audit_logs')->where('user_id', $user->id)
                ->orWhereIn('workspace_id', $workspaces)
                ->orWhere(fn ($query) => $query->where('subject_type', User::class)->where('subject_id', $user->id))
                ->delete();
            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table'))->where('user_id', $user->id)->delete();
            }
            Password::deleteToken($user);
            $user->tokens()->delete();
            app(EmailVerificationCodes::class)->invalidate($user);
            $user->delete();

            return true;
        });
    }

    public function purgeFiles(): void
    {
        DB::table('account_deletion_files')->chunkById(100, function ($files) {
            foreach ($files as $file) {
                $disk = Storage::disk($file->disk);
                if ($disk->delete($file->path) || $disk->missing($file->path)) {
                    DB::table('account_deletion_files')->where('id', $file->id)->delete();
                }
            }
        });
    }
}
