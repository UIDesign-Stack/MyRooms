<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';
import UjianTabs from '@/Components/UjianTabs.vue';

const props = defineProps({
    ujian: Object,
    semesterList: Array,
    mapelList: Array,
    kelasList: Array,
    filters: Object,
    ringkas: Object,
});

const statusMeta = {
    draft: { t: 'Draft', cls: 'bg-slate-100 text-slate-500' },
    terjadwal: { t: 'Terjadwal', cls: 'bg-sky-50 text-sky-700' },
    berlangsung: { t: 'Berlangsung', cls: 'bg-emerald-50 text-emerald-700' },
    selesai: { t: 'Selesai', cls: 'bg-indigo-50 text-indigo-700' },
};

const jenisMeta = {
    harian: { t: 'Harian', cls: 'bg-slate-100 text-slate-600' },
    tengah_semester: { t: 'Tengah Semester', cls: 'bg-violet-50 text-violet-700' },
    akhir_semester: { t: 'Akhir Semester', cls: 'bg-rose-50 text-rose-700' },
};

const semesterId = ref(props.filters.semester_id);
const mapelId = ref(props.filters.mapel_id ?? '');
const kelasId = ref(props.filters.kelas_id ?? '');
const status = ref(props.filters.status ?? '');
const search = ref(props.filters.search ?? '');

function cari() {
    router.get(
        route('admin.ujian.index'),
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

function hapus(u) {
    if (confirm(`Hapus ujian "${u.judul}"? Soal di dalamnya ikut terhapus.`)) {
        router.delete(route('admin.ujian.destroy', u.id), { preserveScroll: true });
    }
}

const waktu = (t) =>
    new Date(t).toLocaleString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });

const labelHalaman = (l) =>
    l.includes('Previous') ? '‹' : l.includes('Next') ? '›' : l;

const input =
    'w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-100';
const label = 'mb-1.5 block text-xs font-semibold text-slate-500';
</script>

<template>
    <Head title="Ujian" />

    <GuruLayout>
        <template #title>Ujian</template>

        <UjianTabs aktif="daftar" />

        <div class="space-y-5">

            <!-- Ringkasan -->
            <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="text-2xl font-extrabold text-slate-800">{{ ringkas.total }}</div>
                    <div class="text-xs text-slate-500">Total ujian</div>
                </div>
                <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-4">
                    <div class="text-2xl font-extrabold text-emerald-700">{{ ringkas.berlangsung }}</div>
                    <div class="text-xs text-emerald-700">Sedang berlangsung</div>
                </div>
                <div class="rounded-2xl border border-sky-100 bg-sky-50 p-4">
                    <div class="text-2xl font-extrabold text-sky-700">{{ ringkas.terjadwal }}</div>
                    <div class="text-xs text-sky-700">Terjadwal</div>
                </div>
                <div class="rounded-2xl border border-amber-100 bg-amber-50 p-4">
                    <div class="text-2xl font-extrabold text-amber-700">{{ ringkas.essay }}</div>
                    <div class="text-xs text-amber-700">Essay perlu dikoreksi</div>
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
                            <option v-for="(m, k) in statusMeta" :key="k" :value="k">{{ m.t }}</option>
                        </select>
                    </div>
                    <div>
                        <label :class="label">Cari</label>
                        <input v-model="search" type="text" placeholder="Judul ujian..." :class="input" />
                    </div>
                </div>

                <div class="mt-4 flex justify-end">
                    <Link
                        :href="route('admin.ujian.create', { semester_id: semesterId })"
                        class="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow hover:bg-indigo-700"
                    >+ Buat Ujian</Link>
                </div>

                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[960px] text-left text-sm">
                        <thead>
                            <tr class="border-b text-xs uppercase tracking-wide text-slate-400">
                                <th class="px-3 py-3">Judul Ujian</th>
                                <th class="px-3 py-3">Mapel</th>
                                <th class="px-3 py-3">Kelas</th>
                                <th class="px-3 py-3">Jadwal</th>
                                <th class="px-3 py-3 text-center">Durasi</th>
                                <th class="px-3 py-3 text-center">Soal</th>
                                <th class="px-3 py-3">Peserta</th>
                                <th class="px-3 py-3">Status</th>
                                <th class="px-3 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="u in ujian.data" :key="u.id" class="border-b border-slate-100 hover:bg-slate-50">
                                <td class="px-3 py-3">
                                    <div class="font-medium text-slate-800">{{ u.judul }}</div>
                                    <span class="mt-1 inline-block rounded-md px-2 py-0.5 text-[10px] font-semibold" :class="jenisMeta[u.jenis].cls">{{ jenisMeta[u.jenis].t }}</span>
                                </td>
                                <td class="px-3 py-3 text-slate-600">{{ u.mapel }}</td>
                                <td class="px-3 py-3">
                                    <div class="flex flex-wrap gap-1">
                                        <span v-for="k in u.kelas" :key="k" class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-600">{{ k }}</span>
                                    </div>
                                </td>
                                <td class="px-3 py-3 text-xs text-slate-500">{{ waktu(u.mulai) }}</td>
                                <td class="px-3 py-3 text-center text-slate-600">{{ u.durasi }}m</td>
                                <td class="px-3 py-3 text-center">
                                    <span class="rounded-md bg-indigo-50 px-2 py-0.5 text-xs font-semibold text-indigo-700">{{ u.pg }} PG</span>
                                    <span v-if="u.essay" class="ml-1 rounded-md bg-violet-50 px-2 py-0.5 text-xs font-semibold text-violet-700">{{ u.essay }} Essay</span>
                                </td>
                                <td class="px-3 py-3 text-xs font-semibold text-slate-600">{{ u.selesai }}/{{ u.total }}</td>
                                <td class="px-3 py-3">
                                    <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold" :class="statusMeta[u.status].cls">{{ statusMeta[u.status].t }}</span>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3 text-right">
                                    <Link
                                        v-if="u.status === 'berlangsung' || u.status === 'selesai'"
                                        :href="route('admin.ujian.hasil', u.id)"
                                        class="mr-3 rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700"
                                    >Hasil</Link>
                                    <Link
                                        v-if="u.essay_menunggu > 0"
                                        :href="route('admin.ujian.koreksi', u.id)"
                                        class="mr-3 rounded-lg bg-amber-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-600"
                                    >Koreksi</Link>
                                    <Link :href="route('admin.ujian.edit', u.id)" class="mr-3 text-xs font-semibold text-indigo-600 hover:underline">Ubah</Link>
                                    <button class="text-xs font-semibold text-rose-600 hover:underline" @click="hapus(u)">Hapus</button>
                                </td>
                            </tr>
                            <tr v-if="!ujian.data.length">
                                <td colspan="9" class="py-14 text-center">
                                    <div class="text-3xl text-slate-300">✎</div>
                                    <p class="mt-2 text-sm font-semibold text-slate-600">Ujian tidak ditemukan</p>
                                    <p class="mt-1 text-xs text-slate-400">Ubah filter atau klik "Buat Ujian".</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="mt-4 flex flex-col items-center justify-between gap-3 text-xs text-slate-400 sm:flex-row">
                    <span v-if="ujian.total">Menampilkan {{ ujian.from }}-{{ ujian.to }} dari {{ ujian.total }} ujian</span>
                    <span v-else>Tidak ada data</span>
                    <div v-if="ujian.last_page > 1" class="flex flex-wrap items-center gap-1">
                        <template v-for="(l, i) in ujian.links" :key="i">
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
