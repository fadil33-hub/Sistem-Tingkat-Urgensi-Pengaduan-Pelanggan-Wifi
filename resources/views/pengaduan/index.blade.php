<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard User - Sistem Urgensi Pengaduan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">

    {{-- Header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h4 class="mb-0">Sistem Tingkat Urgensi Pengaduan Pelanggan</h4>
            <small class="text-muted">
                Dashboard User • Riwayat Pengaduan Akun Anda • Pantau status pengaduan Anda di sini
            </small>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-dark">{{ session('auth_name') }} (User)</span>
            <form action="{{ route('logout') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-outline-danger btn-sm">Logout</button>
            </form>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <ul class="mb-0 small">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-3">
        {{-- Form Pengaduan --}}
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white fw-bold">Form Pengaduan Gangguan</div>
                <div class="card-body">
                    <form action="{{ route('pengaduan.store') }}" method="POST">
                        @csrf

                        <div class="mb-2">
                            <label class="form-label">Nama Pelanggan</label>
                            <input type="text" name="nama_pelanggan" class="form-control" value="{{ old('nama_pelanggan', session('auth_name')) }}" placeholder="Nama lengkap" required>
                        </div>

                        <div class="mb-2">
                            <label class="form-label">No. Telepon</label>
                            <input type="text" name="no_telepon" class="form-control" value="{{ old('no_telepon') }}" placeholder="08xxxxxxxxxx" required>
                        </div>

                        <div class="mb-2">
                            <label class="form-label">Alamat</label>
                            <textarea name="alamat" class="form-control" rows="2" placeholder="Alamat lengkap" required>{{ old('alamat') }}</textarea>
                        </div>

                        <div class="mb-2">
                            <label class="form-label">Kategori Gangguan</label>
                            <select name="kategori_gangguan" class="form-select" required>
                                <option value="1" {{ old('kategori_gangguan') == '1' ? 'selected' : '' }}>1 - Koneksi Lambat</option>
                                <option value="2" {{ old('kategori_gangguan') == '2' ? 'selected' : '' }}>2 - Putus Total / LOS</option>
                                <option value="3" {{ old('kategori_gangguan') == '3' ? 'selected' : '' }}>3 - Perangkat</option>
                                <option value="4" {{ old('kategori_gangguan') == '4' ? 'selected' : '' }}>4 - Billing</option>
                                <option value="5" {{ old('kategori_gangguan') == '5' ? 'selected' : '' }}>5 - Lainnya</option>
                            </select>
                        </div>

                        <div class="mb-2">
                            <label class="form-label">Jenis Pelanggan</label>
                            <select name="jenis_pelanggan" class="form-select" required>
                                <option value="1" {{ old('jenis_pelanggan') == '1' ? 'selected' : '' }}>1 - Reguler / Rumahan</option>
                                <option value="2" {{ old('jenis_pelanggan') == '2' ? 'selected' : '' }}>2 - Bisnis / UMKM</option>
                                <option value="3" {{ old('jenis_pelanggan') == '3' ? 'selected' : '' }}>3 - Corporate / VIP</option>
                            </select>
                        </div>

                        <div class="mb-2">
                            <label class="form-label">Lama Gangguan (Jam)</label>
                            <input type="number" step="0.5" min="0" name="lama_gangguan_jam" class="form-control" value="{{ old('lama_gangguan_jam') }}" required>
                        </div>

                        <div class="mb-2">
                            <label class="form-label">Jumlah Pengaduan Ulang</label>
                            <input type="number" min="0" name="jumlah_pengaduan_ulang" class="form-control" value="{{ old('jumlah_pengaduan_ulang', 0) }}" required>
                        </div>

                        <div class="mb-2">
                            <label class="form-label">Dampak Area</label>
                            <select name="dampak_area" class="form-select" required>
                                <option value="1" {{ old('dampak_area') == '1' ? 'selected' : '' }}>1 - Individu</option>
                                <option value="2" {{ old('dampak_area') == '2' ? 'selected' : '' }}>2 - Gedung / RT</option>
                                <option value="3" {{ old('dampak_area') == '3' ? 'selected' : '' }}>3 - Massal / Area</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Deskripsi Keluhan</label>
                            <textarea name="deskripsi_keluhan" class="form-control" rows="3" required>{{ old('deskripsi_keluhan') }}</textarea>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">Kirim Pengaduan</button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Riwayat Pengaduan --}}
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-dark text-white fw-bold">Riwayat Pengaduan Anda</div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Tiket</th>
                                    <th>Pelanggan</th>
                                    <th>Kontak</th>
                                    <th>Urgensi</th>
                                    <th>Confidence</th>
                                    <th>Status</th>
                                    <th>Detail</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse(($pengaduans ?? []) as $item)
                                    <tr>
                                        <td><strong>{{ $item->kode_tiket }}</strong></td>
                                        <td>{{ $item->nama_pelanggan }}</td>
                                        <td class="small">
                                            <strong>Telp:</strong> {{ $item->no_telepon ?: '-' }}<br>
                                            <strong>Alamat:</strong> {{ $item->alamat ?: '-' }}
                                        </td>
                                        <td>
                                            @if($item->tingkat_urgensi === 'Tinggi')
                                                <span class="badge bg-danger">Tinggi</span>
                                            @elseif($item->tingkat_urgensi === 'Sedang')
                                                <span class="badge bg-warning text-dark">Sedang</span>
                                            @else
                                                <span class="badge bg-success">Rendah</span>
                                            @endif
                                        </td>
                                        <td>{{ $item->confidence_score }}%</td>
                                        <td>
                                            @if($item->status_penanganan === 'Selesai')
                                                <span class="badge bg-success">Selesai</span>
                                            @elseif($item->status_penanganan === 'Diproses')
                                                <span class="badge bg-info text-dark">Diproses</span>
                                            @else
                                                <span class="badge bg-secondary">Menunggu</span>
                                            @endif
                                        </td>
                                        <td>
                                            <button
                                                type="button"
                                                class="btn btn-outline-primary btn-sm"
                                                data-bs-toggle="modal"
                                                data-bs-target="#detailModalUser{{ $item->id }}">
                                                Lihat Detail
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-3">Belum ada pengaduan.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal Detail --}}
@foreach(($pengaduans ?? []) as $item)
    <div class="modal fade" id="detailModalUser{{ $item->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detail Pengaduan • {{ $item->kode_tiket }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-1"><strong>Pelanggan:</strong> {{ $item->nama_pelanggan }}</p>
                    <p class="mb-1"><strong>No. Telepon:</strong> {{ $item->no_telepon ?: '-' }}</p>
                    <p class="mb-1"><strong>Alamat:</strong> {{ $item->alamat ?: '-' }}</p>
                    <p class="mb-1"><strong>Tingkat Urgensi:</strong> {{ $item->tingkat_urgensi }} ({{ $item->confidence_score }}%)</p>
                    <p class="mb-1"><strong>Status Penanganan:</strong> {{ $item->status_penanganan }}</p>
                    <p class="mb-1"><strong>Lama Gangguan:</strong> {{ $item->lama_gangguan_jam }} Jam</p>
                    <p class="mb-2"><strong>Pengaduan Ulang:</strong> {{ $item->jumlah_pengaduan_ulang }} kali</p>
                    <hr>
                    <p class="mb-1"><strong>Isi Keluhan:</strong></p>
                    <div class="p-2 bg-light border rounded">{{ $item->deskripsi_keluhan }}</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endforeach

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>