<script setup>
import { ref, computed } from 'vue';

/**
 * Input mata pelajaran dengan saran (autocomplete) dari master mapel.
 * Nama mapel bersifat paten: hanya bisa memilih dari daftar, tidak bisa mengetik nama baru.
 *
 * v-model = array id mapel (maksimal `maks`).
 */
const props = defineProps({
    modelValue: { type: Array, default: () => [] },
    daftar: { type: Array, default: () => [] },   // [{ id, nama }]
    maks: { type: Number, default: 3 },
});
const emit = defineEmits(['update:modelValue']);

const query = ref('');
const terbuka = ref(false);
const aktif = ref(0);

const terpilih = computed(() =>
    props.modelValue.map(id => props.daftar.find(m => m.id === id)).filter(Boolean)
);

const penuh = computed(() => props.modelValue.length >= props.maks);

const saran = computed(() => {
    const q = query.value.trim().toLowerCase();
    return props.daftar
        .filter(m => !props.modelValue.includes(m.id))
        .filter(m => !q || m.nama.toLowerCase().includes(q))
        .slice(0, 8);
});

const pilih = (m) => {
    if (!m || penuh.value) return;
    emit('update:modelValue', [...props.modelValue, m.id]);
    query.value = '';
    aktif.value = 0;
};

const hapus = (id) => emit('update:modelValue', props.modelValue.filter(x => x !== id));

const onKey = (e) => {
    if (e.key === 'ArrowDown') { e.preventDefault(); aktif.value = Math.min(aktif.value + 1, saran.value.length - 1); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); aktif.value = Math.max(aktif.value - 1, 0); }
    else if (e.key === 'Enter') { e.preventDefault(); pilih(saran.value[aktif.value]); }
    else if (e.key === 'Backspace' && !query.value && props.modelValue.length) { hapus(props.modelValue[props.modelValue.length - 1]); }
    else if (e.key === 'Escape') { terbuka.value = false; }
};

const tutupTertunda = () => setTimeout(() => (terbuka.value = false), 150);
</script>

<template>
    <div class="relative">
        <div class="flex flex-wrap gap-2 p-2 border border-gray-300 rounded-lg focus-within:ring-2 focus-within:ring-blue-500 bg-white">
            <span v-for="m in terpilih" :key="m.id"
                  class="inline-flex items-center gap-1 px-2 py-1 text-xs rounded-full bg-blue-100 text-blue-800">
                {{ m.nama }}
                <button type="button" class="leading-none hover:text-blue-950" @click="hapus(m.id)" aria-label="Hapus mapel">&times;</button>
            </span>

            <input v-model="query" type="text" :disabled="penuh"
                   :placeholder="penuh ? `Maksimal ${maks} mata pelajaran` : (terpilih.length ? 'Tambah mapel...' : 'Ketik untuk mencari mapel...')"
                   class="flex-1 min-w-[8rem] px-1 py-1 text-sm border-0 focus:outline-none focus:ring-0 disabled:bg-transparent"
                   @focus="terbuka = true" @input="terbuka = true; aktif = 0" @keydown="onKey" @blur="tutupTertunda">
        </div>

        <ul v-if="terbuka && !penuh"
            class="absolute z-20 mt-1 w-full max-h-48 overflow-y-auto bg-white border border-gray-200 rounded-lg shadow-lg">
            <li v-for="(m, i) in saran" :key="m.id"
                class="px-3 py-2 text-sm cursor-pointer"
                :class="i === aktif ? 'bg-blue-50 text-blue-800' : 'text-gray-700 hover:bg-gray-50'"
                @mousedown.prevent="pilih(m)">
                {{ m.nama }}
            </li>
            <li v-if="!saran.length" class="px-3 py-2 text-sm text-gray-400">
                Tidak ada mata pelajaran yang cocok. Nama mapel bersifat paten dan tidak dapat ditambah dari sini.
            </li>
        </ul>

        <p class="text-xs text-gray-400 mt-1">{{ terpilih.length }}/{{ maks }} mata pelajaran dipilih.</p>
    </div>
</template>
