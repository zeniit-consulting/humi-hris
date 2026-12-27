<?php

namespace App\Services;

use App\Models\ErrorAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class ErrorAuditLogService
{
    private const MAX_MESSAGE_LENGTH = 5000;

    private const MAX_TRACE_LENGTH = 20000;

    /**
     * @var list<string>
     */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'token',
        'access_token',
        'refresh_token',
        'api_key',
        'secret',
        'pin',
        'cookie',
        'authorization',
        'php-auth-pw',
        'fcm_token',
    ];

    /**
     * Safely record an exception to the error_audit_logs table without throwing.
     *
     * @param  array<string, mixed>  $context
     */
    public function recordException(
        Throwable $exception,
        string $source = 'app',
        array $context = [],
        string $level = 'error',
        ?Request $request = null,
    ): ?ErrorAuditLog {
        try {
            $request ??= app()->bound('request') ? request() : null;
            $user = $request?->user();
            $statusCode = $exception instanceof HttpExceptionInterface
                ? $exception->getStatusCode()
                : null;

            $ownerId = null;
            if ($user && method_exists($user, 'accountOwnerId')) {
                $ownerId = $user->accountOwnerId();
            } elseif (isset($context['owner_id']) && is_numeric($context['owner_id'])) {
                $ownerId = (int) $context['owner_id'];
            }

            $sanitizedContext = $this->redactSensitive($context);

            return ErrorAuditLog::query()->create([
                'level' => Str::limit($level, 32, ''),
                'source' => Str::limit($source, 64, ''),
                'exception_class' => Str::limit($exception::class, 255, ''),
                'message' => Str::limit($exception->getMessage() ?: $exception::class, self::MAX_MESSAGE_LENGTH, '...'),
                'file' => Str::limit($exception->getFile(), 255, ''),
                'line' => $exception->getLine() > 0 ? $exception->getLine() : null,
                'url' => $request ? Str::limit($request->fullUrl(), 2000, '...') : null,
                'http_method' => $request ? Str::limit($request->method(), 16, '') : null,
                'status_code' => $statusCode,
                'user_id' => $user?->id,
                'owner_id' => $ownerId,
                'ip_address' => $request?->ip(),
                'user_agent' => $request?->userAgent() ? Str::limit((string) $request->userAgent(), 1000, '...') : null,
                'context' => $sanitizedContext !== [] ? $sanitizedContext : null,
                'stack_trace' => Str::limit($exception->getTraceAsString(), self::MAX_TRACE_LENGTH, '...'),
            ]);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    private function redactSensitive(array $data): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && $this->isSensitiveKey($key)) {
                $result[$key] = '[REDACTED]';
                continue;
            }

            if (is_array($value)) {
                $result[$key] = $this->redactSensitive($value);
                continue;
            }

            if (is_object($value)) {
                $result[$key] = method_exists($value, '__toString')
                    ? Str::limit((string) $value, 500, '...')
                    : $value::class;
                continue;
            }

            $result[$key] = is_string($value) ? Str::limit($value, 1000, '...') : $value;
        }

        return $result;
    }

    private function isSensitiveKey(string $key): bool
    {
        $normalized = strtolower($key);

        foreach (self::SENSITIVE_KEYS as $sensitive) {
            if ($normalized === $sensitive || str_contains($normalized, $sensitive)) {
                return true;
            }
        }

        return false;
    }
}
