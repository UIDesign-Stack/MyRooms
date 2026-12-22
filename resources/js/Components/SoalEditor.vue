<script setup>
import { ref, computed } from 'vue';

// Mengedit satu soal (pilihan ganda atau essay). Objek soal diubah langsung oleh komponen ini.
const props = defineProps({
    soal: { type: Object, required: true },
    errors: { type: Object, default: () => ({}) },
    disabled: { type: Boolean, default: false },
    uji: { type: Boolean, default: false },
    contoh: { type: Boolean, default: false },
    grup: { type: String, default: 'kunci' },
});

const huruf = ['A', 'B', 'C', 'D', 'E'];
const kataBaru = ref('');
const ujiTeks = ref('');

function tambahOpsi() {
    if (props.soal.opsi.length < 5) props.soal.opsi.push('');
}

function hapusOpsi(i) {
    if (props.soal.opsi.length <= 2) return;
    props.soal.opsi.splice(i, 1);
    if (props.soal.kunci === i) props.soal.kunci = null;
    else if (props.soal.kunci !== null && props.soal.kunci > i) props.soal.kunci--;
}

function tambahKata() {
    const k = kataBaru.value.trim().toLowerCase();
    if (k && !props.soal.kata.includes(k)) props.soal.kata.push(k);
    kataBaru.value = '';
}

function hapusKata(i) {
    props.soal.kata.splice(i, 1);
}

// Skor awal essay: kata kunci cocok / total kata kunci x poin
const hasilUji = computed(() => {
    const cocok = props.soal.kata.filter((k) => ujiTeks.value.toLowerCase().includes(k));
    const p = props.soal.kata.length ? cocok.length / props.soal.kata.length : 0;
    return { cocok, skor: Math.round(p * (props.soal.bobot || 0) * 10) / 10 };
});

const input = (err) =>
    'w-full rounded-xl border px-3 py-2.5 text-sm focus:outline-none focus:ring-2 disabled:bg-slate-50 disabled:text-slate-500 ' +
    (err
        ? 'border-rose-300 focus:border-rose-400 focus:ring-rose-100'
        : 'border-slate-200 focus:border-indigo-400 focus:ring-indigo-100');
const label = 'mb-1.5 block text-xs font-semibold text-slate-500';
</script>

<template>
    <div>
        <div class="grid gap-3 sm:grid-cols-[1fr_110px]">
            <div>
                <label :class="label">Pertanyaan <span class="text-rose-500">*</span></label>
                <textarea
                    v-model="soal.pertanyaan"
                    rows="3"
                    maxlength="5000"
                    placeholder="Tulis pertanyaan di sini..."
                    :disabled="disabled"
                    :class="input(errors.pertanyaan)"
                ></textarea>
                <p v-if="errors.pertanyaan" class="mt-1 text-xs text-rose-600">{{ errors.pertanyaan }}</p>
            </div>
            <div>
                <label :class="label">Poin <span class="text-rose-500">*</span></label>
                <input v-model.number="soal.bobot" type="number" min="1" :disabled="disabled" :class="input(errors.bobot)" />
                <p v-if="errors.bobot" class="mt-1 text-xs text-rose-600">{{ errors.bobot }}</p>
            </div>
        </div>

        <!-- Pilihan ganda -->
        <div v-if="soal.tipe === 'pg'" class="mt-4">
            <label :class="label">Pilihan jawaban (klik bulatan untuk jawaban benar)</label>
            <div class="space-y-2.5">
                <div v-for="(o, i) in soal.opsi" :key="i" class="flex items-center gap-3">
                    <input v-model="soal.kunci" type="radio" :name="grup" :value="i" :disabled="disabled" class="h-5 w-5 shrink-0 accent-emerald-500" />
                    <span class="w-5 shrink-0 text-sm font-bold" :class="soal.kunci === i ? 'text-emerald-600' : 'text-slate-400'">{{ huruf[i] }}</span>
                    <input v-model="soal.opsi[i]" type="text" maxlength="500" :placeholder="`Pilihan ${huruf[i]}`" :disabled="disabled" :class="input(errors.opsi && !String(o ?? '').trim())" />
                    <button
                        v-if="!disabled"
                        type="button"
                        class="shrink-0 text-lg leading-none text-slate-300 hover:text-rose-500 disabled:opacity-30"
                        :disabled="soal.opsi.length <= 2"
                        @click="hapusOpsi(i)"
                    >×</button>
                </div>
            </div>
            <button v-if="!disabled && soal.opsi.length < 5" type="button" class="mt-3 text-xs font-semibold text-indigo-600 hover:underline" @click="tambahOpsi">+ Tambah pilihan</button>
            <p v-if="errors.opsi" class="mt-2 text-xs text-rose-600">{{ errors.opsi }}</p>
            <p v-if="errors.kunci" class="mt-2 text-xs text-rose-600">{{ errors.kunci }}</p>
        </div>

        <!-- Essay -->
        <div v-else class="mt-4">
            <div v-if="contoh" class="mb-4">
                <label :class="label">Contoh jawaban ideal (opsional, hanya dilihat guru)</label>
                <textarea v-model="soal.contoh_jawaban" rows="3" maxlength="5000" :disabled="disabled" :class="input()"></textarea>
            </div>

            <label :class="label">Kata kunci untuk skor otomatis <span class="text-rose-500">*</span></label>
            <div v-if="!disabled" class="flex gap-2">
                <input
                    v-model="kataBaru"
                    type="text"
                    maxlength="100"
                    placeholder="Ketik kata kunci lalu tekan Enter"
                    :class="input(errors.kata)"
                    @keydown.enter.prevent="tambahKata"
                />
                <button type="button" class="shrink-0 rounded-xl border border-violet-200 bg-violet-50 px-4 text-sm font-semibold text-violet-700 hover:bg-violet-100" @click="tambahKata">Tambah</button>
            </div>
            <div class="mt-2.5 flex flex-wrap gap-2">
                <span v-for="(k, i) in soal.kata" :key="k" class="flex items-center gap-1.5 rounded-lg bg-violet-100 px-3 py-1.5 text-xs font-semibold text-violet-700">
                    {{ k }}
                    <button v-if="!disabled" type="button" class="text-violet-400 hover:text-rose-500" @click="hapusKata(i)">×</button>
                </span>
                <span v-if="!soal.kata.length" class="text-xs text-slate-400">Belum ada kata kunci.</span>
            </div>
            <p v-if="errors.kata" class="mt-2 text-xs text-rose-600">{{ errors.kata }}</p>
            <p v-else class="mt-2 text-[11px] text-slate-400">Skor awal = kata kunci cocok ÷ total kata kunci × poin. Guru tetap bisa mengoreksi.</p>

            <!-- Uji skor -->
            <div v-if="uji" class="mt-4 rounded-xl border border-dashed border-slate-300 p-4">
                <div class="text-sm font-bold text-slate-700">Uji skor otomatis</div>
                <p class="text-xs text-slate-400">Ketik jawaban contoh siswa untuk melihat skor yang dihasilkan</p>
                <textarea v-model="ujiTeks" rows="2" placeholder="Ketik jawaban contoh siswa..." :class="input()" class="mt-3"></textarea>
                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <span
                        v-for="k in soal.kata"
                        :key="k"
                        class="rounded-lg px-3 py-1 text-xs font-semibold"
                        :class="hasilUji.cocok.includes(k) ? 'bg-emerald-500 text-white' : 'bg-slate-100 text-slate-400'"
                    >{{ k }}</span>
                    <span class="ml-auto rounded-lg bg-indigo-50 px-3 py-1.5 text-sm font-bold text-indigo-700">Skor: {{ hasilUji.skor }} / {{ soal.bobot || 0 }}</span>
                </div>
            </div>
        </div>
    </div>
</template>
