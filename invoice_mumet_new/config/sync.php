<?php

return [
    /*
    | Token bersama untuk API sinkronisasi dengan sistem gudang (step-stock).
    | Nilainya harus sama dengan SYNC_TOKEN di .env step-stock.
    */
    'token' => env('SYNC_TOKEN'),
];
