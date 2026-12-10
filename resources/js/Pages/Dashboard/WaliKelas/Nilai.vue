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
const tampilan = ref("cawu"); // cawu | santri
const cawuAktif = ref(1);
const santriAktif = ref(props.santris[0]?.id ?? null);
watch(() => props.santris, (s) => { if (!s.find((x) => x.id === santriAktif.value)) santriAktif.value = s[0]?.id ?? null; });

// PENTING: Ambil data nilai menggunakan ID Mapel (bukan nama)
const sel_ = (sid, mapelId, c) => props.nilai?.[sid]?.[mapelId]?.[c] ?? null;
const tampil = (v) => (v === null || v === undefined ? "–" : v);

const ratarata = (sid, c) => {
    // PENTING: mapel.id (bukan m.nama)
    const a = props.mapels.map((m) => sel_(sid, m.id, c)?.akhir).filter((v) => v !== null && v !== undefined);
    return a.length ? (a.reduce((x, y) => x + y, 0) / a.length).toFixed(1) : "–";
};

const santriTerpilih = computed(() => props.santris.find((s) => s.id === santriAktif.value));
</script>

<template>
    <Head title="Nilai Kelas" />

    <DashboardLayout title="Nilai Kelas">
        <div v-if="!kelas" class="bg-white rounded-lg shadow-sm border border-gray-200 p-8 text-center text-gray-500">
            Anda belum ditetapkan sebagai wali kelas di kelas mana pun.
        </div>

        <template v-else>
            <!-- Filter -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 mb-4 grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Kelas</label>
                    <select v-model="kelasId" @change="muat" class="w-full border border-gray-300 rounded-lg p-2 text-sm">
                        <option v-for="k in kelasOptions" :key="k.id" :value="k.id">{{ k.nama_kelas }}</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Tahun Ajaran</label>
                    <select v-model="tahun" @change="muat" class="w-full border border-gray-300 rounded-lg p-2 text-sm">
                        <option v-for="t in tahunAjarans" :key="t.id" :value="t.id">{{ t.nama }}{{ t.is_aktif ? " (aktif)" : "" }}</option>
                    </select>
                </div>
                <div class="text-sm text-gray-600">
                    <div>Wali kelas: <b>{{ kelas.walikelas || "-" }}</b></div>
                    <div>{{ total }} santri · {{ ringkasan.lengkap }}/{{ ringkasan.semua }} nilai mapel-cawu lengkap</div>
                </div>
            </div>

            <!-- Kelengkapan -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-4">
                <div class="px-4 py-3 border-b border-gray-200 bg-gray-50 rounded-t-lg">
                    <h3 class="text-sm font-bold text-gray-900">Kelengkapan Nilai per Mata Pelajaran</h3>
                    <!-- Teks keterangan panjang sudah dihapus -->
                </div>
                <p v-if="mapels.length === 0" class="text-sm text-gray-500 text-center py-6">Belum ada mata pelajaran di jadwal kelas ini.</p>
                <div v-else class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="text-xs text-gray-700 uppercase bg-gray-50">
                            <tr>
                                <th class="px-3 py-2">Mata Pelajaran</th>
                                <th class="px-3 py-2">Guru Pengampu</th>
                                <th v-for="c in CAWU" :key="c" class="px-3 py-2 text-center">Cawu {{ c }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="m in mapels" :key="m.id" class="border-b">
                                <td class="px-3 py-2 font-medium text-gray-900">{{ m.nama }}</td>
                                <td class="px-3 py-2 text-xs text-gray-500">{{ m.guru.join(", ") || "-" }}</td>
                                <td v-for="c in CAWU" :key="c" class="px-2 py-1.5 text-center">
                                    <Link
                                        v-if="m.kelas_mapel[c]"
                                        :href="route('dashboard.nilai', { kelas_id: kelas.id, kelas_mapel_id: m.kelas_mapel[c], cawu: c, tahun_ajaran_id: tahun })"
                                        class="block border rounded-md px-2 py-1 text-xs leading-tight hover:opacity-80"
                                        :class="kelasSel(sel(m, c))"
                                    >
                                        H {{ sel(m, c).harian }}/{{ total }} · U {{ sel(m, c).ujian }}/{{ total }}
                                        <span v-if="sel(m, c).draft" class="block text-[10px] text-yellow-700">{{ sel(m, c).draft }} belum dikirim guru</span>
                                    </Link>
                                    <span v-else class="text-gray-300">–</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Nilai -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="px-4 py-3 border-b border-gray-200 bg-gray-50 rounded-t-lg flex flex-wrap items-center gap-2 justify-between">
                    <h3 class="text-sm font-bold text-gray-900">Nilai Santri</h3>
                    <div class="flex gap-2 text-sm">
                        <button @click="tampilan = 'cawu'" class="px-3 py-1 rounded-lg border"
                            :class="tampilan === 'cawu' ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-gray-700 border-gray-300'">Per Cawu</button>
                        <button @click="tampilan = 'santri'" class="px-3 py-1 rounded-lg border"
                            :class="tampilan === 'santri' ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-gray-700 border-gray-300'">Per Santri</button>
                    </div>
                </div>

                <!-- Per cawu: santri x mapel -->
                <div v-if="tampilan === 'cawu'" class="p-4">
                    <div class="flex gap-2 mb-3">
                        <button v-for="c in CAWU" :key="c" @click="cawuAktif = c" class="px-3 py-1 text-sm rounded-lg border"
                            :class="cawuAktif === c ? 'bg-gray-800 text-white border-gray-800' : 'bg-white text-gray-700 border-gray-300'">Cawu {{ c }}</button>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="text-xs text-gray-700 uppercase bg-gray-50">
                                <tr>
                                    <th class="px-2 py-2 w-8">No</th>
                                    <th class="px-2 py-2 min-w-[10rem]">Santri</th>
                                    <th v-for="m in mapels" :key="m.id" class="px-2 py-2 text-center whitespace-nowrap">{{ m.nama }}</th>
                                    <th class="px-2 py-2 text-center">Rata²</th>
                                    <th class="px-2 py-2"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(s, i) in santris" :key="s.id" class="border-b">
                                    <td class="px-2 py-1.5 text-gray-500">{{ i + 1 }}</td>
                                    <td class="px-2 py-1.5">
                                        <div class="font-medium text-gray-900">{{ s.nama }}</div>
                                        <div class="text-xs text-gray-500">{{ s.nis }}</div>
                                    </td>
                                    <!-- PENTING: pakai m.id untuk ambil data -->
                                    <td v-for="m in mapels" :key="m.id" class="px-2 py-1.5 text-center text-xs whitespace-nowrap">
                                        <template v-if="sel_(s.id, m.id, cawuAktif)">
                                            {{ tampil(sel_(s.id, m.id, cawuAktif).harian) }} / {{ tampil(sel_(s.id, m.id, cawuAktif).ujian) }}
                                        </template>
                                        <span v-else class="text-gray-300">–</span>
                                    </td>
                                    <td class="px-2 py-1.5 text-center font-semibold">{{ ratarata(s.id, cawuAktif) }}</td>
                                    <td class="px-2 py-1.5 text-right whitespace-nowrap text-xs">
                                        <Link :href="route('dashboard.santri.show', s.id)" class="text-gray-500 hover:text-blue-600 mr-2">Detail</Link>
                                        <Link v-if="s.jenis_kelamin === 2" :href="route('dashboard.rapor.banat', { santri: s.id, tahun_ajaran_id: tahun })" class="text-blue-600 hover:underline">Rapor</Link>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p class="text-xs text-gray-500 mt-2">Format sel: nilai harian / nilai ujian.</p>
                </div>

                <!-- Per santri: mapel x cawu -->
                <div v-else class="p-4">
                    <select v-model="santriAktif" class="border border-gray-300 rounded-lg p-2 text-sm mb-3 w-full sm:w-80">
                        <option v-for="s in santris" :key="s.id" :value="s.id">{{ s.nama }} ({{ s.nis }})</option>
                    </select>
                    <div v-if="santriTerpilih" class="overflow-x-auto">
                        <table class="w-full text-sm text-center">
                            <thead class="text-xs text-gray-700 uppercase bg-gray-50">
                                <tr>
                                    <th rowspan="2" class="px-2 py-2 text-left">Mata Pelajaran</th>
                                    <th v-for="c in CAWU" :key="c" colspan="3" class="px-2 py-1 border-l">Cawu {{ c }}</th>
                                </tr>
                                <tr>
                                    <template v-for="c in CAWU" :key="c">
                                        <th class="px-2 py-1 border-l">Harian</th><th class="px-2 py-1">Ujian</th><th class="px-2 py-1">Akhir</th>
                                    </template>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- PENTING: pakai m.id -->
                                <tr v-for="m in mapels" :key="m.id" class="border-b">
                                    <td class="px-2 py-1.5 text-left font-medium text-gray-900">{{ m.nama }}</td>
                                    <template v-for="c in CAWU" :key="c">
                                        <td class="px-2 py-1.5 border-l">{{ tampil(sel_(santriAktif, m.id, c)?.harian) }}</td>
                                        <td class="px-2 py-1.5">{{ tampil(sel_(santriAktif, m.id, c)?.ujian) }}</td>
                                        <td class="px-2 py-1.5 font-semibold">{{ tampil(sel_(santriAktif, m.id, c)?.akhir) }}</td>
                                    </template>
                                </tr>
                            </tbody>
                        </table>
                        <div class="mt-3 text-right" v-if="santriTerpilih.jenis_kelamin === 2">
                            <Link :href="route('dashboard.rapor.banat', { santri: santriAktif, tahun_ajaran_id: tahun })"
                                class="px-4 py-2 text-sm text-white bg-blue-600 hover:bg-blue-700 rounded-lg">Lihat Rapor Banat</Link>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </DashboardLayout>
</template>