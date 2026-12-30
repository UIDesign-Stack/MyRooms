<script setup>
import { formatWaktu } from '@/utils/tugas';

defineProps({
    siswa: { type: Object, required: true },
    judul: { type: String, required: true },
});
defineEmits(['tutup']);
</script>

<template>
    <div class="modal-overlay" @click.self="$emit('tutup')">
        <div class="modal-panel !max-w-lg" role="dialog" aria-modal="true">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <h2 class="break-words text-lg font-bold text-slate-800">Jawaban {{ siswa.nama }}</h2>
                    <p class="subtitle">{{ judul }} · dikumpulkan {{ formatWaktu(siswa.waktu) }}</p>
                </div>
                <button type="button" aria-label="Tutup" class="text-2xl leading-none text-slate-400 hover:text-slate-600" @click="$emit('tutup')">×</button>
            </div>
            <div class="mt-4 min-h-0 flex-1 overflow-y-auto whitespace-pre-wrap break-words rounded-xl bg-slate-50 p-4 text-sm leading-relaxed text-slate-700">{{ siswa.jawaban_teks }}</div>
            <div class="mt-5 flex justify-end">
                <button type="button" class="btn btn-outline" @click="$emit('tutup')">Tutup</button>
            </div>
        </div>
    </div>
</template>