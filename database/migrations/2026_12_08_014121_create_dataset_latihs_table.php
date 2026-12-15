<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dataset_latihs', function (Blueprint $table) {
            $table->id();
            $table->integer('kategori_gangguan');      // 1=Lambat, 2=Putus Total/LOS, 3=Perangkat, 4=Billing
            $table->integer('jenis_pelanggan');        // 1=Reguler, 2=Bisnis/UKM, 3=Corporate/VIP
            $table->float('lama_gangguan_jam');        // lama gangguan dalam jam
            $table->integer('jumlah_pengaduan_ulang'); // komplain berulang bulan ini
            $table->integer('dampak_area');            // 1=Individu, 2=Gedung/RT, 3=Massal/Area
            $table->string('tingkat_urgensi');         // Tinggi, Sedang, Rendah
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dataset_latihs');
    }
};