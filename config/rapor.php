<?php

return [
    // Nama lembaga yang tampil di kop rapor. Ubah lewat RAPOR_LEMBAGA di file .env.
    'lembaga' => env('RAPOR_LEMBAGA', env('APP_NAME', 'Laravel')),
    'alamat'  => env('RAPOR_ALAMAT', ''),
];
