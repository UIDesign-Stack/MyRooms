<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';

const props = defineProps({
    baris: Array,
    semesterList: Array,
    filters: Object,
    ringkas: Object,
});

const semesterId = ref(props.filters.semester_id);
const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? '');

function cari() {
    router.get(
        route('admin.absensi.index'),
        {
            semester_id: semesterId.value || undefined,
            search: search.value || undefined,
            status: status.value || undefined,
        },
        { preserveState: true, replace: true }
    );
}

let timer;
watch(search, () => {
    clearTimeout(timer);
    timer = setTimeout(cari, 350);
});
watch([semesterId, status], cari);

const tanggalHariIni = new Date().toLocaleDateString('id-ID', {
    weekday: 'long', day: 'numeric', month: 'long', year: 'numeric',
});

const tgl = (t) =>
    t
        ? new Date(t + 'T00:00:00').toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'short' })
        : '-';

const warnaPersen = (p) => (p >= 90 ? 'bg-emerald-500' : p >= 80 ? 'bg-amber-400' : 'bg-rose-500');

const input =
    'w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-100';
const label = 'mb-1.5 block text-xs font-semibold text-slate-500';
</script>

<template>
    <Head title="Absensi" />

    <GuruLayout>
        <template #title>Absensi</template>

        <div class="space-y-5">

            <!-- Ringkasan -->
            <div class="grid grid-cols-3 gap-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="text-2xl font-extrabold text-slate-800">{{ ringkas.total }}</div>
                    <div class="text-xs text-slate-500">Kelas diajar</div>
                </div>
                <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-4">
                    <div class="text-2xl font-extrabold text-emerald-700">{{ ringkas.sudah }}</div>
                    <div class="text-xs text-emerald-700">Sudah diabsen hari ini</div>
                </div>
                <div class="rounded-2xl border border-amber-100 bg-amber-50 p-4">
                    <div class="text-2xl font-extrabold text-amber-700">{{ ringkas.belum }}</div>
                    <div class="text-xs text-amber-700">Belum diabsen hari ini</div>
                </div>
            </div>

            <!-- Tabel -->
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="font-bold text-slate-800">Kelas yang Diajar</h2>
                        <p class="text-xs text-slate-400">Klik "Absen" pada kelas untuk mulai mengisi kehadiran</p>
                    </div>
                    <span class="mt-2 rounded-lg bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 sm:mt-0">
                        {{ tanggalHariIni }}
                    </span>
                </div>

                <div class="mt-5 flex flex-col gap-3 lg:flex-row lg:items-end">
                    <div class="lg:w-56">
                        <label :class="label">Semester</label>
                        <select v-model="semesterId" :class="input">
                            <option v-for="s in semesterList" :key="s.id" :value="s.id">
                                {{ s.label }}{{ s.aktif ? ' (aktif)' : '' }}
                            </option>
                        </select>
                    </div>
                    <div class="lg:w-64">
                        <label :class="label">Cari</label>
                        <input v-model="search" type="text" placeholder="Kelas atau mapel..." :class="input" />
                    </div>
                    <div class="lg:w-44">
                        <label :class="label">Absen hari ini</label>
                        <select v-model="status" :class="input">
                            <option value="">Semua</option>
                            <option value="sudah">Sudah</option>
                            <option value="belum">Belum</option>
                        </select>
                    </div>
                </div>

                <div class="mt-5 overflow-x-auto">
                    <table class="w-full min-w-[760px] text-left text-sm">
                        <thead>
                            <tr class="border-b text-xs uppercase tracking-wide text-slate-400">
                                <th class="px-3 py-3">Kelas</th>
                                <th class="px-3 py-3">Mata Pelajaran</th>
                                <th class="px-3 py-3 text-center">Siswa</th>
                                <th class="px-3 py-3">Hari Ini</th>
                                <th class="px-3 py-3">Kehadiran Rata-rata</th>
                                <th class="px-3 py-3">Absen Terakhir</th>
                                <th class="px-3 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="r in baris" :key="`${r.mapel_id}-${r.kelas_id}`" class="border-b border-slate-100 hover:bg-slate-50">
                                <td class="px-3 py-3">
                                    <span class="rounded-lg bg-indigo-50 px-2.5 py-1 text-xs font-bold text-indigo-700">{{ r.kelas }}</span>
                                </td>
                                <td class="px-3 py-3 font-medium text-slate-800">{{ r.mapel }}</td>
                                <td class="px-3 py-3 text-center text-slate-600">{{ r.siswa }}</td>
                                <td class="px-3 py-3">
                                    <span
                                        class="rounded-full px-2.5 py-1 text-[11px] font-semibold"
                                        :class="r.hari_ini ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'"
                                    >{{ r.hari_ini ? 'Sudah diabsen' : 'Belum diabsen' }}</span>
                                </td>
                                <td class="px-3 py-3">
                                    <div v-if="r.persen !== null" class="flex items-center gap-2">
                                        <div class="h-1.5 w-20 overflow-hidden rounded-full bg-slate-100">
                                            <div class="h-full rounded-full" :class="warnaPersen(r.persen)" :style="{ width: r.persen + '%' }"></div>
                                        </div>
                                        <span class="text-xs font-semibold text-slate-600">{{ r.persen }}%</span>
                                    </div>
                                    <span v-else class="text-xs text-slate-300">-</span>
                                </td>
                                <td class="px-3 py-3 text-xs text-slate-500">{{ tgl(r.terakhir) }}</td>
                                <td class="whitespace-nowrap px-3 py-3 text-right">
                                    <Link
                                        v-if="r.siswa > 0"
                                        :href="route('admin.absensi.input', { mapel: r.mapel_id, kelas: r.kelas_id })"
                                        class="rounded-lg px-3.5 py-1.5 text-xs font-semibold text-white"
                                        :class="r.hari_ini ? 'bg-slate-500 hover:bg-slate-600' : 'bg-indigo-600 hover:bg-indigo-700'"
                                    >{{ r.hari_ini ? 'Ubah' : 'Absen' }}</Link>
                                    <span
                                        v-else
                                        class="cursor-not-allowed rounded-lg bg-slate-100 px-3.5 py-1.5 text-xs font-semibold text-slate-400"
                                        title="Kelas ini belum punya siswa aktif"
                                    >Absen</span>
                                    <button class="ml-3 cursor-not-allowed text-xs font-semibold text-slate-300" title="Segera tersedia">Rekap</button>
                                </td>
                            </tr>
                            <tr v-if="!baris.length">
                                <td colspan="7" class="py-14 text-center">
                                    <div class="text-3xl text-slate-300">✓</div>
                                    <p class="mt-2 text-sm font-semibold text-slate-600">Kelas tidak ditemukan</p>
                                    <p class="mt-1 text-xs text-slate-400">
                                        Pastikan sudah ada mapel aktif di semester ini lewat menu Mata Pelajaran, atau ubah filter.
                                    </p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </GuruLayout>
</template>
