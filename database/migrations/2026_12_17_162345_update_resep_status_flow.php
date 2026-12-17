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
        Schema::table('reseps', function (Blueprint $table): void {
            $table->enum('status', [
                'menunggu',
                'diserahkan',
                'diracik',
                'siap_diambil',
                'selesai',
            ])->default('menunggu')->change();
        });

        DB::table('reseps')
            ->where('status', 'diserahkan')
            ->update(['status' => 'selesai']);

        Schema::table('reseps', function (Blueprint $table): void {
            $table->enum('status', [
                'menunggu',
                'diracik',
                'siap_diambil',
                'selesai',
            ])->default('menunggu')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('reseps')->whereIn('status', ['diracik', 'siap_diambil'])->exists()) {
            throw new RuntimeException(
                'Rollback dibatalkan karena ada resep yang sedang diracik atau siap diambil.',
            );
        }

        Schema::table('reseps', function (Blueprint $table): void {
            $table->enum('status', [
                'menunggu',
                'diserahkan',
                'diracik',
                'siap_diambil',
                'selesai',
            ])->default('menunggu')->change();
        });

        DB::table('reseps')
            ->where('status', 'selesai')
            ->update(['status' => 'diserahkan']);

        Schema::table('reseps', function (Blueprint $table): void {
            $table->enum('status', ['menunggu', 'diserahkan'])
                ->default('menunggu')
                ->change();
        });
    }
};
