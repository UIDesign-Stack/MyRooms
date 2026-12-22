<script setup>
import { ref, reactive, computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';

const props = defineProps({
    tugas: Object,
    baris: Array,
});

// Nilai dan catatan yang sedang diisi, per siswa
const isian = reactive({});
props.baris.forEach((s) => {
    isian[s.id] = { nilai: s.nilai, catatan: s.catatan };
});

const filter = ref('semua');
const submitted = ref(false);
const lihatJawaban = ref(null);
const form = useForm({});

const statusMeta = {
    tepat: { t: 'Terkumpul', cls: 'bg-emerald-50 text-emerald-700' },
    terlambat: { t: 'Terlambat', cls: 'bg-amber-50 text-amber-700' },
    manual: { t: 'Dinilai manual', cls: 'bg-sky-50 text-sky-700' },
    belum: { t: 'Belum', cls: 'bg-slate-100 text-slate-500' },
};

const filters = [
    { k: 'semua', t: 'Semua' },
    { k: 'perlu', t: 'Perlu dinilai' },
    { k: 'terlambat', t: 'Terlambat' },
    { k: 'belum', t: 'Belum kumpul' },
    { k: 'belum_tuntas', t: 'Belum tuntas' },
];

const kosong = (v) => v === '' || v === null || v === undefined;

// Nilai disetarakan ke skala 0-100 dan dibulatkan, lalu dibandingkan dengan KKM kelas siswa
const skala = (s) => Math.round((Number(isian[s.id].nilai) / props.tugas.nilai_maks) * 100);
const belumTuntas = (s) => !kosong(isian[s.id].nilai) && s.kkm !== null && skala(s) < s.kkm;
const tuntas = (s) => !kosong(isian[s.id].nilai) && s.kkm !== null && skala(s) >= s.kkm;

const tampil = computed(() =>
    props.baris.filter((s) => {
        if (filter.value === 'semua') return true;
        if (filter.value === 'perlu') return s.status !== 'belum' && kosong(isian[s.id].nilai);
        if (filter.value === 'belum_tuntas') return belumTuntas(s);
        return s.status === filter.value;
    })
);

const ringkas = computed(() => {
    const bernilai = props.baris.filter((s) => !kosong(isian[s.id].nilai));
    const kumpul = props.baris.filter((s) => s.status !== 'belum');
    const dapatDinilai = props.baris.filter((s) => s.status !== 'belum' || !kosong(isian[s.id].nilai));
    const rata = bernilai.length
        ? Math.round((bernilai.reduce((a, s) => a + Number(isian[s.id].nilai), 0) / bernilai.length) * 10) / 10
        : 0;

    return {
        total: props.baris.length,
        kumpul: kumpul.length,
        belum: props.baris.length - kumpul.length,
        dinilai: bernilai.length,
        dapatDinilai: dapatDinilai.length,
        rata,
        belumTuntas: props.baris.filter(belumTuntas).length,
        tanpaKkm: props.baris.filter((s) => s.kkm === null).length,
    };
});

const salah = (s) => {
    const v = isian[s.id].nilai;
    return !kosong(v) && (Number(v) < 0 || Number(v) > props.tugas.nilai_maks);
};

const adaSalah = computed(() => props.baris.some(salah));
const pesanServer = computed(() => Object.values(form.errors)[0] ?? null);

function simpan() {
    submitted.value = true;
    if (adaSalah.value) return;

    form
        .transform(() => ({
            // Siswa yang belum mengumpulkan hanya ikut kalau guru mengisi nilainya
            nilai: props.baris
                .filter((s) => s.status !== 'belum' || !kosong(isian[s.id].nilai))
                .map((s) => ({
                    siswa_id: s.id,
                    nilai: kosong(isian[s.id].nilai) ? null : Number(isian[s.id].nilai),
                    catatan: isian[s.id].catatan || null,
                })),
        }))
        .post(route('admin.tugas.nilai.simpan', props.tugas.id), { preserveScroll: true });
}

const waktu = (t) =>
    t ? new Date(t).toLocaleString('id-ID', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }) : '-';

const batas = computed(() =>
    new Date(props.tugas.batas).toLocaleString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' })
);

const initials = (n) => n.split(' ').map((w) => w[0]).slice(0, 2).join('').toUpperCase();
</script>

<template>
    <Head :title="`Nilai: ${tugas.judul}`" />

    <GuruLayout>
        <template #title>Penilaian Tugas</template>

        <div class="space-y-5">

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex items-center gap-2 text-xs text-slate-400">
                    <Link :href="route('admin.tugas.index')" class="hover:text-indigo-600">Tugas</Link>
                    <span>/</span>
                    <span class="font-medium text-slate-600">Penilaian</span>
                </div>
                <h2 class="mt-3 text-xl font-bold text-slate-800">{{ tugas.judul }}</h2>
                <p class="mt-1 text-sm text-slate-500">
                    {{ tugas.mapel }} · Kelas {{ tugas.kelas }} · Batas {{ batas }} · Nilai maksimal {{ tugas.nilai_maks }}
                </p>
            </section>

            <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="text-2xl font-extrabold text-slate-800">{{ ringkas.kumpul }}/{{ ringkas.total }}</div>
                    <div class="text-xs text-slate-500">Sudah mengumpulkan</div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="text-2xl font-extrabold text-slate-400">{{ ringkas.belum }}</div>
                    <div class="text-xs text-slate-500">Belum mengumpulkan</div>
                </div>
                <div class="rounded-2xl border border-indigo-100 bg-indigo-50 p-4">
                    <div class="text-2xl font-extrabold text-indigo-700">{{ ringkas.dinilai }}/{{ ringkas.dapatDinilai }}</div>
                    <div class="text-xs text-indigo-700">Sudah dinilai</div>
                </div>
                <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-4">
                    <div class="text-2xl font-extrabold text-emerald-700">{{ ringkas.rata }}</div>
                    <div class="text-xs text-emerald-700">Rata-rata nilai</div>
                </div>
                <div class="col-span-2 rounded-2xl border border-rose-100 bg-rose-50 p-4 lg:col-span-1">
                    <div class="text-2xl font-extrabold text-rose-700">{{ ringkas.belumTuntas }}</div>
                    <div class="text-xs text-rose-700">Belum tuntas (di bawah KKM)</div>
                </div>
            </div>

            <p v-if="ringkas.tanpaKkm > 0" class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800">
                {{ ringkas.tanpaKkm }} siswa berasal dari kelas yang namanya tidak diawali X, XI, atau XII, jadi KKM-nya tidak berlaku.
                Cek nama kelas di menu Kelas.
            </p>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="f in filters"
                        :key="f.k"
                        class="rounded-xl border px-3.5 py-2 text-xs font-semibold transition"
                        :class="filter === f.k ? 'border-indigo-500 bg-indigo-50 text-indigo-700' : 'border-slate-200 text-slate-500 hover:bg-slate-50'"
                        @click="filter = f.k"
                    >{{ f.t }}</button>
                </div>

                <p class="mt-3 text-[11px] text-slate-400">
                    Siswa yang mengumpulkan di luar aplikasi (misalnya di kertas) tetap bisa dinilai: cukup isi nilainya.
                    Nilai dibandingkan dengan KKM setelah disetarakan ke skala 0-100.
                </p>

                <p v-if="submitted && adaSalah" class="mt-4 rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700">
                    Ada nilai di luar rentang 0 sampai {{ tugas.nilai_maks }}. Perbaiki dulu sebelum menyimpan.
                </p>
                <p v-if="pesanServer" class="mt-4 rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700">{{ pesanServer }}</p>

                <div class="mt-5 overflow-x-auto">
                    <table class="w-full min-w-[960px] text-left text-sm">
                        <thead>
                            <tr class="border-b text-xs uppercase tracking-wide text-slate-400">
                                <th class="px-3 py-3">Siswa</th>
                                <th class="px-3 py-3">Status</th>
                                <th class="px-3 py-3">Dikumpulkan</th>
                                <th class="px-3 py-3">Jawaban</th>
                                <th class="w-36 px-3 py-3">Nilai</th>
                                <th class="px-3 py-3">Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="s in tampil" :key="s.id" class="border-b border-slate-100 hover:bg-slate-50">
                                <td class="px-3 py-2.5">
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-100 text-xs font-bold text-indigo-700">{{ initials(s.nama) }}</div>
                                        <div>
                                            <div class="font-medium text-slate-800">{{ s.nama }}</div>
                                            <div class="text-xs text-slate-400"><span class="font-mono">{{ s.nis }}</span> · {{ s.kelas }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-2.5">
                                    <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold" :class="statusMeta[s.status].cls">{{ statusMeta[s.status].t }}</span>
                                </td>
                                <td class="px-3 py-2.5 text-xs text-slate-500">{{ waktu(s.waktu) }}</td>
                                <td class="px-3 py-2.5">
                                    <div class="flex flex-col items-start gap-1">
                                        <a v-if="s.file_url" :href="s.file_url" target="_blank" rel="noopener" class="max-w-[200px] truncate text-xs font-semibold text-indigo-600 hover:underline">▣ {{ s.file_nama }}</a>
                                        <button v-if="s.jawaban_teks" class="text-xs font-semibold text-indigo-600 hover:underline" @click="lihatJawaban = s">✎ Lihat jawaban teks</button>
                                        <span v-if="s.status === 'belum'" class="text-[11px] italic text-slate-400">Isi nilai bila dikumpulkan di luar aplikasi</span>
                                        <span v-else-if="!s.file_url && !s.jawaban_teks" class="text-slate-300">-</span>
                                    </div>
                                </td>
                                <td class="px-3 py-2.5">
                                    <input
                                        v-model="isian[s.id].nilai"
                                        type="number"
                                        min="0"
                                        :max="tugas.nilai_maks"
                                        step="0.5"
                                        :placeholder="`0-${tugas.nilai_maks}`"
                                        class="w-24 rounded-xl border px-3 py-2 text-sm focus:outline-none focus:ring-2"
                                        :class="submitted && salah(s)
                                            ? 'border-rose-300 focus:border-rose-400 focus:ring-rose-100'
                                            : 'border-slate-200 focus:border-indigo-400 focus:ring-indigo-100'"
                                    />
                                    <div v-if="belumTuntas(s)" class="mt-1 text-[11px] font-semibold text-rose-600">Belum tuntas · KKM {{ s.kkm }}</div>
                                    <div v-else-if="tuntas(s)" class="mt-1 text-[11px] font-semibold text-emerald-600">Tuntas</div>
                                </td>
                                <td class="px-3 py-2.5">
                                    <input
                                        v-model="isian[s.id].catatan"
                                        type="text"
                                        maxlength="255"
                                        placeholder="Catatan (opsional)"
                                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                                    />
                                </td>
                            </tr>
                            <tr v-if="!tampil.length">
                                <td colspan="6" class="py-14 text-center">
                                    <div class="text-3xl text-slate-300">✓</div>
                                    <p class="mt-2 text-sm font-semibold text-slate-600">Tidak ada siswa pada filter ini</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <Link :href="route('admin.tugas.index')" class="rounded-xl border border-slate-200 px-5 py-2.5 text-center text-sm font-semibold text-slate-600 hover:bg-slate-50">Kembali</Link>
                <button
                    :disabled="form.processing || !baris.length"
                    class="rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white shadow hover:bg-indigo-700 disabled:opacity-60"
                    @click="simpan"
                >Simpan Nilai</button>
            </div>
        </div>

        <!-- Jawaban teks -->
        <div v-if="lihatJawaban" class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/60 p-4" @click.self="lihatJawaban = null">
            <div class="flex max-h-[85vh] w-full max-w-lg flex-col rounded-2xl bg-white p-6 shadow-2xl">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-bold text-slate-800">Jawaban {{ lihatJawaban.nama }}</h2>
                        <p class="text-xs text-slate-400">{{ tugas.judul }} · dikumpulkan {{ waktu(lihatJawaban.waktu) }}</p>
                    </div>
                    <button class="text-2xl leading-none text-slate-400 hover:text-slate-600" @click="lihatJawaban = null">×</button>
                </div>
                <div class="mt-4 flex-1 overflow-y-auto whitespace-pre-wrap rounded-xl bg-slate-50 p-4 text-sm leading-relaxed text-slate-700">{{ lihatJawaban.jawaban_teks }}</div>
                <div class="mt-5 flex justify-end">
                    <button class="rounded-xl border px-4 py-2 text-sm text-slate-600 hover:bg-slate-50" @click="lihatJawaban = null">Tutup</button>
                </div>
            </div>
        </div>
    </GuruLayout>
</template>
