<script setup>
import FormField from '@/Components/FormField.vue';
import { formatUkuran } from '@/utils/materi';

const props = defineProps({
    form: { type: Object, required: true },
    materi: { type: Object, default: null },
});

const JENIS = [
    { value: 'file', label: 'Upload File', desc: 'PDF atau Word', icon: '▣' },
    { value: 'link', label: 'Link', desc: 'YouTube, Drive, dan lainnya', icon: '↗' },
    { value: 'teks', label: 'Tulis di Web', desc: 'Ketik materi langsung', icon: '✎' },
];

function pilihFile(event) {
    props.form.file = event.target.files[0] ?? null;
}
</script>

<template>
    <section class="card">
        <h2 class="section-title">Isi Materi</h2>
        <p class="subtitle">Pilih bentuk materi</p>

        <div class="mt-4 grid gap-3 sm:grid-cols-3">
            <button
                v-for="j in JENIS"
                :key="j.value"
                type="button"
                class="choice !block"
                :class="{ 'choice-active': form.jenis === j.value }"
                :aria-pressed="form.jenis === j.value"
                @click="form.jenis = j.value"
            >
                <span class="block text-2xl">{{ j.icon }}</span>
                <span class="mt-2 block font-bold">{{ j.label }}</span>
                <span class="block text-xs font-normal text-slate-400">{{ j.desc }}</span>
            </button>
        </div>

        <div v-if="form.jenis === 'file'" class="mt-5">
            <div v-if="materi?.jenis === 'file' && materi.file_nama && !form.file" class="file-row mb-3">
                <div class="icon-box bg-rose-50 text-rose-600">▣</div>
                <div class="min-w-0 flex-1">
                    <div class="list-title">{{ materi.file_nama }}</div>
                    <div class="subtitle">File saat ini · {{ formatUkuran(materi.file_ukuran) }}</div>
                </div>
            </div>

            <label v-if="!form.file" class="dropzone" :class="{ '!border-rose-300': form.errors.file }">
                <span class="text-3xl text-slate-300">▣</span>
                <span class="mt-2 text-sm font-semibold text-slate-600">
                    {{ materi?.file_nama ? 'Klik untuk mengganti file' : 'Klik untuk memilih file' }}
                </span>
                <span class="subtitle">PDF, DOC, atau DOCX, maksimal 10 MB</span>
                <input type="file" accept=".pdf,.doc,.docx" class="sr-only" @change="pilihFile" />
            </label>

            <div v-else class="file-row !border-indigo-200 !bg-indigo-50">
                <div class="icon-box bg-white text-indigo-600">▣</div>
                <div class="min-w-0 flex-1">
                    <div class="list-title">{{ form.file.name }}</div>
                    <div class="subtitle">{{ formatUkuran(form.file.size) }} · file baru</div>
                </div>
                <button type="button" class="text-xs font-semibold text-rose-600 hover:underline" @click="form.file = null">Batal</button>
            </div>

            <p v-if="form.errors.file" class="form-error">{{ form.errors.file }}</p>
            <p class="subtitle mt-2">File Word dikonversi ke PDF di server supaya tampil rapi di HP siswa.</p>
        </div>

        <FormField
            v-if="form.jenis === 'link'"
            label="Alamat link"
            required
            :error="form.errors.url"
            hint="Siswa hanya akan melihat tautan ini dan membukanya di browser."
            class="mt-5"
        >
            <input v-model="form.url" type="url" placeholder="https://..." class="form-input" :class="{ 'form-input-error': form.errors.url }" />
        </FormField>

        <FormField v-if="form.jenis === 'teks'" label="Isi materi" required :error="form.errors.isi" class="mt-5">
            <textarea v-model="form.isi" rows="12" placeholder="Tulis materi di sini..." class="form-input" :class="{ 'form-input-error': form.errors.isi }"></textarea>
        </FormField>
    </section>
</template>