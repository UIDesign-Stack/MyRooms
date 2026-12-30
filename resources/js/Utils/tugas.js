export const formatWaktu = (t, opsi = {}) =>
    t ? new Date(t).toLocaleString('id-ID', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit', ...opsi }) : '-';

export const kosong = (v) => v === '' || v === null || v === undefined;