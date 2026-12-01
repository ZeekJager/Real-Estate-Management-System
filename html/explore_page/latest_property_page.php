<?php
    include ("../../php/connection.php");
    session_start();

    $listing = [
        'key'     => 'latest',
        'nav'     => 'explore',
        'eyebrow' => 'Just listed',
        'title'   => 'Latest properties',
        'lead'    => 'Fresh listings, newest first.',
        'type'    => null,
        'sort'    => 'newest',
    ];
    require __DIR__ . '/../partials/listings.php';
