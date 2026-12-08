<?php

namespace App\Providers;

use App\Services\AnthropicItemClassifier;
use App\Services\FakeItemClassifier;
use App\Services\ItemClassifier;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Choose the AI classifier driver; fall back to the fake one without a key
        $this->app->bind(ItemClassifier::class, function () {
            $config = config('services.ai_classifier');

            if ($config['driver'] === 'anthropic' && filled($config['key'])) {
                return new AnthropicItemClassifier($config);
            }

            if ($config['driver'] === 'anthropic') {
                Log::warning('AI classifier is set to anthropic but ANTHROPIC_API_KEY is empty; using fake driver.');
            }

            return new FakeItemClassifier();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Use Bootstrap 5 markup for pagination links
        Paginator::useBootstrapFive();
    }
}
