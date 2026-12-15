<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaduans', function (Blueprint $table) {
            $table->id();
            $table->string('kode_tiket')->unique();
            $table->string('nama_pelanggan');
            $table->text('deskripsi_keluhan');

            $table->integer('kategori_gangguan');
            $table->integer('jenis_pelanggan');
            $table->float('lama_gangguan_jam');
            $table->integer('jumlah_pengaduan_ulang');
            $table->integer('dampak_area');

            $table->string('tingkat_urgensi')->nullable();
            $table->float('confidence_score')->nullable();
            $table->enum('status_penanganan', ['Menunggu', 'Diproses', 'Selesai'])->default('Menunggu');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaduans');
    }
};