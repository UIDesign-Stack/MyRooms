<script setup>
import FormField from '@/Components/FormField.vue';

const props = defineProps({
    form: { type: Object, required: true },
    mapelList: { type: Array, required: true },
});
defineEmits(['kirim', 'tutup']);

function pilihFile(event) {
    props.form.file = event.target.files[0] ?? null;
}
</script>

<template>
    <div class="modal-overlay" @click.self="$emit('tutup')">
        <form class="modal-panel !max-w-lg" @submit.prevent="$emit('kirim')">
            <h2 class="text-lg font-bold text-slate-800">Impor Soal dari Excel</h2>
            <p class="subtitle">Satu file bisa berisi soal pilihan ganda dan essay sekaligus.</p>

            <div class="mt-4 flex flex-col gap-3 rounded-xl border border-indigo-100 bg-indigo-50 p-3 sm:flex-row sm:items-center sm:justify-between">
                <span class="text-xs text-indigo-800">Belum punya file? Unduh templat berisi contoh dan petunjuk pengisian.</span>
                <a :href="route('admin.ujian.soal.templat')" class="btn-sm btn-primary shrink-0 text-center">Unduh templat</a>
            </div>

            <div class="mt-5 min-h-0 flex-1 space-y-4 overflow-y-auto">
                <FormField label="Mata pelajaran tujuan" required :error="form.errors.mapel_id">
                    <select v-model="form.mapel_id" class="form-input" :class="{ 'form-input-error': form.errors.mapel_id }">
                        <option value="">Pilih mapel</option>
                        <option v-for="m in mapelList" :key="m.id" :value="m.id">{{ m.label }}</option>
                    </select>
                </FormField>

                <div>
                    <span class="form-label">File Excel <span class="text-rose-500">*</span></span>
                    <label class="dropzone !py-4" :class="{ '!border-rose-300': form.errors.file }">
                        <span class="max-w-full break-words text-sm text-slate-500">
                            ▣ {{ form.file?.name || 'Klik untuk memilih file (.xlsx, .xls, atau .csv, maks 5 MB)' }}
                        </span>
                        <input type="file" class="sr-only" accept=".xlsx,.xls,.csv" @change="pilihFile" />
                    </label>
                    <p v-if="form.errors.file" class="form-error font-medium">{{ form.errors.file }}</p>
                </div>

                <pre v-if="form.errors.baris" class="alert alert-error max-h-48 overflow-y-auto whitespace-pre-wrap leading-relaxed">{{ form.errors.baris }}</pre>
            </div>

            <div class="mt-5 flex justify-end gap-2">
                <button type="button" class="btn btn-outline" @click="$emit('tutup')">Batal</button>
                <button type="submit" class="btn btn-primary" :disabled="form.processing">
                    {{ form.processing ? 'Mengimpor...' : 'Impor Soal' }}
                </button>
            </div>
        </form>
    </div>
</template>