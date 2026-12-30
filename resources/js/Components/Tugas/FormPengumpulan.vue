<script setup>
import FormField from '@/Components/FormField.vue';

defineProps({ form: { type: Object, required: true } });

const CARA = [
    { key: 'kumpul_file', label: 'Upload file', desc: 'PDF, Word, atau foto' },
    { key: 'kumpul_teks', label: 'Jawaban teks', desc: 'Diketik langsung di aplikasi' },
];
</script>

<template>
    <section class="card">
        <h2 class="section-title">Pengaturan Pengumpulan</h2>

        <div class="mt-5 grid gap-4 sm:grid-cols-3">
            <FormField label="Batas tanggal" required :error="form.errors.tanggal">
                <input v-model="form.tanggal" type="date" class="form-input" :class="{ 'form-input-error': form.errors.tanggal }" />
            </FormField>
            <FormField label="Batas jam" required :error="form.errors.jam">
                <input v-model="form.jam" type="time" class="form-input" :class="{ 'form-input-error': form.errors.jam }" />
            </FormField>
            <FormField label="Nilai maksimal" required :error="form.errors.nilai_maks">
                <input v-model.number="form.nilai_maks" type="number" min="1" max="1000" class="form-input" :class="{ 'form-input-error': form.errors.nilai_maks }" />
            </FormField>
        </div>

        <fieldset class="mt-5">
            <legend class="form-label">Cara siswa mengumpulkan <span class="text-rose-500">*</span></legend>
            <div class="grid gap-3 sm:grid-cols-2">
                <label v-for="c in CARA" :key="c.key" class="choice cursor-pointer !justify-start !gap-3" :class="{ 'choice-active': form[c.key] }">
                    <input v-model="form[c.key]" type="checkbox" class="size-4 shrink-0 accent-indigo-600" />
                    <span>
                        <span class="block text-slate-700">{{ c.label }}</span>
                        <span class="block text-xs font-normal text-slate-400">{{ c.desc }}</span>
                    </span>
                </label>
            </div>
            <p v-if="form.errors.kumpul_file" class="form-error">{{ form.errors.kumpul_file }}</p>
        </fieldset>

        <label class="mt-5 flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3 hover:bg-slate-50">
            <input v-model="form.izinkan_terlambat" type="checkbox" class="size-4 shrink-0 accent-indigo-600" />
            <span>
                <span class="block text-sm font-medium text-slate-700">Izinkan pengumpulan terlambat</span>
                <span class="block text-xs text-slate-400">Pengumpulan setelah batas waktu tetap diterima dan ditandai terlambat</span>
            </span>
        </label>
    </section>
</template>