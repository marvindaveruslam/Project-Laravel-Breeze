<?php

namespace App\Http\Controllers;

use App\Models\Santri;
use App\Models\Kelas;
use App\Models\Guru;
use App\Models\MataPelajaran;
use App\Models\KelasSantri;
use App\Models\Kelasguru;
use App\Models\Absensi;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Display dashboard utama
     */
    public function index(Request $request): Response
    {
        // Data Santri
        $santris = Santri::with('kelas')->latest()->get();
        $totalSantri = $santris->count();
        $lakiLaki = $santris->where('jenis_kelamin', '1')->count();
        $perempuan = $santris->where('jenis_kelamin', '2')->count();

        // Data Guru
        $gurus = Guru::latest()->get();
        $totalGuru = $gurus->count();

        // Data Kelas
        $kelas = Kelas::withCount('santris')
            ->orderBy('tingkat')
            ->orderBy('nama_kelas')
            ->get();
        $totalKelas = $kelas->count();

        // Data Mata Pelajaran
        $mataPelajarans = MataPelajaran::latest()->get();
        $totalMataPelajaran = $mataPelajarans->count();

        // data kelas santri
        $kelasSantri = Kelas::withCount('santris')->get();

        //data kelas guru
        $kelasGuru = Kelas::withCount('gurus')->get();

        // Data Absensi Hari Ini
        $totalAbsensiHariIni = Absensi::whereDate('tanggal', today())->count();

        $hadir = Absensi::whereDate('tanggal', today())
            ->where('status', 'hadir')
            ->count();

        $izin = Absensi::whereDate('tanggal', today())
            ->where('status', 'izin')
            ->count();

        $sakit = Absensi::whereDate('tanggal', today())
            ->where('status', 'sakit')
            ->count();

        $alpha = Absensi::whereDate('tanggal', today())
            ->where('status', 'tanpa keterangan')
            ->count();

        $persentaseHadir = $totalSantri > 0
        ? round(($hadir / $totalSantri) * 100, 2)
        : 0;
        // Aktivitas Terbaru (gabungan dari santri dan guru)
        $recentActivities = collect();

        // Aktivitas dari Santri (5 terbaru)
        $santris->take(5)->each(function($s) use (&$recentActivities) {
            $recentActivities->push([
                'type' => 'santri',
                'name' => $s->nama,
                'class' => $s->kelas->nama_kelas ?? '-',
                'action' => 'Santri terdaftar',
                'time' => $s->created_at->diffForHumans(),
                'status' => 'success'
            ]);
        });

        // Aktivitas dari Guru (5 terbaru)
        $gurus->take(5)->each(function($g) use (&$recentActivities) {
            $recentActivities->push([
                'type' => 'guru',
                'name' => $g->nama,
                'class' => $g->mata_pelajaran ?? '-',
                'action' => 'Guru terdaftar',
                'time' => $g->created_at->diffForHumans(),
                'status' => 'info'
            ]);
        });

        // Sort by time (terbaru) dan ambil 10
        $recentActivities = $recentActivities->sortByDesc('time')->take(10)->values();

        return Inertia::render('Dashboard', [
            'santris' => $santris,
            'gurus' => $gurus,
            'kelas' => $kelas,
            'mataPelajarans' => $mataPelajarans,
            'stats' => [
                'total_santri' => $totalSantri,
                'laki_laki' => $lakiLaki,
                'perempuan' => $perempuan,
                'total_guru' => $totalGuru,
                'total_kelas' => $totalKelas,
                'total_mata_pelajaran' => $totalMataPelajaran,

                'absensi_hari_ini' => $totalAbsensiHariIni,
                'hadir' => $hadir,
                'izin' => $izin,
                'sakit' => $sakit,
                'alpha' => $alpha,
                'persentase_hadir' => $persentaseHadir,
            ],
            'recent_activities' => $recentActivities,
        ]);
    }

    /**
     * Halaman Data Santri
     */
    public function santri(Request $request): Response
    {
        $santris = Santri::with('kelas')->latest()->get();
        $kelas = Kelas::orderBy('tingkat')->orderBy('nama_kelas')->get();

        return Inertia::render('Dashboard/Santri/Index', [
            'santris' => $santris,
            'kelas' => $kelas,
        ]);
    }

    /**
     * Halaman Detail Santri (BARU)
     */
    public function showSantri($id): Response
    {
        $santri = Santri::with('kelas')->findOrFail($id);

        return Inertia::render('Dashboard/Santri/Show', [
            'santri' => $santri,
        ]);
    }

    /**
     * Halaman Data Guru
     */
    public function guru(Request $request): Response
    {
        return Inertia::render('Dashboard/Guru/Index', GuruController::dataHalaman());
    }

    /**
     * Halaman Data Kelas
     */
    public function classes(Request $request): Response
    {
        $user = auth()->user();

        // Filter: Admin lihat semua, Walikelas hanya kelasnya sendiri
        if ($user->isAdminLike()) {
            $kelasQuery = Kelas::withCount('santris')
                ->orderBy('tingkat')
                ->orderBy('nama_kelas');
        } else {
            $kelasIds = $user->walikelasKelasIds();
            $kelasQuery = Kelas::whereIn('id', $kelasIds)
                ->withCount('santris')
                ->orderBy('tingkat')
                ->orderBy('nama_kelas');
        }

        $kelas = $kelasQuery->get();

        $totalKelas = $kelas->count();
        $totalSantri = $kelas->sum('santris_count');
        $tingkat = $kelas->groupBy('tingkat')->count();

        return Inertia::render('Dashboard/Classes/SingleClass', [
            'kelas' => $kelas,
            'statistik' => [
                'total_kelas' => $totalKelas,
                'total_santri' => $totalSantri,
                'rata_rata' => $totalKelas > 0 ? round($totalSantri / $totalKelas) : 0,
                'tingkat' => $tingkat,
            ]
        ]);
    }

    /**
     * Halaman Data Siswa per Kelas
     */
    public function kelasSantri(Kelas $kelas): Response
    {
        $kelas->load('santris');

        return Inertia::render('Dashboard/KelasSiswa/Index', [
            'kelas' => $kelas,
            'santris' => $kelas->santris,
            'statistik' => [
                'total_santri' => $kelas->santris->count(),
                'laki_laki' => $kelas->santris
                    ->where('jenis_kelamin', 'L')
                    ->count(),
                'perempuan' => $kelas->santris
                    ->where('jenis_kelamin', 'P')
                    ->count(),
            ]
        ]);
    }

    /**
     * Halaman Data Kelas Guru
     */
    public function kelasGuru(Kelas $kelas): Response
    {
        $kelas->load('gurus');

        return Inertia::render('Dashboard/KelasGuru/Index', [
            'kelas' => $kelas,
            'gurus' => $kelas->gurus,
        ]);
    }

    /**
     * Halaman Data Mata Pelajaran
     */
    public function mataPelajaran(Request $request): Response
    {
        $mataPelajarans = MataPelajaran::latest()->get();

        return Inertia::render('Dashboard/MataPelajaran/Index', [
            'mataPelajarans' => $mataPelajarans,
        ]);
    }

    /**
     * Halaman Data absensi
     */
    public function absensi(Request $request): Response
    {
        $absensis = Absensi::with(['santri', 'kelas', 'guru'])
            ->latest()
            ->paginate(10);

        $kelas = Kelas::orderBy('tingkat')
            ->orderBy('nama_kelas')
            ->get();

        $gurus = Guru::orderBy('nama')->get();

        return Inertia::render('Dashboard/Absensi/Index', [
            'absensis' => $absensis,
            'kelas' => $kelas,
            'gurus' => $gurus,
        ]);
    }

    /**
     * Halaman Keuangan
     */
    public function finance(Request $request): Response
    {
        return Inertia::render('Dashboard/Finance/GeneralFinance');
    }
    /**
     * Halaman Detail Kelas (dengan data dummy)
     */
    public function detail($id): Response
    {
        // Data dummy untuk testing
        $kelas = (object) [
            'id' => $id,
            'nama_kelas' => 'AI',
            'tingkat' => '1',
            'santris_count' => 26,
        ];

        // Data dummy peserta
        $peserta = [
            (object) ['nim' => '236250001', 'nama' => 'Muh. Fauzi Taufiq', 'angkatan' => '2023/2024', 'status' => 'Aktif'],
            (object) ['nim' => '236250004', 'nama' => 'Andi Muhammad Yusuf Qadri', 'angkatan' => '2023/2024', 'status' => 'Aktif'],
            (object) ['nim' => '236250005', 'nama' => 'M. Alif Darul Firdaus', 'angkatan' => '2023/2024', 'status' => 'Aktif'],
            (object) ['nim' => '236250010', 'nama' => 'Muhammad Iqbal', 'angkatan' => '2023/2024', 'status' => 'Aktif'],
            (object) ['nim' => '236250015', 'nama' => 'Nailul Wafaaah', 'angkatan' => '2023/2024', 'status' => 'Aktif'],
            (object) ['nim' => '236250025', 'nama' => 'Muh. Fauzan Muqasith', 'angkatan' => '2023/2024', 'status' => 'Aktif'],
            (object) ['nim' => '236250026', 'nama' => 'Mohammad Ichsan', 'angkatan' => '2023/2024', 'status' => 'Aktif'],
            (object) ['nim' => '236250027', 'nama' => 'Vira Veriska I Ngadi', 'angkatan' => '2023/2024', 'status' => 'Aktif'],
            (object) ['nim' => '236250028', 'nama' => 'Abdul Razak', 'angkatan' => '2023/2024', 'status' => 'Aktif'],
            (object) ['nim' => '236250029', 'nama' => 'Nur Fadilah', 'angkatan' => '2023/2024', 'status' => 'Aktif'],
            (object) ['nim' => '236250030', 'nama' => 'Febianty', 'angkatan' => '2023/2024', 'status' => 'Aktif'],
            (object) ['nim' => '236250032', 'nama' => 'Adila Nurramadhan Mg Larase', 'angkatan' => '2023/2024', 'status' => 'Aktif'],
            (object) ['nim' => '236250039', 'nama' => 'Ghina Aghniya Khairunnisa', 'angkatan' => '2023/2024', 'status' => 'Aktif'],
            (object) ['nim' => '236250043', 'nama' => 'Mupida', 'angkatan' => '2023/2024', 'status' => 'Aktif'],
            (object) ['nim' => '236250052', 'nama' => 'Muammar Syakli Darmawan Djallo', 'angkatan' => '2023/2024', 'status' => 'Aktif'],
            (object) ['nim' => '236250055', 'nama' => 'Nursafira Kadar', 'angkatan' => '2023/2024', 'status' => 'Aktif'],
            (object) ['nim' => '236250057', 'nama' => 'Intan Salam', 'angkatan' => '2023/2024', 'status' => 'Aktif'],
        ];

        // Data dummy jadwal
        $jadwal = [
            (object) [
                'id' => 1,
                'hari' => 'Kamis',
                'jam_mulai' => '12:30',
                'jam_selesai' => '15:00',
                'frekuensi' => '1 minggu sekali',
                'fleksibilitas' => 'Tidak',
                'total_sks' => '3.00',
                'ruang' => 'Lab Saintek 1'
            ],
            (object) [
                'id' => 2,
                'hari' => 'Selasa',
                'jam_mulai' => '09:00',
                'jam_selesai' => '11:30',
                'frekuensi' => '1 minggu sekali',
                'fleksibilitas' => 'Tidak',
                'total_sks' => '3.00',
                'ruang' => 'Lab Saintek 2'
            ],
        ];

        // Data dummy presensi
        $presensi = [
            1 => [
                (object) ['nim' => '236250001', 'nama' => 'Muh. Fauzi Taufiq', 'status' => 'Hadir'],
                (object) ['nim' => '236250004', 'nama' => 'Andi Muhammad Yusuf Qadri', 'status' => 'Hadir'],
                (object) ['nim' => '236250005', 'nama' => 'M. Alif Darul Firdaus', 'status' => 'Hadir'],
                (object) ['nim' => '236250010', 'nama' => 'Muhammad Iqbal', 'status' => 'Hadir'],
                (object) ['nim' => '236250015', 'nama' => 'Nailul Wafaaah', 'status' => 'Hadir'],
                (object) ['nim' => '236250025', 'nama' => 'Muh. Fauzan Muqasith', 'status' => 'Hadir'],
                (object) ['nim' => '236250026', 'nama' => 'Mohammad Ichsan', 'status' => 'Hadir'],
                (object) ['nim' => '236250027', 'nama' => 'Vira Veriska I Ngadi', 'status' => 'Izin'],
                (object) ['nim' => '236250028', 'nama' => 'Abdul Razak', 'status' => 'Hadir'],
                (object) ['nim' => '236250029', 'nama' => 'Nur Fadilah', 'status' => 'Hadir'],
                (object) ['nim' => '236250030', 'nama' => 'Febianty', 'status' => 'Hadir'],
                (object) ['nim' => '236250032', 'nama' => 'Adila Nurramadhan Mg Larase', 'status' => 'Sakit'],
                (object) ['nim' => '236250039', 'nama' => 'Ghina Aghniya Khairunnisa', 'status' => 'Hadir'],
                (object) ['nim' => '236250043', 'nama' => 'Mupida', 'status' => 'Hadir'],
                (object) ['nim' => '236250052', 'nama' => 'Muammar Syakli Darmawan Djallo', 'status' => 'Hadir'],
                (object) ['nim' => '236250055', 'nama' => 'Nursafira Kadar', 'status' => 'Hadir'],
                (object) ['nim' => '236250057', 'nama' => 'Intan Salam', 'status' => 'Hadir'],
            ],
            2 => [
                (object) ['nim' => '236250001', 'nama' => 'Muh. Fauzi Taufiq', 'status' => 'Hadir'],
                (object) ['nim' => '236250004', 'nama' => 'Andi Muhammad Yusuf Qadri', 'status' => 'Izin'],
                (object) ['nim' => '236250005', 'nama' => 'M. Alif Darul Firdaus', 'status' => 'Hadir'],
                (object) ['nim' => '236250010', 'nama' => 'Muhammad Iqbal', 'status' => 'Hadir'],
                (object) ['nim' => '236250015', 'nama' => 'Nailul Wafaaah', 'status' => 'Hadir'],
                (object) ['nim' => '236250025', 'nama' => 'Muh. Fauzan Muqasith', 'status' => 'Hadir'],
                (object) ['nim' => '236250026', 'nama' => 'Mohammad Ichsan', 'status' => 'Sakit'],
                (object) ['nim' => '236250027', 'nama' => 'Vira Veriska I Ngadi', 'status' => 'Alpa'],
                (object) ['nim' => '236250028', 'nama' => 'Abdul Razak', 'status' => 'Hadir'],
                (object) ['nim' => '236250029', 'nama' => 'Nur Fadilah', 'status' => 'Hadir'],
                (object) ['nim' => '236250030', 'nama' => 'Febianty', 'status' => 'Hadir'],
                (object) ['nim' => '236250032', 'nama' => 'Adila Nurramadhan Mg Larase', 'status' => 'Izin'],
                (object) ['nim' => '236250039', 'nama' => 'Ghina Aghniya Khairunnisa', 'status' => 'Hadir'],
                (object) ['nim' => '236250043', 'nama' => 'Mupida', 'status' => 'Hadir'],
                (object) ['nim' => '236250052', 'nama' => 'Muammar Syakli Darmawan Djallo', 'status' => 'Hadir'],
                (object) ['nim' => '236250055', 'nama' => 'Nursafira Kadar', 'status' => 'Hadir'],
                (object) ['nim' => '236250057', 'nama' => 'Intan Salam', 'status' => 'Hadir'],
            ]
        ];

        return Inertia::render('Dashboard/Classes/DetailClass', [
            'kelas' => $kelas,
            'peserta' => $peserta,
            'jadwal' => $jadwal,
            'presensi' => $presensi,
        ]);
    }
}