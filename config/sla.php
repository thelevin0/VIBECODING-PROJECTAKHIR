<?php

return [
    /*
     * Batas waktu penanganan awal (jam) sejak tiket dibuat.
     * Dipakai saat membuat tiket untuk mengisi kolom tickets.due_at.
     */
    'hours' => [
        'low' => 72,
        'medium' => 24,
        'high' => 8,
        'urgent' => 4,
    ],

    /*
     * Tiket aktif yang jatuh tempo dalam rentang ini tampil di tab
     * "Akan Jatuh Tempo" pada halaman pemantauan SLA.
     */
    'soon_hours' => 24,
];
