<script setup>
import { computed } from 'vue';
import FormField from '@/Components/FormField.vue';

const props = defineProps({
    form: { type: Object, required: true },
    semesterList: { type: Array, required: true },
    mapelOpsi: { type: Array, required: true },
    kelasOpsi: { type: Array, required: true },
});
const semesterId = defineModel('semesterId');

const semuaDipilih = computed(() => props.form.kelas_ids.length === props.kelasOpsi.length);

function toggleKelas(id) {
    const ids = props.form.kelas_ids;
    props.form.kelas_ids = ids.includes(id) ? ids.filter((item) => item !== id) : [...ids, id];
}

function pilihSemua() {
    props.form.kelas_ids = semuaDipilih.value ? [] : props.kelasOpsi.map((k) => k.id);
}
</script>

<template>
    <section class="card">
        <h2 class="section-title">Informasi Materi</h2>
        <p class="subtitle">Tanda <span class="text-rose-500">*</span> wajib diisi</p>

        <div class="mt-5 grid gap-4 sm:grid-cols-2">
            <FormField label="Judul materi" required :error="form.errors.judul" class="sm:col-span-2">
                <input v-model="form.judul" type="text" maxlength="200" placeholder="Contoh: Bab 3: Fotosintesis" class="form-input" :class="{ 'form-input-error': form.errors.judul }" />
            </FormField>

            <FormField label="Semester">
                <select v-model="semesterId" class="form-input">
                    <option v-for="s in semesterList" :key="s.id" :value="s.id">{{ s.label }}{{ s.aktif ? ' (aktif)' : '' }}</option>
                </select>
            </FormField>

            <FormField
                label="Mata pelajaran"
                required
                :error="form.errors.mapel_id"
                :hint="mapelOpsi.length ? '' : 'Belum ada mapel aktif di semester ini.'"
            >
                <select v-model="form.mapel_id" class="form-input" :class="{ 'form-input-error': form.errors.mapel_id }">
                    <option value="">Pilih mapel</option>
                    <option v-for="m in mapelOpsi" :key="m.id" :value="m.id">{{ m.nama }}</option>
                </select>
            </FormField>

            <div class="sm:col-span-2">
                <div class="flex items-center justify-between gap-3">
                    <span class="form-label">Untuk kelas <span class="text-rose-500">*</span></span>
                    <button v-if="kelasOpsi.length" type="button" class="mb-1.5 text-xs font-semibold text-indigo-600 hover:underline" @click="pilihSemua">
                        {{ semuaDipilih ? 'Batal pilih semua' : 'Pilih semua' }}
                    </button>
                </div>
                <div v-if="kelasOpsi.length" class="flex flex-wrap gap-2">
                    <button
                        v-for="k in kelasOpsi"
                        :key="k.id"
                        type="button"
                        class="choice !py-2"
                        :class="{ 'choice-active': form.kelas_ids.includes(k.id), '!border-rose-300': form.errors.kelas_ids && !form.kelas_ids.includes(k.id) }"
                        :aria-pressed="form.kelas_ids.includes(k.id)"
                        @click="toggleKelas(k.id)"
                    >{{ k.nama }}</button>
                </div>
                <p v-else class="rounded-xl bg-slate-50 p-3 text-xs text-slate-500">Pilih mata pelajaran dulu untuk melihat kelas yang diajar.</p>
                <p v-if="form.errors.kelas_ids" class="form-error">{{ form.errors.kelas_ids }}</p>
            </div>

            <FormField label="Deskripsi singkat" :error="form.errors.deskripsi" class="sm:col-span-2">
                <textarea v-model="form.deskripsi" rows="2" maxlength="1000" placeholder="Opsional" class="form-input" :class="{ 'form-input-error': form.errors.deskripsi }"></textarea>
            </FormField>
        </div>
    </section>
</template>