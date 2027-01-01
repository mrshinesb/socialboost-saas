<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\ConfirmAccountDeletion;
use App\Services\AccountDeletion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Throwable;

class CustomerPrivacyController extends Controller
{
    public function requestDeletion(Request $request, AccountDeletion $deletion)
    {
        $email = strtolower($request->validate(['email' => ['required', 'email', 'max:255']])['email']);
        RateLimiter::attempt('cloudfolio-delete:'.hash('sha256', $email), 2, function () use ($email, $deletion) {
            $user = User::customers()->where('email', $email)->first();
            if ($user) {
                try {
                    $url = URL::temporarySignedRoute('customer.deletion.confirm', now()->addMinutes(30), [
                        'user' => $user->id,
                        'proof' => $deletion->confirmation($user),
                    ]);
                    $user->notify(new ConfirmAccountDeletion($url));
                } catch (Throwable $exception) {
                    report($exception);
                }
            }
        }, 600);

        return to_route('customer.deletion')->with('status', 'If an account matches that email, a confirmation link will be sent.');
    }

    public function confirm(Request $request, User $user, AccountDeletion $deletion)
    {
        abort_unless($deletion->matches($user, (string) $request->query('proof')), 403);

        return response()->view('customer.delete-account', ['confirmUrl' => $request->fullUrl()])
            ->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function destroy(Request $request, User $user, AccountDeletion $deletion)
    {
        $request->validate(['confirm' => ['accepted']]);
        if (! $deletion->delete($user, (string) $request->query('proof'))) {
            return to_route('customer.support')->with('status',
                'Contact support to complete deletion for an account with shared workspace content or billing records.');
        }

        if (Auth::id() === $user->id) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        try {
            $deletion->purgeFiles();
        } catch (Throwable $exception) {
            report($exception);
        }

        return to_route('customer.deletion')->with('status', 'Your CloudFolio account has been deleted.');
    }

    public function contact(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'message' => ['required', 'string', 'max:3000'],
            'website' => ['prohibited'],
        ]);
        $address = config('mail.cloudfolio_support') ?: User::whereHas('roles', fn ($query) => $query->where('name', 'Super Admin'))
            ->oldest('id')->value('email');
        abort_unless(filter_var($address, FILTER_VALIDATE_EMAIL), 503, 'Support is temporarily unavailable.');

        Mail::raw($data['message'], fn ($mail) => $mail->to($address)->replyTo($data['email'])
            ->subject('CloudFolio support and privacy request'));

        return to_route('customer.support')->with('status', 'Your request was sent to CloudFolio support.');
    }
}
