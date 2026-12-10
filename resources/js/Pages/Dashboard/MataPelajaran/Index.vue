<script setup>
import { Head, useForm } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";

const props = defineProps({
    mapels: { type: Array, default: () => [] },
});

const form = useForm({ nama: "" });
const simpan = () => form.post(route("dashboard.mata-pelajaran.store"), {
    preserveScroll: true,
    onSuccess: () => form.reset(),
});
</script>

<template>
    <Head title="Data Mata Pelajaran" />

    <DashboardLayout title="Data Mata Pelajaran">
        <div class="grid grid-cols-1 lg:grid-cols-[minmax(16rem,22rem)_1fr] gap-4">
            <section class="bg-white border border-gray-200 rounded-lg p-4 h-fit">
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
                        class="px-4 py-2 text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 rounded-md disabled:opacity-50"
                    >
                        {{ form.processing ? "Menyimpan..." : "Simpan Mapel" }}
                    </button>
                </form>
            </section>

            <section class="bg-white border border-gray-200 rounded-lg overflow-hidden">
                <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-gray-900">Daftar Mata Pelajaran</h2>
                    <span class="text-xs text-gray-500">{{ mapels.length }} mapel</span>
                </div>
                <div v-if="mapels.length === 0" class="px-4 py-10 text-center text-sm text-gray-500">
                    Belum ada mata pelajaran.
                </div>
                <div v-else class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-gray-50 text-xs uppercase text-gray-600">
                            <tr>
                                <th class="px-4 py-2 w-16">No.</th>
                                <th class="px-4 py-2">Nama</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(mapel, index) in mapels" :key="mapel.id" class="border-t border-gray-100">
                                <td class="px-4 py-2 text-gray-500">{{ index + 1 }}</td>
                                <td class="px-4 py-2 font-medium text-gray-900">{{ mapel.nama }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </DashboardLayout>
</template>
