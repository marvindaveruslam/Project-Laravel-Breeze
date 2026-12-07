<script setup>
import GuestLayout from "@/Layouts/GuestLayout.vue";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import TextInput from "@/Components/TextInput.vue";
import Checkbox from "@/Components/Checkbox.vue";
import { ref } from "vue";
import { Head, Link, useForm } from "@inertiajs/vue3";

const props = defineProps({
    canResetPassword: {
        type: Boolean,
    },
    status: {
        type: String,
    },
    // admin | walikelas | guru
    portal: {
        type: String,
        default: "admin",
    },
});

// Tampilan & tujuan submit berbeda untuk tiap pintu login
const portals = {
    admin: {
        route: "login",
        title: "Login Admin / Operator",
        subtitle: "Khusus pengelola sistem",
        badge: "bg-gray-800 text-white",
        btn: "bg-gray-800 hover:bg-gray-900",
    },
    walikelas: {
        route: "login.walikelas",
        title: "Login Walikelas",
        subtitle: "Kelola nilai & rapor santri di kelas yang Anda walikan",
        badge: "bg-emerald-600 text-white",
        btn: "bg-emerald-600 hover:bg-emerald-700",
    },
    guru: {
        route: "login.guru",
        title: "Login Guru Mapel",
        subtitle: "Input nilai mata pelajaran yang Anda ajar",
        badge: "bg-blue-600 text-white",
        btn: "bg-blue-600 hover:bg-blue-700",
    },
};
const cfg = portals[props.portal] ?? portals.admin;

const form = useForm({
    email: "",
    password: "",
    remember: false,
});

// Tampilkan/sembunyikan password
const showPassword = ref(false);

const submit = () => {
    form.post(route(cfg.route), {
        onFinish: () => form.reset("password"),
    });
};
</script>

<template>
    <GuestLayout>
        <Head :title="cfg.title" />

        <!-- Penanda pintu login -->
        <div class="mb-5 text-center">
            <span class="inline-block rounded-full px-4 py-1 text-xs font-bold tracking-wider uppercase" :class="cfg.badge">
                {{ cfg.title }}
            </span>
            <p class="mt-2 text-sm text-gray-600">{{ cfg.subtitle }}</p>
        </div>

        <!-- Status Message -->
        <div
            v-if="status"
            class="mb-4 rounded-lg bg-emerald-500/30 p-3 text-sm font-medium text-emerald-100 backdrop-blur-sm border border-emerald-400/30"
        >
            {{ status }}
        </div>

        <form @submit.prevent="submit" class="space-y-5">
            <!-- Email / Username -->
            <div>
                <InputLabel
                    for="email"
                    value="Email atau Username"
                    class="text-gray-200 text-sm font-medium"
                />
                <div class="relative mt-1">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                        <svg class="h-5 w-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M2.003 5.884L10 9.882l7.997-3.998A2 2 0 0016 4H4a2 2 0 00-1.997 1.884z" />
                            <path d="M18 8.118l-8 4-8-4V14a2 2 0 002 2h12a2 2 0 002-2V8.118z" />
                        </svg>
                    </div>
                    <TextInput
                        id="email"
                        type="text"
                        class="mt-1 block w-full bg-white/90 border-gray-300 text-gray-900 placeholder-gray-400 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-transparent pl-10 py-3 text-lg"
                        v-model="form.email"
                        required
                        autofocus
                        autocomplete="username"
                        placeholder="Masukkan email atau username Anda"
                    />
                </div>
                <InputError class="mt-2 text-red-400" :message="form.errors.email" />
            </div>

            <!-- Password -->
            <div>
                <InputLabel
                    for="password"
                    value="Password"
                    class="text-gray-200 text-sm font-medium"
                />
                <div class="relative mt-1">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                        <svg class="h-5 w-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd" />
                        </svg>
                    </div>
                    <TextInput
                        id="password"
                        :type="showPassword ? 'text' : 'password'"
                        class="mt-1 block w-full bg-white/90 border-gray-300 text-gray-900 placeholder-gray-400 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-transparent pl-10 pr-11 py-3 text-lg"
                        v-model="form.password"
                        required
                        autocomplete="current-password"
                        placeholder="Masukkan password Anda"
                    />
                    <button
                        type="button"
                        tabindex="-1"
                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-500 hover:text-gray-700 focus:outline-none"
                        :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                        @click="showPassword = !showPassword"
                    >
                        <svg v-if="!showPassword" class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        <svg v-else class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                        </svg>
                    </button>
                </div>
                <InputError class="mt-2 text-red-400" :message="form.errors.password" />
            </div>

            <!-- Remember Me & Forgot Password -->
            <div class="flex items-center justify-between">
                <label class="flex items-center gap-2 text-sm text-gray-600 cursor-pointer hover:text-gray-800 transition">
                    <Checkbox
                        name="remember"
                        v-model:checked="form.remember"
                        class="rounded border-gray-300 bg-white/90 text-emerald-600 focus:ring-2 focus:ring-emerald-500 focus:ring-offset-0"
                    />
                    <span>Ingat saya</span>
                </label>

                <Link
                    v-if="canResetPassword"
                    :href="route('password.request')"
                    class="text-sm text-blue-600 hover:text-blue-800 transition font-medium"
                >
                    Lupa password?
                </Link>
            </div>

            <!-- Submit Button -->
            <PrimaryButton
                class="w-full justify-center text-white font-bold py-4 rounded-lg transition-all duration-200 shadow-lg hover:shadow-xl border-0 text-lg"
                :class="[cfg.btn, { 'opacity-50 cursor-not-allowed': form.processing }]"
                :disabled="form.processing"
            >
                <span v-if="form.processing" class="flex items-center justify-center gap-2">
                    <svg class="animate-spin h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    Memproses...
                </span>
                <span v-else class="flex items-center justify-center gap-2">
                    <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M3 3a1 1 0 011 1v12a1 1 0 11-2 0V4a1 1 0 011-1zm7.707 3.293a1 1 0 010 1.414L9.414 9H17a1 1 0 110 2H9.414l1.293 1.293a1 1 0 01-1.414 1.414l-3-3a1 1 0 010-1.414l3-3a1 1 0 011.414 0z" clip-rule="evenodd" />
                    </svg>
                    MASUK
                </span>
            </PrimaryButton>
        </form>

        <!-- TOMBOL BESAR PILIHAN PORTAL (Ramah Lansia/HP) -->
        <div class="mt-8 border-t border-gray-200 pt-6">
            <p class="text-center text-sm font-medium text-gray-500 mb-3">Atau masuk sebagai:</p>
            <div class="grid grid-cols-3 gap-2">
                <Link :href="route('login')" 
                      class="flex flex-col items-center justify-center p-3 rounded-xl border-2 transition"
                      :class="portal === 'admin' ? 'border-gray-800 bg-gray-100 text-gray-800' : 'border-gray-200 text-gray-500 hover:bg-gray-50'">
                    <svg class="w-8 h-8 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                    <span class="text-[11px] font-bold text-center">ADMIN</span>
                </Link>
                <Link :href="route('login.walikelas')" 
                      class="flex flex-col items-center justify-center p-3 rounded-xl border-2 transition"
                      :class="portal === 'walikelas' ? 'border-emerald-600 bg-emerald-50 text-emerald-700' : 'border-gray-200 text-gray-500 hover:bg-gray-50'">
                    <svg class="w-8 h-8 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                    <span class="text-[11px] font-bold text-center">WALI<br>KELAS</span>
                </Link>
                <Link :href="route('login.guru')" 
                      class="flex flex-col items-center justify-center p-3 rounded-xl border-2 transition"
                      :class="portal === 'guru' ? 'border-blue-600 bg-blue-50 text-blue-700' : 'border-gray-200 text-gray-500 hover:bg-gray-50'">
                    <svg class="w-8 h-8 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                    <span class="text-[11px] font-bold text-center">GURU<br>MAPEL</span>
                </Link>
            </div>
        </div>

        <!-- Tautan Registrasi Guru -->
        <div class="mt-6 text-center text-sm text-gray-600">
            Belum punya akun? 
            <Link :href="route('register.guru')" class="font-medium text-blue-600 hover:underline">
                Daftar di sini
            </Link>
        </div>
    </GuestLayout>
</template>

<style scoped>
/* Sembunyikan ikon mata bawaan browser */
:deep(input[type="password"]::-ms-reveal),
:deep(input[type="password"]::-ms-clear),
:deep(input::-webkit-credentials-auto-fill-button) {
    display: none !important;
}

input:-webkit-autofill,
input:-webkit-autofill:hover,
input:-webkit-autofill:focus,
input:-webkit-autofill:active {
    -webkit-background-clip: text;
    -webkit-text-fill-color: #1a1a1a;
    transition: background-color 5000s ease-in-out 0s;
    box-shadow: inset 0 0 20px 20px rgba(255, 255, 255, 0.9);
}
</style>