<?php

/**
 * ICT PI: pencocokan temuan inspeksi dengan dokumen CML / NSRDI dari Daily Report.
 */
return [
    /** Kemiripan deskripsi (0-100) minimal agar temuan dianggap sudah punya dokumen. */
    'match_threshold' => 85,

    /** Di bawah match_threshold tapi di atas angka ini, dokumen hanya ditampilkan sebagai petunjuk. */
    'hint_threshold' => 70,

    /** Dokumen boleh terbit paling lama sekian hari sebelum tanggal temuan. */
    'doc_lookback_days' => 3,

    /** Jumlah kata minimal pada teks yang lebih pendek agar kecocokan sebagian kata dihitung. */
    'min_tokens_for_overlap' => 3,
];
