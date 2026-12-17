<?php
/**
 * ProBird Sports - "Who We Serve" Section Data
 *
 * Backend-ready data structure. Override $whoWeServeData from your
 * database / CMS / admin panel before including includes/who-we-serve.php.
 */

return [
    'hero' => [
        'eyebrow'       => 'Who We Serve',
        'heading_lines' => [
            ['text' => 'Every Team Has a Game.', 'accent' => false],
            ['text' => 'We Have the Gear.', 'accent' => true],
        ],
        'description'   => 'Equipment solutions for the people and organisations behind sports.',
    ],
    'cards' => [
        [
            'enabled'        => true,
            'number'         => '01',
            'title'          => 'Schools, Colleges & Universities',
            'headline'       => 'Building the Next Generation.',
            'tagline'        => 'Quality sports equipment for physical education, school teams and campus sports programmes.',
            'icon'           => 'school',
            'image'          => 'Football.jpeg',
            'image_alt'      => 'School and university athletes playing football',
            'focal_position' => 'center 30%',
            'cta_label'      => 'Explore Solutions',
            'cta_url'        => 'shop.php?audience=schools',
        ],
        [
            'enabled'        => true,
            'number'         => '02',
            'title'          => 'Sports Academies & Coaching Clinics',
            'headline'       => 'Precision Gear for Training.',
            'tagline'        => 'Match-grade bats, balls and conditioning kits engineered for high-volume academy sessions.',
            'icon'           => 'whistle',
            'image'          => 'Cricket.jpeg',
            'image_alt'      => 'Cricket bat and match ball for sports academies',
            'focal_position' => 'center center',
            'cta_label'      => 'Explore Solutions',
            'cta_url'        => 'shop.php?audience=academies',
        ],
        [
            'enabled'        => true,
            'number'         => '03',
            'title'          => 'Sports Retailers & Wholesalers',
            'headline'       => 'Stock That Moves Fast.',
            'tagline'        => 'Consistent wholesale inventory, clear specifications and dependable dispatch for retail partners.',
            'icon'           => 'retail',
            'image'          => 'section2bg.jpeg',
            'image_alt'      => 'ProBird Sports wholesale equipment warehouse racks',
            'focal_position' => 'center center',
            'cta_label'      => 'Explore Solutions',
            'cta_url'        => 'shop.php?audience=retailers',
        ],
        [
            'enabled'        => true,
            'number'         => '04',
            'title'          => 'Sports Clubs & Tournament Leagues',
            'headline'       => 'Built for Match Day.',
            'tagline'        => 'Tournament-ready equipment across football, basketball, cricket and badminton for competitive play.',
            'icon'           => 'club',
            'image'          => 'Basketball.jpeg',
            'image_alt'      => 'Competitive basketball for clubs and leagues',
            'focal_position' => 'center center',
            'cta_label'      => 'Explore Solutions',
            'cta_url'        => 'shop.php?audience=clubs',
        ],
        [
            'enabled'        => true,
            'number'         => '05',
            'title'          => 'Corporate & Sports Facilities',
            'headline'       => 'Equip Every Facility.',
            'tagline'        => 'Durable strength, conditioning and multi-sport setups tailored for corporate campuses and arenas.',
            'icon'           => 'corporate',
            'image'          => 'Fitness.jpeg',
            'image_alt'      => 'Strength and conditioning equipment for corporate facilities',
            'focal_position' => 'center center',
            'cta_label'      => 'Explore Solutions',
            'cta_url'        => 'shop.php?audience=corporate',
        ],
    ],
    'cta' => [
        'eyebrow'        => "Let's Work Together",
        'heading'        => 'Buying for a',
        'heading_accent' => 'Team or Institution?',
        'description'    => "Tell us what you need. We'll help coordinate your bulk order with the right equipment, brands and support.",
        'button_label'   => 'Discuss a Bulk Order',
        'button_url'     => 'bulk-quote',
    ],
];
