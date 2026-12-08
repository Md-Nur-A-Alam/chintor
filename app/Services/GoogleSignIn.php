<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * "Sign in with Google" (OAuth 2.0 / OpenID Connect authorization-code
 * flow) for customers, without an extra package. The client ID and secret
 * come from admin → Settings → Customer login.
 */
class GoogleSignIn
{
    private const AUTHORIZE_URL = 'https://accounts.google.com/o/oauth2/v2/auth';

    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const USERINFO_URL = 'https://openidconnect.googleapis.com/v1/userinfo';

    public function __construct(private readonly SiteSettings $settings) {}

    public function isConfigured(): bool
    {
        return filled($this->settings->googleLogin()['client_id'])
            && filled($this->settings->googleLoginSecrets()['client_secret']);
    }

    /**
     * The one callback URL to register in Google Cloud Console.
     */
    public function redirectUri(): string
    {
        return route('account.google.callback');
    }

    public function authorizationUrl(string $state): string
    {
        return self::AUTHORIZE_URL.'?'.http_build_query([
            'client_id' => $this->settings->googleLogin()['client_id'],
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]);
    }

    /**
     * Trade the one-time code for the Google profile.
     *
     * @return array{id: string, email: ?string, email_verified: bool, name: string}
     *
     * @throws RuntimeException when Google cannot be reached or refuses the code
     */
    public function user(string $code): array
    {
        try {
            $token = Http::asForm()->timeout(15)->post(self::TOKEN_URL, [
                'code' => $code,
                'client_id' => $this->settings->googleLogin()['client_id'],
                'client_secret' => $this->settings->googleLoginSecrets()['client_secret'],
                'redirect_uri' => $this->redirectUri(),
                'grant_type' => 'authorization_code',
            ])->throw()->json('access_token');

            $profile = Http::withToken((string) $token)->timeout(15)->get(self::USERINFO_URL)->throw()->json();
        } catch (ConnectionException|RequestException $exception) {
            throw new RuntimeException('Google sign-in failed: '.$exception->getMessage(), previous: $exception);
        }

        if (! is_array($profile) || blank($profile['sub'] ?? null)) {
            throw new RuntimeException('Google sign-in returned no account id.');
        }

        return [
            'id' => (string) $profile['sub'],
            'email' => filled($profile['email'] ?? null) ? mb_strtolower($profile['email']) : null,
            'email_verified' => (bool) ($profile['email_verified'] ?? false),
            'name' => (string) ($profile['name'] ?? $profile['given_name'] ?? 'Google user'),
        ];
    }
}
