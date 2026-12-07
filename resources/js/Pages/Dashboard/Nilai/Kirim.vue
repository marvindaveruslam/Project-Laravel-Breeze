<script setup>
import { computed, ref, watch } from "vue";
import { Head, Link, router } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import Swal from "sweetalert2";

/** Halaman khusus guru untuk mengirim nilai (per kelas, mapel, cawu) ke wali kelas. */
const props = defineProps({
    daftar: { type: Array, default: () => [] },
    tahunAjarans: { type: Array, default: () => [] },
    tahunAjaranId: { type: Number, default: null },
    flash: Object,
});

const Toast = Swal.mixin({ toast: true, position: "top-end", showConfirmButton: false, timer: 3500, timerProgressBar: true });
watch(
    () => props.flash,
    (f) => {
        if (f?.success) Toast.fire({ icon: "success", title: f.success });
        if (f?.error) Toast.fire({ icon: "error", title: f.error });
    },
    { immediate: true, deep: true }
);

const tahun = ref(props.tahunAjaranId);
const ganti = () => router.get(route("dashboard.nilai.kirim"), { tahun_ajaran_id: tahun.value }, { preserveScroll: true });

// Kelompokkan per kelas
const perKelas = computed(() => {
    const g = {};
    props.daftar.forEach((d) => {
        (g[d.kelas_id] ??= { kelas: d.kelas, walikelas: d.walikelas, baris: [] }).baris.push(d);
    });
    return Object.values(g);
});

const status = (d) => {
    if (d.draft > 0) return { teks: `${d.draft} perubahan belum dikirim`, kelas: "bg-yellow-100 text-yellow-700" };
    if (d.terkirim > 0) return { teks: "Sudah terkirim", kelas: "bg-green-100 text-green-700" };
    return { teks: "Belum ada nilai", kelas: "bg-gray-100 text-gray-500" };
};
const perluKirim = (d) => d.draft > 0;
const lengkap = (d) => d.total_santri > 0 && d.harian_terisi >= d.total_santri && d.ujian_terisi >= d.total_santri;

const tgl = (iso) =>
    iso ? new Date(iso).toLocaleString("id-ID", { day: "numeric", month: "short", year: "numeric", hour: "2-digit", minute: "2-digit" }) : "-";

const kirim = async (d) => {
    const belumLengkap = !lengkap(d);
    const r = await Swal.fire({
        title: `Kirim nilai ${d.mapel} Cawu ${d.cawu}?`,
        html:
            `Kelas <b>${d.kelas}</b>${d.walikelas ? ` · wali kelas <b>${d.walikelas}</b>` : ""}.` +
            (belumLengkap
                ? `<br><br><span style="color:#b45309">Nilai belum lengkap: harian ${d.harian_terisi}/${d.total_santri}, ujian ${d.ujian_terisi}/${d.total_santri}.</span>`
                : ""),
        icon: belumLengkap ? "warning" : "question",
        showCancelButton: true,
        confirmButtonText: "Kirim",
        cancelButtonText: "Batal",
    });
    if (!r.isConfirmed) return;

    router.post(
        route("dashboard.nilai.kirim.store"),
        { kelas_id: d.kelas_id, mapel: d.mapel, cawu: d.cawu, tahun_ajaran_id: tahun.value },
        { preserveScroll: true }
    );
};
</script>

<template>
    <Head title="Kirim Nilai" />

    <DashboardLayout title="Kirim Nilai">
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 mb-4 flex flex-wrap items-end gap-4 justify-between">
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Tahun Ajaran</label>
                <select v-model="tahun" @change="ganti" class="border border-gray-300 rounded-lg p-2 text-sm">
                    <option v-for="t in tahunAjarans" :key="t.id" :value="t.id">{{ t.nama }}{{ t.is_aktif ? " (aktif)" : "" }}</option>
                </select>
            </div>
            <p class="text-sm text-gray-500 max-w-md">
                Nilai yang dikirim otomatis muncul di halaman wali kelas. Jika Anda mengubah nilai setelah dikirim, kirim ulang agar perubahan terlihat.
            </p>
        </div>

        <div v-if="perKelas.length === 0" class="bg-white rounded-lg shadow-sm border border-gray-200 p-8 text-center text-gray-500">
            Anda belum memiliki kelas dan mata pelajaran yang diampu.
        </div>

        <div v-for="k in perKelas" :key="k.kelas" class="bg-white rounded-lg shadow-sm border border-gray-200 mb-4">
            <div class="px-4 py-3 border-b border-gray-200 bg-gray-50 rounded-t-lg">
                <h3 class="text-sm font-bold text-gray-900">Kelas {{ k.kelas }}</h3>
                <p class="text-xs text-gray-500">Wali kelas: {{ k.walikelas || "belum ditetapkan" }}</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs text-gray-700 uppercase bg-gray-50">
                        <tr>
                            <th class="px-3 py-2">Mata Pelajaran</th>
                            <th class="px-3 py-2 w-20 text-center">Cawu</th>
                            <th class="px-3 py-2 w-24 text-center">Harian</th>
                            <th class="px-3 py-2 w-24 text-center">Ujian</th>
                            <th class="px-3 py-2">Status</th>
                            <th class="px-3 py-2">Terakhir dikirim</th>
                            <th class="px-3 py-2 w-28"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="d in k.baris" :key="`${d.mapel}-${d.cawu}`" class="border-b">
                            <td class="px-3 py-2 font-medium text-gray-900">{{ d.mapel }}</td>
                            <td class="px-3 py-2 text-center">{{ d.cawu }}</td>
                            <td class="px-3 py-2 text-center">{{ d.harian_terisi }}/{{ d.total_santri }}</td>
                            <td class="px-3 py-2 text-center">{{ d.ujian_terisi }}/{{ d.total_santri }}</td>
                            <td class="px-3 py-2">
                                <span class="px-2 py-0.5 rounded-full text-xs" :class="status(d).kelas">{{ status(d).teks }}</span>
                            </td>
                            <td class="px-3 py-2 text-xs text-gray-500">{{ tgl(d.dikirim_at) }}</td>
                            <td class="px-3 py-2 text-right whitespace-nowrap">
                                <Link
                                    :href="route('dashboard.nilai', { kelas_id: d.kelas_id, mapel: d.mapel, cawu: d.cawu, tahun_ajaran_id: tahun })"
                                    class="text-xs text-gray-500 hover:text-blue-600 mr-2"
                                >Isi</Link>
                                <button
                                    @click="kirim(d)"
                                    :disabled="!perluKirim(d)"
                                    class="px-3 py-1 text-xs text-white bg-blue-600 hover:bg-blue-700 rounded-lg disabled:opacity-40 disabled:cursor-not-allowed"
                                >Kirim</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </DashboardLayout>
</template>
