<script setup>
defineProps({ form: { type: Object, required: true } });
</script>

<template>
    <section class="card">
        <div class="card-header">
            <div>
                <h2 class="section-title">Status</h2>
                <p class="subtitle">Mapel nonaktif tidak tampil di absensi, materi, dan ujian, tapi datanya tetap tersimpan</p>
            </div>
            <button
                type="button"
                role="switch"
                class="toggle"
                :class="{ 'toggle-on': form.aktif }"
                :aria-checked="Boolean(form.aktif)"
                aria-label="Status aktif"
                @click="form.aktif = !form.aktif"
            >
                <span class="toggle-knob"></span>
            </button>
        </div>
        <span class="tag mt-3" :class="form.aktif ? 'tone-emerald' : 'bg-slate-100 text-slate-500'">
            {{ form.aktif ? 'Aktif' : 'Nonaktif' }}
        </span>
    </section>
</template>