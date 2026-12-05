<?php

namespace Tests\App\Models;

use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class UserModelTest extends CIUnitTestCase
{
    public function testStatusAktifDariPostgresDiubahKeBoolean(): void
    {
        // PostgreSQL mengirim BOOLEAN sebagai 't' / 'f'; 'f' tidak boleh dianggap aktif
        $this->assertFalse(UserModel::keBoolean('f'));
        $this->assertFalse(UserModel::keBoolean('false'));
        $this->assertFalse(UserModel::keBoolean('0'));
        $this->assertFalse(UserModel::keBoolean(null));
        $this->assertFalse(UserModel::keBoolean(false));

        $this->assertTrue(UserModel::keBoolean('t'));
        $this->assertTrue(UserModel::keBoolean('true'));
        $this->assertTrue(UserModel::keBoolean('1'));
        $this->assertTrue(UserModel::keBoolean(true));
    }
}
