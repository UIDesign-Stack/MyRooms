<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';
import UjianTabs from '@/Components/UjianTabs.vue';

const props = defineProps({
    soal: Object,
    mapelList: Array,
    filters: { type: Object, default: () => ({}) },
    ringkas: Object,
});

const mapelId = ref(props.filters.mapel_id ?? '');
const tipe = ref(props.filters.tipe ?? '');
const search = ref(props.filters.search ?? '');

function cari() {
    router.get(
        route('admin.ujian.bank'),
        {
            mapel_id: mapelId.value || undefined,
            tipe: tipe.value || undefined,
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
watch([mapelId, tipe], cari);

function hapus(s) {
    if (confirm('Hapus soal ini dari bank soal? Salinannya di ujian yang sudah dibuat tidak terpengaruh.')) {
        router.delete(route('admin.ujian.soal.destroy', s.id), { preserveScroll: true });
    }
}

// ---------- Impor Excel ----------
const showImpor = ref(false);
const formImpor = useForm({ mapel_id: '', file: null });

function bukaImpor() {
    formImpor.reset();
    formImpor.clearErrors();
    formImpor.mapel_id = mapelId.value || '';
    showImpor.value = true;
}

function kirimImpor() {
    formImpor.post(route('admin.ujian.soal.impor'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            showImpor.value = false;
            formImpor.reset();
        },
    });
}

const labelHalaman = (l) =>
    l.includes('Previous') ? '‹' : l.includes('Next') ? '›' : l;

const input =
    'w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-100';
const label = 'mb-1.5 block text-xs font-semibold text-slate-500';
</script>

<template>
    <Head title="Bank Soal" />

    <GuruLayout>
        <template #title>Ujian</template>

        <UjianTabs aktif="bank" />

        <div class="space-y-5">

            <div class="grid grid-cols-3 gap-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="text-2xl font-extrabold text-slate-800">{{ ringkas.total }}</div>
                    <div class="text-xs text-slate-500">Total soal</div>
                </div>
                <div class="rounded-2xl border border-indigo-100 bg-indigo-50 p-4">
                    <div class="text-2xl font-extrabold text-indigo-700">{{ ringkas.pg }}</div>
                    <div class="text-xs text-indigo-700">Pilihan ganda</div>
                </div>
                <div class="rounded-2xl border border-violet-100 bg-violet-50 p-4">
                    <div class="text-2xl font-extrabold text-violet-700">{{ ringkas.essay }}</div>
                    <div class="text-xs text-violet-700">Essay</div>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex flex-col gap-3 lg:flex-row lg:items-end">
                    <div class="lg:w-64">
                        <label :class="label">Mapel</label>
                        <select v-model="mapelId" :class="input">
                            <option value="">Semua</option>
                            <option v-for="m in mapelList" :key="m.id" :value="m.id">{{ m.label }}</option>
                        </select>
                    </div>
                    <div class="lg:w-44">
                        <label :class="label">Jenis</label>
                        <select v-model="tipe" :class="input">
                            <option value="">Semua</option>
                            <option value="pg">Pilihan ganda</option>
                            <option value="essay">Essay</option>
                        </select>
                    </div>
                    <div class="lg:w-64">
                        <label :class="label">Cari</label>
                        <input v-model="search" type="text" placeholder="Isi pertanyaan..." :class="input" />
                    </div>
                    <div class="flex gap-2 lg:ml-auto">
                        <button class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50" @click="bukaImpor">Impor Excel</button>
                        <Link :href="route('admin.ujian.soal.create')" class="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow hover:bg-indigo-700">+ Tambah Soal</Link>
                    </div>
                </div>

                <div class="mt-5 overflow-x-auto">
                    <table class="w-full min-w-[820px] text-left text-sm">
                        <thead>
                            <tr class="border-b text-xs uppercase tracking-wide text-slate-400">
                                <th class="px-3 py-3">Pertanyaan</th>
                                <th class="px-3 py-3">Mapel</th>
                                <th class="px-3 py-3">Jenis</th>
                                <th class="px-3 py-3">Kunci / Kata Kunci</th>
                                <th class="px-3 py-3 text-center">Poin</th>
                                <th class="px-3 py-3 text-center">Dipakai</th>
                                <th class="px-3 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="s in soal.data" :key="s.id" class="border-b border-slate-100 hover:bg-slate-50">
                                <td class="max-w-xs px-3 py-3 font-medium text-slate-800"><div class="truncate" :title="s.pertanyaan">{{ s.pertanyaan }}</div></td>
                                <td class="px-3 py-3 text-xs text-slate-600">{{ s.mapel }}</td>
                                <td class="px-3 py-3">
                                    <span class="rounded-lg px-2.5 py-1 text-xs font-bold" :class="s.tipe === 'pg' ? 'bg-indigo-50 text-indigo-700' : 'bg-violet-50 text-violet-700'">{{ s.tipe === 'pg' ? 'PG' : 'Essay' }}</span>
                                </td>
                                <td class="px-3 py-3 text-xs text-slate-500">{{ s.info }}</td>
                                <td class="px-3 py-3 text-center text-slate-600">{{ s.bobot }}</td>
                                <td class="px-3 py-3 text-center text-xs text-slate-500">{{ s.dipakai }} ujian</td>
                                <td class="whitespace-nowrap px-3 py-3 text-right">
                                    <Link :href="route('admin.ujian.soal.edit', s.id)" class="mr-3 text-xs font-semibold text-indigo-600 hover:underline">Ubah</Link>
                                    <button class="text-xs font-semibold text-rose-600 hover:underline" @click="hapus(s)">Hapus</button>
                                </td>
                            </tr>
                            <tr v-if="!soal.data.length">
                                <td colspan="7" class="py-14 text-center">
                                    <div class="text-3xl text-slate-300">✎</div>
                                    <p class="mt-2 text-sm font-semibold text-slate-600">Soal tidak ditemukan</p>
                                    <p class="mt-1 text-xs text-slate-400">Ubah filter, klik "Tambah Soal", atau "Impor Excel".</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="mt-4 flex flex-col items-center justify-between gap-3 text-xs text-slate-400 sm:flex-row">
                    <span v-if="soal.total">Menampilkan {{ soal.from }}-{{ soal.to }} dari {{ soal.total }} soal</span>
                    <span v-else>Tidak ada data</span>
                    <div v-if="soal.last_page > 1" class="flex flex-wrap items-center gap-1">
                        <template v-for="(l, i) in soal.links" :key="i">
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

        <!-- Modal impor Excel -->
        <div v-if="showImpor" class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/60 p-4" @click.self="showImpor = false">
            <form class="flex max-h-[90vh] w-full max-w-lg flex-col rounded-2xl bg-white p-6 shadow-2xl" @submit.prevent="kirimImpor">
                <h2 class="text-lg font-bold text-slate-800">Impor Soal dari Excel</h2>
                <p class="mt-0.5 text-xs text-slate-400">Satu file bisa berisi soal pilihan ganda dan essay sekaligus.</p>

                <div class="mt-4 flex items-center justify-between gap-3 rounded-xl border border-indigo-100 bg-indigo-50 p-3">
                    <span class="text-xs text-indigo-800">Belum punya file? Unduh templat berisi contoh dan petunjuk pengisian.</span>
                    <a :href="route('admin.ujian.soal.templat')" class="shrink-0 rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">Unduh templat</a>
                </div>

                <div class="mt-5 min-h-0 flex-1 space-y-4 overflow-y-auto">
                    <div>
                        <label :class="label">Mata pelajaran tujuan <span class="text-rose-500">*</span></label>
                        <select v-model="formImpor.mapel_id" :class="input">
                            <option value="">Pilih mapel</option>
                            <option v-for="m in mapelList" :key="m.id" :value="m.id">{{ m.label }}</option>
                        </select>
                        <p v-if="formImpor.errors.mapel_id" class="mt-1 text-xs text-rose-600">{{ formImpor.errors.mapel_id }}</p>
                    </div>

                    <div>
                        <label :class="label">File Excel <span class="text-rose-500">*</span></label>
                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-dashed px-4 py-3 hover:bg-slate-50" :class="formImpor.errors.file ? 'border-rose-300' : 'border-slate-300'">
                            <span class="text-xl text-slate-400">▣</span>
                            <span class="min-w-0 flex-1 truncate text-sm text-slate-500">
                                {{ formImpor.file?.name || 'Klik untuk memilih file (.xlsx, .xls, atau .csv, maks 5 MB)' }}
                            </span>
                            <input type="file" class="hidden" accept=".xlsx,.xls,.csv" @change="formImpor.file = $event.target.files[0] ?? null" />
                        </label>
                        <p v-if="formImpor.errors.file" class="mt-1 text-xs font-medium text-rose-600">{{ formImpor.errors.file }}</p>
                    </div>

                    <pre v-if="formImpor.errors.baris" class="max-h-48 overflow-y-auto whitespace-pre-wrap rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs leading-relaxed text-rose-700">{{ formImpor.errors.baris }}</pre>
                </div>

                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" class="rounded-xl border px-4 py-2 text-sm text-slate-600 hover:bg-slate-50" @click="showImpor = false">Batal</button>
                    <button type="submit" :disabled="formImpor.processing" class="rounded-xl bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-60">
                        {{ formImpor.processing ? 'Mengimpor...' : 'Impor Soal' }}
                    </button>
                </div>
            </form>
        </div>
    </GuruLayout>
</template>
