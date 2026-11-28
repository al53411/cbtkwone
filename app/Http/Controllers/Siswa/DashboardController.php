<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Ujian;
use App\Models\Soal;
use App\Models\NilaiUjian;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $siswa = Auth::guard('siswa')->user();

        if (!$siswa) {
            return redirect()->route('siswa.login');
        }

        $sekarang = Carbon::now('Asia/Jakarta');

        // Muat relasi mapel & kelas dengan aman
        $relasi = [];
        if (method_exists(Ujian::class, 'mapel')) {
            $relasi[] = 'mapel';
        }
        if (method_exists(Ujian::class, 'kelas')) {
            $relasi[] = 'kelas';
        }

        // Ambil daftar jadwal ujian khusus kelas siswa atau umum (null)
        $query = Ujian::with($relasi)
            ->where(function ($q) use ($siswa) {
                if (!empty($siswa->kelas_id)) {
                    $q->where('kelas_id', $siswa->kelas_id)
                        ->orWhereNull('kelas_id');
                }
            });

        // Filter juga berdasarkan sekolah siswa jika kolom sekolah_id tersedia
        if (!empty($siswa->sekolah_id) && Schema::hasColumn('ujians', 'sekolah_id')) {
            $query->where(function ($q) use ($siswa) {
                $q->where('sekolah_id', $siswa->sekolah_id)
                    ->orWhereNull('sekolah_id');
            });
        }

        // Urutkan jadwal: yang berstatus 'aktif' di atas, lalu urut berdasarkan waktu_mulai
        if (Schema::hasColumn('ujians', 'waktu_mulai')) {
            $query->orderByRaw("CASE WHEN status = 'aktif' THEN 0 ELSE 1 END")
                ->orderBy('waktu_mulai', 'asc');
        } else {
            $query->orderByRaw("CASE WHEN status = 'aktif' THEN 0 ELSE 1 END")
                ->latest();
        }

        // Hitung jumlah soal akurat per sesi ujian (sesuai kode_soal, mapel, kelas, dan tipe soal aktif)
        $ujianAktif = $query->get()->map(function ($ujian) use ($siswa) {
            $jumlahSoal = $this->hitungJumlahSoalUjian($ujian, (int) $siswa->kelas_id);
            $ujian->jumlah_soal = $jumlahSoal;
            $ujian->total_soal = $jumlahSoal;
            $ujian->soals_count = $jumlahSoal;
            return $ujian;
        });

        // Ambil riwayat pengerjaan siswa ini lengkap dengan relasi ujian & mapel
        $riwayatList = collect();
        if (class_exists(NilaiUjian::class)) {
            $relasiNilai = ['ujian'];
            if (method_exists(Ujian::class, 'mapel')) {
                $relasiNilai[] = 'ujian.mapel';
            }

            $riwayatList = NilaiUjian::with($relasiNilai)
                ->where('siswa_id', $siswa->id)
                ->orderByDesc('updated_at')
                ->get()
                ->map(function ($item) {
                    $ujian = $item->ujian;

                    // Cek status rilis nilai dari pengaturan SuperAdmin (kolom tampilkan_nilai)
                    $isDirilis = $ujian && (
                        method_exists($ujian, 'isNilaiDirilis')
                        ? $ujian->isNilaiDirilis()
                        : (bool) ($ujian->tampilkan_nilai ?? false)
                    );

                    // Sisipkan atribut bantu agar view bisa langsung memakainya dengan aman
                    $item->is_nilai_dirilis = $isDirilis;
                    $item->nilai_tampil     = $isDirilis ? $item->nilai : null;

                    return $item;
                });
        }

        // Tetap sediakan $riwayatPengerjaan (keyBy ujian_id) untuk kartu jadwal ujian aktif
        $riwayatPengerjaan = $riwayatList->keyBy('ujian_id');

        // Deteksi apakah ada sesi ujian yang masih berstatus 'mengerjakan' (misalnya terputus saat ganti mode HP)
        $ujianBerjalan = $riwayatList->first(function ($item) {
            $status = strtolower((string) ($item->status ?? ''));
            return $status === 'mengerjakan'
                && is_null($item->waktu_selesai ?? null)
                && $item->ujian
                && ($item->ujian->status === 'aktif');
        });

        if ($ujianBerjalan) {
            session(['current_ujian_id' => $ujianBerjalan->ujian_id]);
        }

        // Sediakan $riwayatNilais (khusus yang sudah selesai) untuk tabel daftar hasil ujian
        $riwayatNilais = $riwayatList->filter(function ($item) {
            $status = strtolower((string) ($item->status ?? ''));
            return in_array($status, ['selesai', 'finished', 'completed']) || !is_null($item->waktu_selesai ?? null);
        })->values();

        return response()
            ->view('siswa.dashboard', compact(
                'siswa',
                'ujianAktif',
                'riwayatPengerjaan',
                'riwayatNilais',
                'ujianBerjalan',
                'sekarang'
            ))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }

    /**
     * Menghitung jumlah butir soal yang akan dikerjakan siswa berdasarkan
     * kode_soal di Settings, tipe soal aktif, mapel_id, dan kelas_id.
     */
    private function hitungJumlahSoalUjian(Ujian $ujian, int $kelasSiswaId): int
    {
        if (!class_exists(Soal::class) || !Schema::hasTable('soals')) {
            return 0;
        }

        $targetKelasId = $ujian->kelas_id ?: $kelasSiswaId;
        $kodeSoalTarget = trim((string) ($ujian->kode_soal ?? ''));

        $rawList = method_exists($ujian, 'getTipeSoalAktif')
            ? (array) $ujian->getTipeSoalAktif()
            : ['pg', 'menjodohkan', 'esai'];

        $tipeAktif = [];
        foreach ($rawList as $t) {
            $val = strtolower(trim((string) $t));
            if (in_array($val, ['essay', 'uraian', 'esai'], true)) {
                $val = 'esai';
            } elseif (in_array($val, ['jodohkan', 'match', 'menjodohkan'], true)) {
                $val = 'menjodohkan';
            } elseif ($val === '') {
                $val = 'pg';
            }
            if (!in_array($val, $tipeAktif, true)) {
                $tipeAktif[] = $val;
            }
        }
        if (empty($tipeAktif)) {
            $tipeAktif = ['pg', 'menjodohkan', 'esai'];
        }

        $querySoal = Soal::query();

        if ($kodeSoalTarget !== '' && Schema::hasColumn('soals', 'kode_soal')) {
            $querySoal->whereRaw('UPPER(TRIM(kode_soal)) = ?', [mb_strtoupper($kodeSoalTarget)]);
            if (!empty($ujian->mapel_id)) {
                $querySoal->where('mapel_id', $ujian->mapel_id);
            }
        } elseif (Schema::hasColumn('soals', 'ujian_id') && Soal::where('ujian_id', $ujian->id)->exists()) {
            $querySoal->where('ujian_id', $ujian->id);
        } else {
            $querySoal->where('mapel_id', $ujian->mapel_id)
                ->where(function ($q) use ($targetKelasId) {
                    $q->where('kelas_id', $targetKelasId)
                        ->orWhereNull('kelas_id');
                });
        }

        $querySoal->where(function ($q) use ($tipeAktif) {
            if (Schema::hasColumn('soals', 'tipe_soal')) {
                $q->whereIn('tipe_soal', $tipeAktif);
                if (in_array('pg', $tipeAktif, true)) {
                    $q->orWhereNull('tipe_soal')->orWhere('tipe_soal', '');
                }
            } elseif (Schema::hasColumn('soals', 'tipe')) {
                $q->whereIn('tipe', $tipeAktif);
                if (in_array('pg', $tipeAktif, true)) {
                    $q->orWhereNull('tipe')->orWhere('tipe', '');
                }
            } elseif (!in_array('pg', $tipeAktif, true)) {
                $q->whereRaw('1 = 0');
            }
        });

        return (int) $querySoal->count();
    }

    /**
     * Fallback konfirmasi ujian: teruskan ke verifikasiToken agar logika validasi,
     * pencatatan waktu_mulai, dan pemeriksaan sesi 100% seragam.
     */
    public function konfirmasiUjian(Request $request)
    {
        return app(UjianController::class)->verifikasiToken($request);
    }
}
