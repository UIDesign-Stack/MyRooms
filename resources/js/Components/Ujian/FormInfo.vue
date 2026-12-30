<script setup>
import FormField from '@/Components/FormField.vue';
import KelasPicker from '@/Components/KelasPicker.vue';

defineProps({
    form: { type: Object, required: true },
    terkunci: Boolean,
    semesterList: { type: Array, required: true },
    mapelOpsi: { type: Array, required: true },
    kelasOpsi: { type: Array, required: true },
});
const semesterId = defineModel('semesterId');

const JENIS = [
    { value: 'harian', label: 'Ujian Harian', desc: 'Masuk komponen harian' },
    { value: 'tengah_semester', label: 'Tengah Semester', desc: 'UTS, bobot sendiri' },
    { value: 'akhir_semester', label: 'Akhir Semester', desc: 'UAS, bobot sendiri' },
];
</script>

<template>
    <section class="card">
        <h2 class="section-title">Informasi Ujian</h2>
        <p class="subtitle">Tanda <span class="text-rose-500">*</span> wajib diisi</p>

        <div class="mt-5 grid gap-4 sm:grid-cols-2">
            <FormField label="Judul ujian" required :error="form.errors.judul" class="sm:col-span-2">
                <input v-model="form.judul" type="text" maxlength="200" placeholder="Contoh: Ujian Harian Bab 3" class="form-input" :class="{ 'form-input-error': form.errors.judul }" />
            </FormField>

            <fieldset class="sm:col-span-2">
                <legend class="form-label">Jenis ujian <span class="text-rose-500">*</span></legend>
                <div class="grid gap-2 sm:grid-cols-3">
                    <button
                        v-for="j in JENIS"
                        :key="j.value"
                        type="button"
                        class="choice !block"
                        :class="{ 'choice-active': form.jenis === j.value }"
                        :aria-pressed="form.jenis === j.value"
                        @click="form.jenis = j.value"
                    >
                        <span class="block font-bold">{{ j.label }}</span>
                        <span class="block text-[11px] font-normal text-slate-400">{{ j.desc }}</span>
                    </button>
                </div>
                <p v-if="form.errors.jenis" class="form-error">{{ form.errors.jenis }}</p>
            </fieldset>

            <FormField label="Semester">
                <select v-model="semesterId" :disabled="terkunci" class="form-input">
                    <option v-for="s in semesterList" :key="s.id" :value="s.id">{{ s.label }}{{ s.aktif ? ' (aktif)' : '' }}</option>
                </select>
            </FormField>

            <FormField
                label="Mata pelajaran"
                required
                :error="form.errors.mapel_id"
                :hint="mapelOpsi.length ? '' : 'Belum ada mapel aktif di semester ini.'"
            >
                <select v-model="form.mapel_id" :disabled="terkunci" class="form-input" :class="{ 'form-input-error': form.errors.mapel_id }">
                    <option value="">Pilih mapel</option>
                    <option v-for="m in mapelOpsi" :key="m.id" :value="m.id">{{ m.nama }}</option>
                </select>
            </FormField>

            <KelasPicker v-model="form.kelas_ids" :opsi="kelasOpsi" :disabled="terkunci" :error="form.errors.kelas_ids" class="sm:col-span-2" />
        </div>
    </section>
</template>