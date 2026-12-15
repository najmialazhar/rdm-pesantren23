<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah pilihan ukuran kertas cetak rapor (F4 / A4) pada profil sekolah.
     */
    public function up(): void
    {
        Schema::table('school_profiles', function (Blueprint $table): void {
            $table->string('print_paper_size', 10)->default('f4')->after('print_id_prefix');
        });
    }

    /**
     * Hapus kolom ukuran kertas cetak dari profil sekolah.
     */
    public function down(): void
    {
        Schema::table('school_profiles', function (Blueprint $table): void {
            $table->dropColumn('print_paper_size');
        });
    }
};
