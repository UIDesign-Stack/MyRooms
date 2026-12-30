<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({ shortcuts: { type: Array, required: true } });
</script>

<template>
    <section>
        <div class="mb-4">
            <h3 class="section-title">Akses Cepat</h3>
            <p class="subtitle">Pintasan untuk aktivitas pembelajaran</p>
        </div>

        <div class="grid-shortcuts">
            <Link v-for="item in shortcuts" :key="item.label" :href="route(item.route)" class="card card-hover group">
                <div class="icon-box transition group-hover:scale-110" :class="item.tone">{{ item.icon }}</div>
                <div class="mt-4 text-sm font-bold text-slate-700">{{ item.label }}</div>
                <div class="subtitle">{{ item.desc }}</div>
            </Link>
        </div>
    </section>
</template>