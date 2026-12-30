<script setup>
import { formatWaktu } from '@/utils/tugas';

defineProps({
    siswa: { type: Array, required: true },
    isian: { type: Object, required: true },
    nilaiMaks: { type: [Number, String], required: true },
    submitted: Boolean,
    salah: { type: Function, required: true },
    tuntas: { type: Function, required: true },
    belumTuntas: { type: Function, required: true },
});
defineEmits(['jawaban']);

const STATUS = {
    tepat: { label: 'Terkumpul', tone: 'tone-emerald' },
    terlambat: { label: 'Terlambat', tone: 'tone-amber' },
    manual: { label: 'Dinilai manual', tone: 'bg-sky-50 text-sky-700' },
    belum: { label: 'Belum', tone: 'bg-slate-100 text-slate-500' },
};

const initials = (nama) => nama.split(' ').map((w) => w[0]).slice(0, 2).join('').toUpperCase();
</script>

<template>
    <div class="mt-5 overflow-x-auto">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Siswa</th>
                    <th>Status</th>
                    <th>Dikumpulkan</th>
                    <th>Jawaban</th>
                    <th class="w-36">Nilai</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="s in siswa" :key="s.id">
                    <td>
                        <div class="flex min-w-0 items-center gap-3">
                            <div class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-xs font-bold text-indigo-700">{{ initials(s.nama) }}</div>
                            <div class="min-w-0">
                                <div class="font-medium text-slate-800">{{ s.nama }}</div>
                                <div class="text-xs text-slate-400"><span class="font-mono">{{ s.nis }}</span> · {{ s.kelas }}</div>
                            </div>
                        </div>
                    </td>
                    <td data-label="Status"><span class="tag" :class="STATUS[s.status].tone">{{ STATUS[s.status].label }}</span></td>
                    <td data-label="Dikumpulkan" class="text-xs text-slate-500">{{ formatWaktu(s.waktu) }}</td>
                    <td data-label="Jawaban">
                        <div class="flex min-w-0 flex-col items-end gap-1 text-right md:items-start md:text-left">
                            <a v-if="s.file_url" :href="s.file_url" target="_blank" rel="noopener" class="max-w-[200px] truncate text-xs font-semibold text-indigo-600 hover:underline">▣ {{ s.file_nama }}</a>
                            <button v-if="s.jawaban_teks" type="button" class="py-1 text-xs font-semibold text-indigo-600 hover:underline" @click="$emit('jawaban', s)">✎ Lihat jawaban teks</button>
                            <span v-if="s.status === 'belum'" class="text-[11px] italic text-slate-400">Isi nilai bila dikumpulkan di luar aplikasi</span>
                            <span v-else-if="!s.file_url && !s.jawaban_teks" class="text-slate-300">-</span>
                        </div>
                    </td>
                    <td data-label="Nilai">
                        <div class="text-right md:text-left">
                            <input
                                v-model="isian[s.id].nilai"
                                type="number"
                                inputmode="decimal"
                                min="0"
                                :max="nilaiMaks"
                                step="0.5"
                                :placeholder="`0-${nilaiMaks}`"
                                :aria-label="`Nilai ${s.nama}`"
                                class="form-input !w-24 !py-2"
                                :class="{ 'form-input-error': submitted && salah(s) }"
                            />
                            <div v-if="belumTuntas(s)" class="mt-1 text-[11px] font-semibold text-rose-600">Belum tuntas · KKM {{ s.kkm }}</div>
                            <div v-else-if="tuntas(s)" class="mt-1 text-[11px] font-semibold text-emerald-600">Tuntas</div>
                        </div>
                    </td>
                    <td>
                        <input v-model="isian[s.id].catatan" type="text" maxlength="255" placeholder="Catatan (opsional)" :aria-label="`Catatan ${s.nama}`" class="form-input !py-2" />
                    </td>
                </tr>
                <tr v-if="!siswa.length">
                    <td colspan="6">
                        <div class="empty-state w-full">
                            <p class="text-sm font-semibold text-slate-600">Tidak ada siswa pada filter ini</p>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>