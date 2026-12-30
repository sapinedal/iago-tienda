<?php

namespace App\Filament\Resources\Pedidos\Pages;

use App\Filament\Resources\Pedidos\PedidoResource;
use App\Models\Pedido;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreatePedido extends CreateRecord
{
    protected static string $resource = PedidoResource::class;

    protected static ?string $title = 'Crear pedido manual';

    protected static bool $canCreateAnother = false;

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return Pedido::crearManual($data);
        } catch (ValidationException $e) {
            throw ValidationException::withMessages(['data.estado' => $e->getMessage()]);
        }
    }

    protected function getRedirectUrl(): string
    {
        return PedidoResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
