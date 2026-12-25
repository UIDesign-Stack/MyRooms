<script setup>
defineProps({ status: { type: String, required: true } });
const kulit = { hadir: '#fcd34d', izin: '#fdba74', sakit: '#bfdbfe', alpa: '#fca5a5' };
</script>

<template>
    <svg viewBox="0 0 120 120" aria-hidden="true">
        <ellipse cx="60" cy="112" rx="30" ry="5" fill="#e2e8f0" />

        <g :class="status">
            <circle cx="60" cy="62" r="40" :fill="kulit[status]" />

            <!-- Hadir: tersenyum, melompat, dan melambai -->
            <template v-if="status === 'hadir'">
                <path d="M42 54q6-8 12 0M66 54q6-8 12 0" class="garis" />
                <path d="M42 70q18 24 36 0z" fill="#7f1d1d" />
                <circle class="lambai" cx="104" cy="50" r="10" fill="#fbbf24" />
            </template>

            <!-- Izin: membawa surat -->
            <template v-else-if="status === 'izin'">
                <circle cx="48" cy="52" r="4" fill="#1f2937" />
                <circle cx="72" cy="52" r="4" fill="#1f2937" />
                <path d="M50 68q10 8 20 0" class="garis" />
                <g class="surat">
                    <rect x="38" y="80" width="44" height="28" rx="3" fill="#fff" stroke="#d97706" stroke-width="3" />
                    <path d="M39 82l21 16 21-16" fill="none" stroke="#d97706" stroke-width="3" />
                </g>
            </template>

            <!-- Sakit: kompres dan termometer -->
            <template v-else-if="status === 'sakit'">
                <rect x="38" y="24" width="44" height="14" rx="7" fill="#fff" stroke="#0284c7" stroke-width="3" />
                <path d="M42 56h12M66 56h12" class="garis" />
                <path d="M48 80q12-10 24 0" class="garis" />
                <g transform="rotate(-25 78 80)">
                    <rect x="72" y="76" width="34" height="8" rx="4" fill="#fff" stroke="#64748b" stroke-width="2" />
                    <rect class="suhu" x="76" y="78" width="24" height="4" rx="2" fill="#ef4444" />
                </g>
            </template>

            <!-- Alpa: bingung, tanda tanya melayang -->
            <template v-else>
                <path d="M40 46l14 6M80 46l-14 6" class="garis" />
                <circle cx="48" cy="60" r="4" fill="#1f2937" />
                <circle cx="72" cy="60" r="4" fill="#1f2937" />
                <path d="M46 82q14-12 28 0" class="garis" />
                <text class="tanya" x="94" y="30" font-size="30" font-weight="800" fill="#e11d48">?</text>
            </template>
        </g>
    </svg>
</template>

<style scoped>
.garis { fill: none; stroke: #1f2937; stroke-width: 4; stroke-linecap: round; }
g, .lambai, .surat, .suhu, .tanya { transform-box: fill-box; transform-origin: center; }
.hadir { animation: lompat 1s ease-in-out infinite; }
.lambai { animation: lambai 0.6s ease-in-out infinite alternate; }
.izin .surat { animation: goyang 1.4s ease-in-out infinite alternate; }
.sakit { animation: gigil 2.5s ease-in-out infinite; }
.sakit .suhu { transform-origin: left; animation: naik 1.8s ease-in-out infinite alternate; }
.alpa { animation: geleng 2s ease-in-out infinite; }
.alpa .tanya { animation: lompat 1.2s ease-in-out infinite; }

@keyframes lompat { 50% { transform: translateY(-8px); } }
@keyframes lambai { to { transform: translateY(-12px); } }
@keyframes goyang { from { transform: rotate(-7deg); } to { transform: rotate(7deg); } }
@keyframes gigil { 0%, 70%, 100% { transform: translateX(0); } 75%, 85% { transform: translateX(-3px); } 80%, 90% { transform: translateX(3px); } }
@keyframes naik { from { transform: scaleX(0.3); } }
@keyframes geleng { 25% { transform: rotate(-6deg); } 75% { transform: rotate(6deg); } }

@media (prefers-reduced-motion: reduce) { * { animation: none !important; } }
</style>