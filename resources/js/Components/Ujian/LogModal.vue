<script setup>
defineProps({ siswa: { type: Object, required: true } });
defineEmits(['tutup']);
</script>

<template>
    <div class="modal-overlay" @click.self="$emit('tutup')">
        <div class="modal-panel !max-w-md" role="dialog" aria-modal="true">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <h2 class="text-lg font-bold text-slate-800">Log Pengawasan</h2>
                    <p class="subtitle">{{ siswa.nama }} · {{ siswa.pindah }}x keluar dari halaman ujian</p>
                </div>
                <button type="button" aria-label="Tutup" class="text-2xl leading-none text-slate-400 hover:text-slate-600" @click="$emit('tutup')">×</button>
            </div>
            <ul class="mt-4 min-h-0 flex-1 space-y-2 overflow-y-auto">
                <li v-for="(l, i) in siswa.log" :key="i" class="alert border-amber-100 bg-amber-50 text-amber-800">{{ l }}</li>
                <li v-if="!siswa.log.length" class="text-xs text-slate-400">Tidak ada catatan rinci.</li>
            </ul>
            <div class="mt-5 flex justify-end">
                <button type="button" class="btn btn-outline" @click="$emit('tutup')">Tutup</button>
            </div>
        </div>
    </div>
</template>