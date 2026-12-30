<script setup>
import FormField from '@/Components/FormField.vue';

defineProps({ form: { type: Object, required: true } });
</script>

<template>
    <section class="card">
        <h2 class="section-title">Jadwal</h2>
        <div class="mt-5 grid gap-4 sm:grid-cols-3">
            <FormField label="Tanggal" required :error="form.errors.tanggal">
                <input v-model="form.tanggal" type="date" class="form-input" :class="{ 'form-input-error': form.errors.tanggal }" />
            </FormField>
            <FormField label="Jam mulai" required :error="form.errors.jam">
                <input v-model="form.jam" type="time" class="form-input" :class="{ 'form-input-error': form.errors.jam }" />
            </FormField>
            <FormField label="Durasi (menit)" required :error="form.errors.durasi_menit">
                <input v-model.number="form.durasi_menit" type="number" min="5" max="600" class="form-input" :class="{ 'form-input-error': form.errors.durasi_menit }" />
            </FormField>
        </div>
    </section>
</template>