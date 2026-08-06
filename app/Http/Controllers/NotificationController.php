<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Epic 9 — Notifications (US-28 rendez-vous, US-29 urgence, US-30 rappel).
 *
 * Centre de notifications en base : chaque utilisateur ne voit que les siennes,
 * puisque tout part de la relation notifications() du modèle authentifié. Le
 * badge de la navigation lit le même compteur (unreadNotifications).
 */
class NotificationController extends Controller
{
    /** Liste des notifications reçues, les plus récentes en premier. */
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('notifications.index', [
            'notifications' => $user->notifications()->paginate(15),
            'unreadCount' => $user->unreadNotifications()->count(),
        ]);
    }

    /** Marquer une notification comme lue. */
    public function markAsRead(Request $request, string $id): RedirectResponse
    {
        // La recherche part de l'utilisateur : impossible de marquer comme lue
        // la notification de quelqu'un d'autre (404).
        $notification = $request->user()->notifications()->findOrFail($id);

        $notification->markAsRead();

        return back()->with('status', 'Notification marquée comme lue.');
    }
}
