<?php

namespace App\Http\Controllers;

use App\Models\Pizza;
use Illuminate\Http\RedirectResponse;

/** El cajero marca una pizza como "agotada hoy" (por ejemplo, se echó a perder un ingrediente). */
class DisponibilidadController extends Controller
{
    public function alternar(Pizza $pizza): RedirectResponse
    {
        $agotar = ! $pizza->agotadaHoy();
        $pizza->update(['agotada_el' => $agotar ? today() : null]);

        return back()->with('ok', $agotar
            ? "«{$pizza->nombre}» marcada como agotada hoy. Mañana vuelve a estar disponible sola."
            : "«{$pizza->nombre}» vuelve a estar disponible.");
    }
}
