<script setup>
import { computed } from 'vue';

const props = defineProps({
    form: { type: Object, required: true },
    terkunci: Boolean,
});

const OPSI = [
    { key: 'acak_soal', label: 'Acak urutan soal', desc: 'Setiap siswa mendapat urutan soal berbeda' },
    { key: 'acak_opsi', label: 'Acak urutan pilihan jawaban', desc: 'Berlaku untuk soal pilihan ganda' },
    { key: 'tampilkan_nilai', label: 'Tampilkan nilai ke siswa setelah selesai', desc: 'Jika mati, nilai baru terlihat setelah guru membukanya' },
];

const opsiTampil = computed(() => OPSI.filter((o) => o.key !== 'acak_opsi' || props.form.komposisi !== 'essay'));
const bobotPg = computed(() => ({ pg: 100, essay: 0 })[props.form.komposisi] ?? props.form.bobot_pg);
</script>

<template>
    <section class="card">
        <h2 class="section-title">Pengaturan dan Pengawasan</h2>

        <div v-if="form.komposisi === 'campuran'" class="mt-5">
            <label for="bobot_pg" class="form-label">Bobot nilai akhir</label>
            <input id="bobot_pg" v-model.number="form.bobot_pg" type="range" min="0" max="100" step="5" :disabled="terkunci" class="w-full accent-indigo-600" />
            <div class="mt-1 flex flex-wrap justify-between gap-2 text-xs font-semibold">
                <span class="text-indigo-700">Pilihan ganda {{ bobotPg }}%</span>
                <span class="text-violet-700">Essay {{ 100 - bobotPg }}%</span>
            </div>
        </div>
        <p v-else class="mt-5 rounded-xl bg-slate-50 p-3 text-xs text-slate-500">
            Nilai akhir sepenuhnya dari {{ form.komposisi === 'pg' ? 'soal pilihan ganda' : 'soal essay' }} (100%).
        </p>

        <div class="mt-5 space-y-3">
            <label v-for="o in opsiTampil" :key="o.key" class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3 hover:bg-slate-50">
                <input v-model="form[o.key]" type="checkbox" class="size-4 shrink-0 accent-indigo-600" />
                <span>
                    <span class="block text-sm font-medium text-slate-700">{{ o.label }}</span>
                    <span class="block text-xs text-slate-400">{{ o.desc }}</span>
                </span>
            </label>
            <div class="flex items-center gap-3 rounded-xl border border-indigo-100 bg-indigo-50 p-3">
                <input type="checkbox" checked disabled class="size-4 shrink-0" />
                <div>
                    <div class="text-sm font-medium text-indigo-800">Hanya satu kali percobaan</div>
                    <div class="text-xs text-indigo-600">Selalu aktif, siswa tidak bisa mengulang ujian</div>
                </div>
            </div>
        </div>

        <div class="mt-5">
            <label for="batas_pindah" class="form-label">Batas pindah tab / keluar aplikasi</label>
            <div class="flex items-center gap-3">
                <input id="batas_pindah" v-model.number="form.batas_pindah" type="number" min="0" max="10" class="form-input !w-24" :class="{ 'form-input-error': form.errors.batas_pindah }" />
                <span class="text-xs text-slate-400">
                    {{ form.batas_pindah === 0 ? 'Dicatat saja, ujian tidak otomatis dikumpulkan' : `Ujian otomatis dikumpulkan setelah ${form.batas_pindah}x pindah tab` }}
                </span>
            </div>
            <p v-if="form.errors.batas_pindah" class="form-error">{{ form.errors.batas_pindah }}</p>
        </div>
    </section>
</template>