<script setup>
defineProps({ form: { type: Object, required: true } });
</script>

<template>
    <section class="card">
        <div class="card-header">
            <div>
                <h2 class="section-title">Terbitkan</h2>
                <p class="subtitle">Materi draft hanya terlihat oleh guru, belum muncul di siswa</p>
            </div>
            <button
                type="button"
                role="switch"
                class="toggle"
                :class="{ 'toggle-on': form.diterbitkan }"
                :aria-checked="Boolean(form.diterbitkan)"
                aria-label="Terbitkan materi"
                @click="form.diterbitkan = !form.diterbitkan"
            >
                <span class="toggle-knob"></span>
            </button>
        </div>
        <span class="tag mt-3" :class="form.diterbitkan ? 'tone-emerald' : 'bg-slate-100 text-slate-500'">
            {{ form.diterbitkan ? 'Langsung terbit' : 'Simpan sebagai draft' }}
        </span>
    </section>
</template>