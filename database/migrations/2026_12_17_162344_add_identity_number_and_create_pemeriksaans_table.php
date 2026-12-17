<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('pasiens', function (Blueprint $table): void {
            $table->string('no_identitas', 16)->nullable()->unique();
            $table->index('nama');
        });

        Schema::create('pemeriksaans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pendaftaran_id')
                ->unique()
                ->constrained('pendaftarans')
                ->restrictOnDelete();
            $table->text('keluhan');
            $table->text('diagnosis');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (
            DB::table('pemeriksaans')->exists()
            || DB::table('pasiens')->whereNotNull('no_identitas')->exists()
        ) {
            throw new RuntimeException(
                'Rollback dibatalkan karena sudah ada data pemeriksaan atau nomor identitas pasien.',
            );
        }

        Schema::dropIfExists('pemeriksaans');

        Schema::table('pasiens', function (Blueprint $table): void {
            $table->dropUnique('pasiens_no_identitas_unique');
            $table->dropIndex('pasiens_nama_index');
            $table->dropColumn('no_identitas');
        });
    }
};
