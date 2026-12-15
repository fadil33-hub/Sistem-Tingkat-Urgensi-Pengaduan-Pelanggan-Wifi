<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Sistem Urgensi Pengaduan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand" href="{{ route('admin.dashboard') }}">Admin Panel - Pengaduan</a>
        <div class="d-flex align-items-center gap-3">
            <span class="text-light small">
                {{ session('auth_name') }} ({{ strtoupper(session('auth_role', 'admin')) }})
            </span>
            <form action="{{ route('logout') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-danger btn-sm">Logout</button>
            </form>
        </div>
    </div>
</nav>

<div class="container">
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

    <div class="row g-3 mb-4">
        <div class="col-md-8">
            <div class="card shadow-sm h-100">
                <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h5 class="card-title mb-1">Halaman Laporan Customer</h5>
                        <p class="text-muted small mb-0">
                            Kelola dan pantau seluruh pengaduan pelanggan di satu halaman
                        </p>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Total Pengaduan</div>
                    <h3 class="mb-0">{{ isset($pengaduans) ? count($pengaduans) : 0 }}</h3>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-white fw-bold">Daftar Semua Pengaduan Pelanggan</div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Tiket</th>
                            <th>Pelanggan</th>
                            <th>Kontak</th>
                            <th>Tingkat Urgensi</th>
                            <th>Confidence</th>
                            <th>Status</th>
                            <th>Detail</th>
                            <th style="width: 240px;">Ubah Status / Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($pengaduans ?? []) as $index => $item)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td><strong>{{ $item->kode_tiket }}</strong></td>
                                <td>{{ $item->nama_pelanggan }}</td>
                                <td>
                                    <div class="small">
                                        <strong>Telp:</strong> {{ $item->no_telepon ?: '-' }}<br>
                                        <strong>Alamat:</strong> {{ $item->alamat ?: '-' }}
                                    </div>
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
                                        class="btn btn-outline-dark btn-sm"
                                        data-bs-toggle="modal"
                                        data-bs-target="#detailModalAdmin{{ $item->id }}">
                                        Lihat Detail
                                    </button>
                                </td>
                                <td>
                                    <form action="{{ route('pengaduan.status', $item->id) }}" method="POST" class="d-flex gap-1">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status_penanganan" class="form-select form-select-sm">
                                            <option value="Menunggu" {{ $item->status_penanganan === 'Menunggu' ? 'selected' : '' }}>Menunggu</option>
                                            <option value="Diproses" {{ $item->status_penanganan === 'Diproses' ? 'selected' : '' }}>Diproses</option>
                                            <option value="Selesai" {{ $item->status_penanganan === 'Selesai' ? 'selected' : '' }}>Selesai</option>
                                        </select>
                                        <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                                    </form>

                                    @if($item->status_penanganan === 'Selesai')
                                        <form action="{{ route('pengaduan.destroy', $item->id) }}" method="POST" class="mt-1"
                                              onsubmit="return confirm('Yakin mau hapus laporan {{ $item->kode_tiket }}? Data yang dihapus tidak bisa dikembalikan.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm w-100">Hapus Laporan</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted py-3">Belum ada data pengaduan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@foreach(($pengaduans ?? []) as $item)
    <div class="modal fade" id="detailModalAdmin{{ $item->id }}" tabindex="-1" aria-hidden="true">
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
                    <p class="mb-1"><strong>Isi Pengaduan:</strong></p>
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