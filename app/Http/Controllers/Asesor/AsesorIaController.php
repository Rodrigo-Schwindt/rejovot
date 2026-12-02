<?php

namespace App\Http\Controllers\Asesor;

use App\Asesor\Asesor;
use App\Asesor\PromptImprover;
use App\Http\Controllers\Controller;
use App\Models\AiConfig;
use App\Models\AiConversation;
use App\Models\AiFeedback;
use App\Models\AiMessage;
use App\Models\AiModelRoute;
use App\Models\AiProfile;
use App\Models\AiRule;
use App\Models\PromptVersion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Centro IA en el admin: configuración del asistente (modelo, API key, prompt, estado). */
class AsesorIaController extends Controller
{
    private const MODELOS = [
        'claude-opus-5-5' => 'Claude Opus 5.5 — máxima calidad',
        'claude-sonnet-5-5' => 'Claude Sonnet 5.5 — equilibrado',
        'claude-haiku-5-5' => 'Claude Haiku 5.5 — rápido y económico',
    ];

    public function index()
    {
        $config = AiConfig::actual();

        return view('livewire.asesor-ia.index', [
            'config' => $config,
            'modelos' => self::MODELOS,
            'tieneKey' => filled($config->apiKeyEfectiva()),
        ]);
    }

    public function save(Request $request)
    {
        $data = $request->validate([
            'modelo' => ['required', 'string', 'max:100'],
            'prompt_sistema' => ['required', 'string', 'max:20000'],
            'api_key' => ['nullable', 'string', 'max:255'],
            'confianza_minima' => ['nullable', 'numeric', 'between:0,1'],
        ]);

        $config = AiConfig::actual();
        $promptAnterior = (string) $config->promptEfectivo();
        $config->modelo = $data['modelo'];
        $config->prompt_sistema = $data['prompt_sistema'];
        $config->activa = $request->boolean('activa');
        $config->confianza_minima = (float) ($data['confianza_minima'] ?? 0.85);

        // La API key solo se cambia si escribieron una nueva (nunca se muestra en el form).
        if (filled($data['api_key'] ?? null)) {
            $config->api_key = trim((string) $data['api_key']);
        }

        $dias = [];
        foreach (array_keys(AiConfig::DIAS) as $n) {
            $dias[$n] = [
                'activo' => $request->boolean("horario.$n.activo"),
                'desde' => substr((string) $request->input("horario.$n.desde", '08:00'), 0, 5) ?: '08:00',
                'hasta' => substr((string) $request->input("horario.$n.hasta", '18:00'), 0, 5) ?: '18:00',
            ];
        }
        $config->horarios = ['usar' => $request->boolean('usar_horarios'), 'dias' => $dias];

        $config->save();

        // Si cambió el prompt, queda registrado en el historial de versiones.
        if (trim($data['prompt_sistema']) !== trim($promptAnterior)) {
            $this->registrarVersion($data['prompt_sistema'], 'Edición manual');
        }

        return back()->with('success', 'Configuración del Asesor IA guardada.');
    }

    public function aprendizaje()
    {
        $feedback = AiFeedback::query()
            ->with('mensaje')
            ->latest('id')->limit(50)->get()
            ->map(fn (AiFeedback $f): array => [
                'id' => $f->id,
                'rating' => $f->rating,
                'esperada' => $f->esperada,
                'aprobado' => $f->aprobado,
                'cuando' => $f->created_at?->diffForHumans(),
                'pregunta' => $this->preguntaDe($f->mensaje),
                'respuesta' => $f->mensaje?->cuerpo,
            ]);

        return view('livewire.asesor-ia.aprendizaje', [
            'feedback' => $feedback,
            'aprobadas' => $feedback->where('aprobado', true)->count(),
            'pendientes' => $feedback->where('aprobado', false)->where('rating', '!=', 'up')->count(),
            'borrador' => AiConfig::actual()->prompt_borrador,
        ]);
    }

    public function aprobar(AiFeedback $feedback)
    {
        $feedback->update(['aprobado' => ! $feedback->aprobado]);

        return back()->with('success', $feedback->aprobado ? 'Corrección aprobada como ejemplo.' : 'Corrección retirada.');
    }

    public function mejorarPrompt(PromptImprover $improver)
    {
        $correcciones = AiFeedback::query()
            ->where('aprobado', true)->whereNotNull('esperada')
            ->with('mensaje')->latest('id')->limit(20)->get()
            ->map(fn (AiFeedback $f): array => [
                'pregunta' => (string) $this->preguntaDe($f->mensaje),
                'esperada' => (string) $f->esperada,
            ])
            ->filter(fn (array $c): bool => $c['pregunta'] !== '' && $c['esperada'] !== '')
            ->values()->all();

        if ($correcciones === []) {
            return back()->with('error', 'No hay correcciones aprobadas con respuesta esperada. Aprobá alguna en la lista primero.');
        }

        $config = AiConfig::actual();
        $config->prompt_borrador = $improver->mejorar($config->promptEfectivo(), $correcciones);
        $config->save();

        return back()->with('success', 'Borrador generado con lo aprendido. Revisalo abajo y aplicalo si está bien.');
    }

    public function aplicarBorrador(Request $request)
    {
        $config = AiConfig::actual();

        if ($request->input('accion') === 'aplicar' && filled($config->prompt_borrador)) {
            $config->prompt_sistema = $config->prompt_borrador;
            $config->prompt_borrador = null;
            $config->save();
            $this->registrarVersion((string) $config->prompt_sistema, 'Mejora con lo aprendido');

            return back()->with('success', 'Prompt actualizado con lo aprendido.');
        }

        $config->prompt_borrador = null;
        $config->save();

        return back()->with('success', 'Borrador descartado.');
    }

    /** Historial de versiones del prompt: ver cuáles hubo y volver a una anterior. */
    public function versiones()
    {
        $activo = (string) AiConfig::actual()->promptEfectivo();

        // La primera vez, deja registrado el prompt que está en uso para que haya historial.
        if (PromptVersion::query()->doesntExist() && trim($activo) !== '') {
            PromptVersion::create(['contenido' => $activo, 'nota' => 'Versión en uso']);
        }

        return view('livewire.asesor-ia.versiones', [
            'activo' => $activo,
            'versiones' => PromptVersion::query()->latest('id')->limit(50)->get(),
        ]);
    }

    public function restaurar(PromptVersion $version)
    {
        $config = AiConfig::actual();
        $config->prompt_sistema = $version->contenido;
        $config->save();
        $this->registrarVersion((string) $version->contenido, 'Restauración de una versión anterior');

        return redirect()->route('admin.asesor.versiones')->with('success', 'Prompt restaurado. La IA ya usa esa versión.');
    }

    /** Guarda una versión del prompt en el historial (sin duplicar la última). */
    private function registrarVersion(string $contenido, string $nota): void
    {
        $ultima = PromptVersion::query()->latest('id')->first();
        if ($ultima !== null && trim((string) $ultima->contenido) === trim($contenido)) {
            return;
        }

        PromptVersion::create(['contenido' => $contenido, 'nota' => $nota]);
    }

    /** Probar respuestas: el admin le pregunta al asistente como si fuera un cliente. */
    public function probar()
    {
        return view('livewire.asesor-ia.probar');
    }

    /** Corre el motor con la consulta de prueba y devuelve respuesta, confianza y fichas. */
    public function probarResponder(Request $request, Asesor $asesor): JsonResponse
    {
        $data = $request->validate(['mensaje' => ['required', 'string', 'max:2000']]);

        // ignorarHorario: el admin prueba a cualquier hora, aunque el asistente esté fuera de horario.
        $resultado = $asesor->responder(trim($data['mensaje']), ignorarHorario: true);
        $config = AiConfig::actual();
        $confianza = $resultado['confianza'] ?? null;

        return response()->json([
            'texto' => $resultado['texto'],
            'productos' => $this->fichasProbar($resultado['productos']),
            'confianza' => $confianza,
            'umbral' => $config->confianzaMinima(),
            'confirma' => $confianza !== null && $confianza >= $config->confianzaMinima(),
        ]);
    }

    /** Direccionamiento de modelos: qué modelo usa cada tarea del asistente. */
    public function direccionamiento()
    {
        return view('livewire.asesor-ia.modelos', [
            'rutas' => AiModelRoute::query()->get()->keyBy('tarea'),
            'tareas' => AiModelRoute::TAREAS,
            'modelos' => self::MODELOS,
            'modeloDefecto' => AiConfig::actual()->modeloEfectivo(),
        ]);
    }

    public function guardarDireccionamiento(Request $request)
    {
        $request->validate([
            'modelo' => ['array'],
            'modelo.*' => ['nullable', 'string', 'max:100'],
        ]);

        foreach (array_keys(AiModelRoute::TAREAS) as $tarea) {
            $elegido = $request->input("modelo.$tarea");
            AiModelRoute::query()->updateOrCreate(
                ['tarea' => $tarea],
                ['modelo' => filled($elegido) ? $elegido : null],
            );
        }

        return back()->with('success', 'Direccionamiento de modelos guardado.');
    }

    /** Estilos de atención: tonos con nombre; el activo se suma al prompt. */
    public function estilos()
    {
        return view('livewire.asesor-ia.estilos', [
            'estilos' => AiProfile::query()->orderBy('id')->get(),
            'hayActivo' => AiProfile::query()->where('activo', true)->exists(),
        ]);
    }

    public function estiloCrear(Request $request)
    {
        AiProfile::create($this->validarEstilo($request));

        return back()->with('success', 'Estilo creado.');
    }

    public function estiloActualizar(Request $request, AiProfile $estilo)
    {
        $estilo->update($this->validarEstilo($request));

        return back()->with('success', 'Estilo actualizado.');
    }

    public function estiloActivar(AiProfile $estilo)
    {
        AiProfile::query()->update(['activo' => false]);
        $estilo->update(['activo' => true]);

        return back()->with('success', 'Estilo activado: el asistente ya lo usa.');
    }

    public function estiloDesactivar()
    {
        AiProfile::query()->update(['activo' => false]);

        return back()->with('success', 'Estilos apagados: el asistente responde solo con el prompt.');
    }

    public function estiloEliminar(AiProfile $estilo)
    {
        $estilo->delete();

        return back()->with('success', 'Estilo eliminado.');
    }

    /**
     * @return array{nombre:string, instruccion:string}
     */
    private function validarEstilo(Request $request): array
    {
        return $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'instruccion' => ['required', 'string', 'max:2000'],
        ]);
    }

    /** Reglas de derivación: cuándo el asistente manda la conversación a un vendedor. */
    public function reglas()
    {
        return view('livewire.asesor-ia.reglas', [
            'reglas' => AiRule::query()->orderBy('orden')->orderBy('id')->get(),
        ]);
    }

    public function reglaCrear(Request $request)
    {
        $data = $this->validarRegla($request);
        $data['orden'] = (int) (AiRule::max('orden') ?? 0) + 1;
        AiRule::create($data);

        return back()->with('success', 'Regla creada.');
    }

    public function reglaActualizar(Request $request, AiRule $regla)
    {
        $regla->update($this->validarRegla($request));

        return back()->with('success', 'Regla actualizada.');
    }

    public function reglaEliminar(AiRule $regla)
    {
        $regla->delete();

        return back()->with('success', 'Regla eliminada.');
    }

    /**
     * @return array{nombre:string, palabras:string, mensaje:?string, activa:bool}
     */
    private function validarRegla(Request $request): array
    {
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'palabras' => ['required', 'string', 'max:2000'],
            'mensaje' => ['nullable', 'string', 'max:500'],
        ]);

        return [
            'nombre' => $data['nombre'],
            'palabras' => $data['palabras'],
            'mensaje' => filled($data['mensaje'] ?? null) ? trim((string) $data['mensaje']) : null,
            'activa' => $request->boolean('activa'),
        ];
    }

    /** Analítica del asistente: volumen, derivaciones, confianza, feedback y huecos de conocimiento. */
    public function analitica()
    {
        $umbral = AiConfig::actual()->confianzaMinima();
        $tz = 'America/Argentina/Buenos_Aires';

        $conversaciones = AiConversation::count();
        $esperando = AiConversation::where('modo', 'pendiente')->count();
        $atendidasHumano = AiMessage::where('rol', 'operador')->distinct('ai_conversation_id')->count('ai_conversation_id');

        $consultas = AiMessage::where('rol', 'cliente')->count();
        $respuestas = AiMessage::where('rol', 'asistente')->count();

        $conConfianza = AiMessage::where('rol', 'asistente')->whereNotNull('confianza');
        $totalConf = (clone $conConfianza)->count();
        $altas = (clone $conConfianza)->where('confianza', '>=', $umbral)->count();

        // Actividad: conversaciones por día, últimos 14 días (hora Argentina).
        $porDia = AiConversation::where('created_at', '>=', now()->subDays(13)->startOfDay())
            ->get(['created_at'])
            ->groupBy(fn (AiConversation $c): string => $c->created_at->timezone($tz)->format('Y-m-d'))
            ->map->count();

        $serie = collect(range(13, 0))->map(function (int $i) use ($porDia, $tz): array {
            $dia = now()->timezone($tz)->subDays($i);

            return ['dia' => $dia->format('d/m'), 'n' => (int) ($porDia[$dia->format('Y-m-d')] ?? 0)];
        });

        // Huecos de conocimiento: lo que los clientes marcaron con 👎 (con la pregunta y lo esperado).
        $huecos = AiFeedback::where('rating', 'down')->with('mensaje')->latest('id')->limit(15)->get()
            ->map(fn (AiFeedback $f): array => [
                'pregunta' => $this->preguntaDe($f->mensaje),
                'respuesta' => $f->mensaje?->cuerpo,
                'esperada' => $f->esperada,
                'cuando' => $f->created_at?->diffForHumans(),
                'aprobado' => $f->aprobado,
            ]);

        return view('livewire.asesor-ia.analitica', [
            'metricas' => [
                'conversaciones' => $conversaciones,
                'consultas' => $consultas,
                'respuestas' => $respuestas,
                'esperando' => $esperando,
                'atendidasHumano' => $atendidasHumano,
                'tasaDerivacion' => $conversaciones > 0 ? round($atendidasHumano / $conversaciones * 100) : 0,
            ],
            'confianza' => [
                'media' => round((float) (clone $conConfianza)->avg('confianza') * 100),
                'altas' => $altas,
                'bajas' => $totalConf - $altas,
                'total' => $totalConf,
                'umbral' => (int) round($umbral * 100),
                'pctAltas' => $totalConf > 0 ? round($altas / $totalConf * 100) : 0,
            ],
            'feedback' => [
                'up' => AiFeedback::where('rating', 'up')->count(),
                'down' => AiFeedback::where('rating', 'down')->count(),
            ],
            'serie' => $serie,
            'maxSerie' => max(1, (int) $serie->max('n')),
            'huecos' => $huecos,
        ]);
    }

    /** Revisar búsqueda: ver qué devuelve el catálogo para una consulta, sin llamar al modelo. */
    public function revisar()
    {
        return view('livewire.asesor-ia.busqueda');
    }

    /** Corre solo la búsqueda del catálogo y devuelve los términos usados y las coincidencias. */
    public function revisarBuscar(Request $request, Asesor $asesor): JsonResponse
    {
        $data = $request->validate(['mensaje' => ['required', 'string', 'max:2000']]);

        $resultado = $asesor->buscar(trim($data['mensaje']), 12);
        $config = AiConfig::actual();

        return response()->json([
            'terminos' => $resultado['terminos'],
            'productos' => $this->fichasProbar($resultado['productos']),
            'confianza' => $resultado['confianza'],
            'umbral' => $config->confianzaMinima(),
        ]);
    }

    /**
     * Lo que el playground muestra de cada producto encontrado (incluye OEM para el admin).
     *
     * @param  list<array<string,mixed>>  $productos
     * @return list<array<string,string>>
     */
    private function fichasProbar(array $productos): array
    {
        return collect($productos)->map(fn (array $p): array => [
            'codigo' => (string) ($p['codigo'] ?? ''),
            'nombre' => (string) ($p['nombre'] ?? $p['descripcion'] ?? ''),
            'marca' => (string) ($p['marca'] ?? ''),
            'oem' => (string) ($p['oem'] ?? ''),
            'imagen' => (string) ($p['imagen'] ?? ''),
        ])->values()->all();
    }

    /** La consulta del cliente que originó la respuesta del asistente. */
    private function preguntaDe(?AiMessage $asistente): ?string
    {
        if ($asistente === null) {
            return null;
        }

        return AiMessage::query()
            ->where('ai_conversation_id', $asistente->ai_conversation_id)
            ->where('id', '<', $asistente->id)
            ->where('rol', 'cliente')
            ->latest('id')
            ->value('cuerpo');
    }
}
