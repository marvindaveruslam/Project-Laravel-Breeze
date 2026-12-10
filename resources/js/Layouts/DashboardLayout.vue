<!-- resources/js/Layouts/DashboardLayout.vue -->
<script setup>
import { ref, computed, watch } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';

// Props
defineProps({
    title: {
        type: String,
        default: 'Dashboard Utama'
    }
});

// Ambil data user dari Inertia
const page = usePage();
const user = computed(() => page.props.auth.user || {});
const activeRole = computed(() => page.props.auth.active_role || user.value.role);

// Ambil URL saat ini untuk menentukan menu aktif
const currentUrl = computed(() => page.url);

// Fungsi untuk cek apakah menu aktif
const isActive = (url) => {
    if (url === '/dashboard') {
        return currentUrl.value === '/dashboard';
    }
    return currentUrl.value === url || currentUrl.value.startsWith(url + '/');
};

// Menentukan judul header berdasarkan URL
const headerTitle = computed(() => {
    const url = currentUrl.value;
    
    if (url === '/dashboard') {
        return 'Dashboard Utama';
    } else if (url === '/dashboard/finance' || url.startsWith('/dashboard/finance/')) {
        return 'Keuangan / SPP';
    } else if (url === '/dashboard/classes' || url.startsWith('/dashboard/classes/')) {
        return 'Data Kelas';
    } else if (url === '/dashboard/santri' || url.startsWith('/dashboard/santri/')) {
        return 'Data Santri';
    } else if (url === '/dashboard/guru' || url.startsWith('/dashboard/guru/')) {
        return 'Data Guru';
    } else if (url.startsWith('/dashboard/mata-pelajaran')) {
        return 'Data Mata Pelajaran';
    } else if (url.startsWith('/dashboard/nilai/kirim')) {
        return 'Kirim Nilai ke Wali Kelas';
    } else if (url.startsWith('/dashboard/nilai')) {
        return 'Input Nilai';
    } else if (url.startsWith('/dashboard/walikelas')) {
        return 'Nilai Kelas (Wali Kelas)';
    } else if (url.startsWith('/dashboard/rapor')) {
        return 'Rapor Banat';
    } else {
        return 'Dashboard Utama';
    }
});

// Ambil inisial untuk avatar
const getInitials = (name) => {
    if (!name) return 'U';
    const words = name.split(' ');
    if (words.length >= 2) {
        return (words[0][0] + words[1][0]).toUpperCase();
    }
    return name.substring(0, 2).toUpperCase();
};

// Ambil nama untuk sapaan
const getGreeting = () => {
    if (user.value.name) {
        return `Selamat datang kembali, ${user.value.name}`;
    }
    return 'Selamat datang kembali';
};

// Ambil inisial untuk logo
const getLogoInitials = () => {
    const name = user.value.name || 'User';
    return getInitials(name);
};

// Ambil nama lengkap untuk logo
const getLogoName = () => {
    return user.value.name || 'User';
};

// Ambil role/title user
// Admin & operator melihat semua menu; walikelas/guru hanya modul santri & nilai
const isAdminLike = computed(() => ['admin', 'operator'].includes(activeRole.value));
const isWalikelas = computed(() => activeRole.value === 'walikelas');
const isGuruPengajar = computed(() => ['walikelas', 'guru'].includes(activeRole.value));

const getRole = () => {
    const labels = { walikelas: 'Walikelas', guru: 'Guru Mapel', admin: 'Admin', operator: 'Operator' };
    return labels[activeRole.value] || activeRole.value || 'PIMPINAN';
};

// FUNGSI LOGOUT
const handleLogout = () => {
    router.post('/logout', {}, {
        onSuccess: () => {
            window.location.href = '/login';
        },
        onError: () => {
            window.location.href = '/login';
        }
    });
};

// Tahun saat ini untuk footer
const currentYear = new Date().getFullYear();

// Sidebar di HP/tablet berupa drawer (buka dengan tombol menu, tutup otomatis saat pindah halaman)
const sidebarOpen = ref(false);
const closeSidebar = () => { sidebarOpen.value = false; };
watch(() => page.url, closeSidebar);
</script>

<template>
    <div class="min-h-screen bg-gray-100 flex flex-col">
        <!-- Overlay gelap saat drawer terbuka (hanya HP/tablet) -->
        <div v-if="sidebarOpen" class="fixed inset-0 bg-black/40 z-30 lg:hidden" @click="closeSidebar"></div>

        <!-- Sidebar -->
        <div
            class="w-64 bg-white shadow-lg flex flex-col fixed inset-y-0 left-0 z-40 transform transition-transform duration-200 ease-in-out lg:translate-x-0"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        >
            <!-- Logo -->
            <div class="p-4 border-b border-gray-200">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-3 min-w-0">
                        <div class="w-10 h-10 shrink-0 bg-blue-600 rounded-lg flex items-center justify-center text-white font-bold text-xl">
                            {{ getLogoInitials() }}
                        </div>
                        <div class="min-w-0">
                            <div class="font-bold text-gray-800 text-sm truncate">{{ getLogoName() }}</div>
                            <div class="text-xs text-gray-500">{{ getRole() }}</div>
                        </div>
                    </div>
                    <button class="lg:hidden p-1 text-gray-500 hover:text-gray-700" @click="closeSidebar" aria-label="Tutup menu">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Menu -->
            <div class="flex-1 overflow-y-auto p-4">
                <div v-if="isAdminLike" class="mb-6">
                    <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">UTAMA</div>
                    <div class="space-y-1">
                        <Link :href="route('dashboard.index')" 
                              class="flex items-center px-3 py-2 text-sm rounded-lg transition-colors"
                              :class="isActive('/dashboard') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-100'">
                            <svg class="h-5 w-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                            </svg>
                            Dashboard
                        </Link>
                        <Link :href="route('dashboard.finance')" 
                              class="flex items-center px-3 py-2 text-sm rounded-lg transition-colors"
                              :class="isActive('/dashboard/finance') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-100'">
                            <svg class="h-5 w-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Keuangan / SPP
                        </Link>
                    </div>
                </div>

                <div class="mb-6">
                    <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">AKADEMIK & SANTRI</div>
                    <div class="space-y-1">
                        <Link :href="route('dashboard.santri')" 
                              class="flex items-center px-3 py-2 text-sm rounded-lg transition-colors"
                              :class="isActive('/dashboard/santri') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-100'">
                            <svg class="h-5 w-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                            Data Santri
                        </Link>
                        <Link v-if="isAdminLike" :href="route('dashboard.guru')" 
                              class="flex items-center px-3 py-2 text-sm rounded-lg transition-colors"
                              :class="isActive('/dashboard/guru') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-100'">
                            <svg class="h-5 w-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                            Data Guru
                        </Link>
                        <Link v-if="isAdminLike" :href="route('dashboard.mata-pelajaran')"
                              class="flex items-center px-3 py-2 text-sm rounded-lg transition-colors"
                              :class="isActive('/dashboard/mata-pelajaran') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-100'">
                            <svg class="h-5 w-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5s3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18s-3.332.477-4.5 1.253" />
                            </svg>
                            Data Mata Pelajaran
                        </Link>
                        
                        <Link :href="route('dashboard.nilai')"
                              class="flex items-center px-3 py-2 text-sm rounded-lg transition-colors"
                              :class="isActive('/dashboard/nilai') && !currentUrl.startsWith('/dashboard/nilai/kirim') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-100'">
                            <svg class="h-5 w-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                            </svg>
                            Input Nilai
                        </Link>
                        <Link v-if="isGuruPengajar" :href="route('dashboard.nilai.kirim')"
                              class="flex items-center px-3 py-2 text-sm rounded-lg transition-colors"
                              :class="isActive('/dashboard/nilai/kirim') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-100'">
                            <svg class="h-5 w-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                            </svg>
                            Kirim Nilai
                        </Link>
                        <Link v-if="isAdminLike || isWalikelas" :href="route('dashboard.walikelas.nilai')"
                              class="flex items-center px-3 py-2 text-sm rounded-lg transition-colors"
                              :class="isActive('/dashboard/walikelas') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-100'">
                            <svg class="h-5 w-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Nilai Kelas (Wali Kelas)
                        </Link>

                        <Link v-if="isAdminLike" :href="route('dashboard.classes')" 
                              class="flex items-center px-3 py-2 text-sm rounded-lg transition-colors"
                              :class="isActive('/dashboard/classes') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-100'">
                            <svg class="h-5 w-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                            Data Kelas
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Ganti role dan logout -->
            <div class="p-4 border-t border-gray-200">
                <Link
                    :href="route('role.select')"
                    class="mb-2 flex items-center w-full px-3 py-2 text-sm text-gray-700 rounded-lg hover:bg-gray-100 transition-colors"
                >
                    Ganti Peran
                </Link>
                <button 
                    @click="handleLogout"
                    class="flex items-center w-full px-3 py-2 text-sm text-gray-700 rounded-lg hover:bg-gray-100 transition-colors"
                >
                    <svg class="h-5 w-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                    Keluar Akun
                </button>
            </div>
        </div>

        <!-- Main Content -->
        <div class="lg:ml-64 flex-1 flex flex-col min-h-screen min-w-0">
            <!-- Header -->
            <div class="bg-white shadow-sm sticky top-0 z-20">
                <div class="px-4 sm:px-6 py-3 sm:py-4 flex items-center gap-3">
                    <button
                        class="lg:hidden p-2 -ml-2 text-gray-600 hover:bg-gray-100 rounded-lg"
                        @click="sidebarOpen = true"
                        aria-label="Buka menu"
                    >
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <div class="min-w-0">
                        <h2 class="text-lg sm:text-xl font-semibold text-gray-800 truncate">{{ headerTitle }}</h2>
                        <p class="text-xs sm:text-sm text-gray-500 truncate">{{ getGreeting() }}</p>
                    </div>
                </div>
            </div>

            <!-- Content -->
            <div class="flex-1 p-4 sm:p-6 min-w-0">
                <slot></slot>
            </div>

            <!-- FOOTER -->
            <footer class="bg-white border-t border-gray-200 mt-auto">
                <div class="px-4 sm:px-6 py-4">
                    <div class="flex flex-col sm:flex-row justify-between items-center text-sm text-gray-600 gap-2">
                        <div>
                            &copy; {{ currentYear }} All rights reserved.
                        </div>
                        <div class="flex flex-wrap justify-center gap-x-4 gap-y-1 mt-2 sm:mt-0">
                            <Link href="#" class="hover:text-gray-900 transition-colors">
                                Privacy Policy
                            </Link>
                            <Link href="#" class="hover:text-gray-900 transition-colors">
                                Terms of Service
                            </Link>
                            <Link href="#" class="hover:text-gray-900 transition-colors">
                                Contact
                            </Link>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </div>
</template>