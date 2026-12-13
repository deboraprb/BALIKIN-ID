<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class GoogleAuthController extends Controller
{
    private const AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';

    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const USERINFO_URL = 'https://openidconnect.googleapis.com/v1/userinfo';

    public function redirect(Request $request): RedirectResponse
    {
        $clientId = trim((string) config('services.google.client_id'));
        $clientSecret = trim((string) config('services.google.client_secret'));

        if ($clientId === '' || $clientSecret === '') {
            return redirect()->route('login')->withErrors([
                'google' => 'Login dengan Google belum dikonfigurasi. Pastikan GOOGLE_CLIENT_ID dan GOOGLE_CLIENT_SECRET sudah diisi di file .env.',
            ]);
        }

        $state = Str::random(40);
        $request->session()->put('google_oauth_state', $state);

        $query = http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'access_type' => 'online',
            'prompt' => 'select_account',
        ]);

        return redirect()->away(self::AUTH_URL.'?'.$query);
    }

    public function callback(Request $request): RedirectResponse
    {
        if ($request->filled('error')) {
            return redirect()->route('login')->withErrors([
                'google' => 'Proses masuk dengan Google dibatalkan.',
            ]);
        }

        $expectedState = (string) $request->session()->pull('google_oauth_state', '');
        $returnedState = (string) $request->query('state', '');
        $code = trim((string) $request->query('code', ''));

        if ($expectedState === '' || $returnedState === '' || ! hash_equals($expectedState, $returnedState) || $code === '') {
            return redirect()->route('login')->withErrors([
                'google' => 'Sesi autentikasi Google tidak valid atau telah kedaluwarsa. Silakan coba lagi.',
            ]);
        }

        $clientId = trim((string) config('services.google.client_id'));
        $clientSecret = trim((string) config('services.google.client_secret'));

        if ($clientId === '' || $clientSecret === '') {
            return redirect()->route('login')->withErrors([
                'google' => 'Login dengan Google belum dikonfigurasi.',
            ]);
        }

        try {
            $tokenResponse = $this->httpClient()
                ->asForm()
                ->post(self::TOKEN_URL, [
                    'code' => $code,
                    'client_id' => $clientId,
                    'client_secret' => $clientSecret,
                    'redirect_uri' => $this->redirectUri(),
                    'grant_type' => 'authorization_code',
                ]);

            if ($tokenResponse->failed()) {
                Log::warning('Google OAuth token exchange failed.', [
                    'status' => $tokenResponse->status(),
                    'body' => $tokenResponse->body(),
                ]);

                return redirect()->route('login')->withErrors([
                    'google' => 'Gagal memverifikasi kode login dari Google. Silakan coba lagi.',
                ]);
            }

            $accessToken = (string) $tokenResponse->json('access_token', '');
            if ($accessToken === '') {
                return redirect()->route('login')->withErrors([
                    'google' => 'Token akses Google tidak ditemukan. Silakan coba lagi.',
                ]);
            }

            $profileResponse = $this->httpClient()
                ->withToken($accessToken)
                ->get(self::USERINFO_URL);

            if ($profileResponse->failed()) {
                Log::warning('Google OAuth userinfo request failed.', [
                    'status' => $profileResponse->status(),
                    'body' => $profileResponse->body(),
                ]);

                return redirect()->route('login')->withErrors([
                    'google' => 'Gagal mengambil informasi profil akun Google Anda.',
                ]);
            }

            $profile = $profileResponse->json();
        } catch (Throwable $exception) {
            Log::error('Google OAuth exception.', [
                'message' => $exception->getMessage(),
            ]);

            return redirect()->route('login')->withErrors([
                'google' => 'Tidak dapat terhubung ke layanan Google saat ini. Silakan coba lagi.',
            ]);
        }

        $googleId = trim((string) ($profile['sub'] ?? ''));
        $email = strtolower(trim((string) ($profile['email'] ?? '')));
        $emailVerified = (bool) ($profile['email_verified'] ?? false);
        $name = trim((string) ($profile['name'] ?? ''));
        $avatar = trim((string) ($profile['picture'] ?? ''));

        if ($googleId === '' || $email === '' || ! $emailVerified) {
            return redirect()->route('login')->withErrors([
                'google' => 'Akun Google Anda harus memiliki alamat email yang terverifikasi untuk masuk.',
            ]);
        }

        if ($name === '') {
            $name = Str::before($email, '@');
        }

        $user = User::query()->where('google_id', $googleId)->first();

        if (! $user) {
            $user = User::query()->where('email', $email)->first();

            if ($user) {
                $user->google_id = $googleId;
                if ($avatar !== '') {
                    $user->google_avatar = $avatar;
                }
                if ($user->email_verified_at === null) {
                    $user->email_verified_at = now();
                }
                $user->save();
            } else {
                $user = User::create([
                    'name' => Str::limit($name, 191, ''),
                    'email' => $email,
                    'google_id' => $googleId,
                    'google_avatar' => $avatar !== '' ? $avatar : null,
                    'email_verified_at' => now(),
                    'password' => Str::password(32),
                ]);
            }
        } elseif ($avatar !== '' && $user->google_avatar !== $avatar) {
            $user->google_avatar = $avatar;
            $user->save();
        }

        if ($user->status === UserStatus::SUSPENDED) {
            return redirect()->route('login')->withErrors([
                'google' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi administrator.',
            ]);
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        if ($user->role === UserRole::ADMIN) {
            return redirect()->intended('/admin/dashboard');
        }

        return redirect()->intended(route('user.dashboard'))
            ->with('success', 'Berhasil masuk menggunakan akun Google.');
    }

    private function redirectUri(): string
    {
        $configured = trim((string) config('services.google.redirect'));

        return $configured !== '' ? $configured : route('auth.google.callback');
    }

    private function httpClient(): PendingRequest
    {
        $http = Http::timeout(20)->acceptJson();
        $caBundle = $this->resolveCaBundle();

        if ($caBundle !== null) {
            $http = $http->withOptions(['verify' => $caBundle]);
        }

        return $http;
    }

    private function resolveCaBundle(): ?string
    {
        $configured = config('services.google.ca_bundle');
        if (is_string($configured) && trim($configured) !== '' && is_file(trim($configured))) {
            return trim($configured);
        }

        $curlCaInfo = ini_get('curl.cainfo');
        if (is_string($curlCaInfo) && trim($curlCaInfo) !== '' && is_file(trim($curlCaInfo))) {
            return null;
        }

        $opensslCaFile = ini_get('openssl.cafile');
        if (is_string($opensslCaFile) && trim($opensslCaFile) !== '' && is_file(trim($opensslCaFile))) {
            return null;
        }

        if (function_exists('openssl_get_cert_locations')) {
            $defaultCertFile = openssl_get_cert_locations()['default_cert_file'] ?? null;
            if (is_string($defaultCertFile) && $defaultCertFile !== '' && is_file($defaultCertFile)) {
                return null;
            }
        }

        if (PHP_OS_FAMILY !== 'Windows') {
            return null;
        }

        $candidates = [
            'C:\\Program Files\\Git\\mingw64\\etc\\ssl\\certs\\ca-bundle.crt',
            'C:\\Program Files\\Git\\usr\\ssl\\certs\\ca-bundle.crt',
            'C:\\xampp\\php\\extras\\ssl\\cacert.pem',
            'C:\\xampp\\perl\\vendor\\lib\\Mozilla\\CA\\cacert.pem',
            'C:\\laragon\\etc\\ssl\\cacert.pem',
            'C:\\xampp\\apache\\bin\\curl-ca-bundle.crt',
        ];

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }
}
