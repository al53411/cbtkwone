<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Rekap Nilai - {{ $ujian->nama_ujian ?? 'Semua Sesi Ujian' }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @page {
            size: A4 portrait;
            margin: 15mm;
        }

        @media print {
            body {
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
                padding: 0 !important;
            }

            .no-print {
                display: none !important;
            }

            thead {
                display: table-header-group;
            }

            tr {
                break-inside: avoid;
            }
        }

        body {
            font-family: 'Times New Roman', Times, serif;
        }
    </style>
</head>

@php
    $kkmNilai = (float) ($ujian->kkm ?? 75.00);
    $waktuCetak = \Carbon\Carbon::now('Asia/Jakarta');
    $bulanIndo = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember'
    ];
    $tanggalIndo = $waktuCetak->format('d') . ' ' . $bulanIndo[(int) $waktuCetak->format('n')] . ' ' . $waktuCetak->format('Y');
@endphp

<body class="bg-white text-slate-900 p-8" onload="window.print()">

    <!-- Tombol Aksi (Hilang saat diprint) -->
    <div
        class="no-print mb-6 flex items-center justify-between gap-2 bg-slate-100 p-3 rounded-lg border border-slate-300 font-sans">
        <button onclick="window.close()"
            class="px-3.5 py-2 bg-white border border-slate-300 text-slate-700 text-xs font-bold rounded-md hover:bg-slate-200 cursor-pointer">
            &larr; Tutup Tab
        </button>
        <button onclick="window.print()"
            class="px-4 py-2 bg-blue-700 text-white text-xs font-bold rounded-md hover:bg-blue-800 cursor-pointer">
            Cetak Ulang / Simpan PDF
        </button>
    </div>

    <!-- Kop Laporan Resmi -->
    <div class="text-center border-b-2 border-slate-900 pb-4 mb-5">
        <h2 class="text-base font-bold uppercase tracking-wider">Laporan Hasil Evaluasi / Ujian Peserta Didik</h2>
        <h1 class="text-xl font-black uppercase tracking-wide mt-1">Sistem CBT Sekolah &bull; MAHESAPP</h1>
        <p class="text-xs text-slate-600 mt-1">Dokumen Rekapitulasi Nilai Resmi Berbasis Komputer</p>
    </div>

    <!-- Detail Ujian -->
    <div class="mb-5 grid grid-cols-2 text-xs gap-y-1.5 gap-x-4 bg-slate-50 p-4 border border-slate-300">
        <div><b>Nama Ujian:</b> {{ $ujian->nama_ujian ?? 'Semua Sesi Ujian' }}</div>
        <div><b>Mata Pelajaran:</b> {{ $ujian->mapel->nama_mapel ?? 'Semua Mata Pelajaran' }}</div>
        <div>
            <b>Kelas / Paket Soal:</b>
            {{ $ujian->kelas->nama_kelas ?? 'Semua Kelas' }}
            @if(!empty($ujian?->kode_soal))
                <span class="font-mono font-bold">({{ $ujian->kode_soal }})</span>
            @endif
        </div>
        <div>
            <b>Token / KKM:</b>
            {{ $ujian->token ?? '-' }} &bull; KKM: <b>{{ number_format($kkmNilai, 0) }}</b>
        </div>
        <div class="col-span-2 text-[11px] text-slate-600 border-t border-slate-200 pt-1.5 mt-0.5">
            <b>Waktu Cetak:</b> {{ $waktuCetak->format('d/m/Y H:i') }} WIB
            &bull; <b>Total Peserta:</b> {{ $rekapNilais->count() }} Siswa
        </div>
    </div>

    <!-- Tabel Rekap -->
    <table class="w-full text-left text-xs border-collapse border border-slate-400">
        <thead>
            <tr class="bg-slate-200 text-slate-900 uppercase">
                <th class="border border-slate-400 py-2 px-2.5 text-center w-9">No</th>
                <th class="border border-slate-400 py-2 px-2.5">Nama Siswa</th>
                <th class="border border-slate-400 py-2 px-2.5">NISN</th>
                @if(!$ujian)
                    <th class="border border-slate-400 py-2 px-2.5">Ujian / Mapel</th>
                @endif
                <th class="border border-slate-400 py-2 px-2 text-center w-14">Benar</th>
                <th class="border border-slate-400 py-2 px-2 text-center w-14">Salah</th>
                <th class="border border-slate-400 py-2 px-2 text-center w-14">Kosong</th>
                <th class="border border-slate-400 py-2 px-2.5 text-center w-20">Nilai Akhir</th>
                <th class="border border-slate-400 py-2 px-2.5 text-center w-24">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rekapNilais as $index => $item)
                @php
                    $kkmItem = (float) ($item->ujian->kkm ?? $kkmNilai);
                    $nilaiSiswa = (float) ($item->nilai ?? 0);
                    $isTuntas = $nilaiSiswa >= $kkmItem;
                @endphp
                <tr>
                    <td class="border border-slate-400 py-1.5 px-2.5 text-center">{{ $index + 1 }}</td>
                    <td class="border border-slate-400 py-1.5 px-2.5 font-bold">
                        {{ $item->siswa->nama_siswa ?? ($item->siswa->nama ?? ($item->siswa->nama_lengkap ?? '-')) }}
                        @if(!empty($item->siswa->kelas->nama_kelas))
                            <span
                                class="block text-[10px] font-normal text-slate-600">{{ $item->siswa->kelas->nama_kelas }}</span>
                        @endif
                    </td>
                    <td class="border border-slate-400 py-1.5 px-2.5 font-mono">{{ $item->siswa->nisn ?? '-' }}</td>
                    @if(!$ujian)
                        <td class="border border-slate-400 py-1.5 px-2.5">
                            <span class="font-semibold block">{{ $item->ujian->nama_ujian ?? '-' }}</span>
                            <span class="text-[10px] text-slate-600">{{ $item->ujian->mapel->nama_mapel ?? '' }}</span>
                        </td>
                    @endif
                    <td class="border border-slate-400 py-1.5 px-2 text-center text-emerald-700 font-bold">
                        {{ (int) ($item->jumlah_benar ?? 0) }}
                    </td>
                    <td class="border border-slate-400 py-1.5 px-2 text-center text-rose-700 font-bold">
                        {{ (int) ($item->jumlah_salah ?? 0) }}
                    </td>
                    <td class="border border-slate-400 py-1.5 px-2 text-center text-amber-700 font-bold">
                        {{ (int) ($item->tidak_dijawab ?? 0) }}
                    </td>
                    <td class="border border-slate-400 py-1.5 px-2.5 text-center font-black">
                        {{ number_format($nilaiSiswa, 2) }}
                    </td>
                    <td
                        class="border border-slate-400 py-1.5 px-2.5 text-center font-bold {{ $isTuntas ? 'text-emerald-800' : 'text-rose-800' }}">
                        {{ $isTuntas ? 'TUNTAS' : 'REMEDIAL' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $ujian ? 8 : 9 }}"
                        class="border border-slate-400 py-6 text-center text-slate-500 italic">
                        Tidak ada data peserta ujian yang ditemukan.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Tanda Tangan / Pengesahan -->
    <div class="mt-10 flex justify-between text-xs pt-4 px-4">
        <div class="text-center">
            <p>Mengetahui,</p>
            <p class="font-bold">Kepala Sekolah / Administrator</p>
            <div class="h-16"></div>
            <p class="border-b border-slate-900 inline-block px-14">&nbsp;</p>
            <p class="mt-1">NIP. ........................................</p>
        </div>
        <div class="text-center">
            <p>{{ $tanggalIndo }}</p>
            <p class="font-bold">Proktor / Panitia Ujian</p>
            <div class="h-16"></div>
            <p class="border-b border-slate-900 inline-block px-14">&nbsp;</p>
            <p class="mt-1">NIP. ........................................</p>
        </div>
    </div>

</body>

</html>