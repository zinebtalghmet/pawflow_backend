<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(): JsonResponse
    {
        $users = User::with(['animals', 'availabilities'])->get();

        return $this->success($users);
    }

    public function show(int $id): JsonResponse
    {
        $user = User::with(['animals', 'availabilities'])->findOrFail($id);

        return $this->success($user);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $user = User::findOrFail($id);
        $user->update($request->only(['first_name', 'last_name', 'phone', 'role']));
        $user->load(['animals', 'availabilities']);

        return $this->success($user, 'Utilisateur mis à jour avec succès');
    }

    public function destroy(int $id): JsonResponse
    {
        $user = User::findOrFail($id);
        $user->delete();

        return $this->success(null, 'Utilisateur supprimé avec succès');
    }
}
