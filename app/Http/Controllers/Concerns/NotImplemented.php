<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\View\View;

/**
 * Marqueur temporaire posé pendant la mise en place du squelette (Phase 0).
 *
 * Chaque contrôleur de domaine démarre avec des actions qui rendent une page
 * « à implémenter », ce qui permet à la navigation et aux routes de fonctionner
 * avant que les écrans ne soient développés.
 *
 * À supprimer de chaque contrôleur une fois ses actions écrites.
 */
trait NotImplemented
{
    protected function todo(string $title, string $story): View
    {
        return view('_todo', compact('title', 'story'));
    }
}
