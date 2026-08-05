<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\NotImplemented;
use Illuminate\View\View;

/**
 * Epic 9 — Notifications (US-28 rendez-vous, US-29 urgence, US-30 rappel).
 *
 * PÉRIMÈTRE AGENT D. Squelette posé en Phase 0 : remplacez chaque action.
 */
class NotificationController extends Controller
{
    use NotImplemented;

    public function index(): View
    {
        return $this->todo('Notifications', 'US-28 à US-30');
    }

    public function markAsRead(string $id): View
    {
        return $this->todo('Notifications', 'US-28 à US-30');
    }
}
