<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi penyimpanan metadata template RDM per penugasan mengajar.
     */
    public function up(): void
    {
        Schema::create('rdm_templates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('teaching_assignment_id')->constrained('teaching_assignments')->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('file_path');
            $table->string('original_filename');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['teaching_assignment_id', 'type']);
        });
    }

    /**
     * Batalkan migrasi tabel template RDM.
     */
    public function down(): void
    {
        Schema::dropIfExists('rdm_templates');
    }
};
