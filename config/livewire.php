<?php

/* Solo lo que cambia frente a los valores de Livewire. Este bloque se reemplaza entero, por eso va completo. */
return [
    'temporary_file_upload' => [
        'disk' => env('LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK', 'local'), // privado hasta que se guarda
        'rules' => ['required', 'file', 'max:102400'], // 100 MB, para videos; cada campo tiene además su propio límite
        'directory' => null,
        'middleware' => null,
        'preview_mimes' => ['png', 'gif', 'bmp', 'mp4', 'webm', 'jpg', 'jpeg', 'webp'],
        'max_upload_time' => 20,
        'cleanup' => true,
    ],
];
