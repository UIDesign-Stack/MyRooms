<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';

const props = defineProps({
    materi: Object,
    semesterList: Array,
    mapelList: Array,
    kelasList: Array,
    filters: Object,
    ringkas: Object,
});

const tipeMeta = {
    pdf: { t: 'PDF', cls: 'bg-rose-50 text-rose-700' },
    word: { t: 'Word', cls: 'bg-sky-50 text-sky-700' },
    link: { t: 'Link', cls: 'bg-violet-50 text-violet-700' },
    teks: { t: 'Teks', cls: 'bg-emerald-50 text-emerald-700' },
};

const semesterId = ref(props.filters.semester_id);
const mapelId = ref(props.filters.mapel_id ?? '');
const kelasId = ref(props.filters.kelas_id ?? '');
const jenis = ref(props.filters.jenis ?? '');
const search = ref(props.filters.search ?? '');
const lihat = ref(null);

function cari() {
    router.get(
        route('admin.materi.index'),
        {
            semester_id: semesterId.value || undefined,
            mapel_id: mapelId.value || undefined,
            kelas_id: kelasId.value || undefined,
            jenis: jenis.value || undefined,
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
// Ganti semester: pilihan mapel direset dulu, lalu pencarian berjalan lewat watcher mapel
watch(semesterId, () => {
    if (mapelId.value) {
        mapelId.value = '';
        return;
    }
    cari();
});
watch([mapelId, kelasId, jenis], cari);

function ubahTerbit(m) {
    router.patch(route('admin.materi.terbit', m.id), {}, { preserveScroll: true });
}

function hapus(m) {
    if (confirm(`Hapus materi "${m.judul}"? File yang terunggah juga ikut terhapus.`)) {
        router.delete(route('admin.materi.destroy', m.id), { preserveScroll: true });
    }
}

const tgl = (t) =>
    new Date(t + 'T00:00:00').toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });

const ukuran = (b) => (!b ? '' : b > 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.ceil(b / 1024) + ' KB');

const labelHalaman = (l) =>
    l.includes('Previous') ? '‹' : l.includes('Next') ? '›' : l;

const input =
    'w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-100';
const label = 'mb-1.5 block text-xs font-semibold text-slate-500';
</script>

<template>
    <Head title="Materi" />

    <GuruLayout>
        <template #title>Materi</template>

        <div class="space-y-5">

            <!-- Ringkasan -->
            <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="text-2xl font-extrabold text-slate-800">{{ ringkas.total }}</div>
                    <div class="text-xs text-slate-500">Total materi</div>
                </div>
                <div class="rounded-2xl border border-rose-100 bg-rose-50 p-4">
                    <div class="text-2xl font-extrabold text-rose-700">{{ ringkas.file }}</div>
                    <div class="text-xs text-rose-700">File (PDF/Word)</div>
                </div>
                <div class="rounded-2xl border border-violet-100 bg-violet-50 p-4">
                    <div class="text-2xl font-extrabold text-violet-700">{{ ringkas.link }}</div>
                    <div class="text-xs text-violet-700">Link</div>
                </div>
                <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-4">
                    <div class="text-2xl font-extrabold text-emerald-700">{{ ringkas.teks }}</div>
                    <div class="text-xs text-emerald-700">Ditulis di web</div>
                </div>
            </div>

            <!-- Tabel -->
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    <div>
                        <label :class="label">Semester</label>
                        <select v-model="semesterId" :class="input">
                            <option v-for="s in semesterList" :key="s.id" :value="s.id">
                                {{ s.label }}{{ s.aktif ? ' (aktif)' : '' }}
                            </option>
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
                        <label :class="label">Jenis</label>
                        <select v-model="jenis" :class="input">
                            <option value="">Semua</option>
                            <option value="pdf">PDF</option>
                            <option value="word">Word</option>
                            <option value="link">Link</option>
                            <option value="teks">Teks</option>
                        </select>
                    </div>
                    <div>
                        <label :class="label">Cari</label>
                        <input v-model="search" type="text" placeholder="Judul materi..." :class="input" />
                    </div>
                </div>

                <div class="mt-4 flex justify-end">
                    <Link
                        :href="route('admin.materi.create', { semester_id: semesterId })"
                        class="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow hover:bg-indigo-700"
                    >+ Tambah Materi</Link>
                </div>

                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[820px] text-left text-sm">
                        <thead>
                            <tr class="border-b text-xs uppercase tracking-wide text-slate-400">
                                <th class="px-3 py-3">Judul</th>
                                <th class="px-3 py-3">Mapel</th>
                                <th class="px-3 py-3">Kelas</th>
                                <th class="px-3 py-3">Jenis</th>
                                <th class="px-3 py-3">Tanggal</th>
                                <th class="px-3 py-3 text-center">Terbit</th>
                                <th class="px-3 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="m in materi.data" :key="m.id" class="border-b border-slate-100 hover:bg-slate-50">
                                <td class="px-3 py-3 font-medium text-slate-800">{{ m.judul }}</td>
                                <td class="px-3 py-3 text-slate-600">{{ m.mapel }}</td>
                                <td class="px-3 py-3">
                                    <div class="flex flex-wrap gap-1">
                                        <span v-for="k in m.kelas" :key="k" class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-600">{{ k }}</span>
                                    </div>
                                </td>
                                <td class="px-3 py-3">
                                    <span class="rounded-lg px-2.5 py-1 text-xs font-bold" :class="tipeMeta[m.tipe].cls">{{ tipeMeta[m.tipe].t }}</span>
                                </td>
                                <td class="px-3 py-3 text-xs text-slate-500">{{ tgl(m.tanggal) }}</td>
                                <td class="px-3 py-3 text-center">
                                    <button
                                        class="relative inline-block h-6 w-11 rounded-full transition"
                                        :class="m.diterbitkan ? 'bg-emerald-500' : 'bg-slate-300'"
                                        :title="m.diterbitkan ? 'Terbit, klik untuk jadikan draft' : 'Draft, klik untuk terbitkan'"
                                        @click="ubahTerbit(m)"
                                    >
                                        <span
                                            class="absolute top-0.5 h-5 w-5 rounded-full bg-white shadow transition-all"
                                            :class="m.diterbitkan ? 'left-[22px]' : 'left-0.5'"
                                        ></span>
                                    </button>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3 text-right">
                                    <button class="mr-3 text-xs font-semibold text-slate-600 hover:underline" @click="lihat = m">Lihat</button>
                                    <Link :href="route('admin.materi.edit', m.id)" class="mr-3 text-xs font-semibold text-indigo-600 hover:underline">Ubah</Link>
                                    <button class="text-xs font-semibold text-rose-600 hover:underline" @click="hapus(m)">Hapus</button>
                                </td>
                            </tr>
                            <tr v-if="!materi.data.length">
                                <td colspan="7" class="py-14 text-center">
                                    <div class="text-3xl text-slate-300">▣</div>
                                    <p class="mt-2 text-sm font-semibold text-slate-600">Materi tidak ditemukan</p>
                                    <p class="mt-1 text-xs text-slate-400">Ubah filter atau klik "Tambah Materi".</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Paginasi -->
                <div class="mt-4 flex flex-col items-center justify-between gap-3 text-xs text-slate-400 sm:flex-row">
                    <span v-if="materi.total">Menampilkan {{ materi.from }}-{{ materi.to }} dari {{ materi.total }} materi</span>
                    <span v-else>Tidak ada data</span>

                    <div v-if="materi.last_page > 1" class="flex flex-wrap items-center gap-1">
                        <template v-for="(l, i) in materi.links" :key="i">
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

        <!-- Pratinjau materi -->
        <div v-if="lihat" class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/60 p-4" @click.self="lihat = null">
            <div class="flex max-h-[92vh] w-full max-w-3xl flex-col rounded-2xl bg-white p-6 shadow-2xl">
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <span class="rounded-lg px-2.5 py-1 text-xs font-bold" :class="tipeMeta[lihat.tipe].cls">{{ tipeMeta[lihat.tipe].t }}</span>
                        <h2 class="mt-2 text-lg font-bold text-slate-800">{{ lihat.judul }}</h2>
                        <p class="text-xs text-slate-400">{{ lihat.mapel }} · {{ lihat.kelas.join(', ') }} · {{ tgl(lihat.tanggal) }}</p>
                        <p v-if="lihat.deskripsi" class="mt-2 text-sm text-slate-600">{{ lihat.deskripsi }}</p>
                    </div>
                    <button class="text-2xl leading-none text-slate-400 hover:text-slate-600" @click="lihat = null">×</button>
                </div>

                <div class="mt-5 min-h-0 flex-1 overflow-y-auto">
                    <!-- File: PDF langsung, Word lewat hasil konversi -->
                    <div v-if="lihat.tipe === 'pdf' || lihat.tipe === 'word'">
                        <iframe
                            v-if="lihat.pdf_url"
                            :src="lihat.pdf_url"
                            class="h-[60vh] w-full rounded-xl border border-slate-200"
                            title="Pratinjau dokumen"
                        ></iframe>
                        <p v-else class="rounded-xl border border-amber-100 bg-amber-50 p-4 text-sm text-amber-700">
                            Pratinjau belum tersedia karena file Word ini belum berhasil dikonversi ke PDF. File tetap bisa diunduh.
                        </p>
                        <div class="mt-3 flex items-center justify-between gap-3 rounded-xl bg-slate-50 p-3">
                            <span class="min-w-0 truncate text-sm text-slate-600">{{ lihat.file_nama }} <span class="text-xs text-slate-400">({{ ukuran(lihat.file_ukuran) }})</span></span>
                            <a :href="lihat.file_url" download class="shrink-0 rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">Unduh</a>
                        </div>
                    </div>

                    <!-- Link: hanya tautan -->
                    <div v-else-if="lihat.tipe === 'link'" class="rounded-xl border border-violet-100 bg-violet-50 p-4">
                        <div class="text-xs font-semibold text-violet-700">Tautan materi</div>
                        <a :href="lihat.url" target="_blank" rel="noopener noreferrer" class="mt-1 block break-all text-sm text-violet-700 underline">{{ lihat.url }}</a>
                    </div>

                    <!-- Teks -->
                    <div v-else class="whitespace-pre-wrap rounded-xl border border-slate-200 p-4 text-sm leading-relaxed text-slate-700">{{ lihat.isi }}</div>
                </div>

                <div class="mt-5 flex justify-end">
                    <button class="rounded-xl border px-4 py-2 text-sm text-slate-600 hover:bg-slate-50" @click="lihat = null">Tutup</button>
                </div>
            </div>
        </div>
    </GuruLayout>
</template>
