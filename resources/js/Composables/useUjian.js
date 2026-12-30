import { onUnmounted, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';

export function useUjian(filters) {
    const semesterId = ref(filters.semester_id);
    const mapelId = ref(filters.mapel_id ?? '');
    const kelasId = ref(filters.kelas_id ?? '');
    const status = ref(filters.status ?? '');
    const search = ref(filters.search ?? '');

    function cari() {
        router.get(
            route('admin.ujian.index'),
            {
                semester_id: semesterId.value || undefined,
                mapel_id: mapelId.value || undefined,
                kelas_id: kelasId.value || undefined,
                status: status.value || undefined,
                search: search.value || undefined,
            },
            { preserveState: true, replace: true },
        );
    }

    let timer;
    watch(search, () => {
        clearTimeout(timer);
        timer = setTimeout(cari, 350);
    });
    // Ganti semester: mapel direset dulu, pencarian berjalan lewat watcher mapel
    watch(semesterId, () => {
        if (mapelId.value) {
            mapelId.value = '';
            return;
        }
        cari();
    });
    watch([mapelId, kelasId, status], cari);
    onUnmounted(() => clearTimeout(timer));

    function hapus(ujian) {
        if (confirm(`Hapus ujian "${ujian.judul}"? Soal di dalamnya ikut terhapus.`)) {
            router.delete(route('admin.ujian.destroy', ujian.id), { preserveScroll: true });
        }
    }

    return { semesterId, mapelId, kelasId, status, search, hapus };
}