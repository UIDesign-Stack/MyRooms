<script setup>
const props = defineProps({
    form: { type: Object, required: true },
    namaLama: { type: String, default: null },
});

function pilihLampiran(event) {
    props.form.lampiran = event.target.files[0] ?? null;
    if (props.form.lampiran) props.form.hapus_lampiran = false;
}
</script>

<template>
    <div>
        <span class="form-label">Lampiran (opsional)</span>

        <div v-if="namaLama && !form.hapus_lampiran && !form.lampiran" class="file-row mb-2">
            <span class="text-xl text-slate-400">▣</span>
            <span class="min-w-0 flex-1 truncate text-sm text-slate-600">{{ namaLama }} <span class="text-xs text-slate-400">(lampiran saat ini)</span></span>
            <button type="button" class="text-xs font-semibold text-rose-600 hover:underline" @click="form.hapus_lampiran = true">Hapus</button>
        </div>
        <p v-if="form.hapus_lampiran" class="mb-2 rounded-xl bg-amber-50 p-3 text-xs text-amber-700">
            Lampiran akan dihapus saat disimpan.
            <button type="button" class="font-semibold underline" @click="form.hapus_lampiran = false">Batalkan</button>
        </p>

        <label class="dropzone !py-4" :class="{ '!border-rose-300': form.errors.lampiran }">
            <span class="max-w-full break-words text-sm text-slate-500">
                ▣ {{ form.lampiran?.name || 'Klik untuk melampirkan file (PDF, Word, atau gambar, maks 10 MB)' }}
            </span>
            <input type="file" class="sr-only" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" @change="pilihLampiran" />
        </label>
        <p v-if="form.errors.lampiran" class="form-error">{{ form.errors.lampiran }}</p>
    </div>
</template>