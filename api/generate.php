<?php
// api/generate.php
// Batch generation of BIR Annex A1 Invoices and ZIP package

ini_set('display_errors', '0');
set_time_limit(0);
ini_set('memory_limit', '512M');

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/ShopeeInvoicePDF.php';

if (!isEinvLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Authentication required']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$input = json_decode($raw, true);

$storageDir = __DIR__ . '/../storage/invoices';
if (!is_dir($storageDir)) {
    @mkdir($storageDir, 0777, true);
}

// Handle ZIP-only finalization for chunked large batches
if (($input['action'] ?? '') === 'zip') {
    $pdfList = $input['pdf_filenames'] ?? [];
    $plat    = !empty($input['platform']) ? trim($input['platform']) : 'Shopee';
    if (empty($pdfList) || !is_array($pdfList)) {
        echo json_encode(['success' => false, 'error' => 'No PDF files provided for ZIP archive.']);
        exit;
    }

    $zipFilename = 'Invoices_' . preg_replace('/[^a-zA-Z0-9]/', '', $plat) . '_' . date('Ymd_His') . '.zip';
    $zipPath = $storageDir . '/' . $zipFilename;
    $zipDownloadUrl = null;

    $zip = new ZipArchive();
    if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
        foreach ($pdfList as $fileName) {
            $safeName = basename($fileName);
            $fullPath = $storageDir . '/' . $safeName;
            if (file_exists($fullPath)) {
                $zip->addFile($fullPath, $safeName);
            }
        }
        $zip->close();
        if (file_exists($zipPath)) {
            $zipDownloadUrl = BASE_URL . 'api/download.php?file=' . urlencode($zipFilename);
        }
    }

    echo json_encode([
        'success'          => true,
        'zip_filename'     => $zipFilename,
        'zip_download_url' => $zipDownloadUrl
    ]);
    exit;
}

if (empty($input['orders']) || !is_array($input['orders'])) {
    echo json_encode(['success' => false, 'error' => 'No orders selected for generation.']);
    exit;
}

$orders = $input['orders'];
$issueDate = !empty($input['issue_date']) ? $input['issue_date'] : date('Y-m-d');
$userName = $_SESSION['einv_username'] ?? 'admin';
$skipZip = !empty($input['skip_zip']);

try {
    $db = new Database();
    $conn = $db->getConnection();
    $settings = getEinvSettings($conn);

    $currYear = date('Y', strtotime($issueDate));
    $prefix = !empty($input['prefix']) ? trim($input['prefix']) : ($settings['invoice_prefix'] ?? "SI-SHP-{$currYear}-");

    $stmtMax = $conn->prepare("SELECT invoice_number FROM einv_invoices WHERE invoice_number LIKE ? ORDER BY id DESC LIMIT 1");
    $stmtMax->execute([$prefix . '%']);
    $lastInv = $stmtMax->fetchColumn();

    $seq = 1;
    if ($lastInv) {
        $parts = explode('-', $lastInv);
        $lastSeq = (int)end($parts);
        if ($lastSeq > 0) {
            $seq = $lastSeq + 1;
        }
    }

    if (!empty($input['starting_seq']) && (int)$input['starting_seq'] > $seq) {
        $seq = (int)$input['starting_seq'];
    }

    $generated = [];
    $pdfFilesForZip = [];

    $defaultPlatform = !empty($input['platform']) ? trim($input['platform']) : 'Shopee';

    $insertStmt = $conn->prepare("
        INSERT INTO einv_invoices 
        (invoice_number, order_sn, platform_name, buyer_name, buyer_tin, buyer_address, invoice_type, 
         doc_type, trans_class, order_date, issue_date, gross_items_total, shipping_fee, discount_amount, total_amount, 
         vatable_sales, vat_amount, vat_exempt_sales, zero_rated_sales, withhold_income, items_json, pdf_filename, status, created_by)
        VALUES 
        (:invoice_number, :order_sn, :platform_name, :buyer_name, :buyer_tin, :buyer_address, :invoice_type, 
         :doc_type, :trans_class, :order_date, :issue_date, :gross_items_total, :shipping_fee, :discount_amount, :total_amount, 
         :vatable_sales, :vat_amount, :vat_exempt_sales, :zero_rated_sales, :withhold_income, :items_json, :pdf_filename, 'generated', :created_by)
        ON DUPLICATE KEY UPDATE 
         buyer_name = VALUES(buyer_name),
         buyer_tin = VALUES(buyer_tin),
         buyer_address = VALUES(buyer_address),
         trans_class = VALUES(trans_class),
         withhold_income = VALUES(withhold_income),
         vatable_sales = VALUES(vatable_sales),
         vat_amount = VALUES(vat_amount),
         vat_exempt_sales = VALUES(vat_exempt_sales),
         zero_rated_sales = VALUES(zero_rated_sales),
         pdf_filename = VALUES(pdf_filename),
         updated_at = CURRENT_TIMESTAMP
    ");

    $sellerType = $settings['seller_type'] ?? '0';
    $vatStatus  = $settings['vat_status'] ?? 'VAT Registered';

    $conn->beginTransaction();
    foreach ($orders as $ord) {
        $orderSn = trim($ord['order_sn'] ?? '');
        if (empty($orderSn)) continue;

        $platformName    = !empty($ord['platform_name']) ? trim($ord['platform_name']) : $defaultPlatform;
        $invNumber       = $prefix . str_pad($seq++, 5, '0', STR_PAD_LEFT);

        $buyerName       = trim((string)($ord['buyer_name'] ?? '')) ?: 'CASH CUSTOMER';
        $buyerTin        = trim((string)($ord['buyer_tin'] ?? '')) ?: '000-000-000-00000';
        $buyerAddress    = trim((string)($ord['buyer_address'] ?? '')) ?: 'N/A';
        $invoiceType     = trim((string)($ord['invoice_type'] ?? '')) ?: 'Personal';
        $rawDocType      = trim((string)($ord['doc_type'] ?? ''));
        $docType         = in_array($rawDocType, ['01', '02', '03'], true) ? $rawDocType : '01';
        $defaultTrans    = ($sellerType === '2') ? '04' : (($sellerType === '1' || $vatStatus === 'Non-VAT Registered') ? '03' : '01');
        $rawTransClass   = trim((string)($ord['trans_class'] ?? ''));
        $transClass      = in_array($rawTransClass, ['01', '02', '03', '04'], true) ? $rawTransClass : $defaultTrans;
        $orderDate       = !empty($ord['order_date']) ? $ord['order_date'] : date('Y-m-d H:i:s');
        $grandTotal      = (float)($ord['grand_total'] ?? 0);
        $shippingFee     = (float)($ord['shipping_fee'] ?? 0);
        $discountAmount  = (float)($ord['discount_amount'] ?? 0);
        $grossItemsTotal = (float)($ord['gross_items_total'] ?? 0);
        $withholdIncome  = max(0.00, round((float)($ord['withhold_income'] ?? 0), 2));
        $items           = $ord['items'] ?? [];

        if ($transClass === '01' && $sellerType !== '1') {
            $vatableSales   = round($grandTotal / 1.12, 2);
            $vatAmount      = round($grandTotal - $vatableSales, 2);
            $vatExemptSales = 0.00;
            $zeroRatedSales = 0.00;
        } elseif ($transClass === '02') {
            $vatableSales   = 0.00;
            $vatAmount      = 0.00;
            $vatExemptSales = 0.00;
            $zeroRatedSales = round($grandTotal, 2);
        } else {
            $vatableSales   = 0.00;
            $vatAmount      = 0.00;
            $vatExemptSales = round($grandTotal, 2);
            $zeroRatedSales = 0.00;
        }

        $pdfFileName = $orderSn . '.pdf';
        $fullPdfPath = $storageDir . '/' . $pdfFileName;

        $invoicePayload = [
            'invoice_number'    => $invNumber,
            'order_sn'          => $orderSn,
            'platform_name'     => $platformName,
            'buyer_name'        => $buyerName,
            'buyer_tin'         => $buyerTin,
            'buyer_address'     => $buyerAddress,
            'invoice_type'      => $invoiceType,
            'doc_type'          => $docType,
            'trans_class'       => $transClass,
            'order_date'        => $orderDate,
            'issue_date'        => $issueDate,
            'total_amount'      => $grandTotal,
            'vatable_sales'     => $vatableSales,
            'vat_amount'        => $vatAmount,
            'vat_exempt_sales'  => $vatExemptSales,
            'zero_rated_sales'  => $zeroRatedSales,
            'withhold_income'   => $withholdIncome,
            'shipping_fee'      => $shippingFee,
            'discount_amount'   => $discountAmount,
            'gross_items_total' => $grossItemsTotal,
            'items'             => $items
        ];

        // Generate PDF invoice
        $pdf = new ShopeeInvoicePDF($settings, $invoicePayload);
        $pdf->build();
        $pdf->Output('F', $fullPdfPath);

        // Store into DB
        $insertStmt->execute([
            ':invoice_number'    => $invNumber,
            ':order_sn'          => $orderSn,
            ':platform_name'     => $platformName,
            ':buyer_name'        => $buyerName,
            ':buyer_tin'         => $buyerTin,
            ':buyer_address'     => $buyerAddress,
            ':invoice_type'      => $invoiceType,
            ':doc_type'          => $docType,
            ':trans_class'       => $transClass,
            ':order_date'        => $orderDate,
            ':issue_date'        => $issueDate,
            ':gross_items_total' => $grossItemsTotal,
            ':shipping_fee'      => $shippingFee,
            ':discount_amount'   => $discountAmount,
            ':total_amount'      => $grandTotal,
            ':vatable_sales'     => $vatableSales,
            ':vat_amount'        => $vatAmount,
            ':vat_exempt_sales'  => $vatExemptSales,
            ':zero_rated_sales'  => $zeroRatedSales,
            ':withhold_income'   => $withholdIncome,
            ':items_json'        => json_encode($items),
            ':pdf_filename'      => $pdfFileName,
            ':created_by'        => $userName
        ]);

        $generated[] = [
            'order_sn'       => $orderSn,
            'invoice_number' => $invNumber,
            'buyer_name'     => $buyerName,
            'total_amount'   => $grandTotal,
            'pdf_filename'   => $pdfFileName
        ];

        if (file_exists($fullPdfPath)) {
            $pdfFilesForZip[$pdfFileName] = $fullPdfPath;
        }
    }
    $conn->commit();

    $zipFilename = null;
    $zipDownloadUrl = null;

    if (!$skipZip && !empty($pdfFilesForZip)) {
        $zipFilename = 'Invoices_' . preg_replace('/[^a-zA-Z0-9]/', '', $defaultPlatform) . '_' . date('Ymd_His') . '.zip';
        $zipPath = $storageDir . '/' . $zipFilename;

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
            foreach ($pdfFilesForZip as $localName => $filePath) {
                $zip->addFile($filePath, $localName);
            }
            $zip->close();

            if (file_exists($zipPath)) {
                $zipDownloadUrl = BASE_URL . 'api/download.php?file=' . urlencode($zipFilename);
            }
        }
    }

    echo json_encode([
        'success'          => true,
        'generated_count'  => count($generated),
        'next_seq'         => $seq,
        'zip_filename'     => $zipFilename,
        'zip_download_url' => $zipDownloadUrl,
        'invoices'         => $generated
    ]);

} catch (Exception $e) {
    if (isset($conn) && $conn->inTransaction()) {
        $conn->rollBack();
    }
    echo json_encode(['success' => false, 'error' => 'Generation error: ' . $e->getMessage()]);
}
