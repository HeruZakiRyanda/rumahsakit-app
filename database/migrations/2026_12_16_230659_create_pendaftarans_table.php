<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pendaftarans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pasien_id')->constrained('pasiens')->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained('staffs')->restrictOnDelete();
            $table->date('tanggal_kunjungan');
            $table->time('jam');
            $table->enum('status', [
                'menunggu_verifikasi',
                'disetujui',
                'ditolak',
                'dilayani',
                'selesai',
            ])->default('menunggu_verifikasi');
            $table->unsignedInteger('nomor_antrean')->nullable();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_pada')->nullable();
            $table->text('alasan_penolakan')->nullable();
            $table->timestamps();

            $table->unique(['staff_id', 'tanggal_kunjungan', 'nomor_antrean']);
            $table->index(['status', 'tanggal_kunjungan']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pendaftarans');
    }
};
