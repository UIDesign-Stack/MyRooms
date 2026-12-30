export const TIPE_MATERI = {
    pdf: { label: 'PDF', tone: 'bg-rose-50 text-rose-700' },
    word: { label: 'Word', tone: 'bg-sky-50 text-sky-700' },
    link: { label: 'Link', tone: 'bg-violet-50 text-violet-700' },
    teks: { label: 'Teks', tone: 'bg-emerald-50 text-emerald-700' },
};

export const formatTanggal = (t) =>
    new Date(t + 'T00:00:00').toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });

export const formatUkuran = (b) =>
    !b ? '' : b > 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.ceil(b / 1024) + ' KB';