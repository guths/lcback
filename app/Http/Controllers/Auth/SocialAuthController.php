<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class SocialAuthController extends Controller
{
    /**
     * Supported OAuth providers.
     */
    protected array $providers = ['google', 'apple'];

    /**
     * Redirect to OAuth provider.
     */
    public function redirect(string $provider): RedirectResponse
    {
        if (! in_array($provider, $this->providers)) {
            abort(404, 'Provider não suportado.');
        }

        return Socialite::driver($provider)->redirect();
    }

    /**
     * Handle OAuth callback.
     */
    public function callback(string $provider): RedirectResponse
    {
        if (! in_array($provider, $this->providers)) {
            abort(404, 'Provider não suportado.');
        }

        try {
            $socialUser = Socialite::driver($provider)->user();
        } catch (\Exception $e) {
            Log::error('Social auth error', [
                'provider' => $provider,
                'error' => $e->getMessage(),
            ]);

            return redirect(config('app.frontend_url', 'http://localhost:3000') . '/auth/login?error=social_auth_failed');
        }

        // Find existing social account
        $socialAccount = SocialAccount::where('provider', $provider)
            ->where('provider_id', $socialUser->getId())
            ->first();

        if ($socialAccount) {
            // Update tokens
            $socialAccount->update([
                'provider_token' => $socialUser->token,
                'provider_refresh_token' => $socialUser->refreshToken,
            ]);

            $user = $socialAccount->user;
        } else {
            // Find user by email or create new one
            $user = User::where('email', $socialUser->getEmail())->first();

            if (! $user) {
                $user = User::create([
                    'name' => $socialUser->getName() ?? $socialUser->getNickname() ?? 'Usuário',
                    'email' => $socialUser->getEmail(),
                    'password' => bcrypt(Str::random(32)),
                    'avatar' => $socialUser->getAvatar(),
                    'email_verified_at' => now(),
                ]);
            } else {
                // Update existing user: verify email and set avatar if not set
                $updates = [];

                // Auto-verify email since OAuth providers verify emails
                if (! $user->email_verified_at) {
                    $updates['email_verified_at'] = now();
                }

                // Set avatar if not already set
                if (! $user->avatar && $socialUser->getAvatar()) {
                    $updates['avatar'] = $socialUser->getAvatar();
                }

                if (! empty($updates)) {
                    $user->update($updates);
                }
            }

            // Create social account link
            SocialAccount::create([
                'user_id' => $user->id,
                'provider' => $provider,
                'provider_id' => $socialUser->getId(),
                'provider_token' => $socialUser->token,
                'provider_refresh_token' => $socialUser->refreshToken,
            ]);
        }

        // Create API token
        $token = $user->createToken('auth_token')->plainTextToken;

        // Redirect to frontend with token
        $frontendUrl = config('app.frontend_url', 'http://localhost:3000');

        return redirect($frontendUrl . '/auth/callback?token=' . urlencode($token));
    }
}