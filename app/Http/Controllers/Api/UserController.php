<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * @group Utilisateurs
 *
 * Consultation et mise à jour des comptes.
 *
 * Le rôle n'est modifiable que par un administrateur : sans cette restriction,
 * n'importe quel compte pourrait se promouvoir vétérinaire ou administrateur.
 */
class UserController extends Controller
{
    /**
     * Lister les vétérinaires
     *
     * Renvoie l'équipe soignante du cabinet. La liste complète des comptes,
     * propriétaires inclus, est réservée aux administrateurs.
     *
     * @authenticated
     */
    public function index(Request $request): JsonResponse
    {
        $query = User::query();

        // Seul l'admin voit tous les comptes ; les autres voient l'équipe
        // soignante.
        if (! $request->user()->isAdmin()) {
            $query->veterinarians();
        }

        $users = $query
            ->with('availabilities')
            ->orderBy('last_name')
            ->get();

        return $this->success($users);
    }

    /**
     * Afficher un compte
     *
     * Chacun consulte son propre compte ; un administrateur consulte
     * n'importe lequel.
     *
     * @authenticated
     *
     * @urlParam user integer required L'identifiant du compte. Example: 1
     *
     * @response 403 scenario="Compte d'un tiers" {"message":"Vous ne pouvez consulter que votre propre compte."}
     */
    public function show(Request $request, User $user): JsonResponse
    {
        $this->ensureSelfOrAdmin($request, $user, 'Vous ne pouvez consulter que votre propre compte.');

        $user->load(['animals', 'availabilities']);

        return $this->success($user);
    }

    /**
     * Modifier un compte
     *
     * @authenticated
     *
     * @urlParam user integer required L'identifiant du compte. Example: 1
     *
     * @bodyParam first_name string Le prénom. Example: Youssef
     * @bodyParam last_name string Le nom. Example: Amrani
     * @bodyParam phone string Le téléphone. Example: 0600000000
     * @bodyParam role string Réservé aux administrateurs : owner, veterinarian ou admin. Example: veterinarian
     */
    public function update(Request $request, User $user): JsonResponse
    {
        $this->ensureSelfOrAdmin($request, $user, 'Vous ne pouvez modifier que votre propre compte.');

        $rules = [
            'first_name' => ['sometimes', 'string', 'max:255'],
            'last_name' => ['sometimes', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
        ];

        // Changer de rôle donne plus de droits : la règle n'est ajoutée que
        // pour un administrateur, donc pour les autres le champ est ignoré.
        if ($request->user()->isAdmin()) {
            $rules['role'] = ['sometimes', Rule::enum(UserRole::class)];
        }

        $data = $request->validate($rules);

        $user->update($data);
        $user->load(['animals', 'availabilities']);

        return $this->success($user, 'Utilisateur mis à jour avec succès');
    }

    /**
     * Supprimer un compte
     *
     * Réservé aux administrateurs.
     *
     * @authenticated
     *
     * @urlParam user integer required L'identifiant du compte. Example: 4
     *
     * @response 403 scenario="Non administrateur" {"message":"Seul un administrateur peut supprimer un compte."}
     */
    public function destroy(Request $request, User $user): JsonResponse
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Seul un administrateur peut supprimer un compte.');
        }

        $user->delete();

        return $this->success(null, 'Utilisateur supprimé avec succès');
    }

    /** Chacun ne touche qu'à son propre compte, sauf l'administrateur. */
    private function ensureSelfOrAdmin(Request $request, User $user, string $message): void
    {
        if ($request->user()->isAdmin()) {
            return;
        }

        if ($request->user()->id !== $user->id) {
            abort(403, $message);
        }
    }
}
