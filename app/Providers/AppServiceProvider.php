<?php

namespace App\Providers;

use Illuminate\Support\Facades\Http;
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
        $this->configureHttpCertificateAuthority();
    }

    /**
     * Sous Windows, PHP n'est livré avec aucun magasin de certificats : tout
     * appel HTTPS sortant (dont l'API d'analyse IA) échoue en « unable to get
     * local issuer certificate ». Renseigner CURL_CA_BUNDLE dans le .env local
     * permet de pointer un cacert.pem sans toucher au php.ini.
     *
     * En conteneur ou en production la variable est absente, et les certificats
     * du système sont utilisés normalement.
     */
    private function configureHttpCertificateAuthority(): void
    {
        $bundle = config('pawflow.ca_bundle');

        if ($bundle && is_readable($bundle)) {
            Http::globalOptions(['verify' => $bundle]);
        }
    }
}
