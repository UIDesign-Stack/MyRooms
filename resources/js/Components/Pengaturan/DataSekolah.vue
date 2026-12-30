<script setup>
import FormField from '@/Components/FormField.vue';

defineProps({ form: { type: Object, required: true } });

const FIELDS = [
    { key: 'nama_sekolah', label: 'Nama sekolah', max: 150, required: true, span: 'sm:col-span-2' },
    { key: 'npsn', label: 'NPSN', max: 20 },
    { key: 'alamat_sekolah', label: 'Alamat sekolah', max: 255, span: 'sm:col-span-3' },
];
</script>

<template>
    <section class="card">
        <h2 class="section-title">Data Sekolah</h2>
        <p class="subtitle">Dipakai untuk kop laporan dan administrasi guru</p>

        <div class="mt-5 grid gap-4 sm:grid-cols-3">
            <FormField v-for="f in FIELDS" :key="f.key" :label="f.label" :required="f.required" :error="form.errors[f.key]" :class="f.span">
                <input v-model="form[f.key]" type="text" :maxlength="f.max" class="form-input" :class="{ 'form-input-error': form.errors[f.key] }" />
            </FormField>
        </div>
    </section>
</template>