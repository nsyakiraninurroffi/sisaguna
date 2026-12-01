<?php

namespace App\Support;

class Telepon
{
    /**
     * Menormalkan nomor telepon Indonesia ke format internasional WhatsApp (62...).
     */
    public static function keFormatWhatsapp(?string $nomor): ?string
    {
        if ($nomor === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', trim($nomor));

        if ($digits === null || $digits === '') {
            return null;
        }

        if (str_starts_with($digits, '620')) {
            $digits = '62'.substr($digits, 3);
        } elseif (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (! str_starts_with($digits, '62')) {
            $digits = '62'.$digits;
        }

        return strlen($digits) >= 8 ? $digits : null;
    }

    /**
     * Membentuk URL wa.me lengkap dengan pesan yang sudah di-encode aman.
     */
    public static function buatUrlWhatsapp(?string $nomor, string $pesan): ?string
    {
        $nomorWhatsapp = self::keFormatWhatsapp($nomor);

        if ($nomorWhatsapp === null) {
            return null;
        }

        return 'https://wa.me/'.$nomorWhatsapp.'?text='.rawurlencode($pesan);
    }
}
