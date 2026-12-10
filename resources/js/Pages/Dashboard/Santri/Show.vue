<script setup>
import { ref, computed, watch } from "vue";
import { Head, Link, router, useForm } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import Swal from "sweetalert2";

/** Detail santri: biodata, ringkasan nilai per cawu, dan kehadiran. */
const props = defineProps({
    santri: { type: Object, required: true },
    nilai: { type: Object, default: () => ({}) },
    tahunAjarans: { type: Array, default: () => [] },
    tahunAjaranId: { type: Number, default: null },
    ringkasanKehadiran: { type: Object, default: () => ({ hadir: 0, izin: 0, sakit: 0, alpa: 0 }) },
    riwayatKehadiran: { type: Array, default: () => [] },
    daftarMapel: { type: Array, default: () => [] },
    kelasOptions: { type: Array, default: () => [] },
    access: { type: Object, default: () => ({ can_edit_admin_fields: false }) },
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

const formatDate = (d) => (d ? new Date(d).toLocaleDateString("id-ID", { day: "numeric", month: "long", year: "numeric" }) : "-");
const jkLabel = (v) => (Number(v) === 1 ? "Laki-laki" : Number(v) === 2 ? "Perempuan" : "-");
const perempuan = computed(() => Number(props.santri.jenis_kelamin) === 2);

// ================= BIODATA =================
const editing = ref(false);
const isi = () => ({
    nis: props.santri.nis ?? "",
    nama: props.santri.nama ?? "",
    jenis_kelamin: props.santri.jenis_kelamin ?? 1,
    kelas_id: props.santri.kelas_id ?? "",
    tempat_lahir: props.santri.tempat_lahir ?? "",
    tanggal_lahir: props.santri.tanggal_lahir ?? "",
    alamat: props.santri.alamat ?? "",
    no_hp: props.santri.no_hp ?? "",
    nama_wali: props.santri.nama_wali ?? "",
    no_hp_wali: props.santri.no_hp_wali ?? "",
    asrama: props.santri.asrama ?? "",
    status: props.santri.status ?? "Aktif",
});
const bio = useForm(isi());
const mulaiEdit = () => {
    bio.defaults(isi());
    bio.reset();
    bio.clearErrors();
    editing.value = true;
};
const simpanBio = () =>
    bio.put(route("dashboard.santri.biodata", props.santri.id), {
        preserveScroll: true,
        onSuccess: () => (editing.value = false),
    });

const input = "w-full border border-gray-300 rounded-lg p-2 text-sm focus:ring-blue-500 focus:border-blue-500";

// ================= NILAI =================
const tahun = ref(props.tahunAjaranId);
const gantiTahun = () => router.get(route("dashboard.santri.show", props.santri.id), { tahun_ajaran_id: tahun.value }, { preserveScroll: true });
const mapelList = computed(() => Object.keys(props.nilai || {}));
const sel = (m, c, k = "akhir") => props.nilai?.[m]?.[c]?.[k] ?? "–";

// ================= KEHADIRAN =================
const kartu = [
    { key: "hadir", label: "Hadir", cls: "text-green-700", bg: "bg-green-50 border-green-100" },
    { key: "izin", label: "Izin", cls: "text-blue-700", bg: "bg-blue-50 border-blue-100" },
    { key: "sakit", label: "Sakit", cls: "text-yellow-700", bg: "bg-yellow-50 border-yellow-100" },
    { key: "alpa", label: "Alpa", cls: "text-red-700", bg: "bg-red-50 border-red-100" },
];
const hari = () => new Date().toISOString().slice(0, 10);
const hadir = useForm({ tanggal: hari(), mapel_id: props.daftarMapel[0]?.id ?? "", status: "hadir", keterangan: "" });
const simpanHadir = () =>
    hadir.post(route("dashboard.santri.kehadiran.store", props.santri.id), {
        preserveScroll: true,
        onSuccess: () => hadir.reset("keterangan"),
    });
const hapusHadir = (id) =>
    Swal.fire({ title: "Hapus catatan ini?", icon: "warning", showCancelButton: true, confirmButtonText: "Hapus", cancelButtonText: "Batal" }).then((r) => {
        if (r.isConfirmed) router.delete(route("dashboard.santri.kehadiran.destroy", [props.santri.id, id]), { preserveScroll: true });
    });
</script>

<template>
    <Head :title="`Detail Santri - ${santri.nama}`" />

    <DashboardLayout title="Data Santri">
        <div class="mb-3">
            <Link :href="route('dashboard.santri')" class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-blue-600 transition">
                ← Kembali ke Daftar Santri
            </Link>
        </div>

        <!-- Profil -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-4 p-4 flex flex-col sm:flex-row items-center sm:items-start gap-5">
            <div class="w-16 h-16 rounded-full bg-blue-600 text-white flex items-center justify-center text-2xl font-bold shrink-0">
                {{ (santri.nama || "?").charAt(0).toUpperCase() }}
            </div>
            <div class="text-center sm:text-left flex-1">
                <h1 class="text-xl font-bold text-gray-900">{{ santri.nama }}</h1>
                <div class="flex flex-wrap justify-center sm:justify-start gap-2 mt-2 text-xs">
                    <span class="px-2 py-0.5 rounded bg-gray-100 text-gray-700 border border-gray-200">NIS: {{ santri.nis }}</span>
                    <span class="px-2 py-0.5 rounded bg-gray-100 text-gray-700 border border-gray-200">Kelas: {{ santri.kelas || "-" }}</span>
                    <span class="px-2 py-0.5 rounded border"
                        :class="{
                            'bg-green-50 text-green-700 border-green-200': santri.status === 'Aktif',
                            'bg-yellow-50 text-yellow-700 border-yellow-200': santri.status === 'Lulus',
                            'bg-red-50 text-red-700 border-red-200': santri.status === 'Keluar',
                        }">{{ santri.status || "Aktif" }}</span>
                </div>
            </div>
            <div class="text-center sm:text-right bg-gray-50 px-4 py-2 rounded border border-gray-200">
                <p class="text-[11px] text-gray-500 uppercase tracking-wider font-semibold">Wali Kelas</p>
                <p class="text-sm font-bold text-gray-800">{{ santri.walikelas || "-" }}</p>
            </div>
        </div>

        <!-- Biodata -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-4">
            <div class="px-4 py-3 border-b border-gray-200 flex justify-between items-center bg-gray-50 rounded-t-lg">
                <h3 class="text-sm font-bold text-gray-900">Biodata Santri</h3>
                <button v-if="!editing" @click="mulaiEdit" class="text-xs font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 px-3 py-1.5 rounded-md transition">
                    Edit Biodata
                </button>
            </div>

            <div v-if="!editing" class="p-4 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-x-6 gap-y-4 text-sm">
                <div><p class="text-xs text-gray-500">NIS</p><p class="font-medium text-gray-900">{{ santri.nis }}</p></div>
                <div><p class="text-xs text-gray-500">Nama Lengkap</p><p class="font-medium text-gray-900">{{ santri.nama }}</p></div>
                <div><p class="text-xs text-gray-500">Jenis Kelamin</p><p class="font-medium text-gray-900">{{ jkLabel(santri.jenis_kelamin) }}</p></div>
                <div><p class="text-xs text-gray-500">Tempat Lahir</p><p class="font-medium text-gray-900">{{ santri.tempat_lahir || "-" }}</p></div>
                <div><p class="text-xs text-gray-500">Tanggal Lahir</p><p class="font-medium text-gray-900">{{ formatDate(santri.tanggal_lahir) }}</p></div>
                <div><p class="text-xs text-gray-500">No. HP Santri</p><p class="font-medium text-gray-900">{{ santri.no_hp || "-" }}</p></div>
                <div><p class="text-xs text-gray-500">Nama Orang Tua/Wali</p><p class="font-medium text-gray-900">{{ santri.nama_wali || "-" }}</p></div>
                <div><p class="text-xs text-gray-500">No. HP Wali</p><p class="font-medium text-gray-900">{{ santri.no_hp_wali || "-" }}</p></div>
                <div><p class="text-xs text-gray-500">Kamar / Asrama</p><p class="font-medium text-gray-900">{{ santri.asrama || "-" }}</p></div>
                <div><p class="text-xs text-gray-500">Tahun Ajaran</p><p class="font-medium text-gray-900">{{ santri.tahun_ajaran || "-" }}</p></div>
                <div class="sm:col-span-2"><p class="text-xs text-gray-500">Alamat</p><p class="font-medium text-gray-900">{{ santri.alamat || "-" }}</p></div>
            </div>

            <div v-else class="p-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4 text-sm">
                    <div v-if="access.can_edit_admin_fields">
                        <label class="text-xs text-gray-600">NIS</label>
                        <input v-model="bio.nis" :class="input" />
                        <p v-if="bio.errors.nis" class="text-xs text-red-600">{{ bio.errors.nis }}</p>
                    </div>
                    <div>
                        <label class="text-xs text-gray-600">Nama Lengkap</label>
                        <input v-model="bio.nama" :class="input" />
                        <p v-if="bio.errors.nama" class="text-xs text-red-600">{{ bio.errors.nama }}</p>
                    </div>
                    <div>
                        <label class="text-xs text-gray-600">Jenis Kelamin</label>
                        <select v-model="bio.jenis_kelamin" :class="input">
                            <option :value="1">Laki-laki</option>
                            <option :value="2">Perempuan</option>
                        </select>
                    </div>
                    <div v-if="access.can_edit_admin_fields">
                        <label class="text-xs text-gray-600">Kelas</label>
                        <select v-model="bio.kelas_id" :class="input">
                            <option value="">- Tanpa kelas -</option>
                            <option v-for="k in kelasOptions" :key="k.id" :value="k.id">{{ k.nama_kelas }}</option>
                        </select>
                    </div>
                    <div v-if="access.can_edit_admin_fields">
                        <label class="text-xs text-gray-600">Status</label>
                        <select v-model="bio.status" :class="input">
                            <option>Aktif</option><option>Lulus</option><option>Keluar</option>
                        </select>
                    </div>
                    <div><label class="text-xs text-gray-600">Tempat Lahir</label><input v-model="bio.tempat_lahir" :class="input" /></div>
                    <div><label class="text-xs text-gray-600">Tanggal Lahir</label><input v-model="bio.tanggal_lahir" type="date" :class="input" /></div>
                    <div><label class="text-xs text-gray-600">No. HP Santri</label><input v-model="bio.no_hp" :class="input" /></div>
                    <div><label class="text-xs text-gray-600">Nama Orang Tua/Wali</label><input v-model="bio.nama_wali" :class="input" /></div>
                    <div><label class="text-xs text-gray-600">No. HP Wali</label><input v-model="bio.no_hp_wali" :class="input" /></div>
                    <div><label class="text-xs text-gray-600">Kamar / Asrama</label><input v-model="bio.asrama" :class="input" /></div>
                    <div class="sm:col-span-2 md:col-span-3">
                        <label class="text-xs text-gray-600">Alamat</label>
                        <textarea v-model="bio.alamat" rows="2" :class="input"></textarea>
                    </div>
                </div>
                <div class="flex justify-end gap-2 mt-4">
                    <button @click="editing = false" class="px-4 py-2 text-sm border rounded-lg hover:bg-gray-50 transition">Batal</button>
                    <button @click="simpanBio" :disabled="bio.processing" class="px-4 py-2 text-sm text-white bg-blue-600 hover:bg-blue-700 rounded-lg disabled:opacity-50 transition">
                        {{ bio.processing ? "Menyimpan..." : "Simpan" }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Nilai -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-4">
            <div class="px-4 py-3 border-b border-gray-200 bg-gray-50 rounded-t-lg flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-sm font-bold text-gray-900">Nilai per Cawu</h3>
                <div class="flex items-center gap-2">
                    <select v-model="tahun" @change="gantiTahun" class="border border-gray-300 rounded-lg p-1.5 text-sm">
                        <option v-for="t in tahunAjarans" :key="t.id" :value="t.id">{{ t.nama }}{{ t.is_aktif ? " (aktif)" : "" }}</option>
                    </select>
                    <Link v-if="santri.kelas_id" :href="route('dashboard.walikelas.nilai', { kelas_id: santri.kelas_id, tahun_ajaran_id: tahun })"
                        class="text-xs text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 px-3 py-1.5 rounded-md">Kelola Nilai Kelas</Link>
                    <Link v-if="perempuan" :href="route('dashboard.rapor.banat', { santri: santri.id, tahun_ajaran_id: tahun })"
                        class="text-xs text-white bg-blue-600 hover:bg-blue-700 px-3 py-1.5 rounded-md">Rapor Banat</Link>
                </div>
            </div>
            <p v-if="mapelList.length === 0" class="text-sm text-gray-500 text-center py-6">Belum ada nilai yang dikirim guru untuk tahun ajaran ini.</p>
            <div v-else class="overflow-x-auto">
                <table class="w-full text-sm text-center">
                    <thead class="text-xs text-gray-700 uppercase bg-gray-50">
                        <tr>
                            <th rowspan="2" class="px-3 py-2 text-left">Mata Pelajaran</th>
                            <th v-for="c in 3" :key="c" colspan="3" class="px-2 py-1 border-l">Cawu {{ c }}</th>
                        </tr>
                        <tr>
                            <template v-for="c in 3" :key="c"><th class="px-2 py-1 border-l">Harian</th><th class="px-2 py-1">Ujian</th><th class="px-2 py-1">Akhir</th></template>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="m in mapelList" :key="m" class="border-b">
                            <td class="px-3 py-1.5 text-left font-medium text-gray-900">{{ m }}</td>
                            <template v-for="c in 3" :key="c">
                                <td class="px-2 py-1.5 border-l">{{ sel(m, c, "harian") }}</td>
                                <td class="px-2 py-1.5">{{ sel(m, c, "ujian") }}</td>
                                <td class="px-2 py-1.5 font-semibold">{{ sel(m, c, "akhir") }}</td>
                            </template>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Kehadiran -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200">
            <div class="px-4 py-3 border-b border-gray-200 bg-gray-50 rounded-t-lg">
                <h3 class="text-sm font-bold text-gray-900">Kehadiran</h3>
            </div>
            <div class="p-4">
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-4">
                    <div v-for="k in kartu" :key="k.key" class="border rounded-lg p-3 text-center" :class="k.bg">
                        <p class="text-xs text-gray-500">{{ k.label }}</p>
                        <p class="text-2xl font-bold" :class="k.cls">{{ ringkasanKehadiran[k.key] ?? 0 }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-5 gap-3 items-end mb-4">
                    <div><label class="text-xs text-gray-600">Tanggal</label><input v-model="hadir.tanggal" type="date" :class="input" /></div>
                    <div>
                        <label class="text-xs text-gray-600">Mata pelajaran</label>
                        <select v-model="hadir.mapel_id" :class="input">
                            <option value="">Pilih mata pelajaran</option>
                            <option v-for="mapel in daftarMapel" :key="mapel.id" :value="mapel.id">{{ mapel.nama }}</option>
                        </select>
                        <p v-if="hadir.errors.mapel_id" class="mt-1 text-xs text-red-600">{{ hadir.errors.mapel_id }}</p>
                    </div>
                    <div>
                        <label class="text-xs text-gray-600">Status</label>
                        <select v-model="hadir.status" :class="input">
                            <option value="hadir">Hadir</option><option value="izin">Izin</option><option value="sakit">Sakit</option><option value="alpa">Alpa</option>
                        </select>
                    </div>
                    <div><label class="text-xs text-gray-600">Keterangan</label><input v-model="hadir.keterangan" :class="input" /></div>
                    <button @click="simpanHadir" :disabled="hadir.processing" class="px-4 py-2 text-sm text-white bg-blue-600 hover:bg-blue-700 rounded-lg disabled:opacity-50 transition">Simpan</button>
                </div>

                <table class="w-full text-sm text-left">
                    <thead class="text-xs text-gray-700 uppercase bg-gray-50">
                        <tr><th class="px-3 py-2">Tanggal</th><th class="px-3 py-2">Mata pelajaran</th><th class="px-3 py-2">Status</th><th class="px-3 py-2">Keterangan</th><th class="px-3 py-2 w-16"></th></tr>
                    </thead>
                    <tbody>
                        <tr v-if="riwayatKehadiran.length === 0"><td colspan="5" class="px-3 py-4 text-center text-gray-500">Belum ada catatan kehadiran.</td></tr>
                        <tr v-for="r in riwayatKehadiran" :key="r.id" class="border-b">
                            <td class="px-3 py-2">{{ formatDate(r.tanggal) }}</td>
                            <td class="px-3 py-2">{{ r.mapel?.nama || "-" }}</td>
                            <td class="px-3 py-2 capitalize">{{ r.status }}</td>
                            <td class="px-3 py-2 text-gray-500">{{ r.keterangan || "-" }}</td>
                            <td class="px-3 py-2 text-right"><button @click="hapusHadir(r.id)" class="text-xs text-red-600 hover:underline">Hapus</button></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </DashboardLayout>
</template>
