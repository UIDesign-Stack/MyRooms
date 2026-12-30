<script setup>
defineProps({
    opsi: { type: Array, required: true },
    disabled: Boolean,
    error: String,
});

const dipilih = defineModel({ type: Array, required: true });

function toggle(id) {
    dipilih.value = dipilih.value.includes(id) ? dipilih.value.filter((item) => item !== id) : [...dipilih.value, id];
}
</script>

<template>
    <div>
        <span class="form-label">Untuk kelas <span class="text-rose-500">*</span></span>
        <div v-if="opsi.length" class="flex flex-wrap gap-2">
            <button
                v-for="k in opsi"
                :key="k.id"
                type="button"
                :disabled="disabled"
                class="choice !py-2 disabled:cursor-not-allowed"
                :class="{ 'choice-active': dipilih.includes(k.id), '!border-rose-300': error && !dipilih.includes(k.id) }"
                :aria-pressed="dipilih.includes(k.id)"
                @click="toggle(k.id)"
            >{{ k.nama }}</button>
        </div>
        <p v-else class="rounded-xl bg-slate-50 p-3 text-xs text-slate-500">Pilih mata pelajaran dulu untuk melihat kelas yang diajar.</p>
        <p v-if="error" class="form-error">{{ error }}</p>
    </div>
</template>