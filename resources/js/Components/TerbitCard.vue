<script setup>
defineProps({
    keterangan: { type: String, required: true },
    labelAktif: { type: String, default: 'Langsung terbit' },
});

const aktif = defineModel({ type: [Boolean, Number] });
</script>

<template>
    <section class="card">
        <div class="card-header">
            <div>
                <h2 class="section-title">Terbitkan</h2>
                <p class="subtitle">{{ keterangan }}</p>
            </div>
            <button type="button" role="switch" class="toggle" :class="{ 'toggle-on': aktif }" :aria-checked="Boolean(aktif)" aria-label="Terbitkan" @click="aktif = !aktif">
                <span class="toggle-knob"></span>
            </button>
        </div>
        <span class="tag mt-3" :class="aktif ? 'tone-emerald' : 'bg-slate-100 text-slate-500'">
            {{ aktif ? labelAktif : 'Simpan sebagai draft' }}
        </span>
    </section>
</template>