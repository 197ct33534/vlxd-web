<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to your application's "home" route.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/dashboard';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('landing-quote', function (Request $request) {
            return Limit::perMinutes(10, 5)->by($request->ip())
                ->response(function (Request $request, array $headers) {
                    $minutes = (int) ceil($headers['Retry-After'] / 60);
                    $message = "Bạn đã gửi quá nhiều yêu cầu. Vui lòng thử lại sau $minutes phút.";

                    return $request->expectsJson()
                        ? response()->json(['message' => $message], 429, $headers)
                        : back()->withErrors(['quote' => $message])->withHeaders($headers)
                            ->withInput($request->only('customer_name', 'phone', 'message'));
                });
        });

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        });
    }
}
