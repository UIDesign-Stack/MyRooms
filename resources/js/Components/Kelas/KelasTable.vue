<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({ kelas: { type: Array, required: true } });
defineEmits(['hapus']);
</script>

<template>
    <div class="mt-5 overflow-x-auto">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Kelas</th>
                    <th>Siswa</th>
                    <th>Mapel (semester aktif)</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="k in kelas" :key="k.id">
                    <td data-label="Kelas"><span class="tag bg-indigo-50 text-sm text-indigo-700">{{ k.nama }}</span></td>
                    <td data-label="Siswa">
                        <div>
                            <Link
                                :href="route('admin.siswa.index', { kelas_id: k.id })"
                                class="font-semibold text-slate-700 hover:text-indigo-600 hover:underline"
                            >{{ k.siswa_aktif }} aktif</Link>
                            <span v-if="k.siswa_total !== k.siswa_aktif" class="ml-1 text-xs text-slate-400">
                                ({{ k.siswa_total }} total)
                            </span>
                        </div>
                    </td>
                    <td data-label="Mapel" class="text-slate-600">{{ k.mapel }} mapel</td>
                    <td data-label="Aksi" class="whitespace-nowrap md:text-right">
                        <div class="flex gap-4 text-xs font-semibold md:justify-end">
                            <Link :href="route('admin.kelas.edit', k.id)" class="py-1 text-indigo-600 hover:underline">Ubah</Link>
                            <button type="button" class="py-1 text-rose-600 hover:underline" @click="$emit('hapus', k)">Hapus</button>
                        </div>
                    </td>
                </tr>
                <tr v-if="!kelas.length">
                    <td colspan="4">
                        <div class="empty-state w-full">
                            <p class="text-sm font-semibold text-slate-600">Kelas tidak ditemukan</p>
                            <p class="subtitle">Ubah pencarian atau klik "Tambah Kelas".</p>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>