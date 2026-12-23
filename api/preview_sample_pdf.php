<?php
// api/preview_sample_pdf.php
// Renders a sample PDF invoice inline using current saved settings
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/ShopeeInvoicePDF.php';

if (!isEinvLoggedIn()) {
    http_response_code(403);
    die('Authentication required');
}

$db = new Database();
$conn = $db->getConnection();
$settings = getEinvSettings($conn);

$platform = trim($_GET['platform'] ?? 'Shopee');
$platLower = strtolower($platform);
if (strpos($platLower, 'lazada') !== false) {
    $prefix = $settings['invoice_prefix_lazada'] ?? 'EI-LAZ-2026-';
} elseif (strpos($platLower, 'tiktok') !== false) {
    $prefix = $settings['invoice_prefix_tiktok'] ?? 'EI-TIK-2026-';
} else {
    $prefix = $settings['invoice_prefix_shopee'] ?? 'EI-SHO-2026-';
}
$sample = [
    'invoice_number'  => $prefix . '00001',
    'order_sn'        => '261213SAMPLE01',
    'platform_name'   => $platform,
    'buyer_name'      => 'Juan Dela Cruz',
    'buyer_tin'       => '123-456-789-00000',
    'buyer_address'   => '123 Sample St., Pasig City, Metro Manila',
    'issue_date'      => date('Y-m-d'),
    'total_amount'    => 1120.00,
    'vatable_sales'   => 1000.00,
    'vat_amount'      => 120.00,
    'shipping_fee'    => 0.00,
    'discount_amount' => 0.00,
    'withhold_income' => 0.00,
    'trans_class'     => '01',
    'items'           => [
        [
            'item_id'        => 'PRD-001',
            'product_name'   => 'Race-Spec Brake Pad Set',
            'variation_name' => 'Front / Rear',
            'quantity'       => 1,
            'unit_price'     => 1120.00,
            'subtotal'       => 1120.00
        ]
    ]
];

$pdf = new ShopeeInvoicePDF($settings, $sample);
$pdf->build();
$pdf->Output('I', 'Invoice_Template_Preview.pdf');
