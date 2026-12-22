<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';

const props = defineProps({
    semester: { type: Object, default: null },
});

const editing = props.semester !== null;
const sudahAktif = editing && props.semester.aktif;

const form = useForm({
    tahun_ajaran: props.semester?.tahun_ajaran ?? '',
    jenis: props.semester?.jenis ?? '',
    aktif: props.semester?.aktif ?? false,
});

function simpan() {
    form.transform((d) => ({ ...d, aktif: d.aktif ? 1 : 0 }));
    editing
        ? form.put(route('admin.semester.update', props.semester.id))
        : form.post(route('admin.semester.store'));
}

const input = (err) =>
    'w-full rounded-xl border px-3 py-2.5 text-sm focus:outline-none focus:ring-2 ' +
    (err
        ? 'border-rose-300 focus:border-rose-400 focus:ring-rose-100'
        : 'border-slate-200 focus:border-indigo-400 focus:ring-indigo-100');
const label = 'mb-1.5 block text-xs font-semibold text-slate-500';
</script>

<template>
    <Head :title="editing ? 'Ubah Semester' : 'Tambah Semester'" />

    <GuruLayout>
        <template #title>{{ editing ? 'Ubah Semester' : 'Tambah Semester' }}</template>

        <div class="mx-auto max-w-xl space-y-5">
            <div class="flex items-center gap-2 text-xs text-slate-400">
                <Link :href="route('admin.semester.index')" class="hover:text-indigo-600">Semester</Link>
                <span>/</span>
                <span class="font-medium text-slate-600">
                    {{ editing ? `Ubah: ${semester.tahun_ajaran} ${semester.jenis === 'ganjil' ? 'Ganjil' : 'Genap'}` : 'Tambah Semester' }}
                </span>
            </div>

            <form class="space-y-5" @submit.prevent="simpan">
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <h2 class="font-bold text-slate-800">Data Semester</h2>
                    <p class="mt-0.5 text-xs text-slate-400">Tanda <span class="text-rose-500">*</span> wajib diisi</p>

                    <div class="mt-5 space-y-4">
                        <div>
                            <label :class="label">Tahun ajaran <span class="text-rose-500">*</span></label>
                            <input
                                v-model="form.tahun_ajaran"
                                type="text"
                                maxlength="9"
                                placeholder="Contoh: 2026/2027"
                                :class="input(form.errors.tahun_ajaran)"
                            />
                            <p v-if="form.errors.tahun_ajaran" class="mt-1 text-xs text-rose-600">{{ form.errors.tahun_ajaran }}</p>
                            <p v-else class="mt-1 text-[11px] text-slate-400">Tulis dengan format tahun/tahun, misalnya 2026/2027.</p>
                        </div>

                        <div>
                            <label :class="label">Semester <span class="text-rose-500">*</span></label>
                            <div class="grid grid-cols-2 gap-2">
                                <label
                                    v-for="o in [{ v: 'ganjil', t: 'Ganjil' }, { v: 'genap', t: 'Genap' }]"
                                    :key="o.v"
                                    class="flex cursor-pointer items-center justify-center rounded-xl border px-3 py-2.5 text-sm font-medium transition"
                                    :class="form.jenis === o.v
                                        ? 'border-indigo-500 bg-indigo-50 text-indigo-700'
                                        : form.errors.jenis ? 'border-rose-300 text-slate-500' : 'border-slate-200 text-slate-500 hover:bg-slate-50'"
                                >
                                    <input v-model="form.jenis" type="radio" :value="o.v" class="hidden" />
                                    {{ o.t }}
                                </label>
                            </div>
                            <p v-if="form.errors.jenis" class="mt-1 text-xs text-rose-600">{{ form.errors.jenis }}</p>
                        </div>

                        <label
                            class="flex items-center gap-3 rounded-xl border border-slate-200 p-3"
                            :class="sudahAktif ? 'cursor-not-allowed bg-slate-50' : 'cursor-pointer hover:bg-slate-50'"
                        >
                            <input
                                v-model="form.aktif"
                                type="checkbox"
                                :disabled="sudahAktif"
                                class="h-4 w-4 rounded border-slate-300 text-indigo-600"
                            />
                            <div>
                                <div class="text-sm font-medium text-slate-700">Jadikan semester aktif</div>
                                <div class="text-xs text-slate-400">
                                    {{ sudahAktif
                                        ? 'Semester ini sedang aktif. Untuk menggantinya, aktifkan semester lain.'
                                        : 'Semester aktif sebelumnya akan otomatis dinonaktifkan.' }}
                                </div>
                            </div>
                        </label>
                    </div>
                </section>

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <Link
                        :href="route('admin.semester.index')"
                        class="rounded-xl border border-slate-200 px-5 py-2.5 text-center text-sm font-semibold text-slate-600 hover:bg-slate-50"
                    >Batal</Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white shadow hover:bg-indigo-700 disabled:opacity-60"
                    >{{ editing ? 'Simpan Perubahan' : 'Simpan Semester' }}</button>
                </div>
            </form>
        </div>
    </GuruLayout>
</template>
