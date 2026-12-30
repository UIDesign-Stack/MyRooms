import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

export const STAT_CARDS = [
    { key: 'siswa', label: 'Total Siswa', icon: '♙', description: 'Siswa aktif', tone: 'tone-indigo' },
    { key: 'kelas', label: 'Total Kelas', icon: '▤', description: 'Kelas tersedia', tone: 'tone-blue' },
    { key: 'mapel', label: 'Mata Pelajaran', icon: '▧', description: 'Mapel aktif semester ini', tone: 'tone-violet' },
    { key: 'ujian', label: 'Ujian Aktif', icon: '✎', description: 'Ujian sedang berlangsung', tone: 'tone-amber' },
];

export const ATTENDANCE = [
    { key: 'hadir', label: 'Hadir', color: 'bg-emerald-500' },
    { key: 'izin', label: 'Izin', color: 'bg-amber-400' },
    { key: 'sakit', label: 'Sakit', color: 'bg-sky-500' },
    { key: 'alpa', label: 'Alpa', color: 'bg-rose-500' },
];

const SHORTCUTS = [
    { label: 'Input Absensi', desc: 'Isi kehadiran kelas', icon: '✓', tone: 'tone-emerald', route: 'admin.absensi.index', can: 'absensi.input' },
    { label: 'Buat Materi', desc: 'Tambah materi baru', icon: '▣', tone: 'tone-blue', route: 'admin.materi.create', can: 'materi.kelola' },
    { label: 'Buat Tugas', desc: 'Tambah tugas baru', icon: '▤', tone: 'tone-violet', route: 'admin.tugas.create', can: 'tugas.kelola' },
    { label: 'Buat Ujian', desc: 'Susun ujian baru', icon: '✎', tone: 'tone-amber', route: 'admin.ujian.create', can: 'ujian.kelola' },
];

export function useDashboard(props) {
    const page = usePage();
    const roles = computed(() => page.props.auth?.roles ?? []);
    const permissions = computed(() => page.props.auth?.permissions ?? []);
    const can = (name) => permissions.value.includes(name);

    const isAdmin = computed(() => roles.value.includes('admin'));
    const canSeeAttendance = computed(() => can('absensi.lihat-semua'));
    const canGrade = computed(() => can('tugas.nilai') || can('ujian.nilai-essay'));

    const shortcuts = computed(() => SHORTCUTS.filter((item) => can(item.can)));

    const totalAbsen = computed(() =>
        ATTENDANCE.reduce((total, { key }) => total + Number(props.absensi[key] ?? 0), 0),
    );

    const bars = computed(() =>
        ATTENDANCE.map((item) => {
            const value = Number(props.absensi[item.key] ?? 0);
            const pct = totalAbsen.value ? Math.round((value / totalAbsen.value) * 100) : 0;

            return { ...item, value, pct };
        }),
    );

    return {
        isAdmin,
        canSeeAttendance,
        canGrade,
        shortcuts,
        totalAbsen,
        bars,
    };
}