<script setup>
import { computed } from 'vue';
import SoalEditor from '@/Components/SoalEditor.vue';

const props = defineProps({
    form: { type: Object, required: true },
    soal: { type: Array, required: true },
    notice: { type: String, default: '' },
    terkunci: Boolean,
    boleh: { type: Function, required: true },
    errSoal: { type: Function, required: true },
});
defineEmits(['tambah', 'hapus', 'pindah', 'bank']);

const KOMPOSISI = [
    { value: 'campuran', label: 'Campuran', desc: 'Pilihan ganda dan essay' },
    { value: 'pg', label: 'Hanya Pilihan Ganda', desc: 'Dinilai otomatis sepenuhnya' },
    { value: 'essay', label: 'Hanya Essay', desc: 'Skor awal dari kata kunci' },
];

const ringkas = computed(() => ({
    pg: props.soal.filter((s) => s.tipe === 'pg').length,
    essay: props.soal.filter((s) => s.tipe === 'essay').length,
    poin: props.soal.reduce((total, s) => total + Number(s.bobot || 0), 0),
}));
</script>

<template>
    <section class="card" :class="{ '!border-rose-300': form.errors.soal }">
        <h2 class="section-title">Soal Ujian <span class="text-rose-500">*</span></h2>
        <p class="subtitle">Pilih komposisi, lalu susun soal langsung di sini</p>

        <div class="mt-4 grid gap-3 sm:grid-cols-3">
            <button
                v-for="k in KOMPOSISI"
                :key="k.value"
                type="button"
                :disabled="terkunci"
                class="choice !block disabled:cursor-not-allowed"
                :class="{ 'choice-active': form.komposisi === k.value }"
                :aria-pressed="form.komposisi === k.value"
                @click="form.komposisi = k.value"
            >
                <span class="block font-bold">{{ k.label }}</span>
                <span class="mt-0.5 block text-xs font-normal text-slate-400">{{ k.desc }}</span>
            </button>
        </div>

        <p v-if="notice" class="alert mt-3 border-amber-200 bg-amber-50 text-amber-700">{{ notice }}</p>

        <div v-if="!terkunci" class="mt-5 flex flex-col gap-2 sm:flex-row sm:flex-wrap">
            <button v-if="boleh('pg')" type="button" class="btn btn-primary" @click="$emit('tambah', 'pg')">+ Soal Pilihan Ganda</button>
            <button v-if="boleh('essay')" type="button" class="btn bg-violet-600 text-white hover:bg-violet-700" @click="$emit('tambah', 'essay')">+ Soal Essay</button>
            <button type="button" class="btn btn-outline" @click="$emit('bank')">Ambil dari Bank Soal</button>
        </div>

        <p v-if="form.errors.soal" class="form-error mt-3">{{ form.errors.soal }}</p>

        <div class="mt-5 space-y-4">
            <div
                v-for="(s, i) in soal"
                :key="s.uid"
                class="rounded-2xl border p-3 sm:p-5"
                :class="Object.keys(errSoal(i)).length ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200 bg-slate-50/50'"
            >
                <div class="flex flex-wrap items-center gap-2">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-white text-sm font-bold text-slate-600 shadow-sm">{{ i + 1 }}</span>
                    <span class="tag" :class="s.tipe === 'pg' ? 'bg-indigo-100 text-indigo-700' : 'bg-violet-100 text-violet-700'">
                        {{ s.tipe === 'pg' ? 'Pilihan Ganda' : 'Essay' }}
                    </span>
                    <span v-if="s.sumber_id" class="rounded-lg bg-white px-2 py-1 text-[11px] text-slate-400">dari bank soal</span>

                    <div v-if="!terkunci" class="ml-auto flex items-center gap-1">
                        <button type="button" class="rounded-lg px-3 py-1.5 text-slate-400 hover:bg-white hover:text-slate-700 disabled:opacity-30" :disabled="i === 0" title="Naikkan" @click="$emit('pindah', i, -1)">↑</button>
                        <button type="button" class="rounded-lg px-3 py-1.5 text-slate-400 hover:bg-white hover:text-slate-700 disabled:opacity-30" :disabled="i === soal.length - 1" title="Turunkan" @click="$emit('pindah', i, 1)">↓</button>
                        <button type="button" class="rounded-lg px-2 py-1.5 text-xs font-semibold text-rose-600 hover:bg-white" @click="$emit('hapus', i)">Hapus</button>
                    </div>
                </div>

                <div class="mt-4">
                    <SoalEditor :soal="s" :errors="errSoal(i)" :disabled="terkunci" :grup="'kunci-' + s.uid" />
                </div>
                <p v-if="errSoal(i).tipe" class="form-error mt-3 font-medium">{{ errSoal(i).tipe }}</p>
            </div>

            <div v-if="!soal.length" class="empty-state">
                <p class="text-sm font-semibold text-slate-600">Belum ada soal</p>
                <p class="subtitle">Klik tombol di atas untuk menambah soal.</p>
            </div>
        </div>

        <div v-if="soal.length" class="mt-5 flex flex-wrap gap-2">
            <span class="tag bg-indigo-50 text-indigo-700">{{ ringkas.pg }} soal PG</span>
            <span class="tag tone-violet">{{ ringkas.essay }} soal essay</span>
            <span class="tag bg-slate-100 text-slate-600">Total {{ ringkas.poin }} poin</span>
        </div>
    </section>
</template>