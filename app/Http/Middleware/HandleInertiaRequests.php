<?php

namespace App\Http\Middleware;

use App\Models\CompanySetting;
use App\Services\SubscriptionService;
use App\Support\R2Storage;
use App\Support\SeoMetadata;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Middleware;
use Symfony\Component\HttpFoundation\Response;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    public function handle(Request $request, Closure $next): Response
    {
        $response = parent::handle($request, $next);
        $robots = SeoMetadata::forRequest($request)['robots'];
        if ($request->routeIs('news.show', 'careers.show') && $response->isSuccessful()) {
            $robots = SeoMetadata::INDEX;
        }
        if ($response->getStatusCode() >= 400) {
            $robots = 'noindex, nofollow';
        }
        if (str_starts_with($robots, 'noindex')) {
            $response->headers->set('X-Robots-Tag', $robots);
        }

        return $response;
    }

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'seo' => fn () => SeoMetadata::forRequest($request),
            'appUrl' => rtrim((string) config('app.url'), '/'),
            'companyLogoUrl' => function () use ($request) {
                if (! $request->user()) {
                    return null;
                }

                $setting = $this->companyPresentationSettings($request);

                if (! $setting?->logo_path) {
                    return null;
                }

                return Storage::disk('public')->url($setting->logo_path);
            },
            'companyFeatures' => function () use ($request): array {
                $defaults = [
                    'business_travel_enabled' => false, 'medical_benefits_enabled' => false,
                    'show_sub_company_menu' => true,
                    'show_manpower_request_menu' => true,
                    'show_outsourcing_dashboard' => true,
                ];

                if (! $request->user()) {
                    return $defaults;
                }

                $setting = $this->companyPresentationSettings($request);

                return [
                    'business_travel_enabled' => (bool) $setting?->business_travel_enabled,
                    'medical_benefits_enabled' => (bool) $setting?->medical_benefits_enabled,
                    'show_sub_company_menu' => (bool) ($setting?->show_sub_company_menu ?? true),
                    'show_manpower_request_menu' => (bool) ($setting?->show_manpower_request_menu ?? true),
                    'show_outsourcing_dashboard' => (bool) ($setting?->show_outsourcing_dashboard ?? true),
                ];
            },
            'auth' => [
                'user' => function () use ($request) {
                    $user = $request->user();

                    if (! $user) {
                        return null;
                    }

                    $avatarUrl = null;
                    if ($user->avatar_path) {
                        if (Storage::disk('public')->exists($user->avatar_path)) {
                            $avatarUrl = Storage::disk('public')->url($user->avatar_path);
                        } elseif (R2Storage::isConfigured()) {
                            $avatarUrl = R2Storage::url($user->avatar_path);
                        } else {
                            $avatarUrl = Storage::disk('public')->url($user->avatar_path);
                        }
                    }

                    return [
                        ...$user->toArray(),
                        'avatar' => $avatarUrl,
                    ];
                },
            ],
            'permissions' => [
                'can_manage_sub_users' => $request->user()?->canManageSubUsers() ?? false,
                'can_manage_subscribers' => $request->user()?->isSuperAdmin() ?? false,
                'allowed_modules' => $request->user()?->allowedModules(),
                'is_sub_admin' => $request->user()?->isSubAdmin() ?? false,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'subscription' => function () use ($request): ?array {
                if (! $request->user() || $request->user()->role === 'user') {
                    return null;
                }

                $user = $request->user()->parent_user_id
                    ? $request->user()->parentUser
                    : $request->user();

                /** @var SubscriptionService $service */
                $service = app(SubscriptionService::class);
                $subscription = $service->getActiveSubscription($user);
                $employeeCount = $service->getEmployeeCount($user);

                if (! $subscription) {
                    return [
                        'plan_slug' => 'free',
                        'status' => 'expired',
                        'employee_count' => $employeeCount,
                        'max_employees' => 10,
                        'current_period_end' => null,
                        'days_remaining' => 0,
                        'locked_features' => [],
                        'is_trial' => false,
                    ];
                }

                $plan = $subscription->plan();

                return [
                    'plan_slug' => $subscription->plan_slug,
                    'status' => $subscription->status,
                    'employee_count' => $employeeCount,
                    'max_employees' => $plan?->max_employees,
                    'current_period_end' => $subscription->current_period_end?->toDateString(),
                    'days_remaining' => $subscription->daysRemaining(),
                    'locked_features' => $subscription->lockedFeatures(),
                    'is_trial' => $subscription->status === 'trial',
                ];
            },
        ];
    }

    private function companyPresentationSettings(Request $request): ?CompanySetting
    {
        $ownerId = $request->user()->accountOwnerId();
        $key = 'hris.company_presentation.'.$ownerId;
        if (! $request->attributes->has($key)) {
            $request->attributes->set($key, CompanySetting::query()
                ->select(['logo_path', 'show_sub_company_menu', 'show_manpower_request_menu', 'show_outsourcing_dashboard', 'business_travel_enabled', 'medical_benefits_enabled'])
                ->where('user_id', $ownerId)->first());
        }

        return $request->attributes->get($key);
    }
}
