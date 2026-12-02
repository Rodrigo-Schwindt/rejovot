<?php

namespace App\Livewire\Vistas\Asesor;

use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Asesor IA a pantalla completa (zona de clientes), además de la burbuja flotante.
 * La lógica vive en Alpine (asesor-ia-script); este componente solo monta la vista.
 */
#[Layout('layouts.public')]
class AsesorPaginaPage extends Component
{
    public function render()
    {
        return view('livewire.vistas.asesor.asesor-pagina-page');
    }
}
