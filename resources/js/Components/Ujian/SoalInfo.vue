<script setup>
defineProps({
    soal: { type: Object, required: true },
    nomor: { type: Number, required: true },
    rata: { type: Number, required: true },
});
</script>

<template>
    <section class="card">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0 flex-1">
                <div class="text-xs font-semibold uppercase tracking-wide text-violet-600">Soal {{ nomor }} · {{ soal.bobot }} poin</div>
                <h3 class="mt-1 break-words font-bold text-slate-800">{{ soal.pertanyaan }}</h3>
            </div>
            <div class="rounded-xl bg-emerald-50 px-4 py-2 text-center text-emerald-700">
                <div class="text-xl font-extrabold">{{ rata }}</div>
                <div class="text-[11px]">Rata-rata</div>
            </div>
        </div>
        <div class="mt-3 flex flex-wrap items-center gap-2">
            <span class="text-xs text-slate-400">Kata kunci:</span>
            <span v-for="k in soal.kata" :key="k" class="tag tone-violet">{{ k }}</span>
        </div>
    </section>
</template>