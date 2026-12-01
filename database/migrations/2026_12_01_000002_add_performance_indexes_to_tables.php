<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan index komposit pada kolom filter dan pengurutan yang digunakan oleh Service.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            // Mendukung query daftarMitra(): WHERE role = 'mitra' ORDER BY is_verified, name
            $table->index(['role', 'is_verified', 'name'], 'idx_users_role_verified_name');
        });

        Schema::table('food_donations', function (Blueprint $table): void {
            // Mendukung daftarUntukPic() & 5 donasi terbaru PIC: WHERE pic_id = ? ORDER BY created_at DESC
            $table->index(['pic_id', 'created_at'], 'idx_fd_pic_created');

            // Mendukung ringkasanDashboardPic(): WHERE pic_id = ? GROUP BY status
            $table->index(['pic_id', 'status'], 'idx_fd_pic_status');

            // Mendukung matching & expiry jalur distribusi: WHERE status, route, safe_until
            $table->index(['status', 'route', 'safe_until'], 'idx_fd_status_route_safe');

            // Mendukung matching & expiry jalur daur ulang: WHERE status, route, created_at
            $table->index(['status', 'route', 'created_at'], 'idx_fd_status_route_created');

            // Mendukung tren 8 minggu dashboard dampak dan ekspor CSV filter tanggal
            $table->index(['created_at', 'status', 'route'], 'idx_fd_created_status_route');
        });

        Schema::table('claims', function (Blueprint $table): void {
            // Mendukung riwayat klaim mitra: WHERE mitra_id = ? ORDER BY claimed_at DESC
            $table->index(['mitra_id', 'claimed_at'], 'idx_claims_mitra_claimed_at');
        });

        Schema::table('activity_logs', function (Blueprint $table): void {
            // Mendukung daftar log terurut terbaru: ORDER BY created_at DESC, id DESC
            $table->index(['created_at', 'id'], 'idx_logs_created_id');

            // Mendukung filter aksi pada log: WHERE action = ? ORDER BY created_at DESC, id DESC
            $table->index(['action', 'created_at', 'id'], 'idx_logs_action_created_id');
        });
    }

    /**
     * Menghapus index tambahan jika migrasi di-rollback.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex('idx_users_role_verified_name');
        });

        Schema::table('food_donations', function (Blueprint $table): void {
            $table->dropIndex('idx_fd_pic_created');
            $table->dropIndex('idx_fd_pic_status');
            $table->dropIndex('idx_fd_status_route_safe');
            $table->dropIndex('idx_fd_status_route_created');
            $table->dropIndex('idx_fd_created_status_route');
        });

        Schema::table('claims', function (Blueprint $table): void {
            $table->dropIndex('idx_claims_mitra_claimed_at');
        });

        Schema::table('activity_logs', function (Blueprint $table): void {
            $table->dropIndex('idx_logs_created_id');
            $table->dropIndex('idx_logs_action_created_id');
        });
    }
};
