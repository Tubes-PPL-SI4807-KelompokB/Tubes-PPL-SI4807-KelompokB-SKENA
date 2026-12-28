<?php

return [
    /*
     * Tombol "login cepat" di halaman masuk untuk akun demo dari UserSeeder.
     * Selalu aktif di lingkungan lokal; di server aktifkan dengan DEMO_LOGIN=true.
     */
    'demo_login' => (bool) env('DEMO_LOGIN', false),
];
