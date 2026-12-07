<script setup>
import { computed, ref } from "vue";
import { Head, Link, router } from "@inertiajs/vue3";

/**
 * Rapor Banat (santri perempuan) — satu halaman A4, tampil langsung di website dan bisa dicetak / disimpan PDF.
 * Nilai per cawu: H = harian, U = ujian, NA = nilai akhir (rata-rata harian & ujian).
 */
const props = defineProps({
    santri: { type: Object, required: true },
    tahunAjaran: { type: String, default: "-" },
    tahunAjarans: { type: Array, default: () => [] },
    tahunAjaranId: { type: Number, default: null },
    baris: { type: Array, default: () => [] },
    lembaga: { type: String, default: "" },
    alamat: { type: String, default: "" },
});

const CAWU = [1, 2, 3];
const KOLOM = [
    { k: "harian", label: "H" },
    { k: "ujian", label: "U" },
    { k: "akhir", label: "NA" },
];

const tahun = ref(props.tahunAjaranId);
const gantiTahun = () =>
    router.get(route("dashboard.rapor.banat", props.santri.id), { tahun_ajaran_id: tahun.value }, { preserveScroll: true });

const nilai = (b, c, k) => b.cawu[c]?.[k] ?? null;
const tampil = (v) => (v === null || v === undefined ? "" : v);

// Rata-rata tiap kolom (hanya mapel yang sudah ada nilainya)
const rata = (c, k) => {
    const v = props.baris.map((b) => nilai(b, c, k)).filter((x) => x !== null);
    return v.length ? (v.reduce((a, b) => a + b, 0) / v.length).toFixed(1) : "";
};

const tanggalLahir = computed(() => {
    if (!props.santri.tanggal_lahir) return "";
    return new Date(props.santri.tanggal_lahir).toLocaleDateString("id-ID", { day: "numeric", month: "long", year: "numeric" });
});
const ttl = computed(() => [props.santri.tempat_lahir, tanggalLahir.value].filter(Boolean).join(", ") || "-");
const tanggalCetak = new Date().toLocaleDateString("id-ID", { day: "numeric", month: "long", year: "numeric" });

const cetak = () => window.print();
</script>

<template>
    <Head :title="`Rapor Banat - ${santri.nama}`" />

    <div class="rapor-page min-h-screen bg-gray-200 py-4 print:bg-white print:py-0">
        <!-- Toolbar (tidak ikut tercetak) -->
        <div class="no-print mx-auto mb-3 flex flex-wrap items-center justify-between gap-2 px-3" style="max-width: 210mm">
            <button @click="router.visit(route('dashboard.walikelas.nilai'))" class="text-sm text-gray-600 hover:text-blue-600">← Kembali</button>
            <div class="flex items-center gap-2">
                <select v-model="tahun" @change="gantiTahun" class="border border-gray-300 rounded-lg p-1.5 text-sm bg-white">
                    <option v-for="t in tahunAjarans" :key="t.id" :value="t.id">{{ t.nama }}</option>
                </select>
                <button @click="cetak" class="px-4 py-1.5 text-sm text-white bg-blue-600 hover:bg-blue-700 rounded-lg">Cetak / Simpan PDF</button>
            </div>
        </div>

        <!-- Lembar rapor: satu halaman A4 -->
        <div class="rapor-sheet mx-auto bg-white text-black shadow">
            <!-- Kop -->
            <div class="text-center border-b-2 border-black pb-2">
                <div v-if="lembaga" class="text-[15px] font-bold uppercase leading-tight">{{ lembaga }}</div>
                <div v-if="alamat" class="text-[10px] leading-tight">{{ alamat }}</div>
                <div class="mt-2 text-[14px] font-bold tracking-wide">RAPOR BANAT</div>
                <div class="text-[11px]">Tahun Ajaran {{ tahunAjaran }}</div>
            </div>

            <!-- Identitas -->
            <table class="identitas mt-3 w-full text-[11px]">
                <tbody>
                    <tr>
                        <td class="w-[22%]">Nama Santri</td><td class="w-[2%]">:</td><td class="w-[38%] font-semibold">{{ santri.nama }}</td>
                        <td class="w-[14%]">Kelas</td><td class="w-[2%]">:</td><td>{{ santri.kelas || "-" }}</td>
                    </tr>
                    <tr>
                        <td>Nomor Induk (NIS)</td><td>:</td><td>{{ santri.nis }}</td>
                        <td>Tahun Ajaran</td><td>:</td><td>{{ tahunAjaran }}</td>
                    </tr>
                    <tr>
                        <td>Tempat, Tanggal Lahir</td><td>:</td><td colspan="4">{{ ttl }}</td>
                    </tr>
                </tbody>
            </table>

            <!-- Tabel nilai -->
            <table class="nilai mt-3 w-full text-[11px]">
                <colgroup>
                    <col style="width: 7mm" />
                    <col />
                    <template v-for="c in CAWU" :key="c">
                        <col v-for="k in KOLOM" :key="`${c}${k.k}`" style="width: 9.5mm" />
                    </template>
                </colgroup>
                <thead>
                    <tr>
                        <th rowspan="2">No</th>
                        <th rowspan="2" class="text-left">Mata Pelajaran</th>
                        <th v-for="c in CAWU" :key="c" colspan="3">Cawu {{ c }}</th>
                    </tr>
                    <tr>
                        <template v-for="c in CAWU" :key="c">
                            <th v-for="k in KOLOM" :key="`${c}${k.k}`">{{ k.label }}</th>
                        </template>
                    </tr>
                </thead>
                <tbody>
                    <tr v-if="baris.length === 0">
                        <td colspan="11" class="text-center py-4 text-gray-500">Belum ada nilai yang dikirim untuk tahun ajaran ini.</td>
                    </tr>
                    <tr v-for="(b, i) in baris" :key="b.mapel">
                        <td class="text-center">{{ i + 1 }}</td>
                        <td class="text-left">{{ b.mapel }}</td>
                        <template v-for="c in CAWU" :key="c">
                            <td v-for="k in KOLOM" :key="`${c}${k.k}`" class="text-center" :class="{ 'font-semibold': k.k === 'akhir' }">
                                {{ tampil(nilai(b, c, k.k)) }}
                            </td>
                        </template>
                    </tr>
                </tbody>
                <tfoot v-if="baris.length">
                    <tr class="font-semibold">
                        <td colspan="2" class="text-center">Rata-rata</td>
                        <template v-for="c in CAWU" :key="c">
                            <td v-for="k in KOLOM" :key="`${c}${k.k}`" class="text-center">{{ rata(c, k.k) }}</td>
                        </template>
                    </tr>
                </tfoot>
            </table>
            <p class="mt-1 text-[9px] text-gray-600">H = nilai harian · U = nilai ujian · NA = nilai akhir (rata-rata H dan U).</p>

            <!-- Tanda tangan -->
            <div class="mt-8 grid grid-cols-2 text-[11px] text-center">
                <div>
                    <div>Orang Tua / Wali</div>
                    <div style="height: 16mm"></div>
                    <div>( .................................. )</div>
                </div>
                <div>
                    <div>{{ tanggalCetak }}</div>
                    <div>Wali Kelas</div>
                    <div style="height: 12mm"></div>
                    <div class="font-semibold underline">{{ santri.walikelas || ".................................." }}</div>
                </div>
            </div>
        </div>
    </div>
</template>

<style>
.rapor-sheet {
    width: 210mm;
    min-height: 297mm;
    padding: 12mm 14mm;
    box-sizing: border-box;
}
.rapor-sheet table.nilai {
    border-collapse: collapse;
    table-layout: fixed;
}
.rapor-sheet table.nilai th,
.rapor-sheet table.nilai td {
    border: 1px solid #000;
    padding: 2px 3px;
    line-height: 1.25;
}
.rapor-sheet table.nilai th {
    background: #f1f1f1;
    text-align: center;
}
.rapor-sheet table.identitas td {
    padding: 1px 2px;
    vertical-align: top;
}

@media print {
    @page {
        size: A4 portrait;
        margin: 10mm;
    }
    html,
    body {
        background: #fff !important;
    }
    .no-print {
        display: none !important;
    }
    .rapor-sheet {
        width: 100%;
        min-height: 0;
        padding: 0;
        box-shadow: none !important;
        page-break-inside: avoid;
    }
    .rapor-sheet table.nilai th {
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
}

@media (max-width: 800px) {
    .rapor-sheet {
        width: 100%;
        min-height: 0;
        padding: 8mm 4mm;
        overflow-x: auto;
    }
}
</style>
