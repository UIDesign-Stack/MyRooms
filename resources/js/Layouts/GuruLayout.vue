<script setup>
import { ref, computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import Lonceng from '@/Components/Lonceng.vue';
import Chat from '@/Components/Chat.vue';

const user = computed(() => usePage().props.auth?.user ?? {});
const roles = computed(() => usePage().props.auth?.roles ?? []);
const permissions = computed(() => usePage().props.auth?.permissions ?? []);
const flash = computed(() => usePage().props.flash ?? {});
const open = ref(false);

const isAdmin = computed(() => roles.value.includes('admin'));
const roleLabel = computed(() => (isAdmin.value ? 'Administrator' : 'Siswa'));

const allMenu = [
    { label: 'Dashboard', route: 'dashboard', icon: '▦' },
    { group: 'Data master' },
    { label: 'Semester', route: 'admin.semester.index', icon: '◷', can: 'semester.kelola' },
    { label: 'Kelas', route: 'admin.kelas.index', icon: '▤', can: 'kelas.kelola' },
    { label: 'Siswa', route: 'admin.siswa.index', icon: '♙', can: 'siswa.kelola' },
    { label: 'Mata Pelajaran', route: 'admin.mapel.index', icon: '▧', can: 'mapel.kelola' },
    { group: 'Pembelajaran' },
    { label: 'Absensi', route: 'admin.absensi.index', icon: '✓', can: 'absensi.input' },
    { label: 'Materi', route: 'admin.materi.index', icon: '▣', can: 'materi.kelola' },
    { label: 'Tugas', route: 'admin.tugas.index', icon: '▤', can: 'tugas.kelola' },
    { label: 'Ujian', route: 'admin.ujian.index', icon: '✎', can: 'ujian.kelola' },
    // Menu siswa
    { label: 'Materi', route: 'siswa.materi.index', icon: '▣', can: 'materi.lihat', cannot: 'materi.kelola' },
    { label: 'Tugas', route: 'siswa.tugas.index', icon: '▤', can: 'tugas.lihat' },
    { label: 'Ujian', route: 'siswa.ujian.index', icon: '✎', can: 'ujian.kerjakan' },
    { label: 'Nilai Saya', route: 'siswa.nilai.index', icon: '▥', can: 'nilai.lihat-sendiri' },
    { label: 'Absensi Saya', route: 'siswa.absensi.index', icon: '✓', can: 'absensi.lihat-sendiri' },
    { group: 'Laporan' },
    { label: 'Rekap & Laporan', route: 'admin.laporan.index', icon: '▥', can: 'laporan.absensi' },
    { group: 'Sistem' },
    { label: 'Undangan', route: 'admin.undangan.index', icon: '✉', role: 'admin' },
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

const initials = computed(() =>
    (user.value.name || 'Admin').split(' ').map((word) => word[0]).slice(0, 2).join('').toUpperCase(),
);
</script>

<template>
    <div class="min-h-screen bg-[#f7f3ff]">
        <div v-if="open" class="fixed inset-0 z-40 bg-[#29213b]/50 backdrop-blur-sm lg:hidden" @click="open = false"></div>

        <aside
            class="fixed inset-y-0 left-0 z-50 flex w-72 flex-col border-r border-[#dcc8fb] bg-[#ece0ff] text-[#29213b] transition-transform duration-300 lg:translate-x-0"
            :class="open ? 'translate-x-0 shadow-2xl' : '-translate-x-full'"
        >
            <div class="flex h-20 shrink-0 items-center gap-3 border-b border-[#dcc8fb] bg-white px-5">
                <img src="/images/myrooms-icon.svg" alt="" class="h-11 w-auto" />
                <div>
                    <div class="text-xl font-extrabold">My<span class="text-[#873bee]">Rooms</span></div>
                    <div class="text-xs text-slate-500">School Management System</div>
                </div>
                <button class="ml-auto text-xl text-slate-500 lg:hidden" aria-label="Tutup menu" @click="open = false">×</button>
            </div>

            <nav class="sidebar-nav mt-4 flex-1 space-y-1 overflow-y-auto px-4 pb-6">
                <template v-for="(item, i) in menu" :key="i">
                    <div v-if="item.group" class="mb-2 mt-6 px-3 text-xs font-bold text-[#5b2bcb]">{{ item.group }}</div>

                    <Link
                        v-else-if="item.route"
                        :href="route(item.route)"
                        @click="open = false"
                        class="group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition"
                        :class="route().current(item.route) ? 'bg-[#873bee] font-semibold text-white shadow-md' : 'text-[#4a4060] hover:bg-white/70'"
                    >
                        <span
                            class="flex h-8 w-8 items-center justify-center rounded-lg text-lg"
                            :class="route().current(item.route) ? 'bg-white/20' : 'bg-white text-[#873bee]'"
                        >
                            {{ item.icon }}
                        </span>
                        {{ item.label }}
                    </Link>

                    <div v-else class="flex cursor-not-allowed items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-slate-500">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/60 text-lg">{{ item.icon }}</span>
                        <span>{{ item.label }}</span>
                        <span class="ml-auto rounded-md bg-white/60 px-2 py-1 text-[10px]">Segera</span>
                    </div>
                </template>
            </nav>

            <div class="shrink-0 border-t border-[#dcc8fb] p-4 text-center text-xs text-slate-500">
                © {{ new Date().getFullYear() }} MyRooms
            </div>
        </aside>

        <div class="min-h-screen lg:pl-72">
            <header class="sticky top-0 z-30 flex h-20 items-center border-b border-[#dcc8fb] bg-white/95 px-4 sm:px-7">
                <button
                    class="mr-4 flex h-10 w-10 items-center justify-center rounded-xl border border-[#dcc8fb] text-xl text-[#5b2bcb] lg:hidden"
                    aria-label="Buka menu"
                    @click="open = true"
                >
                    ☰
                </button>

                <div>
                    <h1 class="text-lg font-bold text-[#29213b]"><slot name="title">Dashboard</slot></h1>
                    <p class="hidden text-xs text-slate-500 sm:block">Selamat datang di MyRooms</p>
                </div>

                <div class="ml-auto flex items-center gap-3">
                    <Lonceng />
                    <Link :href="route('profile.edit')" class="hidden text-right sm:block">
                        <div class="text-sm font-semibold text-[#29213b]">{{ user.name || roleLabel }}</div>
                        <div class="text-xs text-slate-500">{{ roleLabel }}</div>
                    </Link>
                    <Link :href="route('profile.edit')" aria-label="Profil saya" class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#ece0ff] font-bold text-[#5b2bcb]">{{ initials }}</Link>
                    <Link
                        :href="route('logout')"
                        method="post"
                        as="button"
                        class="rounded-xl border border-[#dcc8fb] px-4 py-2 text-xs font-semibold text-[#4a4060] transition hover:border-red-200 hover:bg-red-50 hover:text-red-600"
                    >
                        Keluar
                    </Link>
                </div>
            </header>

            <main class="p-4 sm:p-6 lg:p-8">
                <div v-if="flash.success" class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-700">✓ {{ flash.success }}</div>
                <div v-if="flash.error" class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">{{ flash.error }}</div>
                <slot />
            </main>
            <Chat />
        </div>
    </div>
</template>

<style scoped>
/* Hilangkan scrollbar sidebar tanpa mematikan fungsi scroll */
.sidebar-nav { scrollbar-width: none; -ms-overflow-style: none; }
.sidebar-nav::-webkit-scrollbar { display: none; }
</style>
