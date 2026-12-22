<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';

const props = defineProps({
    kelas: { type: Object, default: null },
});

const editing = props.kelas !== null;

const form = useForm({
    nama: props.kelas?.nama ?? '',
});

function simpan() {
    editing
        ? form.put(route('admin.kelas.update', props.kelas.id))
        : form.post(route('admin.kelas.store'));
}

const input = (err) =>
    'w-full rounded-xl border px-3 py-2.5 text-sm focus:outline-none focus:ring-2 ' +
    (err
        ? 'border-rose-300 focus:border-rose-400 focus:ring-rose-100'
        : 'border-slate-200 focus:border-indigo-400 focus:ring-indigo-100');
</script>

<template>
    <Head :title="editing ? 'Ubah Kelas' : 'Tambah Kelas'" />

    <GuruLayout>
        <template #title>{{ editing ? 'Ubah Kelas' : 'Tambah Kelas' }}</template>

        <div class="mx-auto max-w-xl space-y-5">
            <div class="flex items-center gap-2 text-xs text-slate-400">
                <Link :href="route('admin.kelas.index')" class="hover:text-indigo-600">Kelas</Link>
                <span>/</span>
                <span class="font-medium text-slate-600">{{ editing ? `Ubah: ${kelas.nama}` : 'Tambah Kelas' }}</span>
            </div>

            <form class="space-y-5" @submit.prevent="simpan">
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <h2 class="font-bold text-slate-800">Data Kelas</h2>
                    <p class="mt-0.5 text-xs text-slate-400">Tanda <span class="text-rose-500">*</span> wajib diisi</p>

                    <div class="mt-5">
                        <label class="mb-1.5 block text-xs font-semibold text-slate-500">
                            Nama kelas <span class="text-rose-500">*</span>
                        </label>
                        <input
                            v-model="form.nama"
                            type="text"
                            maxlength="30"
                            placeholder="Contoh: X-A"
                            :class="input(form.errors.nama)"
                        />
                        <p v-if="form.errors.nama" class="mt-1 text-xs text-rose-600">{{ form.errors.nama }}</p>
                        <p v-else class="mt-1 text-[11px] text-slate-400">Nama kelas harus unik, misalnya X-A, XI-B, atau XII IPA 1.</p>
                    </div>
                </section>

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <Link
                        :href="route('admin.kelas.index')"
                        class="rounded-xl border border-slate-200 px-5 py-2.5 text-center text-sm font-semibold text-slate-600 hover:bg-slate-50"
                    >Batal</Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white shadow hover:bg-indigo-700 disabled:opacity-60"
                    >{{ editing ? 'Simpan Perubahan' : 'Simpan Kelas' }}</button>
                </div>
            </form>
        </div>
    </GuruLayout>
</template>
