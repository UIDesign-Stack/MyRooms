<script setup>
import { Head, Link } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';
import { useKelasForm } from '@/Composables/useKelasForm';

const props = defineProps({
    kelas: { type: Object, default: null },
});

const { editing, form, simpan } = useKelasForm(props.kelas);
const judul = editing ? 'Ubah Kelas' : 'Tambah Kelas';
</script>

<template>
    <Head :title="judul" />

    <GuruLayout>
        <template #title>{{ judul }}</template>

        <div class="mx-auto max-w-xl space-y-5">
            <nav class="breadcrumb">
                <Link :href="route('admin.kelas.index')" class="hover:text-indigo-600">Kelas</Link>
                <span>/</span>
                <span class="font-medium text-slate-600">{{ editing ? `Ubah: ${kelas.nama}` : judul }}</span>
            </nav>

            <form class="space-y-5" @submit.prevent="simpan">
                <section class="card">
                    <h2 class="section-title">Data Kelas</h2>
                    <p class="subtitle">Tanda <span class="text-rose-500">*</span> wajib diisi</p>

                    <div class="mt-5">
                        <label for="nama" class="form-label">Nama kelas <span class="text-rose-500">*</span></label>
                        <input
                            id="nama"
                            v-model="form.nama"
                            type="text"
                            maxlength="30"
                            placeholder="Contoh: X-A"
                            class="form-input"
                            :class="{ 'form-input-error': form.errors.nama }"
                        />
                        <p v-if="form.errors.nama" class="mt-1 text-xs text-rose-600">{{ form.errors.nama }}</p>
                        <p v-else class="subtitle">Nama kelas harus unik, misalnya X-A, XI-B, atau XII IPA 1.</p>
                    </div>
                </section>

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <Link :href="route('admin.kelas.index')" class="btn btn-outline">Batal</Link>
                    <button type="submit" class="btn btn-primary" :disabled="form.processing">
                        {{ editing ? 'Simpan Perubahan' : 'Simpan Kelas' }}
                    </button>
                </div>
            </form>
        </div>
    </GuruLayout>
</template>