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
const otherPortals = Object.entries(portals).filter(([key]) => key !== props.portal);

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
            <!-- Email -->
            <div>
                <InputLabel
                    for="email"
                    value="Email"
                    class="text-gray-200 text-sm font-medium"
                />
                <div class="relative mt-1">
                    <div
                        class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3"
                    >
                        <svg
                            class="h-5 w-5 text-gray-400"
                            xmlns="http://www.w3.org/2000/svg"
                            viewBox="0 0 20 20"
                            fill="currentColor"
                        >
                            <path
                                d="M2.003 5.884L10 9.882l7.997-3.998A2 2 0 0016 4H4a2 2 0 00-1.997 1.884z"
                            />
                            <path
                                d="M18 8.118l-8 4-8-4V14a2 2 0 002 2h12a2 2 0 002-2V8.118z"
                            />
                        </svg>
                    </div>
                    <TextInput
                        id="email"
                        type="email"
                        class="mt-1 block w-full bg-white/90 border-gray-300 text-gray-900 placeholder-gray-400 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-transparent pl-10"
                        v-model="form.email"
                        required
                        autofocus
                        autocomplete="username"
                        placeholder="Masukkan email Anda"
                    />
                </div>
                <InputError
                    class="mt-2 text-red-400"
                    :message="form.errors.email"
                />
            </div>

            <!-- Password -->
            <div>
                <InputLabel
                    for="password"
                    value="Password"
                    class="text-gray-200 text-sm font-medium"
                />
                <div class="relative mt-1">
                    <div
                        class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3"
                    >
                        <svg
                            class="h-5 w-5 text-gray-400"
                            xmlns="http://www.w3.org/2000/svg"
                            viewBox="0 0 20 20"
                            fill="currentColor"
                        >
                            <path
                                fill-rule="evenodd"
                                d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z"
                                clip-rule="evenodd"
                            />
                        </svg>
                    </div>
                    <TextInput
                        id="password"
                        :type="showPassword ? 'text' : 'password'"
                        class="mt-1 block w-full bg-white/90 border-gray-300 text-gray-900 placeholder-gray-400 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-transparent pl-10 pr-11"
                        v-model="form.password"
                        required
                        autocomplete="current-password"
                        placeholder="Masukkan password Anda"
                    />
                    <!-- Tombol mata (selalu tampil, tidak bergantung fokus input) -->
                    <button
                        type="button"
                        tabindex="-1"
                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-500 hover:text-gray-700 focus:outline-none"
                        :aria-label="
                            showPassword
                                ? 'Sembunyikan password'
                                : 'Tampilkan password'
                        "
                        @click="showPassword = !showPassword"
                    >
                        <svg
                            v-if="!showPassword"
                            class="h-5 w-5"
                            xmlns="http://www.w3.org/2000/svg"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                            />
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
                            />
                        </svg>
                        <svg
                            v-else
                            class="h-5 w-5"
                            xmlns="http://www.w3.org/2000/svg"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"
                            />
                        </svg>
                    </button>
                </div>
                <InputError
                    class="mt-2 text-red-400"
                    :message="form.errors.password"
                />
            </div>

            <!-- Remember Me & Forgot Password -->
            <div class="flex items-center justify-between">
                <label
                    class="flex items-center gap-2 text-sm text-black-200 cursor-pointer hover:text-black/20 transition"
                >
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
                    class="text-sm text-black-300 hover:text-black/20 transition font-medium"
                >
                    Lupa password?
                </Link>
            </div>

            <!-- Submit Button -->
            <PrimaryButton
                class="w-full justify-center text-white font-bold py-3.5 rounded-lg transition-all duration-200 shadow-lg hover:shadow-xl border-0"
                :class="[cfg.btn, { 'opacity-50 cursor-not-allowed': form.processing }]"
                :disabled="form.processing"
            >
                <span
                    v-if="form.processing"
                    class="flex items-center justify-center gap-2"
                >
                    <svg
                        class="animate-spin h-5 w-5"
                        xmlns="http://www.w3.org/2000/svg"
                        fill="none"
                        viewBox="0 0 24 24"
                    >
                        <circle
                            class="opacity-25"
                            cx="12"
                            cy="12"
                            r="10"
                            stroke="currentColor"
                            stroke-width="4"
                        ></circle>
                        <path
                            class="opacity-75"
                            fill="currentColor"
                            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                        ></path>
                    </svg>
                    Memproses...
                </span>
                <span
                    v-else
                    class="flex items-center justify-center gap-2 text-lg tracking-wider"
                >
                    <svg
                        class="h-5 w-5"
                        xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 0 20 20"
                        fill="currentColor"
                    >
                        <path
                            fill-rule="evenodd"
                            d="M3 3a1 1 0 011 1v12a1 1 0 11-2 0V4a1 1 0 011-1zm7.707 3.293a1 1 0 010 1.414L9.414 9H17a1 1 0 110 2H9.414l1.293 1.293a1 1 0 01-1.414 1.414l-3-3a1 1 0 010-1.414l3-3a1 1 0 011.414 0z"
                            clip-rule="evenodd"
                        />
                    </svg>
                    MASUK
                </span>
            </PrimaryButton>
        </form>

        <!-- Pindah ke pintu login lain -->
        <div class="mt-5 border-t border-gray-200 pt-4 text-center text-xs text-gray-600">
            <p class="mb-1">Bukan peran ini?</p>
            <div class="flex flex-wrap justify-center gap-x-4 gap-y-1">
                <Link
                    v-for="[key, other] in otherPortals"
                    :key="key"
                    :href="route(other.route)"
                    class="font-medium text-gray-800 hover:underline"
                >
                    {{ other.title }}
                </Link>
            </div>
        </div>
    </GuestLayout>
</template>

<style scoped>
/* Sembunyikan ikon mata bawaan browser (Edge/Chrome) supaya tidak dobel/hilang-muncul */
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
