<script setup>
import { STAT_CARDS } from '@/Composables/useDashboard';

defineProps({ stats: { type: Object, required: true } });
</script>

<template>
    <section>
        <div class="section-header">
            <div>
                <h3 class="section-title">Ringkasan Akademik</h3>
                <p class="subtitle">Informasi umum sistem sekolah</p>
            </div>
            <span class="badge">Statistik</span>
        </div>

        <div class="grid-stats">
            <div v-for="(card, index) in STAT_CARDS" :key="card.key" class="card card-hover">
                <div class="card-header">
                    <div class="icon-box" :class="card.tone">{{ card.icon }}</div>
                    <span class="text-xs font-medium text-slate-300">0{{ index + 1 }}</span>
                </div>
                <div class="stat-value">{{ Number(stats[card.key] ?? 0).toLocaleString('id-ID') }}</div>
                <div class="stat-label">{{ card.label }}</div>
                <div class="subtitle">{{ card.description }}</div>
            </div>
        </div>
    </section>
</template>