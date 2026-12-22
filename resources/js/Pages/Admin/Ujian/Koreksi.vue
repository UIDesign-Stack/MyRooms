<script setup>
import { ref, reactive, computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';

const props = defineProps({
    ujian: Object,
    soalList: Array,
    siswa: Array,
});

// Nilai dan catatan per jawaban, awalnya terisi dari skor otomatis (atau koreksi guru sebelumnya)
const nilai = reactive({});
props.siswa.forEach((s) =>
    Object.values(s.jawaban).forEach((j) => {
        nilai[j.id] = { skor: j.nilai, catatan: j.catatan };
    })
);

const aktif = ref(0);
const soal = computed(() => props.soalList[aktif.value]);
const submitted = ref(false);
const form = useForm({});

const entri = (s) => s.jawaban[soal.value.id];

const diubah = (j) => Number(nilai[j.id].skor) !== Number(j.saran);

const salah = (j) => {
    const v = nilai[j.id].skor;
    return v === '' || v === null || Number(v) < 0 || Number(v) > soal.value.bobot;
};

const adaSalah = computed(() =>
    props.siswa.some((s) =>
        Object.entries(s.jawaban).some(([soalId, j]) => {
            const maks = props.soalList.find((x) => x.id === Number(soalId))?.bobot ?? 0;
            const v = nilai[j.id].skor;
            return v === '' || v === null || Number(v) < 0 || Number(v) > maks;
        })
    )
);

const rata = computed(() => {
    const d = props.siswa.map(entri).filter(Boolean).map((j) => Number(nilai[j.id].skor));
    return d.length ? Math.round((d.reduce((a, b) => a + b, 0) / d.length) * 10) / 10 : 0;
});

const jumlahDiubah = computed(() =>
    props.siswa.reduce((t, s) => t + Object.values(s.jawaban).filter((j) => diubah(j)).length, 0)
);

function pakaiSaran(j) {
    nilai[j.id].skor = j.saran;
}

function pakaiSemuaSaran() {
    props.siswa.forEach((s) => Object.values(s.jawaban).forEach((j) => (nilai[j.id].skor = j.saran)));
}

function cocok(teks, kata) {
    return kata.filter((k) => teks.toLowerCase().includes(k.toLowerCase()));
}

// Pecah teks jadi potongan biasa dan potongan kata kunci (untuk disorot)
function segmen(teks, kata) {
    if (!kata.length) return [{ t: teks, hit: false }];
    const esc = kata.map((k) => k.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'));
    const re = new RegExp('(' + esc.join('|') + ')', 'gi');
    return teks
        .split(re)
        .filter(Boolean)
        .map((t) => ({ t, hit: kata.some((k) => k.toLowerCase() === t.toLowerCase()) }));
}

const pesanServer = computed(() => Object.values(form.errors)[0] ?? null);

function simpan() {
    submitted.value = true;
    if (adaSalah.value) return;

    form
        .transform(() => ({
            nilai: props.siswa.flatMap((s) =>
                Object.values(s.jawaban).map((j) => ({
                    jawaban_id: j.id,
                    skor: Number(nilai[j.id].skor),
                    catatan: nilai[j.id].catatan || null,
                }))
            ),
        }))
        .post(route('admin.ujian.koreksi.simpan', props.ujian.id), { preserveScroll: true });
}

const initials = (n) => n.split(' ').map((w) => w[0]).slice(0, 2).join('').toUpperCase();
</script>

<template>
    <Head :title="`Koreksi: ${ujian.judul}`" />

    <GuruLayout>
        <template #title>Koreksi Essay</template>

        <div class="space-y-5">

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex items-center gap-2 text-xs text-slate-400">
                    <Link :href="route('admin.ujian.index')" class="hover:text-indigo-600">Ujian</Link>
                    <span>/</span>
                    <Link :href="route('admin.ujian.hasil', ujian.id)" class="hover:text-indigo-600">Hasil</Link>
                    <span>/</span>
                    <span class="font-medium text-slate-600">Koreksi Essay</span>
                </div>
                <h2 class="mt-3 text-xl font-bold text-slate-800">{{ ujian.judul }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ ujian.mapel }} · Kelas {{ ujian.kelas }}</p>

                <div class="mt-4 flex flex-col gap-2 rounded-xl border border-indigo-100 bg-indigo-50 p-3 text-xs text-indigo-800 sm:flex-row sm:items-center sm:justify-between">
                    <span>Nilai sudah terisi otomatis dari kata kunci. Periksa jawaban, lalu ubah nilai kalau perlu.</span>
                    <button class="shrink-0 font-semibold underline" @click="pakaiSemuaSaran">Kembalikan semua ke saran sistem</button>
                </div>
            </section>

            <div v-if="!soalList.length || !siswa.length" class="rounded-2xl border border-dashed border-slate-300 bg-white py-16 text-center">
                <div class="text-3xl text-slate-300">✎</div>
                <p class="mt-2 text-sm font-semibold text-slate-600">
                    {{ !soalList.length ? 'Ujian ini tidak punya soal essay.' : 'Belum ada siswa yang mengumpulkan ujian.' }}
                </p>
                <Link :href="route('admin.ujian.hasil', ujian.id)" class="mt-3 inline-block text-xs font-semibold text-indigo-600 underline">Kembali ke hasil</Link>
            </div>

            <template v-else>
                <!-- Pilih soal -->
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="(s, i) in soalList"
                        :key="s.id"
                        class="rounded-xl border px-4 py-2.5 text-sm font-semibold transition"
                        :class="aktif === i ? 'border-indigo-500 bg-indigo-50 text-indigo-700' : 'border-slate-200 bg-white text-slate-500 hover:bg-slate-50'"
                        @click="aktif = i"
                    >Soal {{ i + 1 }}</button>
                </div>

                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <div class="text-xs font-semibold uppercase tracking-wide text-violet-600">Soal {{ aktif + 1 }} · {{ soal.bobot }} poin</div>
                            <h3 class="mt-1 font-bold text-slate-800">{{ soal.pertanyaan }}</h3>
                        </div>
                        <div class="rounded-xl bg-emerald-50 px-4 py-2 text-center">
                            <div class="text-xl font-extrabold text-emerald-700">{{ rata }}</div>
                            <div class="text-[11px] text-emerald-700">Rata-rata</div>
                        </div>
                    </div>
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <span class="text-xs text-slate-400">Kata kunci:</span>
                        <span v-for="k in soal.kata" :key="k" class="rounded-lg bg-violet-50 px-2.5 py-1 text-xs font-semibold text-violet-700">{{ k }}</span>
                    </div>
                </section>

                <p v-if="(submitted && adaSalah)" class="rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700">
                    Ada nilai kosong atau di luar rentang. Perbaiki dulu sebelum menyimpan.
                </p>
                <p v-if="pesanServer" class="rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700">{{ pesanServer }}</p>

                <!-- Jawaban siswa -->
                <template v-for="s in siswa" :key="s.percobaan_id">
                    <section v-if="entri(s)" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-xs font-bold text-indigo-700">{{ initials(s.nama) }}</div>
                            <div class="min-w-0 flex-1">
                                <div class="font-semibold text-slate-800">{{ s.nama }}</div>
                                <div class="font-mono text-xs text-slate-400">{{ s.nis }}</div>
                            </div>
                            <span v-if="diubah(entri(s))" class="rounded-full bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-700">Diubah guru</span>
                            <span v-else-if="entri(s).sudah" class="rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700">Sudah dikoreksi</span>
                        </div>

                        <p class="mt-4 whitespace-pre-wrap rounded-xl bg-slate-50 p-4 text-sm leading-relaxed text-slate-700">
                            <template v-if="entri(s).teks">
                                <template v-for="(p, pi) in segmen(entri(s).teks, soal.kata)" :key="pi">
                                    <mark v-if="p.hit" class="rounded bg-emerald-200 px-0.5 text-emerald-900">{{ p.t }}</mark>
                                    <template v-else>{{ p.t }}</template>
                                </template>
                            </template>
                            <span v-else class="text-slate-400">Siswa tidak menjawab.</span>
                        </p>

                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <span
                                v-for="k in soal.kata"
                                :key="k"
                                class="rounded-lg px-2.5 py-1 text-xs font-semibold"
                                :class="cocok(entri(s).teks, soal.kata).includes(k) ? 'bg-emerald-500 text-white' : 'bg-slate-100 text-slate-400'"
                            >{{ k }}</span>
                            <span class="ml-auto text-xs text-slate-500">
                                {{ cocok(entri(s).teks, soal.kata).length }}/{{ soal.kata.length }} cocok · Saran sistem:
                                <b class="text-indigo-700">{{ entri(s).saran }}</b>
                            </span>
                        </div>

                        <div class="mt-4 grid gap-3 sm:grid-cols-[140px_1fr_auto] sm:items-end">
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-500">Nilai guru (maks {{ soal.bobot }})</label>
                                <input
                                    v-model="nilai[entri(s).id].skor"
                                    type="number"
                                    min="0"
                                    :max="soal.bobot"
                                    step="0.5"
                                    class="w-full rounded-xl border px-3 py-2.5 text-sm focus:outline-none focus:ring-2"
                                    :class="submitted && salah(entri(s))
                                        ? 'border-rose-300 focus:border-rose-400 focus:ring-rose-100'
                                        : 'border-slate-200 focus:border-indigo-400 focus:ring-indigo-100'"
                                />
                            </div>
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-500">Catatan (opsional)</label>
                                <input
                                    v-model="nilai[entri(s).id].catatan"
                                    type="text"
                                    maxlength="255"
                                    placeholder="Misalnya: jawaban benar tapi kurang lengkap"
                                    class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                                />
                            </div>
                            <button
                                class="rounded-xl border border-slate-200 px-3 py-2.5 text-xs font-semibold text-slate-600 hover:bg-slate-50 disabled:opacity-40"
                                :disabled="!diubah(entri(s))"
                                @click="pakaiSaran(entri(s))"
                            >Pakai saran</button>
                        </div>
                    </section>
                </template>

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-end">
                    <span class="text-xs text-slate-400 sm:mr-auto">{{ jumlahDiubah }} nilai diubah dari saran sistem</span>
                    <Link
                        :href="route('admin.ujian.hasil', ujian.id)"
                        class="rounded-xl border border-slate-200 px-5 py-2.5 text-center text-sm font-semibold text-slate-600 hover:bg-slate-50"
                    >Kembali</Link>
                    <button
                        :disabled="form.processing"
                        class="rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white shadow hover:bg-indigo-700 disabled:opacity-60"
                        @click="simpan"
                    >Simpan Semua Nilai</button>
                </div>
            </template>
        </div>
    </GuruLayout>
</template>
