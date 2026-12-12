<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/** Exclusivamente para una rama de demostración. NO integrar a main. */
class DemoPuertaCalidadTest extends TestCase
{
    public function test_demostracion_intencional_de_check_rojo(): void
    {
        $this->assertTrue(false, 'Fallo intencional: demostración de la puerta de calidad del prototipo.');
    }
}
