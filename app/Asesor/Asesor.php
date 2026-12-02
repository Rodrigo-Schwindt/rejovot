<?php

namespace App\Asesor;

use App\Models\AiConfig;
use App\Models\AiProfile;
use App\Services\Catalogo\CatalogoLocal;

/**
 * Motor del Asesor IA, nativo en el sitio.
 *
 * Flujo: busca la pieza en el catálogo local (la MISMA búsqueda que usa la web,
 * sobre el catálogo que ya sincroniza Odoo), arma el bloque DATOS solo con lo
 * que la IA puede ver (código, nombre, marca, OEM — nunca precio ni stock) y le
 * pide la respuesta al modelo. Precio y stock los deriva a un vendedor.
 */
class Asesor
{
    public function __construct(
        private readonly CatalogoLocal $catalogo,
        private readonly Anthropic $ia,
    ) {}

    /**
     * @return array{texto:string, productos:list<array<string,mixed>>, confianza?:float}
     */
    public function responder(string $mensaje, bool $ignorarHorario = false, ?string $consulta = null, array $historial = []): array
    {
        if (! $ignorarHorario && ! AiConfig::actual()->disponibleAhora()) {
            return $this->conVendedor('Ahora mismo no estoy respondiendo por acá.');
        }

        // `$consulta` separa QUÉ se busca en el catálogo de QUÉ ve el modelo: con una
        // foto buscamos por el código leído, pero el modelo recibe todo el contexto.
        $clave = $consulta ?? $mensaje;
        $max = (int) config('asesor.max_productos', 8);
        $productos = $this->catalogo->productos(['q' => $this->terminosBusqueda($clave)], $max);

        // Memoria de la conversación: si es un mensaje de texto (no un código leído de
        // una foto) y en la charla ya se identificó el vehículo, buscamos la pieza PARA
        // ese vehículo, así no mostramos piezas de otros autos.
        if ($consulta === null) {
            $productos = $this->conVehiculoRecordado($clave, $historial, $productos, $max);
        }

        $confianza = $this->confianza($clave, $productos);

        try {
            $texto = $this->limpiar(
                $this->ia->responder(
                    $this->sistema(),
                    $this->bloqueDatos($productos, $confianza),
                    trim($mensaje),
                    'texto',
                    $historial,
                ),
            );
        } catch (\Throwable $e) {
            report($e);

            return $this->conVendedor('Tuve un problema técnico para contestarte recién.');
        }

        return ['texto' => $texto, 'productos' => $productos, 'confianza' => $confianza];
    }

    /**
     * Nunca dejar al cliente sin salida: un texto de ayuda + el WhatsApp de ventas.
     * Se usa cuando no hay disponibilidad, cuando la IA falla o cuando no se puede
     * leer la foto. La conversación sigue abierta: puede escribir el código igual.
     *
     * @return array{texto:string, productos:list<array<string,mixed>>, confianza:float}
     */
    private function conVendedor(string $texto): array
    {
        $wsp = preg_replace('/\D/', '', (string) config('asesor.ventas_whatsapp'));

        return [
            'texto' => trim($texto).' Si querés, un vendedor de Rejovot te atiende directo por WhatsApp: https://wa.me/'.$wsp,
            'productos' => [],
            'confianza' => 0.0,
        ];
    }

    /** El prompt del sistema: el prompt efectivo + el estilo de atención activo (si hay). */
    private function sistema(): string
    {
        $system = AiConfig::actual()->promptEfectivo();

        if (($estilo = AiProfile::activo()) !== null) {
            $system .= "\n\nESTILO DE ATENCIÓN (cómo sonar; no cambia las reglas de arriba):\n".$estilo->instruccion;
        }

        return $system;
    }

    /**
     * Solo la búsqueda en el catálogo, sin llamar al modelo (para "Revisar búsqueda"
     * en el admin): muestra los términos realmente usados y qué productos coinciden.
     *
     * @return array{terminos:string, productos:list<array<string,mixed>>, confianza:float}
     */
    public function buscar(string $mensaje, int $limite = 12): array
    {
        $terminos = $this->terminosBusqueda($mensaje);
        $productos = $this->catalogo->productos(['q' => $terminos], $limite);

        return [
            'terminos' => $terminos,
            'productos' => $productos,
            'confianza' => $this->confianza($mensaje, $productos),
        ];
    }

    /**
     * Confianza de la respuesta (0 a 1): alta si el cliente dio un código que
     * coincide exacto, media por OEM, baja si solo coincide la descripción.
     *
     * @param  list<array<string,mixed>>  $productos
     */
    private function confianza(string $mensaje, array $productos): float
    {
        if ($productos === []) {
            return 0.0;
        }

        $q = mb_strtolower($mensaje);
        $qNorm = (string) preg_replace('/[^a-z0-9]/', '', $q);

        foreach ($productos as $p) {
            $codigo = mb_strtolower((string) ($p['codigo'] ?? ''));
            if ($codigo !== '' && str_contains($q, $codigo)) {
                return 0.95;
            }
            $codNorm = (string) preg_replace('/[^a-z0-9]/', '', $codigo);
            if (mb_strlen($codNorm) >= 5 && str_contains($qNorm, $codNorm)) {
                return 0.90;
            }
            $oem = trim(mb_strtolower((string) ($p['oem'] ?? '')));
            if ($oem !== '' && mb_strlen($oem) >= 4 && str_contains($q, $oem)) {
                return 0.80;
            }
        }

        // Coincidencia solo por descripción: no alcanza para confirmar.
        return 0.45;
    }

    /**
     * El cliente mandó una foto de la pieza. La IA la lee (código, etiqueta, tipo
     * de pieza, vehículo) y con eso busca en el catálogo y responde. Si no se
     * puede leer o la IA falla, deriva a un vendedor sin cortar la conversación.
     *
     * @return array{texto:string, productos:list<array<string,mixed>>, confianza?:float, vehiculo?:string}
     */
    public function responderFoto(string $base64, string $mediaType, string $caption = '', array $historial = []): array
    {
        if (! AiConfig::actual()->disponibleAhora()) {
            return $this->conVendedor('Ahora mismo no estoy respondiendo por acá.');
        }

        $instruccion = <<<'TXT'
        Sos un experto en autopartes de Rejovot. La imagen puede ser: la pieza, su caja o etiqueta; una captura del catálogo o de la web de Rejovot; o el VEHÍCULO entero (un auto), cuando el cliente todavía no desmontó la pieza.
        Devolvé EXACTAMENTE estas CINCO líneas, una por una, y nada más. Dejá vacío lo que no puedas leer; no inventes:
        CODIGO: <todos los códigos, números de parte o referencias que leas, tal cual con sus puntos y guiones; si hay varios, separados por coma>
        TIPO: <qué pieza es, en pocas palabras, para describírsela al cliente: tecla de balizas, filtro de aceite, conmutador de luces, etc. Si la foto es del auto entero y no de una pieza, dejá esto vacío.>
        BUSCAR: <1 o 2 palabras: el sustantivo principal de la pieza como lo nombraría un catálogo de repuestos argentino, para buscarla. El término más común, no sinónimos raros: baliza, filtro, pastilla, bomba, farol, tecla, cerradura, etc. Si la foto es del auto entero, dejá esto vacío.>
        MARCA: <la marca de la pieza, si se ve>
        VEHICULO: <marca y modelo del vehículo, y el año si figura. Si la foto es de un auto, identificá SIEMPRE marca y modelo (por ejemplo: Volkswagen Gol Trend, Chevrolet Corsa, Ford Ka). Si una etiqueta o el catálogo mencionan el vehículo, ponelo acá.>
        Si la imagen no tiene absolutamente nada que ver con autos ni autopartes (una persona, un paisaje, un documento ajeno), devolvé solo: NO_SIRVE
        TXT;

        try {
            $lectura = trim($this->ia->leerFoto($base64, $mediaType, $instruccion));
        } catch (\Throwable $e) {
            report($e);

            return $this->conVendedor('No pude procesar la foto en este momento. Escribime el código de la pieza o qué repuesto buscás y te ayudo igual.');
        }

        if ($lectura === '' || str_contains(mb_strtoupper($lectura), 'NO_SIRVE')) {
            return $this->conVendedor('No llego a identificar la pieza en esa foto. Decime una sola cosa para encontrarla: ¿qué repuesto es y para qué vehículo (marca, modelo y año)? Si tenés el código a mano, con eso la ubico al toque.');
        }

        $f = $this->interpretarFoto($lectura);

        // El contexto completo que ve el modelo (lo que "dijo" la foto + lo que escribió el cliente).
        $contexto = trim(implode(' ', array_filter([
            $f['codigos'] !== [] ? 'Código '.implode(' / ', $f['codigos']).'.' : '',
            $f['tipo'],
            $f['marca'],
            $f['vehiculo'] !== '' ? 'para '.$f['vehiculo'] : '',
            $caption,
        ])));

        // Búsqueda estructurada primero (regla del proyecto): el código que exista en
        // el catálogo manda y da confianza alta; si no, la descripción (tipo + marca).
        $codigoEnCatalogo = null;
        foreach ($f['codigos'] as $c) {
            if ($this->catalogo->productos(['codigo' => $c], 1) !== []) {
                $codigoEnCatalogo = $c;
                break;
            }
        }

        // Para buscar usamos el sustantivo genérico (BUSCAR) y así no fallar por
        // vocabulario (la foto dice "pulsador" y el catálogo lo llama "tecla");
        // si no vino, caemos al tipo + marca.
        $descripcion = $f['buscar'] !== '' ? $f['buscar'] : trim($f['tipo'].' '.$f['marca']);

        if ($codigoEnCatalogo !== null) {
            $res = $this->responder($contexto !== '' ? $contexto : $codigoEnCatalogo, consulta: $codigoEnCatalogo, historial: $historial);
        } elseif ($descripcion !== '') {
            $res = $this->responder($contexto !== '' ? $contexto : $descripcion, consulta: $descripcion, historial: $historial);
        } elseif ($f['codigos'] !== []) {
            // Leyó un código que no está en el catálogo: que la IA lo presente y pida confirmar.
            $res = $this->responder($contexto, consulta: $f['codigos'][0], historial: $historial);
        } elseif ($f['vehiculo'] !== '') {
            // Foto del auto entero (sin pieza a la vista): nombramos el vehículo y pedimos
            // la pieza. Queda registrado para que el próximo mensaje busque PARA este auto.
            $res = [
                'texto' => 'Veo que es un '.$f['vehiculo'].'. Decime qué pieza necesitás (por ejemplo: filtro de aceite, correa, pastillas, amortiguador) y, si tenés el código, mejor; te la busco para tu '.$f['vehiculo'].'.',
                'productos' => [],
                'confianza' => 0.0,
            ];
        } else {
            // Leyó algo pero nada buscable: una sola pregunta.
            $res = $this->conVendedor('Casi la tengo. Decime qué pieza es (por ejemplo: filtro de aceite, correa, pastillas) y, si podés, el código, y te la busco.');
        }

        // Dejamos registrado el vehículo que leyó la foto, para que los próximos
        // mensajes de la charla busquen la pieza PARA ese vehículo.
        if ($f['vehiculo'] !== '') {
            $res['vehiculo'] = $f['vehiculo'];
        }

        return $res;
    }

    /**
     * Parte la lectura estructurada de la foto (CODIGO/TIPO/MARCA/VEHICULO) en campos.
     *
     * @return array{codigos:list<string>, tipo:string, buscar:string, marca:string, vehiculo:string}
     */
    private function interpretarFoto(string $lectura): array
    {
        $campos = ['codigo' => '', 'tipo' => '', 'buscar' => '', 'marca' => '', 'vehiculo' => ''];

        foreach (preg_split('/\r?\n/', $lectura) ?: [] as $linea) {
            if (preg_match('/^\s*(CODIGO|TIPO|BUSCAR|MARCA|VEHICULO)\s*:\s*(.*)$/i', trim($linea), $m) === 1) {
                $campos[mb_strtolower($m[1])] = trim($m[2]);
            }
        }

        $codigos = array_values(array_filter(
            array_map('trim', preg_split('/[,;]+/', $campos['codigo']) ?: []),
            fn (string $c): bool => $c !== '' && mb_strtoupper($c) !== 'NO_SIRVE',
        ));

        return ['codigos' => $codigos, 'tipo' => $campos['tipo'], 'buscar' => $campos['buscar'], 'marca' => $campos['marca'], 'vehiculo' => $campos['vehiculo']];
    }

    /**
     * Solo lo que la IA puede usar: código, nombre, marca y OEM. Nunca precio,
     * costo ni stock (eso lo confirma un vendedor).
     *
     * @param  list<array<string,mixed>>  $productos
     */
    private function bloqueDatos(array $productos, float $confianza = 1.0): string
    {
        if ($productos === []) {
            return "## DATOS DEL CATÁLOGO\nEsta búsqueda no trajo coincidencias. OJO: es solo una búsqueda filtrada, NO el catálogo completo. NUNCA digas que la pieza no existe ni que Rejovot no la tiene. Nombrá la pieza que describió el cliente y pedí UN solo dato para encontrarla: el vehículo (marca, modelo y año) o el código. Si no alcanza, derivá a un vendedor.";
        }

        $lineas = array_map(function (array $p): string {
            $codigo = (string) ($p['codigo'] ?? '');
            $nombre = (string) ($p['nombre'] ?? $p['descripcion'] ?? '');
            $marca = trim((string) ($p['marca'] ?? ''));
            $oem = trim((string) ($p['oem'] ?? ''));
            $linea = "- {$codigo}: {$nombre}";
            if ($marca !== '') {
                $linea .= " (marca {$marca})";
            }
            if ($oem !== '') {
                $linea .= " [OEM: {$oem}]";
            }

            return $linea;
        }, $productos);

        $alerta = $confianza < AiConfig::actual()->confianzaMinima()
            ? "\n\nATENCIÓN (confianza baja): estas coincidencias son por descripción, no por un código exacto, y puede que ninguna sea la correcta. NO afirmes que una pieza sirve NI la presentes como 'la más cercana' si no encaja claro. NUNCA digas que la pieza no está en el catálogo (solo ves una búsqueda filtrada, no todo el stock). Decí qué pieza parece ser y pedí UNA sola cosa para acertar: el vehículo (marca, modelo y año) o el código. Si entre las candidatas hay alguna del vehículo que mencionó el cliente, ofrecé esa primero. Mostrá como máximo 3. Si no alcanza, derivá a un vendedor."
            : '';

        return "## DATOS DEL CATÁLOGO (lo único real; nunca inventes nada fuera de acá)\n".implode("\n", $lineas).$alerta;
    }

    /**
     * Si en la conversación ya se identificó el vehículo (por ejemplo, de una foto),
     * busca la pieza PARA ese vehículo: primero pieza + modelo completo, después
     * pieza + modelo principal, y si nada coincide deja la búsqueda original. Así
     * "filtro de aceite" después de una foto de un Gol Trend trae filtros del Gol,
     * no de cualquier auto.
     *
     * @param  list<array{role:string, content:string}>  $historial
     * @param  list<array<string,mixed>>  $base
     * @return list<array<string,mixed>>
     */
    private function conVehiculoRecordado(string $clave, array $historial, array $base, int $max): array
    {
        $modelo = $this->tokensVehiculo($this->vehiculoDeHistorial($historial));
        $parte = $this->terminosBusqueda($clave);

        // Sin vehículo recordado, sin pieza, o si la pieza ya nombra al vehículo: la base sirve.
        if ($modelo === [] || $parte === '' || str_contains(mb_strtolower($clave), $modelo[0])) {
            return $base;
        }

        $intentos = [trim($parte.' '.implode(' ', $modelo))];
        if (count($modelo) > 1) {
            $intentos[] = trim($parte.' '.$modelo[0]);
        }

        foreach ($intentos as $q) {
            $productos = $this->catalogo->productos(['q' => $q], $max);
            if ($productos !== []) {
                return $productos;
            }
        }

        return $base;
    }

    /**
     * El vehículo que quedó registrado en la conversación. Lo marca el chat al leer
     * una foto, como "[Foto] <vehículo>" en el mensaje del cliente.
     *
     * @param  list<array{role:string, content:string}>  $historial
     */
    private function vehiculoDeHistorial(array $historial): string
    {
        foreach (array_reverse($historial) as $turno) {
            if (preg_match('/^\[Foto\]\s+(.+)$/i', trim((string) ($turno['content'] ?? '')), $m) === 1) {
                return trim($m[1]);
            }
        }

        return '';
    }

    /**
     * Palabras buscables del vehículo: saca la marca y los años, deja modelo y
     * versión (de "Volkswagen Gol Trend" deja ["gol", "trend"]).
     *
     * @return list<string>
     */
    private function tokensVehiculo(string $vehiculo): array
    {
        $marcas = [
            'volkswagen', 'vw', 'chevrolet', 'chevy', 'gm', 'ford', 'fiat', 'renault', 'peugeot',
            'citroen', 'toyota', 'honda', 'nissan', 'hyundai', 'kia', 'suzuki', 'jeep', 'ram',
            'mercedes', 'benz', 'bmw', 'audi', 'volvo', 'iveco', 'para', 'de', 'del',
        ];

        $palabras = preg_split('/\s+/', mb_strtolower(trim($vehiculo))) ?: [];

        return array_values(array_filter(
            $palabras,
            fn (string $p): bool => $p !== '' && ! in_array($p, $marcas, true) && preg_match('/^(19|20)\d{2}$/', $p) !== 1,
        ));
    }

    /**
     * Saca de la consulta las palabras que no sirven para buscar (cortesía,
     * conectores, años — el catálogo de Odoo no tiene años) y deja los términos
     * de la pieza. La búsqueda del sitio exige que todas las palabras coincidan.
     */
    private function terminosBusqueda(string $mensaje): string
    {
        $stop = [
            'busco', 'buscar', 'necesito', 'necesitaria', 'quiero', 'quisiera', 'tengo', 'hola', 'buenas',
            'para', 'un', 'una', 'unos', 'unas', 'de', 'del', 'la', 'el', 'los', 'las', 'mi', 'me', 'y',
            'o', 'con', 'por', 'que', 'al', 'en', 'es', 'ano', 'anos', 'año', 'años', 'modelo', 'version',
            'motor', 'seria', 'sobre', 'algun', 'alguna', 'tendras', 'tenes', 'hay',
        ];

        $palabras = preg_split('/\s+/', mb_strtolower(trim($mensaje))) ?: [];
        $palabras = array_filter(
            $palabras,
            fn (string $p): bool => $p !== '' && ! in_array($p, $stop, true) && preg_match('/^(19|20)\d{2}$/', $p) !== 1,
        );

        $limpio = trim(implode(' ', $palabras));

        return $limpio !== '' ? $limpio : trim($mensaje);
    }

    /** Deja la respuesta en texto plano: saca el markdown (negritas, itálicas, código, títulos). */
    private function limpiar(string $texto): string
    {
        $reglas = [
            '/\*\*(.+?)\*\*/s' => '$1',
            '/__(.+?)__/s' => '$1',
            '/(?<![\w*])\*(?!\s)(.+?)(?<!\s)\*(?![\w*])/s' => '$1',
            '/`([^`]+)`/' => '$1',
            '/^\s{0,3}#{1,6}\s+/m' => '',
        ];

        return trim((string) preg_replace(array_keys($reglas), array_values($reglas), $texto));
    }
}
