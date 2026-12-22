<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';

const props = defineProps({
    pengaturan: Object,
    kelasTanpaTingkat: { type: Array, default: () => [] },
});

const form = useForm({ ...props.pengaturan });

function simpan() {
    form.put(route('admin.pengaturan.update'), { preserveScroll: true });
}

const kkm = [
    { k: 'kkm_x', t: 'Kelas X' },
    { k: 'kkm_xi', t: 'Kelas XI' },
    { k: 'kkm_xii', t: 'Kelas XII' },
];

const bobot = [
    { k: 'bobot_tugas', t: 'Tugas harian', d: 'Rata-rata semua tugas dalam semester' },
    { k: 'bobot_ujian_harian', t: 'Ujian harian', d: 'Rata-rata semua ujian harian' },
    { k: 'bobot_uts', t: 'Tengah semester', d: 'Nilai ujian tengah semester' },
    { k: 'bobot_uas', t: 'Akhir semester', d: 'Nilai ujian akhir semester' },
];

const jumlahBobot = computed(() =>
    bobot.reduce((a, b) => a + (Number(form[b.k]) || 0), 0)
);

const input = (err) =>
    'w-full rounded-xl border px-3 py-2.5 text-sm focus:outline-none focus:ring-2 ' +
    (err
        ? 'border-rose-300 focus:border-rose-400 focus:ring-rose-100'
        : 'border-slate-200 focus:border-indigo-400 focus:ring-indigo-100');
const label = 'mb-1.5 block text-xs font-semibold text-slate-500';
</script>

<template>
    <Head title="Pengaturan" />

    <GuruLayout>
        <template #title>Pengaturan</template>

        <form class="mx-auto max-w-3xl space-y-5" @submit.prevent="simpan">

            <!-- Data sekolah -->
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="font-bold text-slate-800">Data Sekolah</h2>
                <p class="mt-0.5 text-xs text-slate-400">Dipakai untuk kop laporan dan administrasi guru</p>

                <div class="mt-5 grid gap-4 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <label :class="label">Nama sekolah <span class="text-rose-500">*</span></label>
                        <input v-model="form.nama_sekolah" type="text" maxlength="150" :class="input(form.errors.nama_sekolah)" />
                        <p v-if="form.errors.nama_sekolah" class="mt-1 text-xs text-rose-600">{{ form.errors.nama_sekolah }}</p>
                    </div>
                    <div>
                        <label :class="label">NPSN</label>
                        <input v-model="form.npsn" type="text" maxlength="20" :class="input(form.errors.npsn)" />
                        <p v-if="form.errors.npsn" class="mt-1 text-xs text-rose-600">{{ form.errors.npsn }}</p>
                    </div>
                    <div class="sm:col-span-3">
                        <label :class="label">Alamat sekolah</label>
                        <input v-model="form.alamat_sekolah" type="text" maxlength="255" :class="input(form.errors.alamat_sekolah)" />
                        <p v-if="form.errors.alamat_sekolah" class="mt-1 text-xs text-rose-600">{{ form.errors.alamat_sekolah }}</p>
                    </div>
                </div>
            </section>

            <!-- Kepala sekolah dan guru -->
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="font-bold text-slate-800">Kepala Sekolah dan Guru</h2>
                <p class="mt-0.5 text-xs text-slate-400">Muncul di bagian tanda tangan laporan</p>

                <div class="mt-5 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label :class="label">Nama kepala sekolah</label>
                        <input v-model="form.kepala_sekolah" type="text" maxlength="150" :class="input(form.errors.kepala_sekolah)" />
                        <p v-if="form.errors.kepala_sekolah" class="mt-1 text-xs text-rose-600">{{ form.errors.kepala_sekolah }}</p>
                    </div>
                    <div>
                        <label :class="label">NIP kepala sekolah</label>
                        <input v-model="form.nip_kepala_sekolah" type="text" maxlength="30" :class="input(form.errors.nip_kepala_sekolah)" />
                        <p v-if="form.errors.nip_kepala_sekolah" class="mt-1 text-xs text-rose-600">{{ form.errors.nip_kepala_sekolah }}</p>
                    </div>
                    <div>
                        <label :class="label">Nama guru</label>
                        <input v-model="form.nama_guru" type="text" maxlength="150" :class="input(form.errors.nama_guru)" />
                        <p v-if="form.errors.nama_guru" class="mt-1 text-xs text-rose-600">{{ form.errors.nama_guru }}</p>
                    </div>
                    <div>
                        <label :class="label">NIP guru</label>
                        <input v-model="form.nip_guru" type="text" maxlength="30" :class="input(form.errors.nip_guru)" />
                        <p v-if="form.errors.nip_guru" class="mt-1 text-xs text-rose-600">{{ form.errors.nip_guru }}</p>
                    </div>
                </div>
            </section>

            <!-- KKM -->
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="font-bold text-slate-800">KKM (Kriteria Ketuntasan Minimal)</h2>
                <p class="mt-0.5 text-xs text-slate-400">
                    Berlaku sama untuk tugas, ujian, dan nilai akhir. Nilai di bawah KKM ditandai "belum tuntas".
                </p>

                <div class="mt-5 grid gap-4 sm:grid-cols-3">
                    <div v-for="t in kkm" :key="t.k">
                        <label :class="label">{{ t.t }} <span class="text-rose-500">*</span></label>
                        <input v-model.number="form[t.k]" type="number" min="1" max="100" :class="input(form.errors[t.k])" />
                        <p v-if="form.errors[t.k]" class="mt-1 text-xs text-rose-600">{{ form.errors[t.k] }}</p>
                    </div>
                </div>

                <p class="mt-4 text-[11px] text-slate-400">
                    Tingkat kelas dibaca dari awal nama kelas, misalnya "X-A" dan "X PPLG 1" masuk kelas X, "XI-A" masuk XI, dan "XII IPA 1" masuk XII.
                </p>

                <div v-if="kelasTanpaTingkat.length" class="mt-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800">
                    Kelas berikut tidak diawali X, XI, atau XII sehingga tidak punya KKM:
                    <b>{{ kelasTanpaTingkat.join(', ') }}</b>. Ubah nama kelasnya di menu Kelas.
                </div>
            </section>

            <!-- Bobot nilai akhir -->
            <section class="rounded-2xl border bg-white p-5 shadow-sm sm:p-6" :class="form.errors.bobot ? 'border-rose-300' : 'border-slate-200'">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="font-bold text-slate-800">Bobot Nilai Akhir Semester</h2>
                        <p class="mt-0.5 text-xs text-slate-400">Nilai akhir dihitung dari empat komponen berikut. Jumlahnya harus 100%.</p>
                    </div>
                    <span
                        class="rounded-full px-3 py-1 text-xs font-bold"
                        :class="jumlahBobot === 100 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'"
                    >Jumlah {{ jumlahBobot }}%</span>
                </div>

                <div class="mt-5 grid gap-4 sm:grid-cols-2">
                    <div v-for="b in bobot" :key="b.k">
                        <label :class="label">{{ b.t }} (%) <span class="text-rose-500">*</span></label>
                        <input v-model.number="form[b.k]" type="number" min="0" max="100" :class="input(form.errors[b.k])" />
                        <p v-if="form.errors[b.k]" class="mt-1 text-xs text-rose-600">{{ form.errors[b.k] }}</p>
                        <p v-else class="mt-1 text-[11px] text-slate-400">{{ b.d }}</p>
                    </div>
                </div>

                <p v-if="form.errors.bobot" class="mt-4 text-xs font-medium text-rose-600">{{ form.errors.bobot }}</p>
                <p v-else class="mt-4 text-[11px] text-slate-400">
                    Selama ada komponen yang belum terlaksana (misalnya ujian akhir semester belum diadakan), nilai ditampilkan sebagai nilai sementara
                    dengan bobot komponen yang sudah ada dihitung ulang menjadi 100%.
                </p>
            </section>

            <div class="flex justify-end">
                <button
                    type="submit"
                    :disabled="form.processing || jumlahBobot !== 100"
                    class="rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white shadow hover:bg-indigo-700 disabled:opacity-60"
                >{{ form.processing ? 'Menyimpan...' : 'Simpan Pengaturan' }}</button>
            </div>
        </form>
    </GuruLayout>
</template>
