import { useForm } from '@inertiajs/vue3';

export function useMapelForm(props) {
    const editing = props.mapel !== null;

    const form = useForm({
        semester_id: props.semesterDefault || '',
        kode: props.mapel?.kode ?? '',
        nama: props.mapel?.nama ?? '',
        jam_per_minggu: props.mapel?.jam_per_minggu ?? '',
        deskripsi: props.mapel?.deskripsi ?? '',
        kelas_ids: props.mapel?.kelas_ids ?? [],
        aktif: props.mapel?.aktif ?? true,
    });

    function simpan() {
        form.transform((data) => ({ ...data, aktif: data.aktif ? 1 : 0 }));

        if (editing) {
            form.put(route('admin.mapel.update', props.mapel.id));
        } else {
            form.post(route('admin.mapel.store'));
        }
    }

    return { editing, form, simpan };
}