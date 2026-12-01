<?php
    include ("../php/connection.php");
    session_start();

    $listing = [
        'key'     => 'rent',
        'nav'     => 'rent',
        'eyebrow' => 'Rent a home',
        'title'   => 'Homes for rent',
        'lead'    => 'Monthly rentals from verified owners, ready to move in.',
        'type'    => 0,
        'sort'    => 'price_asc',
    ];
    require __DIR__ . '/partials/listings.php';
