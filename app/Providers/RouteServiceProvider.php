<?php

namespace App\Providers;

use App\Http\Controllers\PostController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TopicController;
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
    public const HOME = '/';

    /**
     * The path to verification notice route.
     * Users who have not verified their email will be redirected here.
     *
     * @var string
     */
    public const VERIFICATION = '/verify-email';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            // Apply basic web middleware
            Route::middleware('installer')
                ->group(base_path('routes/install.php'));

            Route::middleware(['web'])
                ->group(base_path('routes/web.php'));

            // Auth routes already have their own middleware defined inside the file
            Route::middleware(['web'])
                ->group(base_path('routes/auth.php'));

            // Apply all required middlewares to protected routes
            $this->mapProtectedRoutes();
        });
    }

    /**
     * Map routes that require authentication, email verification and ban checks
     */
    protected function mapProtectedRoutes(): void
    {
        // Routes that need both authentication and email verification
        Route::middleware(['web', 'auth', 'verified', 'check.banned'])
            ->group(function () {
                // The dashboard route is defined in web.php

                // Forum posting and topic creation routes
                Route::post('/topics', [TopicController::class, 'store'])->name('topics.store');
                Route::post('/posts', [PostController::class, 'store'])->name('posts.store');

                // Profile routes
                Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
                Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
                Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

                // Other protected features
                // Add here any other routes that should require authentication and email verification
            });
    }
}
