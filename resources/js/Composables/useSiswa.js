import { onUnmounted, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';

export function useSiswa(filters) {
    const search = ref(filters.search ?? '');
    const kelasId = ref(filters.kelas_id ?? '');
    const status = ref(filters.status ?? '');

    function cari() {
        router.get(
            route('admin.siswa.index'),
            {
                search: search.value || undefined,
                kelas_id: kelasId.value || undefined,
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
    watch([kelasId, status], cari);
    onUnmounted(() => clearTimeout(timer));

    const mengimpor = ref(false);
    const galatImpor = ref('');

    function impor(event) {
        const input = event.target;
        const file = input.files[0];
        if (!file) return;

        galatImpor.value = '';
        router.post(route('admin.siswa.impor'), { file }, {
            forceFormData: true,
            preserveScroll: true,
            onStart: () => (mengimpor.value = true),
            onError: (err) => (galatImpor.value = err.file),
            onFinish: () => {
                mengimpor.value = false;
                input.value = '';
            },
        });
    }

    const undang = (siswa) => router.post(route('admin.siswa.undang', siswa.id));

    function ubahStatus(siswa) {
        router.patch(route('admin.siswa.status', siswa.id), {}, { preserveScroll: true });
    }

    function hapus(siswa) {
        if (confirm(`Hapus siswa ${siswa.nama}? Akun login juga ikut terhapus. Untuk siswa yang lulus atau pindah, sebaiknya dinonaktifkan saja.`)) {
            router.delete(route('admin.siswa.destroy', siswa.id), { preserveScroll: true });
        }
    }

    return { search, kelasId, status, mengimpor, galatImpor, impor, undang, ubahStatus, hapus };
}