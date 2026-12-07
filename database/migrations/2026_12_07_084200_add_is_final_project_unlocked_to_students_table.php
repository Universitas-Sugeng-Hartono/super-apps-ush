<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->boolean('is_final_project_unlocked')->default(false)->after('is_skpi_unlocked');
        });

        // Pertahankan akses untuk mahasiswa yang sudah memiliki data Tugas Akhir
        if (Schema::hasTable('final_projects')) {
            DB::table('students')
                ->whereIn('id', DB::table('final_projects')->select('student_id'))
                ->update(['is_final_project_unlocked' => true]);
        }
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn('is_final_project_unlocked');
        });
    }
};
