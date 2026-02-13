<?php

namespace App\Policies;

use App\Models\Upload;
use App\Models\User;

class UploadPolicy
{
    /**
     * Czy user może zobaczyć upload?
     *
     * UŻYCIE w kontrolerze:
     * $this->authorize('view', $upload);
     *
     * LOGIKA:
     * - User może zobaczyć tylko SWOJE uploady
     * - Admin może zobaczyć wszystkie (opcjonalnie)
     */
    public function view(User $user, Upload $upload): bool
    {
        // User jest właścicielem?
        return $user->id === $upload->user_id;

        // W przyszłości możesz dodać:
        // || $user->isAdmin()  // Admin widzi wszystko
    }

    /**
     * Czy user może utworzyć upload?
     *
     * UŻYCIE:
     * $this->authorize('create', Upload::class);
     */
    public function create(User $user): bool
    {
        // Każdy zalogowany user może uploadować
        return true;

        // Możesz dodać limity:
        // return $user->uploads()->count() < 100;  // Max 100 uploadów
    }

    /**
     * Czy user może zaktualizować upload?
     *
     * (Na razie nie używamy, ale możesz dodać edycję nazwy/opisu)
     */
    public function update(User $user, Upload $upload): bool
    {
        return $user->id === $upload->user_id;
    }

    /**
     * Czy user może usunąć upload? (soft delete)
     */
    public function delete(User $user, Upload $upload): bool
    {
        return $user->id === $upload->user_id;
    }

    /**
     * Czy user może trwale usunąć upload? (force delete)
     *
     * BEZPIECZEŃSTWO:
     * - To jest destruktywna operacja
     * - Możesz wymagać potwierdzenia email
     * - Lub pozwolić tylko adminowi
     */
    public function forceDelete(User $user, Upload $upload): bool
    {
        // Tylko właściciel
        return $user->id === $upload->user_id;

        // LUB: tylko admin
        // return $user->isAdmin();
    }

    /**
     * Czy user może przywrócić usunięty upload?
     */
    public function restore(User $user, Upload $upload): bool
    {
        return $user->id === $upload->user_id;
    }
}