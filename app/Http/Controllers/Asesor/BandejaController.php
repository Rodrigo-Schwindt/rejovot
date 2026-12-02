<?php

namespace App\Http\Controllers\Asesor;

use App\Http\Controllers\Controller;
use App\Models\AiConversation;
use Illuminate\Http\Request;

/** Bandeja de vendedores: conversaciones del Asesor IA que necesitan una persona. */
class BandejaController extends Controller
{
    public function index()
    {
        $conversaciones = AiConversation::query()
            ->whereIn('modo', ['pendiente', 'humano'])
            ->with('operador:id,name')
            ->orderByRaw("CASE modo WHEN 'pendiente' THEN 0 ELSE 1 END")
            ->orderByDesc('ultimo_at')
            ->limit(50)->get()
            ->map(fn (AiConversation $c): array => [
                'id' => $c->id,
                'cliente' => $c->nombre_cliente ?: 'Cliente web',
                'modo' => $c->modo,
                'operador' => $c->operador?->name,
                'ultimo' => optional($c->ultimo_at)->diffForHumans(),
                // reorder() limpia el orden asc de la relación; si no, latest('id') no invierte.
                'preview' => (string) $c->mensajes()->reorder()->latest('id')->value('cuerpo'),
            ]);

        return view('livewire.asesor-ia.bandeja', [
            'conversaciones' => $conversaciones,
            'pendientes' => $conversaciones->where('modo', 'pendiente')->count(),
        ]);
    }

    public function ver(AiConversation $conversacion)
    {
        $conversacion->load('operador:id,name');

        return view('livewire.asesor-ia.bandeja-conversacion', [
            'conversacion' => $conversacion,
            'mensajes' => $conversacion->mensajes()->get(),
        ]);
    }

    public function responder(Request $request, AiConversation $conversacion)
    {
        $data = $request->validate(['cuerpo' => ['required', 'string', 'max:2000']]);

        $conversacion->update(['modo' => 'humano', 'operador_id' => $request->user()->id, 'ultimo_at' => now()]);
        $conversacion->mensajes()->create(['rol' => 'operador', 'cuerpo' => trim($data['cuerpo'])]);

        return back();
    }

    public function devolver(AiConversation $conversacion)
    {
        $conversacion->update(['modo' => 'ia', 'operador_id' => null, 'ultimo_at' => now()]);
        $conversacion->mensajes()->create(['rol' => 'sistema', 'cuerpo' => 'Seguís con el asistente. Si necesitás una persona otra vez, pedilo cuando quieras.']);

        return redirect()->route('admin.asesor.bandeja')->with('success', 'Conversación devuelta al asistente.');
    }
}
