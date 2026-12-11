<?php

namespace App\Providers;

use App\AI\AiProvider;
use App\AI\ManualProvider;
use App\AI\OpenAiCompatibleProvider;
use App\Models\Setting;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // AiProvider binding switched by the 'ai_provider' setting (manual|openai_compatible).
        $this->app->bind(AiProvider::class, function ($app) {
            $name = 'manual';
            try {
                if (Schema::hasTable('settings')) {
                    $name = (string) (Setting::get('ai_provider', 'manual') ?: 'manual');
                }
            } catch (\Throwable) {
                $name = 'manual';
            }

            return $name === 'openai_compatible'
                ? $app->make(OpenAiCompatibleProvider::class)
                : $app->make(ManualProvider::class);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
