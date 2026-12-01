<?php

namespace Tests\Unit;

use App\Models\User;
use App\Support\Angka;
use App\Support\Telepon;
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

    /**
     * Helper Telepon::keFormatWhatsapp menormalkan ragam format nomor telepon Indonesia ke awalan 62.
     */
    public function test_helper_normalisasi_nomor_whatsapp(): void
    {
        $this->assertSame('6281234567890', Telepon::keFormatWhatsapp('0812-3456-7890'));
        $this->assertSame('6281234567890', Telepon::keFormatWhatsapp('+62 812 3456 7890'));
        $this->assertSame('6281234567890', Telepon::keFormatWhatsapp('6281234567890'));
        $this->assertSame('6281234567890', Telepon::keFormatWhatsapp('62081234567890'));
        $this->assertSame('6281234567890', Telepon::keFormatWhatsapp('81234567890'));
        $this->assertNull(Telepon::keFormatWhatsapp(null));
        $this->assertNull(Telepon::keFormatWhatsapp(''));
        $this->assertNull(Telepon::keFormatWhatsapp('---'));

        $url = Telepon::buatUrlWhatsapp('081234567890', 'Halo MBG & Porsi');
        $this->assertSame('https://wa.me/6281234567890?text=Halo%20MBG%20%26%20Porsi', $url);
        $this->assertNull(Telepon::buatUrlWhatsapp(null, 'Pesan'));
    }
}
