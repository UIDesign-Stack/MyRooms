import { onUnmounted, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';

export function useMateri(filters) {
    const semesterId = ref(filters.semester_id);
    const mapelId = ref(filters.mapel_id ?? '');
    const kelasId = ref(filters.kelas_id ?? '');
    const jenis = ref(filters.jenis ?? '');
    const search = ref(filters.search ?? '');

    function cari() {
        router.get(
            route('admin.materi.index'),
            {
                semester_id: semesterId.value || undefined,
                mapel_id: mapelId.value || undefined,
                kelas_id: kelasId.value || undefined,
                jenis: jenis.value || undefined,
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
    // Ganti semester: pilihan mapel direset dulu, lalu pencarian berjalan lewat watcher mapel
    watch(semesterId, () => {
        if (mapelId.value) {
            mapelId.value = '';
            return;
        }
        cari();
    });
    watch([mapelId, kelasId, jenis], cari);
    onUnmounted(() => clearTimeout(timer));

    function ubahTerbit(materi) {
        router.patch(route('admin.materi.terbit', materi.id), {}, { preserveScroll: true });
    }

    function hapus(materi) {
        if (confirm(`Hapus materi "${materi.judul}"? File yang terunggah juga ikut terhapus.`)) {
            router.delete(route('admin.materi.destroy', materi.id), { preserveScroll: true });
        }
    }

    return { semesterId, mapelId, kelasId, jenis, search, ubahTerbit, hapus };
}