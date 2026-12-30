<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({ soal: { type: Array, required: true } });
defineEmits(['hapus']);
</script>

<template>
    <div class="mt-5 overflow-x-auto">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Pertanyaan</th>
                    <th>Mapel</th>
                    <th>Jenis</th>
                    <th>Kunci / Kata Kunci</th>
                    <th class="text-center">Poin</th>
                    <th class="text-center">Dipakai</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="s in soal" :key="s.id">
                    <td class="font-medium text-slate-800 md:max-w-xs">
                        <div class="line-clamp-3 min-w-0 break-words md:line-clamp-1" :title="s.pertanyaan">{{ s.pertanyaan }}</div>
                    </td>
                    <td data-label="Mapel" class="text-xs text-slate-600">{{ s.mapel }}</td>
                    <td data-label="Jenis">
                        <span class="tag" :class="s.tipe === 'pg' ? 'bg-indigo-50 text-indigo-700' : 'tone-violet'">{{ s.tipe === 'pg' ? 'PG' : 'Essay' }}</span>
                    </td>
                    <td data-label="Kunci" class="text-right text-xs text-slate-500 md:text-left">{{ s.info }}</td>
                    <td data-label="Poin" class="text-slate-600 md:text-center">{{ s.bobot }}</td>
                    <td data-label="Dipakai" class="text-xs text-slate-500 md:text-center">{{ s.dipakai }} ujian</td>
                    <td data-label="Aksi" class="whitespace-nowrap md:text-right">
                        <div class="flex gap-4 text-xs font-semibold md:justify-end">
                            <Link :href="route('admin.ujian.soal.edit', s.id)" class="py-1 text-indigo-600 hover:underline">Ubah</Link>
                            <button type="button" class="py-1 text-rose-600 hover:underline" @click="$emit('hapus', s)">Hapus</button>
                        </div>
                    </td>
                </tr>
                <tr v-if="!soal.length">
                    <td colspan="7">
                        <div class="empty-state w-full">
                            <p class="text-sm font-semibold text-slate-600">Soal tidak ditemukan</p>
                            <p class="subtitle">Ubah filter, klik "Tambah Soal", atau "Impor Excel".</p>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>