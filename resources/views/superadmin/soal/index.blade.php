@extends('layouts.superadmin')

@section('title', 'Master Bank Soal')
@section('header', 'Master Bank Soal')

@section('content')
    <div class="w-full space-y-6">

        <!-- Header & Action Buttons -->
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="min-w-0">
                <h1 class="text-xl font-bold text-slate-800">Master Bank Soal</h1>
                <p class="text-xs text-slate-500 mt-1">Kelola bank soal Pilihan Ganda, Menjodohkan, dan Esai berdasarkan
                    mata pelajaran serta tingkat kelas.</p>
            </div>

            <div class="flex items-center gap-2 shrink-0 overflow-x-auto pb-1 lg:pb-0">
                <!-- Tombol Hapus Paket / Semua Soal -->
                <button type="button" onclick="document.getElementById('modal-hapus-massal').classList.remove('hidden')"
                    class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-300 whitespace-nowrap shrink-0 transition duration-150 cursor-pointer">
                    <i class="fa-solid fa-trash-can text-sm"></i>
                    <span>Hapus Paket / Semua</span>
                </button>

                <!-- Tombol Pemicu Modal Upload Gambar Soal -->
                <button type="button" onclick="document.getElementById('modal-upload-gambar').classList.remove('hidden')"
                    class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl text-xs font-semibold text-blue-700 bg-blue-100 hover:bg-blue-200 border border-blue-300 whitespace-nowrap shrink-0 transition duration-150 cursor-pointer">
                    <i class="fa-solid fa-image text-sm"></i>
                    <span>Upload Gambar Soal</span>
                </button>

                <a href="{{ route('superadmin.soal.import') }}"
                    class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl text-xs font-semibold text-emerald-700 bg-emerald-100 hover:bg-emerald-200 border border-emerald-300 whitespace-nowrap shrink-0 transition duration-150">
                    <i class="fa-solid fa-file-excel text-sm"></i>
                    <span>Impor Soal</span>
                </a>

                <a href="{{ route('superadmin.soal.create') }}"
                    class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 shadow-md shadow-emerald-600/20 whitespace-nowrap shrink-0 transition duration-150">
                    <i class="fa-solid fa-plus text-sm"></i>
                    <span>Buat Bank Soal</span>
                </a>
            </div>
        </div>

        <!-- Alert Notifikasi -->
        @if (session('success'))
            <div
                class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold flex items-center gap-2">
                <i class="fa-solid fa-circle-check text-sm"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div
                class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold flex items-center gap-2">
                <i class="fa-solid fa-circle-exclamation text-sm"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        <!-- Ringkasan Statistik (5 Kartu: Paket, PG, Menjodohkan, Esai, Mapel) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs flex items-center space-x-3.5">
                <div
                    class="w-11 h-11 rounded-xl bg-emerald-500/10 text-emerald-600 flex items-center justify-center text-lg font-bold shrink-0">
                    <i class="fa-solid fa-folder-open"></i>
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Total Paket</p>
                    <h3 class="text-base font-bold text-slate-800">{{ number_format($totalPaket ?? 0) }} Paket</h3>
                </div>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs flex items-center space-x-3.5">
                <div
                    class="w-11 h-11 rounded-xl bg-blue-500/10 text-blue-600 flex items-center justify-center text-lg font-bold shrink-0">
                    <i class="fa-solid fa-list-check"></i>
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Pilihan Ganda</p>
                    <h3 class="text-base font-bold text-slate-800">{{ number_format($totalPg ?? 0) }} Butir</h3>
                </div>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs flex items-center space-x-3.5">
                <div
                    class="w-11 h-11 rounded-xl bg-indigo-500/10 text-indigo-600 flex items-center justify-center text-lg font-bold shrink-0">
                    <i class="fa-solid fa-arrows-left-right"></i>
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Menjodohkan</p>
                    <h3 class="text-base font-bold text-slate-800">{{ number_format($totalMenjodohkan ?? 0) }} Butir</h3>
                </div>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs flex items-center space-x-3.5">
                <div
                    class="w-11 h-11 rounded-xl bg-amber-500/10 text-amber-600 flex items-center justify-center text-lg font-bold shrink-0">
                    <i class="fa-solid fa-pen-to-square"></i>
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Esai / Uraian</p>
                    <h3 class="text-base font-bold text-slate-800">{{ number_format($totalEsai ?? 0) }} Butir</h3>
                </div>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs flex items-center space-x-3.5">
                <div
                    class="w-11 h-11 rounded-xl bg-purple-500/10 text-purple-600 flex items-center justify-center text-lg font-bold shrink-0">
                    <i class="fa-solid fa-book"></i>
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Mapel Aktif</p>
                    <h3 class="text-base font-bold text-slate-800">{{ number_format($totalMapel ?? 0) }} Mapel</h3>
                </div>
            </div>
        </div>

        <!-- Filter & Pencarian -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
            <form method="GET" action="{{ route('superadmin.soal.index') }}"
                class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">

                <!-- Filter Paket Kode Soal -->
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1.5">Paket / Kode Soal</label>
                    <select name="kode_soal"
                        class="w-full text-xs rounded-xl border-slate-200 bg-slate-50 p-2.5 text-slate-700 focus:bg-white focus:border-emerald-500 focus:ring-emerald-500 transition">
                        <option value="">-- Semua Paket --</option>
                        @foreach ($kodeSoals ?? [] as $kode)
                            <option value="{{ $kode }}" @selected(request('kode_soal') == $kode)>
                                {{ $kode }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Filter Mata Pelajaran -->
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1.5">Mata Pelajaran</label>
                    <select name="mapel_id"
                        class="w-full text-xs rounded-xl border-slate-200 bg-slate-50 p-2.5 text-slate-700 focus:bg-white focus:border-emerald-500 focus:ring-emerald-500 transition">
                        <option value="">-- Semua Mapel --</option>
                        @foreach ($mapels as $mapel)
                            <option value="{{ $mapel->id }}" @selected(request('mapel_id') == $mapel->id)>
                                {{ $mapel->nama_mapel }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Filter Kelas -->
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1.5">Tingkat Kelas</label>
                    <select name="kelas_id"
                        class="w-full text-xs rounded-xl border-slate-200 bg-slate-50 p-2.5 text-slate-700 focus:bg-white focus:border-emerald-500 focus:ring-emerald-500 transition">
                        <option value="">-- Semua Kelas --</option>
                        @foreach ($kelass as $kelas)
                            <option value="{{ $kelas->id }}" @selected(request('kelas_id') == $kelas->id)>
                                {{ $kelas->nama_kelas }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Filter Tipe Soal -->
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1.5">Tipe Soal</label>
                    <select name="tipe"
                        class="w-full text-xs rounded-xl border-slate-200 bg-slate-50 p-2.5 text-slate-700 focus:bg-white focus:border-emerald-500 focus:ring-emerald-500 transition">
                        <option value="">-- Semua Tipe Soal --</option>
                        <option value="pg" @selected(request('tipe') === 'pg')>Pilihan Ganda (PG)</option>
                        <option value="menjodohkan" @selected(request('tipe') === 'menjodohkan')>Menjodohkan</option>
                        <option value="esai" @selected(request('tipe') === 'esai')>Esai / Uraian</option>
                    </select>
                </div>

                <!-- Search Keyword -->
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1.5">Cari Pertanyaan</label>
                    <div class="relative">
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Kata kunci soal..."
                            class="w-full text-xs rounded-xl border-slate-200 bg-slate-50 pl-9 pr-3 py-2.5 text-slate-700 focus:bg-white focus:border-emerald-500 focus:ring-emerald-500 transition">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-3 text-slate-400 text-xs"></i>
                    </div>
                </div>

                <!-- Action Button Filter -->
                <div class="flex items-end space-x-2">
                    <button type="submit"
                        class="flex-1 px-4 py-2.5 bg-slate-900 text-white font-semibold text-xs rounded-xl hover:bg-slate-800 transition cursor-pointer">
                        <i class="fa-solid fa-filter mr-1.5"></i> Filter
                    </button>
                    <a href="{{ route('superadmin.soal.index') }}"
                        class="px-3 py-2.5 bg-slate-100 text-slate-600 font-semibold text-xs rounded-xl hover:bg-slate-200 transition"
                        title="Reset Filter">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                </div>

            </form>
        </div>

        <!-- Tabel Master Bank Soal -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <h2 class="text-sm font-bold text-slate-800">Daftar Butir Bank Soal</h2>
                    <button type="button" id="btn-hapus-terpilih" onclick="submitBulkDelete()"
                        class="hidden inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold transition cursor-pointer">
                        <i class="fa-solid fa-trash-can"></i>
                        <span>Hapus Terpilih (<span id="count-terpilih">0</span>)</span>
                    </button>
                </div>
                <span class="text-xs text-slate-500">
                    Menampilkan <b>{{ $soals->firstItem() ?? 0 }}</b> - <b>{{ $soals->lastItem() ?? 0 }}</b> dari
                    <b>{{ $soals->total() }}</b> soal
                </span>
            </div>

            <form id="form-bulk-delete" action="{{ route('superadmin.soal.bulk-destroy') }}" method="POST" class="hidden">
                @csrf
                @method('DELETE')
                <div id="bulk-delete-inputs"></div>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead
                        class="bg-slate-50/80 text-slate-500 uppercase tracking-wider font-semibold border-b border-slate-100">
                        <tr>
                            <th class="py-3.5 px-3 text-center w-10">
                                <input type="checkbox" id="check-all-soal" onchange="toggleAllSoal(this)"
                                    class="rounded border-slate-300 text-rose-600 focus:ring-rose-500 cursor-pointer">
                            </th>
                            <th class="py-3.5 px-3 text-center w-12">No</th>
                            <th class="py-3.5 px-4">Kode &amp; Pertanyaan Soal</th>
                            <th class="py-3.5 px-4">Mata Pelajaran</th>
                            <th class="py-3.5 px-4">Kelas</th>
                            <th class="py-3.5 px-4 text-center">Tipe &amp; Detail</th>
                            <th class="py-3.5 px-4 text-center w-36">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium">

                        @forelse ($soals as $index => $item)
                            @php
                                $tipeSoal = strtolower($item->tipe_soal ?? $item->tipe ?? 'pg');
                                if ($tipeSoal === 'essay') {
                                    $tipeSoal = 'esai';
                                }
                                $pasanganList = is_string($item->pasangan_menjodohkan ?? null)
                                    ? json_decode($item->pasangan_menjodohkan, true)
                                    : ($item->pasangan_menjodohkan ?? []);
                                $jumlahPasangan = is_array($pasanganList) ? count($pasanganList) : 0;
                            @endphp
                            <tr class="hover:bg-slate-50/50 transition">
                                <td class="py-4 px-3 text-center">
                                    <input type="checkbox" value="{{ $item->id }}" onchange="updateBulkDeleteButton()"
                                        class="check-item-soal rounded border-slate-300 text-rose-600 focus:ring-rose-500 cursor-pointer">
                                </td>

                                <td class="py-4 px-3 text-center font-bold text-slate-400">
                                    {{ $soals->firstItem() + $index }}
                                </td>

                                <td class="py-4 px-4">
                                    <div class="flex items-center gap-2 mb-0.5">
                                        <span class="font-bold text-indigo-600 text-xs">
                                            {{ $item->kode_soal ?? 'SOAL-' . $item->id }}
                                        </span>
                                        @if (!empty($item->gambar) || !empty($item->file_gambar))
                                            <span
                                                class="inline-flex items-center px-1.5 py-0.5 rounded bg-blue-50 text-blue-600 text-[10px] font-semibold"
                                                title="Memiliki Gambar">
                                                <i class="fa-solid fa-image mr-1"></i> Gambar
                                            </span>
                                        @endif
                                    </div>
                                    <span class="text-slate-600 text-xs line-clamp-1">
                                        {!! strip_tags($item->soal) !!}
                                    </span>
                                </td>

                                <td class="py-4 px-4">
                                    <span
                                        class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i class="fa-solid fa-book text-[10px] mr-1.5"></i>
                                        {{ $item->mapel->nama_mapel ?? '-' }}
                                    </span>
                                </td>

                                <td class="py-4 px-4">
                                    <span
                                        class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-100 text-slate-700">
                                        {{ $item->kelas->nama_kelas ?? '-' }}
                                    </span>
                                </td>

                                <td class="py-4 px-4 text-center">
                                    @if ($tipeSoal === 'menjodohkan')
                                        <span
                                            class="uppercase font-bold px-2.5 py-0.5 bg-indigo-50 text-indigo-700 border border-indigo-200 rounded-md text-[10px]">
                                            MENJODOHKAN
                                        </span>
                                        <span class="text-slate-500 text-[11px] block mt-0.5">
                                            ({{ $jumlahPasangan }} Pasangan)
                                        </span>
                                    @elseif ($tipeSoal === 'esai')
                                        <span
                                            class="uppercase font-bold px-2.5 py-0.5 bg-amber-50 text-amber-700 border border-amber-200 rounded-md text-[10px]">
                                            ESAI / URAIAN
                                        </span>
                                        <span class="text-slate-500 text-[11px] block mt-0.5">
                                            (Bobot: {{ $item->bobot_soal ?? 1 }})
                                        </span>
                                    @else
                                        <span
                                            class="uppercase font-bold px-2.5 py-0.5 bg-blue-50 text-blue-700 border border-blue-200 rounded-md text-[10px]">
                                            PILIHAN GANDA
                                        </span>
                                        <span class="text-slate-500 text-[11px] block mt-0.5">
                                            ({{ $item->jumlah_opsi ?? 5 }} Opsi)
                                        </span>
                                    @endif
                                </td>

                                <td class="py-4 px-4 text-center space-x-1">
                                    <button type="button" data-soal="{{ base64_encode(json_encode($item)) }}"
                                        onclick="previewSoal(this)"
                                        class="p-2 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-100 transition inline-block cursor-pointer"
                                        title="Lihat Detail Soal">
                                        <i class="fa-solid fa-eye"></i>
                                    </button>

                                    <a href="{{ route('superadmin.soal.edit', $item->id) }}"
                                        class="p-2 rounded-lg bg-amber-50 text-amber-600 hover:bg-amber-100 transition inline-block"
                                        title="Edit Soal">
                                        <i class="fa-solid fa-pen"></i>
                                    </a>
                                    <button type="button" onclick="confirmDelete({{ $item->id }})"
                                        class="p-2 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 transition inline-block cursor-pointer"
                                        title="Hapus Soal">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>

                                    <form id="delete-form-{{ $item->id }}"
                                        action="{{ route('superadmin.soal.destroy', $item->id) }}" method="POST" class="hidden">
                                        @csrf
                                        @method('DELETE')
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-slate-400 font-medium">
                                    <i class="fa-solid fa-folder-open text-3xl mb-2 block text-slate-300"></i>
                                    Belum ada data soal yang ditemukan.
                                </td>
                            </tr>
                        @endforelse

                    </tbody>
                </table>
            </div>

            <div class="p-4 border-t border-slate-100">
                {{ $soals->withQueryString()->links() }}
            </div>

        </div>

    </div>

    <!-- MODAL HAPUS PAKET / SEMUA SOAL -->
    <div id="modal-hapus-massal"
        class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg overflow-hidden transform transition-all">
            <div class="bg-rose-50 px-6 py-4 border-b border-rose-100 flex items-center justify-between">
                <div class="flex items-center gap-2 text-rose-700 font-bold text-sm">
                    <i class="fa-solid fa-triangle-exclamation text-base"></i>
                    <span>Hapus Paket Soal / Reset Bank Soal</span>
                </div>
                <button type="button" onclick="document.getElementById('modal-hapus-massal').classList.add('hidden')"
                    class="text-rose-400 hover:text-rose-600 cursor-pointer">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <div class="p-6 space-y-6 text-xs">
                <!-- OPSI A: HAPUS PER PAKET / KODE SOAL -->
                <form action="{{ route('superadmin.soal.destroy-by-kode') }}" method="POST"
                    onsubmit="return confirm('Yakin ingin menghapus seluruh butir soal pada paket kode soal yang dipilih?')"
                    class="p-4 rounded-xl border border-slate-200 bg-slate-50 space-y-3">
                    @csrf
                    @method('DELETE')

                    <div>
                        <h4 class="font-bold text-slate-800 text-sm">1. Hapus Berdasarkan Paket / Kode Soal</h4>
                        <p class="text-slate-500 mt-0.5">Menghapus semua butir soal dan gambar pada 1 kode paket tertentu.
                        </p>
                    </div>

                    <div>
                        <select name="kode_soal" required
                            class="w-full text-xs rounded-xl border-slate-300 bg-white p-2.5 text-slate-700 focus:border-rose-500 focus:ring-rose-500">
                            <option value="">-- Pilih Paket / Kode Soal yang Akan Dihapus --</option>
                            @foreach ($kodeSoals ?? [] as $kode)
                                <option value="{{ $kode }}">{{ $kode }}</option>
                            @endforeach
                        </select>
                    </div>

                    <button type="submit"
                        class="w-full py-2.5 px-4 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold transition inline-flex items-center justify-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-folder-minus"></i>
                        <span>Hapus Paket Soal Terpilih</span>
                    </button>
                </form>

                <!-- OPSI B: HAPUS SELURUH BANK SOAL -->
                <form id="form-hapus-semua-soal" action="{{ route('superadmin.soal.destroy-all') }}" method="POST"
                    onsubmit="return validasiHapusSemua()"
                    class="p-4 rounded-xl border border-rose-200 bg-rose-50/60 space-y-3">
                    @csrf
                    @method('DELETE')

                    <div>
                        <h4 class="font-bold text-rose-800 text-sm">2. Hapus SEMUA Soal di Database</h4>
                        <p class="text-rose-700/80 mt-0.5">
                            Tindakan ini akan mengosongkan <b>seluruh butir soal</b> beserta file gambarnya secara permanen.
                        </p>
                    </div>

                    <div>
                        <label class="block font-semibold text-rose-900 mb-1">
                            Ketik <span class="font-mono bg-white px-1.5 py-0.5 rounded border border-rose-300">HAPUS
                                SEMUA</span> untuk konfirmasi:
                        </label>
                        <input type="text" id="input-konfirmasi-hapus-semua" placeholder="Ketik HAPUS SEMUA"
                            autocomplete="off"
                            class="w-full uppercase font-mono text-xs rounded-xl border-rose-300 bg-white p-2.5 text-rose-900 focus:border-rose-600 focus:ring-rose-600">
                    </div>

                    <button type="submit"
                        class="w-full py-2.5 px-4 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold transition inline-flex items-center justify-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-trash-can"></i>
                        <span>Kosongkan &amp; Hapus Semua Soal</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL PREVIEW (DETAIL SOAL PG, MENJODOHKAN, & ESAI) -->
    <div id="modal-preview-soal"
        class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
        <div
            class="bg-white rounded-2xl shadow-xl w-full max-w-3xl max-h-[90vh] flex flex-col overflow-hidden transform transition-all">

            <!-- Modal Header -->
            <div class="bg-slate-50 px-6 py-4 border-b border-slate-100 flex items-center justify-between shrink-0">
                <div class="flex flex-col">
                    <div class="flex items-center gap-2 text-slate-800 font-bold text-base">
                        <i class="fa-solid fa-list-check text-blue-600"></i>
                        <span>Preview Detail Soal</span>
                    </div>
                    <span id="preview-kode-soal" class="text-xs font-mono text-indigo-600 font-bold mt-1">SOAL-XXX</span>
                </div>
                <button type="button" onclick="document.getElementById('modal-preview-soal').classList.add('hidden')"
                    class="text-slate-400 hover:text-slate-600 cursor-pointer">
                    <i class="fa-solid fa-xmark text-xl"></i>
                </button>
            </div>

            <!-- Modal Body -->
            <div class="p-6 overflow-y-auto space-y-5 text-sm text-slate-700 bg-white">
                <div class="flex flex-wrap gap-2 pb-3 border-b border-slate-100">
                    <span id="preview-mapel"
                        class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        Mapel
                    </span>
                    <span id="preview-kelas"
                        class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-100 text-slate-700">
                        Kelas
                    </span>
                    <span id="preview-tipe"
                        class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-indigo-50 text-indigo-700 uppercase">
                        Tipe
                    </span>
                </div>

                <div>
                    <h4 class="font-bold text-slate-800 mb-2">Pertanyaan / Instruksi Soal:</h4>
                    <div id="preview-teks-soal"
                        class="prose prose-sm max-w-none p-4 bg-slate-50 rounded-xl border border-slate-200">
                    </div>
                </div>

                <div id="preview-gambar-container" class="hidden">
                    <h4 class="font-bold text-slate-800 mb-2">Gambar Soal:</h4>
                    <img id="preview-gambar" src="" alt="Gambar Soal"
                        class="max-w-full h-auto rounded-lg border border-slate-200 max-h-64 object-contain">
                </div>

                <!-- BLOK PILIHAN GANDA -->
                <div id="preview-pilihan-ganda" class="hidden space-y-3">
                    <h4 class="font-bold text-slate-800 mb-1">Pilihan Jawaban:</h4>
                    <div class="grid grid-cols-1 gap-2">
                        <div id="opsi-a-container" class="p-3 border border-slate-200 rounded-xl flex gap-3 items-start">
                            <strong class="text-slate-800 shrink-0">A.</strong>
                            <div id="opsi-a-text" class="w-full"></div>
                        </div>
                        <div id="opsi-b-container" class="p-3 border border-slate-200 rounded-xl flex gap-3 items-start">
                            <strong class="text-slate-800 shrink-0">B.</strong>
                            <div id="opsi-b-text" class="w-full"></div>
                        </div>
                        <div id="opsi-c-container" class="p-3 border border-slate-200 rounded-xl flex gap-3 items-start">
                            <strong class="text-slate-800 shrink-0">C.</strong>
                            <div id="opsi-c-text" class="w-full"></div>
                        </div>
                        <div id="opsi-d-container" class="p-3 border border-slate-200 rounded-xl flex gap-3 items-start">
                            <strong class="text-slate-800 shrink-0">D.</strong>
                            <div id="opsi-d-text" class="w-full"></div>
                        </div>
                        <div id="opsi-e-container" class="p-3 border border-slate-200 rounded-xl flex gap-3 items-start">
                            <strong class="text-slate-800 shrink-0">E.</strong>
                            <div id="opsi-e-text" class="w-full"></div>
                        </div>
                    </div>
                </div>

                <!-- BLOK MENJODOHKAN (PASANGAN KIRI <-> KANAN) -->
                <div id="preview-menjodohkan" class="hidden space-y-2.5">
                    <h4 class="font-bold text-slate-800 mb-1">Kunci Pasangan Menjodohkan (Premis Kiri &harr; Jawaban Kanan):
                    </h4>
                    <div id="preview-menjodohkan-list" class="space-y-2"></div>
                </div>

                <!-- BLOK KUNCI JAWABAN / RUBRIK ESAI -->
                <div id="preview-kunci-container" class="mt-4 p-4 bg-emerald-50 rounded-xl border border-emerald-200">
                    <h4 id="preview-kunci-label" class="font-bold text-emerald-800 mb-1 text-xs uppercase tracking-wider">
                        Kunci Jawaban</h4>
                    <div id="preview-kunci-jawaban" class="font-bold text-emerald-700 text-base">A</div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="bg-slate-50 px-6 py-4 border-t border-slate-100 flex justify-end shrink-0">
                <button type="button" onclick="document.getElementById('modal-preview-soal').classList.add('hidden')"
                    class="px-5 py-2.5 bg-slate-800 hover:bg-slate-900 text-white font-medium text-xs rounded-xl transition cursor-pointer">
                    Tutup Preview
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL UPLOAD GAMBAR SOAL DENGAN OTOMATISASI DROPDOWN -->
    <div id="modal-upload-gambar"
        class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg overflow-hidden transform transition-all">
            <!-- Modal Header -->
            <div class="bg-slate-50 px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center gap-2 text-blue-600 font-bold text-sm sm:text-base">
                    <i class="fa-solid fa-image text-lg"></i>
                    <span>Upload Gambar Soal Terpisah</span>
                </div>
                <button type="button" onclick="document.getElementById('modal-upload-gambar').classList.add('hidden')"
                    class="text-slate-400 hover:text-slate-600 cursor-pointer">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <!-- Modal Body & Form -->
            <form action="{{ route('superadmin.soal.process-upload-gambar') }}" method="POST" enctype="multipart/form-data"
                class="p-6 space-y-4">
                @csrf

                <!-- DROPDOWN KODE PAKET SOAL -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Paket Soal <span
                            class="text-rose-500">*</span></label>
                    <select name="kode_soal" id="upload-kode-soal" required
                        class="w-full text-xs rounded-xl border-slate-200 bg-slate-50 p-2.5 border focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        <option value="">-- Pilih Kode Paket Soal --</option>
                        @if(isset($kodeSoals))
                            @foreach($kodeSoals as $kode)
                                <option value="{{ $kode }}" {{ old('kode_soal') == $kode ? 'selected' : '' }}>
                                    {{ $kode }}
                                </option>
                            @endforeach
                        @endif
                    </select>
                    <p class="text-[11px] text-slate-400 mt-1">Pilih kode soal yang tersedia di database.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- DROPDOWN KELAS (OTOMATIS TERPILIH) -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kelas <span
                                class="text-rose-500">*</span></label>
                        <select name="kelas_id" id="upload-kelas-id" required
                            class="w-full text-xs rounded-xl border-slate-200 bg-slate-50 p-2.5 border focus:ring-2 focus:ring-blue-500 focus:outline-none">
                            <option value="">-- Pilih Kelas --</option>
                            @foreach($kelass as $k)
                                <option value="{{ $k->id }}">{{ $k->nama_kelas }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- DROPDOWN NOMOR SOAL (OTOMATIS POPULATE) -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Soal <span
                                class="text-rose-500">*</span></label>
                        <select name="nomor_soal" id="upload-nomor-soal" required
                            class="w-full text-xs rounded-xl border-slate-200 bg-slate-50 p-2.5 border focus:ring-2 focus:ring-blue-500 focus:outline-none">
                            <option value="">-- Pilih Kode Soal Dulu --</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">File Gambar Soal <span
                            class="text-rose-500">*</span></label>
                    <input type="file" name="gambar" required accept="image/*"
                        class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 border border-slate-200 rounded-xl bg-slate-50 p-2">
                    <p class="text-[11px] text-slate-400 mt-1">Format: JPG, PNG, WEBP (Maksimal 2MB).</p>
                </div>

                <!-- Modal Footer Buttons -->
                <div class="flex items-center justify-end gap-2 pt-4 border-t border-slate-100">
                    <button type="button" onclick="document.getElementById('modal-upload-gambar').classList.add('hidden')"
                        class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium text-xs rounded-xl transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                        class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs rounded-xl transition shadow-sm flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-upload text-xs"></i>
                        <span>Upload Gambar</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // 1. VALIDASI KONFIRMASI HAPUS SEMUA SOAL
        function validasiHapusSemua() {
            const inputKonfirmasi = document.getElementById('input-konfirmasi-hapus-semua');
            if (!inputKonfirmasi || inputKonfirmasi.value.trim().toUpperCase() !== 'HAPUS SEMUA') {
                alert('Harap ketik "HAPUS SEMUA" pada kotak konfirmasi terlebih dahulu.');
                inputKonfirmasi?.focus();
                return false;
            }
            return confirm('PERINGATAN TERAKHIR: Seluruh soal akan dihapus permanen. Lanjutkan?');
        }

        // 2. CHECKBOX BULK DELETE SOAL
        function toggleAllSoal(source) {
            document.querySelectorAll('.check-item-soal').forEach(cb => {
                cb.checked = source.checked;
            });
            updateBulkDeleteButton();
        }

        function updateBulkDeleteButton() {
            const checked = document.querySelectorAll('.check-item-soal:checked');
            const btn = document.getElementById('btn-hapus-terpilih');
            const countSpan = document.getElementById('count-terpilih');

            if (countSpan) countSpan.textContent = checked.length;
            if (btn) {
                if (checked.length > 0) {
                    btn.classList.remove('hidden');
                } else {
                    btn.classList.add('hidden');
                }
            }
        }

        function submitBulkDelete() {
            const checked = document.querySelectorAll('.check-item-soal:checked');
            if (checked.length === 0) return;

            if (!confirm(`Hapus ${checked.length} butir soal yang dipilih secara permanen?`)) return;

            const container = document.getElementById('bulk-delete-inputs');
            container.innerHTML = '';
            checked.forEach(cb => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'ids[]';
                input.value = cb.value;
                container.appendChild(input);
            });

            document.getElementById('form-bulk-delete').submit();
        }

        // 3. FUNGSI SWEETALERT HAPUS SATUAN
        function confirmDelete(id) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Hapus Soal?',
                    text: "Data soal ini akan dihapus secara permanen!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#ef4444',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Ya, Hapus!',
                    cancelButtonText: 'Batal',
                    customClass: { popup: 'rounded-2xl' }
                }).then((result) => {
                    if (result.isConfirmed) {
                        document.getElementById('delete-form-' + id).submit();
                    }
                });
            } else if (confirm('Hapus soal ini secara permanen?')) {
                document.getElementById('delete-form-' + id).submit();
            }
        }

        // 4. FUNGSI PREVIEW DETAIL SOAL (PG, MENJODOHKAN, & ESAI)
        function previewSoal(button) {
            const rawData = button.getAttribute('data-soal');
            if (!rawData) return;

            const data = JSON.parse(decodeURIComponent(escape(window.atob(rawData))));
            let tipe = (data.tipe_soal || data.tipe || 'pg').toLowerCase();
            if (tipe === 'essay') tipe = 'esai';

            document.getElementById('preview-kode-soal').innerText = data.kode_soal || ('SOAL-' + data.id);
            document.getElementById('preview-mapel').innerHTML = '<i class="fa-solid fa-book text-[10px] mr-1.5"></i> ' + (data.mapel ? data.mapel.nama_mapel : '-');
            document.getElementById('preview-kelas').innerText = data.kelas ? data.kelas.nama_kelas : '-';
            document.getElementById('preview-tipe').innerText = tipe === 'menjodohkan' ? 'MENJODOHKAN' : (tipe === 'esai' ? 'ESAI / URAIAN' : 'PILIHAN GANDA');
            document.getElementById('preview-teks-soal').innerHTML = data.soal || '<em>Tidak ada isi soal.</em>';

            // Gambar Soal
            const imgContainer = document.getElementById('preview-gambar-container');
            const gambarSoal = data.gambar || data.file_gambar;
            if (gambarSoal && gambarSoal.trim() !== '') {
                imgContainer.classList.remove('hidden');
                document.getElementById('preview-gambar').src = '/storage/' + gambarSoal;
            } else {
                imgContainer.classList.add('hidden');
                document.getElementById('preview-gambar').src = '';
            }

            const pgContainer = document.getElementById('preview-pilihan-ganda');
            const menjodohkanContainer = document.getElementById('preview-menjodohkan');
            const menjodohkanList = document.getElementById('preview-menjodohkan-list');
            const kunciContainer = document.getElementById('preview-kunci-container');
            const kunciLabel = document.getElementById('preview-kunci-label');
            const kunciElem = document.getElementById('preview-kunci-jawaban');

            // Reset semua tampilan tipe
            pgContainer.classList.add('hidden');
            menjodohkanContainer.classList.add('hidden');
            kunciContainer.classList.remove('hidden');

            if (tipe === 'menjodohkan') {
                menjodohkanContainer.classList.remove('hidden');
                kunciContainer.classList.add('hidden');
                menjodohkanList.innerHTML = '';

                let pasangan = data.pasangan_menjodohkan || [];
                if (typeof pasangan === 'string') {
                    try { pasangan = JSON.parse(pasangan); } catch (e) { pasangan = []; }
                }

                if (Array.isArray(pasangan) && pasangan.length > 0) {
                    pasangan.forEach(function (item, idx) {
                        const row = document.createElement('div');
                        row.className = 'grid grid-cols-1 sm:grid-cols-11 gap-2 items-center p-3 bg-indigo-50/40 border border-indigo-200 rounded-xl text-xs';
                        row.innerHTML = `
                                            <div class="sm:col-span-5 font-semibold text-slate-800 bg-white p-2.5 rounded-lg border border-slate-200">
                                                <span class="text-indigo-600 font-bold mr-1">${idx + 1}.</span> ${item.kiri || '-'}
                                            </div>
                                            <div class="sm:col-span-1 text-center text-indigo-600 font-bold">
                                                <i class="fa-solid fa-arrows-left-right"></i>
                                            </div>
                                            <div class="sm:col-span-5 font-semibold text-emerald-800 bg-emerald-50 p-2.5 rounded-lg border border-emerald-200">
                                                ${item.kanan || '-'}
                                            </div>
                                        `;
                        menjodohkanList.appendChild(row);
                    });
                } else {
                    menjodohkanList.innerHTML = '<p class="text-xs text-slate-400 italic">Belum ada data pasangan menjodohkan.</p>';
                }
            } else if (tipe === 'esai') {
                kunciLabel.innerText = 'Pedoman / Kunci Jawaban Esai';
                kunciElem.className = 'font-medium text-emerald-800 text-sm whitespace-pre-line';
                kunciElem.innerText = data.kunci_jawaban ? data.kunci_jawaban : 'Dikoreksi manual oleh guru / admin (belum ada kunci pedoman).';
            } else {
                // Pilihan Ganda
                pgContainer.classList.remove('hidden');
                kunciLabel.innerText = 'Kunci Jawaban Pilihan Ganda';
                kunciElem.className = 'font-bold text-emerald-700 text-lg uppercase';
                kunciElem.innerText = data.kunci_jawaban ? data.kunci_jawaban.toUpperCase() : 'BELUM ADA KUNCI';

                const opsiData = ['a', 'b', 'c', 'd', 'e'];
                opsiData.forEach(function (huruf) {
                    const container = document.getElementById('opsi-' + huruf + '-container');
                    const textElem = document.getElementById('opsi-' + huruf + '-text');
                    const opsiIsi = data['option_' + huruf] || data['opsi_' + huruf];

                    if (opsiIsi) {
                        container.classList.remove('hidden');
                        textElem.innerHTML = opsiIsi;

                        if (data.kunci_jawaban && data.kunci_jawaban.toLowerCase() === huruf) {
                            container.classList.add('border-emerald-500', 'bg-emerald-50/50');
                            container.classList.remove('border-slate-200');
                        } else {
                            container.classList.remove('border-emerald-500', 'bg-emerald-50/50');
                            container.classList.add('border-slate-200');
                        }
                    } else {
                        container.classList.add('hidden');
                    }
                });
            }

            document.getElementById('modal-preview-soal').classList.remove('hidden');
        }

        // 5. LOGIKA OTOMATISASI DROPDOWN KELAS & NOMOR SOAL
        document.addEventListener('DOMContentLoaded', function () {
            const dataPaketGrouped = @json($paketGrouped ?? []);
            const elKodeSoal = document.getElementById('upload-kode-soal');

            if (elKodeSoal) {
                elKodeSoal.addEventListener('change', function () {
                    const kodeTerpilih = this.value;
                    const selectKelas = document.getElementById('upload-kelas-id');
                    const selectNomor = document.getElementById('upload-nomor-soal');

                    selectNomor.innerHTML = '<option value="">-- Pilih Nomor Soal --</option>';

                    if (kodeTerpilih && dataPaketGrouped[kodeTerpilih]) {
                        const paket = dataPaketGrouped[kodeTerpilih];

                        if (paket.kelas_id) {
                            selectKelas.value = paket.kelas_id;
                        }

                        paket.items.forEach(function (item) {
                            const opt = document.createElement('option');
                            opt.value = item.no;
                            opt.textContent = `No. ${item.no} - ${item.text}`;
                            selectNomor.appendChild(opt);
                        });
                    } else {
                        selectKelas.value = '';
                        selectNomor.innerHTML = '<option value="">-- Pilih Kode Soal Dulu --</option>';
                    }
                });
            }
        });
    </script>
@endsection