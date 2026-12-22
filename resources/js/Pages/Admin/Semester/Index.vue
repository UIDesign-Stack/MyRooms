<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';

defineProps({
    semester: Array,
    ringkas: Object,
});

function aktifkan(s) {
    if (confirm(`Jadikan ${s.label} sebagai semester aktif? Semester aktif sebelumnya akan dinonaktifkan.`)) {
        router.patch(route('admin.semester.aktifkan', s.id), {}, { preserveScroll: true });
    }
}

function hapus(s) {
    if (confirm(`Hapus semester ${s.label}?`)) {
        router.delete(route('admin.semester.destroy', s.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Semester" />

    <GuruLayout>
        <template #title>Semester</template>

        <div class="space-y-5">

            <!-- Ringkasan -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="text-2xl font-extrabold text-slate-800">{{ ringkas.total }}</div>
                    <div class="text-xs text-slate-500">Total semester</div>
                </div>
                <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-4">
                    <div class="text-lg font-extrabold text-emerald-700">{{ ringkas.aktif ?? 'Belum ada' }}</div>
                    <div class="text-xs text-emerald-700">Semester aktif</div>
                </div>
                <div class="rounded-2xl border border-indigo-100 bg-indigo-50 p-4">
                    <div class="text-2xl font-extrabold text-indigo-700">{{ ringkas.mapel_aktif }}</div>
                    <div class="text-xs text-indigo-700">Mapel di semester aktif</div>
                </div>
            </div>

            <!-- Tabel -->
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-slate-400">Hanya satu semester yang bisa aktif pada satu waktu.</p>
                    <Link
                        :href="route('admin.semester.create')"
                        class="rounded-xl bg-indigo-600 px-4 py-2.5 text-center text-sm font-semibold text-white shadow hover:bg-indigo-700"
                    >+ Tambah Semester</Link>
                </div>

                <div class="mt-5 overflow-x-auto">
                    <table class="w-full min-w-[560px] text-left text-sm">
                        <thead>
                            <tr class="border-b text-xs uppercase tracking-wide text-slate-400">
                                <th class="px-3 py-3">Tahun Ajaran</th>
                                <th class="px-3 py-3">Semester</th>
                                <th class="px-3 py-3">Status</th>
                                <th class="px-3 py-3 text-center">Mapel</th>
                                <th class="px-3 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="s in semester" :key="s.id" class="border-b border-slate-100 hover:bg-slate-50">
                                <td class="px-3 py-3 font-semibold text-slate-800">{{ s.tahun_ajaran }}</td>
                                <td class="px-3 py-3">
                                    <span
                                        class="rounded-lg px-2.5 py-1 text-xs font-bold"
                                        :class="s.jenis === 'ganjil' ? 'bg-sky-50 text-sky-700' : 'bg-violet-50 text-violet-700'"
                                    >{{ s.jenis === 'ganjil' ? 'Ganjil' : 'Genap' }}</span>
                                </td>
                                <td class="px-3 py-3">
                                    <span
                                        class="rounded-full px-2.5 py-1 text-[11px] font-semibold"
                                        :class="s.aktif ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'"
                                    >{{ s.aktif ? 'Aktif' : 'Tidak aktif' }}</span>
                                </td>
                                <td class="px-3 py-3 text-center text-slate-600">{{ s.mapel }}</td>
                                <td class="whitespace-nowrap px-3 py-3 text-right">
                                    <button
                                        v-if="!s.aktif"
                                        class="mr-3 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700"
                                        @click="aktifkan(s)"
                                    >Jadikan aktif</button>
                                    <Link :href="route('admin.semester.edit', s.id)" class="mr-3 text-xs font-semibold text-indigo-600 hover:underline">Ubah</Link>
                                    <button
                                        class="text-xs font-semibold text-rose-600 hover:underline disabled:cursor-not-allowed disabled:text-slate-300 disabled:no-underline"
                                        :disabled="s.aktif"
                                        :title="s.aktif ? 'Semester aktif tidak bisa dihapus' : ''"
                                        @click="hapus(s)"
                                    >Hapus</button>
                                </td>
                            </tr>
                            <tr v-if="!semester.length">
                                <td colspan="5" class="py-14 text-center">
                                    <div class="text-3xl text-slate-300">◷</div>
                                    <p class="mt-2 text-sm font-semibold text-slate-600">Belum ada semester</p>
                                    <p class="mt-1 text-xs text-slate-400">Klik "Tambah Semester" untuk memulai.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <p class="mt-4 text-xs text-slate-400">
                    Semester yang masih punya mapel tidak bisa dihapus.
                </p>
            </div>
        </div>
    </GuruLayout>
</template>
