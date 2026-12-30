<?php

namespace App\Policies;

use App\Models\Pedido;
use App\Models\User;

/** Los pedidos nacen en la tienda o los registra el equipo, que los gestiona; solo se borran cancelados y por la administración. */
class PedidoPolicy
{
    public function viewAny(User $u): bool
    {
        return true;
    }

    public function view(User $u, Pedido $p): bool
    {
        return true;
    }

    public function create(User $u): bool
    {
        return true;
    }

    public function update(User $u, Pedido $p): bool
    {
        return true;
    }

    public function delete(User $u, Pedido $p): bool
    {
        return $u->esAdmin() && ! $p->estado->esEfectivo();
    }

    public function deleteAny(User $u): bool
    {
        return false;
    }
}
