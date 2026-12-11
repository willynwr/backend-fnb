<?php

namespace App\Providers;

use App\Access\GoogleTokenVerifier;
use App\Access\TokeninfoGoogleVerifier;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(GoogleTokenVerifier::class, TokeninfoGoogleVerifier::class);
    }

    public function boot(): void
    {
        // Kolom id berbentuk UUID teks (ascii_bin, sama seperti skema Fase 0).
        Blueprint::macro('refId', function (string $name) {
            /** @var Blueprint $this */
            return $this->char($name, 36)->charset('ascii')->collation('ascii_bin');
        });

        // created_at / updated_at presisi milidetik, disimpan UTC.
        Blueprint::macro('stamps', function () {
            /** @var Blueprint $this */
            $this->dateTime('created_at', 3)->useCurrent();
            $this->dateTime('updated_at', 3)->nullable();
        });
    }
}
