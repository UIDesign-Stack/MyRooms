<script setup>
import { TIPE_MATERI, formatTanggal, formatUkuran } from '@/utils/materi';

defineProps({ materi: { type: Object, required: true } });
defineEmits(['tutup']);
</script>

<template>
    <div class="modal-overlay" @click.self="$emit('tutup')">
        <div class="modal-panel" role="dialog" aria-modal="true">
            <div class="flex items-start justify-between gap-4">
                <div class="min-w-0">
                    <span class="tag" :class="TIPE_MATERI[materi.tipe].tone">{{ TIPE_MATERI[materi.tipe].label }}</span>
                    <h2 class="mt-2 break-words text-lg font-bold text-slate-800">{{ materi.judul }}</h2>
                    <p class="subtitle">{{ materi.mapel }} · {{ materi.kelas.join(', ') }} · {{ formatTanggal(materi.tanggal) }}</p>
                    <p v-if="materi.deskripsi" class="mt-2 text-sm text-slate-600">{{ materi.deskripsi }}</p>
                </div>
                <button type="button" aria-label="Tutup" class="text-2xl leading-none text-slate-400 hover:text-slate-600" @click="$emit('tutup')">×</button>
            </div>

            <div class="mt-5 min-h-0 flex-1 overflow-y-auto">
                <!-- File: PDF langsung, Word lewat hasil konversi -->
                <div v-if="materi.tipe === 'pdf' || materi.tipe === 'word'">
                    <iframe v-if="materi.pdf_url" :src="materi.pdf_url" class="h-[60vh] w-full rounded-xl border border-slate-200" title="Pratinjau dokumen"></iframe>
                    <p v-else class="rounded-xl border border-amber-100 bg-amber-50 p-4 text-sm text-amber-700">
                        Pratinjau belum tersedia karena file Word ini belum berhasil dikonversi ke PDF. File tetap bisa diunduh.
                    </p>
                    <div class="mt-3 flex items-center justify-between gap-3 rounded-xl bg-slate-50 p-3">
                        <span class="min-w-0 truncate text-sm text-slate-600">
                            {{ materi.file_nama }} <span class="text-xs text-slate-400">({{ formatUkuran(materi.file_ukuran) }})</span>
                        </span>
                        <a :href="materi.file_url" download class="btn-sm btn-primary shrink-0">Unduh</a>
                    </div>
                </div>

                <!-- Link: hanya tautan -->
                <div v-else-if="materi.tipe === 'link'" class="rounded-xl border border-violet-100 bg-violet-50 p-4">
                    <div class="text-xs font-semibold text-violet-700">Tautan materi</div>
                    <a :href="materi.url" target="_blank" rel="noopener noreferrer" class="mt-1 block break-all text-sm text-violet-700 underline">{{ materi.url }}</a>
                </div>

                <!-- Teks -->
                <div v-else class="whitespace-pre-wrap break-words rounded-xl border border-slate-200 p-4 text-sm leading-relaxed text-slate-700">{{ materi.isi }}</div>
            </div>

            <div class="mt-5 flex justify-end">
                <button type="button" class="btn btn-outline" @click="$emit('tutup')">Tutup</button>
            </div>
        </div>
    </div>
</template>