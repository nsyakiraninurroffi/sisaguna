<?php

namespace Tests\Unit;

use App\Models\User;
use App\Support\Angka;
use Tests\TestCase;

class UiHelperTest extends TestCase
{
    /**
     * Accessor role_label memetakan seluruh role pengguna ke label bahasa Indonesia yang ramah.
     */
    public function test_accessor_role_label_menghasilkan_label_manusiawi(): void
    {
        $admin = new User(['name' => 'A']);
        $admin->role = 'admin';

        $pic = new User(['name' => 'P']);
        $pic->role = 'pic';

        $mitraDistribusi = new User(['name' => 'MD', 'mitra_type' => 'distribusi']);
        $mitraDistribusi->role = 'mitra';

        $mitraDaurUlang = new User(['name' => 'MR', 'mitra_type' => 'daur_ulang']);
        $mitraDaurUlang->role = 'mitra';

        $this->assertSame('Admin', $admin->role_label);
        $this->assertSame('PIC Sekolah', $pic->role_label);
        $this->assertSame('Mitra Distribusi', $mitraDistribusi->role_label);
        $this->assertSame('Mitra Daur Ulang', $mitraDaurUlang->role_label);
    }

    /**
     * Helper Angka::format memakai titik sebagai pemisah ribuan dan koma sebagai pemisah desimal.
     */
    public function test_helper_format_angka_indonesia(): void
    {
        $this->assertSame('0', Angka::format(0));
        $this->assertSame('0', Angka::format(null));
        $this->assertSame('0,0', Angka::format(null, 1));
        $this->assertSame('25', Angka::format(25));
        $this->assertSame('1.250', Angka::format(1250));
        $this->assertSame('1.000.000', Angka::format(1000000));
        $this->assertSame('100,0', Angka::format(100.0, 1));
        $this->assertSame('1,25', Angka::format(1.25, 2));
        $this->assertSame('1.234,56', Angka::format(1234.56, 2));
    }
}
