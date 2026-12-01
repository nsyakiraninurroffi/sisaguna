<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah kolom role, profil mitra, dan koordinat ke tabel users bawaan Laravel.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Role menentukan akses: admin, pic (petugas sekolah), mitra (penerima)
            $table->enum('role', ['admin', 'pic', 'mitra'])->default('mitra')->after('password');

            // Tipe mitra hanya terisi jika role = mitra
            $table->enum('mitra_type', ['distribusi', 'daur_ulang'])->nullable()->after('role');

            $table->string('organization_name')->nullable()->after('mitra_type');
            $table->string('phone', 20)->nullable()->after('organization_name');
            $table->text('address')->nullable()->after('phone');

            // Koordinat dipakai untuk hitung jarak (Haversine)
            $table->decimal('latitude', 10, 7)->nullable()->after('address');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');

            // Mitra baru harus diverifikasi admin sebelum bisa mengklaim
            $table->boolean('is_verified')->default(false)->after('longitude');

            $table->index(['role', 'is_verified']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role', 'is_verified']);
            $table->dropColumn([
                'role', 'mitra_type', 'organization_name', 'phone',
                'address', 'latitude', 'longitude', 'is_verified',
            ]);
        });
    }
};
