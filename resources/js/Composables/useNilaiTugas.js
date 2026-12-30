import { computed, reactive, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { kosong } from '@/utils/tugas';

export function useNilaiTugas(props) {
    // Nilai dan catatan yang sedang diisi, per siswa
    const isian = reactive(Object.fromEntries(props.baris.map((s) => [s.id, { nilai: s.nilai, catatan: s.catatan }])));

    const filter = ref('semua');
    const submitted = ref(false);
    const form = useForm({});

    const terisi = (s) => !kosong(isian[s.id].nilai);
    const dapatDinilai = (s) => s.status !== 'belum' || terisi(s);

    // Nilai disetarakan ke skala 0-100 dan dibulatkan, lalu dibandingkan dengan KKM kelas siswa
    const skala = (s) => Math.round((Number(isian[s.id].nilai) / props.tugas.nilai_maks) * 100);
    const belumTuntas = (s) => terisi(s) && s.kkm !== null && skala(s) < s.kkm;
    const tuntas = (s) => terisi(s) && s.kkm !== null && skala(s) >= s.kkm;
    const salah = (s) => terisi(s) && (Number(isian[s.id].nilai) < 0 || Number(isian[s.id].nilai) > props.tugas.nilai_maks);

    const tampil = computed(() =>
        props.baris.filter((s) => {
            if (filter.value === 'semua') return true;
            if (filter.value === 'perlu') return s.status !== 'belum' && !terisi(s);
            if (filter.value === 'belum_tuntas') return belumTuntas(s);
            return s.status === filter.value;
        }),
    );

    const ringkas = computed(() => {
        const bernilai = props.baris.filter(terisi);
        const kumpul = props.baris.filter((s) => s.status !== 'belum').length;
        const jumlah = bernilai.reduce((total, s) => total + Number(isian[s.id].nilai), 0);

        return {
            total: props.baris.length,
            kumpul,
            belum: props.baris.length - kumpul,
            dinilai: bernilai.length,
            dapatDinilai: props.baris.filter(dapatDinilai).length,
            rata: bernilai.length ? Math.round((jumlah / bernilai.length) * 10) / 10 : 0,
            belumTuntas: props.baris.filter(belumTuntas).length,
            tanpaKkm: props.baris.filter((s) => s.kkm === null).length,
        };
    });

    const adaSalah = computed(() => props.baris.some(salah));
    const pesanServer = computed(() => Object.values(form.errors)[0] ?? null);

    function simpan() {
        submitted.value = true;
        if (adaSalah.value) return;

        form.transform(() => ({
            // Siswa yang belum mengumpulkan hanya ikut kalau guru mengisi nilainya
            nilai: props.baris.filter(dapatDinilai).map((s) => ({
                siswa_id: s.id,
                nilai: terisi(s) ? Number(isian[s.id].nilai) : null,
                catatan: isian[s.id].catatan || null,
            })),
        })).post(route('admin.tugas.nilai.simpan', props.tugas.id), { preserveScroll: true });
    }

    return { isian, filter, submitted, form, tampil, ringkas, adaSalah, pesanServer, salah, tuntas, belumTuntas, simpan };
}