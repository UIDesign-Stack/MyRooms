<script setup>
import FormField from '@/Components/FormField.vue';
import { BOBOT } from '@/Composables/usePengaturan';

defineProps({
    form: { type: Object, required: true },
    jumlah: { type: Number, required: true },
});
</script>

<template>
    <section class="card" :class="{ '!border-rose-300': form.errors.bobot }">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="section-title">Bobot Nilai Akhir Semester</h2>
                <p class="subtitle">Nilai akhir dihitung dari empat komponen berikut. Jumlahnya harus 100%.</p>
            </div>
            <span class="tag" :class="jumlah === 100 ? 'tone-emerald' : 'bg-rose-50 text-rose-700'">Jumlah {{ jumlah }}%</span>
        </div>

        <div class="mt-5 grid gap-4 sm:grid-cols-2">
            <FormField v-for="b in BOBOT" :key="b.key" :label="`${b.label} (%)`" required :error="form.errors[b.key]" :hint="b.hint">
                <input v-model.number="form[b.key]" type="number" min="0" max="100" class="form-input" :class="{ 'form-input-error': form.errors[b.key] }" />
            </FormField>
        </div>

        <p v-if="form.errors.bobot" class="form-error mt-4 font-medium">{{ form.errors.bobot }}</p>
        <p v-else class="subtitle mt-4">
            Selama ada komponen yang belum terlaksana (misalnya ujian akhir semester belum diadakan), nilai ditampilkan sebagai nilai sementara
            dengan bobot komponen yang sudah ada dihitung ulang menjadi 100%.
        </p>
    </section>
</template>