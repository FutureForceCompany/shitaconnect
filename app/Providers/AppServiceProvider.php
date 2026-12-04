<?php

namespace App\Providers;

use App\Http\Controllers\PushDeviceController;
use App\Models\PushDevice;
use App\Services\Fcm;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Logout;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(Fcm::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        if (is_string($proxies = config('app.trusted_proxies')) && $proxies !== '') {
            TrustProxies::at($proxies === '*' ? '*' : array_map(trim(...), explode(',', $proxies)));
        }

        // Signing out on a phone stops its push notifications.
        Event::listen(function (Logout $event): void {
            $token = session(PushDeviceController::SESSION_KEY);

            if (is_string($token)) {
                PushDevice::query()->where('token', $token)->delete();
            }
        });

        // back()->toast('…') shows a confirmation toast after the redirect.
        RedirectResponse::macro('toast', function (string $message, string $type = 'success') {
            Inertia::flash('toast', ['type' => $type, 'message' => $message]);

            /** @var RedirectResponse $this */
            return $this;
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
