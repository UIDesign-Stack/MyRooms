<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';

const props = defineProps({
    tugas: Object,
    semesterList: Array,
    mapelList: Array,
    kelasList: Array,
    filters: Object,
    ringkas: Object,
});

const statusMeta = {
    draft: { t: 'Draft', cls: 'bg-slate-100 text-slate-500' },
    berjalan: { t: 'Berjalan', cls: 'bg-emerald-50 text-emerald-700' },
    ditutup: { t: 'Ditutup', cls: 'bg-rose-50 text-rose-700' },
};

const semesterId = ref(props.filters.semester_id);
const mapelId = ref(props.filters.mapel_id ?? '');
const kelasId = ref(props.filters.kelas_id ?? '');
const status = ref(props.filters.status ?? '');
const search = ref(props.filters.search ?? '');

function cari() {
    router.get(
        route('admin.tugas.index'),
        {
            semester_id: semesterId.value || undefined,
            mapel_id: mapelId.value || undefined,
            kelas_id: kelasId.value || undefined,
            status: status.value || undefined,
            search: search.value || undefined,
        },
        { preserveState: true, replace: true }
    );
}

let timer;
watch(search, () => {
    clearTimeout(timer);
    timer = setTimeout(cari, 350);
});
watch(semesterId, () => {
    if (mapelId.value) {
        mapelId.value = '';
        return;
    }
    cari();
});
watch([mapelId, kelasId, status], cari);

function hapus(t) {
    if (confirm(`Hapus tugas "${t.judul}"?`)) {
        router.delete(route('admin.tugas.destroy', t.id), { preserveScroll: true });
    }
}

const waktu = (t) =>
    new Date(t).toLocaleString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });

const persen = (t) => (t.total ? Math.round((t.terkumpul / t.total) * 100) : 0);

const labelHalaman = (l) =>
    l.includes('Previous') ? '‹' : l.includes('Next') ? '›' : l;

const input =
    'w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-100';
const label = 'mb-1.5 block text-xs font-semibold text-slate-500';
</script>

<template>
    <Head title="Tugas" />

    <GuruLayout>
        <template #title>Tugas</template>

        <div class="space-y-5">

            <!-- Ringkasan -->
            <div class="grid grid-cols-3 gap-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="text-2xl font-extrabold text-slate-800">{{ ringkas.total }}</div>
                    <div class="text-xs text-slate-500">Total tugas</div>
                </div>
                <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-4">
                    <div class="text-2xl font-extrabold text-emerald-700">{{ ringkas.berjalan }}</div>
                    <div class="text-xs text-emerald-700">Sedang berjalan</div>
                </div>
                <div class="rounded-2xl border border-amber-100 bg-amber-50 p-4">
                    <div class="text-2xl font-extrabold text-amber-700">{{ ringkas.perlu_dinilai }}</div>
                    <div class="text-xs text-amber-700">Perlu dinilai</div>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    <div>
                        <label :class="label">Semester</label>
                        <select v-model="semesterId" :class="input">
                            <option v-for="s in semesterList" :key="s.id" :value="s.id">{{ s.label }}{{ s.aktif ? ' (aktif)' : '' }}</option>
                        </select>
                    </div>
                    <div>
                        <label :class="label">Mapel</label>
                        <select v-model="mapelId" :class="input">
                            <option value="">Semua</option>
                            <option v-for="m in mapelList" :key="m.id" :value="m.id">{{ m.nama }}</option>
                        </select>
                    </div>
                    <div>
                        <label :class="label">Kelas</label>
                        <select v-model="kelasId" :class="input">
                            <option value="">Semua</option>
                            <option v-for="k in kelasList" :key="k.id" :value="k.id">{{ k.nama }}</option>
                        </select>
                    </div>
                    <div>
                        <label :class="label">Status</label>
                        <select v-model="status" :class="input">
                            <option value="">Semua</option>
                            <option value="berjalan">Berjalan</option>
                            <option value="ditutup">Ditutup</option>
                            <option value="draft">Draft</option>
                        </select>
                    </div>
                    <div>
                        <label :class="label">Cari</label>
                        <input v-model="search" type="text" placeholder="Judul tugas..." :class="input" />
                    </div>
                </div>

                <div class="mt-4 flex justify-end">
                    <Link
                        :href="route('admin.tugas.create', { semester_id: semesterId })"
                        class="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow hover:bg-indigo-700"
                    >+ Tambah Tugas</Link>
                </div>

                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[900px] text-left text-sm">
                        <thead>
                            <tr class="border-b text-xs uppercase tracking-wide text-slate-400">
                                <th class="px-3 py-3">Judul Tugas</th>
                                <th class="px-3 py-3">Mapel</th>
                                <th class="px-3 py-3">Kelas</th>
                                <th class="px-3 py-3">Batas Waktu</th>
                                <th class="px-3 py-3">Terkumpul</th>
                                <th class="px-3 py-3 text-center">Dinilai</th>
                                <th class="px-3 py-3">Status</th>
                                <th class="px-3 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="t in tugas.data" :key="t.id" class="border-b border-slate-100 hover:bg-slate-50">
                                <td class="px-3 py-3 font-medium text-slate-800">{{ t.judul }}</td>
                                <td class="px-3 py-3 text-slate-600">{{ t.mapel }}</td>
                                <td class="px-3 py-3">
                                    <div class="flex flex-wrap gap-1">
                                        <span v-for="k in t.kelas" :key="k" class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-600">{{ k }}</span>
                                    </div>
                                </td>
                                <td class="px-3 py-3 text-xs text-slate-500">{{ waktu(t.batas) }}</td>
                                <td class="px-3 py-3">
                                    <div class="flex items-center gap-2">
                                        <div class="h-1.5 w-16 overflow-hidden rounded-full bg-slate-100">
                                            <div class="h-full rounded-full bg-indigo-500" :style="{ width: persen(t) + '%' }"></div>
                                        </div>
                                        <span class="text-xs font-semibold text-slate-600">{{ t.terkumpul }}/{{ t.total }}</span>
                                    </div>
                                </td>
                                <td class="px-3 py-3 text-center">
                                    <span
                                        class="rounded-full px-2.5 py-1 text-[11px] font-semibold"
                                        :class="t.dinilai === t.terkumpul ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'"
                                    >{{ t.dinilai }}/{{ t.terkumpul }}</span>
                                </td>
                                <td class="px-3 py-3">
                                    <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold" :class="statusMeta[t.status].cls">{{ statusMeta[t.status].t }}</span>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3 text-right">
                                    <Link
                                        v-if="t.status !== 'draft'"
                                        :href="route('admin.tugas.nilai', t.id)"
                                        class="mr-3 rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700"
                                    >Nilai</Link>
                                    <Link :href="route('admin.tugas.edit', t.id)" class="mr-3 text-xs font-semibold text-indigo-600 hover:underline">Ubah</Link>
                                    <button class="text-xs font-semibold text-rose-600 hover:underline" @click="hapus(t)">Hapus</button>
                                </td>
                            </tr>
                            <tr v-if="!tugas.data.length">
                                <td colspan="8" class="py-14 text-center">
                                    <div class="text-3xl text-slate-300">▤</div>
                                    <p class="mt-2 text-sm font-semibold text-slate-600">Tugas tidak ditemukan</p>
                                    <p class="mt-1 text-xs text-slate-400">Ubah filter atau klik "Tambah Tugas".</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="mt-4 flex flex-col items-center justify-between gap-3 text-xs text-slate-400 sm:flex-row">
                    <span v-if="tugas.total">Menampilkan {{ tugas.from }}-{{ tugas.to }} dari {{ tugas.total }} tugas</span>
                    <span v-else>Tidak ada data</span>
                    <div v-if="tugas.last_page > 1" class="flex flex-wrap items-center gap-1">
                        <template v-for="(l, i) in tugas.links" :key="i">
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
