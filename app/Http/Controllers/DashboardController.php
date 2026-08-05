<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Epic 10 — Tableau de bord (US-31 vétérinaire, US-32 propriétaire).
 *
 * Aiguille vers la vue correspondant au rôle. Le contenu de chaque vue est
 * complété en phase Dashboards ; les compteurs sont branchés ici pour que les
 * deux écrans partagent la même entrée.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return $user->isVeterinarian() || $user->isAdmin()
            ? view('dashboard', ['role' => 'veterinarian'])
            : view('dashboard', ['role' => 'owner']);
    }
}
