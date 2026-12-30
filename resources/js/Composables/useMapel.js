import { onUnmounted, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';

export function useMapel(filters) {
    const semesterId = ref(filters.semester_id);
    const search = ref(filters.search ?? '');
    const status = ref(filters.status ?? '');
    const urut = ref(filters.urut ?? 'asc');

    function cari() {
        router.get(
            route('admin.mapel.index'),
            {
                semester_id: semesterId.value || undefined,
                search: search.value || undefined,
                status: status.value || undefined,
                urut: urut.value === 'desc' ? 'desc' : undefined,
            },
            { preserveState: true, replace: true },
        );
    }

    let timer;
    watch(search, () => {
        clearTimeout(timer);
        timer = setTimeout(cari, 350);
    });
    watch([semesterId, status, urut], cari);
    onUnmounted(() => clearTimeout(timer));

    function balikUrut() {
        urut.value = urut.value === 'asc' ? 'desc' : 'asc';
    }

    function ubahStatus(mapel) {
        router.patch(route('admin.mapel.status', mapel.id), {}, { preserveScroll: true });
    }

    function hapus(mapel) {
        if (confirm(`Hapus mapel ${mapel.nama}? Mapel yang sudah punya materi, tugas, ujian, atau absensi tidak bisa dihapus.`)) {
            router.delete(route('admin.mapel.destroy', mapel.id), { preserveScroll: true });
        }
    }

    return { semesterId, search, status, urut, balikUrut, ubahStatus, hapus };
}