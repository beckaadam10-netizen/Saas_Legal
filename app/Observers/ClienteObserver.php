<?php

namespace App\Observers;

use App\Models\Cliente;
use App\Models\User;

// Cada vez que se registra un cliente nuevo, se le crea de una su cuenta de acceso con
// el rol "Cliente". Para entrar, tiene que elegir su contraseña (ver AccesoClienteController).
class ClienteObserver
{
    public function created(Cliente $cliente): void
    {
        User::paraCliente($cliente);
    }

    // Mantiene al día el nombre y el email de su cuenta.
    public function updated(Cliente $cliente): void
    {
        if ($cliente->wasChanged(['nombre', 'apellido', 'razon_social', 'tipo', 'email', 'dni'])) {
            User::paraCliente($cliente);
        }
    }
}
