import { onUnmounted, ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';

export function useBankSoal(filters) {
    const mapelId = ref(filters.mapel_id ?? '');
    const tipe = ref(filters.tipe ?? '');
    const search = ref(filters.search ?? '');

    function cari() {
        router.get(
            route('admin.ujian.bank'),
            {
                mapel_id: mapelId.value || undefined,
                tipe: tipe.value || undefined,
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
    watch([mapelId, tipe], cari);
    onUnmounted(() => clearTimeout(timer));

    function hapus(soal) {
        if (confirm('Hapus soal ini dari bank soal? Salinannya di ujian yang sudah dibuat tidak terpengaruh.')) {
            router.delete(route('admin.ujian.soal.destroy', soal.id), { preserveScroll: true });
        }
    }

    // ---------- Impor Excel ----------
    const showImpor = ref(false);
    const formImpor = useForm({ mapel_id: '', file: null });

    function bukaImpor() {
        formImpor.reset();
        formImpor.clearErrors();
        formImpor.mapel_id = mapelId.value || '';
        showImpor.value = true;
    }

    function kirimImpor() {
        formImpor.post(route('admin.ujian.soal.impor'), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                showImpor.value = false;
                formImpor.reset();
            },
        });
    }

    return { mapelId, tipe, search, hapus, showImpor, formImpor, bukaImpor, kirimImpor };
}