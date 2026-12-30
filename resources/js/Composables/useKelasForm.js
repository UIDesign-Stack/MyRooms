import { useForm } from '@inertiajs/vue3';

export function useKelasForm(kelas) {
    const editing = kelas !== null;
    const form = useForm({ nama: kelas?.nama ?? '' });

    function simpan() {
        if (editing) {
            form.put(route('admin.kelas.update', kelas.id));
        } else {
            form.post(route('admin.kelas.store'));
        }
    }

    return { editing, form, simpan };
}