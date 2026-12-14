<script setup>
import { computed, ref, watch } from "vue";
import { Head, Link, router } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import Swal from "sweetalert2";

/**
 * Pengelolaan nilai oleh wali kelas.
 */
const props = defineProps({
    kelas: { type: Object, default: null },
    kelasOptions: { type: Array, default: () => [] },
    tahunAjarans: { type: Array, default: () => [] },
    tahunAjaranId: { type: Number, default: null },
    mapels: { type: Array, default: () => [] },
    santris: { type: Array, default: () => [] },
    nilai: { type: Object, default: () => ({}) },
    flash: Object,
});

const Toast = Swal.mixin({ toast: true, position: "top-end", showConfirmButton: false, timer: 3000, timerProgressBar: true });
watch(
    () => props.flash,
    (f) => {
        if (f?.success) Toast.fire({ icon: "success", title: f.success });
        if (f?.error) Toast.fire({ icon: "error", title: f.error });
    },
    { immediate: true, deep: true }
);

const CAWU = [1, 2, 3];
const kelasId = ref(props.kelas?.id ?? null);
const tahun = ref(props.tahunAjaranId);

const muat = () =>
    router.get(route("dashboard.walikelas.nilai"), { kelas_id: kelasId.value, tahun_ajaran_id: tahun.value }, { preserveScroll: true });

const total = computed(() => props.santris.length);

// ---- Kelengkapan ----
const sel = (m, c) => m.cawu[c];
const kelasSel = (cell) => {
    if (cell.lengkap) return "bg-green-50 text-green-700 border-green-200";
    if (cell.harian > 0 || cell.ujian > 0) return "bg-yellow-50 text-yellow-700 border-yellow-200";
    return "bg-gray-50 text-gray-400 border-gray-200";
};

const ringkasan = computed(() => {
    let lengkap = 0, semua = 0;
    props.mapels.forEach((m) => CAWU.forEach((c) => { semua++; if (m.cawu[c].lengkap) lengkap++; }));
    return { lengkap, semua };
});

// ---- Tampilan nilai ----
const tampilan = ref("cawu");
const cawuAktif = ref(1);
const santriAktif = ref(props.santris[0]?.id ?? null);
watch(() => props.santris, (s) => { if (!s.find((x) => x.id === santriAktif.value)) santriAktif.value = s[0]?.id ?? null; });

// PENTING: Ambil data nilai menggunakan ID Mapel (bukan nama) — JANGAN DIUBAH
const sel_ = (sid, mapelId, c) => props.nilai?.[sid]?.[mapelId]?.[c] ?? null;
const tampil = (v) => (v === null || v === undefined ? "–" : v);

const ratarata = (sid, c) => {
    const a = props.mapels.map((m) => sel_(sid, m.id, c)?.akhir).filter((v) => v !== null && v !== undefined);
    return a.length ? (a.reduce((x, y) => x + y, 0) / a.length).toFixed(1) : "–";
};

const santriTerpilih = computed(() => props.santris.find((s) => s.id === santriAktif.value));
</script>

<template>
    <Head title="Nilai Kelas" />

    <DashboardLayout title="Nilai Kelas">
        <div v-if="!kelas" class="bg-white rounded-xl shadow-sm border border-gray-200 p-8 text-center text-gray-500">
            Anda belum ditetapkan sebagai wali kelas di kelas mana pun.
        </div>

        <template v-else>
            <!-- FILTER -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4 mb-4">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Kelas</label>
                        <select v-model="kelasId" @change="muat"
                                class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 bg-white">
                            <option v-for="k in kelasOptions" :key="k.id" :value="k.id">{{ k.nama_kelas }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Tahun Ajaran</label>
                        <select v-model="tahun" @change="muat"
                                class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 bg-white">
                            <option v-for="t in tahunAjarans" :key="t.id" :value="t.id">{{ t.nama }}{{ t.is_aktif ? " (aktif)" : "" }}</option>
                        </select>
                    </div>
                    <div class="bg-blue-50 border border-blue-200 rounded-lg px-4 py-2.5 flex items-center justify-between">
                        <div>
                            <p class="text-xs text-blue-600 font-medium">Wali Kelas</p>
                            <p class="text-sm font-bold text-blue-800">{{ kelas.walikelas || "-" }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-xs text-blue-600 font-medium">Santri</p>
                            <p class="text-sm font-bold text-blue-800">{{ total }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- KELENGKAPAN -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 mb-4 overflow-hidden">
                <div class="px-4 py-3 border-b border-gray-200 bg-gray-50 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-gray-900">Kelengkapan Nilai per Mata Pelajaran</h3>
                    <span class="text-xs text-gray-500">{{ ringkasan.lengkap }}/{{ ringkasan.semua }} lengkap</span>
                </div>
                <div v-if="mapels.length === 0" class="px-6 py-12 text-center">
                    <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <p class="text-sm font-semibold text-gray-600">Belum ada mata pelajaran</p>
                    <p class="text-xs text-gray-400 mt-1">Atur jadwal guru di menu Data Kelas terlebih dahulu.</p>
                </div>
                <div v-else class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="text-xs text-gray-700 uppercase bg-gray-50">
                            <tr>
                                <th class="px-4 py-3">Mata Pelajaran</th>
                                <th class="px-4 py-3">Guru Pengampu</th>
                                <th v-for="c in CAWU" :key="c" class="px-4 py-3 text-center">Cawu {{ c }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="m in mapels" :key="m.id" class="border-b hover:bg-gray-50 transition">
                                <td class="px-4 py-3 font-medium text-gray-900">{{ m.nama }}</td>
                                <td class="px-4 py-3 text-xs text-gray-500">{{ m.guru.join(", ") || "-" }}</td>
                                <td v-for="c in CAWU" :key="c" class="px-3 py-2 text-center">
                                    <Link
                                        v-if="m.kelas_mapel[c]"
                                        :href="route('dashboard.nilai', { kelas_id: kelas.id, kelas_mapel_id: m.kelas_mapel[c], cawu: c, tahun_ajaran_id: tahun })"
                                        class="block border rounded-lg px-3 py-2 text-xs leading-tight hover:opacity-80 transition"
                                        :class="kelasSel(sel(m, c))"
                                    >
                                        <span class="font-semibold">H {{ sel(m, c).harian }}/{{ total }}</span>
                                        <span class="mx-1">·</span>
                                        <span class="font-semibold">U {{ sel(m, c).ujian }}/{{ total }}</span>
                                        <span v-if="sel(m, c).draft" class="block text-[10px] text-yellow-700 mt-0.5">{{ sel(m, c).draft }} belum dikirim</span>
                                    </Link>
                                    <span v-else class="text-gray-300">–</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- NILAI SANTRI -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="px-4 py-3 border-b border-gray-200 bg-gray-50 flex flex-wrap items-center gap-3 justify-between">
                    <h3 class="text-sm font-bold text-gray-900">Nilai Santri</h3>
                    <div class="flex gap-1 bg-gray-100 p-1 rounded-lg">
                        <button @click="tampilan = 'cawu'"
                                class="px-3 py-1.5 text-xs font-semibold rounded-md transition"
                                :class="tampilan === 'cawu' ? 'bg-blue-600 text-white shadow' : 'text-gray-600 hover:bg-gray-200'">
                            Per Cawu
                        </button>
                        <button @click="tampilan = 'santri'"
                                class="px-3 py-1.5 text-xs font-semibold rounded-md transition"
                                :class="tampilan === 'santri' ? 'bg-blue-600 text-white shadow' : 'text-gray-600 hover:bg-gray-200'">
                            Per Santri
                        </button>
                    </div>
                </div>

                <!-- Per Cawu -->
                <div v-if="tampilan === 'cawu'" class="p-4">
                    <div class="flex gap-2 mb-4">
                        <button v-for="c in CAWU" :key="c" @click="cawuAktif = c"
                                class="px-4 py-2 text-sm font-medium rounded-lg border transition"
                                :class="cawuAktif === c ? 'bg-blue-600 text-white border-blue-600 shadow' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50'">
                            Cawu {{ c }}
                        </button>
                    </div>
                    <div v-if="santris.length === 0" class="px-6 py-12 text-center">
                        <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <svg class="w-8 h-8 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                        </div>
                        <p class="text-sm font-semibold text-gray-600">Belum ada santri di kelas ini</p>
                        <p class="text-xs text-gray-400 mt-1">Tambahkan santri di menu Data Santri.</p>
                    </div>
                    <div v-else class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="text-xs text-gray-700 uppercase bg-gray-50">
                                <tr>
                                    <th class="px-3 py-2.5 w-10">No</th>
                                    <th class="px-3 py-2.5 min-w-[10rem]">Santri</th>
                                    <th v-for="m in mapels" :key="m.id" class="px-3 py-2.5 text-center whitespace-nowrap">{{ m.nama }}</th>
                                    <th class="px-3 py-2.5 text-center">Rata²</th>
                                    <th class="px-3 py-2.5"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(s, i) in santris" :key="s.id" class="border-b hover:bg-gray-50 transition">
                                    <td class="px-3 py-2 text-gray-500">{{ i + 1 }}</td>
                                    <td class="px-3 py-2">
                                        <div class="font-medium text-gray-900">{{ s.nama }}</div>
                                        <div class="text-xs text-gray-500">{{ s.nis }}</div>
                                    </td>
                                    <td v-for="m in mapels" :key="m.id" class="px-3 py-2 text-center text-xs whitespace-nowrap">
                                        <template v-if="sel_(s.id, m.id, cawuAktif)">
                                            {{ tampil(sel_(s.id, m.id, cawuAktif).harian) }} / {{ tampil(sel_(s.id, m.id, cawuAktif).ujian) }}
                                        </template>
                                        <span v-else class="text-gray-300">–</span>
                                    </td>
                                    <td class="px-3 py-2 text-center font-semibold">{{ ratarata(s.id, cawuAktif) }}</td>
                                    <td class="px-3 py-2 text-right whitespace-nowrap text-xs">
                                        <Link :href="route('dashboard.santri.show', s.id)" class="text-gray-500 hover:text-blue-600 mr-2">Detail</Link>
                                        <Link v-if="s.jenis_kelamin === 2" :href="route('dashboard.rapor.banat', { santri: s.id, tahun_ajaran_id: tahun })" class="text-blue-600 hover:underline">Rapor</Link>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p class="text-xs text-gray-500 mt-3">Format sel: nilai harian / nilai ujian.</p>
                </div>

                <!-- Per Santri -->
                <div v-else class="p-4">
                    <select v-model="santriAktif" class="border border-gray-300 rounded-lg p-2.5 text-sm mb-4 w-full sm:w-80 focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option v-for="s in santris" :key="s.id" :value="s.id">{{ s.nama }} ({{ s.nis }})</option>
                    </select>
                    <div v-if="santriTerpilih" class="overflow-x-auto">
                        <table class="w-full text-sm text-center">
                            <thead class="text-xs text-gray-700 uppercase bg-gray-50">
                                <tr>
                                    <th rowspan="2" class="px-3 py-2 text-left">Mata Pelajaran</th>
                                    <th v-for="c in CAWU" :key="c" colspan="3" class="px-3 py-1.5 border-l">Cawu {{ c }}</th>
                                </tr>
                                <tr>
                                    <template v-for="c in CAWU" :key="c">
                                        <th class="px-3 py-1.5 border-l">Harian</th><th class="px-3 py-1.5">Ujian</th><th class="px-3 py-1.5">Akhir</th>
                                    </template>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="m in mapels" :key="m.id" class="border-b hover:bg-gray-50 transition">
                                    <td class="px-3 py-2 text-left font-medium text-gray-900">{{ m.nama }}</td>
                                    <template v-for="c in CAWU" :key="c">
                                        <td class="px-3 py-2 border-l">{{ tampil(sel_(santriAktif, m.id, c)?.harian) }}</td>
                                        <td class="px-3 py-2">{{ tampil(sel_(santriAktif, m.id, c)?.ujian) }}</td>
                                        <td class="px-3 py-2 font-semibold">{{ tampil(sel_(santriAktif, m.id, c)?.akhir) }}</td>
                                    </template>
                                </tr>
                            </tbody>
                        </table>
                        <div class="mt-4 text-right" v-if="santriTerpilih.jenis_kelamin === 2">
                            <Link :href="route('dashboard.rapor.banat', { santri: santriAktif, tahun_ajaran_id: tahun })"
                                  class="inline-block px-4 py-2 text-sm text-white bg-blue-600 hover:bg-blue-700 rounded-lg">
                                Lihat Rapor Banat
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </DashboardLayout>
</template>