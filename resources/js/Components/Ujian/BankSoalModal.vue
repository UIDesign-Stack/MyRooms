<script setup>
import { ref } from 'vue';

defineProps({
    soal: { type: Array, required: true },
    adaMapel: Boolean,
});
defineEmits(['tambah', 'tutup']);

const dipilih = ref([]);
</script>

<template>
    <div class="modal-overlay" @click.self="$emit('tutup')">
        <div class="modal-panel !max-w-lg" role="dialog" aria-modal="true">
            <h2 class="text-lg font-bold text-slate-800">Ambil dari Bank Soal</h2>
            <p class="subtitle">Soal disalin ke ujian ini dan bisa diubah tanpa memengaruhi bank</p>

            <p v-if="!adaMapel" class="mt-4 rounded-xl bg-amber-50 p-3 text-xs text-amber-700">Pilih mata pelajaran dulu supaya soal yang sesuai tampil.</p>

            <ul v-else class="mt-4 min-h-0 flex-1 divide-y divide-slate-100 overflow-y-auto rounded-xl border border-slate-200">
                <li v-for="b in soal" :key="b.id">
                    <label class="flex cursor-pointer items-center gap-3 px-4 py-3 hover:bg-slate-50">
                        <input v-model="dipilih" type="checkbox" :value="b.id" class="size-4 shrink-0 accent-indigo-600" />
                        <span class="min-w-0 flex-1 truncate text-sm text-slate-700">{{ b.pertanyaan }}</span>
                        <span class="tag shrink-0" :class="b.tipe === 'pg' ? 'bg-indigo-50 text-indigo-700' : 'tone-violet'">{{ b.tipe === 'pg' ? 'PG' : 'Essay' }}</span>
                    </label>
                </li>
                <li v-if="!soal.length" class="px-4 py-10 text-center text-sm text-slate-400">Tidak ada soal di bank untuk mapel ini yang bisa ditambahkan.</li>
            </ul>

            <div class="mt-5 flex justify-end gap-2">
                <button type="button" class="btn btn-outline" @click="$emit('tutup')">Batal</button>
                <button type="button" class="btn btn-primary" :disabled="!dipilih.length" @click="$emit('tambah', dipilih)">
                    Tambahkan {{ dipilih.length || '' }} soal
                </button>
            </div>
        </div>
    </div>
</template>