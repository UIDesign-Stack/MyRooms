<script setup>
import { Link } from '@inertiajs/vue3';
import { TIPE_MATERI, formatTanggal } from '@/utils/materi';

defineProps({ materi: { type: Array, required: true } });
defineEmits(['lihat', 'terbit', 'hapus']);
</script>

<template>
    <div class="mt-4 overflow-x-auto">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Judul</th>
                    <th>Mapel</th>
                    <th>Kelas</th>
                    <th>Jenis</th>
                    <th>Tanggal</th>
                    <th class="text-center">Terbit</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="m in materi" :key="m.id">
                    <td data-label="Judul" class="font-medium text-slate-800">{{ m.judul }}</td>
                    <td data-label="Mapel" class="text-slate-600">{{ m.mapel }}</td>
                    <td data-label="Kelas">
                        <div class="flex flex-wrap justify-end gap-1 md:justify-start">
                            <span v-for="k in m.kelas" :key="k" class="tag bg-slate-100 text-slate-600">{{ k }}</span>
                        </div>
                    </td>
                    <td data-label="Jenis"><span class="tag" :class="TIPE_MATERI[m.tipe].tone">{{ TIPE_MATERI[m.tipe].label }}</span></td>
                    <td data-label="Tanggal" class="text-xs text-slate-500">{{ formatTanggal(m.tanggal) }}</td>
                    <td data-label="Terbit" class="md:text-center">
                        <button
                            type="button"
                            role="switch"
                            class="toggle"
                            :class="{ 'toggle-on': m.diterbitkan }"
                            :aria-checked="Boolean(m.diterbitkan)"
                            :aria-label="`Terbitkan ${m.judul}`"
                            :title="m.diterbitkan ? 'Terbit, klik untuk jadikan draft' : 'Draft, klik untuk terbitkan'"
                            @click="$emit('terbit', m)"
                        >
                            <span class="toggle-knob"></span>
                        </button>
                    </td>
                    <td data-label="Aksi" class="whitespace-nowrap md:text-right">
                        <div class="flex gap-4 text-xs font-semibold md:justify-end">
                            <button type="button" class="py-1 text-slate-600 hover:underline" @click="$emit('lihat', m)">Lihat</button>
                            <Link :href="route('admin.materi.edit', m.id)" class="py-1 text-indigo-600 hover:underline">Ubah</Link>
                            <button type="button" class="py-1 text-rose-600 hover:underline" @click="$emit('hapus', m)">Hapus</button>
                        </div>
                    </td>
                </tr>
                <tr v-if="!materi.length">
                    <td colspan="7">
                        <div class="empty-state w-full">
                            <p class="text-sm font-semibold text-slate-600">Materi tidak ditemukan</p>
                            <p class="subtitle">Ubah filter atau klik "Tambah Materi".</p>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>