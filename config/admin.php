<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Percorso dell'area amministrativa (nascosta)
    |--------------------------------------------------------------------------
    | Prefisso non indovinabile sotto cui vive tutta l'area admin. Non esiste
    | alcun link pubblico verso questo percorso: è raggiungibile solo da chi lo
    | conosce. Cambialo in produzione tramite la variabile ADMIN_PATH.
    */
    'path' => env('ADMIN_PATH', 'pannello-9f3a2c'),

    /*
    | (Opzionale) lista di IP autorizzati separati da virgola. Se vuota, nessun
    | filtro per IP. Esempio: ADMIN_IP_ALLOWLIST="1.2.3.4,5.6.7.8".
    */
    'ip_allowlist' => array_filter(array_map('trim', explode(',', (string) env('ADMIN_IP_ALLOWLIST', '')))),
];
