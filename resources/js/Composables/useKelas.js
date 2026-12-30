import { onUnmounted, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';

export function useKelas(filters) {
    const search = ref(filters.search ?? '');

    let timer;
    watch(search, () => {
        clearTimeout(timer);
        timer = setTimeout(() => {
            router.get(
                route('admin.kelas.index'),
                { search: search.value || undefined },
                { preserveState: true, replace: true },
            );
        }, 350);
    });
    onUnmounted(() => clearTimeout(timer));

    function hapus(kelas) {
        if (confirm(`Hapus kelas ${kelas.nama}?`)) {
            router.delete(route('admin.kelas.destroy', kelas.id), { preserveScroll: true });
        }
    }

    return { search, hapus };
}