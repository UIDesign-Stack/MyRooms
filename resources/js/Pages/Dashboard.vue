<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';

const props = defineProps({
    stats: {
        type: Object,
        default: () => ({
            siswa: 0,
            kelas: 0,
            mapel: 0,
            ujian: 0,
        }),
    },
    absensi: {
        type: Object,
        default: () => ({
            hadir: 0,
            izin: 0,
            sakit: 0,
            alpa: 0,
        }),
    },
    perluDinilai: {
        type: Array,
        default: () => [],
    },
    // Khusus siswa
    kehadiranSaya: {
        type: Object,
        default: () => ({ hadir: 0, izin: 0, sakit: 0, alpa: 0 }),
    },
    nilaiSaya: {
        type: Array,
        default: () => [],
    },
});

const roles = computed(() => usePage().props.auth?.roles ?? []);
const permissions = computed(() => usePage().props.auth?.permissions ?? []);
const can = (name) => permissions.value.includes(name);

const isAdmin = computed(() => roles.value.includes('admin'));
const canSeeAttendance = computed(() => can('absensi.lihat-semua'));
const canGrade = computed(() => can('tugas.nilai') || can('ujian.nilai-essay'));

const cards = computed(() => [
    {
        label: 'Total Siswa',
        value: props.stats.siswa ?? 0,
        icon: '♙',
        description: 'Siswa aktif',
        color: 'indigo',
    },
    {
        label: 'Total Kelas',
        value: props.stats.kelas ?? 0,
        icon: '▤',
        description: 'Kelas tersedia',
        color: 'blue',
    },
    {
        label: 'Mata Pelajaran',
        value: props.stats.mapel ?? 0,
        icon: '▧',
        description: 'Mapel aktif semester ini',
        color: 'violet',
    },
    {
        label: 'Ujian Aktif',
        value: props.stats.ujian ?? 0,
        icon: '✎',
        description: 'Ujian sedang berlangsung',
        color: 'amber',
    },
]);

const attendance = [
    { key: 'hadir', label: 'Hadir', color: 'bg-emerald-500', dot: 'bg-emerald-500' },
    { key: 'izin', label: 'Izin', color: 'bg-amber-400', dot: 'bg-amber-400' },
    { key: 'sakit', label: 'Sakit', color: 'bg-sky-500', dot: 'bg-sky-500' },
    { key: 'alpa', label: 'Alpa', color: 'bg-rose-500', dot: 'bg-rose-500' },
];

const totalAbsen = computed(() =>
    attendance.reduce((total, item) => {
        return total + Number(props.absensi[item.key] ?? 0);
    }, 0)
);

const bars = computed(() =>
    attendance.map(item => {
        const value = Number(props.absensi[item.key] ?? 0);

        return {
            ...item,
            value,
            pct: totalAbsen.value
                ? Math.round((value / totalAbsen.value) * 100)
                : 0,
        };
    })
);

const allShortcuts = [
    { label: 'Input Absensi', desc: 'Isi kehadiran kelas', icon: '✓', color: 'bg-emerald-50 text-emerald-600', route: 'admin.absensi.index', can: 'absensi.input' },
    { label: 'Buat Materi', desc: 'Tambah materi baru', icon: '▣', color: 'bg-blue-50 text-blue-600', route: 'admin.materi.create', can: 'materi.kelola' },
    { label: 'Buat Tugas', desc: 'Tambah tugas baru', icon: '▤', color: 'bg-violet-50 text-violet-600', route: 'admin.tugas.create', can: 'tugas.kelola' },
    { label: 'Buat Ujian', desc: 'Susun ujian baru', icon: '✎', color: 'bg-amber-50 text-amber-600', route: 'admin.ujian.create', can: 'ujian.kelola' },
];

const shortcuts = computed(() => allShortcuts.filter(item => can(item.can)));
</script>

<template>
    <Head title="Dashboard" />

    <GuruLayout>
        <template #title>Dashboard</template>

        <div class="space-y-7">

            <!-- Welcome Banner -->
            <section class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-indigo-700 via-indigo-600 to-violet-600 p-6 text-white shadow-xl shadow-indigo-200 sm:p-8">

                <div class="relative z-10 max-w-xl">
                    <div class="mb-3 inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1 text-xs font-medium text-indigo-50">
                        <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                        {{ isAdmin ? 'Administrator & Guru' : 'Siswa' }}
                    </div>

                    <h2 class="text-2xl font-bold sm:text-3xl">
                        Selamat Datang di MyRooms!
                    </h2>

                    <p class="mt-2 max-w-lg text-sm leading-relaxed text-indigo-100">
                        {{ isAdmin
                            ? 'Kelola aktivitas akademik, pantau perkembangan siswa, dan akses seluruh kebutuhan pembelajaran melalui satu dashboard.'
                            : 'Akses materi, tugas, ujian, dan nilai Anda melalui satu dashboard.' }}
                    </p>
                </div>

                <div class="pointer-events-none absolute -right-10 -top-20 h-72 w-72 rounded-full border-[35px] border-white/10"></div>
                <div class="pointer-events-none absolute -bottom-32 right-36 h-64 w-64 rounded-full bg-white/10"></div>
                <div class="pointer-events-none absolute right-12 top-8 hidden text-8xl font-black text-white/10 lg:block">
                    M
                </div>
            </section>

            <!-- Dashboard Siswa -->
            <section v-if="!isAdmin" class="grid grid-cols-1 gap-5 xl:grid-cols-2">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <h3 class="font-bold text-slate-800">Kehadiran Saya</h3>
                    <p class="mt-1 text-xs text-slate-400">Semester aktif</p>

                    <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <div v-for="item in attendance" :key="item.key" class="rounded-xl bg-slate-50 p-4 text-center">
                            <div class="text-2xl font-extrabold text-slate-800">{{ kehadiranSaya[item.key] ?? 0 }}</div>
                            <div class="mt-1 flex items-center justify-center gap-2 text-xs text-slate-500">
                                <span class="h-2 w-2 rounded-full" :class="item.dot"></span>
                                {{ item.label }}
                            </div>
                        </div>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <h3 class="font-bold text-slate-800">Nilai Tugas Terbaru</h3>
                    <p class="mt-1 text-xs text-slate-400">Tugas yang sudah dinilai</p>

                    <div class="mt-5 space-y-3">
                        <div v-for="(item, i) in nilaiSaya" :key="i" class="flex items-center justify-between gap-4 rounded-xl border border-slate-100 p-4">
                            <div class="min-w-0">
                                <h4 class="truncate text-sm font-semibold text-slate-700">{{ item.judul }}</h4>
                                <p class="mt-1 text-xs text-slate-400">{{ item.mapel }}</p>
                            </div>
                            <div class="text-lg font-bold text-indigo-600">{{ item.nilai }}</div>
                        </div>

                        <p v-if="!nilaiSaya.length" class="py-6 text-center text-xs text-slate-400">
                            Belum ada tugas yang dinilai.
                        </p>
                    </div>
                </div>
            </section>

            <!-- Statistics -->
            <section v-if="isAdmin">
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-slate-800">
                            Ringkasan Akademik
                        </h3>
                        <p class="mt-1 text-xs text-slate-400">
                            Informasi umum sistem sekolah
                        </p>
                    </div>

                    <span class="rounded-lg bg-white px-3 py-2 text-xs font-medium text-slate-500 shadow-sm ring-1 ring-slate-200">
                        Statistik
                    </span>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div
                        v-for="(card, index) in cards"
                        :key="card.label"
                        class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-lg"
                    >
                        <div class="flex items-center justify-between">
                            <div
                                class="flex h-12 w-12 items-center justify-center rounded-2xl text-2xl"
                                :class="{
                                    'bg-indigo-50 text-indigo-600': card.color === 'indigo',
                                    'bg-blue-50 text-blue-600': card.color === 'blue',
                                    'bg-violet-50 text-violet-600': card.color === 'violet',
                                    'bg-amber-50 text-amber-600': card.color === 'amber',
                                }"
                            >
                                {{ card.icon }}
                            </div>

                            <span class="text-xs font-medium text-slate-300">
                                0{{ index + 1 }}
                            </span>
                        </div>

                        <div class="mt-5 text-3xl font-extrabold tracking-tight text-slate-800">
                            {{ card.value.toLocaleString('id-ID') }}
                        </div>

                        <div class="mt-1 text-sm font-semibold text-slate-600">
                            {{ card.label }}
                        </div>

                        <div class="mt-3 text-xs text-slate-400">
                            {{ card.description }}
                        </div>
                    </div>
                </div>
            </section>

            <!-- Quick Access -->
            <section v-if="shortcuts.length">
                <div class="mb-4">
                    <h3 class="text-base font-bold text-slate-800">
                        Akses Cepat
                    </h3>
                    <p class="mt-1 text-xs text-slate-400">
                        Pintasan untuk aktivitas pembelajaran
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                    <Link
                        v-for="shortcut in shortcuts"
                        :key="shortcut.label"
                        :href="route(shortcut.route)"
                        class="group rounded-2xl border border-slate-200 bg-white p-5 text-left shadow-sm transition hover:-translate-y-1 hover:border-indigo-200 hover:shadow-lg"
                    >
                        <div
                            class="flex h-12 w-12 items-center justify-center rounded-xl text-2xl transition group-hover:scale-110"
                            :class="shortcut.color"
                        >
                            {{ shortcut.icon }}
                        </div>

                        <div class="mt-4 text-sm font-bold text-slate-700">
                            {{ shortcut.label }}
                        </div>

                        <div class="mt-1 text-[11px] text-slate-400">
                            {{ shortcut.desc }}
                        </div>
                    </Link>
                </div>
            </section>

            <!-- Attendance and Assessment -->
            <section v-if="canSeeAttendance || canGrade" class="grid grid-cols-1 gap-5 xl:grid-cols-2">

                <!-- Attendance -->
                <div v-if="canSeeAttendance" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="font-bold text-slate-800">
                                Kehadiran Siswa
                            </h3>
                            <p class="mt-1 text-xs text-slate-400">
                                Rekap absensi hari ini
                            </p>
                        </div>

                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-xl text-emerald-600">
                            ✓
                        </div>
                    </div>

                    <div class="mt-6 rounded-xl bg-slate-50 p-4">
                        <div class="text-xs font-medium text-slate-500">
                            Total Kehadiran Tercatat
                        </div>

                        <div class="mt-1 flex items-end gap-2">
                            <span class="text-3xl font-extrabold text-slate-800">
                                {{ totalAbsen }}
                            </span>
                            <span class="mb-1 text-xs text-slate-400">
                                siswa
                            </span>
                        </div>

                        <div class="mt-4 flex h-3 overflow-hidden rounded-full bg-slate-200">
                            <div
                                v-for="bar in bars"
                                :key="bar.key"
                                :class="bar.color"
                                :style="{ width: bar.pct + '%' }"
                                class="h-full transition-all duration-500"
                            ></div>
                        </div>
                    </div>

                    <div class="mt-6 space-y-5">
                        <div v-for="bar in bars" :key="bar.key">
                            <div class="mb-2 flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="h-2.5 w-2.5 rounded-full" :class="bar.dot"></span>
                                    <span class="text-sm font-medium text-slate-600">
                                        {{ bar.label }}
                                    </span>
                                </div>

                                <div class="text-right">
                                    <span class="text-sm font-bold text-slate-800">
                                        {{ bar.value }}
                                    </span>
                                    <span class="ml-1 text-xs text-slate-400">
                                        ({{ bar.pct }}%)
                                    </span>
                                </div>
                            </div>

                            <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                                <div
                                    :class="bar.color"
                                    :style="{ width: bar.pct + '%' }"
                                    class="h-full rounded-full transition-all duration-500"
                                ></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Assessment -->
                <div v-if="canGrade" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="font-bold text-slate-800">
                                Perlu Penilaian
                            </h3>
                            <p class="mt-1 text-xs text-slate-400">
                                Tugas dan ujian yang menunggu penilaian
                            </p>
                        </div>

                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-violet-50 text-xl text-violet-600">
                            ✎
                        </div>
                    </div>

                    <div class="mt-6 space-y-3">
                        <!-- Setiap item membuka halaman penilaian atau koreksinya -->
                        <component
                            :is="item.url ? Link : 'div'"
                            v-for="(item, i) in perluDinilai"
                            :key="i"
                            v-bind="item.url ? { href: item.url } : {}"
                            class="flex items-center gap-4 rounded-xl border border-slate-100 p-4 transition hover:border-indigo-100 hover:bg-indigo-50/40"
                        >
                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-indigo-50 font-bold text-indigo-600">
                                {{ item.tipe === 'Essay' ? 'E' : 'T' }}
                            </div>

                            <div class="min-w-0 flex-1">
                                <h4 class="truncate text-sm font-semibold text-slate-700">
                                    {{ item.judul }}
                                </h4>
                                <p class="mt-1 text-xs text-slate-400">
                                    {{ item.tipe }}
                                </p>
                            </div>

                            <div class="shrink-0 text-right">
                                <div class="text-lg font-bold text-indigo-600">
                                    {{ item.jumlah }}
                                </div>
                                <div class="text-[10px] text-slate-400">
                                    Menunggu
                                </div>
                            </div>
                        </component>

                        <div
                            v-if="!perluDinilai.length"
                            class="rounded-xl border border-dashed border-slate-200 py-12 text-center"
                        >
                            <div class="text-3xl text-slate-300">✓</div>
                            <p class="mt-3 text-sm font-semibold text-slate-600">
                                Semua penilaian selesai
                            </p>
                            <p class="mt-1 text-xs text-slate-400">
                                Tidak ada tugas yang menunggu penilaian.
                            </p>
                        </div>
                    </div>

                    <div class="mt-5 flex items-center justify-between border-t border-slate-100 pt-4">
                        <span class="text-xs text-slate-400">
                            Total menunggu penilaian
                        </span>
                        <span class="text-sm font-bold text-indigo-600">
                            {{ perluDinilai.reduce((sum, item) => sum + Number(item.jumlah || 0), 0) }} pekerjaan
                        </span>
                    </div>
                </div>
            </section>

            <!-- Footer -->
            <footer class="border-t border-slate-200 pt-5 text-center text-xs text-slate-400">
                MyRooms School Management System
            </footer>

        </div>
    </GuruLayout>
</template>
