<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({ baris: { type: Array, required: true } });

const tgl = (t) =>
    t
        ? new Date(t + 'T00:00:00').toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'short' })
        : '-';

const warnaPersen = (p) => (p >= 90 ? 'bg-emerald-500' : p >= 80 ? 'bg-amber-400' : 'bg-rose-500');
</script>

<template>
    <div class="mt-5 overflow-x-auto">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Kelas</th>
                    <th>Mata Pelajaran</th>
                    <th>Siswa</th>
                    <th>Hari Ini</th>
                    <th>Kehadiran Rata-rata</th>
                    <th>Absen Terakhir</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="r in baris" :key="`${r.mapel_id}-${r.kelas_id}`">
                    <td data-label="Kelas"><span class="tag bg-indigo-50 text-indigo-700">{{ r.kelas }}</span></td>
                    <td data-label="Mata Pelajaran" class="font-medium text-slate-800">{{ r.mapel }}</td>
                    <td data-label="Siswa" class="text-slate-600">{{ r.siswa }}</td>
                    <td data-label="Hari Ini">
                        <span class="tag" :class="r.hari_ini ? 'tone-emerald' : 'tone-amber'">
                            {{ r.hari_ini ? 'Sudah diabsen' : 'Belum diabsen' }}
                        </span>
                    </td>
                    <td data-label="Kehadiran Rata-rata">
                        <div v-if="r.persen !== null" class="flex items-center gap-2">
                            <div class="progress h-1.5 w-20 bg-slate-100">
                                <div class="progress-fill rounded-full" :class="warnaPersen(r.persen)" :style="{ width: r.persen + '%' }"></div>
                            </div>
                            <span class="text-xs font-semibold text-slate-600">{{ r.persen }}%</span>
                        </div>
                        <span v-else class="text-xs text-slate-300">-</span>
                    </td>
                    <td data-label="Absen Terakhir" class="text-xs text-slate-500">{{ tgl(r.terakhir) }}</td>
                    <td data-label="Aksi" class="whitespace-nowrap">
                        <div class="flex items-center gap-3">
                            <Link
                                v-if="r.siswa > 0"
                                :href="route('admin.absensi.input', { mapel: r.mapel_id, kelas: r.kelas_id })"
                                class="btn-sm"
                                :class="r.hari_ini ? 'btn-secondary' : 'btn-primary'"
                            >{{ r.hari_ini ? 'Ubah' : 'Absen' }}</Link>
                            <span v-else class="btn-sm btn-disabled" title="Kelas ini belum punya siswa aktif">Absen</span>
                            <button type="button" disabled class="cursor-not-allowed text-xs font-semibold text-slate-300" title="Segera tersedia">Rekap</button>
                        </div>
                    </td>
                </tr>
                <tr v-if="!baris.length">
                    <td colspan="7">
                        <div class="empty-state w-full">
                            <p class="text-sm font-semibold text-slate-600">Kelas tidak ditemukan</p>
                            <p class="subtitle">Pastikan sudah ada mapel aktif di semester ini lewat menu Mata Pelajaran, atau ubah filter.</p>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>