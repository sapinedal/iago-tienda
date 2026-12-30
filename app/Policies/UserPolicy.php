<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $u): bool
    {
        return $u->esAdmin();
    }

    public function view(User $u, User $otro): bool
    {
        return $u->esAdmin();
    }

    public function create(User $u): bool
    {
        return $u->esAdmin();
    }

    public function update(User $u, User $otro): bool
    {
        return $u->esAdmin();
    }

    /** Nadie se quita a sí mismo el acceso. */
    public function desactivar(User $u, User $otro): bool
    {
        return $u->esAdmin() && ! $u->is($otro);
    }

    public function delete(User $u, User $otro): bool
    {
        return $u->esAdmin() && ! $u->is($otro);
    }

    public function deleteAny(User $u): bool
    {
        return false;
    }
}
