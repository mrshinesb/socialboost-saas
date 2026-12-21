<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\VerifyEmailCode;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class EmailVerificationCodes
{
    public const MINUTES = 10;

    public function send(User $user): void
    {
        $key = $this->key($user);
        $code = Cache::lock($key.':lock', 10)->block(3, function () use ($key) {
            $previous = Cache::get($key);
            do {
                $code = sprintf('%06d', random_int(0, 999999));
            } while ($previous && Hash::check($code, $previous['hash']));

            $expires = now()->addMinutes(self::MINUTES);
            Cache::put($key, [
                'hash' => Hash::make($code),
                'remaining' => 5,
                'expires' => $expires,
            ], $expires);

            return $code;
        });

        $language = $user->language ?? app(Region::class)->defaults->language;
        $user->notify((new VerifyEmailCode($code))->locale($language));
    }

    public function invalidate(User $user): void
    {
        $key = $this->key($user);
        Cache::lock($key.':lock', 10)->block(3, fn () => Cache::forget($key));
    }

    public function consume(User $user, string $code): bool
    {
        $key = $this->key($user);

        return Cache::lock($key.':lock', 10)->block(3, function () use ($key, $code) {
            $challenge = Cache::get($key);
            if (! $challenge || $challenge['expires']->isPast()) {
                return false;
            }

            $valid = Hash::check($code, $challenge['hash']);
            if ($valid || --$challenge['remaining'] === 0) {
                Cache::forget($key);
            } else {
                Cache::put($key, $challenge, $challenge['expires']);
            }

            return $valid;
        });
    }

    private function key(User $user): string
    {
        return 'verify-email:'.$user->getKey().':'.hash('sha256', $user->getEmailForVerification());
    }
}
