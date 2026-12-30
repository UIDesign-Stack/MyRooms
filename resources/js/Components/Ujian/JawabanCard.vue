<script setup>
import { computed } from 'vue';
import FormField from '@/Components/FormField.vue';

const props = defineProps({
    siswa: { type: Object, required: true },
    jawaban: { type: Object, required: true },
    isian: { type: Object, required: true },
    soal: { type: Object, required: true },
    diubah: Boolean,
    salah: Boolean,
});
defineEmits(['saran']);

const initials = (nama) => nama.split(' ').map((w) => w[0]).slice(0, 2).join('').toUpperCase();

const cocok = computed(() => {
    const teks = (props.jawaban.teks ?? '').toLowerCase();
    return props.soal.kata.filter((k) => teks.includes(k.toLowerCase()));
});

// Pecah teks jadi potongan biasa dan potongan kata kunci (untuk disorot)
const segmen = computed(() => {
    const teks = props.jawaban.teks ?? '';
    const kata = props.soal.kata;
    if (!kata.length) return [{ t: teks, hit: false }];

    const pola = kata.map((k) => k.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')).join('|');
    return teks
        .split(new RegExp(`(${pola})`, 'gi'))
        .filter(Boolean)
        .map((t) => ({ t, hit: kata.some((k) => k.toLowerCase() === t.toLowerCase()) }));
});
</script>

<template>
    <section class="card">
        <div class="flex flex-wrap items-center gap-3">
            <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-xs font-bold text-indigo-700">{{ initials(siswa.nama) }}</div>
            <div class="min-w-0 flex-1">
                <div class="font-semibold text-slate-800">{{ siswa.nama }}</div>
                <div class="font-mono text-xs text-slate-400">{{ siswa.nis }}</div>
            </div>
            <span v-if="diubah" class="tag tone-amber">Diubah guru</span>
            <span v-else-if="jawaban.sudah" class="tag tone-emerald">Sudah dikoreksi</span>
        </div>

        <p class="mt-4 whitespace-pre-wrap break-words rounded-xl bg-slate-50 p-4 text-sm leading-relaxed text-slate-700"><template v-if="jawaban.teks"><template v-for="(p, i) in segmen" :key="i"><mark v-if="p.hit" class="rounded bg-emerald-200 px-0.5 text-emerald-900">{{ p.t }}</mark><template v-else>{{ p.t }}</template></template></template><span v-else class="text-slate-400">Siswa tidak menjawab.</span></p>

        <div class="mt-3 flex flex-wrap items-center gap-2">
            <span v-for="k in soal.kata" :key="k" class="tag" :class="cocok.includes(k) ? 'bg-emerald-500 text-white' : 'bg-slate-100 text-slate-400'">{{ k }}</span>
            <span class="ml-auto text-xs text-slate-500">
                {{ cocok.length }}/{{ soal.kata.length }} cocok · Saran sistem: <b class="text-indigo-700">{{ jawaban.saran }}</b>
            </span>
        </div>

        <div class="mt-4 grid gap-3 sm:grid-cols-[140px_1fr_auto] sm:items-end">
            <FormField :label="`Nilai guru (maks ${soal.bobot})`">
                <input v-model="isian.skor" type="number" inputmode="decimal" min="0" :max="soal.bobot" step="0.5" class="form-input" :class="{ 'form-input-error': salah }" />
            </FormField>
            <FormField label="Catatan (opsional)">
                <input v-model="isian.catatan" type="text" maxlength="255" placeholder="Misalnya: jawaban benar tapi kurang lengkap" class="form-input" />
            </FormField>
            <button type="button" class="btn btn-outline !px-3 !text-xs disabled:opacity-40" :disabled="!diubah" @click="$emit('saran')">Pakai saran</button>
        </div>
    </section>
</template>