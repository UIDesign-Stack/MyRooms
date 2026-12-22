<script setup>
import { ref, reactive, computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';

const props = defineProps({
    ujian: Object,
    baris: Array,
    ringkas: Object,
});

const statusMeta = {
    selesai: { t: 'Selesai', cls: 'bg-emerald-50 text-emerald-700' },
    susulan: { t: 'Nilai susulan', cls: 'bg-sky-50 text-sky-700' },
    mengerjakan: { t: 'Mengerjakan', cls: 'bg-sky-50 text-sky-700' },
    belum: { t: 'Belum mulai', cls: 'bg-slate-100 text-slate-500' },
};

const jenisLabel = {
    harian: 'Ujian Harian',
    tengah_semester: 'Tengah Semester',
    akhir_semester: 'Akhir Semester',
};

const filter = ref('semua');
const lihatLog = ref(null);
const submitted = ref(false);
const form = useForm({});

const filters = [
    { k: 'semua', t: 'Semua' },
    { k: 'selesai', t: 'Selesai' },
    { k: 'mengerjakan', t: 'Mengerjakan' },
    { k: 'belum', t: 'Belum mulai' },
    { k: 'belum_tuntas', t: 'Belum tuntas' },
    { k: 'pelanggaran', t: 'Ada pelanggaran' },
];

const kosong = (v) => v === '' || v === null || v === undefined;

// Nilai susulan: hanya setelah ujian selesai, untuk siswa yang tidak ikut atau sudah punya nilai susulan
const susulan = reactive({});
props.baris.forEach((s) => {
    susulan[s.id] = s.status === 'susulan' && s.akhir !== null ? s.akhir : '';
});

const bisaSusulan = (s) => props.ujian.dapat_susulan && (s.status === 'belum' || s.status === 'susulan');

const statusTeks = (s) =>
    s.status === 'belum' && props.ujian.dapat_susulan ? 'Tidak ikut' : statusMeta[s.status].t;

// Nilai yang dipakai untuk menandai tuntas: isian susulan kalau ada, kalau tidak nilai akhir tersimpan
const nilaiEfektif = (s) => {
    if (bisaSusulan(s)) return kosong(susulan[s.id]) ? null : Number(susulan[s.id]);
    return s.akhir;
};

// Tuntas diukur dari nilai yang sudah dibulatkan, sama seperti yang tampil di layar
const belumTuntas = (s) => {
    const v = nilaiEfektif(s);
    return v !== null && s.kkm !== null && Math.round(v) < s.kkm;
};
const tuntas = (s) => {
    const v = nilaiEfektif(s);
    return v !== null && s.kkm !== null && Math.round(v) >= s.kkm;
};

const tampil = computed(() =>
    props.baris.filter((s) => {
        if (filter.value === 'semua') return true;
        if (filter.value === 'pelanggaran') return s.pindah > 0;
        if (filter.value === 'belum_tuntas') return belumTuntas(s);
        return s.status === filter.value;
    })
);

const adaBisaSusulan = computed(() => props.baris.some(bisaSusulan));

const salah = (s) =>
    bisaSusulan(s) && !kosong(susulan[s.id]) && (Number(susulan[s.id]) < 0 || Number(susulan[s.id]) > 100);

const adaSalah = computed(() => props.baris.some(salah));
const pesanServer = computed(() => Object.values(form.errors)[0] ?? null);

function simpanSusulan() {
    submitted.value = true;
    if (adaSalah.value) return;

    const nilai = props.baris
        .filter((s) => bisaSusulan(s) && (s.status === 'susulan' || !kosong(susulan[s.id])))
        .map((s) => ({ siswa_id: s.id, nilai: kosong(susulan[s.id]) ? null : Number(susulan[s.id]) }));

    if (!nilai.length) return;

    form
        .transform(() => ({ nilai }))
        .post(route('admin.ujian.susulan', props.ujian.id), { preserveScroll: true });
}

const bulat = (n) => (n === null || n === undefined ? '-' : Math.round(n));
const warnaNilai = (n) => (n >= 80 ? 'text-emerald-600' : n >= 70 ? 'text-amber-600' : 'text-rose-600');
const initials = (n) => n.split(' ').map((w) => w[0]).slice(0, 2).join('').toUpperCase();
</script>

<template>
    <Head :title="`Hasil: ${ujian.judul}`" />

    <GuruLayout>
        <template #title>Hasil Ujian</template>

        <div class="space-y-5">

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex items-center gap-2 text-xs text-slate-400">
                    <Link :href="route('admin.ujian.index')" class="hover:text-indigo-600">Ujian</Link>
                    <span>/</span>
                    <span class="font-medium text-slate-600">Hasil</span>
                </div>
                <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-xl font-bold text-slate-800">{{ ujian.judul }}</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ jenisLabel[ujian.jenis] }} · {{ ujian.mapel }} · Kelas {{ ujian.kelas }}
                            <template v-if="ujian.komposisi === 'campuran'"> · PG {{ ujian.bobot_pg }}% · Essay {{ ujian.bobot_essay }}%</template>
                        </p>
                    </div>
                    <div class="flex gap-2">
                        <Link
                            v-if="ringkas.menunggu > 0"
                            :href="route('admin.ujian.koreksi', ujian.id)"
                            class="rounded-xl bg-amber-500 px-4 py-2.5 text-sm font-semibold text-white shadow hover:bg-amber-600"
                        >Koreksi Essay ({{ ringkas.menunggu }})</Link>
                        <button disabled title="Segera tersedia" class="cursor-not-allowed rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-300">Ekspor Excel</button>
                    </div>
                </div>
            </section>

            <div class="grid grid-cols-2 gap-4 lg:grid-cols-6">
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="text-2xl font-extrabold text-slate-800">{{ ringkas.selesai }}/{{ ringkas.total }}</div>
                    <div class="text-xs text-slate-500">Sudah selesai</div>
                </div>
                <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-4">
                    <div class="text-2xl font-extrabold text-emerald-700">{{ ringkas.rata }}</div>
                    <div class="text-xs text-emerald-700">Rata-rata nilai</div>
                </div>
                <div class="rounded-2xl border border-indigo-100 bg-indigo-50 p-4">
                    <div class="text-2xl font-extrabold text-indigo-700">{{ ringkas.tertinggi }}</div>
                    <div class="text-xs text-indigo-700">Nilai tertinggi</div>
                </div>
                <div class="rounded-2xl border border-rose-100 bg-rose-50 p-4">
                    <div class="text-2xl font-extrabold text-rose-700">{{ ringkas.belum_tuntas }}</div>
                    <div class="text-xs text-rose-700">Belum tuntas (di bawah KKM)</div>
                </div>
                <div class="rounded-2xl border border-amber-100 bg-amber-50 p-4">
                    <div class="text-2xl font-extrabold text-amber-700">{{ ringkas.menunggu }}</div>
                    <div class="text-xs text-amber-700">Essay menunggu</div>
                </div>
                <div class="col-span-2 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm lg:col-span-1">
                    <div class="text-2xl font-extrabold text-slate-700">{{ ringkas.pelanggar }}</div>
                    <div class="text-xs text-slate-500">Siswa pindah tab</div>
                </div>
            </div>

            <p v-if="ringkas.tanpa_kkm > 0" class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800">
                {{ ringkas.tanpa_kkm }} siswa berasal dari kelas yang namanya tidak diawali X, XI, atau XII, jadi KKM-nya tidak berlaku.
                Cek nama kelas di menu Kelas.
            </p>

            <p v-if="ujian.dapat_susulan && adaBisaSusulan" class="rounded-xl border border-sky-100 bg-sky-50 p-3 text-xs text-sky-800">
                Siswa yang tidak mengikuti ujian dihitung nol di laporan. Kalau siswa itu mengikuti ujian pengganti (misalnya karena sakit),
                isi nilainya di kolom Nilai Akhir, lalu klik <b>Simpan Nilai Susulan</b>.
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

                <p v-if="submitted && adaSalah" class="mt-4 rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700">
                    Ada nilai susulan di luar rentang 0 sampai 100. Perbaiki dulu sebelum menyimpan.
                </p>
                <p v-if="pesanServer" class="mt-4 rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700">{{ pesanServer }}</p>

                <div class="mt-5 overflow-x-auto">
                    <table class="w-full min-w-[900px] text-left text-sm">
                        <thead>
                            <tr class="border-b text-xs uppercase tracking-wide text-slate-400">
                                <th class="px-3 py-3">Siswa</th>
                                <th class="px-3 py-3">Status</th>
                                <th class="px-3 py-3 text-center">Durasi</th>
                                <th class="px-3 py-3 text-center">Nilai PG</th>
                                <th v-if="ujian.ada_essay" class="px-3 py-3 text-center">Nilai Essay</th>
                                <th class="px-3 py-3 text-center">Nilai Akhir</th>
                                <th class="px-3 py-3 text-center">Pindah Tab</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="s in tampil" :key="s.id" class="border-b border-slate-100 hover:bg-slate-50">
                                <td class="px-3 py-3">
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-100 text-xs font-bold text-indigo-700">{{ initials(s.nama) }}</div>
                                        <div>
                                            <div class="font-medium text-slate-800">{{ s.nama }}</div>
                                            <div class="text-xs text-slate-400"><span class="font-mono">{{ s.nis }}</span> · {{ s.kelas }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-3">
                                    <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold" :class="statusMeta[s.status].cls">{{ statusTeks(s) }}</span>
                                </td>
                                <td class="px-3 py-3 text-center text-xs text-slate-500">
                                    {{ s.durasi !== null && s.status !== 'susulan' ? s.durasi + ' mnt' : '-' }}
                                </td>
                                <td class="px-3 py-3 text-center font-semibold text-slate-700">{{ s.status === 'susulan' ? '-' : bulat(s.pg) }}</td>
                                <td v-if="ujian.ada_essay" class="px-3 py-3 text-center">
                                    <span v-if="s.essay !== null" class="font-semibold text-slate-700">{{ bulat(s.essay) }}</span>
                                    <span v-else-if="s.menunggu" class="rounded-full bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-700">Menunggu</span>
                                    <span v-else class="text-slate-300">-</span>
                                </td>
                                <td class="px-3 py-3 text-center">
                                    <!-- Nilai susulan: siswa tidak ikut atau sudah punya nilai susulan -->
                                    <template v-if="bisaSusulan(s)">
                                        <input
                                            v-model="susulan[s.id]"
                                            type="number"
                                            min="0"
                                            max="100"
                                            step="0.5"
                                            placeholder="0-100"
                                            class="w-20 rounded-xl border px-2 py-1.5 text-center text-sm focus:outline-none focus:ring-2"
                                            :class="submitted && salah(s)
                                                ? 'border-rose-300 focus:border-rose-400 focus:ring-rose-100'
                                                : 'border-slate-200 focus:border-indigo-400 focus:ring-indigo-100'"
                                        />
                                        <span v-if="belumTuntas(s)" class="block text-[10px] font-semibold text-rose-600">Belum tuntas · KKM {{ s.kkm }}</span>
                                        <span v-else-if="tuntas(s)" class="block text-[10px] font-semibold text-emerald-600">Tuntas</span>
                                        <span v-else class="block text-[10px] text-slate-400">dihitung 0</span>
                                    </template>

                                    <template v-else-if="s.akhir !== null">
                                        <span class="text-lg font-extrabold" :class="warnaNilai(s.akhir)">{{ bulat(s.akhir) }}</span>
                                        <span v-if="belumTuntas(s)" class="block text-[10px] font-semibold text-rose-600">Belum tuntas · KKM {{ s.kkm }}</span>
                                        <span v-else-if="tuntas(s)" class="block text-[10px] font-semibold text-emerald-600">Tuntas</span>
                                    </template>
                                    <span v-else class="text-slate-300">-</span>
                                </td>
                                <td class="px-3 py-3 text-center">
                                    <button
                                        v-if="s.pindah > 0"
                                        class="rounded-full px-3 py-1 text-xs font-bold hover:opacity-80"
                                        :class="ujian.batas_pindah && s.pindah >= ujian.batas_pindah ? 'bg-rose-500 text-white' : 'bg-amber-100 text-amber-700'"
                                        @click="lihatLog = s"
                                    >{{ s.pindah }}x</button>
                                    <span v-else class="text-slate-300">0</span>
                                </td>
                            </tr>
                            <tr v-if="!tampil.length">
                                <td :colspan="ujian.ada_essay ? 7 : 6" class="py-14 text-center">
                                    <div class="text-3xl text-slate-300">✎</div>
                                    <p class="mt-2 text-sm font-semibold text-slate-600">Tidak ada siswa pada filter ini</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="ujian.dapat_susulan && adaBisaSusulan" class="mt-5 flex justify-end">
                    <button
                        :disabled="form.processing"
                        class="rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white shadow hover:bg-indigo-700 disabled:opacity-60"
                        @click="simpanSusulan"
                    >Simpan Nilai Susulan</button>
                </div>
            </section>
        </div>

        <!-- Log pengawasan -->
        <div v-if="lihatLog" class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/60 p-4" @click.self="lihatLog = null">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-bold text-slate-800">Log Pengawasan</h2>
                        <p class="text-xs text-slate-400">{{ lihatLog.nama }} · {{ lihatLog.pindah }}x keluar dari halaman ujian</p>
                    </div>
                    <button class="text-2xl leading-none text-slate-400 hover:text-slate-600" @click="lihatLog = null">×</button>
                </div>
                <ul class="mt-4 space-y-2">
                    <li v-for="(l, i) in lihatLog.log" :key="i" class="rounded-xl border border-amber-100 bg-amber-50 px-3 py-2.5 text-xs text-amber-800">{{ l }}</li>
                    <li v-if="!lihatLog.log.length" class="text-xs text-slate-400">Tidak ada catatan rinci.</li>
                </ul>
                <div class="mt-5 flex justify-end">
                    <button class="rounded-xl border px-4 py-2 text-sm text-slate-600 hover:bg-slate-50" @click="lihatLog = null">Tutup</button>
                </div>
            </div>
        </div>
    </GuruLayout>
</template>
