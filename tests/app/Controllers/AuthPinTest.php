<?php

namespace Tests\App\Controllers;

use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class AuthPinTest extends CIUnitTestCase
{
    private function daftarAkun(): array
    {
        return [
            ['id' => 1, 'nama' => 'Akun Satu', 'pin_hash' => password_hash('111222', PASSWORD_BCRYPT, ['cost' => 4])],
            ['id' => 2, 'nama' => 'Akun Dua', 'pin_hash' => password_hash('333444', PASSWORD_BCRYPT, ['cost' => 4])],
            ['id' => 3, 'nama' => 'Tanpa PIN', 'pin_hash' => null],
        ];
    }

    public function testPinMenemukanPemilikYangBenar(): void
    {
        $this->assertSame(2, UserModel::cariPemilikPin($this->daftarAkun(), '333444')['id']);
    }

    public function testPinSalahAtauKosongDitolak(): void
    {
        $this->assertNull(UserModel::cariPemilikPin($this->daftarAkun(), '999999'));
        $this->assertNull(UserModel::cariPemilikPin($this->daftarAkun(), ''));
    }

    public function testPinMilikAkunLainTerdeteksiTetapiMilikSendiriBoleh(): void
    {
        // Akun 1 ingin memakai PIN akun 2: bentrok
        $this->assertNotNull(UserModel::cariPemilikPin($this->daftarAkun(), '333444', 1));
        // Akun 2 memakai lagi PIN miliknya sendiri: tidak bentrok
        $this->assertNull(UserModel::cariPemilikPin($this->daftarAkun(), '333444', 2));
    }

    public function testOtpGenerationAndExpiryDuration(): void
    {
        $otp = (string)random_int(100000, 999999);
        $expiresAt = date('Y-m-d H:i:s', time() + 300);

        $this->assertSame(6, strlen($otp));
        $this->assertTrue(ctype_digit($otp));
        
        $durationSeconds = strtotime($expiresAt) - time();
        $this->assertGreaterThanOrEqual(290, $durationSeconds);
        $this->assertLessThanOrEqual(300, $durationSeconds);
    }
}
