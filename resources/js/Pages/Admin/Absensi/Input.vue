<script setup>
import { ref, reactive, computed } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';

const props = defineProps({
    mapel: Object,
    kelas: Object,
    tanggal: String,
    hariIni: String,
    sudahAda: Boolean,
    siswa: Array,
});

const tanggal = ref(props.tanggal);
const daftar = reactive(props.siswa.map((s) => ({ ...s })));
const search = ref('');
const submitted = ref(false);
const form = useForm({});

const opsi = [
    { k: 'hadir', t: 'Hadir' },
    { k: 'izin', t: 'Izin' },
    { k: 'sakit', t: 'Sakit' },
    { k: 'alpa', t: 'Alpa' },
];

const snapshot = JSON.stringify(props.siswa.map((s) => [s.id, s.status, s.alasan]));
const berubah = computed(
    () => JSON.stringify(daftar.map((s) => [s.id, s.status, s.alasan])) !== snapshot
);

function setStatus(s, k) {
    s.status = k;
    if (k !== 'izin' && k !== 'sakit') s.alasan = '';
}

function semuaHadir() {
    daftar.forEach((s) => setStatus(s, 'hadir'));
}

function reset() {
    daftar.splice(0, daftar.length, ...props.siswa.map((s) => ({ ...s })));
    submitted.value = false;
}

const hitung = computed(() => {
    const r = { hadir: 0, izin: 0, sakit: 0, alpa: 0 };
    daftar.forEach((s) => r[s.status]++);
    return r;
});

const persenHadir = computed(() =>
    daftar.length ? Math.round((hitung.value.hadir / daftar.length) * 100) : 0
);

const tampil = computed(() => {
    const q = search.value.toLowerCase();
    return daftar.filter((s) => !q || s.nama.toLowerCase().includes(q) || s.nis.includes(q));
});

const kurangAlasan = computed(() =>
    daftar.filter((s) => (s.status === 'izin' || s.status === 'sakit') && !s.alasan.trim())
);

const pesanServer = computed(() => Object.values(form.errors)[0] ?? null);

function gantiTanggal() {
    if (berubah.value && !confirm('Perubahan yang belum disimpan akan hilang. Lanjutkan?')) {
        tanggal.value = props.tanggal;
        return;
    }
    router.get(
        route('admin.absensi.input', { mapel: props.mapel.id, kelas: props.kelas.id }),
        { tanggal: tanggal.value },
        { preserveState: false, preserveScroll: true }
    );
}

function simpan() {
    submitted.value = true;
    if (kurangAlasan.value.length) return;

    form
        .transform(() => ({
            tanggal: props.tanggal,
            siswa: daftar.map((s) => ({ siswa_id: s.id, status: s.status, alasan: s.alasan })),
        }))
        .post(route('admin.absensi.simpan', { mapel: props.mapel.id, kelas: props.kelas.id }), {
            preserveScroll: true,
        });
}

const tanggalPanjang = computed(() =>
    new Date(props.tanggal + 'T00:00:00').toLocaleDateString('id-ID', {
        weekday: 'long', day: 'numeric', month: 'long', year: 'numeric',
    })
);

const input =
    'w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-100';
const label = 'mb-1.5 block text-xs font-semibold text-slate-500';
</script>

<template>
    <Head :title="`Absensi ${mapel.nama} ${kelas.nama}`" />

    <GuruLayout>
        <template #title>Absensi</template>

        <div class="space-y-5">

            <!-- Info sesi -->
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex items-center gap-2 text-xs text-slate-400">
                    <Link :href="route('admin.absensi.index')" class="hover:text-indigo-600">Absensi</Link>
                    <span>/</span>
                    <span class="font-medium text-slate-600">{{ mapel.nama }} · {{ kelas.nama }}</span>
                </div>

                <div class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h2 class="text-xl font-bold text-slate-800">{{ mapel.nama }}</h2>
                        <p class="mt-0.5 text-sm text-slate-500">Kelas {{ kelas.nama }} · {{ tanggalPanjang }}</p>
                    </div>
                    <div class="sm:w-48">
                        <label :class="label">Tanggal</label>
                        <input v-model="tanggal" type="date" :max="hariIni" :class="input" @change="gantiTanggal" />
                    </div>
                </div>

                <p v-if="sudahAda" class="mt-4 rounded-xl border border-sky-100 bg-sky-50 p-3 text-xs text-sky-700">
                    Absensi tanggal ini sudah pernah disimpan. Menyimpan lagi akan memperbarui datanya.
                </p>
            </section>

            <!-- Pesan dari server -->
            <p v-if="pesanServer" class="rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700">{{ pesanServer }}</p>

            <!-- Ringkasan -->
            <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="text-2xl font-extrabold text-slate-800">{{ daftar.length }}</div>
                    <div class="text-xs text-slate-500">Total siswa</div>
                </div>
                <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-4">
                    <div class="text-2xl font-extrabold text-emerald-700">{{ hitung.hadir }}</div>
                    <div class="text-xs text-emerald-700">Hadir ({{ persenHadir }}%)</div>
                </div>
                <div class="rounded-2xl border border-amber-100 bg-amber-50 p-4">
                    <div class="text-2xl font-extrabold text-amber-700">{{ hitung.izin }}</div>
                    <div class="text-xs text-amber-700">Izin</div>
                </div>
                <div class="rounded-2xl border border-sky-100 bg-sky-50 p-4">
                    <div class="text-2xl font-extrabold text-sky-700">{{ hitung.sakit }}</div>
                    <div class="text-xs text-sky-700">Sakit</div>
                </div>
                <div class="col-span-2 rounded-2xl border border-rose-100 bg-rose-50 p-4 lg:col-span-1">
                    <div class="text-2xl font-extrabold text-rose-700">{{ hitung.alpa }}</div>
                    <div class="text-xs text-rose-700">Alpa</div>
                </div>
            </div>

            <!-- Daftar siswa -->
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <input v-model="search" type="text" placeholder="Cari nama atau NIS..." :class="input" class="sm:max-w-xs" />
                    <button
                        class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm font-semibold text-emerald-700 hover:bg-emerald-100 sm:ml-auto"
                        @click="semuaHadir"
                    >✓ Tandai semua hadir</button>
                </div>

                <div v-if="submitted && kurangAlasan.length" class="mt-4 rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700">
                    {{ kurangAlasan.length }} siswa izin/sakit belum diisi alasannya:
                    {{ kurangAlasan.map((s) => s.nama).join(', ') }}.
                </div>

                <div v-if="daftar.length" class="mt-5 overflow-x-auto">
                    <table class="w-full min-w-[760px] text-left text-sm">
                        <thead>
                            <tr class="border-b text-xs uppercase tracking-wide text-slate-400">
                                <th class="w-12 px-3 py-3">No</th>
                                <th class="px-3 py-3">NIS</th>
                                <th class="px-3 py-3">Nama</th>
                                <th class="w-16 px-3 py-3 text-center text-emerald-600">Hadir</th>
                                <th class="w-16 px-3 py-3 text-center text-amber-600">Izin</th>
                                <th class="w-16 px-3 py-3 text-center text-sky-600">Sakit</th>
                                <th class="w-16 px-3 py-3 text-center text-rose-600">Alpa</th>
                                <th class="px-3 py-3">Alasan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="(s, i) in tampil"
                                :key="s.id"
                                class="border-b border-slate-100"
                                :class="{
                                    'bg-amber-50/50': s.status === 'izin',
                                    'bg-sky-50/50': s.status === 'sakit',
                                    'bg-rose-50/50': s.status === 'alpa',
                                }"
                            >
                                <td class="px-3 py-2.5 text-slate-400">{{ i + 1 }}</td>
                                <td class="px-3 py-2.5 font-mono text-slate-600">{{ s.nis }}</td>
                                <td class="px-3 py-2.5 font-medium text-slate-800">{{ s.nama }}</td>

                                <td v-for="o in opsi" :key="o.k" class="px-3 py-2.5 text-center">
                                    <input
                                        type="radio"
                                        :name="'status-' + s.id"
                                        :checked="s.status === o.k"
                                        class="h-5 w-5 cursor-pointer"
                                        :class="{
                                            'accent-emerald-500': o.k === 'hadir',
                                            'accent-amber-500': o.k === 'izin',
                                            'accent-sky-500': o.k === 'sakit',
                                            'accent-rose-500': o.k === 'alpa',
                                        }"
                                        @change="setStatus(s, o.k)"
                                    />
                                </td>

                                <td class="px-3 py-2.5">
                                    <input
                                        v-if="s.status === 'izin' || s.status === 'sakit'"
                                        v-model="s.alasan"
                                        type="text"
                                        maxlength="255"
                                        :placeholder="s.status === 'izin' ? 'Alasan izin (wajib)' : 'Keterangan sakit (wajib)'"
                                        :class="input"
                                        class="!py-1.5"
                                        :style="submitted && !s.alasan.trim() ? 'border-color:#fda4af' : ''"
                                    />
                                    <span v-else class="text-slate-300">-</span>
                                </td>
                            </tr>

                            <tr v-if="!tampil.length">
                                <td colspan="8" class="py-14 text-center">
                                    <p class="text-sm font-semibold text-slate-600">Siswa tidak ditemukan</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else class="mt-5 rounded-xl border border-dashed border-slate-300 py-14 text-center">
                    <p class="text-sm font-semibold text-slate-600">Kelas ini belum punya siswa aktif</p>
                    <p class="mt-1 text-xs text-slate-400">
                        Tambahkan siswa lewat menu
                        <Link :href="route('admin.siswa.index')" class="font-semibold text-indigo-600 underline">Data Siswa</Link>.
                    </p>
                </div>
            </section>

            <!-- Tombol -->
            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <Link
                    :href="route('admin.absensi.index')"
                    class="rounded-xl border border-slate-200 px-5 py-2.5 text-center text-sm font-semibold text-slate-600 hover:bg-slate-50"
                >Kembali</Link>
                <button
                    class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50"
                    @click="reset"
                >Reset</button>
                <button
                    :disabled="form.processing || !daftar.length"
                    class="rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white shadow hover:bg-indigo-700 disabled:opacity-60"
                    @click="simpan"
                >Simpan Absensi</button>
            </div>
        </div>
    </GuruLayout>
</template>
