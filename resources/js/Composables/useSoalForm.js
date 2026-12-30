import { useForm } from '@inertiajs/vue3';

export function useSoalForm(soal) {
    const editing = soal !== null;

    // Objek form ini juga diedit langsung oleh SoalEditor
    const form = useForm({
        mapel_id: soal?.mapel_id ?? '',
        tipe: soal?.tipe ?? 'pg',
        pertanyaan: soal?.pertanyaan ?? '',
        bobot: soal?.bobot ?? 2,
        contoh_jawaban: soal?.contoh_jawaban ?? null,
        sumber_id: null,
        opsi: soal?.opsi ?? ['', '', '', ''],
        kunci: soal?.kunci ?? null,
        kata: soal?.kata ?? [],
    });

    function ubahTipe(tipe) {
        form.tipe = tipe;
        form.bobot = tipe === 'pg' ? 2 : 10;
        form.clearErrors();
    }

    function simpan() {
        form.transform((data) => ({
            ...data,
            opsi: data.tipe === 'pg' ? data.opsi : [],
            kunci: data.tipe === 'pg' ? data.kunci : null,
            kata: data.tipe === 'essay' ? data.kata : [],
        }));

        if (editing) {
            form.put(route('admin.ujian.soal.update', soal.id), { preserveScroll: true });
        } else {
            form.post(route('admin.ujian.soal.store'), { preserveScroll: true });
        }
    }

    return { editing, form, ubahTipe, simpan };
}