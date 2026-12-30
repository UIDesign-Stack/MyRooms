<script setup>
import FormField from '@/Components/FormField.vue';

defineProps({
    form: { type: Object, required: true },
    kelasTanpaTingkat: { type: Array, required: true },
});

const TINGKAT = [
    { key: 'kkm_x', label: 'Kelas X' },
    { key: 'kkm_xi', label: 'Kelas XI' },
    { key: 'kkm_xii', label: 'Kelas XII' },
];
</script>

<template>
    <section class="card">
        <h2 class="section-title">KKM (Kriteria Ketuntasan Minimal)</h2>
        <p class="subtitle">Berlaku sama untuk tugas, ujian, dan nilai akhir. Nilai di bawah KKM ditandai "belum tuntas".</p>

        <div class="mt-5 grid gap-4 sm:grid-cols-3">
            <FormField v-for="t in TINGKAT" :key="t.key" :label="t.label" required :error="form.errors[t.key]">
                <input v-model.number="form[t.key]" type="number" min="1" max="100" class="form-input" :class="{ 'form-input-error': form.errors[t.key] }" />
            </FormField>
        </div>

        <p class="subtitle mt-4">
            Tingkat kelas dibaca dari awal nama kelas, misalnya "X-A" dan "X PPLG 1" masuk kelas X, "XI-A" masuk XI, dan "XII IPA 1" masuk XII.
        </p>

        <div v-if="kelasTanpaTingkat.length" class="alert mt-3 border-amber-200 bg-amber-50 text-amber-800">
            Kelas berikut tidak diawali X, XI, atau XII sehingga tidak punya KKM:
            <b>{{ kelasTanpaTingkat.join(', ') }}</b>. Ubah nama kelasnya di menu Kelas.
        </div>
    </section>
</template>