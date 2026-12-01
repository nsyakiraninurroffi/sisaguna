<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Klaim mitra atas donasi, termasuk konfirmasi atau penolakan saat serah terima.
     */
    public function up(): void
    {
        Schema::create('claims', function (Blueprint $table) {
            $table->id();

            $table->foreignId('food_donation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('mitra_id')->constrained('users')->restrictOnDelete();

            $table->enum('status', ['menunggu', 'selesai', 'ditolak', 'dibatalkan'])
                ->default('menunggu');

            // Jarak mitra ke sekolah (km) saat klaim, disimpan untuk laporan
            $table->decimal('distance_km', 6, 2)->nullable();

            $table->dateTime('claimed_at');
            $table->dateTime('picked_up_at')->nullable();

            // Alasan wajib diisi jika mitra menolak makanan di lapangan
            $table->string('reject_reason')->nullable();

            $table->timestamps();

            $table->index(['food_donation_id', 'status']);
            $table->index(['mitra_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('claims');
    }
};
