<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    mapel: { type: Array, required: true },
    urut: { type: String, required: true },
});
defineEmits(['urut', 'status', 'hapus']);
</script>

<template>
    <div class="mt-5 overflow-x-auto">
        <!-- Judul tabel disembunyikan di HP, jadi tombol urut disediakan di sini -->
        <button type="button" class="btn btn-outline mb-3 w-full md:hidden" @click="$emit('urut')">
            Urutkan nama {{ urut === 'asc' ? '↑' : '↓' }}
        </button>

        <table class="data-table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>
                        <button type="button" class="font-semibold uppercase tracking-wide hover:text-indigo-600" @click="$emit('urut')">
                            Mata Pelajaran {{ urut === 'asc' ? '↑' : '↓' }}
                        </button>
                    </th>
                    <th>Kelas</th>
                    <th class="text-center">Materi</th>
                    <th class="text-center">Tugas</th>
                    <th class="text-center">Ujian</th>
                    <th class="text-center">Aktif</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="m in mapel" :key="m.id" :class="{ 'text-slate-400': !m.aktif }">
                    <td data-label="Kode"><span class="tag bg-indigo-50 font-mono text-indigo-700">{{ m.kode }}</span></td>
                    <td data-label="Mata Pelajaran" class="font-medium" :class="{ 'text-slate-800': m.aktif }">{{ m.nama }}</td>
                    <td data-label="Kelas">
                        <div class="flex flex-wrap items-center justify-end gap-1 md:justify-start">
                            <span v-for="k in m.kelas.slice(0, 3)" :key="k" class="tag bg-slate-100 text-slate-600">{{ k }}</span>
                            <span v-if="m.kelas.length > 3" class="tag bg-slate-100 text-slate-500" :title="m.kelas.join(', ')">
                                +{{ m.kelas.length - 3 }}
                            </span>
                        </div>
                    </td>
                    <td data-label="Materi" class="md:text-center">{{ m.materi }}</td>
                    <td data-label="Tugas" class="md:text-center">{{ m.tugas }}</td>
                    <td data-label="Ujian" class="md:text-center">{{ m.ujian }}</td>
                    <td data-label="Aktif" class="md:text-center">
                        <button
                            type="button"
                            role="switch"
                            class="toggle"
                            :class="{ 'toggle-on': m.aktif }"
                            :aria-checked="Boolean(m.aktif)"
                            :aria-label="`Status aktif ${m.nama}`"
                            :title="m.aktif ? 'Klik untuk menonaktifkan' : 'Klik untuk mengaktifkan'"
                            @click="$emit('status', m)"
                        >
                            <span class="toggle-knob"></span>
                        </button>
                    </td>
                    <td data-label="Aksi" class="whitespace-nowrap md:text-right">
                        <div class="flex gap-4 text-xs font-semibold md:justify-end">
                            <Link :href="route('admin.mapel.edit', m.id)" class="py-1 text-indigo-600 hover:underline">Ubah</Link>
                            <button type="button" class="py-1 text-rose-600 hover:underline" @click="$emit('hapus', m)">Hapus</button>
                        </div>
                    </td>
                </tr>
                <tr v-if="!mapel.length">
                    <td colspan="8">
                        <div class="empty-state w-full">
                            <p class="text-sm font-semibold text-slate-600">Mapel tidak ditemukan</p>
                            <p class="subtitle">Ubah filter, pilih semester lain, atau klik "Tambah Mapel".</p>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>