<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ErrorAuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ErrorAuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'level' => ['nullable', 'string', 'max:32'],
            'source' => ['nullable', 'string', 'max:64'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $search = trim((string) ($filters['search'] ?? ''));
        $level = trim((string) ($filters['level'] ?? ''));
        $source = trim((string) ($filters['source'] ?? ''));
        $dateFrom = $filters['date_from'] ?? '';
        $dateTo = $filters['date_to'] ?? '';

        $logs = ErrorAuditLog::query()
            ->with([
                'user:id,name,email',
                'owner:id,name,email',
            ])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('message', 'like', "%{$search}%")
                        ->orWhere('exception_class', 'like', "%{$search}%")
                        ->orWhere('file', 'like', "%{$search}%")
                        ->orWhere('url', 'like', "%{$search}%");
                });
            })
            ->when($level !== '', fn ($query) => $query->where('level', $level))
            ->when($source !== '', fn ($query) => $query->where('source', $source))
            ->when($dateFrom !== '', fn ($query) => $query->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($query) => $query->whereDate('created_at', '<=', $dateTo))
            ->latest('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (ErrorAuditLog $log): array => [
                'id' => $log->id,
                'level' => $log->level,
                'source' => $log->source,
                'exception_class' => $log->exception_class,
                'message' => $log->message,
                'file' => $log->file,
                'line' => $log->line,
                'url' => $log->url,
                'http_method' => $log->http_method,
                'status_code' => $log->status_code,
                'user' => $log->user ? [
                    'id' => $log->user->id,
                    'name' => $log->user->name,
                    'email' => $log->user->email,
                ] : null,
                'owner' => $log->owner ? [
                    'id' => $log->owner->id,
                    'name' => $log->owner->name,
                    'email' => $log->owner->email,
                ] : null,
                'ip_address' => $log->ip_address,
                'user_agent' => $log->user_agent,
                'context' => $log->context,
                'stack_trace' => $log->stack_trace,
                'created_at' => $log->created_at?->toIso8601String(),
            ]);

        $levels = ErrorAuditLog::query()
            ->select('level')
            ->distinct()
            ->orderBy('level')
            ->pluck('level')
            ->values();

        $sources = ErrorAuditLog::query()
            ->select('source')
            ->distinct()
            ->orderBy('source')
            ->pluck('source')
            ->values();

        return Inertia::render('admin/log-audit/index', [
            'logs' => $logs,
            'filters' => [
                'search' => $search,
                'level' => $level,
                'source' => $source,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
            'levels' => $levels,
            'sources' => $sources,
        ]);
    }

    public function destroy(Request $request, ErrorAuditLog $errorAuditLog): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $errorAuditLog->delete();

        return back()->with('success', 'Log error berhasil dihapus.');
    }
}
