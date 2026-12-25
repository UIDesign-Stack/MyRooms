<script setup>
import { ref, computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

const user = computed(() => usePage().props.auth?.user ?? {});
const roles = computed(() => usePage().props.auth?.roles ?? []);
const permissions = computed(() => usePage().props.auth?.permissions ?? []);
const flash = computed(() => usePage().props.flash ?? {});
const open = ref(false);

const isAdmin = computed(() => roles.value.includes('admin'));
const roleLabel = computed(() => (isAdmin.value ? 'Administrator' : 'Siswa'));

const allMenu = [
    { label: 'Dashboard', route: 'dashboard', icon: '▦' },
    { group: 'DATA MASTER' },
    { label: 'Semester', route: 'admin.semester.index', icon: '◷', can: 'semester.kelola' },
    { label: 'Kelas', route: 'admin.kelas.index', icon: '▤', can: 'kelas.kelola' },
    { label: 'Siswa', route: 'admin.siswa.index', icon: '♙', can: 'siswa.kelola' },
    { label: 'Mata Pelajaran', route: 'admin.mapel.index', icon: '▧', can: 'mapel.kelola' },
    { group: 'PEMBELAJARAN' },
    { label: 'Absensi', route: 'admin.absensi.index', icon: '✓', can: 'absensi.input' },
    { label: 'Materi', route: 'admin.materi.index', icon: '▣', can: 'materi.kelola' },
    { label: 'Tugas', route: 'admin.tugas.index', icon: '▤', can: 'tugas.kelola' },
    { label: 'Ujian', route: 'admin.ujian.index', icon: '✎', can: 'ujian.kelola' },
    // Menu siswa (route belum ada, tampil sebagai "Segera")
    { label: 'Materi', route: 'siswa.materi.index', icon: '▣', can: 'materi.lihat', cannot: 'materi.kelola' },
    { label: 'Tugas', route: 'siswa.tugas.index', icon: '▤', can: 'tugas.lihat' },
    { label: 'Ujian', route: 'siswa.ujian.index', icon: '✎', can: 'ujian.kerjakan' },
    { label: 'Nilai Saya', route: 'siswa.nilai.index', icon: '▥', can: 'nilai.lihat-sendiri' },
    { label: 'Absensi Saya', route: 'siswa.absensi.index', icon: '✓', can: 'absensi.lihat-sendiri' },
    { group: 'LAPORAN' },
    { label: 'Rekap & Laporan', icon: '▥', can: 'laporan.absensi' },
    { group: 'SISTEM' },
    { label: 'Pengaturan', route: 'admin.pengaturan.edit', icon: '⚙', role: 'admin' },
];

const allowed = (item) =>
    (!item.can || permissions.value.includes(item.can)) &&
    (!item.cannot || !permissions.value.includes(item.cannot)) &&
    (!item.role || roles.value.includes(item.role));

// Judul grup hanya tampil jika ada menu yang boleh diakses di bawahnya
const menu = computed(() => {
    const result = [];
    let group = null;

    for (const item of allMenu) {
        if (item.group) {
            group = item;
        } else if (allowed(item)) {
            if (group) {
                result.push(group);
                group = null;
            }
            result.push(item);
        }
    }

    return result;
});

const initials = computed(() => {
    return (user.value.name || 'Admin')
        .split(' ')
        .map(word => word[0])
        .slice(0, 2)
        .join('')
        .toUpperCase();
});
</script>

<template>
    <div class="min-h-screen bg-slate-100">

        <!-- Mobile Overlay -->
        <div
            v-if="open"
            class="fixed inset-0 z-40 bg-slate-950/60 backdrop-blur-sm lg:hidden"
            @click="open = false"
        ></div>

        <!-- Sidebar -->
        <aside
            class="fixed inset-y-0 left-0 z-50 flex w-72 flex-col bg-slate-950 text-white shadow-2xl transition-transform duration-300 lg:translate-x-0"
            :class="open ? 'translate-x-0' : '-translate-x-full'"
        >
            <!-- Brand -->
            <div class="flex h-20 shrink-0 items-center gap-3 border-b border-white/10 px-6">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-500 text-xl font-black shadow-lg shadow-indigo-500/30">
                    M
                </div>

                <div>
                    <div class="text-xl font-bold tracking-wide">MyRooms</div>
                    <div class="text-xs text-slate-400">
                        School Management System
                    </div>
                </div>

                <button
                    class="ml-auto text-xl text-slate-400 lg:hidden"
                    @click="open = false"
                >
                    ×
                </button>
            </div>

            <!-- Navigation -->
            <nav class="sidebar-nav mt-6 flex-1 space-y-1 overflow-y-auto px-4 pb-6">
                <template v-for="(item, i) in menu" :key="i">

                    <div
                        v-if="item.group"
                        class="mb-2 mt-7 px-3 text-[10px] font-bold tracking-[0.18em] text-slate-500"
                    >
                        {{ item.group }}
                    </div>

                    <Link
                        v-else-if="item.route"
                        :href="route(item.route)"
                        @click="open = false"
                        class="group flex items-center gap-3 rounded-xl px-3 py-3 text-sm transition-all duration-200"
                        :class="route().current(item.route)
                            ? 'bg-indigo-600 font-semibold text-white shadow-lg shadow-indigo-900/40'
                            : 'text-slate-400 hover:bg-white/10 hover:text-white'"
                    >
                        <span
                            class="flex h-8 w-8 items-center justify-center rounded-lg text-lg"
                            :class="route().current(item.route)
                                ? 'bg-white/15'
                                : 'bg-white/5 group-hover:bg-white/10'"
                        >
                            {{ item.icon }}
                        </span>

                        {{ item.label }}

                        <span
                            v-if="route().current(item.route)"
                            class="ml-auto h-2 w-2 rounded-full bg-white"
                        ></span>
                    </Link>

                    <div
                        v-else
                        class="flex cursor-not-allowed items-center gap-3 rounded-xl px-3 py-3 text-sm text-slate-500"
                    >
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/5 text-lg">
                            {{ item.icon }}
                        </span>

                        <span>{{ item.label }}</span>

                        <span class="ml-auto rounded-md bg-white/5 px-2 py-1 text-[9px]">
                            Segera
                        </span>
                    </div>

                </template>
            </nav>

            <!-- Sidebar Footer -->
            <div class="shrink-0 border-t border-white/10 p-4">
                <div class="mb-3 rounded-xl bg-gradient-to-r from-indigo-600/20 to-violet-600/20 p-3">
                    <div class="text-xs font-semibold text-indigo-300">
                        MyRooms Platform
                    </div>
                    <div class="mt-1 text-[10px] text-slate-400">
                        Sistem Informasi Akademik
                    </div>
                </div>

                <div class="text-center text-[10px] text-slate-500">
                    © {{ new Date().getFullYear() }} MyRooms
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <div class="min-h-screen transition-all duration-300 lg:pl-72">

            <!-- Header -->
            <header class="sticky top-0 z-30 flex h-20 items-center border-b border-slate-200 bg-white/90 px-4 shadow-sm backdrop-blur-xl sm:px-7">

                <button
                    class="mr-4 flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 text-xl text-slate-600 hover:bg-slate-100 lg:hidden"
                    @click="open = true"
                >
                    ☰
                </button>

                <div>
                    <h1 class="text-lg font-bold text-slate-800">
                        <slot name="title">Dashboard</slot>
                    </h1>
                    <p class="hidden text-xs text-slate-400 sm:block">
                        Selamat datang di MyRooms
                    </p>
                </div>

                <div class="ml-auto flex items-center gap-3">
                    <div class="hidden text-right sm:block">
                        <div class="text-sm font-semibold text-slate-700">
                            {{ user.name || roleLabel }}
                        </div>
                        <div class="text-xs text-slate-400">
                            {{ roleLabel }}
                        </div>
                    </div>

                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-100 font-bold text-indigo-700">
                        {{ initials }}
                    </div>

                    <div class="mx-1 hidden h-8 w-px bg-slate-200 sm:block"></div>

                    <Link
                        :href="route('logout')"
                        method="post"
                        as="button"
                        class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600"
                    >
                        Keluar
                    </Link>
                </div>
            </header>

            <!-- Page Content -->
            <main class="p-4 sm:p-6 lg:p-8">
                <div v-if="flash.success" class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-700">✓ {{ flash.success }}</div>
                <div v-if="flash.error" class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">{{ flash.error }}</div>
                <slot />
            </main>
        </div>
    </div>
</template>

<style scoped>
/* Hilangkan scrollbar sidebar tanpa mematikan fungsi scroll */
.sidebar-nav {
    scrollbar-width: none;
    -ms-overflow-style: none;
}

.sidebar-nav::-webkit-scrollbar {
    display: none;
}
</style>