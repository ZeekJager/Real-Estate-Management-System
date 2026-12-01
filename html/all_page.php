<?php
    include ("../php/connection.php");
    session_start();

    $listing = [
        'key'     => 'all',
        'nav'     => 'explore',
        'eyebrow' => 'All properties',
        'title'   => 'Every home on EthioHomes',
        'lead'    => 'Browse every home for sale and rent across Ethiopia, from city apartments to country compounds.',
        'type'    => null,
        'sort'    => 'newest',
    ];
    require __DIR__ . '/partials/listings.php';
