<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';

const props = defineProps({
    kelas: Array,
    filters: { type: Object, default: () => ({}) },
    ringkas: Object,
});

const search = ref(props.filters.search ?? '');

let timer;
watch(search, () => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        router.get(
            route('admin.kelas.index'),
            { search: search.value || undefined },
            { preserveState: true, replace: true }
        );
    }, 350);
});

function hapus(k) {
    if (confirm(`Hapus kelas ${k.nama}?`)) {
        router.delete(route('admin.kelas.destroy', k.id), { preserveScroll: true });
    }
}

const input =
    'w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-100';
</script>

<template>
    <Head title="Kelas" />

    <GuruLayout>
        <template #title>Kelas</template>

        <div class="space-y-5">

            <!-- Ringkasan -->
            <div class="grid grid-cols-3 gap-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="text-2xl font-extrabold text-slate-800">{{ ringkas.total }}</div>
                    <div class="text-xs text-slate-500">Total kelas</div>
                </div>
                <div class="rounded-2xl border border-indigo-100 bg-indigo-50 p-4">
                    <div class="text-2xl font-extrabold text-indigo-700">{{ ringkas.siswa_aktif }}</div>
                    <div class="text-xs text-indigo-700">Siswa aktif</div>
                </div>
                <div class="rounded-2xl border border-amber-100 bg-amber-50 p-4">
                    <div class="text-2xl font-extrabold text-amber-700">{{ ringkas.kosong }}</div>
                    <div class="text-xs text-amber-700">Kelas tanpa siswa</div>
                </div>
            </div>

            <!-- Tabel -->
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <input v-model="search" type="text" placeholder="Cari nama kelas..." :class="input" class="sm:max-w-xs" />
                    <Link
                        :href="route('admin.kelas.create')"
                        class="rounded-xl bg-indigo-600 px-4 py-2.5 text-center text-sm font-semibold text-white shadow hover:bg-indigo-700 sm:ml-auto"
                    >+ Tambah Kelas</Link>
                </div>

                <div class="mt-5 overflow-x-auto">
                    <table class="w-full min-w-[560px] text-left text-sm">
                        <thead>
                            <tr class="border-b text-xs uppercase tracking-wide text-slate-400">
                                <th class="px-3 py-3">Kelas</th>
                                <th class="px-3 py-3">Siswa</th>
                                <th class="px-3 py-3">Mapel (semester aktif)</th>
                                <th class="px-3 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="k in kelas" :key="k.id" class="border-b border-slate-100 hover:bg-slate-50">
                                <td class="px-3 py-3">
                                    <span class="rounded-lg bg-indigo-50 px-3 py-1.5 text-sm font-bold text-indigo-700">{{ k.nama }}</span>
                                </td>
                                <td class="px-3 py-3">
                                    <Link
                                        :href="route('admin.siswa.index', { kelas_id: k.id })"
                                        class="font-semibold text-slate-700 hover:text-indigo-600 hover:underline"
                                    >{{ k.siswa_aktif }} aktif</Link>
                                    <span v-if="k.siswa_total !== k.siswa_aktif" class="ml-1 text-xs text-slate-400">
                                        ({{ k.siswa_total }} total)
                                    </span>
                                </td>
                                <td class="px-3 py-3 text-slate-600">{{ k.mapel }} mapel</td>
                                <td class="whitespace-nowrap px-3 py-3 text-right">
                                    <Link :href="route('admin.kelas.edit', k.id)" class="mr-3 text-xs font-semibold text-indigo-600 hover:underline">Ubah</Link>
                                    <button class="text-xs font-semibold text-rose-600 hover:underline" @click="hapus(k)">Hapus</button>
                                </td>
                            </tr>
                            <tr v-if="!kelas.length">
                                <td colspan="4" class="py-14 text-center">
                                    <div class="text-3xl text-slate-300">▤</div>
                                    <p class="mt-2 text-sm font-semibold text-slate-600">Kelas tidak ditemukan</p>
                                    <p class="mt-1 text-xs text-slate-400">Ubah pencarian atau klik "Tambah Kelas".</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <p class="mt-4 text-xs text-slate-400">
                    Kelas yang masih punya siswa, mapel, materi, tugas, ujian, atau absensi tidak bisa dihapus.
                </p>
            </div>
        </div>
    </GuruLayout>
</template>
