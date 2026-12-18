<?php

namespace App\Providers;

use App\Models\Setting;
use App\Models\Transaction;
use App\Policies\TransactionPolicy;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (! app()->runningInConsole() && self::shouldForceHttpsScheme(request())) {
            URL::forceScheme('https');
        }

        Paginator::useBootstrapFive();
        Gate::policy(Transaction::class, TransactionPolicy::class);
        View::share('venueSettings', Setting::getAllSettings());
    }

    /**
     * Determine whether incoming web request arrived over HTTPS or Cloudflare Tunnel.
     */
    public static function shouldForceHttpsScheme(Request $request): bool
    {
        $forwardedProto = strtolower((string) $request->header('x-forwarded-proto', ''));
        $host = strtolower(explode(':', (string) $request->getHost())[0]);
        $forwardedHost = strtolower(explode(':', (string) $request->header('x-forwarded-host', ''))[0]);

        return str_contains($forwardedProto, 'https')
            || str_ends_with($host, '.trycloudflare.com')
            || str_ends_with($forwardedHost, '.trycloudflare.com');
    }
}
