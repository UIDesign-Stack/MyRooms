<script setup>
import { Link } from '@inertiajs/vue3';
import { JENIS_UJIAN, STATUS_UJIAN } from '@/utils/ujian';
import { formatWaktu } from '@/utils/tugas';

defineProps({ ujian: { type: Array, required: true } });
defineEmits(['hapus']);
</script>

<template>
    <div class="mt-4 overflow-x-auto">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Judul Ujian</th>
                    <th>Mapel</th>
                    <th>Kelas</th>
                    <th>Jadwal</th>
                    <th class="text-center">Durasi</th>
                    <th class="text-center">Soal</th>
                    <th>Peserta</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="u in ujian" :key="u.id">
                    <td data-label="Judul">
                        <div class="text-right md:text-left">
                            <div class="font-medium text-slate-800">{{ u.judul }}</div>
                            <span class="tag mt-1" :class="JENIS_UJIAN[u.jenis].tone">{{ JENIS_UJIAN[u.jenis].label }}</span>
                        </div>
                    </td>
                    <td data-label="Mapel" class="text-slate-600">{{ u.mapel }}</td>
                    <td data-label="Kelas">
                        <div class="flex flex-wrap justify-end gap-1 md:justify-start">
                            <span v-for="k in u.kelas" :key="k" class="tag bg-slate-100 text-slate-600">{{ k }}</span>
                        </div>
                    </td>
                    <td data-label="Jadwal" class="text-xs text-slate-500">{{ formatWaktu(u.mulai, { year: 'numeric' }) }}</td>
                    <td data-label="Durasi" class="text-slate-600 md:text-center">{{ u.durasi }}m</td>
                    <td data-label="Soal" class="md:text-center">
                        <div class="flex flex-wrap justify-end gap-1 md:justify-center">
                            <span class="tag bg-indigo-50 text-indigo-700">{{ u.pg }} PG</span>
                            <span v-if="u.essay" class="tag tone-violet">{{ u.essay }} Essay</span>
                        </div>
                    </td>
                    <td data-label="Peserta" class="text-xs font-semibold text-slate-600">{{ u.selesai }}/{{ u.total }}</td>
                    <td data-label="Status"><span class="tag" :class="STATUS_UJIAN[u.status].tone">{{ STATUS_UJIAN[u.status].label }}</span></td>
                    <td data-label="Aksi" class="whitespace-nowrap md:text-right">
                        <div class="flex flex-wrap items-center justify-end gap-3 text-xs font-semibold md:flex-nowrap">
                            <Link v-if="u.status === 'berlangsung' || u.status === 'selesai'" :href="route('admin.ujian.hasil', u.id)" class="btn-sm btn-primary">Hasil</Link>
                            <Link v-if="u.essay_menunggu > 0" :href="route('admin.ujian.koreksi', u.id)" class="btn-sm bg-amber-500 text-white hover:bg-amber-600">Koreksi</Link>
                            <Link :href="route('admin.ujian.edit', u.id)" class="py-1 text-indigo-600 hover:underline">Ubah</Link>
                            <button type="button" class="py-1 text-rose-600 hover:underline" @click="$emit('hapus', u)">Hapus</button>
                        </div>
                    </td>
                </tr>
                <tr v-if="!ujian.length">
                    <td colspan="9">
                        <div class="empty-state w-full">
                            <p class="text-sm font-semibold text-slate-600">Ujian tidak ditemukan</p>
                            <p class="subtitle">Ubah filter atau klik "Buat Ujian".</p>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>