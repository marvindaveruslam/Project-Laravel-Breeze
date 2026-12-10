<script setup>
import { computed, reactive, watch } from "vue";
import { Head, Link, router, useForm } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import Swal from "sweetalert2";

const props = defineProps({
    penugasan: { type: Array, default: () => [] },
    tahunAjarans: { type: Array, default: () => [] },
    pilihan: { type: Object, required: true },
    santris: { type: Array, default: () => [] },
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

// ----- pilihan kelas / mapel / cawu / tahun ajaran -----
const pilih = reactive({ ...props.pilihan });
watch(() => props.pilihan, (p) => Object.assign(pilih, p), { deep: true });

// Mengambil daftar mapel berdasarkan kelas yang dipilih. mapels sekarang berisi array of objects.
const mapelOptions = computed(() => {
    const kelas = props.penugasan.find((p) => p.kelas_id === pilih.kelas_id);
    return kelas ? kelas.mapels : [];
});

const muat = (extra = {}) => {
    router.get(
        route("dashboard.nilai"),
        { 
            kelas_id: pilih.kelas_id, 
            mata_pelajaran_id: pilih.mata_pelajaran_id, // Gunakan ID
            cawu: pilih.cawu, 
            tahun_ajaran_id: pilih.tahun_ajaran_id, 
            ...extra 
        },
        { preserveScroll: true, preserveState: false }
    );
};
const gantiKelas = () => muat({ mata_pelajaran_id: undefined });
const gantiCawu = (c) => { pilih.cawu = c; muat(); };

// ----- form nilai -----
const toRows = (list) =>
    list.map((s) => ({ santri_id: s.id, nis: s.nis, nama: s.nama, nilai_harian: s.nilai_harian, nilai_ujian: s.nilai_ujian, status: s.status }));
const form = useForm({ nilai: toRows(props.santris) });
watch(() => props.santris, (l) => (form.nilai = toRows(l)), { deep: true });

const num = (v) => (v === null || v === undefined || v === "" ? null : Number(v));
const akhir = (r) => {
    const v = [num(r.nilai_harian), num(r.nilai_ujian)].filter((x) => x !== null && !Number.isNaN(x));
    return v.length ? Math.round(v.reduce((a, b) => a + b, 0) / v.length) : null;
};

const terisi = computed(() => form.nilai.filter((r) => num(r.nilai_harian) !== null || num(r.nilai_ujian) !== null).length);

const simpan = () => {
    form
        .transform((d) => ({
            kelas_id: pilih.kelas_id,
            mata_pelajaran_id: pilih.mata_pelajaran_id, // Kirim ID ke Controller
            cawu: pilih.cawu,
            tahun_ajaran_id: pilih.tahun_ajaran_id,
            nilai: d.nilai.map(({ santri_id, nilai_harian, nilai_ujian }) => ({ santri_id, nilai_harian, nilai_ujian })),
        }))
        .put(route("dashboard.nilai.simpan"), { preserveScroll: true });
};

const statusLabel = (s) => (s === "terkirim" ? "Terkirim" : s === "draft" ? "Belum dikirim" : "-");
const statusClass = (s) =>
    s === "terkirim" ? "bg-green-100 text-green-700" : s === "draft" ? "bg-yellow-100 text-yellow-700" : "bg-gray-100 text-gray-500";

// Helper untuk menampilkan nama mapel di header tabel
const namaMapelTerpilih = computed(() => {
    const mapel = mapelOptions.value.find(m => m.id == pilih.mata_pelajaran_id);
    return mapel ? mapel.nama : '-';
});
</script>

<template>
    <Head title="Input Nilai" />

    <DashboardLayout title="Input Nilai">
        <div v-if="penugasan.length === 0" class="bg-white rounded-lg shadow-sm border border-gray-200 p-8 text-center text-gray-500">
            Belum ada kelas dan mata pelajaran yang Anda ampu. Hubungi admin untuk mengatur jadwal mengajar Anda.
        </div>

        <template v-else>
            <!-- Filter -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 mb-4">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Kelas</label>
                        <select v-model="pilih.kelas_id" @change="gantiKelas" class="w-full border border-gray-300 rounded-lg p-2 text-sm">
                            <option v-for="p in penugasan" :key="p.kelas_id" :value="p.kelas_id">{{ p.nama_kelas }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Mata Pelajaran</label>
                        <!-- DROPDOWN MAPEL: value pakai ID, tampilan pakai nama -->
                        <select v-model="pilih.mata_pelajaran_id" @change="muat()" class="w-full border border-gray-300 rounded-lg p-2 text-sm">
                            <option v-for="m in mapelOptions" :key="m.id" :value="m.id">{{ m.nama }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Tahun Ajaran</label>
                        <select v-model="pilih.tahun_ajaran_id" @change="muat()" class="w-full border border-gray-300 rounded-lg p-2 text-sm">
                            <option v-for="t in tahunAjarans" :key="t.id" :value="t.id">{{ t.nama }}{{ t.is_aktif ? " (aktif)" : "" }}</option>
                        </select>
                    </div>
                </div>

                <!-- Tab cawu -->
                <div class="flex gap-2 mt-4">
                    <button
                        v-for="c in CAWU"
                        :key="c"
                        @click="gantiCawu(c)"
                        class="px-4 py-1.5 text-sm rounded-lg border transition"
                        :class="pilih.cawu === c ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50'"
                    >
                        Cawu {{ c }}
                    </button>
                </div>
            </div>

            <!-- Tabel nilai -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="px-4 py-3 border-b border-gray-200 bg-gray-50 rounded-t-lg flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <!-- Tampilkan Nama Mapel dari ID -->
                        <h3 class="text-sm font-bold text-gray-900">{{ namaMapelTerpilih }} · Cawu {{ pilih.cawu }}</h3>
                        <p class="text-xs text-gray-500">{{ terisi }} dari {{ form.nilai.length }} santri sudah terisi</p>
                    </div>
                    <Link :href="route('dashboard.nilai.kirim', { tahun_ajaran_id: pilih.tahun_ajaran_id })" class="text-sm text-blue-600 hover:underline">
                        Ke halaman Kirim Nilai →
                    </Link>
                </div>

                <p v-if="form.nilai.length === 0" class="text-sm text-gray-500 text-center py-8">Belum ada santri di kelas ini.</p>

                <div v-else class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="text-xs text-gray-700 uppercase bg-gray-50">
                            <tr>
                                <th class="px-3 py-2 w-10">No</th>
                                <th class="px-3 py-2">Nama Santri</th>
                                <th class="px-3 py-2 w-32 text-center">Nilai Harian</th>
                                <th class="px-3 py-2 w-32 text-center">Nilai Ujian</th>
                                <th class="px-3 py-2 w-24 text-center">Akhir</th>
                                <th class="px-3 py-2 w-32 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(r, i) in form.nilai" :key="r.santri_id" class="border-b">
                                <td class="px-3 py-2 text-gray-500">{{ i + 1 }}</td>
                                <td class="px-3 py-2">
                                    <div class="font-medium text-gray-900">{{ r.nama }}</div>
                                    <div class="text-xs text-gray-500">{{ r.nis }}</div>
                                </td>
                                <td class="px-3 py-2">
                                    <input v-model="r.nilai_harian" type="number" min="0" max="100"
                                        class="w-full border border-gray-300 rounded p-1.5 text-sm text-center focus:ring-blue-500 focus:border-blue-500" />
                                    <p v-if="form.errors[`nilai.${i}.nilai_harian`]" class="text-xs text-red-600">0–100</p>
                                </td>
                                <td class="px-3 py-2">
                                    <input v-model="r.nilai_ujian" type="number" min="0" max="100"
                                        class="w-full border border-gray-300 rounded p-1.5 text-sm text-center focus:ring-blue-500 focus:border-blue-500" />
                                    <p v-if="form.errors[`nilai.${i}.nilai_ujian`]" class="text-xs text-red-600">0–100</p>
                                </td>
                                <td class="px-3 py-2 text-center font-semibold text-gray-900">{{ akhir(r) ?? "-" }}</td>
                                <td class="px-3 py-2 text-center">
                                    <span class="px-2 py-0.5 rounded-full text-xs" :class="statusClass(r.status)">{{ statusLabel(r.status) }}</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="form.nilai.length" class="flex justify-end p-4">
                    <button @click="simpan" :disabled="form.processing"
                        class="px-5 py-2 text-sm text-white bg-blue-600 hover:bg-blue-700 rounded-lg disabled:opacity-50 transition">
                        {{ form.processing ? "Menyimpan..." : "Simpan Nilai" }}
                    </button>
                </div>
            </div>
        </template>
    </DashboardLayout>
</template>