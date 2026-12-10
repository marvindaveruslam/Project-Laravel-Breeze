<script setup>
import { ref, computed, watch } from "vue";
import { router, Head } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import Swal from "sweetalert2";

const props = defineProps({
    pembayarans: { type: Array, default: () => [] },
    santris: { type: Array, default: () => [] },
    kelas: { type: Array, default: () => [] },
    flash: Object,
});

// ============================================
// TOAST NOTIFICATION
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

// ============================================
// DATA
// ============================================
const transactions = computed(() => props.pembayarans || []);

// ============================================
// STATE INTERAKSI
// ============================================
const searchQuery = ref("");
const filterKelas = ref("");
const filterStatus = ref("");
const currentPage = ref(1);
const itemsPerPage = ref(5);
const showModal = ref(false);
const isEdit = ref(false);
const currentId = ref(null);
const isLoading = ref(false);

const today = () => new Date().toISOString().split("T")[0];

const emptyForm = () => ({
    santri_id: "",
    kelas_id: "",
    tagihan: "",
    terbayar: 0,
    tanggal: today(),
    keterangan: "",
});
const formData = ref(emptyForm());

// ============================================
// DROPDOWN FORM (dari database Santri & Kelas)
// ============================================
// Pilih kelas dulu -> daftar santri menyempit ke kelas itu.
const santriOptions = computed(() => {
    if (!formData.value.kelas_id) return props.santris;
    return props.santris.filter((s) => s.kelas_id == formData.value.kelas_id);
});

// Pilih santri -> kelas terisi otomatis sesuai data santri.
const onSantriChange = () => {
    const s = props.santris.find((x) => x.id == formData.value.santri_id);
    if (s && s.kelas_id) formData.value.kelas_id = s.kelas_id;
};

// Ganti kelas -> kosongkan santri bila tidak ada di kelas tersebut.
const onKelasChange = () => {
    const s = props.santris.find((x) => x.id == formData.value.santri_id);
    if (s && s.kelas_id != formData.value.kelas_id) {
        formData.value.santri_id = "";
    }
};

// Status ditampilkan langsung di form (dihitung dari nominal)
const statusDariNominal = (tagihan, terbayar) => {
    const t = Number(tagihan) || 0;
    const b = Number(terbayar) || 0;
    if (t > 0 && b >= t) return "Lunas";
    return b > 0 ? "Kurang" : "Belum Bayar";
};
const previewStatus = computed(() =>
    statusDariNominal(formData.value.tagihan, formData.value.terbayar),
);

// ============================================
// STATISTIK OTOMATIS
// ============================================
const stats = computed(() => {
    const list = transactions.value;
    const totalTransaksi = list.length;
    const totalTagihan = list.reduce((sum, i) => sum + i.tagihan, 0);
    const totalTerbayar = list.reduce((sum, i) => sum + i.terbayar, 0);
    const totalKurang = list.reduce((sum, i) => sum + i.kekurangan, 0);
    const lunas = list.filter((i) => i.status === "Lunas").length;
    const belumLunas = totalTransaksi - lunas;
    const persentase =
        totalTagihan > 0 ? Math.min(100, (totalTerbayar / totalTagihan) * 100) : 0;
    const totalSantri = new Set(list.map((i) => i.santri_id)).size;

    return {
        totalTransaksi,
        totalSantri,
        totalTagihan,
        totalTerbayar,
        totalKurang,
        lunas,
        belumLunas,
        persentase,
    };
});

// ============================================
// FORMATTERS
// ============================================
const formatRupiah = (value) =>
    new Intl.NumberFormat("id-ID", {
        style: "currency",
        currency: "IDR",
        minimumFractionDigits: 0,
        maximumFractionDigits: 0,
    }).format(value || 0);

const formatDate = (date) => {
    if (!date) return "-";
    return new Date(date).toLocaleDateString("id-ID", {
        day: "numeric",
        month: "long",
        year: "numeric",
    });
};

const getInitials = (name) => {
    if (!name) return "S";
    return name
        .split(" ")
        .map((word) => word[0])
        .join("")
        .slice(0, 3)
        .toUpperCase();
};

const getStatusBadge = (status) => {
    const map = {
        Lunas: "bg-green-100 text-green-700",
        Kurang: "bg-yellow-100 text-yellow-700",
        "Belum Bayar": "bg-red-100 text-red-700",
    };
    return map[status] || "bg-gray-100 text-gray-700";
};

// ============================================
// FILTER & PAGINATION
// ============================================
const filteredTransactions = computed(() => {
    let data = transactions.value;

    if (searchQuery.value) {
        const q = searchQuery.value.toLowerCase();
        data = data.filter(
            (item) =>
                item.santri?.nama?.toLowerCase().includes(q) ||
                item.santri?.nis?.toLowerCase().includes(q) ||
                item.kelas?.nama_kelas?.toLowerCase().includes(q),
        );
    }
    if (filterKelas.value) {
        data = data.filter((item) => item.kelas_id == filterKelas.value);
    }
    if (filterStatus.value) {
        data = data.filter((item) => item.status === filterStatus.value);
    }
    return data;
});

const paginatedTransactions = computed(() => {
    const start = (currentPage.value - 1) * itemsPerPage.value;
    return filteredTransactions.value.slice(start, start + itemsPerPage.value);
});

const totalPages = computed(() =>
    Math.ceil(filteredTransactions.value.length / itemsPerPage.value),
);

const visiblePages = computed(() => {
    const total = Math.max(1, totalPages.value);
    let start = Math.max(1, currentPage.value - 2);
    const end = Math.min(total, start + 4);
    start = Math.max(1, end - 4);
    const pages = [];
    for (let i = start; i <= end; i++) pages.push(i);
    return pages;
});

const goToPage = (page) => {
    if (page >= 1 && page <= totalPages.value) currentPage.value = page;
};

const resetFilters = () => {
    searchQuery.value = "";
    filterKelas.value = "";
    filterStatus.value = "";
    currentPage.value = 1;
};

watch([searchQuery, filterKelas, filterStatus], () => {
    currentPage.value = 1;
});

// Jaga halaman aktif tetap valid setelah data dihapus
watch(totalPages, (n) => {
    if (currentPage.value > Math.max(1, n)) currentPage.value = Math.max(1, n);
});

// ============================================
// CRUD
// ============================================
const errorText = (errors, fallback) => {
    const messages =
        errors && typeof errors === "object" ? Object.values(errors).flat() : [];
    return messages.length ? messages.join("\n") : fallback;
};

const resetForm = () => {
    formData.value = emptyForm();
};

const addTransaction = () => {
    isEdit.value = false;
    currentId.value = null;
    resetForm();
    showModal.value = true;
};

const editTransaction = (id) => {
    const item = transactions.value.find((t) => t.id === id);
    if (!item) return;
    isEdit.value = true;
    currentId.value = id;
    formData.value = {
        santri_id: item.santri_id,
        kelas_id: item.kelas_id,
        tagihan: item.tagihan,
        terbayar: item.terbayar,
        tanggal: item.tanggal,
        keterangan: item.keterangan || "",
    };
    showModal.value = true;
};

const closeModal = () => {
    showModal.value = false;
    resetForm();
};

const saveTransaction = () => {
    if (
        !formData.value.santri_id ||
        !formData.value.kelas_id ||
        !(Number(formData.value.tagihan) > 0)
    ) {
        Toast.fire({
            icon: "warning",
            title: "⚠️ Santri, Kelas, dan Tagihan wajib diisi!",
        });
        return;
    }

    isLoading.value = true;
    const payload = {
        ...formData.value,
        tagihan: Number(formData.value.tagihan),
        terbayar: Number(formData.value.terbayar) || 0,
    };
    const opsi = {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: (errors) =>
            Toast.fire({
                icon: "error",
                title: errorText(errors, "❌ Gagal menyimpan data!"),
            }),
        onFinish: () => {
            isLoading.value = false;
        },
    };

    if (isEdit.value) {
        router.put(route("dashboard.finance.update", currentId.value), payload, opsi);
    } else {
        router.post(route("dashboard.finance.store"), payload, opsi);
    }
};

const deleteTransaction = (id) => {
    Swal.fire({
        title: "Yakin ingin menghapus?",
        text: "Data pembayaran yang dihapus tidak dapat dikembalikan!",
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#d33",
        cancelButtonColor: "#3085d6",
        confirmButtonText: "Ya, Hapus!",
        cancelButtonText: "Batal",
        reverseButtons: true,
    }).then((result) => {
        if (!result.isConfirmed) return;
        isLoading.value = true;
        router.delete(route("dashboard.finance.destroy", id), {
            preserveScroll: true,
            onError: () =>
                Toast.fire({ icon: "error", title: "❌ Gagal menghapus data!" }),
            onFinish: () => {
                isLoading.value = false;
            },
        });
    });
};

// ============================================
// FLASH MESSAGE DARI SERVER
// ============================================
watch(
    () => props.flash,
    (f) => {
        if (f?.success) Toast.fire({ icon: "success", title: f.success });
        if (f?.error) Toast.fire({ icon: "error", title: f.error });
    },
    { deep: true, immediate: true },
);
</script>

<template>
    <Head title="Keuangan SPP" />

    <DashboardLayout
        title="Keuangan / SPP"
        header-title="💰 Manajemen Keuangan & SPP"
        :header-subtitle="`Total Tagihan: ${formatRupiah(stats.totalTagihan)} | Lunas: ${stats.lunas} Transaksi`"
    >
        <!-- STATISTIK CARDS -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6 mb-6">
            <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100 hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-500 font-medium">Total Tagihan</p>
                        <p class="text-2xl font-bold text-gray-800 mt-1">{{ formatRupiah(stats.totalTagihan) }}</p>
                        <p class="text-xs text-gray-400 mt-1">{{ stats.totalSantri }} santri</p>
                    </div>
                    <div class="bg-blue-100 p-3 rounded-lg">
                        <svg class="h-6 w-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100 hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-500 font-medium">Total Terbayar</p>
                        <p class="text-2xl font-bold text-green-600 mt-1">{{ formatRupiah(stats.totalTerbayar) }}</p>
                        <p class="text-xs text-gray-400 mt-1">{{ stats.lunas }} transaksi lunas</p>
                    </div>
                    <div class="bg-green-100 p-3 rounded-lg">
                        <svg class="h-6 w-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100 hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-500 font-medium">Sisa Tagihan</p>
                        <p class="text-2xl font-bold text-red-600 mt-1">{{ formatRupiah(stats.totalKurang) }}</p>
                        <p class="text-xs text-gray-400 mt-1">{{ stats.belumLunas }} transaksi belum lunas</p>
                    </div>
                    <div class="bg-red-100 p-3 rounded-lg">
                        <svg class="h-6 w-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100 hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-500 font-medium">Total Transaksi</p>
                        <p class="text-2xl font-bold text-gray-800 mt-1">{{ stats.totalTransaksi }}</p>
                        <p class="text-xs text-gray-400 mt-1">
                            <span class="text-green-600">{{ stats.lunas }}</span> lunas ·
                            <span class="text-red-600">{{ stats.belumLunas }}</span> belum
                        </p>
                    </div>
                    <div class="bg-yellow-100 p-3 rounded-lg">
                        <svg class="h-6 w-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        <!-- PROGRESS RINGKASAN -->
        <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100 mb-6">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-lg font-semibold text-gray-800">Ringkasan Pembayaran</h3>
                    <p class="text-sm text-gray-500 mt-0.5">
                        {{ stats.lunas }} dari {{ stats.totalTransaksi }} transaksi telah lunas
                    </p>
                </div>
                <span class="text-sm font-semibold text-gray-700">{{ Math.round(stats.persentase) }}% Terbayar</span>
            </div>
            <div class="w-full bg-gray-200 rounded-full h-3 mb-2">
                <div
                    class="bg-gradient-to-r from-green-400 to-green-600 h-3 rounded-full transition-all duration-500"
                    :style="`width: ${stats.persentase}%`"
                ></div>
            </div>
            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 text-sm text-gray-600">
                <span>💳 {{ formatRupiah(stats.totalTerbayar) }} terkumpul</span>
                <span>🎯 {{ formatRupiah(stats.totalTagihan) }} target</span>
                <span>📊 {{ stats.belumLunas }} transaksi tersisa</span>
            </div>
        </div>

        <!-- TABEL TRANSAKSI -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex flex-col lg:flex-row justify-between items-start lg:items-center gap-3">
                <div>
                    <h3 class="text-lg font-semibold text-gray-800">📋 Daftar Pembayaran</h3>
                    <p class="text-sm text-gray-500">
                        Menampilkan {{ filteredTransactions.length }} dari {{ transactions.length }} transaksi
                    </p>
                </div>
                <div class="flex flex-col sm:flex-row gap-2 w-full lg:w-auto">
                    <div class="relative">
                        <svg class="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Cari nama, NIS, atau kelas..."
                            class="pl-9 pr-3 py-1.5 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 w-full sm:w-52"
                        />
                    </div>
                    <select
                        v-model="filterKelas"
                        class="px-3 py-1.5 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                    >
                        <option value="">Semua Kelas</option>
                        <option v-for="k in kelas" :key="k.id" :value="k.id">{{ k.nama_kelas }}</option>
                    </select>
                    <select
                        v-model="filterStatus"
                        class="px-3 py-1.5 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                    >
                        <option value="">Semua Status</option>
                        <option value="Lunas">Lunas</option>
                        <option value="Kurang">Kurang</option>
                        <option value="Belum Bayar">Belum Bayar</option>
                    </select>
                    <button
                        @click="resetFilters"
                        class="px-3 py-1.5 text-sm border border-gray-300 rounded-lg hover:bg-gray-50 transition"
                        title="Reset Filter"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                    </button>
                    <button
                        @click="addTransaction"
                        class="bg-blue-600 text-white px-4 py-1.5 rounded-lg text-sm hover:bg-blue-700 transition flex items-center justify-center gap-1"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        Tambah
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">#</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">NIS</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama Santri</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kelas</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tagihan</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Terbayar</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kekurangan</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <tr v-for="(item, index) in paginatedTransactions" :key="item.id" class="hover:bg-gray-50 transition">
                            <td class="px-6 py-4 text-sm text-gray-500">
                                {{ (currentPage - 1) * itemsPerPage + index + 1 }}
                            </td>
                            <td class="px-6 py-4 text-sm font-medium text-gray-600">{{ item.santri?.nis || "-" }}</td>
                            <td class="px-6 py-4 text-sm font-medium text-gray-800">
                                <div class="flex items-center gap-2">
                                    <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 font-bold text-xs">
                                        {{ getInitials(item.santri?.nama) }}
                                    </div>
                                    {{ item.santri?.nama || "-" }}
                                </div>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                <span
                                    v-if="item.kelas"
                                    class="px-2 py-1 text-xs font-medium rounded-full bg-indigo-100 text-indigo-700"
                                >
                                    {{ item.kelas.nama_kelas }}
                                </span>
                                <span v-else class="text-gray-400">-</span>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600 whitespace-nowrap">{{ formatRupiah(item.tagihan) }}</td>
                            <td class="px-6 py-4 text-sm text-green-600 font-medium whitespace-nowrap">{{ formatRupiah(item.terbayar) }}</td>
                            <td class="px-6 py-4 text-sm text-red-600 font-medium whitespace-nowrap">{{ formatRupiah(item.kekurangan) }}</td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 text-xs font-medium rounded-full whitespace-nowrap" :class="getStatusBadge(item.status)">
                                    {{ item.status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600 whitespace-nowrap">{{ formatDate(item.tanggal) }}</td>
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-1">
                                    <button
                                        @click="editTransaction(item.id)"
                                        :disabled="isLoading"
                                        class="p-2 text-blue-600 hover:text-blue-800 hover:bg-blue-50 rounded-lg transition disabled:opacity-50"
                                        title="Edit Pembayaran"
                                    >
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                    </button>
                                    <button
                                        @click="deleteTransaction(item.id)"
                                        :disabled="isLoading"
                                        class="p-2 text-red-600 hover:text-red-800 hover:bg-red-50 rounded-lg transition disabled:opacity-50"
                                        title="Hapus Pembayaran"
                                    >
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="paginatedTransactions.length === 0">
                            <td colspan="10" class="px-6 py-8 text-center text-gray-500">
                                <svg class="h-12 w-12 mx-auto text-gray-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <p>Tidak ada data pembayaran ditemukan</p>
                                <p class="text-sm text-gray-400">Coba ubah filter atau tambah data baru</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="px-6 py-3 border-t border-gray-100 flex flex-col sm:flex-row justify-between items-center gap-3">
                <p class="text-sm text-gray-500">
                    Menampilkan <span class="font-medium">{{ paginatedTransactions.length }}</span> dari
                    <span class="font-medium">{{ filteredTransactions.length }}</span> data
                </p>
                <div class="flex gap-2">
                    <button
                        @click="goToPage(currentPage - 1)"
                        :disabled="currentPage === 1"
                        class="px-3 py-1 text-sm border border-gray-300 rounded-lg hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed transition"
                    >
                        ← Prev
                    </button>
                    <button
                        v-for="page in visiblePages"
                        :key="page"
                        @click="goToPage(page)"
                        class="px-3 py-1 text-sm rounded-lg transition"
                        :class="page === currentPage ? 'bg-blue-600 text-white' : 'border border-gray-300 hover:bg-gray-50'"
                    >
                        {{ page }}
                    </button>
                    <button
                        @click="goToPage(currentPage + 1)"
                        :disabled="currentPage === totalPages || totalPages === 0"
                        class="px-3 py-1 text-sm border border-gray-300 rounded-lg hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed transition"
                    >
                        Next →
                    </button>
                </div>
            </div>
        </div>

        <!-- INFO CARD TAMBAHAN -->
        <div class="mt-6 grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="bg-gradient-to-r from-blue-50 to-blue-100 rounded-lg p-4 border border-blue-200">
                <div class="flex items-center gap-3">
                    <div class="bg-blue-200 p-2 rounded-lg">
                        <svg class="h-5 w-5 text-blue-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-xs text-blue-700 font-medium">Santri Tercatat</p>
                        <p class="text-sm font-bold text-blue-800">{{ stats.totalSantri }} Santri</p>
                    </div>
                </div>
            </div>
            <div class="bg-gradient-to-r from-green-50 to-green-100 rounded-lg p-4 border border-green-200">
                <div class="flex items-center gap-3">
                    <div class="bg-green-200 p-2 rounded-lg">
                        <svg class="h-5 w-5 text-green-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-xs text-green-700 font-medium">Tingkat Pembayaran</p>
                        <p class="text-sm font-bold text-green-800">{{ Math.round(stats.persentase) }}% dari target</p>
                    </div>
                </div>
            </div>
            <div class="bg-gradient-to-r from-purple-50 to-purple-100 rounded-lg p-4 border border-purple-200">
                <div class="flex items-center gap-3">
                    <div class="bg-purple-200 p-2 rounded-lg">
                        <svg class="h-5 w-5 text-purple-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-xs text-purple-700 font-medium">Total Transaksi</p>
                        <p class="text-sm font-bold text-purple-800">{{ stats.totalTransaksi }} Transaksi</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL TAMBAH / EDIT -->
        <div
            v-if="showModal"
            class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
            @click.self="closeModal"
        >
            <div class="bg-white rounded-xl shadow-xl max-w-md w-full max-h-[90vh] overflow-y-auto">
                <div class="flex justify-between items-center p-4 sm:p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-800">
                        {{ isEdit ? "✏️ Edit Pembayaran" : "📝 Tambah Pembayaran" }}
                    </h3>
                    <button @click="closeModal" class="text-gray-400 hover:text-gray-600 text-2xl leading-none">&times;</button>
                </div>

                <div class="p-4 sm:p-6 space-y-4">
                    <!-- Kelas (dropdown dari database Kelas) -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Kelas *</label>
                        <select
                            v-model="formData.kelas_id"
                            @change="onKelasChange"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                        >
                            <option value="">-- Pilih Kelas --</option>
                            <option v-for="k in kelas" :key="k.id" :value="k.id">{{ k.nama_kelas }}</option>
                        </select>
                    </div>

                    <!-- Santri (dropdown dari database Santri) -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nama Santri *</label>
                        <select
                            v-model="formData.santri_id"
                            @change="onSantriChange"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                        >
                            <option value="">-- Pilih Santri --</option>
                            <option v-for="s in santriOptions" :key="s.id" :value="s.id">
                                {{ s.nama }} ({{ s.nis }})
                            </option>
                        </select>
                        <p v-if="formData.kelas_id && santriOptions.length === 0" class="text-xs text-red-500 mt-1">
                            Belum ada santri terdaftar di kelas ini.
                        </p>
                        <p v-else class="text-xs text-gray-400 mt-1">
                            Pilih kelas untuk menyaring santri, atau pilih santri dan kelas terisi otomatis.
                        </p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Tagihan (Rp) *</label>
                        <input
                            v-model.number="formData.tagihan"
                            type="number"
                            min="1"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                            placeholder="Contoh: 150000"
                        />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Terbayar (Rp)</label>
                        <input
                            v-model.number="formData.terbayar"
                            type="number"
                            min="0"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                            placeholder="Contoh: 100000"
                        />
                        <p class="text-xs text-gray-500 mt-1">
                            Status otomatis:
                            <span class="px-2 py-0.5 text-xs font-medium rounded-full" :class="getStatusBadge(previewStatus)">{{ previewStatus }}</span>
                        </p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal</label>
                        <input
                            v-model="formData.tanggal"
                            type="date"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                        />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Keterangan</label>
                        <input
                            v-model="formData.keterangan"
                            type="text"
                            maxlength="255"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                            placeholder="Opsional, mis. SPP Januari 2026"
                        />
                    </div>
                </div>

                <div class="flex justify-end gap-3 p-4 sm:p-6 border-t border-gray-200">
                    <button
                        @click="closeModal"
                        :disabled="isLoading"
                        class="px-4 py-2 text-sm text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200"
                    >
                        Batal
                    </button>
                    <button
                        @click="saveTransaction"
                        :disabled="isLoading"
                        class="px-4 py-2 text-sm text-white bg-blue-600 rounded-lg hover:bg-blue-700 disabled:opacity-50"
                    >
                        {{ isLoading ? "Menyimpan..." : isEdit ? "Update" : "Simpan" }}
                    </button>
                </div>
            </div>
        </div>
    </DashboardLayout>
</template>
