<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kolom 'role' sudah ditambahkan oleh migration sebelumnya (2026_12_15_085645_add_role_to_user.php)
    }

    public function down(): void
    {
        // Tidak perlu rollback
    }
};