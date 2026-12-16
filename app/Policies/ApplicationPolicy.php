<?php

namespace App\Policies;

use App\Models\Application;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ApplicationPolicy
{
    public function view(User $user, Application $application): bool
    {
        return $user->isAdmin() || $application->user_id === $user->id;
    }

    /** Ubah status hanya oleh admin (K-08). Transisinya dicek di UpdateStatusRequest. */
    public function changeStatus(User $user, Application $application): bool
    {
        return $user->isAdmin();
    }

    /** Ubah referral pendaftar hanya oleh admin (K-37). Peserta tidak bisa mengubah referralnya. */
    public function changeReferral(User $user, Application $application): bool
    {
        return $user->isAdmin();
    }

    /** Hapus peserta hanya oleh admin (K-49). Akun admin tidak pernah bisa dihapus lewat sini. */
    public function delete(User $user, Application $application): bool
    {
        return $user->isAdmin() && $application->user->isParticipant();
    }

    /**
     * Peserta hanya boleh mengubah miliknya sendiri, dan hanya selama draft (K-09).
     */
    public function update(User $user, Application $application): Response
    {
        if ($application->user_id !== $user->id) {
            return Response::deny();
        }

        return $application->isEditable()
            ? Response::allow()
            : Response::deny('Pendaftaran sudah dikirim dan tidak bisa diubah lagi.');
    }
}
