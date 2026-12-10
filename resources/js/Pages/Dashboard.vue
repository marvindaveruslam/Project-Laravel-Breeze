<script setup>
import { ref, computed, watch } from "vue";
import { router, Head, Link, usePage } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import MapelAutocomplete from "@/Components/MapelAutocomplete.vue";
import Swal from "sweetalert2";

const props = defineProps({
    santris: { type: Array, default: () => [] },
    gurus: { type: Array, default: () => [] },
    kelas: { type: Array, default: () => [] },
    stats: { type: Object, default: () => ({}) },
    recent_activities: { type: Array, default: () => [] },
    tahunAjarans: { type: Array, default: () => [] },
    tahunAjaranAktif: { type: String, default: null },
    daftarMapel: { type: Array, default: () => [] },
    daftarKelas: { type: Array, default: () => [] },
    maksMapel: { type: Number, default: 3 },
    flash: Object,
});

const page = usePage();
const userName = computed(() => page.props.auth?.user?.name || "Admin");
const activeRole = computed(() => {
    const r = page.props.auth?.active_role;
    return r ? r.charAt(0).toUpperCase() + r.slice(1) : "";
});

// ============================================
// TOAST
// ============================================
const Toast = Swal.mixin({
    toast: true,
    position: "top-end",
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true,
    didOpen: (toast) => {
        toast.addEventListener("mouseenter", Swal.stopTimer);
        toast.addEventListener("mouseleave", Swal.resumeTimer);
    },
});

const errorText = (errors, fallback) => {
    const messages =
        errors && typeof errors === "object" ? Object.values(errors).flat() : [];
    return messages.length ? messages.join("\n") : fallback;
};

// ============================================
// SAPAAN & TANGGAL
// ============================================
const greeting = computed(() => {
    const h = new Date().getHours();
    if (h < 11) return "Selamat pagi";
    if (h < 15) return "Selamat siang";
    if (h < 18) return "Selamat sore";
    return "Selamat malam";
});
const todayLabel = new Date().toLocaleDateString("id-ID", {
    weekday: "long",
    day: "numeric",
    month: "long",
    year: "numeric",
});

// ============================================
// STATISTIK
// ============================================
const s = computed(() => props.stats || {});

const statsCards = computed(() => [
    {
        label: "Total Santri",
        value: s.value.total_santri || 0,
        hint: "Semua santri terdaftar",
        valueClass: "text-gray-800",
        iconBg: "bg-blue-100",
        iconColor: "text-blue-600",
        path: "M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z",
        href: route("dashboard.santri"),
    },
    {
        label: "Santri Putra",
        value: s.value.laki_laki || 0,
        hint: "Laki-laki",
        valueClass: "text-blue-600",
        iconBg: "bg-blue-100",
        iconColor: "text-blue-600",
        path: "M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z",
        href: route("dashboard.santri"),
    },
    {
        label: "Santri Putri",
        value: s.value.perempuan || 0,
        hint: "Perempuan",
        valueClass: "text-pink-600",
        iconBg: "bg-pink-100",
        iconColor: "text-pink-600",
        path: "M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z",
        href: route("dashboard.santri"),
    },
    {
        label: "Total Guru",
        value: s.value.total_guru || 0,
        hint: "Asatidzah terdaftar",
        valueClass: "text-purple-600",
        iconBg: "bg-purple-100",
        iconColor: "text-purple-600",
        path: "M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z",
        href: route("dashboard.guru"),
    },
]);

const persenPutra = computed(() => {
    const t = s.value.total_santri || 0;
    return t ? Math.round(((s.value.laki_laki || 0) / t) * 100) : 0;
});
const persenPutri = computed(() => {
    const t = s.value.total_santri || 0;
    return t ? 100 - persenPutra.value : 0;
});

const absensiRows = computed(() => [
    { label: "Hadir", value: s.value.hadir || 0, color: "bg-green-500", text: "text-green-700" },
    { label: "Izin", value: s.value.izin || 0, color: "bg-blue-500", text: "text-blue-700" },
    { label: "Sakit", value: s.value.sakit || 0, color: "bg-yellow-500", text: "text-yellow-700" },
    { label: "Alpha", value: s.value.alpha || 0, color: "bg-red-500", text: "text-red-700" },
]);
const absensiTotal = computed(() => absensiRows.value.reduce((a, r) => a + r.value, 0));

const maxKelas = computed(() =>
    Math.max(1, ...props.kelas.map((k) => k.santris_count || 0)),
);

// ============================================
// DATA TERBARU
// ============================================
const santriTerbaru = computed(() => props.santris.slice(0, 5));
const guruTerbaru = computed(() => props.gurus.slice(0, 5));

// ============================================
// HELPERS
// ============================================
const getInitials = (name) => {
    if (!name) return "?";
    return name.split(" ").filter(Boolean).slice(0, 2).map((w) => w[0]).join("").toUpperCase();
};
const getKelasInitials = (nama) => (nama ? nama.substring(0, 2).toUpperCase() : "K");

const isLakiLaki = (v) => ["1", "l", "laki-laki", "laki"].includes(String(v ?? "").toLowerCase().trim());
const isPerempuan = (v) => ["2", "p", "perempuan"].includes(String(v ?? "").toLowerCase().trim());
const jkClass = (v) => (isLakiLaki(v) ? "text-blue-600" : isPerempuan(v) ? "text-pink-600" : "text-gray-500");
const jkLabel = (v) => (isLakiLaki(v) ? "Laki-laki" : isPerempuan(v) ? "Perempuan" : "-");

// ============================================
// PENCARIAN
// ============================================
const searchQuery = ref("");
const searchResults = computed(() => {
    const q = searchQuery.value.toLowerCase().trim();
    if (!q) return [];
    const santri = props.santris
        .filter(
            (x) =>
                x.nama?.toLowerCase().includes(q) ||
                x.nis?.toLowerCase().includes(q) ||
                x.kelas?.nama_kelas?.toLowerCase().includes(q),
        )
        .map((x) => ({ ...x, type: "santri" }));
    const guru = props.gurus
        .filter(
            (g) =>
                g.nama?.toLowerCase().includes(q) ||
                g.nip?.toLowerCase().includes(q) ||
                g.mata_pelajaran?.toLowerCase().includes(q),
        )
        .map((g) => ({ ...g, type: "guru" }));
    return [...santri, ...guru].slice(0, 30);
});
const clearSearch = () => {
    searchQuery.value = "";
};
const openResult = (r) => {
    if (r.type === "santri") router.visit(route("dashboard.santri.show", r.id));
    else router.visit(route("dashboard.guru"));
};

// ============================================
// MODAL TAMBAH SANTRI (sama dengan Data Santri)
// ============================================
const showSantriModal = ref(false);
const isSubmitting = ref(false);

const aktifId = () => props.tahunAjarans.find((t) => t.is_aktif)?.id || "";

const emptySantri = () => ({
    nis: "",
    nama: "",
    jenis_kelamin: "",
    tempat_lahir: "",
    tanggal_lahir: "",
    alamat: "",
    no_hp: "",
    nama_wali: "",
    no_hp_wali: "",
    asrama: "",
    status: "Aktif",
    kelas_id: "",
    tahun_ajaran_id: aktifId(),
});
const formSantri = ref(emptySantri());

const openSantriModal = () => {
    formSantri.value = emptySantri();
    showSantriModal.value = true;
};
const closeSantriModal = () => {
    showSantriModal.value = false;
};

const submitSantri = () => {
    const f = formSantri.value;
    if (!f.nis || !f.nama || !f.jenis_kelamin || !f.kelas_id) {
        Toast.fire({ icon: "warning", title: "⚠️ NIS, Nama, Jenis Kelamin, dan Kelas wajib diisi!" });
        return;
    }
    isSubmitting.value = true;
    router.post(route("santri.store"), { ...f, dari_dashboard: true }, {
        preserveScroll: true,
        onSuccess: () => closeSantriModal(),
        onError: (errors) =>
            Toast.fire({ icon: "error", title: errorText(errors, "❌ Gagal menambahkan santri!") }),
        onFinish: () => {
            isSubmitting.value = false;
        },
    });
};

// ============================================
// MODAL TAMBAH GURU (sama dengan Data Guru)
// ============================================
const showGuruModal = ref(false);
const emptyGuru = () => ({
    nama: "",
    nip: "",
    email: "",
    mapel_ids: [],
    wali_kelas_id: "",
    no_hp: "",
    alamat: "",
});
const formGuru = ref(emptyGuru());

const openGuruModal = () => {
    formGuru.value = emptyGuru();
    showGuruModal.value = true;
};
const closeGuruModal = () => {
    showGuruModal.value = false;
};

const submitGuru = () => {
    if (!formGuru.value.nama?.trim()) {
        Toast.fire({ icon: "warning", title: "⚠️ Nama guru wajib diisi!" });
        return;
    }
    isSubmitting.value = true;
    router.post(
        route("guru.store"),
        { ...formGuru.value, wali_kelas_id: formGuru.value.wali_kelas_id || null, dari_dashboard: true },
        {
            preserveScroll: true,
            onSuccess: () => closeGuruModal(),
            onError: (errors) =>
                Toast.fire({ icon: "error", title: errorText(errors, "❌ Gagal menambahkan guru!") }),
            onFinish: () => {
                isSubmitting.value = false;
            },
        },
    );
};

// ============================================
// FLASH DARI SERVER
// ============================================
watch(
    () => props.flash,
    (f) => {
        if (f?.success) Toast.fire({ icon: "success", title: f.success });
        if (f?.error) Toast.fire({ icon: "error", title: f.error });
        if (Array.isArray(f?.warning) && f.warning.length) {
            const items = f.warning
                .map((w) => `<li style="margin-bottom:6px">${String(w).replace(/</g, "&lt;")}</li>`)
                .join("");
            Swal.fire({
                icon: "warning",
                title: "Catatan",
                html: `<ul style="text-align:left;font-size:14px;padding-left:18px;list-style:disc">${items}</ul>`,
                confirmButtonText: "Mengerti",
            });
        }
    },
    { deep: true, immediate: true },
);
</script>

<template>
    <Head title="Dashboard" />

    <DashboardLayout title="Dashboard Utama">
        <!-- HERO -->
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-blue-600 via-blue-600 to-indigo-600 text-white p-5 sm:p-7 mb-6 shadow-sm">
            <div class="absolute -right-10 -top-10 h-40 w-40 rounded-full bg-white/10"></div>
            <div class="absolute right-24 -bottom-14 h-36 w-36 rounded-full bg-white/10"></div>
            <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
                <div>
                    <p class="text-sm text-blue-100">{{ todayLabel }}</p>
                    <h2 class="text-xl sm:text-2xl font-bold mt-1">
                        {{ greeting }}, {{ userName }} 👋
                    </h2>
                    <p class="text-sm text-blue-100 mt-1">
                        <span v-if="activeRole">{{ activeRole }} · </span>
                        <span v-if="tahunAjaranAktif">Tahun ajaran {{ tahunAjaranAktif }} · </span>
                        {{ stats.total_santri || 0 }} santri, {{ stats.total_guru || 0 }} guru,
                        {{ stats.total_kelas || 0 }} kelas
                    </p>
                </div>
                <div class="grid grid-cols-2 sm:flex gap-2">
                    <button
                        @click="openSantriModal"
                        class="px-4 py-2.5 bg-white text-blue-700 font-medium rounded-xl hover:bg-blue-50 transition shadow-sm flex items-center justify-center gap-2 text-sm"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        Tambah Santri
                    </button>
                    <button
                        @click="openGuruModal"
                        class="px-4 py-2.5 bg-white/15 text-white font-medium rounded-xl hover:bg-white/25 border border-white/30 transition flex items-center justify-center gap-2 text-sm"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        Tambah Guru
                    </button>
                </div>
            </div>
        </div>

        <!-- PENCARIAN -->
        <div class="mb-6 relative">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
            <input
                v-model="searchQuery"
                type="text"
                placeholder="Cari nama santri, NIS, guru, atau kelas..."
                class="w-full pl-9 pr-24 py-2.5 bg-white border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 shadow-sm text-sm"
            />
            <div v-if="searchQuery" class="absolute inset-y-0 right-0 flex items-center pr-2 gap-1">
                <span class="text-xs text-gray-500 bg-gray-100 px-2 py-1 rounded-full">{{ searchResults.length }} hasil</span>
                <button @click="clearSearch" class="p-1 hover:bg-gray-100 rounded-full" title="Hapus pencarian">
                    <svg class="h-4 w-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div v-if="searchQuery" class="absolute z-20 mt-2 w-full bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
                <div class="max-h-80 overflow-y-auto divide-y divide-gray-100">
                    <button
                        v-for="r in searchResults"
                        :key="r.type + r.id"
                        @click="openResult(r)"
                        class="w-full text-left px-4 py-3 hover:bg-gray-50 transition flex items-center gap-3"
                    >
                        <div
                            class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold shrink-0"
                            :class="r.type === 'santri' ? 'bg-blue-100 text-blue-600' : 'bg-purple-100 text-purple-600'"
                        >
                            {{ getInitials(r.nama) }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium text-gray-800 truncate">{{ r.nama }}</p>
                            <p class="text-xs text-gray-500 truncate">
                                <template v-if="r.type === 'santri'">NIS {{ r.nis }} · {{ r.kelas?.nama_kelas || "Tanpa kelas" }}</template>
                                <template v-else>{{ r.mata_pelajaran || "Mata pelajaran belum diisi" }}</template>
                            </p>
                        </div>
                        <span
                            class="px-2 py-0.5 text-xs font-medium rounded-full shrink-0"
                            :class="r.type === 'santri' ? 'bg-blue-100 text-blue-700' : 'bg-purple-100 text-purple-700'"
                        >
                            {{ r.type === "santri" ? "Santri" : "Guru" }}
                        </span>
                    </button>
                    <div v-if="searchResults.length === 0" class="px-4 py-6 text-center text-sm text-gray-400">
                        Tidak ada hasil untuk "{{ searchQuery }}"
                    </div>
                </div>
            </div>
        </div>

        <!-- KARTU STATISTIK -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6 mb-6">
            <Link
                v-for="c in statsCards"
                :key="c.label"
                :href="c.href"
                class="bg-white rounded-xl shadow-sm p-6 border border-gray-100 hover:shadow-md transition block"
            >
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-500 font-medium">{{ c.label }}</p>
                        <p class="text-2xl font-bold mt-1" :class="c.valueClass">{{ c.value }}</p>
                        <p class="text-xs text-gray-400 mt-1">{{ c.hint }}</p>
                    </div>
                    <div class="p-3 rounded-lg" :class="c.iconBg">
                        <svg class="h-6 w-6" :class="c.iconColor" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="c.path" />
                        </svg>
                    </div>
                </div>
            </Link>
        </div>

        <!-- ABSENSI HARI INI + KOMPOSISI SANTRI -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
            <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800">🗓️ Kehadiran Hari Ini</h3>
                        <p class="text-sm text-gray-500">{{ stats.absensi_hari_ini || 0 }} data absensi tercatat</p>
                    </div>
                    <span class="text-sm font-semibold text-gray-700">{{ Math.round(stats.persentase_hadir || 0) }}% hadir</span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-3 overflow-hidden flex mb-4">
                    <template v-if="absensiTotal > 0">
                        <div
                            v-for="r in absensiRows"
                            :key="r.label"
                            :class="r.color"
                            :style="`width: ${(r.value / absensiTotal) * 100}%`"
                            class="h-3 transition-all duration-500"
                        ></div>
                    </template>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div v-for="r in absensiRows" :key="r.label" class="rounded-lg border border-gray-100 bg-gray-50 p-3">
                        <div class="flex items-center gap-2">
                            <span class="h-2.5 w-2.5 rounded-full" :class="r.color"></span>
                            <p class="text-xs text-gray-500 font-medium">{{ r.label }}</p>
                        </div>
                        <p class="text-xl font-bold mt-1" :class="r.text">{{ r.value }}</p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <h3 class="text-lg font-semibold text-gray-800">👥 Komposisi Santri</h3>
                <p class="text-sm text-gray-500 mb-4">Putra dan putri</p>
                <div class="w-full bg-gray-200 rounded-full h-3 overflow-hidden flex mb-4">
                    <div class="bg-blue-500 h-3" :style="`width: ${persenPutra}%`"></div>
                    <div class="bg-pink-500 h-3" :style="`width: ${persenPutri}%`"></div>
                </div>
                <div class="space-y-3">
                    <div class="flex items-center justify-between text-sm">
                        <span class="flex items-center gap-2 text-gray-600"><span class="h-2.5 w-2.5 rounded-full bg-blue-500"></span>Laki-laki</span>
                        <span class="font-semibold text-gray-800">{{ stats.laki_laki || 0 }} <span class="text-xs font-normal text-gray-400">({{ persenPutra }}%)</span></span>
                    </div>
                    <div class="flex items-center justify-between text-sm">
                        <span class="flex items-center gap-2 text-gray-600"><span class="h-2.5 w-2.5 rounded-full bg-pink-500"></span>Perempuan</span>
                        <span class="font-semibold text-gray-800">{{ stats.perempuan || 0 }} <span class="text-xs font-normal text-gray-400">({{ persenPutri }}%)</span></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- SANTRI TERBARU + GURU TERBARU -->
        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 mb-6">
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800">👨‍🎓 Santri Terbaru</h3>
                        <p class="text-sm text-gray-500">5 santri yang terakhir didaftarkan</p>
                    </div>
                    <Link :href="route('dashboard.santri')" class="text-sm text-blue-600 hover:text-blue-800 font-medium">Lihat semua →</Link>
                </div>
                <div class="divide-y divide-gray-100">
                    <div v-for="x in santriTerbaru" :key="x.id" class="px-6 py-3 hover:bg-gray-50 transition flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 font-bold text-xs shrink-0">
                                {{ getInitials(x.nama) }}
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-gray-800 truncate">{{ x.nama }}</p>
                                <p class="text-xs text-gray-500">
                                    NIS {{ x.nis }} · <span :class="jkClass(x.jenis_kelamin)">{{ jkLabel(x.jenis_kelamin) }}</span>
                                </p>
                            </div>
                        </div>
                        <span v-if="x.kelas" class="px-2 py-1 text-xs font-medium rounded-full bg-indigo-100 text-indigo-700 shrink-0">{{ x.kelas.nama_kelas }}</span>
                        <span v-else class="text-gray-400 text-sm">-</span>
                    </div>
                    <div v-if="santriTerbaru.length === 0" class="px-6 py-8 text-center text-sm text-gray-400">Belum ada data santri</div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800">🧑‍🏫 Guru Terbaru</h3>
                        <p class="text-sm text-gray-500">5 guru yang terakhir didaftarkan</p>
                    </div>
                    <Link :href="route('dashboard.guru')" class="text-sm text-blue-600 hover:text-blue-800 font-medium">Lihat semua →</Link>
                </div>
                <div class="divide-y divide-gray-100">
                    <div v-for="g in guruTerbaru" :key="g.id" class="px-6 py-3 hover:bg-gray-50 transition flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-8 h-8 rounded-full bg-purple-100 flex items-center justify-center text-purple-600 font-bold text-xs shrink-0">
                                {{ getInitials(g.nama) }}
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-gray-800 truncate">{{ g.nama }}</p>
                                <p class="text-xs text-gray-500 truncate">{{ g.nip ? "NIP " + g.nip : "NIP belum diisi" }}</p>
                            </div>
                        </div>
                        <span class="text-xs text-gray-500 text-right truncate max-w-[40%]">{{ g.no_hp || "-" }}</span>
                    </div>
                    <div v-if="guruTerbaru.length === 0" class="px-6 py-8 text-center text-sm text-gray-400">Belum ada data guru</div>
                </div>
            </div>
        </div>

        <!-- DAFTAR KELAS -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
                <div>
                    <h3 class="text-lg font-semibold text-gray-800">📚 Daftar Kelas</h3>
                    <p class="text-sm text-gray-500">Total {{ kelas.length }} kelas</p>
                </div>
                <Link :href="route('dashboard.classes')" class="text-sm text-blue-600 hover:text-blue-800 font-medium">Lihat semua →</Link>
            </div>
            <div class="p-4 sm:p-6 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
                <Link
                    v-for="cls in kelas"
                    :key="cls.id"
                    :href="route('dashboard.detail', cls.id)"
                    class="rounded-xl border border-gray-100 p-4 hover:shadow-md hover:border-blue-200 transition block"
                >
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 rounded-lg bg-blue-100 flex items-center justify-center text-blue-600 font-bold text-sm shrink-0">
                            {{ getKelasInitials(cls.nama_kelas) }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-gray-800 truncate">{{ cls.nama_kelas }}</p>
                            <p class="text-xs text-gray-500">Tingkat {{ cls.tingkat }}</p>
                        </div>
                        <span class="text-xs bg-gray-100 text-gray-600 px-2 py-0.5 rounded-full whitespace-nowrap">{{ cls.santris_count || 0 }} santri</span>
                    </div>
                    <div class="w-full bg-gray-100 rounded-full h-1.5 mt-3">
                        <div class="bg-blue-500 h-1.5 rounded-full transition-all duration-500" :style="`width: ${((cls.santris_count || 0) / maxKelas) * 100}%`"></div>
                    </div>
                </Link>
                <div v-if="kelas.length === 0" class="col-span-full py-8 text-center text-sm text-gray-400">Belum ada kelas</div>
            </div>
        </div>

        <!-- AKTIVITAS TERBARU -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100">
                <h3 class="text-lg font-semibold text-gray-800">🕐 Aktivitas Terbaru</h3>
                <p class="text-sm text-gray-500">Pendaftaran santri dan guru terkini</p>
            </div>
            <div class="divide-y divide-gray-100">
                <div
                    v-for="a in recent_activities"
                    :key="a.type + a.name + a.at"
                    class="px-6 py-3 hover:bg-gray-50 transition flex items-center justify-between gap-3"
                >
                    <div class="flex items-center gap-3 min-w-0">
                        <div
                            class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold shrink-0"
                            :class="a.type === 'santri' ? 'bg-blue-100 text-blue-600' : 'bg-purple-100 text-purple-600'"
                        >
                            {{ getInitials(a.name) }}
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-gray-800 truncate">{{ a.name }}</p>
                            <p class="text-xs text-gray-500 truncate">{{ a.action }} · {{ a.class }}</p>
                        </div>
                    </div>
                    <span class="text-xs text-gray-400 whitespace-nowrap">{{ a.time }}</span>
                </div>
                <div v-if="recent_activities.length === 0" class="px-6 py-8 text-center text-sm text-gray-400">Belum ada aktivitas</div>
            </div>
        </div>

        <!-- MODAL TAMBAH SANTRI -->
        <div
            v-if="showSantriModal"
            class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
            @click.self="closeSantriModal"
        >
            <div class="bg-white rounded-xl shadow-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
                <div class="flex justify-between items-center p-4 sm:p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-800">📝 Tambah Santri</h3>
                    <button @click="closeSantriModal" class="text-gray-400 hover:text-gray-600 text-2xl leading-none">&times;</button>
                </div>
                <div class="p-4 sm:p-6 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">NIS *</label>
                            <input v-model="formSantri.nis" type="text" placeholder="Nomor induk santri"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap *</label>
                            <input v-model="formSantri.nama" type="text" placeholder="Nama lengkap santri"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Jenis Kelamin *</label>
                            <select v-model="formSantri.jenis_kelamin"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                                <option value="">-- Pilih --</option>
                                <option value="1">Laki-laki</option>
                                <option value="2">Perempuan</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Kelas *</label>
                            <select v-model="formSantri.kelas_id"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                                <option value="">-- Pilih Kelas --</option>
                                <option v-for="k in kelas" :key="k.id" :value="k.id">{{ k.nama_kelas }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Tahun Ajaran</label>
                            <select v-model="formSantri.tahun_ajaran_id"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                                <option value="">Pakai tahun ajaran aktif</option>
                                <option v-for="t in tahunAjarans" :key="t.id" :value="t.id">{{ t.nama }}{{ t.is_aktif ? " (aktif)" : "" }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                            <select v-model="formSantri.status"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                                <option value="Aktif">Aktif</option>
                                <option value="Lulus">Lulus</option>
                                <option value="Keluar">Keluar</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Tempat Lahir</label>
                            <input v-model="formSantri.tempat_lahir" type="text" placeholder="Tempat lahir"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal Lahir</label>
                            <input v-model="formSantri.tanggal_lahir" type="date"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">No HP</label>
                            <input v-model="formSantri.no_hp" type="tel" inputmode="tel" placeholder="08xxxxxxxxxx"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Asrama</label>
                            <input v-model="formSantri.asrama" type="text" placeholder="Nama asrama"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Nama Wali</label>
                            <input v-model="formSantri.nama_wali" type="text" placeholder="Nama orang tua / wali"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">No HP Wali</label>
                            <input v-model="formSantri.no_hp_wali" type="tel" inputmode="tel" placeholder="08xxxxxxxxxx"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" />
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Alamat</label>
                        <textarea v-model="formSantri.alamat" rows="2" placeholder="Alamat lengkap"
                                  class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                    </div>
                </div>
                <div class="flex justify-end gap-3 p-4 sm:p-6 border-t border-gray-200">
                    <button @click="closeSantriModal" :disabled="isSubmitting"
                            class="px-4 py-2 text-sm text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 disabled:opacity-50">Batal</button>
                    <button @click="submitSantri" :disabled="isSubmitting"
                            class="px-4 py-2 text-sm text-white bg-blue-600 rounded-lg hover:bg-blue-700 disabled:opacity-50">
                        {{ isSubmitting ? "Menyimpan..." : "Simpan" }}
                    </button>
                </div>
            </div>
        </div>

        <!-- MODAL TAMBAH GURU -->
        <div
            v-if="showGuruModal"
            class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
            @click.self="closeGuruModal"
        >
            <div class="bg-white rounded-xl shadow-xl max-w-lg w-full max-h-[90vh] overflow-y-auto">
                <div class="flex justify-between items-center p-4 sm:p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-800">Tambah Guru</h3>
                    <button @click="closeGuruModal" class="text-gray-400 hover:text-gray-600 text-2xl leading-none">&times;</button>
                </div>
                <div class="p-4 sm:p-6 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap *</label>
                        <input v-model="formGuru.nama" type="text" placeholder="Nama lengkap guru"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" />
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">NIP</label>
                            <input v-model="formGuru.nip" type="text" placeholder="Opsional"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">No HP</label>
                            <input v-model="formGuru.no_hp" type="tel" inputmode="tel" placeholder="08xxxxxxxxxx"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" />
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Email (untuk login &amp; atur password)</label>
                        <input v-model="formGuru.email" type="email" autocomplete="off" placeholder="nama@email.com"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" />
                        <p class="text-xs text-gray-400 mt-1">
                            Isi agar guru punya akun. Tautan untuk membuat password dikirim ke email ini. Kosongkan bila belum ada akun.
                        </p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Mata Pelajaran</label>
                        <MapelAutocomplete v-model="formGuru.mapel_ids" :daftar="daftarMapel" :maks="maksMapel" />
                        <p class="text-xs text-gray-400 mt-1">Pilih dari saran. Jadwal per kelas diatur di menu Data Kelas.</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Wali Kelas</label>
                        <select v-model="formGuru.wali_kelas_id"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                            <option value="">Bukan wali kelas</option>
                            <option v-for="k in daftarKelas" :key="k.id" :value="k.id">
                                {{ k.nama_kelas }}<template v-if="k.walikelas_id"> (saat ini: {{ k.wali_nama }})</template>
                            </option>
                        </select>
                        <p class="text-xs text-gray-400 mt-1">Memilih kelas yang sudah punya wali akan menggantikan wali tersebut.</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Alamat</label>
                        <textarea v-model="formGuru.alamat" rows="3" placeholder="Alamat lengkap guru"
                                  class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                    </div>
                </div>
                <div class="flex justify-end gap-3 p-4 sm:p-6 border-t border-gray-200">
                    <button @click="closeGuruModal" :disabled="isSubmitting"
                            class="px-4 py-2 text-sm text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 disabled:opacity-50">Batal</button>
                    <button @click="submitGuru" :disabled="isSubmitting"
                            class="px-4 py-2 text-sm text-white bg-blue-600 rounded-lg hover:bg-blue-700 disabled:opacity-50">
                        {{ isSubmitting ? "Menyimpan..." : "Simpan" }}
                    </button>
                </div>
            </div>
        </div>
    </DashboardLayout>
</template>
