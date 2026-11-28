<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Peserta Ujian</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/png" href="{{ asset('logo.png') }}">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #eef2f6;
            background-image:
                radial-gradient(at 0% 0%, rgba(15, 42, 86, 0.08) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(29, 78, 216, 0.08) 0px, transparent 50%);
        }

        @keyframes modalPopIn {
            from {
                opacity: 0;
                transform: scale(0.95) translateY(8px);
            }

            to {
                opacity: 1;
                transform: scale(1) translateY(0);
            }
        }

        .modal-pop-in {
            animation: modalPopIn 0.25s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        @keyframes modalShake {

            0%,
            100% {
                transform: translateX(0);
            }

            25% {
                transform: translateX(-6px);
            }

            50% {
                transform: translateX(6px);
            }

            75% {
                transform: translateX(-4px);
            }
        }

        .modal-shake {
            animation: modalShake 0.28s ease-in-out;
        }

        .modal-backdrop-blur {
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
        }
    </style>
</head>

@php
    $daftarSesiAktif = $ujianAktifSekarang ?? \App\Models\Ujian::with(['mapel', 'kelas'])
        ->where('status', 'aktif')
        ->orderBy('waktu_mulai', 'asc')
        ->get();

    $ujianUtamaLogin = $daftarSesiAktif->first();
    $judulHeaderUjian = $ujianUtamaLogin?->nama_ujian
        ?? ($ujianUtamaLogin?->mapel?->nama_mapel
            ? 'UJIAN ' . $ujianUtamaLogin->mapel->nama_mapel
            : 'UJIAN BERBASIS ONLINE & EVALUASI SEKOLAH');
@endphp

<body class="text-slate-800 min-h-screen flex flex-col justify-between antialiased">

    <!-- HEADER BAR RESMI ALA CAT BKN / TKA -->
    <header class="bg-[#0B2447] text-white border-b-4 border-amber-400 shadow-md">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 py-3 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3.5">
                <div
                    class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl bg-white p-1.5 flex items-center justify-center shadow-sm shrink-0">
                    <img src="{{ asset('logo.png') }}" alt="Logo CAT" class="w-full h-full object-contain">
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            class="px-2 py-0.5 rounded bg-amber-400 text-[#0B2447] text-[10px] font-extrabold tracking-wider uppercase">
                            CAT SYSTEM
                        </span>
                        <span class="text-[11px] text-blue-200 font-semibold hidden sm:inline">
                            Computer Assisted Test
                        </span>
                        @if ($ujianUtamaLogin?->mapel?->nama_mapel)
                            <span class="px-2 py-0.5 rounded bg-white/10 text-amber-200 text-[10px] font-bold">
                                {{ $ujianUtamaLogin->mapel->nama_mapel }}
                            </span>
                        @endif
                    </div>
                    <h1 class="text-sm sm:text-base font-extrabold tracking-tight leading-snug mt-0.5 uppercase">
                        {{ $judulHeaderUjian }}
                        @if ($daftarSesiAktif->count() > 1)
                            <span class="text-amber-300 font-bold text-xs normal-case">
                                (+{{ $daftarSesiAktif->count() - 1 }} Sesi Aktif)
                            </span>
                        @endif
                    </h1>
                </div>
            </div>

            <div class="flex items-center gap-2.5">
                <div class="hidden md:flex flex-col items-end text-right mr-1">
                    <span class="text-[10px] text-blue-200 uppercase tracking-wider font-semibold">Status Server</span>
                    <span class="inline-flex items-center gap-1.5 text-xs font-bold text-emerald-300">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        ONLINE &bull; SIAP UJIAN
                    </span>
                </div>
                <button type="button" onclick="openInfoModal()"
                    class="px-3 py-2 rounded-lg bg-white/10 hover:bg-white/20 border border-white/20 text-xs font-bold text-white inline-flex items-center gap-1.5 transition cursor-pointer">
                    <i class="fa-solid fa-circle-info text-amber-300"></i>
                    <span>Panduan</span>
                </button>
            </div>
        </div>
    </header>

    <!-- KONTEN UTAMA 2 KOLOM ALA PORTAL CAT BKN / TKA -->
    <main id="loginCardWrapper" class="flex-1 flex items-center justify-center p-4 sm:p-6 transition-all duration-300">
        <div
            class="w-full max-w-4xl bg-white rounded-2xl shadow-xl border border-slate-200/90 overflow-hidden grid grid-cols-1 lg:grid-cols-12">

            <!-- KOLOM KIRI: INFORMASI SISTEM & TATA TERTIB PESERTA -->
            <div
                class="lg:col-span-5 bg-gradient-to-br from-[#0B2447] via-[#133366] to-[#19376D] text-white p-6 sm:p-8 flex flex-col justify-between relative overflow-hidden">
                <!-- Dekorasi Garis Geometris Halus -->
                <div
                    class="absolute -right-12 -bottom-12 w-48 h-48 rounded-full border-[20px] border-white/5 pointer-events-none">
                </div>
                <div
                    class="absolute -left-10 top-1/2 w-32 h-32 rounded-full bg-amber-400/10 blur-2xl pointer-events-none">
                </div>

                <div class="relative z-10 space-y-5">
                    <div
                        class="inline-flex items-center gap-2 px-3 py-1 rounded-md bg-white/10 border border-white/15 text-[11px] font-bold text-amber-300 tracking-wide uppercase">
                        <i class="fa-solid fa-shield-halved"></i>
                        <span>Ruang Ujian Terawasi</span>
                    </div>

                    <div>
                        <h2 class="text-xl sm:text-2xl font-extrabold leading-snug tracking-tight">
                            Selamat Datang Peserta Ujian CAT
                        </h2>
                        <p class="text-xs text-blue-100/90 mt-2 leading-relaxed">
                            Silakan masuk menggunakan nomor identitas peserta (NISN) dan PIN ujian yang tertera pada
                            kartu peserta Anda.
                        </p>
                    </div>

                    <div class="space-y-3 pt-1 text-xs">
                        <div class="flex items-start gap-3 p-3 rounded-xl bg-white/10 border border-white/10">
                            <i
                                class="fa-solid fa-1 w-5 h-5 rounded-md bg-amber-400 text-[#0B2447] font-extrabold text-[11px] flex items-center justify-center shrink-0 mt-0.5"></i>
                            <div>
                                <p class="font-bold text-white">Periksa Identitas Peserta</p>
                                <p class="text-[11px] text-blue-100/80 mt-0.5">Pastikan Nama, NISN, dan Kelas sesuai
                                    setelah berhasil login.</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3 p-3 rounded-xl bg-white/10 border border-white/10">
                            <i
                                class="fa-solid fa-2 w-5 h-5 rounded-md bg-amber-400 text-[#0B2447] font-extrabold text-[11px] flex items-center justify-center shrink-0 mt-0.5"></i>
                            <div>
                                <p class="font-bold text-white">Satu Sesi Perangkat</p>
                                <p class="text-[11px] text-blue-100/80 mt-0.5">Akun dikunci pada 1 perangkat aktif.
                                    Hubungi proktor jika perlu reset sesi.</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3 p-3 rounded-xl bg-white/10 border border-white/10">
                            <i
                                class="fa-solid fa-3 w-5 h-5 rounded-md bg-amber-400 text-[#0B2447] font-extrabold text-[11px] flex items-center justify-center shrink-0 mt-0.5"></i>
                            <div>
                                <p class="font-bold text-white">Sinkronisasi Jawaban Otomatis</p>
                                <p class="text-[11px] text-blue-100/80 mt-0.5">Jawaban tersimpan langsung ke server
                                    setiap kali berpindah nomor soal.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div
                    class="relative z-10 mt-6 pt-4 border-t border-white/15 flex items-center justify-between text-[11px] text-blue-200">
                    <span><i class="fa-solid fa-clock mr-1 text-amber-300"></i> Zona Waktu: WIB</span>
                    <span class="font-semibold text-white">MahesAPP CBT</span>
                </div>
            </div>

            <!-- KOLOM KANAN: FORM LOGIN PESERTA -->
            <div class="lg:col-span-7 p-6 sm:p-10 flex flex-col justify-center bg-white">
                <div class="border-b border-slate-200 pb-4 mb-6 flex items-center justify-between">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-blue-700">Autentikasi
                            Peserta</span>
                        <h3 class="text-xl font-extrabold text-slate-900 mt-0.5">Login Ujian</h3>
                    </div>
                    <div
                        class="w-10 h-10 rounded-xl bg-blue-50 border border-blue-200 text-blue-700 flex items-center justify-center">
                        <i class="fa-solid fa-user-lock text-base"></i>
                    </div>
                </div>

                <!-- Alert Error Validasi -->
                @if ($errors->any())
                    <div
                        class="mb-5 bg-rose-50 border-l-4 border-rose-600 text-rose-700 text-xs p-3.5 rounded-r-lg space-y-1">
                        @foreach ($errors->all() as $error)
                            <div class="flex items-start gap-2 font-semibold">
                                <i class="fa-solid fa-circle-exclamation mt-0.5 shrink-0"></i>
                                <span>{{ $error }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif

                <!-- Alert Session Error -->
                @if (session('error'))
                    <div
                        class="mb-5 bg-rose-50 border-l-4 border-rose-600 text-rose-700 text-xs p-3.5 rounded-r-lg flex items-start gap-2 font-semibold">
                        <i class="fa-solid fa-circle-exclamation mt-0.5 shrink-0"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                <form id="formLoginSiswa" action="{{ route('siswa.login.post') }}" method="POST" class="space-y-5">
                    @csrf

                    <!-- Input NISN -->
                    <div>
                        <label for="nisn" class="block text-xs font-bold text-slate-700 uppercase tracking-wide mb-1.5">
                            Nomor Peserta / NISN
                        </label>
                        <div class="relative">
                            <span
                                class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                                <i class="fa-solid fa-id-badge text-sm"></i>
                            </span>
                            <input type="text" id="nisn" name="nisn" value="{{ old('nisn') }}" required
                                placeholder="Masukkan NISN Peserta (Contoh: 0146752372)" autocomplete="username"
                                class="w-full pl-10 pr-4 py-3 bg-slate-50 border border-slate-300 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-blue-700 focus:ring-2 focus:ring-blue-700/15 transition font-semibold">
                        </div>
                    </div>

                    <!-- Input Password / PIN -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="password"
                                class="block text-xs font-bold text-slate-700 uppercase tracking-wide">
                                Password / PIN Peserta
                            </label>
                            <span
                                class="text-[11px] font-semibold text-blue-700 bg-blue-50 px-2 py-0.5 rounded border border-blue-200">
                                Format: NISN + *
                            </span>
                        </div>
                        <div class="relative">
                            <span
                                class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                                <i class="fa-solid fa-key text-sm"></i>
                            </span>
                            <input type="password" id="password" name="password" required
                                placeholder="Masukkan PIN (NISN diakhiri tanda *)" autocomplete="current-password"
                                class="w-full pl-10 pr-11 py-3 bg-slate-50 border border-slate-300 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-blue-700 focus:ring-2 focus:ring-blue-700/15 transition font-semibold">
                            <button type="button" onclick="togglePasswordVisibility()"
                                class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-blue-700 transition cursor-pointer"
                                title="Tampilkan / Sembunyikan PIN">
                                <i id="eye-icon" class="fa-solid fa-eye text-sm"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Catatan Proktor -->
                    <div
                        class="p-3 rounded-xl bg-amber-50/80 border border-amber-200 flex items-center justify-between gap-2 text-[11px] text-amber-900">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-headset text-amber-600 text-sm shrink-0"></i>
                            <span>Kendala login atau terkunci sesi? <b>Hubungi Proktor / Pengawas Ruang.</b></span>
                        </div>
                    </div>

                    <!-- Tombol Submit -->
                    <div class="pt-1">
                        <button type="submit"
                            class="w-full py-3.5 px-6 rounded-xl bg-[#0B2447] hover:bg-blue-800 active:bg-blue-900 text-white font-extrabold text-xs sm:text-sm uppercase tracking-wider shadow-md transition flex items-center justify-center gap-2.5 cursor-pointer">
                            <i class="fa-solid fa-right-to-bracket"></i>
                            <span>Masuk ke Ruang Ujian</span>
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </main>

    <!-- FOOTER RESMI -->
    <footer class="bg-white border-t border-slate-200 py-3 px-4 text-center text-[11px] text-slate-500">
        &copy; {{ date('Y') }} <b>MahesAPP &bull; {{ $judulHeaderUjian }}</b>. Hak Cipta Dilindungi.
    </footer>

    <!-- POPUP INFORMASI UJIAN CBT (Terkunci Hingga Tombol OK Ditekan) -->
    <div id="infoCbtModal"
        class="hidden fixed inset-0 z-50 bg-slate-950/55 backdrop-blur-md modal-backdrop-blur flex items-center justify-center p-4 select-none">
        <div id="infoCbtCard"
            class="modal-pop-in w-full max-w-[420px] bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">

            <!-- Header Popup -->
            <div class="bg-[#0B2447] border-b-4 border-amber-400 px-6 py-4 text-white">
                <div class="flex items-center gap-3">
                    <div
                        class="w-10 h-10 rounded-xl bg-amber-400 text-[#0B2447] flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-bullhorn text-base"></i>
                    </div>
                    <div>
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-amber-300 block">
                            Informasi &amp; Tata Tertib CAT
                        </span>
                        <h2 class="text-base font-extrabold leading-tight">Petunjuk Pelaksanaan Ujian</h2>
                    </div>
                </div>
            </div>

            <!-- Isi Informasi Ujian -->
            <div class="p-6 space-y-3 text-xs text-slate-600">
                <div class="flex items-start gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <div
                        class="w-7 h-7 rounded-lg bg-[#0B2447] text-white flex items-center justify-center shrink-0 mt-0.5 text-[11px]">
                        <i class="fa-solid fa-id-card"></i>
                    </div>
                    <div>
                        <p class="font-bold text-slate-800">1. Akun Login Peserta</p>
                        <p class="text-[11px] text-slate-600 mt-0.5 leading-relaxed">
                            Gunakan <b>NISN</b> pada kartu peserta sebagai Nomor Peserta dan Password standar berupa
                            <b>NISN diakhiri tanda bintang (*)</b>.
                        </p>
                    </div>
                </div>

                <div class="flex items-start gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <div
                        class="w-7 h-7 rounded-lg bg-emerald-700 text-white flex items-center justify-center shrink-0 mt-0.5 text-[11px]">
                        <i class="fa-solid fa-cloud-arrow-up"></i>
                    </div>
                    <div>
                        <p class="font-bold text-slate-800">2. Penyimpanan Jawaban Otomatis</p>
                        <p class="text-[11px] text-slate-600 mt-0.5 leading-relaxed">
                            Setiap pilihan jawaban langsung tersimpan ke server secara otomatis dan waktu ujian berjalan
                            sesuai jadwal sesi.
                        </p>
                    </div>
                </div>

                <div class="flex items-start gap-3 p-3 rounded-xl bg-amber-50 border border-amber-200">
                    <div
                        class="w-7 h-7 rounded-lg bg-amber-500 text-white flex items-center justify-center shrink-0 mt-0.5 text-[11px]">
                        <i class="fa-solid fa-shield-halved"></i>
                    </div>
                    <div>
                        <p class="font-bold text-slate-800">3. Tata Tertib &amp; Keamanan</p>
                        <p class="text-[11px] text-slate-600 mt-0.5 leading-relaxed">
                            Dilarang membuka tab/aplikasi lain selama ujian berlangsung dan satu akun hanya dapat aktif
                            di <b>1 perangkat</b>.
                        </p>
                    </div>
                </div>

                <div class="pt-2">
                    <button type="button" id="btnConfirmInfoModal" onclick="closeInfoModal()"
                        class="w-full py-3 rounded-xl bg-[#0B2447] hover:bg-blue-800 text-white font-extrabold text-xs uppercase tracking-wider shadow-md transition flex items-center justify-center gap-2 cursor-pointer">
                        <i class="fa-solid fa-check-circle text-amber-400"></i>
                        <span>OK, Saya Mengerti &amp; Siap Login</span>
                    </button>
                </div>
            </div>

        </div>
    </div>

    <!-- Overlay Animasi Saat Form Login Dikirim -->
    <div id="loadingLoginOverlay"
        class="hidden fixed inset-0 bg-[#0B2447]/75 backdrop-blur-md modal-backdrop-blur z-50 flex flex-col items-center justify-center text-white px-4 text-center">
        <div
            class="w-16 h-16 rounded-2xl bg-white text-[#0B2447] flex items-center justify-center animate-bounce mb-4 shadow-2xl">
            <i class="fa-solid fa-spinner fa-spin text-2xl"></i>
        </div>
        <h3 class="text-sm font-extrabold tracking-wide uppercase">Memverifikasi Data Peserta...</h3>
        <p class="text-xs text-blue-200 mt-1">Menyiapkan ruang ujian CAT Anda.</p>
    </div>

    <script>
        function togglePasswordVisibility() {
            const pwd = document.getElementById('password');
            const icon = document.getElementById('eye-icon');
            if (pwd.type === 'password') {
                pwd.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                pwd.type = 'password';
                icon.classList.add('fa-eye');
                icon.classList.remove('fa-eye-slash');
            }
        }

        function openInfoModal() {
            const modal = document.getElementById('infoCbtModal');
            const card = document.getElementById('loginCardWrapper');
            if (modal) {
                modal.classList.remove('hidden');
            }
            if (card) {
                card.classList.add('blur-[3px]', 'scale-[0.99]', 'pointer-events-none');
            }
            document.getElementById('btnConfirmInfoModal')?.focus();
        }

        function closeInfoModal() {
            const modal = document.getElementById('infoCbtModal');
            const card = document.getElementById('loginCardWrapper');
            if (modal) {
                modal.classList.add('hidden');
            }
            if (card) {
                card.classList.remove('blur-[3px]', 'scale-[0.99]', 'pointer-events-none');
            }
            const nisnInput = document.getElementById('nisn');
            if (nisnInput) {
                nisnInput.focus();
            }
        }

        // Efek getar jika area gelap luar popup diklik (tidak menutup modal sebelum tombol OK ditekan)
        document.getElementById('infoCbtModal').addEventListener('click', function (e) {
            if (e.target === this) {
                const modalCard = document.getElementById('infoCbtCard');
                if (modalCard) {
                    modalCard.classList.remove('modal-shake');
                    void modalCard.offsetWidth;
                    modalCard.classList.add('modal-shake');
                }
            }
        });

        document.getElementById('formLoginSiswa').addEventListener('submit', function () {
            document.getElementById('loadingLoginOverlay').classList.remove('hidden');
        });

        // Tampilkan popup otomatis saat halaman dibuka (kecuali saat menampilkan alert error login)
        document.addEventListener('DOMContentLoaded', function () {
            const hasAuthError = @json($errors->any() || session()->has('error'));
            if (!hasAuthError) {
                openInfoModal();
            } else {
                document.getElementById('nisn')?.focus();
            }
        });
    </script>
</body>

</html>