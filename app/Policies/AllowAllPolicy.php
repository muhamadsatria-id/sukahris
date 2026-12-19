<?php

namespace App\Policies;

/**
 * Policy "kosong" agar Filament selalu memeriksa otorisasi lewat Gate::before
 * (lihat PermissionServiceProvider). Jika tidak ada aturan yang cocok, aksi diizinkan.
 */
class AllowAllPolicy
{
    public function viewAny($user): bool { return true; }

    public function view($user, $model = null): bool { return true; }

    public function create($user): bool { return true; }

    public function update($user, $model = null): bool { return true; }

    public function delete($user, $model = null): bool { return true; }

    public function deleteAny($user): bool { return true; }

    public function restore($user, $model = null): bool { return true; }

    public function restoreAny($user): bool { return true; }

    public function forceDelete($user, $model = null): bool { return true; }

    public function forceDeleteAny($user): bool { return true; }

    public function reorder($user): bool { return true; }

    public function replicate($user, $model = null): bool { return true; }
}
