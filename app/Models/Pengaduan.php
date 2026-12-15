<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pengaduan extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'kode_tiket',
        'nama_pelanggan',
        'no_telepon',
        'alamat',
        'deskripsi_keluhan',
        'kategori_gangguan',
        'jenis_pelanggan',
        'lama_gangguan_jam',
        'jumlah_pengaduan_ulang',
        'dampak_area',
        'tingkat_urgensi',
        'confidence_score',
        'status_penanganan',
    ];
}