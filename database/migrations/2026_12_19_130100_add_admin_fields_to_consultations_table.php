<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kolom slot dibuat opsional agar admin dapat membuat konsultasi
        // tanpa harus terikat pada jadwal yang dibuat dosen.
        Schema::table('consultations', function (Blueprint $table) {
            $table->unsignedBigInteger('consultation_slot_id')->nullable()->change();
        });

        Schema::table('consultations', function (Blueprint $table) {
            $table->foreignId('mahasiswa_id')->nullable()->after('consultation_slot_id')
                ->constrained('users')->nullOnDelete();
            $table->foreignId('dosen_id')->nullable()->after('mahasiswa_id')
                ->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('rating')->nullable()->after('status');
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('consultations', function (Blueprint $table) {
            $table->dropIndex(['status', 'created_at']);
            $table->dropConstrainedForeignId('mahasiswa_id');
            $table->dropConstrainedForeignId('dosen_id');
            $table->dropColumn('rating');
        });

        Schema::table('consultations', function (Blueprint $table) {
            $table->unsignedBigInteger('consultation_slot_id')->nullable(false)->change();
        });
    }
};
