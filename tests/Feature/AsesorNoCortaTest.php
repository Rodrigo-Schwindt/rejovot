<?php

namespace Tests\Feature;

use App\Asesor\Anthropic;
use App\Asesor\Asesor;
use App\Models\AiConfig;
use App\Models\Product;
use App\Services\Catalogo\CatalogoLocal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

/**
 * El asistente nunca debe dejar al cliente sin salida: si la IA falla o no se
 * puede leer la foto, deriva a un vendedor en vez de lanzar un 500.
 */
class AsesorNoCortaTest extends TestCase
{
    use RefreshDatabase;

    private function disponible(): void
    {
        $c = AiConfig::actual();
        $c->activa = true;
        $c->horarios = ['usar' => false];
        $c->save();
        AiConfig::olvidar();
    }

    private function asesorCon(Anthropic $ia): Asesor
    {
        return new Asesor(app(CatalogoLocal::class), $ia);
    }

    /** Una IA de prueba que "lee" lo que se le indica y hace eco en texto. */
    private function iaQueLee(string $lectura): Anthropic
    {
        return new class($lectura) extends Anthropic
        {
            public function __construct(private string $lec) {}

            public function leerFoto(string $base64, string $mediaType, string $instruccion): string
            {
                return $this->lec;
            }

            public function responder(string $system, string $datos, string $mensaje, string $tarea = 'texto', array $historial = []): string
            {
                return 'Respuesta de prueba.';
            }
        };
    }

    private function producto(int $odooId, string $code, string $name): void
    {
        Product::forceCreate([
            'odoo_id' => $odooId,
            'odoo_tmpl_id' => $odooId,
            'code' => $code,
            'name' => $name,
            'active' => true,
            'published' => true,
            'oculto' => false,
        ]);
    }

    public function test_si_la_ia_falla_responde_con_vendedor_sin_excepcion(): void
    {
        $this->disponible();

        $iaRota = new class extends Anthropic
        {
            public function responder(string $system, string $datos, string $mensaje, string $tarea = 'texto', array $historial = []): string
            {
                throw new RuntimeException('API caída');
            }
        };

        $r = $this->asesorCon($iaRota)->responder('filtro de aceite corsa 1.4');

        $this->assertStringContainsString('wa.me/', $r['texto']);
        $this->assertSame([], $r['productos']);
    }

    public function test_foto_que_no_se_puede_leer_deriva_sin_cortar(): void
    {
        $this->disponible();

        $iaRota = new class extends Anthropic
        {
            public function leerFoto(string $base64, string $mediaType, string $instruccion): string
            {
                throw new RuntimeException('visión caída');
            }
        };

        $r = $this->asesorCon($iaRota)->responderFoto('data', 'image/jpeg');

        $this->assertStringContainsString('wa.me/', $r['texto']);
    }

    public function test_foto_no_identificada_sigue_la_conversacion(): void
    {
        $this->disponible();

        $iaNoSirve = new class extends Anthropic
        {
            public function leerFoto(string $base64, string $mediaType, string $instruccion): string
            {
                return 'NO_SIRVE';
            }
        };

        $r = $this->asesorCon($iaNoSirve)->responderFoto('data', 'image/jpeg');

        $this->assertStringContainsString('código', $r['texto']);
        $this->assertStringContainsString('wa.me/', $r['texto']);
    }

    public function test_foto_del_catalogo_con_codigo_lo_encuentra_con_confianza_alta(): void
    {
        $this->disponible();
        $this->producto(1001, 'WO130.0903', 'FILTRO ACEITE WEGA WO130');

        $lectura = "CODIGO: WO130.0903\nTIPO: filtro de aceite\nMARCA: Wega\nVEHICULO: Chevrolet Corsa 1.4";

        $r = $this->asesorCon($this->iaQueLee($lectura))->responderFoto('data', 'image/jpeg');

        $this->assertNotEmpty($r['productos']);
        $this->assertSame('WO130.0903', $r['productos'][0]['codigo']);
        $this->assertGreaterThanOrEqual(0.90, $r['confianza']);
    }

    public function test_foto_sin_codigo_legible_ofrece_candidata_por_descripcion(): void
    {
        $this->disponible();
        $this->producto(1002, 'FIL777', 'FILTRO ACEITE WEGA COMUN');

        // La foto no deja leer el código, pero sí el tipo y la marca.
        $lectura = "CODIGO:\nTIPO: filtro de aceite\nMARCA: Wega\nVEHICULO: Corsa";

        $r = $this->asesorCon($this->iaQueLee($lectura))->responderFoto('data', 'image/jpeg');

        $this->assertNotEmpty($r['productos']);
        $this->assertLessThan(0.85, $r['confianza']);
    }

    public function test_foto_la_encuentra_aunque_el_vocabulario_difiera(): void
    {
        $this->disponible();
        // El catálogo la llama "TECLA BALIZA"; la visión la ve como "pulsador de balizas".
        $this->producto(1003, '201.0050', 'ALFA TECLA BALIZA S/ALARMA CORSA 94/99 ILUMINADA NEGRO');

        // BUSCAR trae el sustantivo genérico "baliza" aunque TIPO diga "pulsador".
        $lectura = "CODIGO:\nTIPO: pulsador de balizas\nBUSCAR: baliza\nMARCA:\nVEHICULO:";

        $r = $this->asesorCon($this->iaQueLee($lectura))->responderFoto('data', 'image/png');

        $this->assertContains('201.0050', array_map(fn ($p) => $p['codigo'], $r['productos']));
    }

    public function test_ordena_primero_la_pieza_con_el_termino_prominente(): void
    {
        // Las dos tienen «baliza» en el nombre, pero la tecla la tiene como núcleo
        // y el conmutador solo la menciona al final de una descripción larga.
        $this->producto(2001, '201.0050', 'ALFA TECLA BALIZA S/ALARMA CORSA 94/99');
        $this->producto(2002, '961.0050', 'ALFA CONMUTADOR DE LUCES Y LIMPIAPARABRISAS CON LAVA LUNETA ECOSPORT SIN LAMPARA EN EL PULSADOR DE BALIZA');

        $codigos = array_map(fn ($p) => $p['codigo'], app(CatalogoLocal::class)->productos(['q' => 'baliza'], 10));

        $this->assertContains('201.0050', $codigos);
        $this->assertContains('961.0050', $codigos);
        $this->assertLessThan(array_search('961.0050', $codigos), array_search('201.0050', $codigos));
    }
}
