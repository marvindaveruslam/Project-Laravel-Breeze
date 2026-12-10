<script setup>
import { Head, router, useForm } from "@inertiajs/vue3";
import GuestLayout from "@/Layouts/GuestLayout.vue";
import InputError from "@/Components/InputError.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";

const props = defineProps({
    roles: { type: Object, default: () => ({}) },
    activeRole: { type: String, default: null },
});

const descriptions = {
    admin: "Akses pengelolaan dan pengaturan sistem.",
    operator: "Akses operasional data pesantren.",
    walikelas: "Kelola santri dan nilai kelas yang Anda walikan.",
    guru: "Input dan kirim nilai mata pelajaran yang Anda ajar.",
};

const form = useForm({
    role: props.activeRole || Object.keys(props.roles)[0] || "",
});

const submit = () => form.post(route("role.select.store"));
const logout = () => router.post(route("logout"));
</script>

<template>
    <GuestLayout>
        <Head title="Pilih Peran" />

        <div class="mb-6 text-center">
            <h1 class="text-xl font-semibold text-gray-900">Pilih Peran</h1>
            <p class="mt-2 text-sm text-gray-600">Pilih peran yang akan digunakan untuk sesi ini.</p>
        </div>

        <form v-if="Object.keys(roles).length" @submit.prevent="submit" class="space-y-4">
            <label
                v-for="(label, value) in roles"
                :key="value"
                class="flex cursor-pointer gap-3 rounded-lg border p-4 transition"
                :class="form.role === value ? 'border-emerald-600 bg-emerald-50' : 'border-gray-300 bg-white hover:border-gray-400'"
            >
                <input v-model="form.role" type="radio" name="role" :value="value" class="mt-1 text-emerald-600 focus:ring-emerald-500" />
                <span>
                    <span class="block text-sm font-semibold text-gray-900">{{ label }}</span>
                    <span class="mt-1 block text-xs text-gray-600">{{ descriptions[value] }}</span>
                </span>
            </label>

            <InputError :message="form.errors.role" />

            <PrimaryButton
                class="w-full justify-center bg-emerald-600 py-3 text-white hover:bg-emerald-700"
                :disabled="form.processing || !form.role"
            >
                Lanjutkan
            </PrimaryButton>
        </form>

        <div v-else class="text-center">
            <p class="text-sm text-gray-700">Akun ini belum memiliki peran yang dapat digunakan. Hubungi administrator.</p>
            <button type="button" class="mt-4 text-sm font-medium text-gray-700 underline" @click="logout">
                Keluar
            </button>
        </div>
    </GuestLayout>
</template>