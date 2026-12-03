<?php

namespace Tests;

use App\Models\AiConfig;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // La config del asesor se memoiza por proceso; en los tests hay que olvidarla
        // entre casos para que cada uno arranque con la fila fresca de su base.
        AiConfig::olvidar();
    }
}
