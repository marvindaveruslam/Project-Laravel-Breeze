<!-- resources/js/Pages/Dashboard/Guru/Index.vue -->
<script setup>
import { ref, computed, watch } from 'vue';
import { router, Head } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import MapelAutocomplete from '@/Components/MapelAutocomplete.vue';
import Swal from 'sweetalert2';

const props = defineProps({
    gurus: Array,
    daftarMapel: { type: Array, default: () => [] },
    daftarKelas: { type: Array, default: () => [] },
    maksMapel: { type: Number, default: 3 },
    flash: Object,
});

// ============================================
// TOAST NOTIFICATION
// ============================================
const Toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 3500,
    timerProgressBar: true,
});

const gurus = computed(() => props.gurus || []);

// ============================================
// STATISTIK
// ============================================
const stats = computed(() => ({
    total: gurus.value.length,
    waliKelas: gurus.value.filter(g => g.wali_kelas).length,
    tahfidz: gurus.value.filter(g => g.mengajar_tahfidz).length,
    tahfidzDanLain: gurus.value.filter(g => g.tahfidz_dan_lain).length,
    tanpaHp: gurus.value.filter(g => !g.no_hp).length,
}));

// ============================================
// STATE
// ============================================
const searchQuery = ref('');
const filterStatus = ref('');
const currentPage = ref(1);
const itemsPerPage = ref(10);
const showModal = ref(false);
const showImport = ref(false);
const isEdit = ref(false);
const currentId = ref(null);
const isLoading = ref(false);
const fileExcel = ref(null);
const importError = ref('');

const emptyForm = () => ({ nama: '', nip: '', email: '', mapel_ids: [], wali_kelas_id: '', no_hp: '', alamat: '' });
const formData = ref(emptyForm());

// ============================================
// FILTER & PAGINATION
// ============================================
const filteredGurus = computed(() => {
    let data = gurus.value;

    if (searchQuery.value) {
        const q = searchQuery.value.toLowerCase();
        data = data.filter(g =>
            g.nama?.toLowerCase().includes(q) ||
            g.nip?.toLowerCase().includes(q) ||
            g.no_hp?.toLowerCase().includes(q) ||
            g.mata_pelajaran?.toLowerCase().includes(q) ||
            g.kelas_tahfidz?.some(k => k.toLowerCase().includes(q)) ||
            g.kelas_lain?.some(k => k.toLowerCase().includes(q))
        );
    }

    switch (filterStatus.value) {
        case 'walikelas':      data = data.filter(g => g.wali_kelas); break;
        case 'tahfidz':        data = data.filter(g => g.mengajar_tahfidz); break;
        case 'tahfidz_lain':   data = data.filter(g => g.tahfidz_dan_lain); break;
        case 'tahfidz_saja':   data = data.filter(g => g.mengajar_tahfidz && !g.mengajar_kelas_lain); break;
        case 'tanpa_hp':       data = data.filter(g => !g.no_hp); break;
    }

    return data;
});

const totalPages = computed(() => Math.max(1, Math.ceil(filteredGurus.value.length / itemsPerPage.value)));

const paginatedGurus = computed(() => {
    const start = (currentPage.value - 1) * itemsPerPage.value;
    return filteredGurus.value.slice(start, start + itemsPerPage.value);
});

const visiblePages = computed(() => {
    const total = totalPages.value;
    const cur = currentPage.value;
    let start = Math.max(1, cur - 2);
    let end = Math.min(total, start + 4);
    start = Math.max(1, end - 4);
    const pages = [];
    for (let i = start; i <= end; i++) pages.push(i);
    return pages;
});

watch([searchQuery, filterStatus], () => { currentPage.value = 1; });

const goToPage = (page) => {
    if (page >= 1 && page <= totalPages.value) currentPage.value = page;
};

// ============================================
// HELPERS
// ============================================
const getInitials = (name) => {
    if (!name) return 'G';
    return name.split(' ').filter(Boolean).slice(0, 2).map(w => w[0]).join('').toUpperCase();
};

const waLink = (hp) => {
    if (!hp) return null;
    let n = hp.replace(/[^0-9]/g, '');
    if (n.startsWith('0')) n = '62' + n.slice(1);
    return `https://wa.me/${n}`;
};

const errorText = (errors, fallback) => {
    const messages = errors && typeof errors === 'object' ? Object.values(errors).flat() : [];
    return messages.length ? messages.join(' ') : fallback;
};

// ============================================
// CRUD
// ============================================
const addGuru = () => {
    isEdit.value = false;
    currentId.value = null;
    formData.value = emptyForm();
    showModal.value = true;
};

const editGuru = (id) => {
    const item = gurus.value.find(g => g.id === id);
    if (!item) return;
    isEdit.value = true;
    currentId.value = id;
    formData.value = {
        nama: item.nama || '',
        nip: item.nip || '',
        email: item.email || '',
        mapel_ids: [...(item.mapel_ids || [])],
        wali_kelas_id: item.wali_kelas_id || '',
        no_hp: item.no_hp || '',
        alamat: item.alamat || '',
    };
    showModal.value = true;
};

const currentHasAkun = computed(() => !!gurus.value.find(g => g.id === currentId.value)?.email);

const kirimUlangAkun = () => {
    if (!currentId.value) return;
    isLoading.value = true;
    router.post(route('guru.kirim-akun', currentId.value), {}, {
        preserveScroll: true,
        onError: (errors) => {
            Toast.fire({ icon: 'error', title: errorText(errors, 'Gagal mengirim tautan!') });
        },
        onFinish: () => { isLoading.value = false; },
    });
};

const closeModal = () => {
    showModal.value = false;
    formData.value = emptyForm();
};

const saveGuru = () => {
    if (!formData.value.nama?.trim()) {
        Toast.fire({ icon: 'warning', title: 'Nama guru wajib diisi!' });
        return;
    }

    isLoading.value = true;

    const options = {
        preserveScroll: true,
        onSuccess: () => { closeModal(); },
        onError: (errors) => {
            Toast.fire({ icon: 'error', title: errorText(errors, 'Gagal menyimpan data!') });
        },
        onFinish: () => { isLoading.value = false; },
    };

    const payload = { ...formData.value, wali_kelas_id: formData.value.wali_kelas_id || null };

    if (isEdit.value) {
        router.put(route('guru.update', currentId.value), payload, options);
    } else {
        router.post(route('guru.store'), payload, options);
    }
};

const deleteGuru = (id) => {
    Swal.fire({
        title: 'Yakin ingin menghapus?',
        text: 'Data guru yang dihapus tidak dapat dikembalikan!',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal',
        reverseButtons: true,
    }).then((result) => {
        if (!result.isConfirmed) return;
        isLoading.value = true;
        router.delete(route('guru.destroy', id), {
            preserveScroll: true,
            onError: () => Toast.fire({ icon: 'error', title: 'Gagal menghapus data!' }),
            onFinish: () => { isLoading.value = false; },
        });
    });
};

// ============================================
// IMPORT EXCEL
// ============================================
const onFileChange = (e) => {
    fileExcel.value = e.target.files[0] || null;
    importError.value = '';
};

const closeImport = () => {
    showImport.value = false;
    fileExcel.value = null;
    importError.value = '';
};

const submitImport = () => {
    if (!fileExcel.value) {
        importError.value = 'Pilih file Excel (.xlsx) terlebih dahulu.';
        return;
    }

    isLoading.value = true;
    router.post(route('guru.import'), { file_excel: fileExcel.value }, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => closeImport(),
        onError: (errors) => { importError.value = errorText(errors, 'Import gagal.'); },
        onFinish: () => { isLoading.value = false; },
    });
};

// ============================================
// FLASH (pesan dari server)
// ============================================
watch(() => props.flash, (f) => {
    if (f?.success) Toast.fire({ icon: 'success', title: f.success });
    if (f?.error) Toast.fire({ icon: 'error', title: f.error });

    if (Array.isArray(f?.warning) && f.warning.length) {
        const items = f.warning.map(w => `<li style="margin-bottom:6px">${String(w).replace(/</g, '&lt;')}</li>`).join('');
        Swal.fire({
            icon: 'warning',
            title: 'Catatan hasil import',
            html: `<ul style="text-align:left;font-size:14px;padding-left:18px;list-style:disc">${items}</ul>`,
            confirmButtonText: 'Mengerti',
        });
    }
}, { deep: true, immediate: true });
</script>

<template>
    <Head title="Data Guru" />

    <DashboardLayout title="Data Guru">
        <!-- STATISTIK -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-5 mb-6">
            <div class="bg-white rounded-xl shadow-sm p-4 sm:p-5 border border-gray-100">
                <p class="text-xs sm:text-sm text-gray-500 font-medium">Total Guru</p>
                <p class="text-2xl font-bold text-gray-800 mt-1">{{ stats.total }}</p>
                <p class="text-xs text-gray-400 mt-1">Semua guru terdaftar</p>
            </div>
            <div class="bg-white rounded-xl shadow-sm p-4 sm:p-5 border border-gray-100">
                <p class="text-xs sm:text-sm text-gray-500 font-medium">Wali Kelas</p>
                <p class="text-2xl font-bold text-blue-600 mt-1">{{ stats.waliKelas }}</p>
                <p class="text-xs text-gray-400 mt-1">Guru yang menjadi wali kelas</p>
            </div>
            <div class="bg-white rounded-xl shadow-sm p-4 sm:p-5 border border-gray-100">
                <p class="text-xs sm:text-sm text-gray-500 font-medium">Guru Tahfidz</p>
                <p class="text-2xl font-bold text-emerald-600 mt-1">{{ stats.tahfidz }}</p>
                <p class="text-xs text-gray-400 mt-1">Mengajar di kelas Tahfidz</p>
            </div>
            <div class="bg-white rounded-xl shadow-sm p-4 sm:p-5 border border-gray-100">
                <p class="text-xs sm:text-sm text-gray-500 font-medium">Tahfidz + Kelas Lain</p>
                <p class="text-2xl font-bold text-amber-600 mt-1">{{ stats.tahfidzDanLain }}</p>
                <p class="text-xs text-gray-400 mt-1">Juga mengajar di kelas non-Tahfidz</p>
            </div>
        </div>

        <!-- DAFTAR GURU -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-4 sm:px-6 py-4 border-b border-gray-100 space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800">Daftar Guru</h3>
                        <p class="text-sm text-gray-500">Menampilkan {{ filteredGurus.length }} dari {{ gurus.length }} guru</p>
                    </div>
                    <div class="grid grid-cols-2 sm:flex gap-2 items-center">
                        <!-- Tombol Buka Modal Import (Sama seperti di Data Kelas) -->
                        <button @click="showImport = true" class="px-4 py-2 bg-white text-green-600 border border-green-600 rounded-lg hover:bg-green-50 transition font-medium text-sm flex items-center justify-center gap-2 shadow-sm">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                            Import Excel
                        </button>
                        <button @click="addGuru" :disabled="isLoading" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-blue-700 transition disabled:opacity-50 flex items-center justify-center">
                            + Tambah Guru
                        </button>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row gap-2">
                    <input v-model="searchQuery" type="text" placeholder="Cari nama, NIP, No HP, mapel, atau kelas..."
                           class="w-full sm:flex-1 px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <select v-model="filterStatus"
                            class="w-full sm:w-64 px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Semua guru</option>
                        <option value="walikelas">Wali kelas</option>
                        <option value="tahfidz">Mengajar kelas Tahfidz</option>
                        <option value="tahfidz_lain">Tahfidz + mengajar kelas lain</option>
                        <option value="tahfidz_saja">Hanya mengajar Tahfidz</option>
                        <option value="tanpa_hp">Belum ada No HP ({{ stats.tanpaHp }})</option>
                    </select>
                </div>
            </div>

            <!-- TABEL -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">#</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Mata Pelajaran</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kelas Diajar</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">No HP</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <tr v-for="(item, index) in paginatedGurus" :key="item.id" class="hover:bg-gray-50 align-top">
                            <td class="px-4 py-4 text-sm text-gray-500">{{ (currentPage - 1) * itemsPerPage + index + 1 }}</td>
                            <td class="px-4 py-4 text-sm">
                                <div class="flex items-start gap-2">
                                    <div class="w-8 h-8 shrink-0 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 font-bold text-xs">
                                        {{ getInitials(item.nama) }}
                                    </div>
                                    <div>
                                        <div class="font-medium text-gray-800">{{ item.nama }}</div>
                                        <div v-if="item.nip" class="text-xs text-gray-400">NIP {{ item.nip }}</div>
                                        <div v-if="item.email" class="text-xs text-gray-500">{{ item.email }}</div>
                                        <div v-else class="text-xs text-amber-600">Belum ada email / akun login</div>
                                        <span v-if="item.wali_kelas" class="inline-block mt-1 px-2 py-0.5 rounded-full text-xs bg-blue-100 text-blue-800">
                                            Wali kelas {{ item.wali_kelas }}
                                        </span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-4 text-sm text-gray-600 max-w-xs">{{ item.mata_pelajaran || '-' }}</td>
                            <td class="px-4 py-4 text-sm">
                                <div class="flex flex-wrap gap-1 max-w-sm">
                                    <span v-for="k in item.kelas_tahfidz" :key="'t' + k"
                                          class="px-2 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800">{{ k }}</span>
                                    <span v-for="k in item.kelas_lain" :key="'l' + k"
                                          class="px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-700">{{ k }}</span>
                                    <span v-if="!item.kelas_tahfidz.length && !item.kelas_lain.length" class="text-gray-400">-</span>
                                </div>
                                <span v-if="item.tahfidz_dan_lain"
                                      class="inline-block mt-2 px-2 py-0.5 rounded text-xs font-semibold bg-amber-100 text-amber-800">
                                    Guru Tahfidz juga mengajar kelas lain
                                </span>
                            </td>
                            <td class="px-4 py-4 text-sm text-gray-600 whitespace-nowrap">
                                <a v-if="item.no_hp" :href="waLink(item.no_hp)" target="_blank" class="text-green-700 hover:underline">{{ item.no_hp }}</a>
                                <span v-else class="text-gray-400">-</span>
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                <button @click="editGuru(item.id)" :disabled="isLoading" title="Edit"
                                        class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg disabled:opacity-50">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                                </button>
                                <button @click="deleteGuru(item.id)" :disabled="isLoading" title="Hapus"
                                        class="p-2 text-red-600 hover:bg-red-50 rounded-lg disabled:opacity-50">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                </button>
                            </td>
                        </tr>
                        <tr v-if="paginatedGurus.length === 0">
                            <td colspan="6" class="px-6 py-10 text-center text-gray-500">Tidak ada data guru ditemukan</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- KARTU (HP) -->
            <div class="md:hidden divide-y divide-gray-100">
                <div v-for="item in paginatedGurus" :key="'m' + item.id" class="p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-start gap-3 min-w-0">
                            <div class="w-9 h-9 shrink-0 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 font-bold text-xs">
                                {{ getInitials(item.nama) }}
                            </div>
                            <div class="min-w-0">
                                <div class="font-medium text-gray-800 break-words">{{ item.nama }}</div>
                                <div class="text-xs text-gray-500 break-words">{{ item.mata_pelajaran || 'Mata pelajaran belum diisi' }}</div>
                            </div>
                        </div>
                        <div class="flex shrink-0">
                            <button @click="editGuru(item.id)" class="p-2 text-blue-600" title="Edit">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                            </button>
                            <button @click="deleteGuru(item.id)" class="p-2 text-red-600" title="Hapus">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                            </button>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-1 mt-3">
                        <span v-if="item.wali_kelas" class="px-2 py-0.5 rounded-full text-xs bg-blue-100 text-blue-800">Wali kelas {{ item.wali_kelas }}</span>
                        <span v-for="k in item.kelas_tahfidz" :key="'mt' + k" class="px-2 py-0.5 rounded-full text-xs bg-emerald-100 text-emerald-800">{{ k }}</span>
                        <span v-for="k in item.kelas_lain" :key="'ml' + k" class="px-2 py-0.5 rounded-full text-xs bg-gray-100 text-gray-700">{{ k }}</span>
                    </div>
                    <div v-if="item.tahfidz_dan_lain" class="mt-2 px-2 py-1 rounded text-xs font-semibold bg-amber-100 text-amber-800">
                        Guru Tahfidz juga mengajar kelas lain
                    </div>
                    <div class="mt-2 text-sm">
                        <a v-if="item.no_hp" :href="waLink(item.no_hp)" target="_blank" class="text-green-700">{{ item.no_hp }}</a>
                        <span v-else class="text-gray-400 text-xs">No HP belum diisi</span>
                    </div>
                </div>
                <div v-if="paginatedGurus.length === 0" class="p-8 text-center text-gray-500 text-sm">Tidak ada data guru ditemukan</div>
            </div>

            <!-- PAGINATION -->
            <div class="px-4 sm:px-6 py-3 border-t border-gray-100 flex flex-col sm:flex-row justify-between items-center gap-3">
                <p class="text-sm text-gray-500">
                    Halaman <span class="font-medium">{{ currentPage }}</span> dari <span class="font-medium">{{ totalPages }}</span>
                </p>
                <div class="flex flex-wrap justify-center gap-1.5">
                    <button @click="goToPage(currentPage - 1)" :disabled="currentPage === 1"
                            class="px-3 py-1 text-sm border border-gray-300 rounded-lg hover:bg-gray-50 disabled:opacity-50">←</button>
                    <button v-for="p in visiblePages" :key="p" @click="goToPage(p)"
                            class="px-3 py-1 text-sm rounded-lg"
                            :class="p === currentPage ? 'bg-blue-600 text-white' : 'border border-gray-300 hover:bg-gray-50'">{{ p }}</button>
                    <button @click="goToPage(currentPage + 1)" :disabled="currentPage === totalPages"
                            class="px-3 py-1 text-sm border border-gray-300 rounded-lg hover:bg-gray-50 disabled:opacity-50">→</button>
                </div>
            </div>
        </div>

        <!-- MODAL TAMBAH / EDIT GURU -->
        <div v-if="showModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4" @click.self="closeModal">
            <div class="bg-white rounded-xl shadow-xl max-w-lg w-full max-h-[90vh] overflow-y-auto">
                <div class="flex justify-between items-center p-4 sm:p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-800">{{ isEdit ? 'Edit Guru' : 'Tambah Guru' }}</h3>
                    <button @click="closeModal" class="text-gray-400 hover:text-gray-600 text-2xl leading-none">&times;</button>
                </div>

                <div class="p-4 sm:p-6 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap *</label>
                        <input v-model="formData.nama" type="text" placeholder="Nama lengkap guru"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">NIP</label>
                            <input v-model="formData.nip" type="text" placeholder="Opsional"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">No HP</label>
                            <input v-model="formData.no_hp" type="tel" inputmode="tel" placeholder="08xxxxxxxxxx"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Email (untuk login &amp; atur password)</label>
                        <input v-model="formData.email" type="email" autocomplete="off" placeholder="nama@email.com"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <p class="text-xs text-gray-400 mt-1">
                            Isi agar guru punya akun. Tautan untuk membuat password dikirim ke email ini. Kosongkan bila belum ada akun.
                        </p>
                        <button v-if="isEdit && currentHasAkun" type="button" @click="kirimUlangAkun" :disabled="isLoading"
                                class="mt-1 text-xs text-blue-600 hover:underline disabled:opacity-50">
                            Kirim ulang tautan atur password
                        </button>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Mata Pelajaran</label>
                        <MapelAutocomplete v-model="formData.mapel_ids" :daftar="daftarMapel" :maks="maksMapel" />
                        <p class="text-xs text-gray-400 mt-1">Pilih dari saran. Nama mata pelajaran bersifat paten. Jadwal per kelas diatur di menu Data Kelas.</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Wali Kelas</label>
                        <select v-model="formData.wali_kelas_id"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                            <option value="">Bukan wali kelas</option>
                            <option v-for="k in daftarKelas" :key="k.id" :value="k.id">
                                {{ k.nama_kelas }}<template v-if="k.walikelas_id && k.walikelas_id !== currentId"> (saat ini: {{ k.wali_nama }})</template>
                            </option>
                        </select>
                        <p class="text-xs text-gray-400 mt-1">
                            Penugasan wali kelas terpisah dari guru pengampu: wali kelas tetap boleh mengajar di kelasnya sendiri dan kelas lain.
                            Memilih kelas yang sudah punya wali akan menggantikan wali tersebut.
                        </p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Alamat</label>
                        <textarea v-model="formData.alamat" rows="3" placeholder="Alamat lengkap guru"
                                  class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                    </div>
                </div>

                <div class="flex justify-end gap-3 p-4 sm:p-6 border-t border-gray-200">
                    <button @click="closeModal" :disabled="isLoading"
                            class="px-4 py-2 text-sm text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 disabled:opacity-50">Batal</button>
                    <button @click="saveGuru" :disabled="isLoading"
                            class="px-4 py-2 text-sm text-white bg-blue-600 rounded-lg hover:bg-blue-700 disabled:opacity-50">
                        {{ isLoading ? 'Menyimpan...' : (isEdit ? 'Update' : 'Simpan') }}
                    </button>
                </div>
            </div>
        </div>

        <!-- MODAL IMPORT EXCEL -->
        <div v-if="showImport" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4" @click.self="closeImport">
            <div class="bg-white rounded-xl shadow-xl max-w-md w-full">
                <div class="flex justify-between items-center p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-800">Import Guru dari Excel</h3>
                    <button @click="closeImport" class="text-gray-400 hover:text-gray-600">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>
                <div class="p-6 space-y-4 text-sm text-gray-600">
                    <p>
                        Kolom yang dibaca: <b>NAMA</b>, <b>WALI KELAS</b>, <b>PELAJARAN</b> (contoh isi: <i>FIQH ( ALIYAH 1B )</i>), dan opsional <b>NO HP</b>.
                        Data guru dan mapel baru akan dibuat otomatis jika belum ada.
                    </p>
                    <div>
                        <!-- INPUT FILE DENGAN TOMBOL X -->
                        <div class="mt-2">
                            <div class="flex items-center justify-between w-full p-2 border border-gray-300 rounded-lg bg-gray-50">
                                <!-- Jika belum ada file, tampilkan input -->
                                <input 
                                    v-if="!fileExcel"
                                    type="file" 
                                    accept=".xlsx,.xls,.csv" 
                                    @change="onFileChange" 
                                    class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100" 
                                />
                                
                                <!-- Jika sudah ada file, tampilkan nama file dan tombol X -->
                                <div v-else class="flex items-center justify-between w-full pl-2">
                                    <span class="text-sm text-gray-700 truncate">{{ fileExcel.name }}</span>
                                    <button 
                                        @click="fileExcel = null" 
                                        type="button"
                                        class="ml-2 p-1 text-red-500 hover:text-red-700 hover:bg-red-50 rounded-full transition"
                                        title="Hapus file"
                                    >
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                    </button>
                                </div>
                            </div>
                            <p v-if="importError" class="text-xs text-red-500 mt-1">{{ importError }}</p>
                        </div>
                    </div>
                </div>
                <div class="flex justify-end gap-3 p-6 border-t border-gray-200">
                    <button @click="closeImport" :disabled="isLoading" class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition disabled:opacity-50">Batal</button>
                    <button @click="submitImport" :disabled="isLoading || !fileExcel" class="px-4 py-2 text-sm font-medium text-white bg-green-600 rounded-lg hover:bg-green-700 transition disabled:opacity-50">
                        {{ isLoading ? 'Mengimport...' : ' Import' }}
                    </button>
                </div>
            </div>
        </div>
    </DashboardLayout>
</template>