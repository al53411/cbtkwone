<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\JawabanSiswa;
use App\Models\NilaiUjian;
use App\Models\Siswa;
use App\Models\Soal;
use App\Models\Ujian;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UjianController extends Controller
{
    private string $timezone = 'Asia/Jakarta';

    public function verifikasiToken(Request $request)
    {
        $request->validate([
            'token'    => 'required|string|max:10',
            'ujian_id' => 'nullable|integer',
        ], [
            'token.required' => 'Token ujian wajib diisi!',
        ]);

        /** @var Siswa|null $siswa */
        $siswa = Auth::guard('siswa')->user();

        if (!$siswa) {
            return redirect()->route('siswa.login');
        }

        if (!$siswa->kelas_id) {
            return redirect()->route('siswa.dashboard')
                ->withInput()
                ->with('error', 'Data kelas siswa tidak ditemukan. Silakan hubungi proktor/admin.');
        }

        $tokenInput = strtoupper(trim((string) $request->token));
        $now = Carbon::now($this->timezone);

        $queryUjian = Ujian::whereRaw('UPPER(TRIM(token)) = ?', [$tokenInput])
            ->where(function ($query) use ($siswa) {
                $query->where('kelas_id', $siswa->kelas_id)
                    ->orWhereNull('kelas_id');
            });

        if ($request->filled('ujian_id')) {
            $queryUjian->where('id', (int) $request->ujian_id);
        }

        $ujian = $queryUjian->first();

        if (!$ujian) {
            return redirect()->route('siswa.dashboard')
                ->withInput()
                ->with('error', 'Token ujian tidak ditemukan atau ujian tersebut bukan untuk kelas Anda.');
        }

        if ($ujian->status !== 'aktif') {
            return redirect()->route('siswa.dashboard')
                ->withInput()
                ->with('error', "Ujian '{$ujian->nama_ujian}' saat ini berstatus " . strtoupper((string) $ujian->status) . ' (belum aktif / sudah ditutup).');
        }

        if (!empty($ujian->waktu_mulai)) {
            $waktuMulai = Carbon::parse($ujian->getRawOriginal('waktu_mulai') ?? $ujian->waktu_mulai, $this->timezone);
            if ($now->lt($waktuMulai)) {
                return redirect()->route('siswa.dashboard')
                    ->withInput()
                    ->with('error', "Ujian belum dimulai. Jadwal mulai: {$waktuMulai->format('d M Y H:i')} WIB.");
            }
        }

        if (!empty($ujian->waktu_selesai)) {
            $waktuSelesai = Carbon::parse($ujian->getRawOriginal('waktu_selesai') ?? $ujian->waktu_selesai, $this->timezone);
            if ($now->gt($waktuSelesai)) {
                return redirect()->route('siswa.dashboard')
                    ->withInput()
                    ->with('error', "Waktu pelaksanaan ujian sudah berakhir pada {$waktuSelesai->format('d M Y H:i')} WIB.");
            }
        }

        $riwayat = NilaiUjian::where('siswa_id', $siswa->id)
            ->where('ujian_id', $ujian->id)
            ->first();

        if ($riwayat && ($riwayat->status === 'selesai' || !empty($riwayat->waktu_selesai))) {
            return redirect()->route('siswa.dashboard')
                ->with('error', 'Anda sudah menyelesaikan sesi ujian ini.');
        }

        if (!$riwayat) {
            $this->buatPengerjaanAwal($siswa->id, $ujian->id, $now);
        }

        session(['current_ujian_id' => $ujian->id]);
        session()->save();

        return redirect()->route('siswa.ujian.mulai')
            ->with('success', 'Token valid! Selamat mengerjakan.');
    }

    public function mulai(Request $request)
    {
        $this->ensureJawabanDanNilaiColumns();

        /** @var Siswa|null $siswa */
        $siswa = Auth::guard('siswa')->user();

        if (!$siswa) {
            return redirect()->route('siswa.login');
        }

        $ujianId = $this->resolveActiveUjianId($request, (int) $siswa->id);

        if (!$ujianId) {
            return redirect()->route('siswa.dashboard')
                ->with('error', 'Silakan masukkan token ujian terlebih dahulu.');
        }

        $ujian = Ujian::with(['mapel', 'kelas'])->find($ujianId);

        if (!$ujian) {
            session()->forget('current_ujian_id');
            return redirect()->route('siswa.dashboard')
                ->with('error', 'Data sesi ujian tidak ditemukan.');
        }

        $now = Carbon::now($this->timezone);
        $pengerjaan = NilaiUjian::where('siswa_id', $siswa->id)
            ->where('ujian_id', $ujian->id)
            ->first();

        if ($pengerjaan && ($pengerjaan->status === 'selesai' || !empty($pengerjaan->waktu_selesai))) {
            session()->forget('current_ujian_id');
            return redirect()->route('siswa.dashboard')
                ->with('error', 'Anda sudah menyelesaikan ujian ini.');
        }

        if (!$pengerjaan) {
            $pengerjaan = $this->buatPengerjaanAwal((int) $siswa->id, (int) $ujian->id, $now);
        }

        session(['current_ujian_id' => $ujian->id]);

        $sisaDetik = $this->hitungSisaDetik($ujian, $pengerjaan, $now);
        $soals = $this->getOrderedSoals($ujian, (int) $siswa->kelas_id, true, (int) $siswa->id);

        $soals->each(function (Soal $item): void {
            $item->setAttribute('tipe_normalized', $this->detectTipeSoal($item));
        });

        [$jawabanExisting, $jawabanTersimpan] = $this->muatJawabanSiswa((int) $siswa->id, (int) $ujian->id);
        $bebasNavigasiBagian = true;

        return response()
            ->view('siswa.ujian.mulai', compact(
                'siswa',
                'ujian',
                'soals',
                'jawabanExisting',
                'jawabanTersimpan',
                'pengerjaan',
                'sisaDetik',
                'bebasNavigasiBagian'
            ))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }

    public function simpanJawaban(Request $request)
    {
        $this->ensureJawabanDanNilaiColumns();

        $request->validate([
            'ujian_id' => 'required|integer|exists:ujians,id',
            'soal_id'  => 'required|integer|exists:soals,id',
            'jawaban'  => 'nullable',
        ]);

        /** @var Siswa|null $siswa */
        $siswa = Auth::guard('siswa')->user();
        if (!$siswa) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Sesi siswa tidak ditemukan.',
            ], 401);
        }

        $ujianId = (int) $request->ujian_id;
        $soal = Soal::findOrFail((int) $request->soal_id);

        $tipe = $this->detectTipeSoal($soal);
        $rawJawaban = $request->input('jawaban');
        $payloadSimpan = [
            'is_benar' => 0,
        ];

        if ($tipe === 'menjodohkan') {
            $arrJawaban = $this->normalizeArrayJawaban($rawJawaban);
            $kunciPasangan = $this->extractPasanganSoal($soal);

            $totalPasangan = count($kunciPasangan);
            $cocok = 0;

            foreach ($kunciPasangan as $pair) {
                if (!is_array($pair)) {
                    continue;
                }
                $kiri = trim((string) ($pair['kiri'] ?? ''));
                $kananBenar = trim((string) ($pair['kanan'] ?? ''));
                $jawabSiswa = trim((string) ($arrJawaban[$kiri] ?? ''));

                if ($kiri !== '' && $kananBenar !== '' && mb_strtolower($jawabSiswa) === mb_strtolower($kananBenar)) {
                    $cocok++;
                }
            }

            $payloadSimpan['jawaban'] = null;
            $payloadSimpan['jawaban_teks'] = json_encode($arrJawaban, JSON_UNESCAPED_UNICODE);
            $payloadSimpan['is_benar'] = ($totalPasangan > 0 && $cocok === $totalPasangan) ? 1 : 0;
        } elseif ($tipe === 'esai') {
            $payloadSimpan['jawaban'] = null;
            $payloadSimpan['jawaban_teks'] = trim((string) ($rawJawaban ?? ''));
            $payloadSimpan['is_benar'] = 0;
        } else {
            $huruf = strtoupper(trim((string) ($rawJawaban ?? '')));
            $kunci = strtoupper(trim((string) ($soal->kunci_jawaban ?? '')));
            $isBenar = ($huruf !== '' && $kunci !== '' && $huruf === $kunci) ? 1 : 0;

            $payloadSimpan['jawaban'] = $huruf !== '' ? mb_substr($huruf, 0, 10) : null;
            $payloadSimpan['jawaban_teks'] = null;
            $payloadSimpan['is_benar'] = $isBenar;
        }

        $existing = DB::table('jawaban_siswas')
            ->where('siswa_id', $siswa->id)
            ->where('ujian_id', $ujianId)
            ->where('soal_id', $soal->id)
            ->first();

        if ($existing) {
            DB::table('jawaban_siswas')
                ->where('id', $existing->id)
                ->update(array_merge($payloadSimpan, [
                    'updated_at' => now(),
                ]));
        } else {
            DB::table('jawaban_siswas')->insert(array_merge([
                'siswa_id'   => $siswa->id,
                'ujian_id'   => $ujianId,
                'soal_id'    => $soal->id,
                'created_at' => now(),
                'updated_at' => now(),
            ], $payloadSimpan));
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Jawaban berhasil disimpan',
        ]);
    }

    public function selesaiUjian(Request $request)
    {
        $this->ensureJawabanDanNilaiColumns();

        $request->validate([
            'ujian_id' => 'required|integer|exists:ujians,id',
        ]);

        /** @var Siswa|null $siswa */
        $siswa = Auth::guard('siswa')->user();
        if (!$siswa) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Sesi siswa tidak ditemukan.',
            ], 401);
        }

        $ujian = Ujian::findOrFail((int) $request->ujian_id);
        $soals = $this->getOrderedSoals($ujian, (int) $siswa->kelas_id, false, (int) $siswa->id);
        $totalSoal = $soals->count();

        $jawabans = JawabanSiswa::where('siswa_id', $siswa->id)
            ->where('ujian_id', $ujian->id)
            ->get()
            ->keyBy('soal_id');

        $jumlahBenar = 0;
        $jumlahSalah = 0;
        $jumlahTerjawab = 0;

        $totalPg = 0;
        $benarPg = 0;
        $totalJodoh = 0;
        $benarJodoh = 0;
        $totalEsai = 0;
        $skorEsaiTotal = 0.0;

        foreach ($soals as $s) {
            $tipe = $this->detectTipeSoal($s);
            $jw = $jawabans->get($s->id);
            $teksJawab = $jw ? trim((string) ($jw->jawaban_teks ?? $jw->jawaban ?? '')) : '';
            $terjawab = ($teksJawab !== '' && $teksJawab !== '[]' && $teksJawab !== '{}');

            if ($terjawab) {
                $jumlahTerjawab++;
            }

            if ($tipe === 'menjodohkan') {
                $totalJodoh++;
                if ($terjawab && (int) ($jw->is_benar ?? 0) === 1) {
                    $benarJodoh++;
                    $jumlahBenar++;
                } else {
                    $jumlahSalah++;
                }
            } elseif ($tipe === 'esai') {
                $totalEsai++;
                if ($jw && isset($jw->skor_esai) && is_numeric($jw->skor_esai)) {
                    $skorEsaiTotal += (float) $jw->skor_esai;
                    if ((float) $jw->skor_esai > 0) {
                        $jumlahBenar++;
                    } else {
                        $jumlahSalah++;
                    }
                }
            } else {
                $totalPg++;
                if ($terjawab && (int) ($jw->is_benar ?? 0) === 1) {
                    $benarPg++;
                    $jumlahBenar++;
                } else {
                    $jumlahSalah++;
                }
            }
        }

        $tidakDijawab = max(0, $totalSoal - $jumlahTerjawab);

        $bobotPg    = (float) ($ujian->bobot_pg ?? 100);
        $bobotJodoh = (float) ($ujian->bobot_menjodohkan ?? 0);
        $bobotEsai  = (float) ($ujian->bobot_esai ?? 0);

        $nilaiPg    = $totalPg > 0 ? ($benarPg / $totalPg) * $bobotPg : 0.0;
        $nilaiJodoh = $totalJodoh > 0 ? ($benarJodoh / $totalJodoh) * $bobotJodoh : 0.0;
        $nilaiEsai  = ($totalEsai > 0 && $bobotEsai > 0)
            ? ($skorEsaiTotal / ($totalEsai * 100)) * $bobotEsai
            : $skorEsaiTotal;

        $nilaiAkhir = ($bobotPg + $bobotJodoh + $bobotEsai) > 0
            ? ($nilaiPg + $nilaiJodoh + $nilaiEsai)
            : ($totalSoal > 0 ? ($jumlahBenar / $totalSoal) * 100 : 0.0);

        $nilaiBulat = round($nilaiAkhir, 2);

        $nilaiData = [
            'jumlah_benar'  => $jumlahBenar,
            'jumlah_salah'  => $jumlahSalah,
            'tidak_dijawab' => $tidakDijawab,
            'nilai'         => $nilaiBulat,
            'waktu_selesai' => Carbon::now($this->timezone),
            'status'        => 'selesai',
        ];

        if (Schema::hasColumn('nilai_ujians', 'nilai_pg')) {
            $nilaiData['nilai_pg'] = round($nilaiPg, 2);
        }
        if (Schema::hasColumn('nilai_ujians', 'nilai_menjodohkan')) {
            $nilaiData['nilai_menjodohkan'] = round($nilaiJodoh, 2);
        }
        if (Schema::hasColumn('nilai_ujians', 'nilai_esai')) {
            $nilaiData['nilai_esai'] = round($nilaiEsai, 2);
        }
        if (Schema::hasColumn('nilai_ujians', 'status_kkm')) {
            $kkm = (float) ($ujian->kkm ?? 75);
            $nilaiData['status_kkm'] = $nilaiBulat >= $kkm ? 'TUNTAS' : 'REMEDIAL';
        }

        NilaiUjian::updateOrCreate(
            [
                'siswa_id' => $siswa->id,
                'ujian_id' => $ujian->id,
            ],
            $nilaiData
        );

        session()->forget('current_ujian_id');

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Ujian selesai, nilai berhasil dihitung.',
                'data'    => [
                    'nilai'         => $nilaiBulat,
                    'jumlah_benar'  => $jumlahBenar,
                    'jumlah_salah'  => $jumlahSalah,
                    'tidak_dijawab' => $tidakDijawab,
                ],
            ]);
        }

        return redirect()->route('siswa.dashboard')
            ->with('success', 'Ujian selesai, nilai berhasil disimpan.');
    }

    private function buatPengerjaanAwal(int $siswaId, int $ujianId, Carbon $now): NilaiUjian
    {
        $dataAwal = [
            'siswa_id'      => $siswaId,
            'ujian_id'      => $ujianId,
            'status'        => 'mengerjakan',
            'jumlah_benar'  => 0,
            'jumlah_salah'  => 0,
            'tidak_dijawab' => 0,
            'nilai'         => 0,
        ];

        if (Schema::hasColumn('nilai_ujians', 'waktu_mulai')) {
            $dataAwal['waktu_mulai'] = $now;
        }

        return NilaiUjian::create($dataAwal);
    }

    private function resolveActiveUjianId(Request $request, int $siswaId): ?int
    {
        $ujianId = session('current_ujian_id') ?: $request->query('ujian_id');

        if (!$ujianId) {
            $sesiBerjalan = NilaiUjian::where('siswa_id', $siswaId)
                ->where('status', 'mengerjakan')
                ->whereNull('waktu_selesai')
                ->orderByDesc('id')
                ->first();

            if ($sesiBerjalan) {
                $ujianId = $sesiBerjalan->ujian_id;
                session(['current_ujian_id' => $ujianId]);
            }
        }

        return $ujianId ? (int) $ujianId : null;
    }

    private function hitungSisaDetik(Ujian $ujian, NilaiUjian $pengerjaan, Carbon $now): int
    {
        $durasiDetik = max(60, ((int) ($ujian->durasi ?? 90)) * 60);

        if (empty($pengerjaan->waktu_mulai)) {
            return $durasiDetik;
        }

        $mulaiSiswa = Carbon::parse($pengerjaan->getRawOriginal('waktu_mulai') ?? $pengerjaan->waktu_mulai, $this->timezone);
        $akhirPengerjaan = $mulaiSiswa->copy()->addSeconds($durasiDetik);

        if (!empty($ujian->waktu_selesai)) {
            $batasSesi = Carbon::parse($ujian->getRawOriginal('waktu_selesai') ?? $ujian->waktu_selesai, $this->timezone);
            if ($batasSesi->lt($akhirPengerjaan)) {
                $akhirPengerjaan = $batasSesi;
            }
        }

        return max(0, (int) $now->diffInSeconds($akhirPengerjaan, false));
    }

    /**
     * @return array{0: Collection, 1: array<int, mixed>}
     */
    private function muatJawabanSiswa(int $siswaId, int $ujianId): array
    {
        $jawabanExisting = JawabanSiswa::where('siswa_id', $siswaId)
            ->where('ujian_id', $ujianId)
            ->get()
            ->keyBy('soal_id');

        $jawabanTersimpan = [];
        foreach ($jawabanExisting as $soalId => $row) {
            $raw = ($row->jawaban_teks !== null && $row->jawaban_teks !== '')
                ? $row->jawaban_teks
                : $row->jawaban;

            if ($raw === null || $raw === '') {
                continue;
            }

            if (is_string($raw)) {
                $decoded = json_decode($raw, true);
                $jawabanTersimpan[(int) $soalId] = (json_last_error() === JSON_ERROR_NONE && is_array($decoded))
                    ? $decoded
                    : $raw;
            } else {
                $jawabanTersimpan[(int) $soalId] = $raw;
            }
        }

        return [$jawabanExisting, $jawabanTersimpan];
    }

    /**
     * @return array<string, string>
     */
    private function normalizeArrayJawaban(mixed $rawJawaban): array
    {
        if (is_array($rawJawaban)) {
            return $rawJawaban;
        }

        if (is_string($rawJawaban) && $rawJawaban !== '') {
            $decoded = json_decode($rawJawaban, true);
            return is_array($decoded) ? $decoded : [];
        }

        return [];
    }

    /**
     * @return array<int, mixed>
     */
    private function extractPasanganSoal(Soal $soal): array
    {
        if (method_exists($soal, 'getPasanganList')) {
            $list = $soal->getPasanganList();
            return is_array($list) ? $list : [];
        }

        $raw = $soal->pasangan_menjodohkan;

        if (is_array($raw)) {
            return $raw;
        }

        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            return is_array($decoded) ? $decoded : [];
        }

        return [];
    }

    private function detectTipeSoal(Soal $soal): string
    {
        if (method_exists($soal, 'getTipeNormalized')) {
            $t = strtolower(trim((string) $soal->getTipeNormalized()));
            return in_array($t, ['essay', 'uraian', 'esai'], true) ? 'esai'
                : (in_array($t, ['jodohkan', 'match', 'menjodohkan'], true) ? 'menjodohkan' : 'pg');
        }

        $raw = strtolower(trim((string) ($soal->tipe_soal ?? $soal->tipe ?? 'pg')));
        if (in_array($raw, ['essay', 'uraian', 'esai'], true)) {
            return 'esai';
        }
        if (in_array($raw, ['jodohkan', 'match', 'menjodohkan'], true)) {
            return 'menjodohkan';
        }

        return 'pg';
    }

    /**
     * @return array<int, string>
     */
    private function getTipeAktifList(Ujian $ujian): array
    {
        $rawList = method_exists($ujian, 'getTipeSoalAktif')
            ? (array) $ujian->getTipeSoalAktif()
            : ['pg', 'menjodohkan', 'esai'];

        $normalized = [];
        foreach ($rawList as $t) {
            $val = strtolower(trim((string) $t));
            if (in_array($val, ['essay', 'uraian', 'esai'], true)) {
                $val = 'esai';
            } elseif (in_array($val, ['jodohkan', 'match', 'menjodohkan'], true)) {
                $val = 'menjodohkan';
            } elseif ($val === '') {
                $val = 'pg';
            }
            if (!in_array($val, $normalized, true)) {
                $normalized[] = $val;
            }
        }

        return !empty($normalized) ? $normalized : ['pg', 'menjodohkan', 'esai'];
    }

    private function getOrderedSoals(Ujian $ujian, int $kelasId, bool $applyOrdering = true, int $siswaId = 0): Collection
    {
        $targetKelasId = $ujian->kelas_id ?: $kelasId;
        $tipeAktif = $this->getTipeAktifList($ujian);
        $kodeSoalTarget = trim((string) ($ujian->kode_soal ?? ''));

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

        $collection = $querySoal->get();

        if (!$applyOrdering) {
            return $collection->values();
        }

        $isAcak = ($ujian->acak_soal == 1 || $ujian->acak_soal === true || $ujian->acak_soal === 'true' || (string) $ujian->acak_soal === '1');
        $ordered = collect();

        foreach ($tipeAktif as $tipe) {
            $group = $collection->filter(fn(Soal $item) => $this->detectTipeSoal($item) === $tipe)->values();

            if ($isAcak) {
                $seed = crc32($ujian->id . '-' . $siswaId . '-' . $tipe);
                $group = $this->shuffleDeterministik($group, $seed);
            } else {
                $group = $group->sortBy(function (Soal $item): array {
                    return [
                        is_numeric($item->nomor_soal) ? (int) $item->nomor_soal : PHP_INT_MAX,
                        (int) $item->id,
                    ];
                })->values();
            }

            $ordered = $ordered->concat($group);
        }

        return $ordered->values();
    }

    private function shuffleDeterministik(Collection $items, int $seed): Collection
    {
        $list = $items->all();
        $count = count($list);

        if ($count <= 1) {
            return collect($list);
        }

        $s = $seed % 2147483647;
        if ($s <= 0) {
            $s += 2147483646;
        }

        for ($i = $count - 1; $i > 0; $i--) {
            $s = ($s * 16807) % 2147483647;
            $j = $s % ($i + 1);
            [$list[$i], $list[$j]] = [$list[$j], $list[$i]];
        }

        return collect($list);
    }

    private function ensureJawabanDanNilaiColumns(): void
    {
        if (Cache::get('cbt_columns_ensured_v2')) {
            return;
        }

        if (Schema::hasTable('jawaban_siswas')) {
            Schema::table('jawaban_siswas', function (Blueprint $table) {
                if (!Schema::hasColumn('jawaban_siswas', 'jawaban_teks')) {
                    $table->longText('jawaban_teks')->nullable();
                }
                if (!Schema::hasColumn('jawaban_siswas', 'skor_esai')) {
                    $table->decimal('skor_esai', 5, 2)->nullable();
                }
            });
        }

        if (Schema::hasTable('nilai_ujians')) {
            Schema::table('nilai_ujians', function (Blueprint $table) {
                if (!Schema::hasColumn('nilai_ujians', 'waktu_mulai')) {
                    $table->timestamp('waktu_mulai')->nullable();
                }
                if (!Schema::hasColumn('nilai_ujians', 'nilai_pg')) {
                    $table->decimal('nilai_pg', 5, 2)->default(0);
                }
                if (!Schema::hasColumn('nilai_ujians', 'nilai_menjodohkan')) {
                    $table->decimal('nilai_menjodohkan', 5, 2)->default(0);
                }
                if (!Schema::hasColumn('nilai_ujians', 'nilai_esai')) {
                    $table->decimal('nilai_esai', 5, 2)->default(0);
                }
                if (!Schema::hasColumn('nilai_ujians', 'status_kkm')) {
                    $table->string('status_kkm', 20)->nullable();
                }
            });
        }

        Cache::put('cbt_columns_ensured_v2', true, now()->addHours(24));
    }
}