# PawFlow AI

**Plateforme de gestion d'un cabinet vétérinaire avec triage assisté par IA.**

Les cabinets vétérinaires reçoivent leurs demandes de rendez-vous par téléphone ou par
messagerie. Rien ne distingue une vaccination de routine d'une urgence vitale tant qu'un humain
n'a pas lu le message : la priorisation est manuelle, lente, et dépend de qui décroche.

PawFlow AI laisse le propriétaire décrire le problème de son animal en texte libre. Une IA
analyse le motif, en extrait les symptômes et les drapeaux rouges, et propose un niveau de
priorité. Le système attribue alors un créneau selon ce niveau.

> **L'IA ne décide jamais.** Elle propose. Sa proposition est conservée telle quelle comme trace
> d'audit, et le vétérinaire garde la décision finale.

---

## Le parcours, en une minute

1. Le propriétaire écrit : *« Mon chien a été renversé par une voiture il y a une heure. Il saigne
   de la patte arrière et respire très difficilement. »*
2. L'application répond **202 Accepted** et met l'analyse en file d'attente — l'appel à l'IA prend
   3 à 6 secondes et ne peut pas bloquer la requête HTTP.
3. L'IA renvoie une sortie **structurée** (schéma JSON imposé) :

   | | |
   |---|---|
   | Symptômes | hémorragie de la patte arrière, détresse respiratoire |
   | Drapeaux rouges | hémorragie, détresse respiratoire |
   | Gravité | 95 / 100 |
   | Priorité proposée | **Urgence** |

4. Le système attribue un créneau **le jour même** et notifie le vétérinaire.

Mesuré de bout en bout : **2,7 secondes**.

---

## Règles d'attribution

| Priorité | Signification | Délai |
|---|---|---|
| `routine` | Vaccination, contrôle, suivi | Prochain créneau libre |
| `priority` | Souffrance nette, état qui se dégrade | Sous 48 h |
| `emergency` | Pronostic vital engagé | Le jour même |

Une urgence n'est jamais repoussée : si la journée est pleine, le système assume un surbooking
plutôt que de reporter au lendemain.

---

## Stack

| | |
|---|---|
| Backend | Laravel 13, PHP 8.4 |
| Interface | Blade, Tailwind CSS, Alpine.js |
| Authentification | Laravel Breeze (session) + Sanctum (jetons API) |
| Base de données | MySQL |
| IA | SDK `laravel/ai`, fournisseur Groq, modèle `openai/gpt-oss-120b`, sortie structurée |
| Asynchrone | File d'attente Laravel + tâches planifiées |
| Tests | Pest — 188 tests |
| Documentation API | Scribe |
| Conteneurisation | Docker multi-étapes + Docker Compose |
| CI | GitHub Actions |

---

## Démarrage

### Avec Docker

```bash
cp .env.example .env
php artisan key:generate
RUN_SEEDERS=true docker compose up --build
```

L'application écoute sur <http://localhost:8080>.

### En local

```bash
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Dans un second terminal — **indispensable**, sinon les demandes restent bloquées en « analyse
en cours » :

```bash
php artisan queue:work
```

### Configurer l'IA

Ajoutez votre clé [Groq](https://console.groq.com) au `.env` :

```env
AI_PROVIDER=groq
GROQ_API_KEY=gsk_...
AI_MODEL=openai/gpt-oss-120b
```

> Tous les modèles Groq ne gèrent pas la sortie structurée (`json_schema`) :
> `llama-3.3-70b-versatile` la refuse, `openai/gpt-oss-120b` fonctionne.

> **Sous Windows**, PHP n'embarque aucun magasin de certificats et tout appel HTTPS échoue.
> Téléchargez [cacert.pem](https://curl.se/ca/cacert.pem) et renseignez `CURL_CA_BUNDLE` dans
> le `.env`.

---

## Comptes de démonstration

Mot de passe : `password`

| Email | Rôle |
|---|---|
| `vet@pawflow.ai` | Vétérinaire |
| `owner@pawflow.ai` | Propriétaire |
| `admin@pawflow.ai` | Administrateur |

---

## Documentation de l'API

Une API REST expose les mêmes ressources aux clients tiers, authentifiée par jetons Sanctum.

```
http://localhost:8000/docs
```

Collection Postman et spécification OpenAPI incluses (`/docs.postman`, `/docs.openapi`).

Pour la régénérer après modification des routes :

```bash
php artisan scribe:generate
```

---

## Tests

```bash
php artisan test
```

188 tests, dont :

- `FoundationTest` — les invariants du socle (schéma, casts, règles métier)
- `TriageTest` — analyse IA et attribution de créneau, IA simulée
- `IntegrationTest` — jonctions entre modules (notifications, configuration)
- `ApiTest` — cloisonnement des données et élévation de privilèges

---

## Architecture

```
app/
├── Ai/Agents/TriageAgent.php      Agent d'analyse : prompt + schéma de sortie
├── Enums/                         Priority, AppointmentStatus, UserRole, DayOfWeek
├── Jobs/AnalyzeAppointmentJob.php Analyse asynchrone puis attribution du créneau
├── Services/SlotAllocator.php     Calcul du créneau selon la priorité
├── Policies/                      Cloisonnement propriétaire / vétérinaire
└── Http/Controllers/
    ├── Api/                       API REST (jetons Sanctum)
    └── *.php                      Interface Blade (session)

routes/web/                        Un fichier par domaine métier
```

### Le modèle de données en bref

`users` → `animals` → `appointments` → `triage_assessments`
                   ↘ `vaccinations`   ↘ `medical_records`

`availabilities` porte les horaires de consultation d'un vétérinaire ; c'est la source du calcul
des créneaux libres.

---

## Choix techniques notables

**L'analyse IA est isolée du rendez-vous.** `triage_assessments` est un journal d'audit qui n'est
jamais réécrit. Quand le vétérinaire change la priorité, c'est `appointments.priority` qui bouge,
avec la trace de qui l'a modifiée et quand. La proposition d'origine reste consultable.

**Le rendez-vous n'est jamais perdu.** Si l'IA échoue, l'analyse passe en `failed` avec son message
d'erreur, la demande reste en `pending_analysis`, et le cabinet la traite manuellement.

**La configuration IA passe par `config()`, jamais `env()`.** L'image Docker exécute
`config:cache` au démarrage, après quoi Laravel ne lit plus le `.env` : un `env()` hors fichier de
configuration renverrait `null` et l'analyse échouerait silencieusement.

---

## Périmètre

Couvert : inscription et connexion, gestion des animaux, demandes de rendez-vous, analyse IA,
attribution automatique de créneau, planning du vétérinaire, dossier médical, carnet de
vaccination avec rappels, notifications, tableaux de bord.

Hors périmètre : paiement en ligne, téléconsultation, gestion multi-cliniques, achat de
médicaments.
