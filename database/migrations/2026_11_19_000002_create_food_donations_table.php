<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Data sisa makanan MBG yang diinput PIC sekolah.
     */
    public function up(): void
    {
        Schema::create('food_donations', function (Blueprint $table) {
            $table->id();

            // PIC yang memposting. Data dilindungi: PIC tidak bisa dihapus jika punya donasi.
            $table->foreignId('pic_id')->constrained('users')->restrictOnDelete();

            $table->string('menu_name');
            $table->unsignedSmallInteger('portions');

            // Kondisi menentukan batas waktu aman
            $table->enum('food_condition', ['tersegel', 'dibuka', 'disajikan']);

            // Jam makanan mulai disajikan (acuan hitung batas aman, bukan jam posting)
            $table->dateTime('served_at');

            // Hasil hitung: served_at + batas aman sesuai kondisi
            $table->dateTime('safe_until');

            $table->string('photo_path')->nullable();
            $table->text('notes')->nullable();

            // PIC wajib menyatakan makanan disimpan tertutup dan belum lewat batas waktu
            $table->boolean('declaration_confirmed')->default(false);

            // Jalur ditentukan sistem: masih aman = distribusi, lewat batas = daur_ulang
            $table->enum('route', ['distribusi', 'daur_ulang']);

            $table->enum('status', ['tersedia', 'diklaim', 'selesai', 'ditolak', 'kedaluwarsa'])
                ->default('tersedia');

            $table->timestamps();

            // Index untuk kolom yang sering difilter (scheduler expiry, daftar mitra)
            $table->index(['status', 'safe_until']);
            $table->index(['route', 'status']);
            $table->index('pic_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('food_donations');
    }
};
