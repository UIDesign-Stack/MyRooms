<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    form: { type: Object, required: true },
    kelasList: { type: Array, required: true },
});

const semuaDipilih = computed(() => props.form.kelas_ids.length === props.kelasList.length);

function toggleKelas(id) {
    const ids = props.form.kelas_ids;
    props.form.kelas_ids = ids.includes(id) ? ids.filter((item) => item !== id) : [...ids, id];
}

function pilihSemua() {
    props.form.kelas_ids = semuaDipilih.value ? [] : props.kelasList.map((k) => k.id);
}
</script>

<template>
    <section class="card" :class="{ '!border-rose-300': form.errors.kelas_ids }">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h2 class="section-title">Kelas yang Diajar <span class="text-rose-500">*</span></h2>
                <p class="subtitle">Pilih satu atau lebih kelas untuk mapel ini</p>
            </div>
            <button v-if="kelasList.length" type="button" class="shrink-0 text-xs font-semibold text-indigo-600 hover:underline" @click="pilihSemua">
                {{ semuaDipilih ? 'Batal pilih semua' : 'Pilih semua' }}
            </button>
        </div>

        <div v-if="kelasList.length" class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
            <button
                v-for="k in kelasList"
                :key="k.id"
                type="button"
                class="choice"
                :class="{ 'choice-active': form.kelas_ids.includes(k.id) }"
                :aria-pressed="form.kelas_ids.includes(k.id)"
                @click="toggleKelas(k.id)"
            >
                {{ k.nama }}
                <span v-if="form.kelas_ids.includes(k.id)">✓</span>
            </button>
        </div>
        <p v-else class="mt-4 rounded-xl bg-amber-50 p-3 text-xs text-amber-700">
            Belum ada kelas. Tambahkan dulu di menu
            <Link :href="route('admin.kelas.index')" class="font-semibold underline">Kelas</Link>.
        </p>

        <p v-if="form.errors.kelas_ids" class="form-error mt-3">{{ form.errors.kelas_ids }}</p>
        <p v-else class="subtitle mt-3">{{ form.kelas_ids.length }} kelas dipilih</p>
    </section>
</template>