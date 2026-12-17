<?php
/**
 * ProBird Sports - FAQ Section Data
 *
 * Backend-ready data structure. Override $faqData from your
 * database / CMS / admin panel before including includes/faq.php.
 */

return [
    'badge'    => 'Clarity & Policies',
    'title'    => 'Frequently Asked',
    'title_accent' => 'Questions.',
    'subtitle' => 'Straightforward answers about our quote-first wholesale model, batch sizes, and institutional ordering procedures.',
    'items'    => [
        [
            'question' => 'How do I request an official bulk or wholesale price quotation?',
            'answer'   => "You can click any 'Request a Bulk Quote' button or select 'Enquire' on any individual product. This creates a prefilled WhatsApp enquiry detailing the equipment and quantity needed. If you have an institutional purchase order or spreadsheet of requirements, you can also share it directly via our WhatsApp enquiry desk or contact form.",
            'open'     => false,
        ],
        [
            'question' => 'Can I consolidate multiple sports categories into a single institutional order?',
            'answer'   => 'Yes. You can combine cricket, football, basketball, badminton, tennis, and fitness equipment into a single consolidated wholesale quotation and dispatch schedule.',
            'open'     => false,
        ],
        [
            'question' => 'Are there minimum order quantities (MOQ)?',
            'answer'   => 'MOQs depend on the product category and whether custom branding is required. Standard institutional orders and retail restocks have flexible batch sizes — reach out with your list for exact tier pricing.',
            'open'     => false,
        ],
        [
            'question' => 'How do I request specific product variants, sizes, or weights?',
            'answer'   => 'Include your preferred bat weights, ball sizes, sizing breakdowns, or grip specifications in your bulk quote request, and our team will match the exact SKUs in your quotation.',
            'open'     => false,
        ],
        [
            'question' => 'Who can procure equipment from ProBird Sports?',
            'answer'   => 'We supply schools, colleges, universities, sports academies, coaching clinics, clubs, tournament leagues, corporate campuses, and authorized sports retailers.',
            'open'     => false,
        ],
        [
            'question' => 'How are payment and delivery timelines established?',
            'answer'   => 'Once your quotation and specifications are confirmed, we provide a clear proforma invoice with standard dispatch timelines and tracked institutional delivery schedules.',
            'open'     => false,
        ],
    ],
    'support_box' => [
        'heading'     => 'Have a specific equipment tender or requirement?',
        'description' => 'Our equipment coordinators can review official technical requirements and provide customized batch quotations.',
        'button_label'=> 'Ask Our Team',
        'button_url'  => 'contact.php',
    ],
];
