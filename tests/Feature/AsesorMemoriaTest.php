<?php

namespace Tests\Feature;

use App\Asesor\Anthropic;
use App\Asesor\Asesor;
use App\Models\AiConfig;
use App\Models\Product;
use App\Services\Catalogo\CatalogoLocal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * La conversación tiene memoria: el motor recibe el historial reciente, así la IA
 * no vuelve a preguntar lo que ya sabe y la búsqueda usa el vehículo ya mencionado
 * (por ejemplo, el que leyó de una foto).
 */
class AsesorMemoriaTest extends TestCase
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

    /** Una IA de prueba que registra el historial que recibió y hace eco. */
    private function iaEspia(): Anthropic
    {
        return new class extends Anthropic
        {
            /** @var list<array{role:string, content:string}> */
            public array $historial = [];

            public function responder(string $system, string $datos, string $mensaje, string $tarea = 'texto', array $historial = []): string
            {
                $this->historial = $historial;

                return 'Respuesta de prueba.';
            }
        };
    }

    public function test_el_motor_le_pasa_el_historial_a_la_ia(): void
    {
        $this->disponible();
        $ia = $this->iaEspia();

        $historial = [
            ['role' => 'user', 'content' => '[Foto] Volkswagen Gol Trend'],
            ['role' => 'assistant', 'content' => 'Para el Gol Trend, ¿qué pieza buscás?'],
        ];

        $this->asesorCon($ia)->responder('filtro de aceite', historial: $historial);

        $this->assertSame($historial, $ia->historial);
    }

    public function test_la_busqueda_usa_el_vehiculo_recordado_de_la_foto(): void
    {
        $this->disponible();
        $this->producto(3001, 'FIL-GOL', 'WEGA FILTRO ACEITE VOLKSWAGEN GOL TREND 1.6');
        $this->producto(3002, 'FIL-CRUZE', 'WEGA FILTRO ACEITE CHEVROLET CRUZE 1.8');

        // Después de una foto que leyó "Volkswagen Gol Trend", "filtro de aceite" debe
        // traer el filtro del Gol, no el de cualquier auto.
        $historial = [['role' => 'user', 'content' => '[Foto] Volkswagen Gol Trend']];

        $r = $this->asesorCon($this->iaEspia())->responder('filtro de aceite', historial: $historial);

        $codigos = array_map(fn (array $p): string => $p['codigo'], $r['productos']);
        $this->assertContains('FIL-GOL', $codigos);
        $this->assertNotContains('FIL-CRUZE', $codigos);
    }

    public function test_sin_vehiculo_recordado_busca_generico(): void
    {
        $this->disponible();
        $this->producto(3003, 'FIL-GOL', 'WEGA FILTRO ACEITE VOLKSWAGEN GOL TREND 1.6');
        $this->producto(3004, 'FIL-CRUZE', 'WEGA FILTRO ACEITE CHEVROLET CRUZE 1.8');

        // Sin un vehículo en la charla, la búsqueda de "filtro de aceite" trae las dos.
        $r = $this->asesorCon($this->iaEspia())->responder('filtro de aceite');

        $codigos = array_map(fn (array $p): string => $p['codigo'], $r['productos']);
        $this->assertContains('FIL-GOL', $codigos);
        $this->assertContains('FIL-CRUZE', $codigos);
    }

    public function test_la_foto_devuelve_el_vehiculo_para_recordarlo(): void
    {
        $this->disponible();

        $ia = new class extends Anthropic
        {
            public function leerFoto(string $base64, string $mediaType, string $instruccion): string
            {
                return "CODIGO:\nTIPO: filtro de aceite\nBUSCAR: filtro\nMARCA:\nVEHICULO: Volkswagen Gol Trend";
            }

            public function responder(string $system, string $datos, string $mensaje, string $tarea = 'texto', array $historial = []): string
            {
                return 'Respuesta de prueba.';
            }
        };

        $r = $this->asesorCon($ia)->responderFoto('data', 'image/jpeg');

        $this->assertArrayHasKey('vehiculo', $r);
        $this->assertSame('Volkswagen Gol Trend', $r['vehiculo']);
    }

    public function test_foto_del_auto_entero_nombra_el_vehiculo_y_lo_recuerda(): void
    {
        $this->disponible();

        // La visión ve el auto entero: solo VEHICULO, sin pieza (TIPO/BUSCAR/CODIGO vacíos).
        $ia = new class extends Anthropic
        {
            public function leerFoto(string $base64, string $mediaType, string $instruccion): string
            {
                return "CODIGO:\nTIPO:\nBUSCAR:\nMARCA:\nVEHICULO: Volkswagen Gol Trend";
            }
        };

        $r = $this->asesorCon($ia)->responderFoto('data', 'image/jpeg');

        // Nombra el vehículo (no el "Casi la tengo" genérico), sin productos, y lo deja recordado.
        $this->assertSame([], $r['productos']);
        $this->assertStringContainsString('Gol Trend', $r['texto']);
        $this->assertSame('Volkswagen Gol Trend', $r['vehiculo']);
    }
}
