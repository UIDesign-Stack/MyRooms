import { computed, reactive, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { kosong } from '@/utils/tugas';

export function useHasilUjian(props) {
    const filter = ref('semua');
    const submitted = ref(false);
    const form = useForm({});

    // Nilai susulan: hanya setelah ujian selesai, untuk siswa yang tidak ikut atau sudah punya nilai susulan
    const susulan = reactive(
        Object.fromEntries(props.baris.map((s) => [s.id, s.status === 'susulan' && s.akhir !== null ? s.akhir : ''])),
    );

    const bisaSusulan = (s) => props.ujian.dapat_susulan && (s.status === 'belum' || s.status === 'susulan');

    // Isian susulan kalau bisa diisi, kalau tidak nilai akhir tersimpan
    const nilaiEfektif = (s) => {
        if (bisaSusulan(s)) return kosong(susulan[s.id]) ? null : Number(susulan[s.id]);
        return s.akhir;
    };

    // Tuntas diukur dari nilai yang sudah dibulatkan, sama seperti yang tampil di layar
    const punyaBanding = (s) => nilaiEfektif(s) !== null && s.kkm !== null;
    const belumTuntas = (s) => punyaBanding(s) && Math.round(nilaiEfektif(s)) < s.kkm;
    const tuntas = (s) => punyaBanding(s) && Math.round(nilaiEfektif(s)) >= s.kkm;

    const salah = (s) =>
        bisaSusulan(s) && !kosong(susulan[s.id]) && (Number(susulan[s.id]) < 0 || Number(susulan[s.id]) > 100);

    const tampil = computed(() =>
        props.baris.filter((s) => {
            if (filter.value === 'semua') return true;
            if (filter.value === 'pelanggaran') return s.pindah > 0;
            if (filter.value === 'belum_tuntas') return belumTuntas(s);
            return s.status === filter.value;
        }),
    );

    const adaBisaSusulan = computed(() => props.baris.some(bisaSusulan));
    const adaSalah = computed(() => props.baris.some(salah));
    const pesanServer = computed(() => Object.values(form.errors)[0] ?? null);

    function simpanSusulan() {
        submitted.value = true;
        if (adaSalah.value) return;

        const nilai = props.baris
            .filter((s) => bisaSusulan(s) && (s.status === 'susulan' || !kosong(susulan[s.id])))
            .map((s) => ({ siswa_id: s.id, nilai: kosong(susulan[s.id]) ? null : Number(susulan[s.id]) }));

        if (!nilai.length) return;

        form.transform(() => ({ nilai })).post(route('admin.ujian.susulan', props.ujian.id), { preserveScroll: true });
    }

    return {
        filter, submitted, form, susulan, tampil, adaBisaSusulan, adaSalah, pesanServer,
        bisaSusulan, belumTuntas, tuntas, salah, simpanSusulan,
    };
}