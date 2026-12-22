<script setup>
import { ref, computed, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';
import SoalEditor from '@/Components/SoalEditor.vue';

const props = defineProps({
    ujian: { type: Object, default: null },
    semesterList: { type: Array, default: () => [] },
    mapelList: { type: Array, default: () => [] },
    bank: { type: Array, default: () => [] },
    semesterDefault: { type: Number, default: 0 },
});

const editing = props.ujian !== null;
const terkunci = editing && props.ujian.terkunci;

const jenisList = [
    { k: 'harian', t: 'Ujian Harian', d: 'Masuk komponen harian' },
    { k: 'tengah_semester', t: 'Tengah Semester', d: 'UTS, bobot sendiri' },
    { k: 'akhir_semester', t: 'Akhir Semester', d: 'UAS, bobot sendiri' },
];

const komposisiList = [
    { k: 'campuran', t: 'Campuran', d: 'Pilihan ganda dan essay' },
    { k: 'pg', t: 'Hanya Pilihan Ganda', d: 'Dinilai otomatis sepenuhnya' },
    { k: 'essay', t: 'Hanya Essay', d: 'Skor awal dari kata kunci' },
];

const semesterId = ref(editing ? props.ujian.semester_id : props.semesterDefault || '');

const form = useForm({
    judul: props.ujian?.judul ?? '',
    jenis: props.ujian?.jenis ?? 'harian',
    mapel_id: props.ujian?.mapel_id ?? '',
    kelas_ids: props.ujian?.kelas_ids ?? [],
    tanggal: props.ujian?.tanggal ?? '',
    jam: props.ujian?.jam ?? '08:00',
    durasi_menit: props.ujian?.durasi_menit ?? 60,
    komposisi: props.ujian?.komposisi ?? 'campuran',
    bobot_pg: props.ujian?.bobot_pg ?? 60,
    acak_soal: props.ujian?.acak_soal ?? true,
    acak_opsi: props.ujian?.acak_opsi ?? true,
    tampilkan_nilai: props.ujian?.tampilkan_nilai ?? false,
    batas_pindah: props.ujian?.batas_pindah ?? 3,
    diterbitkan: props.ujian?.diterbitkan ?? true,
});

let uid = 0;
const buatSoal = (tipe, dasar = {}) => ({
    uid: ++uid,
    tipe,
    pertanyaan: '',
    bobot: tipe === 'pg' ? 2 : 10,
    opsi: ['', '', '', ''],
    kunci: null,
    kata: [],
    contoh_jawaban: null,
    sumber_id: null,
    ...dasar,
});

const soal = ref((props.ujian?.soal ?? []).map((s) => buatSoal(s.tipe, s)));
const notice = ref('');

const mapelOpsi = computed(() => props.mapelList.filter((m) => m.semester_id === semesterId.value));
const kelasOpsi = computed(() => props.mapelList.find((m) => m.id === form.mapel_id)?.kelas ?? []);

watch(semesterId, () => {
    if (!mapelOpsi.value.some((m) => m.id === form.mapel_id)) form.mapel_id = '';
});
watch(
    () => form.mapel_id,
    () => {
        form.kelas_ids = form.kelas_ids.filter((id) => kelasOpsi.value.some((k) => k.id === id));
    }
);

function toggleKelas(id) {
    const i = form.kelas_ids.indexOf(id);
    i === -1 ? form.kelas_ids.push(id) : form.kelas_ids.splice(i, 1);
}

const boleh = (tipe) => form.komposisi === 'campuran' || form.komposisi === tipe;

watch(
    () => form.komposisi,
    (k) => {
        if (terkunci) return;
        if (k === 'campuran') {
            notice.value = '';
            return;
        }
        const sebelum = soal.value.length;
        soal.value = soal.value.filter((s) => s.tipe === k);
        const dibuang = sebelum - soal.value.length;
        notice.value = dibuang ? `${dibuang} soal ${k === 'pg' ? 'essay' : 'pilihan ganda'} dihapus karena komposisi diubah.` : '';
    }
);

function tambahSoal(tipe) {
    if (boleh(tipe)) soal.value.push(buatSoal(tipe));
}
function hapusSoal(i) {
    soal.value.splice(i, 1);
}
function pindah(i, arah) {
    const j = i + arah;
    if (j < 0 || j >= soal.value.length) return;
    [soal.value[i], soal.value[j]] = [soal.value[j], soal.value[i]];
}

// Ambil dari bank soal (soal disalin, jadi bisa diubah tanpa memengaruhi bank)
const showBank = ref(false);
const bankPilih = ref([]);
const bankTersedia = computed(() =>
    props.bank.filter(
        (b) =>
            b.mapel_id === form.mapel_id &&
            boleh(b.tipe) &&
            !soal.value.some((s) => s.sumber_id === b.id)
    )
);
function toggleBank(id) {
    const i = bankPilih.value.indexOf(id);
    i === -1 ? bankPilih.value.push(id) : bankPilih.value.splice(i, 1);
}
function ambilBank() {
    bankPilih.value.forEach((id) => {
        const b = props.bank.find((x) => x.id === id);
        soal.value.push(
            buatSoal(b.tipe, {
                pertanyaan: b.pertanyaan,
                bobot: b.bobot,
                opsi: b.tipe === 'pg' ? [...b.opsi] : ['', '', '', ''],
                kunci: b.kunci,
                kata: [...b.kata],
                contoh_jawaban: b.contoh_jawaban,
                sumber_id: b.id,
            })
        );
    });
    bankPilih.value = [];
    showBank.value = false;
}

const ringkas = computed(() => ({
    pg: soal.value.filter((s) => s.tipe === 'pg').length,
    essay: soal.value.filter((s) => s.tipe === 'essay').length,
    poin: soal.value.reduce((a, s) => a + Number(s.bobot || 0), 0),
}));

const bobotPgEfektif = computed(() =>
    form.komposisi === 'pg' ? 100 : form.komposisi === 'essay' ? 0 : form.bobot_pg
);

// Galat dari server untuk soal ke-i, dengan kunci pendek (opsi, kunci, kata, ...)
function errSoal(i) {
    const awal = `soal.${i}.`;
    const hasil = {};
    for (const [k, v] of Object.entries(form.errors)) {
        if (k.startsWith(awal)) hasil[k.slice(awal.length)] = v;
    }
    return hasil;
}

function simpan() {
    form.transform((d) => {
        const dasar = {
            ...d,
            acak_soal: d.acak_soal ? 1 : 0,
            acak_opsi: d.acak_opsi ? 1 : 0,
            tampilkan_nilai: d.tampilkan_nilai ? 1 : 0,
            diterbitkan: d.diterbitkan ? 1 : 0,
        };

        if (terkunci) {
            delete dasar.mapel_id;
            delete dasar.kelas_ids;
            delete dasar.komposisi;
            delete dasar.bobot_pg;
            return dasar;
        }

        return {
            ...dasar,
            soal: soal.value.map((s) => ({
                tipe: s.tipe,
                pertanyaan: s.pertanyaan,
                bobot: s.bobot,
                contoh_jawaban: s.contoh_jawaban,
                sumber_id: s.sumber_id,
                opsi: s.tipe === 'pg' ? s.opsi : [],
                kunci: s.tipe === 'pg' ? s.kunci : null,
                kata: s.tipe === 'essay' ? s.kata : [],
            })),
        };
    });

    editing
        ? form.put(route('admin.ujian.update', props.ujian.id), { preserveScroll: true })
        : form.post(route('admin.ujian.store'), { preserveScroll: true });
}

const input = (err) =>
    'w-full rounded-xl border px-3 py-2.5 text-sm focus:outline-none focus:ring-2 disabled:bg-slate-50 disabled:text-slate-500 ' +
    (err
        ? 'border-rose-300 focus:border-rose-400 focus:ring-rose-100'
        : 'border-slate-200 focus:border-indigo-400 focus:ring-indigo-100');
const label = 'mb-1.5 block text-xs font-semibold text-slate-500';
</script>

<template>
    <Head :title="editing ? 'Ubah Ujian' : 'Buat Ujian'" />

    <GuruLayout>
        <template #title>{{ editing ? 'Ubah Ujian' : 'Buat Ujian' }}</template>

        <div class="mx-auto max-w-3xl space-y-5">

            <div class="flex items-center gap-2 text-xs text-slate-400">
                <Link :href="route('admin.ujian.index')" class="hover:text-indigo-600">Ujian</Link>
                <span>/</span>
                <span class="font-medium text-slate-600">{{ editing ? `Ubah: ${ujian.judul}` : 'Buat Ujian' }}</span>
            </div>

            <p v-if="terkunci" class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                Ujian ini sudah dikerjakan siswa. Mapel, kelas, komposisi, bobot, dan soal dikunci supaya hasilnya tidak rusak.
                Jadwal, durasi, pengaturan, dan status terbit masih bisa diubah.
            </p>

            <form class="space-y-5" @submit.prevent="simpan">

                <!-- Informasi -->
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <h2 class="font-bold text-slate-800">Informasi Ujian</h2>
                    <p class="mt-0.5 text-xs text-slate-400">Tanda <span class="text-rose-500">*</span> wajib diisi</p>

                    <div class="mt-5 grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label :class="label">Judul ujian <span class="text-rose-500">*</span></label>
                            <input v-model="form.judul" type="text" maxlength="200" placeholder="Contoh: Ujian Harian Bab 3" :class="input(form.errors.judul)" />
                            <p v-if="form.errors.judul" class="mt-1 text-xs text-rose-600">{{ form.errors.judul }}</p>
                        </div>

                        <div class="sm:col-span-2">
                            <label :class="label">Jenis ujian <span class="text-rose-500">*</span></label>
                            <div class="grid gap-2 sm:grid-cols-3">
                                <button
                                    v-for="j in jenisList"
                                    :key="j.k"
                                    type="button"
                                    class="rounded-xl border px-4 py-2.5 text-left transition"
                                    :class="form.jenis === j.k ? 'border-indigo-500 bg-indigo-50' : 'border-slate-200 hover:bg-slate-50'"
                                    @click="form.jenis = j.k"
                                >
                                    <div class="text-sm font-bold" :class="form.jenis === j.k ? 'text-indigo-700' : 'text-slate-700'">{{ j.t }}</div>
                                    <div class="text-[11px] text-slate-400">{{ j.d }}</div>
                                </button>
                            </div>
                            <p v-if="form.errors.jenis" class="mt-1 text-xs text-rose-600">{{ form.errors.jenis }}</p>
                        </div>

                        <div>
                            <label :class="label">Semester</label>
                            <select v-model="semesterId" :disabled="terkunci" :class="input()">
                                <option v-for="s in semesterList" :key="s.id" :value="s.id">{{ s.label }}{{ s.aktif ? ' (aktif)' : '' }}</option>
                            </select>
                        </div>

                        <div>
                            <label :class="label">Mata pelajaran <span class="text-rose-500">*</span></label>
                            <select v-model="form.mapel_id" :disabled="terkunci" :class="input(form.errors.mapel_id)">
                                <option value="">Pilih mapel</option>
                                <option v-for="m in mapelOpsi" :key="m.id" :value="m.id">{{ m.nama }}</option>
                            </select>
                            <p v-if="form.errors.mapel_id" class="mt-1 text-xs text-rose-600">{{ form.errors.mapel_id }}</p>
                            <p v-else-if="!mapelOpsi.length" class="mt-1 text-[11px] text-amber-600">Belum ada mapel aktif di semester ini.</p>
                        </div>

                        <div class="sm:col-span-2">
                            <label :class="label">Untuk kelas <span class="text-rose-500">*</span></label>
                            <div v-if="kelasOpsi.length" class="flex flex-wrap gap-2">
                                <button
                                    v-for="k in kelasOpsi"
                                    :key="k.id"
                                    type="button"
                                    :disabled="terkunci"
                                    class="rounded-xl border px-4 py-2 text-sm font-semibold transition disabled:cursor-not-allowed"
                                    :class="form.kelas_ids.includes(k.id)
                                        ? 'border-indigo-500 bg-indigo-50 text-indigo-700'
                                        : form.errors.kelas_ids ? 'border-rose-300 text-slate-500' : 'border-slate-200 text-slate-500 hover:bg-slate-50'"
                                    @click="toggleKelas(k.id)"
                                >{{ k.nama }}</button>
                            </div>
                            <p v-else class="rounded-xl bg-slate-50 p-3 text-xs text-slate-500">Pilih mata pelajaran dulu untuk melihat kelas yang diajar.</p>
                            <p v-if="form.errors.kelas_ids" class="mt-1 text-xs text-rose-600">{{ form.errors.kelas_ids }}</p>
                        </div>
                    </div>
                </section>

                <!-- Jadwal -->
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <h2 class="font-bold text-slate-800">Jadwal</h2>
                    <div class="mt-5 grid gap-4 sm:grid-cols-3">
                        <div>
                            <label :class="label">Tanggal <span class="text-rose-500">*</span></label>
                            <input v-model="form.tanggal" type="date" :class="input(form.errors.tanggal)" />
                            <p v-if="form.errors.tanggal" class="mt-1 text-xs text-rose-600">{{ form.errors.tanggal }}</p>
                        </div>
                        <div>
                            <label :class="label">Jam mulai <span class="text-rose-500">*</span></label>
                            <input v-model="form.jam" type="time" :class="input(form.errors.jam)" />
                            <p v-if="form.errors.jam" class="mt-1 text-xs text-rose-600">{{ form.errors.jam }}</p>
                        </div>
                        <div>
                            <label :class="label">Durasi (menit) <span class="text-rose-500">*</span></label>
                            <input v-model.number="form.durasi_menit" type="number" min="5" max="600" :class="input(form.errors.durasi_menit)" />
                            <p v-if="form.errors.durasi_menit" class="mt-1 text-xs text-rose-600">{{ form.errors.durasi_menit }}</p>
                        </div>
                    </div>
                </section>

                <!-- Soal -->
                <section class="rounded-2xl border bg-white p-5 shadow-sm sm:p-6" :class="form.errors.soal ? 'border-rose-300' : 'border-slate-200'">
                    <h2 class="font-bold text-slate-800">Soal Ujian <span class="text-rose-500">*</span></h2>
                    <p class="mt-0.5 text-xs text-slate-400">Pilih komposisi, lalu susun soal langsung di sini</p>

                    <div class="mt-4 grid gap-3 sm:grid-cols-3">
                        <button
                            v-for="c in komposisiList"
                            :key="c.k"
                            type="button"
                            :disabled="terkunci"
                            class="rounded-xl border p-3.5 text-left transition disabled:cursor-not-allowed"
                            :class="form.komposisi === c.k ? 'border-indigo-500 bg-indigo-50' : 'border-slate-200 hover:bg-slate-50'"
                            @click="form.komposisi = c.k"
                        >
                            <div class="text-sm font-bold" :class="form.komposisi === c.k ? 'text-indigo-700' : 'text-slate-700'">{{ c.t }}</div>
                            <div class="mt-0.5 text-xs text-slate-400">{{ c.d }}</div>
                        </button>
                    </div>

                    <p v-if="notice" class="mt-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-700">{{ notice }}</p>

                    <div v-if="!terkunci" class="mt-5 flex flex-wrap gap-2">
                        <button v-if="boleh('pg')" type="button" class="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow hover:bg-indigo-700" @click="tambahSoal('pg')">+ Soal Pilihan Ganda</button>
                        <button v-if="boleh('essay')" type="button" class="rounded-xl bg-violet-600 px-4 py-2.5 text-sm font-semibold text-white shadow hover:bg-violet-700" @click="tambahSoal('essay')">+ Soal Essay</button>
                        <button type="button" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50" @click="showBank = true">Ambil dari Bank Soal</button>
                    </div>

                    <p v-if="form.errors.soal" class="mt-3 text-xs text-rose-600">{{ form.errors.soal }}</p>

                    <div class="mt-5 space-y-4">
                        <div
                            v-for="(s, idx) in soal"
                            :key="s.uid"
                            class="rounded-2xl border p-4 sm:p-5"
                            :class="Object.keys(errSoal(idx)).length ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200 bg-slate-50/50'"
                        >
                            <div class="flex items-center gap-2">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white text-sm font-bold text-slate-600 shadow-sm">{{ idx + 1 }}</span>
                                <span class="rounded-lg px-2.5 py-1 text-xs font-bold" :class="s.tipe === 'pg' ? 'bg-indigo-100 text-indigo-700' : 'bg-violet-100 text-violet-700'">
                                    {{ s.tipe === 'pg' ? 'Pilihan Ganda' : 'Essay' }}
                                </span>
                                <span v-if="s.sumber_id" class="rounded-lg bg-white px-2 py-1 text-[11px] text-slate-400">dari bank soal</span>

                                <div v-if="!terkunci" class="ml-auto flex items-center gap-1">
                                    <button type="button" class="rounded-lg px-2 py-1 text-slate-400 hover:bg-white hover:text-slate-700 disabled:opacity-30" :disabled="idx === 0" title="Naikkan" @click="pindah(idx, -1)">↑</button>
                                    <button type="button" class="rounded-lg px-2 py-1 text-slate-400 hover:bg-white hover:text-slate-700 disabled:opacity-30" :disabled="idx === soal.length - 1" title="Turunkan" @click="pindah(idx, 1)">↓</button>
                                    <button type="button" class="rounded-lg px-2 py-1 text-xs font-semibold text-rose-600 hover:bg-white" @click="hapusSoal(idx)">Hapus</button>
                                </div>
                            </div>

                            <div class="mt-4">
                                <SoalEditor :soal="s" :errors="errSoal(idx)" :disabled="terkunci" :grup="'kunci-' + s.uid" />
                            </div>

                            <p v-if="errSoal(idx).tipe" class="mt-3 text-xs font-medium text-rose-600">{{ errSoal(idx).tipe }}</p>
                        </div>

                        <div v-if="!soal.length" class="rounded-2xl border border-dashed border-slate-300 py-12 text-center">
                            <div class="text-3xl text-slate-300">✎</div>
                            <p class="mt-2 text-sm font-semibold text-slate-600">Belum ada soal</p>
                            <p class="mt-1 text-xs text-slate-400">Klik tombol di atas untuk menambah soal.</p>
                        </div>
                    </div>

                    <div v-if="soal.length" class="mt-5 flex flex-wrap gap-2 text-xs">
                        <span class="rounded-lg bg-indigo-50 px-3 py-1.5 font-semibold text-indigo-700">{{ ringkas.pg }} soal PG</span>
                        <span class="rounded-lg bg-violet-50 px-3 py-1.5 font-semibold text-violet-700">{{ ringkas.essay }} soal essay</span>
                        <span class="rounded-lg bg-slate-100 px-3 py-1.5 font-semibold text-slate-600">Total {{ ringkas.poin }} poin</span>
                    </div>
                </section>

                <!-- Pengaturan -->
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <h2 class="font-bold text-slate-800">Pengaturan dan Pengawasan</h2>

                    <div v-if="form.komposisi === 'campuran'" class="mt-5">
                        <label :class="label">Bobot nilai akhir</label>
                        <input v-model.number="form.bobot_pg" type="range" min="0" max="100" step="5" :disabled="terkunci" class="w-full accent-indigo-600" />
                        <div class="mt-1 flex justify-between text-xs font-semibold">
                            <span class="text-indigo-700">Pilihan ganda {{ bobotPgEfektif }}%</span>
                            <span class="text-violet-700">Essay {{ 100 - bobotPgEfektif }}%</span>
                        </div>
                    </div>
                    <p v-else class="mt-5 rounded-xl bg-slate-50 p-3 text-xs text-slate-500">
                        Nilai akhir sepenuhnya dari {{ form.komposisi === 'pg' ? 'soal pilihan ganda' : 'soal essay' }} (100%).
                    </p>

                    <div class="mt-5 space-y-3">
                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3 hover:bg-slate-50">
                            <input v-model="form.acak_soal" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-indigo-600" />
                            <div>
                                <div class="text-sm font-medium text-slate-700">Acak urutan soal</div>
                                <div class="text-xs text-slate-400">Setiap siswa mendapat urutan soal berbeda</div>
                            </div>
                        </label>
                        <label v-if="form.komposisi !== 'essay'" class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3 hover:bg-slate-50">
                            <input v-model="form.acak_opsi" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-indigo-600" />
                            <div>
                                <div class="text-sm font-medium text-slate-700">Acak urutan pilihan jawaban</div>
                                <div class="text-xs text-slate-400">Berlaku untuk soal pilihan ganda</div>
                            </div>
                        </label>
                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3 hover:bg-slate-50">
                            <input v-model="form.tampilkan_nilai" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-indigo-600" />
                            <div>
                                <div class="text-sm font-medium text-slate-700">Tampilkan nilai ke siswa setelah selesai</div>
                                <div class="text-xs text-slate-400">Jika mati, nilai baru terlihat setelah guru membukanya</div>
                            </div>
                        </label>
                        <div class="flex items-center gap-3 rounded-xl border border-indigo-100 bg-indigo-50 p-3">
                            <input type="checkbox" checked disabled class="h-4 w-4 rounded border-slate-300 text-indigo-600" />
                            <div>
                                <div class="text-sm font-medium text-indigo-800">Hanya satu kali percobaan</div>
                                <div class="text-xs text-indigo-600">Selalu aktif, siswa tidak bisa mengulang ujian</div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-5">
                        <label :class="label">Batas pindah tab / keluar aplikasi</label>
                        <div class="flex items-center gap-3">
                            <input v-model.number="form.batas_pindah" type="number" min="0" max="10" :class="input(form.errors.batas_pindah)" class="!w-24" />
                            <span class="text-xs text-slate-400">
                                {{ form.batas_pindah === 0
                                    ? 'Dicatat saja, ujian tidak otomatis dikumpulkan'
                                    : `Ujian otomatis dikumpulkan setelah ${form.batas_pindah}x pindah tab` }}
                            </span>
                        </div>
                        <p v-if="form.errors.batas_pindah" class="mt-1 text-xs text-rose-600">{{ form.errors.batas_pindah }}</p>
                    </div>
                </section>

                <!-- Publikasi -->
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <h2 class="font-bold text-slate-800">Terbitkan</h2>
                            <p class="mt-0.5 text-xs text-slate-400">Ujian draft belum muncul di siswa</p>
                        </div>
                        <button type="button" class="relative h-7 w-12 shrink-0 rounded-full transition" :class="form.diterbitkan ? 'bg-emerald-500' : 'bg-slate-300'" @click="form.diterbitkan = !form.diterbitkan">
                            <span class="absolute top-0.5 h-6 w-6 rounded-full bg-white shadow transition-all" :class="form.diterbitkan ? 'left-[22px]' : 'left-0.5'"></span>
                        </button>
                    </div>
                    <span class="mt-3 inline-block rounded-full px-3 py-1 text-xs font-semibold" :class="form.diterbitkan ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'">
                        {{ form.diterbitkan ? 'Terjadwal sesuai tanggal di atas' : 'Simpan sebagai draft' }}
                    </span>
                </section>

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <Link :href="route('admin.ujian.index')" class="rounded-xl border border-slate-200 px-5 py-2.5 text-center text-sm font-semibold text-slate-600 hover:bg-slate-50">Batal</Link>
                    <button type="submit" :disabled="form.processing" class="rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white shadow hover:bg-indigo-700 disabled:opacity-60">
                        {{ form.processing ? 'Menyimpan...' : editing ? 'Simpan Perubahan' : 'Simpan Ujian' }}
                    </button>
                </div>
            </form>
        </div>

        <!-- Modal bank soal -->
        <div v-if="showBank" class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/60 p-4" @click.self="showBank = false">
            <div class="flex max-h-[85vh] w-full max-w-lg flex-col rounded-2xl bg-white p-6 shadow-2xl">
                <h2 class="text-lg font-bold text-slate-800">Ambil dari Bank Soal</h2>
                <p class="mt-0.5 text-xs text-slate-400">Soal disalin ke ujian ini dan bisa diubah tanpa memengaruhi bank</p>

                <p v-if="!form.mapel_id" class="mt-4 rounded-xl bg-amber-50 p-3 text-xs text-amber-700">Pilih mata pelajaran dulu supaya soal yang sesuai tampil.</p>

                <ul v-else class="mt-4 flex-1 divide-y divide-slate-100 overflow-y-auto rounded-xl border border-slate-200">
                    <li v-for="b in bankTersedia" :key="b.id">
                        <label class="flex cursor-pointer items-center gap-3 px-4 py-3 hover:bg-slate-50">
                            <input type="checkbox" :checked="bankPilih.includes(b.id)" class="h-4 w-4 rounded border-slate-300 text-indigo-600" @change="toggleBank(b.id)" />
                            <span class="min-w-0 flex-1 truncate text-sm text-slate-700">{{ b.pertanyaan }}</span>
                            <span class="shrink-0 rounded-md px-2 py-0.5 text-[11px] font-bold" :class="b.tipe === 'pg' ? 'bg-indigo-50 text-indigo-700' : 'bg-violet-50 text-violet-700'">{{ b.tipe === 'pg' ? 'PG' : 'Essay' }}</span>
                        </label>
                    </li>
                    <li v-if="!bankTersedia.length" class="px-4 py-10 text-center text-sm text-slate-400">
                        Tidak ada soal di bank untuk mapel ini yang bisa ditambahkan.
                    </li>
                </ul>

                <div class="mt-5 flex justify-end gap-2">
                    <button class="rounded-xl border px-4 py-2 text-sm text-slate-600 hover:bg-slate-50" @click="showBank = false">Batal</button>
                    <button class="rounded-xl bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-50" :disabled="!bankPilih.length" @click="ambilBank">
                        Tambahkan {{ bankPilih.length || '' }} soal
                    </button>
                </div>
            </div>
        </div>
    </GuruLayout>
</template>
