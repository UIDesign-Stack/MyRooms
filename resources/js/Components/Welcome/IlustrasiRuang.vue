<script setup>
defineProps({ id: { type: String, required: true } });
</script>

<template>
    <svg viewBox="0 0 100 100" preserveAspectRatio="xMidYMid meet" aria-hidden="true">
        <g v-if="id === 'kelas'">
            <rect x="12" y="8" width="76" height="42" rx="3" fill="#27586b" stroke="#8b5a3c" stroke-width="4" />
            <text x="50" y="34" text-anchor="middle" font-size="10" fill="#fff">Halo!</text>
            <path d="M50 38c-14 0-19 11-19 22 0 9-5 17-9 23q28 11 56 0c-4-6-9-14-9-23 0-11-5-22-19-22z" fill="#fff" stroke="#b6c2d9" stroke-width="1.5" />
            <ellipse cx="50" cy="58" rx="12" ry="13" fill="#f6c3a0" />
            <path d="M45 56v3M55 56v3M45 64q5 4 10 0" fill="none" stroke="#2d2350" stroke-width="2" stroke-linecap="round" />
            <path d="M18 85h64v7H18z" fill="#a85d5d" />
        </g>
        <g v-else-if="id === 'tugas'">
            <rect x="24" y="14" width="52" height="68" rx="5" fill="#fff" />
            <rect x="38" y="9" width="24" height="11" rx="4" fill="#38305f" />
            <path d="M32 35l4 4 7-8M32 53l4 4 7-8" fill="none" stroke="#2fae7a" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" />
            <path d="M49 37h19M49 55h19M32 70h36" stroke="#c5cbe0" stroke-width="4" stroke-linecap="round" />
        </g>
        <g v-else>
            <path d="M50 10l11 23 25 3-18 17 5 25-23-13-23 13 5-25-18-17 25-3z" fill="#ffc22e" stroke="#e59a00" stroke-width="3" stroke-linejoin="round" />
            <path d="M42 46v4M58 46v4M42 57q8 7 16 0" fill="none" stroke="#38305f" stroke-width="3" stroke-linecap="round" />
        </g>
    </svg>
</template>