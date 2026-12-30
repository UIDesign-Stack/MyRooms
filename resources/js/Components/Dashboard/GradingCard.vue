<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({ items: { type: Array, required: true } });

const totalPending = computed(() =>
    props.items.reduce((sum, item) => sum + Number(item.jumlah || 0), 0),
);
</script>

<template>
    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="section-title">Perlu Penilaian</h3>
                <p class="subtitle">Tugas dan ujian yang menunggu penilaian</p>
            </div>
            <div class="icon-box tone-violet">✎</div>
        </div>

        <div class="mt-6 space-y-3">
            <component
                :is="item.url ? Link : 'div'"
                v-for="(item, i) in items"
                :key="i"
                v-bind="item.url ? { href: item.url } : {}"
                class="list-item"
                :class="{ 'list-link': item.url }"
            >
                <div class="icon-box tone-indigo font-bold">{{ item.tipe === 'Essay' ? 'E' : 'T' }}</div>
                <div class="min-w-0 flex-1">
                    <h4 class="list-title">{{ item.judul }}</h4>
                    <p class="subtitle">{{ item.tipe }}</p>
                </div>
                <div class="shrink-0 text-right">
                    <div class="score">{{ item.jumlah }}</div>
                    <div class="text-[10px] text-slate-400">Menunggu</div>
                </div>
            </component>

            <div v-if="!items.length" class="empty-state">
                <div class="text-3xl text-slate-300">✓</div>
                <p class="mt-3 text-sm font-semibold text-slate-600">Semua penilaian selesai</p>
                <p class="subtitle">Tidak ada tugas yang menunggu penilaian.</p>
            </div>
        </div>

        <div class="card-header mt-5 border-t border-slate-100 pt-4">
            <span class="text-xs text-slate-400">Total menunggu penilaian</span>
            <span class="text-sm font-bold text-indigo-600">{{ totalPending }} pekerjaan</span>
        </div>
    </div>
</template>