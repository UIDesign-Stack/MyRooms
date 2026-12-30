import { useForm } from '@inertiajs/vue3';

export function useSemesterForm(semester) {
    const editing = semester !== null;
    const sudahAktif = editing && Boolean(semester.aktif);

    const form = useForm({
        tahun_ajaran: semester?.tahun_ajaran ?? '',
        jenis: semester?.jenis ?? '',
        aktif: semester?.aktif ?? false,
    });

    function simpan() {
        form.transform((data) => ({ ...data, aktif: data.aktif ? 1 : 0 }));

        if (editing) {
            form.put(route('admin.semester.update', semester.id));
        } else {
            form.post(route('admin.semester.store'));
        }
    }

    return { editing, sudahAktif, form, simpan };
}