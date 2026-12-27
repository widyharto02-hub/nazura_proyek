<?php

namespace Tests\Unit;

use App\Services\PersentaseService;
use PHPUnit\Framework\TestCase;

class PersentaseServiceTest extends TestCase
{
    public function test_persentase_dihitung_dari_realisasi_dan_target_tanpa_menyamarkan_kelebihan(): void
    {
        $this->assertSame(150.0, PersentaseService::hitung(150, 100));
        $this->assertSame(42.5, PersentaseService::hitung(42.5, 100));
        $this->assertSame(0.0, PersentaseService::hitung(-10, 100));
        $this->assertSame(0.0, PersentaseService::hitung(10, 0));
    }
}
