<?php

namespace App\Http\Controllers\Asesor;

use App\Asesor\Asesor;
use App\Http\Controllers\Controller;
use App\Models\AiConversation;
use App\Models\AiFeedback;
use App\Models\AiMessage;
use App\Models\AiRule;
use App\Services\Carrito\Carrito;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Chat del Asesor IA en la zona de clientes. Identidad: la sesión del navegador.
 * Guarda la conversación y los mensajes; el like/dislike alimenta el aprendizaje.
 */
class AsesorChatController extends Controller
{
    public function enviar(Request $request, Asesor $asesor): JsonResponse
    {
        $data = $request->validate(['cuerpo' => ['required', 'string', 'max:2000']]);
        $cuerpo = trim($data['cuerpo']);

        $conversacion = $this->conversacion($request);
        $historial = $this->historial($conversacion);
        $msgCliente = $conversacion->mensajes()->create(['rol' => 'cliente', 'cuerpo' => $cuerpo]);
        $conversacion->update(['ultimo_at' => now()]);

        // Reglas de derivación: la conversación entra a la bandeja (modo 'pendiente') y le
        // damos el WhatsApp de ventas, PERO la IA sigue atendiendo mientras un vendedor se
        // conecta. El vendedor toma el control solo cuando contesta (pasa a 'humano').
        if ($conversacion->modo === 'ia' && ($regla = AiRule::derivaPor($cuerpo)) !== null) {
            $conversacion->update(['modo' => 'pendiente']);
            $wsp = preg_replace('/\D/', '', (string) config('asesor.ventas_whatsapp'));
            $cuerpoSistema = ($regla->mensaje ?: 'Te derivo con un vendedor de Rejovot.')
                .' Si tarda en conectarse, escribinos directo por WhatsApp: https://wa.me/'.$wsp.' Mientras tanto seguí consultándome lo que necesites.';
            $sistema = $conversacion->mensajes()->create(['rol' => 'sistema', 'cuerpo' => $cuerpoSistema]);

            return response()->json(['id' => $sistema->id, 'rol' => 'sistema', 'texto' => $sistema->cuerpo, 'hora' => $this->hora($sistema), 'modo' => 'pendiente']);
        }

        // Solo si un vendedor ya tomó la conversación (modo 'humano') la IA se calla: contesta la
        // persona. En 'pendiente' la IA sigue atendiendo (ya se avisó y se dio el WhatsApp).
        if ($conversacion->modo === 'humano') {
            return response()->json(['modo' => $conversacion->modo, 'clienteId' => $msgCliente->id]);
        }

        $resultado = $asesor->responder($cuerpo, historial: $historial);

        $mensaje = $conversacion->mensajes()->create([
            'rol' => 'asistente',
            'cuerpo' => $resultado['texto'],
            'productos' => $this->fichas($resultado['productos']),
            'confianza' => $resultado['confianza'] ?? null,
        ]);

        return response()->json([
            'id' => $mensaje->id,
            'rol' => 'asistente',
            'texto' => $mensaje->cuerpo,
            'productos' => $mensaje->productos,
            'hora' => $this->hora($mensaje),
            'modo' => $conversacion->modo,
        ]);
    }

    public function foto(Request $request, Asesor $asesor): JsonResponse
    {
        $data = $request->validate([
            'foto' => ['required', 'image', 'max:8192'],
            'caption' => ['nullable', 'string', 'max:500'],
        ]);

        $img = $this->achicar($request->file('foto'));
        if ($img === []) {
            return response()->json(['message' => 'No pude leer esa imagen. Probá con una foto JPG, PNG o WEBP.'], 422);
        }

        $caption = trim((string) ($data['caption'] ?? ''));
        $conversacion = $this->conversacion($request);
        $historial = $this->historial($conversacion);
        $msgCliente = $conversacion->mensajes()->create(['rol' => 'cliente', 'cuerpo' => $caption !== '' ? $caption : '[Foto de la pieza]']);
        $conversacion->update(['ultimo_at' => now()]);

        if ($conversacion->modo === 'humano') {
            return response()->json(['modo' => $conversacion->modo, 'clienteId' => $msgCliente->id]);
        }

        $resultado = $asesor->responderFoto($img['base64'], $img['mediaType'], $caption, $historial);

        // Memoria: guardamos el vehículo que leyó la foto en el mensaje del cliente,
        // así los próximos mensajes de la charla buscan la pieza PARA ese vehículo.
        if (($veh = trim((string) ($resultado['vehiculo'] ?? ''))) !== '' && $msgCliente->cuerpo === '[Foto de la pieza]') {
            $msgCliente->update(['cuerpo' => '[Foto] '.$veh]);
        }

        $mensaje = $conversacion->mensajes()->create([
            'rol' => 'asistente',
            'cuerpo' => $resultado['texto'],
            'productos' => $this->fichas($resultado['productos']),
            'confianza' => $resultado['confianza'] ?? null,
        ]);

        return response()->json([
            'id' => $mensaje->id,
            'texto' => $mensaje->cuerpo,
            'productos' => $mensaje->productos,
            'hora' => $this->hora($mensaje),
            'modo' => $conversacion->modo,
        ]);
    }

    /**
     * Achica la foto con GD (máx 1400px, JPEG) para mandarla liviana a la IA.
     *
     * @return array{base64:string, mediaType:string}|array{}
     */
    private function achicar(UploadedFile $file): array
    {
        $img = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if ($img === false) {
            return [];
        }

        $w = imagesx($img);
        $h = imagesy($img);
        $max = 1400;

        if (max($w, $h) > $max) {
            $escala = $max / max($w, $h);
            $nw = (int) round($w * $escala);
            $nh = (int) round($h * $escala);
            $dst = imagecreatetruecolor($nw, $nh);
            imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
            imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagedestroy($img);
            $img = $dst;
        }

        ob_start();
        imagejpeg($img, null, 82);
        $jpeg = (string) ob_get_clean();
        imagedestroy($img);

        return ['base64' => base64_encode($jpeg), 'mediaType' => 'image/jpeg'];
    }

    public function feedback(Request $request, AiMessage $message): JsonResponse
    {
        $data = $request->validate([
            'rating' => ['required', 'in:up,down'],
            'esperada' => ['nullable', 'string', 'max:4000'],
        ]);

        // Solo una respuesta del asistente de SU propia conversación.
        $token = (string) $request->session()->get('asesor_chat_token', '');
        abort_unless(
            $message->rol === 'asistente' && $token !== '' && $message->conversacion?->sesion_token === $token,
            404,
        );

        AiFeedback::query()->updateOrCreate(
            ['ai_message_id' => $message->id],
            ['rating' => $data['rating'], 'esperada' => trim((string) ($data['esperada'] ?? '')) ?: null],
        );

        return response()->json(['ok' => true]);
    }

    private function conversacion(Request $request): AiConversation
    {
        $token = (string) $request->session()->get('asesor_chat_token', '');
        if ($token === '') {
            $token = (string) Str::uuid();
            $request->session()->put('asesor_chat_token', $token);
        }

        return AiConversation::query()->firstOrCreate(
            ['sesion_token' => $token],
            [
                'customer_id' => auth('sitio')->user()?->customer_id,
                'nombre_cliente' => auth('sitio')->user()?->name,
                'modo' => 'ia',
            ],
        );
    }

    /**
     * Historial reciente de la conversación, para darle memoria al motor: los
     * últimos turnos como pares role/content (cliente->user, asistente->assistant).
     * Deja afuera los mensajes de sistema/derivación.
     *
     * @return list<array{role:string, content:string}>
     */
    private function historial(AiConversation $conversacion, int $limite = 8): array
    {
        return $conversacion->mensajes()
            ->whereIn('rol', ['cliente', 'asistente'])
            ->latest('id')
            ->limit($limite)
            ->get()
            ->reverse()
            ->map(fn (AiMessage $m): array => [
                'role' => $m->rol === 'asistente' ? 'assistant' : 'user',
                'content' => (string) $m->cuerpo,
            ])
            ->values()
            ->all();
    }

    /** La conversación de la sesión, sin crearla. */
    private function conversacionActual(Request $request): ?AiConversation
    {
        $token = (string) $request->session()->get('asesor_chat_token', '');

        return $token === '' ? null : AiConversation::query()->where('sesion_token', $token)->first();
    }

    /** Polling: mensajes nuevos (respuestas del vendedor o del asistente) + el modo. */
    public function mensajes(Request $request): JsonResponse
    {
        $conversacion = $this->conversacionActual($request);
        if ($conversacion === null) {
            return response()->json(['mensajes' => [], 'modo' => 'ia']);
        }

        $after = (int) $request->query('after', 0);
        $nuevos = $conversacion->mensajes()->where('id', '>', $after)->get()->map(fn (AiMessage $m): array => [
            'id' => $m->id,
            'rol' => $m->rol,
            'texto' => $m->cuerpo,
            'productos' => $m->productos ?? [],
            'hora' => $this->hora($m),
        ]);

        return response()->json(['mensajes' => $nuevos, 'modo' => $conversacion->modo]);
    }

    /**
     * El cliente agrega al carrito una pieza que le mostró el asistente. Reusa el
     * carrito del sitio (misma lógica que las páginas de productos): agrega por
     * código; precio y stock se resuelven en el carrito, con su cuenta.
     */
    public function agregarCarrito(Request $request, Carrito $carrito): JsonResponse
    {
        $data = $request->validate([
            'codigo' => ['required', 'string', 'max:120'],
            'cantidad' => ['nullable', 'integer', 'between:1,999'],
        ]);

        $carrito->agregar(trim($data['codigo']), (int) ($data['cantidad'] ?? 1));

        return response()->json(['ok' => true, 'cantidad' => $carrito->cantidadTotal()]);
    }

    /** Hora local (Argentina) de un mensaje, para mostrar en el chat estilo WhatsApp. */
    private function hora(AiMessage $mensaje): string
    {
        return $mensaje->created_at
            ->timezone('America/Argentina/Buenos_Aires')
            ->format('H:i');
    }

    /**
     * Solo lo que el chat muestra del producto: código, nombre, marca, imagen.
     * Nunca precio ni stock.
     *
     * @param  list<array<string,mixed>>  $productos
     * @return list<array<string,string>>
     */
    private function fichas(array $productos): array
    {
        return collect($productos)
            ->take(6)
            ->map(fn (array $p): array => [
                'codigo' => (string) ($p['codigo'] ?? ''),
                'nombre' => (string) ($p['nombre'] ?? $p['descripcion'] ?? ''),
                'marca' => (string) ($p['marca'] ?? ''),
                'imagen' => (string) ($p['imagen'] ?? ''),
            ])
            ->values()
            ->all();
    }
}
