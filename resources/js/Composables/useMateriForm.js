import { computed, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';

export function useMateriForm(props) {
    const editing = props.materi !== null;
    const semesterId = ref(editing ? props.materi.semester_id : props.semesterDefault || '');

    const form = useForm({
        judul: props.materi?.judul ?? '',
        mapel_id: props.materi?.mapel_id ?? '',
        kelas_ids: props.materi?.kelas_ids ?? [],
        deskripsi: props.materi?.deskripsi ?? '',
        jenis: props.materi?.jenis ?? 'file',
        file: null,
        url: props.materi?.url ?? '',
        isi: props.materi?.isi ?? '',
        diterbitkan: props.materi?.diterbitkan ?? true,
    });

    const mapelOpsi = computed(() => props.mapelList.filter((m) => m.semester_id === semesterId.value));
    const kelasOpsi = computed(() => props.mapelList.find((m) => m.id === form.mapel_id)?.kelas ?? []);

    // Ganti semester: mapel yang tidak ada di semester itu dilepas
    watch(semesterId, () => {
        if (!mapelOpsi.value.some((m) => m.id === form.mapel_id)) form.mapel_id = '';
    });

    // Ganti mapel: kelas yang tidak diajar pada mapel baru dilepas
    watch(
        () => form.mapel_id,
        () => {
            form.kelas_ids = form.kelas_ids.filter((id) => kelasOpsi.value.some((k) => k.id === id));
        },
    );

    function simpan() {
        form.transform((data) => ({
            ...data,
            diterbitkan: data.diterbitkan ? 1 : 0,
            ...(editing ? { _method: 'put' } : {}),
        }));

        const url = editing ? route('admin.materi.update', props.materi.id) : route('admin.materi.store');
        form.post(url, { forceFormData: true, preserveScroll: true });
    }

    return { editing, semesterId, form, mapelOpsi, kelasOpsi, simpan };
}