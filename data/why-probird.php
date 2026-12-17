<?php
/**
 * ProBird Sports - "Why ProBird Sports" Section Data
 *
 * Backend-ready data structure. Override $whyProbirdData from your
 * database / CMS / admin panel before including includes/why-probird.php.
 */

return [
    'eyebrow' => 'Why ProBird Sports',
    'heading_lines' => [
        ['text' => 'More Than a Supplier.', 'accent' => false],
        ['text' => 'A Partner In', 'accent' => true],
        ['text' => 'Performance.', 'accent' => true],
    ],
    'hero_image' => [
        'src'  => 'section4bg.jpeg',
        'webp' => null,
        'avif' => null,
        'alt'  => 'ProBird Sports specialist inspecting match-grade sports equipment in warehouse',
    ],
    'pillars' => [
        [
            'number' => '01',
            'title'  => 'Sport-Specific Expertise',
            'icon'   => 'trophy',
        ],
        [
            'number' => '02',
            'title'  => 'Multi-Category Sourcing',
            'icon'   => 'layers',
        ],
        [
            'number' => '03',
            'title'  => 'Verified Specifications',
            'icon'   => 'shield-check',
        ],
        [
            'number' => '04',
            'title'  => 'Transparent Wholesale Process',
            'icon'   => 'bolt',
        ],
        [
            'number' => '05',
            'title'  => 'Rapid WhatsApp Communication',
            'icon'   => 'whatsapp',
        ],
        [
            'number' => '06',
            'title'  => 'Institutional Packaging',
            'icon'   => 'cube',
        ],
    ],
    'cta' => [
        'label' => 'Talk to Our Team',
        'url'   => 'contact.php',
    ],
];
