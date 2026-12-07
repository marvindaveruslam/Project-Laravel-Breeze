<script setup>
import { ref, computed, watch } from "vue";
import { Head, Link, router } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import Swal from "sweetalert2";

/**
 * Daftar santri untuk wali kelas & guru pengampu (admin/operator memakai Santri/Index.vue).
 * Wali kelas melihat detail santri di kelasnya; guru hanya melihat nama, NIS, dan kelas.
 */
const props = defineProps({
    santris: {
        type: Object,
        default: () => ({ data: [], current_page: 1, last_page: 1, total: 0, from: 0, to: 0 }),
    },
    stats: { type: Object, default: () => ({ total: 0, laki_laki: 0, perempuan: 0 }) },
    filters: { type: Object, default: () => ({ search: "" }) },
    access: { type: Object, default: () => ({ mode: "guru" }) },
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

// ---- Pencarian (server-side, debounce) ----
const search = ref(props.filters?.search || "");
let timer = null;
watch(search, (val) => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        router.get(route("dashboard.santri"), { search: val || undefined }, { preserveState: true, preserveScroll: true, replace: true });
    }, 400);
});

// ---- Pagination ----
const WINDOW = 10;
const pageNumbers = computed(() => {
    const current = props.santris.current_page || 1;
    const last = props.santris.last_page || 1;
    let start = Math.max(1, current - Math.floor(WINDOW / 2));
    let end = start + WINDOW - 1;
    if (end > last) {
        end = last;
        start = Math.max(1, end - WINDOW + 1);
    }
    const pages = [];
    for (let i = start; i <= end; i++) pages.push(i);
    return pages;
});
const goToPage = (page) => {
    if (page < 1 || page > props.santris.last_page || page === props.santris.current_page) return;
    router.get(route("dashboard.santri"), { search: search.value || undefined, page }, { preserveState: true });
};

const jk = (v) => (v === 1 ? "Laki-laki" : v === 2 ? "Perempuan" : "-");
</script>

<template>
    <Head title="Data Santri" />

    <DashboardLayout title="Data Santri">
        <!-- Statistik -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
            <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-100">
                <p class="text-sm font-medium text-gray-500">Total Santri</p>
                <p class="text-2xl font-bold text-gray-900 mt-1">{{ stats.total }}</p>
            </div>
            <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-100">
                <p class="text-sm font-medium text-gray-500">Laki-laki</p>
                <p class="text-2xl font-bold text-blue-600 mt-1">{{ stats.laki_laki }}</p>
            </div>
            <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-100">
                <p class="text-sm font-medium text-gray-500">Perempuan</p>
                <p class="text-2xl font-bold text-pink-600 mt-1">{{ stats.perempuan }}</p>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-6 border-b border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <h3 class="text-lg font-bold text-gray-900">Daftar Santri</h3>
                    <p class="text-sm text-gray-500 mt-1">
                        Menampilkan {{ santris.from || 0 }}–{{ santris.to || 0 }} dari {{ santris.total || 0 }} santri
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    <input
                        v-model="search"
                        type="text"
                        class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-64 p-2"
                        placeholder="Cari nama, NIS, atau kelas..."
                    />
                    <Link :href="route('dashboard.nilai')" class="text-white bg-blue-600 hover:bg-blue-700 font-medium rounded-lg text-sm px-4 py-2 whitespace-nowrap transition">
                        Input Nilai
                    </Link>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left text-gray-500">
                    <thead class="text-xs text-gray-700 uppercase bg-gray-50">
                        <tr>
                            <th class="px-6 py-3">#</th>
                            <th class="px-6 py-3">Nama</th>
                            <th class="px-6 py-3">NIS</th>
                            <th v-if="access.mode !== 'guru'" class="px-6 py-3">JK</th>
                            <th class="px-6 py-3">Kelas</th>
                            <th v-if="access.mode !== 'guru'" class="px-6 py-3">Status</th>
                            <th v-if="access.mode !== 'guru'" class="px-6 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="santris.data.length === 0">
                            <td colspan="7" class="px-6 py-4 text-center text-gray-500">Belum ada data santri.</td>
                        </tr>
                        <tr v-for="(s, index) in santris.data" :key="s.id" class="bg-white border-b hover:bg-gray-50 transition">
                            <td class="px-6 py-3">{{ (santris.from || 1) + index }}</td>
                            <td class="px-6 py-3">
                                <component
                                    :is="s.can_detail ? Link : 'div'"
                                    :href="s.can_detail ? route('dashboard.santri.show', s.id) : undefined"
                                    class="flex items-center gap-3 group"
                                >
                                    <span class="w-8 h-8 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center font-bold">
                                        {{ (s.nama || "?").charAt(0).toUpperCase() }}
                                    </span>
                                    <span class="font-medium text-gray-900" :class="{ 'group-hover:text-blue-600 transition': s.can_detail }">{{ s.nama }}</span>
                                </component>
                            </td>
                            <td class="px-6 py-3">{{ s.nis }}</td>
                            <td v-if="access.mode !== 'guru'" class="px-6 py-3">{{ jk(s.jenis_kelamin) }}</td>
                            <td class="px-6 py-3">
                                <span class="bg-purple-100 text-purple-800 text-xs font-medium px-2.5 py-0.5 rounded">{{ s.kelas || "-" }}</span>
                            </td>
                            <td v-if="access.mode !== 'guru'" class="px-6 py-3">
                                <span
                                    v-if="s.status"
                                    class="px-2 py-1 rounded text-xs font-medium"
                                    :class="{
                                        'bg-green-100 text-green-700': s.status === 'Aktif',
                                        'bg-yellow-100 text-yellow-700': s.status === 'Lulus',
                                        'bg-red-100 text-red-700': s.status === 'Keluar',
                                    }"
                                >{{ s.status }}</span>
                                <span v-else>-</span>
                            </td>
                            <td v-if="access.mode !== 'guru'" class="px-6 py-3">
                                <Link v-if="s.can_detail" :href="route('dashboard.santri.show', s.id)" class="text-blue-600 hover:text-blue-900 font-medium">Buka</Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="santris.last_page > 1" class="p-4 border-t border-gray-100 flex flex-col md:flex-row items-center justify-between gap-3">
                <p class="text-sm text-gray-500">Halaman {{ santris.current_page }} dari {{ santris.last_page }}</p>
                <div class="flex items-center gap-1 flex-wrap justify-center">
                    <button @click="goToPage(santris.current_page - 1)" :disabled="santris.current_page === 1"
                        class="px-3 py-1.5 text-sm border rounded-lg disabled:opacity-40 disabled:cursor-not-allowed hover:bg-gray-50 transition">Previous</button>
                    <button v-if="pageNumbers[0] > 1" @click="goToPage(1)" class="px-3 py-1.5 text-sm border rounded-lg hover:bg-gray-50 transition">1 …</button>
                    <button v-for="p in pageNumbers" :key="p" @click="goToPage(p)" class="px-3 py-1.5 text-sm border rounded-lg transition"
                        :class="p === santris.current_page ? 'bg-blue-600 text-white border-blue-600' : 'hover:bg-gray-50'">{{ p }}</button>
                    <button v-if="pageNumbers[pageNumbers.length - 1] < santris.last_page" @click="goToPage(santris.last_page)"
                        class="px-3 py-1.5 text-sm border rounded-lg hover:bg-gray-50 transition">… {{ santris.last_page }}</button>
                    <button @click="goToPage(santris.current_page + 1)" :disabled="santris.current_page === santris.last_page"
                        class="px-3 py-1.5 text-sm border rounded-lg disabled:opacity-40 disabled:cursor-not-allowed hover:bg-gray-50 transition">Next</button>
                </div>
            </div>
        </div>
    </DashboardLayout>
</template>
