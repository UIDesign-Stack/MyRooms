<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';

const props = defineProps({
    mapel: Object,
    semesterList: Array,
    filters: Object,
    ringkas: Object,
});

const semesterId = ref(props.filters.semester_id);
const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? '');
const urut = ref(props.filters.urut ?? 'asc');

function cari() {
    router.get(
        route('admin.mapel.index'),
        {
            semester_id: semesterId.value || undefined,
            search: search.value || undefined,
            status: status.value || undefined,
            urut: urut.value === 'desc' ? 'desc' : undefined,
        },
        { preserveState: true, replace: true }
    );
}

let timer;
watch(search, () => {
    clearTimeout(timer);
    timer = setTimeout(cari, 350);
});
watch([semesterId, status, urut], cari);

function ubahStatus(m) {
    router.patch(route('admin.mapel.status', m.id), {}, { preserveScroll: true });
}

function hapus(m) {
    if (confirm(`Hapus mapel ${m.nama}? Mapel yang sudah punya materi, tugas, ujian, atau absensi tidak bisa dihapus.`)) {
        router.delete(route('admin.mapel.destroy', m.id), { preserveScroll: true });
    }
}

const labelHalaman = (l) =>
    l.includes('Previous') ? '‹' : l.includes('Next') ? '›' : l;

const input =
    'w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-100';
const label = 'mb-1.5 block text-xs font-semibold text-slate-500';
</script>

<template>
    <Head title="Mata Pelajaran" />

    <GuruLayout>
        <template #title>Mata Pelajaran</template>

        <div class="space-y-5">

            <!-- Ringkasan -->
            <div class="grid grid-cols-3 gap-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="text-2xl font-extrabold text-slate-800">{{ ringkas.total }}</div>
                    <div class="text-xs text-slate-500">Total mapel</div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="text-2xl font-extrabold text-emerald-600">{{ ringkas.aktif }}</div>
                    <div class="text-xs text-slate-500">Aktif</div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="text-2xl font-extrabold text-slate-400">{{ ringkas.nonaktif }}</div>
                    <div class="text-xs text-slate-500">Nonaktif</div>
                </div>
            </div>

            <!-- Tabel -->
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex flex-col gap-3 lg:flex-row lg:items-end">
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
                        <input v-model="search" type="text" placeholder="Nama atau kode mapel..." :class="input" />
                    </div>
                    <div class="lg:w-40">
                        <label :class="label">Status</label>
                        <select v-model="status" :class="input">
                            <option value="">Semua</option>
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
                    <Link
                        :href="route('admin.mapel.create', { semester_id: semesterId })"
                        class="rounded-xl bg-indigo-600 px-4 py-2.5 text-center text-sm font-semibold text-white shadow hover:bg-indigo-700 lg:ml-auto"
                    >+ Tambah Mapel</Link>
                </div>

                <div class="mt-5 overflow-x-auto">
                    <table class="w-full min-w-[760px] text-left text-sm">
                        <thead>
                            <tr class="border-b text-xs uppercase tracking-wide text-slate-400">
                                <th class="px-3 py-3">Kode</th>
                                <th class="px-3 py-3">
                                    <button class="font-semibold uppercase tracking-wide hover:text-indigo-600" @click="urut = urut === 'asc' ? 'desc' : 'asc'">
                                        Mata Pelajaran {{ urut === 'asc' ? '↑' : '↓' }}
                                    </button>
                                </th>
                                <th class="px-3 py-3">Kelas</th>
                                <th class="px-3 py-3 text-center">Materi</th>
                                <th class="px-3 py-3 text-center">Tugas</th>
                                <th class="px-3 py-3 text-center">Ujian</th>
                                <th class="px-3 py-3 text-center">Aktif</th>
                                <th class="px-3 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="m in mapel.data" :key="m.id" class="border-b border-slate-100 hover:bg-slate-50" :class="!m.aktif && 'text-slate-400'">
                                <td class="px-3 py-3">
                                    <span class="rounded-lg bg-indigo-50 px-2.5 py-1 font-mono text-xs font-bold text-indigo-700">{{ m.kode }}</span>
                                </td>
                                <td class="px-3 py-3 font-medium" :class="m.aktif && 'text-slate-800'">{{ m.nama }}</td>
                                <td class="px-3 py-3">
                                    <div class="flex flex-wrap items-center gap-1">
                                        <span
                                            v-for="k in m.kelas.slice(0, 3)"
                                            :key="k"
                                            class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-600"
                                        >{{ k }}</span>
                                        <span
                                            v-if="m.kelas.length > 3"
                                            class="rounded-md bg-slate-100 px-2 py-0.5 text-xs text-slate-500"
                                            :title="m.kelas.join(', ')"
                                        >+{{ m.kelas.length - 3 }}</span>
                                    </div>
                                </td>
                                <td class="px-3 py-3 text-center">{{ m.materi }}</td>
                                <td class="px-3 py-3 text-center">{{ m.tugas }}</td>
                                <td class="px-3 py-3 text-center">{{ m.ujian }}</td>
                                <td class="px-3 py-3 text-center">
                                    <button
                                        class="relative inline-block h-6 w-11 rounded-full transition"
                                        :class="m.aktif ? 'bg-emerald-500' : 'bg-slate-300'"
                                        :title="m.aktif ? 'Klik untuk menonaktifkan' : 'Klik untuk mengaktifkan'"
                                        @click="ubahStatus(m)"
                                    >
                                        <span
                                            class="absolute top-0.5 h-5 w-5 rounded-full bg-white shadow transition-all"
                                            :class="m.aktif ? 'left-[22px]' : 'left-0.5'"
                                        ></span>
                                    </button>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3 text-right">
                                    <Link :href="route('admin.mapel.edit', m.id)" class="mr-3 text-xs font-semibold text-indigo-600 hover:underline">Ubah</Link>
                                    <button class="text-xs font-semibold text-rose-600 hover:underline" @click="hapus(m)">Hapus</button>
                                </td>
                            </tr>
                            <tr v-if="!mapel.data.length">
                                <td colspan="8" class="py-14 text-center">
                                    <div class="text-3xl text-slate-300">▧</div>
                                    <p class="mt-2 text-sm font-semibold text-slate-600">Mapel tidak ditemukan</p>
                                    <p class="mt-1 text-xs text-slate-400">Ubah filter, pilih semester lain, atau klik "Tambah Mapel".</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Paginasi -->
                <div class="mt-4 flex flex-col items-center justify-between gap-3 text-xs text-slate-400 sm:flex-row">
                    <span v-if="mapel.total">Menampilkan {{ mapel.from }}-{{ mapel.to }} dari {{ mapel.total }} mapel</span>
                    <span v-else>Tidak ada data</span>

                    <div v-if="mapel.last_page > 1" class="flex flex-wrap items-center gap-1">
                        <template v-for="(l, i) in mapel.links" :key="i">
                            <Link
                                v-if="l.url"
                                :href="l.url"
                                preserve-state
                                class="rounded-lg px-3 py-1.5"
                                :class="l.active ? 'bg-indigo-600 text-white' : 'border hover:bg-slate-50'"
                            >{{ labelHalaman(l.label) }}</Link>
                            <span v-else class="rounded-lg border px-3 py-1.5 opacity-40">{{ labelHalaman(l.label) }}</span>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </GuruLayout>
</template>
