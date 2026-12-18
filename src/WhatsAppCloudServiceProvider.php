<?php

declare(strict_types=1);

namespace WhatsAppCloud;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use WhatsAppCloud\Contracts\WhatsAppClient as WhatsAppClientContract;
use WhatsAppCloud\Http\WebhookController;

final class WhatsAppCloudServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/whatsapp.php', 'whatsapp');

        $this->app->singleton(WhatsAppClientContract::class, function (Application $app): WhatsAppClient {
            return new WhatsAppClient($app->make('http'), (array) $app['config']->get('whatsapp', []));
        });

        $this->app->alias(WhatsAppClientContract::class, 'whatsapp-cloud');
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/whatsapp.php' => $this->app->configPath('whatsapp.php'),
        ], 'whatsapp-cloud-config');

        $config = (array) $this->app['config']->get('whatsapp', []);

        if (! ($config['webhook']['enabled'] ?? true)) {
            return;
        }

        $path = trim((string) ($config['webhook']['path'] ?? 'webhooks/whatsapp'), '/');

        Route::middleware((array) ($config['webhook']['middleware'] ?? ['api']))
            ->prefix($path)
            ->group(function () use ($config): void {
                Route::get('/', [WebhookController::class, 'verify'])->name('whatsapp.webhook.verify');
                Route::post('/', [WebhookController::class, 'handle'])->name('whatsapp.webhook.handle');
            });

        $this->app->when(WebhookController::class)
            ->needs('$config')
            ->give(static fn (): array => (array) config('whatsapp', []));
    }
}
