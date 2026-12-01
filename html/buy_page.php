<?php
    include ("../php/connection.php");
    session_start();

    $listing = [
        'key'     => 'sale',
        'nav'     => 'buy',
        'eyebrow' => 'Buy a home',
        'title'   => 'Homes for sale',
        'lead'    => 'Find your perfect residential property with us, where comfort meets convenience.',
        'type'    => 1,
        'sort'    => 'price_asc',
    ];
    require __DIR__ . '/partials/listings.php';
