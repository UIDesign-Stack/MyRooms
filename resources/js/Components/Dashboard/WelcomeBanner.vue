<script setup>
defineProps({ isAdmin: Boolean });
</script>

<template>
    <section class="banner">
        <div class="relative z-10 max-w-xl">
            <div class="banner-badge">
                <span class="dot bg-emerald-400"></span>
                {{ isAdmin ? 'Administrator & Guru' : 'Siswa' }}
            </div>
            <h2 class="banner-title">Selamat Datang di MyRooms!</h2>
            <p class="banner-text">
                {{ isAdmin
                    ? 'Kelola aktivitas akademik, pantau perkembangan siswa, dan akses seluruh kebutuhan pembelajaran melalui satu dashboard.'
                    : 'Akses materi, tugas, ujian, dan nilai Anda melalui satu dashboard.' }}
            </p>
        </div>

        <div class="banner-decor -right-10 -top-20 size-72 rounded-full border-[35px] border-white/10"></div>
        <div class="banner-decor -bottom-32 right-36 size-64 rounded-full bg-white/10"></div>
        <div class="banner-decor right-12 top-8 hidden text-8xl font-black text-white/10 lg:block">M</div>
    </section>
</template>