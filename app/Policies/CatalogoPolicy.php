<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Todo el equipo consulta el catálogo y los cupones; solo la administración los cambia. */
class CatalogoPolicy
{
    public function viewAny(User $u): bool
    {
        return true;
    }

    public function view(User $u, Model $m): bool
    {
        return true;
    }

    public function create(User $u): bool
    {
        return $u->esAdmin();
    }

    public function update(User $u, Model $m): bool
    {
        return $u->esAdmin();
    }

    public function delete(User $u, Model $m): bool
    {
        return $u->esAdmin();
    }

    public function deleteAny(User $u): bool
    {
        return $u->esAdmin();
    }

    public function restore(User $u, Model $m): bool
    {
        return $u->esAdmin();
    }

    public function restoreAny(User $u): bool
    {
        return $u->esAdmin();
    }

    public function forceDelete(User $u, Model $m): bool
    {
        return false;
    }

    public function forceDeleteAny(User $u): bool
    {
        return false;
    }

    public function reorder(User $u): bool
    {
        return $u->esAdmin();
    }
}
