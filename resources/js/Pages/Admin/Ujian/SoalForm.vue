<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';
import SoalEditor from '@/Components/SoalEditor.vue';

const props = defineProps({
    soal: { type: Object, default: null },
    mapelList: { type: Array, default: () => [] },
});

const editing = props.soal !== null;

// Objek form ini juga diedit langsung oleh SoalEditor
const form = useForm({
    mapel_id: props.soal?.mapel_id ?? '',
    tipe: props.soal?.tipe ?? 'pg',
    pertanyaan: props.soal?.pertanyaan ?? '',
    bobot: props.soal?.bobot ?? 2,
    contoh_jawaban: props.soal?.contoh_jawaban ?? null,
    sumber_id: null,
    opsi: props.soal?.opsi ?? ['', '', '', ''],
    kunci: props.soal?.kunci ?? null,
    kata: props.soal?.kata ?? [],
});

function ubahTipe(t) {
    form.tipe = t;
    form.bobot = t === 'pg' ? 2 : 10;
    form.clearErrors();
}

function simpan() {
    form.transform((d) => ({
        ...d,
        opsi: d.tipe === 'pg' ? d.opsi : [],
        kunci: d.tipe === 'pg' ? d.kunci : null,
        kata: d.tipe === 'essay' ? d.kata : [],
    }));

    editing
        ? form.put(route('admin.ujian.soal.update', props.soal.id), { preserveScroll: true })
        : form.post(route('admin.ujian.soal.store'), { preserveScroll: true });
}

const input = (err) =>
    'w-full rounded-xl border px-3 py-2.5 text-sm focus:outline-none focus:ring-2 ' +
    (err
        ? 'border-rose-300 focus:border-rose-400 focus:ring-rose-100'
        : 'border-slate-200 focus:border-indigo-400 focus:ring-indigo-100');
const label = 'mb-1.5 block text-xs font-semibold text-slate-500';
</script>

<template>
    <Head :title="editing ? 'Ubah Soal' : 'Tambah Soal'" />

    <GuruLayout>
        <template #title>{{ editing ? 'Ubah Soal' : 'Tambah Soal' }}</template>

        <div class="mx-auto max-w-3xl space-y-5">
            <div class="flex items-center gap-2 text-xs text-slate-400">
                <Link :href="route('admin.ujian.bank')" class="hover:text-indigo-600">Bank Soal</Link>
                <span>/</span>
                <span class="font-medium text-slate-600">{{ editing ? 'Ubah Soal' : 'Tambah Soal' }}</span>
            </div>

            <form class="space-y-5" @submit.prevent="simpan">

                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <h2 class="font-bold text-slate-800">Jenis Soal</h2>

                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        <button
                            v-for="j in [{ k: 'pg', t: 'Pilihan Ganda', d: 'Dinilai otomatis dari kunci jawaban' }, { k: 'essay', t: 'Essay', d: 'Skor awal otomatis dari kata kunci' }]"
                            :key="j.k"
                            type="button"
                            class="rounded-xl border p-4 text-left transition"
                            :class="form.tipe === j.k ? 'border-indigo-500 bg-indigo-50' : 'border-slate-200 hover:bg-slate-50'"
                            @click="ubahTipe(j.k)"
                        >
                            <div class="text-sm font-bold" :class="form.tipe === j.k ? 'text-indigo-700' : 'text-slate-700'">{{ j.t }}</div>
                            <div class="mt-0.5 text-xs text-slate-400">{{ j.d }}</div>
                        </button>
                    </div>

                    <div class="mt-5">
                        <label :class="label">Mata pelajaran <span class="text-rose-500">*</span></label>
                        <select v-model="form.mapel_id" :class="input(form.errors.mapel_id)">
                            <option value="">Pilih mapel</option>
                            <option v-for="m in mapelList" :key="m.id" :value="m.id">{{ m.label }}</option>
                        </select>
                        <p v-if="form.errors.mapel_id" class="mt-1 text-xs text-rose-600">{{ form.errors.mapel_id }}</p>
                        <p v-else class="mt-1 text-[11px] text-slate-400">Soal di bank terikat ke satu mapel di satu semester. Soal ini hanya bisa dipakai pada ujian mapel yang sama.</p>
                    </div>
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <h2 class="font-bold text-slate-800">Isi Soal</h2>
                    <div class="mt-4">
                        <SoalEditor :soal="form" :errors="form.errors" contoh uji />
                    </div>
                </section>

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <Link :href="route('admin.ujian.bank')" class="rounded-xl border border-slate-200 px-5 py-2.5 text-center text-sm font-semibold text-slate-600 hover:bg-slate-50">Batal</Link>
                    <button type="submit" :disabled="form.processing" class="rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white shadow hover:bg-indigo-700 disabled:opacity-60">
                        {{ editing ? 'Simpan Perubahan' : 'Simpan Soal' }}
                    </button>
                </div>
            </form>
        </div>
    </GuruLayout>
</template>
