<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan kolom cooked_at, expiry_date, dan item_type pada food_donations sesuai aturan BGN.
     */
    public function up(): void
    {
        Schema::table('food_donations', function (Blueprint $table): void {
            $table->enum('item_type', ['makanan_matang', 'kemasan'])
                ->default('makanan_matang')
                ->after('portions');
            $table->dateTime('cooked_at')->nullable()->after('served_at');
            $table->date('expiry_date')->nullable()->after('cooked_at');
        });
    }

    /**
     * Menghapus kolom tambahan BGN jika migrasi di-rollback.
     */
    public function down(): void
    {
        Schema::table('food_donations', function (Blueprint $table): void {
            $table->dropColumn(['item_type', 'cooked_at', 'expiry_date']);
        });
    }
};
