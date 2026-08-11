# Introduction

API REST du cabinet vétérinaire PawFlow AI : gestion des animaux, demandes de rendez-vous et triage assisté par intelligence artificielle.

<aside>
    <strong>Base URL</strong>: <code>http://localhost:8000</code>
</aside>

    PawFlow AI aide un cabinet vétérinaire à prioriser ses rendez-vous. Le propriétaire
    décrit le problème de son animal en texte libre ; une IA en extrait les symptômes et
    les drapeaux rouges, puis propose un niveau de priorité. Le système attribue alors un
    créneau en fonction de ce niveau.

    **L'IA n'est jamais décisionnaire.** Sa proposition est conservée telle quelle à des
    fins d'audit ; le vétérinaire peut la corriger à tout moment via
    `PUT /api/v1/appointments/{appointment}`.

    ## Analyse asynchrone

    L'appel au fournisseur d'IA prend entre 3 et 6 secondes : il ne peut pas tenir dans le
    cycle requête/réponse. La création d'une demande répond donc **202 Accepted** et le
    triage se poursuit en file d'attente. Interrogez ensuite le rendez-vous pour suivre
    l'avancement : tant que `triage_assessment.status` vaut `pending` ou `processing`,
    l'analyse est en cours.

    ## Niveaux de priorité

    | Niveau | Signification | Délai d'attribution |
    |---|---|---|
    | `routine` | Vaccination, contrôle, suivi | Prochain créneau libre |
    | `priority` | Souffrance nette, état qui se dégrade | Sous 48 h |
    | `emergency` | Pronostic vital engagé | Le jour même |

    <aside>Les exemples de code à droite montrent comment appeler chaque endpoint dans
    différents langages.</aside>

