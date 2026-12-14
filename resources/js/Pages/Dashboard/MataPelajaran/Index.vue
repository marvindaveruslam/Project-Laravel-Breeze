<script setup>
import { Head, useForm } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import Swal from "sweetalert2";

const props = defineProps({
    mapels: { type: Array, default: () => [] },
    flash: Object,
});

// ============================================
// TOAST NOTIFICATION
// ============================================
const Toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true,
    didOpen: (toast) => {
        toast.addEventListener('mouseenter', Swal.stopTimer);
        toast.addEventListener('mouseleave', Swal.resumeTimer);
    }
});

const form = useForm({ nama: "" });

const simpan = () => {
    form.post(route("dashboard.mata-pelajaran.store"), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            Toast.fire({
                icon: 'success',
                title: '🎉 Mata pelajaran berhasil ditambahkan!'
            });
        },
        onError: (errors) => {
            Toast.fire({
                icon: 'error',
                title: errors.nama || '❌ Gagal menambahkan mata pelajaran!'
            });
        },
    });
};
</script>

<template>
    <Head title="Data Mata Pelajaran" />

    <DashboardLayout title="Data Mata Pelajaran">
        <!-- Tambah Mata Pelajaran -->
        <section class="bg-white border border-gray-200 rounded-lg p-4 mb-4">
            <h2 class="text-sm font-semibold text-gray-900 mb-4">Tambah Mata Pelajaran</h2>
            <form @submit.prevent="simpan" class="space-y-3">
                <div>
                    <label for="nama-mapel" class="block text-xs font-medium text-gray-600 mb-1">Nama mata pelajaran</label>
                    <input
                        id="nama-mapel"
                        v-model="form.nama"
                        type="text"
                        maxlength="255"
                        required
                        class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500"
                        :aria-invalid="Boolean(form.errors.nama)"
                    />
                    <p v-if="form.errors.nama" class="mt-1 text-xs text-red-600">{{ form.errors.nama }}</p>
                </div>
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="w-full sm:w-auto px-4 py-2 text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 rounded-md disabled:opacity-50"
                >
                    {{ form.processing ? "Menyimpan..." : "Simpan Mapel" }}
                </button>
            </form>
        </section>

        <!-- Daftar Mata Pelajaran -->
        <section class="bg-white border border-gray-200 rounded-lg overflow-hidden">
            <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-gray-900">Daftar Mata Pelajaran</h2>
                <span class="text-xs text-gray-500">{{ mapels.length }} mapel</span>
            </div>
            <div v-if="mapels.length === 0" class="px-4 py-10 text-center text-sm text-gray-500">
                Belum ada mata pelajaran.
            </div>
            <ul v-else class="divide-y divide-gray-100">
                <li v-for="(mapel, index) in mapels" :key="mapel.id" class="px-4 py-3 flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 font-bold text-xs shrink-0">
                        {{ index + 1 }}
                    </div>
                    <span class="text-sm font-medium text-gray-900">{{ mapel.nama }}</span>
                </li>
            </ul>
        </section>
    </DashboardLayout>
</template>