<?php

namespace Tests\App\Services;

use App\Services\SesiService;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Keamanan;

/**
 * @internal
 */
final class SesiServiceTest extends CIUnitTestCase
{
    private Keamanan $config;

    protected function setUp(): void
    {
        parent::setUp();
        $this->config = new Keamanan(); // 30 menit tidak aktif, maksimal 8 jam
    }

    public function testSesiMasihBerlakuSebelumTigaPuluhMenit(): void
    {
        $login = 1_000_000;
        $this->assertNull(SesiService::statusBatasWaktu($login + 1799, $login, $login, $this->config));
        $this->assertSame(1, SesiService::sisaDetik($login + 1799, $login, $login, $this->config));
    }

    public function testSesiBerakhirSetelahTigaPuluhMenitTidakAktif(): void
    {
        $login = 1_000_000;
        $this->assertSame(
            SesiService::BERAKHIR_TIDAK_AKTIF,
            SesiService::statusBatasWaktu($login + 1800, $login, $login, $this->config)
        );
    }

    public function testAktivitasMemperpanjangSesi(): void
    {
        $login     = 1_000_000;
        $aktivitas = $login + 3600; // aktif 1 jam setelah login

        $this->assertNull(SesiService::statusBatasWaktu($aktivitas + 1000, $login, $aktivitas, $this->config));
        $this->assertSame(800, SesiService::sisaDetik($aktivitas + 1000, $login, $aktivitas, $this->config));
    }

    public function testSesiBerakhirSetelahDelapanJamWalaupunAktif(): void
    {
        $login    = 1_000_000;
        $sekarang = $login + 28800;

        $this->assertSame(
            SesiService::BERAKHIR_MAKSIMAL,
            SesiService::statusBatasWaktu($sekarang, $login, $sekarang - 10, $this->config)
        );
    }

    public function testSisaWaktuMengikutiBatasMaksimalJikaLebihDulu(): void
    {
        $login    = 1_000_000;
        $sekarang = $login + 28800 - 120; // 2 menit sebelum batas 8 jam, baru saja aktif

        $this->assertSame(120, SesiService::sisaDetik($sekarang, $login, $sekarang, $this->config));
    }
}
