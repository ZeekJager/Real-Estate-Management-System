<?php
    include ("../../php/connection.php");
    session_start();

    $listing = [
        'key'     => 'all',
        'nav'     => 'explore',
        'eyebrow' => 'Explore',
        'title'   => 'Find your perfect residential property',
        'lead'    => 'Search every listing by name, neighbourhood, price and size.',
        'type'    => null,
        'sort'    => 'price_asc',
    ];
    require __DIR__ . '/../partials/listings.php';
