import { onUnmounted, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';

export function useAbsensi(filters) {
    const semesterId = ref(filters.semester_id);
    const search = ref(filters.search ?? '');
    const status = ref(filters.status ?? '');

    function cari() {
        router.get(
            route('admin.absensi.index'),
            {
                semester_id: semesterId.value || undefined,
                search: search.value || undefined,
                status: status.value || undefined,
            },
            { preserveState: true, replace: true },
        );
    }

    let timer;
    watch(search, () => {
        clearTimeout(timer);
        timer = setTimeout(cari, 350);
    });
    watch([semesterId, status], cari);
    onUnmounted(() => clearTimeout(timer));

    return { semesterId, search, status };
}