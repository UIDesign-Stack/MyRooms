<script setup>
import { Head, Link } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';
import FormField from '@/Components/FormField.vue';
import SoalEditor from '@/Components/SoalEditor.vue';
import { useSoalForm } from '@/Composables/useSoalForm';

const props = defineProps({
    soal: { type: Object, default: null },
    mapelList: { type: Array, default: () => [] },
});

const TIPE = [
    { value: 'pg', label: 'Pilihan Ganda', desc: 'Dinilai otomatis dari kunci jawaban' },
    { value: 'essay', label: 'Essay', desc: 'Skor awal otomatis dari kata kunci' },
];

const { editing, form, ubahTipe, simpan } = useSoalForm(props.soal);
const judul = editing ? 'Ubah Soal' : 'Tambah Soal';
</script>

<template>
    <Head :title="judul" />

    <GuruLayout>
        <template #title>{{ judul }}</template>

        <div class="mx-auto max-w-3xl space-y-5">
            <nav class="breadcrumb">
                <Link :href="route('admin.ujian.bank')" class="hover:text-indigo-600">Bank Soal</Link>
                <span>/</span>
                <span class="font-medium text-slate-600">{{ judul }}</span>
            </nav>

            <form class="space-y-5" @submit.prevent="simpan">
                <section class="card">
                    <h2 class="section-title">Jenis Soal</h2>

                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        <button
                            v-for="t in TIPE"
                            :key="t.value"
                            type="button"
                            class="choice !block"
                            :class="{ 'choice-active': form.tipe === t.value }"
                            :aria-pressed="form.tipe === t.value"
                            @click="ubahTipe(t.value)"
                        >
                            <span class="block font-bold">{{ t.label }}</span>
                            <span class="mt-0.5 block text-xs font-normal text-slate-400">{{ t.desc }}</span>
                        </button>
                    </div>

                    <FormField
                        label="Mata pelajaran"
                        required
                        :error="form.errors.mapel_id"
                        hint="Soal di bank terikat ke satu mapel di satu semester. Soal ini hanya bisa dipakai pada ujian mapel yang sama."
                        class="mt-5"
                    >
                        <select v-model="form.mapel_id" class="form-input" :class="{ 'form-input-error': form.errors.mapel_id }">
                            <option value="">Pilih mapel</option>
                            <option v-for="m in mapelList" :key="m.id" :value="m.id">{{ m.label }}</option>
                        </select>
                    </FormField>
                </section>

                <section class="card">
                    <h2 class="section-title">Isi Soal</h2>
                    <div class="mt-4">
                        <SoalEditor :soal="form" :errors="form.errors" contoh uji />
                    </div>
                </section>

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <Link :href="route('admin.ujian.bank')" class="btn btn-outline">Batal</Link>
                    <button type="submit" class="btn btn-primary" :disabled="form.processing">
                        {{ editing ? 'Simpan Perubahan' : 'Simpan Soal' }}
                    </button>
                </div>
            </form>
        </div>
    </GuruLayout>
</template>