<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({ semester: { type: Array, required: true } });
defineEmits(['aktifkan', 'hapus']);
</script>

<template>
    <div class="mt-5 overflow-x-auto">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Tahun Ajaran</th>
                    <th>Semester</th>
                    <th>Status</th>
                    <th class="text-center">Mapel</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="s in semester" :key="s.id">
                    <td data-label="Tahun Ajaran" class="font-semibold text-slate-800">{{ s.tahun_ajaran }}</td>
                    <td data-label="Semester">
                        <span class="tag" :class="s.jenis === 'ganjil' ? 'bg-sky-50 text-sky-700' : 'tone-violet'">
                            {{ s.jenis === 'ganjil' ? 'Ganjil' : 'Genap' }}
                        </span>
                    </td>
                    <td data-label="Status">
                        <span class="tag" :class="s.aktif ? 'tone-emerald' : 'bg-slate-100 text-slate-500'">
                            {{ s.aktif ? 'Aktif' : 'Tidak aktif' }}
                        </span>
                    </td>
                    <td data-label="Mapel" class="text-slate-600 md:text-center">{{ s.mapel }}</td>
                    <td data-label="Aksi" class="whitespace-nowrap md:text-right">
                        <div class="flex items-center gap-3 text-xs font-semibold md:justify-end">
                            <button v-if="!s.aktif" type="button" class="btn-sm btn-emerald" @click="$emit('aktifkan', s)">Jadikan aktif</button>
                            <Link :href="route('admin.semester.edit', s.id)" class="py-1 text-indigo-600 hover:underline">Ubah</Link>
                            <button
                                type="button"
                                class="py-1 text-rose-600 hover:underline disabled:cursor-not-allowed disabled:text-slate-300 disabled:no-underline"
                                :disabled="Boolean(s.aktif)"
                                :title="s.aktif ? 'Semester aktif tidak bisa dihapus' : ''"
                                @click="$emit('hapus', s)"
                            >Hapus</button>
                        </div>
                    </td>
                </tr>
                <tr v-if="!semester.length">
                    <td colspan="5">
                        <div class="empty-state w-full">
                            <p class="text-sm font-semibold text-slate-600">Belum ada semester</p>
                            <p class="subtitle">Klik "Tambah Semester" untuk memulai.</p>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>