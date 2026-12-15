<?php

namespace App\Http\Controllers;

use App\Models\Pengaduan;
use App\Services\RandomForestService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PengaduanController extends Controller
{
    private function getDashboardData(RandomForestService $rf, ?string $ownerName = null): array
    {
        $rf->seedSampleDatasetIfEmpty();

        $query = Pengaduan::orderByRaw("FIELD(tingkat_urgensi, 'Tinggi', 'Sedang', 'Rendah')")
            ->latest();

        if ($ownerName !== null && $ownerName !== '') {
            $query->where('nama_pelanggan', $ownerName);
        }

        $pengaduans = $query->get();

        $jumlahTree = DB::table('model_trees')->count();
        $jumlahDataset = DB::table('dataset_latihs')->count();

        return compact('pengaduans', 'jumlahTree', 'jumlahDataset');
    }

    public function index(Request $request, RandomForestService $rf)
    {
        $authName = $request->session()->get('auth_name');
        $data = $this->getDashboardData($rf, $authName);

        return view('pengaduan.index', $data);
    }

    public function adminIndex(RandomForestService $rf)
    {
        $data = $this->getDashboardData($rf, null);

        return view('pengaduan.admin', $data);
    }

    public function trainModel(RandomForestService $rf)
    {
        $totalTree = $rf->train(25, 5, 2);

        return redirect()->route('admin.dashboard')
            ->with('success', "Model Random Forest berhasil dilatih ulang dengan {$totalTree} pohon keputusan.");
    }

    public function store(Request $request, RandomForestService $rf)
    {
        $validated = $request->validate([
            'nama_pelanggan' => 'required|string|max:255',
            'no_telepon' => 'required|string|max:30',
            'alamat' => 'required|string',
            'deskripsi_keluhan' => 'required|string',
            'kategori_gangguan' => 'required|integer|between:1,5',
            'jenis_pelanggan' => 'required|integer|between:1,3',
            'lama_gangguan_jam' => 'required|numeric|min:0',
            'jumlah_pengaduan_ulang' => 'required|integer|min:0',
            'dampak_area' => 'required|integer|between:1,3',
        ]);

        $namaPelanggan = $validated['nama_pelanggan'] ?: ($request->session()->get('auth_name') ?? 'Pelanggan');

        // Mapping kategori 5 (Lainnya) ke 3 (Perangkat) untuk prediksi model
        $kategoriUntukModel = $validated['kategori_gangguan'] == 5 ? 3 : $validated['kategori_gangguan'];

        $payloadPrediksi = array_merge($validated, [
            'nama_pelanggan' => $namaPelanggan,
            'kategori_gangguan' => $kategoriUntukModel,
        ]);

        $prediksi = $rf->predict($payloadPrediksi);

        Pengaduan::create([
            'kode_tiket' => 'TKT-' . strtoupper(Str::random(6)),
            'nama_pelanggan' => $namaPelanggan,
            'no_telepon' => $validated['no_telepon'],
            'alamat' => $validated['alamat'],
            'deskripsi_keluhan' => $validated['deskripsi_keluhan'],
            'kategori_gangguan' => $validated['kategori_gangguan'],
            'jenis_pelanggan' => $validated['jenis_pelanggan'],
            'lama_gangguan_jam' => $validated['lama_gangguan_jam'],
            'jumlah_pengaduan_ulang' => $validated['jumlah_pengaduan_ulang'],
            'dampak_area' => $validated['dampak_area'],
            'tingkat_urgensi' => $prediksi['tingkat_urgensi'],
            'confidence_score' => $prediksi['confidence_score'],
            'status_penanganan' => 'Menunggu',
        ]);

        $redirectRoute = $request->session()->get('auth_role') === 'admin'
            ? 'admin.dashboard'
            : 'pengaduan.index';

        return redirect()->route($redirectRoute)
            ->with('success', "Pengaduan dicatat! Urgensi: {$prediksi['tingkat_urgensi']} ({$prediksi['confidence_score']}%).");
    }

    public function updateStatus(Request $request, Pengaduan $pengaduan)
    {
        $request->validate([
            'status_penanganan' => 'required|in:Menunggu,Diproses,Selesai',
        ]);

        $pengaduan->update([
            'status_penanganan' => $request->status_penanganan,
        ]);

        return redirect()->route('admin.dashboard')
            ->with('success', "Status tiket {$pengaduan->kode_tiket} diperbarui menjadi {$request->status_penanganan}.");
    }

    public function destroy(Pengaduan $pengaduan)
    {
        if ($pengaduan->status_penanganan !== 'Selesai') {
            return redirect()->route('admin.dashboard')
                ->with('error', "Tiket {$pengaduan->kode_tiket} belum selesai, tidak bisa dihapus.");
        }

        $kodeTiket = $pengaduan->kode_tiket;
        $pengaduan->delete();

        return redirect()->route('admin.dashboard')
            ->with('success', "Laporan dengan tiket {$kodeTiket} berhasil dihapus.");
    }
}