<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\NilaiUjian;
use App\Models\Siswa;
use App\Models\Soal;
use App\Models\Ujian;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index()
    {
        /** @var Siswa|null $siswa */
        $siswa = Auth::guard('siswa')->user();

        if (!$siswa) {
            return redirect()->route('siswa.login');
        }

        $sekarang = Carbon::now('Asia/Jakarta');
        $relasi = $this->getRelasiUjian();
        $query = $this->buildQueryJadwalUjian($siswa, $relasi);

        $ujianAktif = $query->get()->map(function (Ujian $ujian) use ($siswa): Ujian {
            $jumlahSoal = $this->hitungJumlahSoalUjian($ujian, (int) $siswa->kelas_id);
            $ujian->setAttribute('jumlah_soal', $jumlahSoal);
            $ujian->setAttribute('total_soal', $jumlahSoal);
            $ujian->setAttribute('soals_count', $jumlahSoal);

            return $ujian;
        });

        $riwayatList = $this->muatRiwayatNilaiSiswa((int) $siswa->id);
        $riwayatPengerjaan = $riwayatList->keyBy('ujian_id');

        /** @var NilaiUjian|null $ujianBerjalan */
        $ujianBerjalan = $riwayatList->first(function (NilaiUjian $item): bool {
            $status = strtolower((string) ($item->status ?? ''));
            /** @var Ujian|null $ujian */
            $ujian = $item->ujian;

            return $status === 'mengerjakan'
                && is_null($item->waktu_selesai ?? null)
                && $ujian !== null
                && ($ujian->status === 'aktif');
        });

        if ($ujianBerjalan) {
            session(['current_ujian_id' => $ujianBerjalan->ujian_id]);
        }

        $riwayatNilais = $riwayatList->filter(function (NilaiUjian $item): bool {
            $status = strtolower((string) ($item->status ?? ''));

            return in_array($status, ['selesai', 'finished', 'completed'], true)
                || !is_null($item->waktu_selesai ?? null);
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
     * Fallback konfirmasi ujian: teruskan ke verifikasiToken agar logika validasi,
     * pencatatan waktu_mulai, dan pemeriksaan sesi 100% seragam.
     */
    public function konfirmasiUjian(Request $request)
    {
        return app(UjianController::class)->verifikasiToken($request);
    }

    /**
     * @return array<int, string>
     */
    private function getRelasiUjian(): array
    {
        $relasi = [];
        if (method_exists(Ujian::class, 'mapel')) {
            $relasi[] = 'mapel';
        }
        if (method_exists(Ujian::class, 'kelas')) {
            $relasi[] = 'kelas';
        }

        return $relasi;
    }

    /**
     * @param array<int, string> $relasi
     */
    private function buildQueryJadwalUjian(Siswa $siswa, array $relasi): Builder
    {
        $query = Ujian::with($relasi)
            ->where(function (Builder $q) use ($siswa): void {
                if (!empty($siswa->kelas_id)) {
                    $q->where('kelas_id', $siswa->kelas_id)
                        ->orWhereNull('kelas_id');
                }
            });

        if (!empty($siswa->sekolah_id) && Schema::hasColumn('ujians', 'sekolah_id')) {
            $query->where(function (Builder $q) use ($siswa): void {
                $q->where('sekolah_id', $siswa->sekolah_id)
                    ->orWhereNull('sekolah_id');
            });
        }

        if (Schema::hasColumn('ujians', 'waktu_mulai')) {
            $query->orderByRaw("CASE WHEN status = 'aktif' THEN 0 ELSE 1 END")
                ->orderBy('waktu_mulai', 'asc');
        } else {
            $query->orderByRaw("CASE WHEN status = 'aktif' THEN 0 ELSE 1 END")
                ->latest();
        }

        return $query;
    }

    private function muatRiwayatNilaiSiswa(int $siswaId)
    {
        if (!class_exists(NilaiUjian::class)) {
            return collect();
        }

        $relasiNilai = ['ujian'];
        if (method_exists(Ujian::class, 'mapel')) {
            $relasiNilai[] = 'ujian.mapel';
        }

        return NilaiUjian::with($relasiNilai)
            ->where('siswa_id', $siswaId)
            ->orderByDesc('updated_at')
            ->get()
            ->map(function (NilaiUjian $item): NilaiUjian {
                /** @var Ujian|null $ujian */
                $ujian = $item->ujian;

                $isDirilis = $ujian !== null && (
                    method_exists($ujian, 'isNilaiDirilis')
                    ? $ujian->isNilaiDirilis()
                    : (bool) ($ujian->tampilkan_nilai ?? false)
                );

                $item->setAttribute('is_nilai_dirilis', $isDirilis);
                $item->setAttribute('nilai_tampil', $isDirilis ? $item->nilai : null);

                return $item;
            });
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
                ->where(function (Builder $q) use ($targetKelasId): void {
                    $q->where('kelas_id', $targetKelasId)
                        ->orWhereNull('kelas_id');
                });
        }

        $querySoal->where(function (Builder $q) use ($tipeAktif): void {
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
}