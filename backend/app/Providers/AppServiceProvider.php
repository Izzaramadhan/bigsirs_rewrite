<?php

namespace App\Providers;

use App\Models\Auth\AccessToken;
use App\Models\User;
use App\Support\Auth\PasswordVerifier;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->when(PasswordVerifier::class)
            ->needs('$algorithm')
            ->giveConfig('simrs.password_algorithm', 'auto');
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $isProduction = $this->app->isProduction();

        Model::shouldBeStrict(! $isProduction);
        DB::prohibitDestructiveCommands($isProduction);
        Date::use(CarbonImmutable::class);

        Relation::enforceMorphMap([
            'user' => User::class,
        ]);

        $this->configureAuthentication();
        $this->configureRateLimiting();
    }

    private function configureAuthentication(): void
    {
        Sanctum::usePersonalAccessTokenModel(AccessToken::class);

        // Token langsung tidak berlaku kalau user dinonaktifkan atau dihapus setelah login.
        Sanctum::authenticateAccessTokensUsing(
            fn (AccessToken $token, bool $isValid): bool => $isValid
                && $token->tokenable instanceof User
                && $token->tokenable->isActive(),
        );
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('login', fn (Request $request): array => [
            Limit::perMinute(5)->by('login|'.Str::lower($request->string('username')->toString()).'|'.$request->ip()),
            Limit::perMinute(20)->by('login-ip|'.$request->ip()),
        ]);

        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(120)
            ->by($request->user()?->getAuthIdentifier() ?? $request->ip()));
    }
}
