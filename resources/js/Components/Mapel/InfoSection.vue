<script setup>
import FormField from '@/Components/FormField.vue';

defineProps({
    form: { type: Object, required: true },
    mapel: { type: Object, default: null },
    semesterList: { type: Array, required: true },
});
</script>

<template>
    <section class="card">
        <h2 class="section-title">Informasi Mata Pelajaran</h2>
        <p class="subtitle">Tanda <span class="text-rose-500">*</span> wajib diisi</p>

        <div class="mt-5 grid gap-4 sm:grid-cols-3">
            <FormField label="Nama mapel" required :error="form.errors.nama" class="sm:col-span-2">
                <input v-model="form.nama" type="text" placeholder="Contoh: Biologi" class="form-input" :class="{ 'form-input-error': form.errors.nama }" />
            </FormField>

            <FormField label="Kode" required :error="form.errors.kode">
                <input v-model="form.kode" type="text" maxlength="5" placeholder="BIO" class="form-input uppercase" :class="{ 'form-input-error': form.errors.kode }" />
            </FormField>

            <FormField
                label="Semester"
                required
                :error="form.errors.semester_id"
                :hint="mapel ? 'Semester tidak bisa diubah. Untuk semester lain, buat mapel baru di semester itu.' : ''"
                class="sm:col-span-2"
            >
                <input v-if="mapel" type="text" :value="mapel.semester_label" disabled class="form-input" />
                <select v-else v-model="form.semester_id" class="form-input" :class="{ 'form-input-error': form.errors.semester_id }">
                    <option value="">Pilih semester</option>
                    <option v-for="s in semesterList" :key="s.id" :value="s.id">
                        {{ s.label }}{{ s.aktif ? ' (aktif)' : '' }}
                    </option>
                </select>
            </FormField>

            <FormField label="Jam per minggu" :error="form.errors.jam_per_minggu">
                <input v-model="form.jam_per_minggu" type="number" min="1" max="20" placeholder="Contoh: 4" class="form-input" :class="{ 'form-input-error': form.errors.jam_per_minggu }" />
            </FormField>

            <FormField label="Deskripsi" :error="form.errors.deskripsi" class="sm:col-span-3">
                <textarea v-model="form.deskripsi" rows="3" placeholder="Catatan singkat tentang mapel ini (opsional)" class="form-input" :class="{ 'form-input-error': form.errors.deskripsi }"></textarea>
            </FormField>
        </div>
    </section>
</template>