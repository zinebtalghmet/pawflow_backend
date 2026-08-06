<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Analyse IA des demandes de rendez-vous
    |--------------------------------------------------------------------------
    |
    | Ces valeurs doivent être lues via config() et non env() : une fois
    | `php artisan config:cache` exécuté (ce que fait l'image Docker au
    | démarrage), Laravel ne charge plus le fichier .env et tout appel à env()
    | hors d'un fichier de configuration renverrait null — l'analyse IA
    | tomberait alors silencieusement en échec.
    |
    | Le triage exige une sortie structurée (json_schema). Tous les modèles Groq
    | ne la supportent pas : llama-3.3-70b-versatile la refuse, gpt-oss-120b
    | fonctionne.
    |
    */

    'ai' => [
        'provider' => env('AI_PROVIDER', 'groq'),
        'model' => env('AI_MODEL', 'openai/gpt-oss-120b'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Certificats SSL (poste Windows)
    |--------------------------------------------------------------------------
    |
    | PHP sous Windows n'embarque aucun magasin de certificats : tout appel
    | HTTPS sortant échoue en « unable to get local issuer certificate ».
    | Renseigner un chemin vers un cacert.pem évite d'avoir à modifier php.ini.
    | Laisser vide partout ailleurs : les certificats du système suffisent.
    |
    */

    'ca_bundle' => env('CURL_CA_BUNDLE'),

];
