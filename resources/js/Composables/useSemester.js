import { router } from '@inertiajs/vue3';

export function useSemester() {
    function aktifkan(semester) {
        if (confirm(`Jadikan ${semester.label} sebagai semester aktif? Semester aktif sebelumnya akan dinonaktifkan.`)) {
            router.patch(route('admin.semester.aktifkan', semester.id), {}, { preserveScroll: true });
        }
    }

    function hapus(semester) {
        if (confirm(`Hapus semester ${semester.label}?`)) {
            router.delete(route('admin.semester.destroy', semester.id), { preserveScroll: true });
        }
    }

    return { aktifkan, hapus };
}