<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AdminAuthService
{
    public function __construct(private readonly AuditLogService $auditLogService) {}

    public function login(array $credentials, Request $request): array
    {
        $user = $this->authenticate($credentials, $request, 'admin.login.failed');
        $token = $user->createToken('admin-api', ['admin'])->plainTextToken;

        $this->auditLogService->log('admin.login.succeeded', $request, $user, User::class, $user->id);

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    public function loginForWeb(array $credentials, Request $request): User
    {
        $user = $this->authenticate($credentials, $request, 'admin.web.login.failed');

        $this->auditLogService->log('admin.web.login.succeeded', $request, $user, User::class, $user->id);

        return $user;
    }

    public function logout(Request $request): void
    {
        $user = $request->user();
        $token = $user?->currentAccessToken();

        if ($token) {
            $token->delete();
        }

        $this->auditLogService->log('admin.logout', $request, $user, User::class, $user?->id);
    }

    public function logoutFromWeb(Request $request, ?User $user): void
    {
        $this->auditLogService->log('admin.web.logout', $request, $user, User::class, $user?->id);
    }

    private function authenticate(array $credentials, Request $request, string $failedAction): User
    {
        $user = User::query()
            ->where('username', $credentials['username'])
            ->where('role', UserRole::Admin->value)
            ->where('is_active', true)
            ->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            $this->auditLogService->log($failedAction, $request, null, User::class, $user?->id, [
                'username' => $credentials['username'],
            ]);

            throw ValidationException::withMessages([
                'username' => ['Invalid credentials.'],
            ]);
        }

        $user->forceFill([
            'last_login_at' => now(),
        ])->save();

        return $user;
    }
}
