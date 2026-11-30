<?php

namespace Tests\Unit;

use App\Http\Controllers\Dispenda\DispendaController;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class DispendaControllerFormatTest extends TestCase
{
    private function call(string $method, mixed ...$args): mixed
    {
        $ref = new ReflectionMethod(DispendaController::class, $method);

        return $ref->invoke(null, ...$args);
    }

    public function test_format_ringkas_menggunakan_satuan_indonesia(): void
    {
        // "M" = Miliar, "Jt" = Juta (bukan "M" = Million)
        $this->assertSame('Rp 0', $this->call('formatRingkas', 0));
        $this->assertSame('Rp 500.000', $this->call('formatRingkas', 500_000));
        $this->assertSame('Rp 474 Jt', $this->call('formatRingkas', 474_453_500));
        $this->assertSame('Rp 652 Jt', $this->call('formatRingkas', 652_357_000));
        $this->assertSame('Rp 1.000 Jt', $this->call('formatRingkas', 999_999_999));
        $this->assertSame('Rp 1,0 M', $this->call('formatRingkas', 1_000_000_000));
        $this->assertSame('Rp 4,9 M', $this->call('formatRingkas', 4_885_589_000));
    }

    public function test_label_wilayah_membuang_prefix_kabupaten_kota(): void
    {
        $this->assertSame('Bireuen', $this->call('labelWilayah', 'Kabupaten Bireuen'));
        $this->assertSame('Banda Aceh', $this->call('labelWilayah', 'Kota Banda Aceh'));
        $this->assertSame('Aceh Barat', $this->call('labelWilayah', 'Aceh Barat'));
    }
}
