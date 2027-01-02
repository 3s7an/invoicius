<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\ChatUsageService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        if ($user) {
            $user->load('companyLogo');
        }

        $authUser = null;
        if ($user) {
            $authUser = $user->only([
                'id', 'name', 'company_name', 'email', 'email_verified_at',
                'street', 'street_num', 'city', 'zip', 'state', 'ico', 'dic', 'ic_dph', 'iban',
                'currency_id', 'company_logo_id', /*'invoice_color_id',*/ 'default_vat_type_id', 'invoice_design',
            ]);
            $authUser['company_logo'] = $user->companyLogo !== null
                ? ['url' => $user->companyLogo->url]
                : null;
        }

        return [
            ...parent::share($request),
            'locale' => app()->getLocale(),
            'mcp_enabled' => (bool) config('invoicius.mcp_web_enabled'),
            'chat_enabled' => resolve(ChatUsageService::class)->isOpenTo($user),
            'auth' => [
                'user' => $authUser,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
