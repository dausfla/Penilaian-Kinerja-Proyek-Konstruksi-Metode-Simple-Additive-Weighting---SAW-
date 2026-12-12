<?php

namespace Tests\App\Services;

use App\Services\PembatasLogin;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\Mock\MockCache;
use Config\Keamanan;

/**
 * @internal
 */
final class PembatasLoginTest extends CIUnitTestCase
{
    private int $sekarang = 1_000_000;

    private function pembatas(): PembatasLogin
    {
        $cache = new MockCache();
        $cache->initialize();

        return new PembatasLogin($cache, new Keamanan(), fn (): int => $this->sekarang);
    }

    public function testDikunciSetelahLimaKaliGagal(): void
    {
        $p = $this->pembatas();

        $this->assertSame(4, $p->catatGagal('pin', '10.0.0.1'));
        $this->assertSame(3, $p->catatGagal('pin', '10.0.0.1'));
        $this->assertSame(2, $p->catatGagal('pin', '10.0.0.1'));
        $this->assertSame(1, $p->catatGagal('pin', '10.0.0.1'));
        $this->assertSame(0, $p->sisaPenguncian('pin', '10.0.0.1'));

        $this->assertSame(0, $p->catatGagal('pin', '10.0.0.1'));
        $this->assertSame(900, $p->sisaPenguncian('pin', '10.0.0.1'));
    }

    public function testPenguncianBerakhirSetelahLimaBelasMenit(): void
    {
        $p = $this->pembatas();
        for ($i = 0; $i < 5; $i++) {
            $p->catatGagal('pin', '10.0.0.1');
        }

        $this->sekarang += 899;
        $this->assertSame(1, $p->sisaPenguncian('pin', '10.0.0.1'));

        $this->sekarang += 1;
        $this->assertSame(0, $p->sisaPenguncian('pin', '10.0.0.1'));
    }

    public function testHitunganDimulaiUlangSetelahJendelaWaktuLewat(): void
    {
        $p = $this->pembatas();
        for ($i = 0; $i < 4; $i++) {
            $p->catatGagal('pin', '10.0.0.1');
        }

        $this->sekarang += 901;
        $this->assertSame(4, $p->catatGagal('pin', '10.0.0.1'));
    }

    public function testJenisDanAlamatIpDihitungTerpisah(): void
    {
        $p = $this->pembatas();
        for ($i = 0; $i < 5; $i++) {
            $p->catatGagal('pin', '10.0.0.1');
        }

        $this->assertGreaterThan(0, $p->sisaPenguncian('pin', '10.0.0.1'));
        $this->assertSame(0, $p->sisaPenguncian('password', '10.0.0.1'));
        $this->assertSame(0, $p->sisaPenguncian('pin', '10.0.0.2'));
        $this->assertSame(0, $p->sisaPenguncian('pin', '2001:db8::1'));
    }

    public function testBersihkanSetelahLoginBerhasil(): void
    {
        $p = $this->pembatas();
        for ($i = 0; $i < 3; $i++) {
            $p->catatGagal('pin', '10.0.0.1');
        }

        $p->bersihkan('pin', '10.0.0.1');
        $this->assertSame(4, $p->catatGagal('pin', '10.0.0.1'));
    }

    public function testFormatSisaWaktu(): void
    {
        $this->assertSame('15 menit', PembatasLogin::formatSisa(900));
        $this->assertSame('14 menit 5 detik', PembatasLogin::formatSisa(845));
        $this->assertSame('40 detik', PembatasLogin::formatSisa(40));
    }
}
