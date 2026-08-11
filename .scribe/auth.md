# Authenticating requests

To authenticate requests, include an **`Authorization`** header with the value **`"Bearer {YOUR_AUTH_KEY}"`**.

All authenticated endpoints are marked with a `requires authentication` badge in the documentation below.

L'API utilise des jetons **Laravel Sanctum**. Envoyez le jeton dans l'en-tête
`Authorization: Bearer {votre-jeton}`.

Un jeton se crée depuis l'application, ou en console :

```bash
php artisan tinker
>>> App\Models\User::where('email', 'owner@pawflow.ai')->first()->createToken('api')->plainTextToken
```

Les droits dépendent du rôle du compte porteur du jeton : un propriétaire n'accède
qu'à ses propres animaux et rendez-vous, un vétérinaire à ceux du cabinet, et seul un
administrateur peut modifier un rôle ou supprimer un compte.
