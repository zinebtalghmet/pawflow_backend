# Déploiement — PawFlow AI

## Lancer en local avec Docker

```bash
cp .env.example .env
php artisan key:generate          # ou renseigner APP_KEY à la main
docker compose up --build
```

L'application écoute sur <http://localhost:8080>.

Pour partir d'une base peuplée (comptes de démonstration) :

```bash
RUN_SEEDERS=true docker compose up --build
```

Comptes créés par le seeder, mot de passe `password` :

| Email | Rôle |
| --- | --- |
| `vet@pawflow.ai` | Vétérinaire |
| `owner@pawflow.ai` | Propriétaire |
| `admin@pawflow.ai` | Administrateur |

### Ce que contient le conteneur

Un seul conteneur applicatif fait tourner quatre processus via supervisor :

| Processus | Rôle |
| --- | --- |
| `nginx` | serveur HTTP (port 8080) |
| `php-fpm` | exécution PHP |
| `queue` | `queue:work` — **indispensable** : l'analyse IA d'une demande de rendez-vous est asynchrone (§5). Sans ce worker, les demandes resteraient bloquées en « en cours d'analyse ». |
| `scheduler` | `schedule:work` — rappels de vaccination quotidiens (US-27) |

## Déployer sur Railway

1. Créer un projet et y connecter le dépôt GitHub. Railway détecte `railway.json` et construit à partir du `Dockerfile`.
2. Ajouter un service **MySQL** depuis le catalogue Railway.
3. Renseigner les variables d'environnement du service applicatif :

| Variable | Valeur |
| --- | --- |
| `APP_KEY` | sortie de `php artisan key:generate --show` |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_URL` | l'URL publique fournie par Railway |
| `APP_LOCALE` | `fr` |
| `DB_CONNECTION` | `mysql` |
| `DB_HOST` | `${{MySQL.MYSQLHOST}}` |
| `DB_PORT` | `${{MySQL.MYSQLPORT}}` |
| `DB_DATABASE` | `${{MySQL.MYSQLDATABASE}}` |
| `DB_USERNAME` | `${{MySQL.MYSQLUSER}}` |
| `DB_PASSWORD` | `${{MySQL.MYSQLPASSWORD}}` |
| `QUEUE_CONNECTION` | `database` |
| `CACHE_STORE` | `database` |
| `SESSION_DRIVER` | `database` |
| `AI_PROVIDER` | `groq` |
| `GROQ_API_KEY` | la clé Groq |
| `AI_MODEL` | `openai/gpt-oss-120b` |

4. Le healthcheck pointe sur `/up`. Les migrations sont jouées au démarrage par
   l'entrypoint (`RUN_MIGRATIONS=true` par défaut) ; passer `RUN_SEEDERS=true`
   une seule fois si l'on veut le jeu de démonstration.

> **Ne pas définir `CURL_CA_BUNDLE`** en production : cette variable ne sert
> qu'au poste Windows local, où PHP n'embarque aucun magasin de certificats.

## Choix du modèle d'IA

Le triage impose une sortie structurée (`json_schema`). Tous les modèles Groq ne
la prennent pas en charge : `llama-3.3-70b-versatile` la refuse. `openai/gpt-oss-120b`
fonctionne et sert de valeur par défaut.

Latence observée : 3 à 6,5 secondes par analyse — d'où la mise en file d'attente.

## Intégration continue

`.github/workflows/ci.yml` s'exécute sur `master` et `develop` :

1. **tests** — installe PHP 8.4 et Node, compile les assets, lance `php artisan test` (SQLite en mémoire) ;
2. **quality** — `pint --test` et `composer audit` ;
3. **docker** — construit l'image et vérifie qu'elle démarre.
