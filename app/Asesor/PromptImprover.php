<?php

namespace App\Asesor;

/**
 * Reescribe el prompt del sistema absorbiendo las correcciones aprobadas como
 * reglas generales y durables. Devuelve el texto nuevo; NO lo aplica: queda como
 * borrador para que un admin lo revise y lo publique.
 */
class PromptImprover
{
    public function __construct(private readonly Anthropic $ia) {}

    /**
     * @param  list<array{pregunta:string, esperada:string}>  $correcciones
     */
    public function mejorar(string $promptActual, array $correcciones): string
    {
        if ($correcciones === []) {
            return trim($promptActual);
        }

        $lecciones = implode("\n\n", array_map(
            static fn (array $c): string => 'Consulta del cliente: '.$c['pregunta']."\nRespuesta correcta esperada: ".$c['esperada'],
            $correcciones,
        ));

        $system = <<<'SYS'
        Sos un editor experto de prompts de sistema para el asistente de atención de una autopartista.
        Reescribí el prompt que te paso para que ABSORBA las correcciones como REGLAS GENERALES y DURABLES (no casos puntuales), lo deje más claro y mejor ordenado, y lo haga más inteligente sin cambiar su objetivo.
        - No inventes políticas nuevas ni datos del catálogo. No agregues códigos de pieza ni ejemplos concretos: generalizá el criterio detrás de cada corrección.
        - Mantené lo esencial: responder solo con los DATOS del catálogo, nunca inventar, citar el código Rejovot, derivar precio/stock a un vendedor, ir al grano, texto plano sin markdown, y mínimo margen de error.
        - Devolvé SOLO el texto del prompt nuevo: sin comillas, sin explicaciones y sin markdown.
        SYS;

        $user = "PROMPT ACTUAL:\n<<<\n{$promptActual}\n>>>\n\nCORRECCIONES APROBADAS (lo que el asistente debería haber respondido):\n<<<\n{$lecciones}\n>>>\n\nReescribí el prompt actual incorporando el criterio de esas correcciones como reglas generales. Devolvé solo el prompt nuevo.";

        $nuevo = trim($this->ia->responder($system, '', $user, 'mejora'));

        return $nuevo !== '' ? $nuevo : trim($promptActual);
    }
}
