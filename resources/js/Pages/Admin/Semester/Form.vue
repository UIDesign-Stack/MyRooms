<script setup>
import { Head, Link } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';
import FormField from '@/Components/FormField.vue';
import { useSemesterForm } from '@/Composables/useSemesterForm';

const props = defineProps({
    semester: { type: Object, default: null },
});

const JENIS = [
    { value: 'ganjil', label: 'Ganjil' },
    { value: 'genap', label: 'Genap' },
];

const { editing, sudahAktif, form, simpan } = useSemesterForm(props.semester);
const judul = editing ? 'Ubah Semester' : 'Tambah Semester';
const namaSemester = JENIS.find((j) => j.value === props.semester?.jenis)?.label;
</script>

<template>
    <Head :title="judul" />

    <GuruLayout>
        <template #title>{{ judul }}</template>

        <div class="mx-auto max-w-xl space-y-5">
            <nav class="breadcrumb">
                <Link :href="route('admin.semester.index')" class="hover:text-indigo-600">Semester</Link>
                <span>/</span>
                <span class="font-medium text-slate-600">
                    {{ editing ? `Ubah: ${semester.tahun_ajaran} ${namaSemester}` : judul }}
                </span>
            </nav>

            <form class="space-y-5" @submit.prevent="simpan">
                <section class="card">
                    <h2 class="section-title">Data Semester</h2>
                    <p class="subtitle">Tanda <span class="text-rose-500">*</span> wajib diisi</p>

                    <div class="mt-5 space-y-4">
                        <FormField
                            label="Tahun ajaran"
                            required
                            :error="form.errors.tahun_ajaran"
                            hint="Tulis dengan format tahun/tahun, misalnya 2026/2027."
                        >
                            <input
                                v-model="form.tahun_ajaran"
                                type="text"
                                maxlength="9"
                                placeholder="Contoh: 2026/2027"
                                class="form-input"
                                :class="{ 'form-input-error': form.errors.tahun_ajaran }"
                            />
                        </FormField>

                        <fieldset>
                            <legend class="form-label">Semester <span class="text-rose-500">*</span></legend>
                            <div class="grid grid-cols-2 gap-2">
                                <label
                                    v-for="j in JENIS"
                                    :key="j.value"
                                    class="choice cursor-pointer !justify-center focus-within:ring-2 focus-within:ring-indigo-200"
                                    :class="{ 'choice-active': form.jenis === j.value, '!border-rose-300': form.errors.jenis }"
                                >
                                    <input v-model="form.jenis" type="radio" name="jenis" :value="j.value" class="sr-only" />
                                    {{ j.label }}
                                </label>
                            </div>
                            <p v-if="form.errors.jenis" class="form-error">{{ form.errors.jenis }}</p>
                        </fieldset>

                        <label
                            class="flex items-center gap-3 rounded-xl border border-slate-200 p-3"
                            :class="sudahAktif ? 'cursor-not-allowed bg-slate-50' : 'cursor-pointer hover:bg-slate-50'"
                        >
                            <input v-model="form.aktif" type="checkbox" :disabled="sudahAktif" class="size-4 shrink-0 accent-indigo-600" />
                            <span>
                                <span class="block text-sm font-medium text-slate-700">Jadikan semester aktif</span>
                                <span class="block text-xs text-slate-400">
                                    {{ sudahAktif
                                        ? 'Semester ini sedang aktif. Untuk menggantinya, aktifkan semester lain.'
                                        : 'Semester aktif sebelumnya akan otomatis dinonaktifkan.' }}
                                </span>
                            </span>
                        </label>
                    </div>
                </section>

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <Link :href="route('admin.semester.index')" class="btn btn-outline">Batal</Link>
                    <button type="submit" class="btn btn-primary" :disabled="form.processing">
                        {{ editing ? 'Simpan Perubahan' : 'Simpan Semester' }}
                    </button>
                </div>
            </form>
        </div>
    </GuruLayout>
</template>