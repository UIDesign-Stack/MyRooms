<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({ tugas: { type: Array, required: true } });
defineEmits(['hapus']);

const STATUS = {
    draft: { label: 'Draft', tone: 'bg-slate-100 text-slate-500' },
    berjalan: { label: 'Berjalan', tone: 'bg-emerald-50 text-emerald-700' },
    ditutup: { label: 'Ditutup', tone: 'bg-rose-50 text-rose-700' },
};

const waktu = (t) =>
    new Date(t).toLocaleString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });

const persen = (t) => (t.total ? Math.round((t.terkumpul / t.total) * 100) : 0);
</script>

<template>
    <div class="mt-4 overflow-x-auto">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Judul Tugas</th>
                    <th>Mapel</th>
                    <th>Kelas</th>
                    <th>Batas Waktu</th>
                    <th>Terkumpul</th>
                    <th class="text-center">Dinilai</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="t in tugas" :key="t.id">
                    <td data-label="Judul" class="font-medium text-slate-800">{{ t.judul }}</td>
                    <td data-label="Mapel" class="text-slate-600">{{ t.mapel }}</td>
                    <td data-label="Kelas">
                        <div class="flex flex-wrap justify-end gap-1 md:justify-start">
                            <span v-for="k in t.kelas" :key="k" class="tag bg-slate-100 text-slate-600">{{ k }}</span>
                        </div>
                    </td>
                    <td data-label="Batas Waktu" class="text-xs text-slate-500">{{ waktu(t.batas) }}</td>
                    <td data-label="Terkumpul">
                        <div class="flex items-center gap-2">
                            <div class="progress h-1.5 w-16 bg-slate-100">
                                <div class="progress-fill rounded-full bg-indigo-500" :style="{ width: persen(t) + '%' }"></div>
                            </div>
                            <span class="text-xs font-semibold text-slate-600">{{ t.terkumpul }}/{{ t.total }}</span>
                        </div>
                    </td>
                    <td data-label="Dinilai" class="md:text-center">
                        <span class="tag" :class="t.dinilai === t.terkumpul ? 'tone-emerald' : 'tone-amber'">{{ t.dinilai }}/{{ t.terkumpul }}</span>
                    </td>
                    <td data-label="Status"><span class="tag" :class="STATUS[t.status].tone">{{ STATUS[t.status].label }}</span></td>
                    <td data-label="Aksi" class="whitespace-nowrap md:text-right">
                        <div class="flex items-center gap-3 text-xs font-semibold md:justify-end">
                            <Link v-if="t.status !== 'draft'" :href="route('admin.tugas.nilai', t.id)" class="btn-sm btn-primary">Nilai</Link>
                            <Link :href="route('admin.tugas.edit', t.id)" class="py-1 text-indigo-600 hover:underline">Ubah</Link>
                            <button type="button" class="py-1 text-rose-600 hover:underline" @click="$emit('hapus', t)">Hapus</button>
                        </div>
                    </td>
                </tr>
                <tr v-if="!tugas.length">
                    <td colspan="8">
                        <div class="empty-state w-full">
                            <p class="text-sm font-semibold text-slate-600">Tugas tidak ditemukan</p>
                            <p class="subtitle">Ubah filter atau klik "Tambah Tugas".</p>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>