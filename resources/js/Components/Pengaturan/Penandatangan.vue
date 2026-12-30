<script setup>
import FormField from '@/Components/FormField.vue';

defineProps({ form: { type: Object, required: true } });

const FIELDS = [
    { key: 'kepala_sekolah', label: 'Nama kepala sekolah', max: 150 },
    { key: 'nip_kepala_sekolah', label: 'NIP kepala sekolah', max: 30 },
    { key: 'nama_guru', label: 'Nama guru', max: 150 },
    { key: 'nip_guru', label: 'NIP guru', max: 30 },
];
</script>

<template>
    <section class="card">
        <h2 class="section-title">Kepala Sekolah dan Guru</h2>
        <p class="subtitle">Muncul di bagian tanda tangan laporan</p>

        <div class="mt-5 grid gap-4 sm:grid-cols-2">
            <FormField v-for="f in FIELDS" :key="f.key" :label="f.label" :error="form.errors[f.key]">
                <input v-model="form[f.key]" type="text" :maxlength="f.max" class="form-input" :class="{ 'form-input-error': form.errors[f.key] }" />
            </FormField>
        </div>
    </section>
</template>