<?php
    include ("../../php/connection.php");
    session_start();

    $listing = [
        'key'     => 'featured',
        'nav'     => 'explore',
        'eyebrow' => 'Featured',
        'title'   => 'Top rated homes',
        'lead'    => 'The homes our community rates highest, reviewed by real visitors.',
        'type'    => null,
        'sort'    => 'rating',
    ];
    require __DIR__ . '/../partials/listings.php';
