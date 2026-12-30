<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({ siswa: { type: Array, required: true } });
defineEmits(['undang', 'status', 'hapus']);

const initials = (nama) => nama.split(' ').map((w) => w[0]).slice(0, 2).join('').toUpperCase();
</script>

<template>
    <div class="mt-5 overflow-x-auto">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Siswa</th>
                    <th>NIS</th>
                    <th>Kelas</th>
                    <th>L/P</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="s in siswa" :key="s.id" :class="{ 'text-slate-400': !s.aktif }">
                    <td>
                        <div class="flex min-w-0 items-center gap-3">
                            <img v-if="s.foto_url" :src="s.foto_url" alt="" class="size-9 shrink-0 rounded-xl object-cover" />
                            <div v-else class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-xs font-bold text-indigo-700">
                                {{ initials(s.nama) }}
                            </div>
                            <div class="min-w-0">
                                <span class="font-medium" :class="{ 'text-slate-800': s.aktif }">{{ s.nama }}</span>
                                <span v-if="!s.punya_akun" class="block text-[11px] text-amber-600">Belum punya akun</span>
                            </div>
                        </div>
                    </td>
                    <td data-label="NIS" class="font-mono">{{ s.nis }}</td>
                    <td data-label="Kelas"><span class="tag bg-indigo-50 text-indigo-700">{{ s.kelas }}</span></td>
                    <td data-label="L/P">{{ s.jenis_kelamin }}</td>
                    <td data-label="Status">
                        <span class="tag" :class="s.aktif ? 'tone-emerald' : 'bg-slate-100 text-slate-500'">{{ s.aktif ? 'Aktif' : 'Nonaktif' }}</span>
                    </td>
                    <td data-label="Aksi" class="whitespace-nowrap md:text-right">
                        <div class="flex flex-wrap justify-end gap-x-3 text-xs font-semibold md:flex-nowrap">
                            <Link :href="route('admin.siswa.edit', s.id)" class="py-1 text-indigo-600 hover:underline">Ubah</Link>
                            <button v-if="s.aktif && !s.punya_akun" type="button" class="py-1 text-emerald-600 hover:underline" @click="$emit('undang', s)">Undang</button>
                            <button type="button" class="py-1 text-amber-600 hover:underline" @click="$emit('status', s)">
                                {{ s.aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                            </button>
                            <button type="button" class="py-1 text-rose-600 hover:underline" @click="$emit('hapus', s)">Hapus</button>
                        </div>
                    </td>
                </tr>
                <tr v-if="!siswa.length">
                    <td colspan="6">
                        <div class="empty-state w-full">
                            <p class="text-sm font-semibold text-slate-600">Siswa tidak ditemukan</p>
                            <p class="subtitle">Ubah pencarian atau klik "Tambah Siswa".</p>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>