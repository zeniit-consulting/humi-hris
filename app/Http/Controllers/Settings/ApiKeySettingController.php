<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Sanctum\PersonalAccessToken;

class ApiKeySettingController extends Controller
{
    private function ensureOwnerAdmin(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->role === 'admin' && $user->parent_user_id === null, 403, 'Hanya akun owner admin yang dapat mengelola API Key.');

        return $user;
    }

    public function index(Request $request): Response
    {
        $user = $this->ensureOwnerAdmin($request);

        $keys = $user->tokens()
            ->latest('id')
            ->get()
            ->filter(fn (PersonalAccessToken $token): bool => in_array('third-party', (array) $token->abilities, true))
            ->map(fn (PersonalAccessToken $token): array => [
                'id' => $token->id,
                'name' => $token->name,
                'abilities' => (array) $token->abilities,
                'last_used_at' => $token->last_used_at?->format('d M Y H:i'),
                'expires_at' => $token->expires_at?->toDateString(),
                'is_expired' => $token->expires_at !== null && $token->expires_at->isPast(),
                'created_at' => $token->created_at?->format('d M Y H:i'),
            ])
            ->values();

        return Inertia::render('settings/api-keys', [
            'apiKeys' => $keys,
            'baseUrl' => url('/api/third-party/v1'),
            'newApiKey' => $request->session()->get('new_api_key'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->ensureOwnerAdmin($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'expires_at' => ['nullable', 'date', 'after:today'],
        ]);

        $expiresAt = ! empty($validated['expires_at'])
            ? Carbon::parse($validated['expires_at'])->endOfDay()
            : null;

        $token = $user->createToken(trim($validated['name']), ['third-party'], $expiresAt);

        return back()
            ->with('success', 'API Key berhasil dibuat. Salin sekarang karena hanya ditampilkan sekali.')
            ->with('new_api_key', [
                'name' => $token->accessToken->name,
                'token' => $token->plainTextToken,
                'expires_at' => $expiresAt?->toDateString(),
            ]);
    }

    public function destroy(Request $request, int $token): RedirectResponse
    {
        $user = $this->ensureOwnerAdmin($request);

        $accessToken = $user->tokens()
            ->whereKey($token)
            ->get()
            ->first(fn (PersonalAccessToken $item): bool => in_array('third-party', (array) $item->abilities, true));

        abort_unless($accessToken !== null, 404);

        $accessToken->delete();

        return back()->with('success', 'API Key berhasil dicabut.');
    }
}
