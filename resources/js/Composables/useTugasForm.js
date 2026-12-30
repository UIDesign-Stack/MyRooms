import { computed, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';

export function useTugasForm(props) {
    const editing = props.tugas !== null;
    const terkunci = editing && Boolean(props.tugas.terkunci);
    const semesterId = ref(editing ? props.tugas.semester_id : props.semesterDefault || '');

    const form = useForm({
        judul: props.tugas?.judul ?? '',
        mapel_id: props.tugas?.mapel_id ?? '',
        kelas_ids: props.tugas?.kelas_ids ?? [],
        instruksi: props.tugas?.instruksi ?? '',
        lampiran: null,
        hapus_lampiran: false,
        tanggal: props.tugas?.tanggal ?? '',
        jam: props.tugas?.jam ?? '23:59',
        nilai_maks: props.tugas?.nilai_maks ?? 100,
        kumpul_file: props.tugas?.kumpul_file ?? true,
        kumpul_teks: props.tugas?.kumpul_teks ?? false,
        izinkan_terlambat: props.tugas?.izinkan_terlambat ?? false,
        diterbitkan: props.tugas?.diterbitkan ?? true,
    });

    const mapelOpsi = computed(() => props.mapelList.filter((m) => m.semester_id === semesterId.value));
    const kelasOpsi = computed(() => props.mapelList.find((m) => m.id === form.mapel_id)?.kelas ?? []);

    watch(semesterId, () => {
        if (!mapelOpsi.value.some((m) => m.id === form.mapel_id)) form.mapel_id = '';
    });
    watch(
        () => form.mapel_id,
        () => {
            form.kelas_ids = form.kelas_ids.filter((id) => kelasOpsi.value.some((k) => k.id === id));
        },
    );

    function simpan() {
        form.transform((data) => {
            const payload = {
                ...data,
                kumpul_file: data.kumpul_file ? 1 : 0,
                kumpul_teks: data.kumpul_teks ? 1 : 0,
                izinkan_terlambat: data.izinkan_terlambat ? 1 : 0,
                diterbitkan: data.diterbitkan ? 1 : 0,
                hapus_lampiran: data.hapus_lampiran ? 1 : 0,
                ...(editing ? { _method: 'put' } : {}),
            };
            if (terkunci) {
                delete payload.mapel_id;
                delete payload.kelas_ids;
            }
            return payload;
        });

        const url = editing ? route('admin.tugas.update', props.tugas.id) : route('admin.tugas.store');
        form.post(url, { forceFormData: true, preserveScroll: true });
    }

    return { editing, terkunci, semesterId, form, mapelOpsi, kelasOpsi, simpan };
}