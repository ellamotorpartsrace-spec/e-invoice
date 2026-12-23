<?php
// settings.php — Modern Store, Permits, EIS Gateway, E-Signature & Account Settings
$pageTitle = 'Settings';
require_once __DIR__ . '/includes/header.php';

$db = new Database();
$conn = $db->getConnection();
$settings = getEinvSettings($conn);
$sigExists = file_exists(__DIR__ . '/storage/signatures/store_signature.png');
$sigUrl = $sigExists ? (BASE_URL . 'storage/signatures/store_signature.png?v=' . time()) : '';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h2 class="fw-bold mb-1" style="letter-spacing: -0.02em;">Settings</h2>
        <p class="text-secondary small mb-0">Manage business profile, invoice prefixes, EIS gateway credentials, e-signature, and password.</p>
    </div>
</div>

<!-- Horizontal Segmented Tabs -->
<div class="mb-4">
    <div class="platform-tabs flex-wrap" id="settingsTabs">
        <button type="button" class="platform-tab settings-tab-btn active" data-tab="business" onclick="switchSettingsTab('business')">
            <i class="fa-solid fa-building"></i>
            <span>Business &amp; Tax</span>
        </button>
        <button type="button" class="platform-tab settings-tab-btn" data-tab="series" onclick="switchSettingsTab('series')">
            <i class="fa-solid fa-hashtag"></i>
            <span>Series &amp; Permits</span>
        </button>
        <button type="button" class="platform-tab settings-tab-btn" data-tab="template" onclick="switchSettingsTab('template')">
            <i class="fa-solid fa-file-invoice"></i>
            <span>Invoice Template</span>
        </button>
        <button type="button" class="platform-tab settings-tab-btn" data-tab="eis" onclick="switchSettingsTab('eis')">
            <i class="fa-solid fa-server"></i>
            <span>EIS Gateway</span>
        </button>
        <button type="button" class="platform-tab settings-tab-btn" data-tab="signature" onclick="switchSettingsTab('signature')">
            <i class="fa-solid fa-signature"></i>
            <span>E-Signature</span>
        </button>
        <button type="button" class="platform-tab settings-tab-btn" data-tab="account" onclick="switchSettingsTab('account')">
            <i class="fa-solid fa-key"></i>
            <span>Account</span>
        </button>
    </div>
</div>

<div>
    <form id="settingsForm" onsubmit="saveSettings(event)">

            <!-- Tab 1: Business & Tax -->
            <div class="app-card settings-panel" id="panel-business">
                <div class="card-header-modern">
                    <div>
                        <h5 class="fw-bold mb-1 fs-6"><i class="fa-solid fa-building text-danger me-2"></i>Business &amp; Tax Profile</h5>
                        <p class="text-secondary small mb-0">Details printed on your Sales Invoices and included in JSON payloads.</p>
                    </div>
                </div>
                <div class="p-4">
                    <div class="row g-3 mb-3">
                        <div class="col-12">
                            <label class="form-label small fw-bold text-secondary">Registered Business Name</label>
                            <input type="text" class="form-control" name="store_name" value="<?= htmlspecialchars($settings['store_name'] ?? 'ELLA MOTORPARTS RACE-SPEC') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-secondary">VAT Status</label>
                            <select class="form-select" name="vat_status">
                                <option value="VAT Registered" <?= ($settings['vat_status'] ?? '') === 'VAT Registered' ? 'selected' : '' ?>>VAT Registered (12% VAT)</option>
                                <option value="Non-VAT Registered" <?= ($settings['vat_status'] ?? '') === 'Non-VAT Registered' ? 'selected' : '' ?>>Non-VAT Registered</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-secondary">Seller Type (EIS v2.3)</label>
                            <select class="form-select" name="seller_type">
                                <option value="0" <?= ($settings['seller_type'] ?? '0') === '0' ? 'selected' : '' ?>>0 : VAT Registered</option>
                                <option value="1" <?= ($settings['seller_type'] ?? '') === '1' ? 'selected' : '' ?>>1 : Non-VAT Registered</option>
                                <option value="2" <?= ($settings['seller_type'] ?? '') === '2' ? 'selected' : '' ?>>2 : Registered Business Enterprise (RBE)</option>
                            </select>
                        </div>
                    </div>

                    <div class="settings-section-divider"></div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-secondary">TIN (with Branch Code)</label>
                            <input type="text" class="form-control font-mono" name="store_tin" value="<?= htmlspecialchars($settings['store_tin'] ?? '123-456-789-00000') ?>" placeholder="123-456-789-00000" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-secondary">Official Email</label>
                            <input type="email" class="form-control" name="store_email" value="<?= htmlspecialchars($settings['store_email'] ?? 'taxpayer@example.com') ?>" placeholder="taxpayer@example.com" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-secondary">Contact Number</label>
                            <input type="text" class="form-control" name="store_contact" value="<?= htmlspecialchars($settings['store_contact'] ?? '(02) 8123-4567') ?>">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-bold text-secondary">Registered Business Address</label>
                        <input type="text" class="form-control" name="store_address" value="<?= htmlspecialchars($settings['store_address'] ?? '') ?>" required>
                    </div>

                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-enterprise-primary px-4 py-2 rounded-pill fw-bold btn-save-main">
                            <i class="fa-solid fa-floppy-disk me-2"></i> Save Settings
                        </button>
                    </div>
                </div>
            </div>

            <!-- Tab 2: Series & Permits -->
            <div class="app-card settings-panel d-none" id="panel-series">
                <div class="card-header-modern">
                    <div>
                        <h5 class="fw-bold mb-1 fs-6"><i class="fa-solid fa-hashtag text-danger me-2"></i>Invoice Series &amp; Permits</h5>
                        <p class="text-secondary small mb-0">Channel prefixes and permit numbers printed on invoices.</p>
                    </div>
                </div>
                <div class="p-4">
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-secondary"><i class="fa-solid fa-bag-shopping me-1" style="color: #ee4d2d;"></i>Shopee Prefix</label>
                            <input type="text" class="form-control font-mono" name="invoice_prefix_shopee" value="<?= htmlspecialchars($settings['invoice_prefix_shopee'] ?? ($settings['invoice_prefix'] ?? 'SI-SHP-' . date('Y') . '-')) ?>" required>
                            <div class="form-text" style="font-size:0.72rem;">e.g. SI-SHP-<?= date('Y') ?>-</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-secondary"><i class="fa-solid fa-heart text-primary me-1"></i>Lazada Prefix</label>
                            <input type="text" class="form-control font-mono" name="invoice_prefix_lazada" value="<?= htmlspecialchars($settings['invoice_prefix_lazada'] ?? 'SI-LAZ-' . date('Y') . '-') ?>" required>
                            <div class="form-text" style="font-size:0.72rem;">e.g. SI-LAZ-<?= date('Y') ?>-</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-secondary"><i class="fa-brands fa-tiktok me-1"></i>TikTok Shop Prefix</label>
                            <input type="text" class="form-control font-mono" name="invoice_prefix_tiktok" value="<?= htmlspecialchars($settings['invoice_prefix_tiktok'] ?? 'SI-TT-' . date('Y') . '-') ?>" required>
                            <div class="form-text" style="font-size:0.72rem;">e.g. SI-TT-<?= date('Y') ?>-</div>
                        </div>
                    </div>

                    <div class="settings-section-divider"></div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-secondary">PTI No. (Permit to Issue e-Invoice)</label>
                            <input type="text" class="form-control font-mono" name="pti_no" value="<?= htmlspecialchars($settings['pti_no'] ?? '') ?>" placeholder="e.g. PTI-2026-00001">
                            <div class="form-text" style="font-size:0.72rem;">Separate from CAS PTU / AC under RMC No. 98-2026.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-secondary">Permit to Use / CAS ACN</label>
                            <input type="text" class="form-control font-mono" name="permit_no" value="<?= htmlspecialchars($settings['permit_no'] ?? 'CAS-POS-2026-00001') ?>">
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-secondary">ATP / Accreditation No.</label>
                            <input type="text" class="form-control font-mono" name="atp_no" value="<?= htmlspecialchars($settings['atp_no'] ?? '3AU00000000000') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-secondary">Fallback Prefix</label>
                            <input type="text" class="form-control font-mono" name="invoice_prefix" value="<?= htmlspecialchars($settings['invoice_prefix'] ?? 'SI-SHP-' . date('Y') . '-') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-secondary">Approved Series Range</label>
                            <input type="text" class="form-control font-mono" name="approved_series" value="<?= htmlspecialchars($settings['approved_series'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-enterprise-primary px-4 py-2 rounded-pill fw-bold btn-save-main">
                            <i class="fa-solid fa-floppy-disk me-2"></i> Save Settings
                        </button>
                    </div>
                </div>
            </div>

            <!-- Tab 2.5: Invoice Template -->
            <div class="app-card settings-panel d-none" id="panel-template">
                <div class="card-header-modern">
                    <div class="d-flex flex-wrap align-items-center justify-content-between w-100 gap-2">
                        <div>
                            <h5 class="fw-bold mb-1 fs-6"><i class="fa-solid fa-file-invoice text-danger me-2"></i>Invoice PDF Template</h5>
                            <p class="text-secondary small mb-0">Customize header text, accent colors, optional sections, and footer note on generated PDFs.</p>
                        </div>
                        <a href="<?= BASE_URL ?>api/preview_sample_pdf.php?platform=Shopee" id="btnPreviewSamplePdf" target="_blank" class="btn btn-sm btn-outline-dark rounded-pill px-3 fw-bold">
                            <i class="fa-regular fa-file-pdf text-danger me-1"></i> Preview Sample PDF
                        </a>
                    </div>
                </div>
                <div class="p-4">
                    <div class="row g-4 align-items-start">
                        <!-- Template Controls -->
                        <div class="col-lg-5">
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-secondary">Store Tagline</label>
                                <input type="text" class="form-control" name="store_tagline" id="tplTagline" value="<?= htmlspecialchars($settings['store_tagline'] ?? 'MOTORCYCLE PARTS, ACCESSORIES & RACE-SPEC') ?>" oninput="updateTplPreview()" placeholder="Displayed under business name">
                            </div>

                            <div class="row g-2 mb-3">
                                <div class="col-sm-6">
                                    <label class="form-label small fw-bold text-secondary">Invoice Title</label>
                                    <input type="text" class="form-control" name="invoice_title" id="tplTitle" value="<?= htmlspecialchars($settings['invoice_title'] ?? 'SALES INVOICE') ?>" oninput="updateTplPreview()">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label small fw-bold text-secondary">Invoice Subtitle</label>
                                    <input type="text" class="form-control" name="invoice_subtitle" id="tplSubtitle" value="<?= htmlspecialchars($settings['invoice_subtitle'] ?? 'ELECTRONIC SALES INVOICE') ?>" oninput="updateTplPreview()">
                                </div>
                            </div>

                            <div class="row g-2 mb-3">
                                <div class="col-sm-8" id="tplAccentCol">
                                    <label class="form-label small fw-bold text-secondary">Color Accent</label>
                                    <select class="form-select" name="invoice_accent_mode" id="tplAccentMode" onchange="updateTplPreview()">
                                        <option value="platform" <?= ($settings['invoice_accent_mode'] ?? 'platform') === 'platform' ? 'selected' : '' ?>>Match Channel Colors</option>
                                        <option value="brand" <?= ($settings['invoice_accent_mode'] ?? '') === 'brand' ? 'selected' : '' ?>>Ella Brand Crimson</option>
                                        <option value="custom" <?= ($settings['invoice_accent_mode'] ?? '') === 'custom' ? 'selected' : '' ?>>Custom Color</option>
                                    </select>
                                </div>
                                <div class="col-sm-4" id="tplCustomColorWrap" style="<?= ($settings['invoice_accent_mode'] ?? 'platform') === 'custom' ? '' : 'display:none;' ?>">
                                    <label class="form-label small fw-bold text-secondary">Pick Color</label>
                                    <input type="color" class="form-control form-control-color w-100" name="invoice_custom_color" id="tplCustomColor" value="<?= htmlspecialchars($settings['invoice_custom_color'] ?? '#e11d2a') ?>" oninput="updateTplPreview()" style="height: 40px;">
                                </div>
                                <div class="col-sm-4" id="tplSaleTypeCol">
                                    <label class="form-label small fw-bold text-secondary">Sale Type</label>
                                    <select class="form-select" name="invoice_sale_type" id="tplSaleType" onchange="updateTplPreview()">
                                        <option value="CASH" <?= ($settings['invoice_sale_type'] ?? 'CASH') === 'CASH' ? 'selected' : '' ?>>Cash</option>
                                        <option value="CHARGE" <?= ($settings['invoice_sale_type'] ?? '') === 'CHARGE' ? 'selected' : '' ?>>Charge</option>
                                    </select>
                                </div>
                            </div>

                            <div class="rounded-3 border overflow-hidden mb-3" style="border-color: var(--border-color) !important;">
                                <div class="px-3 py-2 border-bottom small fw-bold text-secondary" style="background: var(--bg-subtle); border-color: var(--border-color) !important;">
                                    Visible PDF Sections
                                </div>
                                <div class="divide-y">
                                    <label class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom cursor-pointer mb-0" style="border-color: var(--border-subtle) !important;">
                                        <span class="small">Store Logo in Header</span>
                                        <input type="hidden" name="invoice_show_logo" value="0">
                                        <span class="form-check form-switch mb-0">
                                            <input class="form-check-input" type="checkbox" id="tplShowLogo" name="invoice_show_logo" value="1" <?= ($settings['invoice_show_logo'] ?? '1') === '1' ? 'checked' : '' ?> onchange="updateTplPreview()">
                                        </span>
                                    </label>
                                    <label class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom cursor-pointer mb-0" style="border-color: var(--border-subtle) !important;">
                                        <span class="small">SC / PWD / Solo Parent ID Box</span>
                                        <input type="hidden" name="invoice_show_sc_pwd" value="0">
                                        <span class="form-check form-switch mb-0">
                                            <input class="form-check-input" type="checkbox" id="tplShowScPwd" name="invoice_show_sc_pwd" value="1" <?= ($settings['invoice_show_sc_pwd'] ?? '1') === '1' ? 'checked' : '' ?> onchange="updateTplPreview()">
                                        </span>
                                    </label>
                                    <label class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom cursor-pointer mb-0" style="border-color: var(--border-subtle) !important;">
                                        <span class="small">Always Show Withholding Tax (CWT)</span>
                                        <input type="hidden" name="invoice_show_cwt" value="0">
                                        <span class="form-check form-switch mb-0">
                                            <input class="form-check-input" type="checkbox" id="tplShowCwt" name="invoice_show_cwt" value="1" <?= ($settings['invoice_show_cwt'] ?? '1') === '1' ? 'checked' : '' ?> onchange="updateTplPreview()">
                                        </span>
                                    </label>
                                    <label class="d-flex align-items-center justify-content-between px-3 py-2 cursor-pointer mb-0">
                                        <span class="small">Authorized Signatory Box</span>
                                        <input type="hidden" name="invoice_show_signature" value="0">
                                        <span class="form-check form-switch mb-0">
                                            <input class="form-check-input" type="checkbox" id="tplShowSignature" name="invoice_show_signature" value="1" <?= ($settings['invoice_show_signature'] ?? '1') === '1' ? 'checked' : '' ?> onchange="updateTplPreview()">
                                        </span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Complete A4 E-Invoice Paper Preview -->
                        <div class="col-lg-7">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <span class="small fw-bold text-secondary">Live E-Invoice Paper Preview</span>
                                <div class="platform-tabs tpl-chan-tabs" role="group" aria-label="Preview Channel">
                                    <button type="button" class="platform-tab tpl-chan-btn active" data-platform="Shopee" data-chan="Shopee" onclick="setTplChannel('Shopee')">
                                        <i class="fa-solid fa-bag-shopping"></i>
                                        <span>Shopee</span>
                                    </button>
                                    <button type="button" class="platform-tab tpl-chan-btn" data-platform="Lazada" data-chan="Lazada" onclick="setTplChannel('Lazada')">
                                        <i class="fa-solid fa-heart"></i>
                                        <span>Lazada</span>
                                    </button>
                                    <button type="button" class="platform-tab tpl-chan-btn" data-platform="TikTok Shop" data-chan="TikTok Shop" onclick="setTplChannel('TikTok Shop')">
                                        <i class="fa-brands fa-tiktok"></i>
                                        <span>TikTok</span>
                                    </button>
                                </div>
                            </div>

                            <!-- Complete Paper Sheet -->
                            <div class="rounded-3 border p-3 p-md-4 shadow-sm" id="tplLiveCard" style="background: #ffffff; color: #1e293b; border-color: #e2e8f0 !important; font-size: 0.68rem; line-height: 1.35;">
                                <!-- 0. Top Accent Line -->
                                <div id="tplTopBar" class="mb-3" style="height: 1.5px; background: #ee4d2d; border-radius: 1px;"></div>

                                <!-- 1. Seller & Invoice Header -->
                                <div class="row g-2 align-items-start mb-2">
                                    <div class="col-3" id="prevLogoCol">
                                        <img src="<?= BASE_URL ?>assets/img/logo-horizontal.png?v=<?= file_exists(__DIR__ . '/assets/img/logo-horizontal.png') ? filemtime(__DIR__ . '/assets/img/logo-horizontal.png') : '2.0' ?>" alt="Logo" style="width:100%; max-width:110px; height:auto;">
                                    </div>
                                    <div class="col-5" id="prevSellerCol">
                                        <div class="fw-bold" id="prevStoreName" style="font-size:0.74rem; color:#0f172a;"></div>
                                        <div class="fw-bold" id="prevTagline" style="font-size:0.6rem; color:#64748b;"></div>
                                        <div id="prevStoreTin" style="font-size:0.6rem; color:#475569;"></div>
                                        <div id="prevStoreAddr" style="font-size:0.58rem; color:#475569;"></div>
                                        <div id="prevStoreContact" style="font-size:0.58rem; color:#475569;"></div>
                                    </div>
                                    <div class="col-4 text-end">
                                        <div class="fw-bold" id="prevTitle" style="font-size:0.95rem; color:#0f172a; line-height:1.05;">SALES INVOICE</div>
                                        <div class="fw-bold" id="prevSubtitle" style="font-size:0.56rem; color:#64748b; margin-top:2px;">ELECTRONIC SALES INVOICE</div>
                                        <div class="fw-bold mt-1" id="prevChannelLabel" style="font-size:0.58rem; color:#ee4d2d;">SHOPEE ORDER</div>
                                        <div class="mt-1 px-2 py-1 rounded font-mono fw-bold text-center" id="prevInvBadge" style="font-size:0.64rem; border:1px solid #cbd5e1; color:#0f172a; background:#f8fafc;">
                                            Invoice No: EI-SHO-2026-00001
                                        </div>
                                    </div>
                                </div>

                                <!-- 2. Cash/Charge Sales & Date Bar -->
                                <div class="d-flex justify-content-between align-items-center py-1 mb-2" style="font-size:0.62rem;">
                                    <div class="d-flex align-items-center gap-3" id="prevSaleTypeWrap">
                                        <span id="prevCashWrap" class="d-inline-flex align-items-center gap-1"><span id="prevCashCheck" class="d-inline-flex align-items-center justify-content-center border" style="width:12px; height:12px; border-color:#cbd5e1 !important; color:#0f172a; font-size:0.58rem;">✓</span> <strong>CASH SALES</strong></span>
                                        <span id="prevChargeWrap" class="d-inline-flex align-items-center gap-1" style="color:#64748b;"><span id="prevChargeCheck" class="d-inline-flex align-items-center justify-content-center border" style="width:12px; height:12px; border-color:#cbd5e1 !important; color:#64748b; font-size:0.58rem;">&nbsp;</span> CHARGE SALES</span>
                                    </div>
                                    <div>
                                        <span style="color:#64748b;">Date Issued :</span>
                                        <strong class="border-bottom pb-0 px-1" style="border-color:#cbd5e1 !important;"><?= date('F d, Y') ?></strong>
                                    </div>
                                </div>

                                <!-- 3. Buyer Info Box -->
                                <div class="rounded border p-2 mb-2" id="prevBuyerBox" style="background:#f8fafc; border-color:#e2e8f0 !important; font-size:0.6rem;">
                                    <div class="d-flex justify-content-between fw-bold mb-1" style="color:#64748b; font-size:0.55rem;">
                                        <span>SOLD TO</span>
                                        <span><span id="prevOrderLabel">SHOPEE ORDER SN:</span> <span style="color:#475569;">261213SAMPLE01</span></span>
                                    </div>
                                    <div class="row g-1">
                                        <div class="col-7">
                                            <div><span style="color:#64748b;">Registered Name :</span> <strong>JUAN DELA CRUZ</strong></div>
                                            <div><span style="color:#64748b;">Delivery Address :</span> 123 Sample St., Pasig City, Metro Manila</div>
                                        </div>
                                        <div class="col-5 text-end">
                                            <div><span style="color:#64748b;">TIN :</span> <strong class="font-mono">123-456-789-00000</strong></div>
                                        </div>
                                    </div>
                                </div>

                                <!-- 4. Line Items Table -->
                                <div class="rounded border overflow-hidden mb-2" id="prevTableWrap" style="border-color:#e2e8f0 !important; background:#ffffff;">
                                    <div class="d-flex justify-content-between px-2 py-1 fw-bold text-white" style="background:#1e293b; font-size:0.56rem;">
                                        <span style="width:7%;">#</span>
                                        <span style="width:45%;">ITEM DESCRIPTION</span>
                                        <span style="width:10%; text-align:center;">QTY</span>
                                        <span style="width:19%; text-align:right;">UNIT PRICE (PHP)</span>
                                        <span style="width:19%; text-align:right;">AMOUNT (PHP)</span>
                                    </div>
                                    <div class="d-flex justify-content-between px-2 py-1 border-bottom" style="border-color:#e2e8f0 !important; font-size:0.6rem;">
                                        <span style="width:7%;">1</span>
                                        <span style="width:45%;">Race-Spec Brake Pad Set [Front / Rear]</span>
                                        <span style="width:10%; text-align:center;">1</span>
                                        <span style="width:19%; text-align:right;" class="font-mono">1,120.00</span>
                                        <span style="width:19%; text-align:right;" class="font-mono fw-semibold">1,120.00</span>
                                    </div>
                                    <div class="text-center py-2 fst-italic" id="prevClosureText" style="font-size:0.58rem; color:#64748b;">
                                        - NOTHING FOLLOWS -
                                    </div>
                                </div>

                                <!-- 5. Dual Tax Breakdown & Payment Summary -->
                                <div class="row g-2 mb-2">
                                    <div class="col-6">
                                        <div class="rounded border h-100 overflow-hidden" id="prevVatBox" style="background:#ffffff; border-color:#e2e8f0 !important;">
                                            <div class="px-2 py-1 fw-bold border-bottom" id="prevVatHdr" style="background:#f8fafc; border-color:#e2e8f0 !important; font-size:0.58rem; color:#0f172a;">
                                                VAT BREAKDOWN
                                            </div>
                                            <div class="p-2" style="font-size:0.6rem;">
                                                <div class="d-flex justify-content-between"><span>VATable Sales</span><span class="font-mono">PHP 1,000.00</span></div>
                                                <div class="d-flex justify-content-between fw-bold" id="prevVatAmtRow" style="color:#0f172a;"><span>VAT Amount (12%)</span><span class="font-mono">PHP 120.00</span></div>
                                                <div class="d-flex justify-content-between"><span>Zero-Rated Sales</span><span class="font-mono">0.00</span></div>
                                                <div class="d-flex justify-content-between"><span>VAT-Exempt Sales</span><span class="font-mono">0.00</span></div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="rounded border h-100 d-flex flex-column justify-content-between overflow-hidden" id="prevPayBox" style="background:#ffffff; border-color:#e2e8f0 !important;">
                                            <div>
                                                <div class="px-2 py-1 fw-bold border-bottom" id="prevPayHdr" style="background:#f8fafc; border-color:#e2e8f0 !important; font-size:0.58rem; color:#0f172a;">
                                                    PAYMENT &amp; SETTLEMENT SUMMARY
                                                </div>
                                                <div class="p-2 pb-1" style="font-size:0.6rem;">
                                                    <div class="d-flex justify-content-between"><span>Gross Sales</span><span class="font-mono">PHP 1,120.00</span></div>
                                                    <div class="d-flex justify-content-between"><span>Less: Discounts</span><span class="font-mono">0.00</span></div>
                                                    <div class="d-flex justify-content-between"><span>Add: Shipping Fee</span><span class="font-mono">0.00</span></div>
                                                    <div class="d-flex justify-content-between" id="prevCwtRow" style="color:#64748b;"><span>Less: Withholding Tax (CWT)</span><span class="font-mono">0.00</span></div>
                                                    <div class="d-flex justify-content-between fst-italic" style="color:#64748b;"><span>(12% VAT Included Above)</span><span class="font-mono">PHP 120.00</span></div>
                                                </div>
                                            </div>
                                            <div class="p-1 px-2 text-white fw-bold d-flex justify-content-between" id="prevDueBar" style="background:#0f172a; border-left: 4px solid #ee4d2d; font-size:0.64rem;">
                                                <span id="prevDueLabel">TOTAL AMOUNT DUE</span>
                                                <span class="font-mono">PHP 1,120.00</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- 6. SC / PWD / Solo Parent Box -->
                                <div class="rounded border p-2 mb-2" id="prevScPwdBox" style="background:#ffffff; border-color:#e2e8f0 !important; font-size:0.56rem; color:#475569;">
                                    <div><strong>SC/PWD/NAAC/MOV/Solo Parent ID No. :</strong> N/A (Standard E-Commerce Transaction) &nbsp;|&nbsp; <strong>Signature:</strong> ____________</div>
                                    <div class="fst-italic mt-1" style="font-size:0.52rem; color:#64748b;">Applicable for qualified Senior Citizen, PWD, or Solo Parent buyers claiming statutory discounts.</div>
                                </div>

                                <!-- 7. Footer: Permits & Series (Left) | Signature Card (Right) -->
                                <div class="pt-2 border-top" id="prevFooterWrap" style="border-color:#e2e8f0 !important;">
                                    <div class="row g-2 align-items-start">
                                        <div class="col-7" style="font-size:0.56rem; color:#475569; line-height:1.5;">
                                            <div id="prevPermitLine">PTU / CAS-ACN: CAS-POS-2026-00001</div>
                                            <div id="prevSeriesLine">SERIES: EI-SHO-2026-00001 - EI-SHO-2026-99999</div>
                                        </div>
                                        <div class="col-5" id="prevSigCardWrap">
                                        <div class="rounded border text-center overflow-hidden" style="background:#ffffff; border-color:#e2e8f0 !important;">
                                            <div class="py-1 fw-bold border-bottom" id="prevSigHdr" style="background:#f8fafc; border-color:#e2e8f0 !important; color:#475569; font-size:0.52rem;">
                                                AUTHORIZED REPRESENTATIVE
                                            </div>
                                            <div class="p-1" style="min-height: 36px;">
                                                <img id="prevSigImg" src="<?= $sigUrl ?>" alt="" style="max-height: 24px; width: auto; <?= $sigExists ? '' : 'display:none;' ?>">
                                                <div class="border-top mt-1 pt-1 fw-bold" id="prevSigName" style="font-size:0.56rem; color:#0f172a; border-color:#cbd5e1 !important;">
                                                    <?= htmlspecialchars(strtoupper($settings['signatory_name'] ?? 'JUAN DELA CRUZ')) ?>
                                                </div>
                                                <div id="prevSigDesig" style="font-size:0.5rem; color:#64748b;">
                                                    <?= htmlspecialchars($settings['signatory_designation'] ?? 'Authorized Representative') ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end mt-4">
                        <button type="submit" class="btn btn-enterprise-primary px-4 py-2 rounded-pill fw-bold btn-save-main">
                            <i class="fa-solid fa-floppy-disk me-2"></i> Save Settings
                        </button>
                    </div>
                </div>
            </div>

            <!-- Tab 3: EIS Gateway -->
            <div class="app-card settings-panel d-none" id="panel-eis">
                <div class="card-header-modern">
                    <div>
                        <h5 class="fw-bold mb-1 fs-6"><i class="fa-solid fa-server text-danger me-2"></i>EIS Gateway Configuration</h5>
                        <p class="text-secondary small mb-0">API credentials and keys for sandbox or production transmission.</p>
                    </div>
                </div>
                <div class="p-4">
                    <div class="settings-callout mb-4">
                        <div class="d-flex gap-2 align-items-start small text-secondary">
                            <i class="fa-solid fa-circle-info text-info mt-1"></i>
                            <div>
                                Obtain your User ID, Application ID, Secret Key, and Signing Key-Pair from <a href="https://eis-cert.bir.gov.ph" target="_blank" class="fw-semibold text-decoration-none">eis-cert.bir.gov.ph</a>.
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-secondary">Gateway Status</label>
                            <select class="form-select" name="eis_enabled">
                                <option value="0" <?= ($settings['eis_enabled'] ?? '0') === '0' ? 'selected' : '' ?>>Disabled (PDF Only)</option>
                                <option value="1" <?= ($settings['eis_enabled'] ?? '') === '1' ? 'selected' : '' ?>>Enabled (Direct API Transmission)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-secondary">Environment</label>
                            <select class="form-select" name="eis_env" id="eisEnvSelect" onchange="toggleProdKeyVisibility()">
                                <option value="sandbox" <?= ($settings['eis_env'] ?? 'sandbox') === 'sandbox' ? 'selected' : '' ?>>Sandbox (eis-cert.bir.gov.ph)</option>
                                <option value="production" <?= ($settings['eis_env'] ?? '') === 'production' ? 'selected' : '' ?>>Production (eis.bir.gov.ph)</option>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-secondary">Accreditation ID</label>
                            <input type="text" class="form-control font-mono" name="eis_accreditation_id" value="<?= htmlspecialchars($settings['eis_accreditation_id'] ?? '20146IT4') ?>" placeholder="20146IT4" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-secondary">EIS Portal User ID</label>
                            <input type="text" class="form-control font-mono" name="eis_user_id" value="<?= htmlspecialchars($settings['eis_user_id'] ?? '') ?>" placeholder="User ID">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-secondary">EIS Portal Password</label>
                            <input type="password" class="form-control font-mono" name="eis_password" value="<?= htmlspecialchars($settings['eis_password'] ?? '') ?>" placeholder="••••••••">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-secondary">Application ID</label>
                            <input type="text" class="form-control font-mono" name="eis_application_id" value="<?= htmlspecialchars($settings['eis_application_id'] ?? '') ?>" placeholder="App ID">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-secondary">Application Secret Key</label>
                            <input type="password" class="form-control font-mono" name="eis_application_secret" value="<?= htmlspecialchars($settings['eis_application_secret'] ?? '') ?>" placeholder="••••••••">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-secondary">Signing Key ID (<code>kid</code>)</label>
                            <input type="text" class="form-control font-mono" name="eis_jws_key_id" value="<?= htmlspecialchars($settings['eis_jws_key_id'] ?? '6VdQnBkKzC') ?>">
                        </div>
                    </div>

                    <div class="settings-section-divider"></div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">Taxpayer Digital Signing Private Key (RSA PEM)</label>
                        <textarea class="form-control font-mono small" name="eis_private_key" rows="4" placeholder="-----BEGIN PRIVATE KEY-----&#10;...&#10;-----END PRIVATE KEY-----" style="font-size:0.78rem;"><?= htmlspecialchars($settings['eis_private_key'] ?? '') ?></textarea>
                        <div class="form-text" style="font-size:0.72rem;">Used locally by PHP OpenSSL to sign each invoice via JWS RS256.</div>
                    </div>

                    <div class="mb-4" id="prodPublicKeyGroup">
                        <label class="form-label small fw-bold text-secondary">Production Gateway RSA Public Key (Base64 or PEM)</label>
                        <textarea class="form-control font-mono small" name="eis_prod_public_key" rows="3" placeholder="Paste BIR Production 2048-bit RSA Public Key here when switching to Production..." style="font-size:0.78rem;"><?= htmlspecialchars($settings['eis_prod_public_key'] ?? '') ?></textarea>
                        <div class="form-text" style="font-size:0.72rem;">Required when Environment is set to Production. Sandbox uses the built-in sandbox key.</div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <button type="button" class="btn btn-outline-dark px-3 py-2 rounded-pill fw-bold" onclick="runBirEisTest()">
                            <i class="fa-solid fa-vial-circle-check text-danger me-2"></i> Run EIS Self-Test
                        </button>
                        <button type="submit" class="btn btn-enterprise-primary px-4 py-2 rounded-pill fw-bold btn-save-main">
                            <i class="fa-solid fa-floppy-disk me-2"></i> Save Settings
                        </button>
                    </div>
                </div>
            </div>
        </form>

        <!-- Tab 4: E-Signature -->
        <div class="app-card settings-panel d-none" id="panel-signature">
            <div class="card-header-modern">
                <div class="d-flex align-items-center justify-content-between w-100">
                    <div>
                        <h5 class="fw-bold mb-1 fs-6"><i class="fa-solid fa-signature text-danger me-2"></i>Authorized Signatory E-Signature</h5>
                        <p class="text-secondary small mb-0">Printed on generated PDF invoices.</p>
                    </div>
                    <span class="badge <?= $sigExists ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-warning border border-warning-subtle' ?> rounded-pill" id="sigStatusBadge">
                        <?= $sigExists ? '<i class="fa-solid fa-circle-check me-1"></i>Active' : '<i class="fa-solid fa-pen-nib me-1"></i>Setup Needed' ?>
                    </span>
                </div>
            </div>
            <div class="p-4">
                <form id="signatureForm" onsubmit="saveSignature(event)">
                    <div class="row g-4 align-items-stretch">
                        <!-- Left Column: Signatory Info & Active Preview -->
                        <div class="col-lg-5 d-flex flex-column justify-content-between">
                            <div>
                                <div class="mb-3">
                                    <label class="form-label small fw-bold text-secondary">Signatory Full Name</label>
                                    <input type="text" class="form-control" name="signatory_name" id="sigNameInput" value="<?= htmlspecialchars($settings['signatory_name'] ?? 'JUAN DELA CRUZ') ?>" required oninput="updateSigTextPreview()">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-bold text-secondary">Designation / Title</label>
                                    <input type="text" class="form-control" name="signatory_designation" id="sigDesigInput" value="<?= htmlspecialchars($settings['signatory_designation'] ?? 'Authorized Representative') ?>" required oninput="updateSigTextPreview()">
                                </div>
                            </div>

                            <div class="settings-callout">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="small fw-bold text-secondary">Active Signature Preview</span>
                                    <button type="button" class="btn btn-outline-danger btn-xs py-0 px-2 rounded-pill" style="font-size:0.75rem;" onclick="clearActiveSignature()">
                                        <i class="fa-solid fa-trash-can me-1"></i>Clear
                                    </button>
                                </div>
                                <div class="text-center p-3 rounded border" style="background: #eaedf2; min-height: 120px; display: flex; flex-direction: column; justify-content: center;">
                                    <img id="activeSigImg" src="<?= $sigUrl ?>" alt="Signatory Signature" style="max-height: 70px; width: auto; object-fit: contain; margin: 0 auto; <?= $sigExists ? '' : 'display:none;' ?>">
                                    <div id="noSigPlaceholder" class="small py-2" style="color: #64748b; <?= $sigExists ? 'display:none;' : '' ?>">
                                        <i class="fa-solid fa-pen-nib me-1"></i> No signature saved yet.
                                    </div>
                                    <div class="mt-2 pt-2 border-top small fw-bold" style="color: #1e293b;" id="previewSignatoryText">
                                        <?= htmlspecialchars($settings['signatory_name'] ?? 'JUAN DELA CRUZ') ?> — <span style="color: #475569; font-weight: 400;"><?= htmlspecialchars($settings['signatory_designation'] ?? 'Authorized Representative') ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Right Column: Large Drawing Pad / Upload -->
                        <div class="col-lg-7 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                    <div class="d-flex gap-2">
                                        <button type="button" class="btn btn-sm btn-dark rounded-pill px-3" id="tabDrawBtn" onclick="switchSigMode('draw')">
                                            <i class="fa-solid fa-pen-fancy me-1"></i> Draw on Screen
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" id="tabUploadBtn" onclick="switchSigMode('upload')">
                                            <i class="fa-solid fa-cloud-arrow-up me-1"></i> Upload PNG File
                                        </button>
                                    </div>
                                    <span class="text-muted small" style="font-size:0.74rem;"><i class="fa-solid fa-pencil me-1"></i>Mouse, touch &amp; stylus</span>
                                </div>

                                <div id="sigDrawContainer" class="mb-3">
                                    <div class="border rounded-3 p-2 position-relative" style="background: #dfe4ec; touch-action: none;">
                                        <canvas id="sigCanvas" width="640" height="240" style="width:100%; height:240px; cursor:crosshair; background: #eaedf2; border-radius: 8px; display:block;"></canvas>
                                    </div>
                                    <div class="d-flex gap-2 mt-2">
                                        <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" onclick="clearSigPad()">
                                            <i class="fa-solid fa-eraser me-1"></i> Clear Pad
                                        </button>
                                        <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3" onclick="loadSampleSig()">
                                            <i class="fa-solid fa-wand-magic-sparkles me-1"></i> Load Demo Signature
                                        </button>
                                    </div>
                                </div>

                                <div id="sigUploadContainer" class="mb-3" style="display:none;">
                                    <div class="settings-callout">
                                        <label class="form-label small fw-bold text-secondary">Select Signature Image (.png, .jpg, .webp)</label>
                                        <input type="file" class="form-control" id="sigFileInput" accept="image/png, image/jpeg, image/webp" onchange="handleSigFileUpload(event)">
                                        <div class="form-text mt-2" style="font-size:0.75rem;">Transparent PNG recommended (max 2MB).</div>
                                    </div>
                                </div>
                            </div>

                            <input type="hidden" name="signature_data" id="sigDataHidden">
                            <input type="hidden" name="clear_signature" id="sigClearHidden" value="0">

                            <div class="d-flex justify-content-end mt-2">
                                <button type="submit" class="btn btn-enterprise-primary px-4 py-2 rounded-pill fw-bold" id="btnSaveSig">
                                    <i class="fa-solid fa-floppy-disk me-2"></i> Save E-Signature
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tab 5: Account -->
        <div class="app-card settings-panel d-none" id="panel-account">
            <div class="card-header-modern">
                <div>
                    <h5 class="fw-bold mb-1 fs-6"><i class="fa-solid fa-key text-danger me-2"></i>Change Admin Password</h5>
                    <p class="text-secondary small mb-0">Update your sign-in password for this portal.</p>
                </div>
            </div>
            <div class="p-4">
                <form id="passwordForm" onsubmit="changePassword(event)">
                    <input type="hidden" name="action" value="password">
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-secondary">Current Password</label>
                            <input type="password" class="form-control" name="old_password" placeholder="••••••••" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-secondary">New Password</label>
                            <input type="password" class="form-control" name="new_password" minlength="6" placeholder="At least 6 characters" required>
                        </div>
                    </div>
                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-enterprise-primary px-4 py-2 rounded-pill fw-bold" id="btnSavePassword">
                            <i class="fa-solid fa-lock me-2"></i> Update Password
                        </button>
                    </div>
                </form>
            </div>
        </div>
</div>

<!-- Modal: EIS Connection & Payload Check -->
<div class="modal fade" id="birEisTestModal" tabindex="-1" aria-labelledby="birEisTestModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: var(--radius-lg);">
            <div class="modal-header bg-dark text-white border-bottom-0 py-3">
                <div class="d-flex align-items-center gap-2">
                    <i class="fa-solid fa-vial-circle-check text-warning fs-5"></i>
                    <div>
                        <h6 class="modal-title fw-bold mb-0" id="birEisTestModalLabel">EIS Connection &amp; Payload Check</h6>
                        <span class="text-white-50 small" style="font-size: 0.75rem;">CAS Schema, JWS Signing, Encryption &amp; Gateway Handshake</span>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="eisModalBody"></div>
            <div class="modal-footer bg-light border-top-0 py-3">
                <button type="button" class="btn btn-outline-secondary px-4 rounded-pill fw-bold" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-dark px-4 rounded-pill fw-bold" onclick="copyEisJsonPayload()" id="btnCopyJson">
                    <i class="fa-solid fa-copy me-2"></i> Copy JSON Payload
                </button>
            </div>
        </div>
    </div>
</div>

<script>
let lastEisJson = '';

function switchSettingsTab(tab) {
    $('.settings-tab-btn').removeClass('active');
    $(`.settings-tab-btn[data-tab="${tab}"]`).addClass('active');
    $('.settings-panel').addClass('d-none');
    $(`#panel-${tab}`).removeClass('d-none');
    if (history.replaceState) {
        history.replaceState(null, '', '#' + tab);
    }
}

function toggleProdKeyVisibility() {
    const isProd = $('#eisEnvSelect').val() === 'production';
    const hasVal = Boolean($('textarea[name="eis_prod_public_key"]').val().trim());
    $('#prodPublicKeyGroup').toggle(isProd || hasVal);
}

function saveSettings(e) {
    e.preventDefault();
    const btns = document.querySelectorAll('.btn-save-main');
    btns.forEach(b => {
        b.disabled = true;
        b.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i> Saving...';
    });

    fetch(window.BASE_URL + 'api/save_settings.php', {
        method: 'POST',
        body: new FormData(document.getElementById('settingsForm'))
    })
    .then(r => r.json())
    .then(data => {
        btns.forEach(b => {
            b.disabled = false;
            b.innerHTML = '<i class="fa-solid fa-floppy-disk me-2"></i> Save Settings';
        });
        if (data.success) {
            Swal.fire({ icon: 'success', title: 'Saved!', text: data.message, confirmButtonColor: '#e11d2a' });
        } else {
            Swal.fire({ icon: 'error', title: 'Error', text: data.error || 'Failed to save', confirmButtonColor: '#e11d2a' });
        }
    })
    .catch(err => {
        btns.forEach(b => {
            b.disabled = false;
            b.innerHTML = '<i class="fa-solid fa-floppy-disk me-2"></i> Save Settings';
        });
        Swal.fire({ icon: 'error', title: 'Error', text: err.message, confirmButtonColor: '#e11d2a' });
    });
}

function changePassword(e) {
    e.preventDefault();
    const btn = document.getElementById('btnSavePassword');
    btn.disabled = true;

    fetch(window.BASE_URL + 'api/save_settings.php', {
        method: 'POST',
        body: new FormData(document.getElementById('passwordForm'))
    })
    .then(r => r.json())
    .then(data => {
        btn.disabled = false;
        if (data.success) {
            document.getElementById('passwordForm').reset();
            Swal.fire({ icon: 'success', title: 'Success!', text: data.message, confirmButtonColor: '#e11d2a' });
        } else {
            Swal.fire({ icon: 'error', title: 'Error', text: data.error || 'Failed to change password', confirmButtonColor: '#e11d2a' });
        }
    })
    .catch(err => {
        btn.disabled = false;
        Swal.fire({ icon: 'error', title: 'Error', text: err.message, confirmButtonColor: '#e11d2a' });
    });
}

function runBirEisTest() {
    const modal = new bootstrap.Modal(document.getElementById('birEisTestModal'));
    modal.show();

    const body = document.getElementById('eisModalBody');
    body.innerHTML = `
        <div class="text-center py-5">
            <div class="spinner-border text-danger" role="status"></div>
            <p class="text-secondary small mt-3 mb-0">Running EIS test cases...</p>
        </div>
    `;

    fetch(window.BASE_URL + 'api/eis_test.php')
    .then(r => r.json())
    .then(data => {
        if (!data.success) {
            body.innerHTML = `<div class="alert alert-danger mb-0">${escapeHtml(data.error || 'Unknown test failure')}</div>`;
            return;
        }

        lastEisJson = data.sampleJson || '';
        const results = data.testResults;

        let scenariosHtml = '';
        results.scenarios.forEach(sc => {
            const isPass = sc.status === 'PASSED' || sc.status === 'VERIFIED_SCHEMA' || sc.status === 'READY_FOR_LIVE';
            const badgeClass = isPass
                ? 'bg-success-subtle text-success border border-success-subtle'
                : (sc.status === 'PENDING_CONFIG'
                    ? 'bg-warning-subtle text-warning border border-warning-subtle'
                    : 'bg-danger-subtle text-danger border border-danger-subtle');
            const icon = isPass
                ? 'fa-solid fa-circle-check text-success'
                : (sc.status === 'PENDING_CONFIG' ? 'fa-solid fa-clock text-warning' : 'fa-solid fa-circle-xmark text-danger');

            scenariosHtml += `
                <div class="p-3 mb-2 rounded-3 border">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <div class="d-flex align-items-center gap-2">
                            <i class="${icon}"></i>
                            <span class="fw-bold small">${escapeHtml(sc.id)}: ${escapeHtml(sc.title)}</span>
                        </div>
                        <span class="badge ${badgeClass} rounded-pill" style="font-size:0.7rem;">${escapeHtml(sc.status)}</span>
                    </div>
                    <p class="text-secondary small mb-2" style="font-size:0.8rem;">${escapeHtml(sc.description)}</p>
                    <div class="p-2 rounded font-mono small text-secondary settings-callout" style="font-size:0.75rem;">
                        ${escapeHtml(sc.details)}
                    </div>
                </div>
            `;
        });

        body.innerHTML = `
            <div class="row g-2 mb-3 small text-secondary">
                <div class="col-sm-4">
                    <div class="p-2 rounded border">
                        <div class="text-muted" style="font-size:0.7rem;">Endpoint</div>
                        <strong class="font-mono" style="font-size:0.75rem;">${escapeHtml(results.apiEndpoint)}</strong>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="p-2 rounded border">
                        <div class="text-muted" style="font-size:0.7rem;">Environment</div>
                        <strong class="text-capitalize" style="font-size:0.75rem;">${escapeHtml(results.environment)}</strong>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="p-2 rounded border">
                        <div class="text-muted" style="font-size:0.7rem;">Timestamp</div>
                        <strong class="font-mono" style="font-size:0.75rem;">${escapeHtml(results.timestamp)}</strong>
                    </div>
                </div>
            </div>
            <div class="mb-4">${scenariosHtml}</div>
            <h6 class="fw-bold mb-2 small text-uppercase text-secondary" style="letter-spacing:0.04em;">Sample CAS JSON Payload</h6>
            <pre class="p-3 rounded-3 font-mono bg-dark text-light small mb-0" style="max-height: 220px; overflow-y: auto; font-size:0.75rem; line-height: 1.4;"><code>${escapeHtml(lastEisJson)}</code></pre>
        `;
    })
    .catch(err => {
        body.innerHTML = `<div class="alert alert-danger mb-0">${escapeHtml(err.message)}</div>`;
    });
}

function copyEisJsonPayload() {
    if (!lastEisJson) return;
    navigator.clipboard.writeText(lastEisJson).then(() => {
        const btn = document.getElementById('btnCopyJson');
        const old = btn.innerHTML;
        btn.innerHTML = '<i class="fa-solid fa-check me-2 text-success"></i> Copied!';
        setTimeout(() => { btn.innerHTML = old; }, 2000);
    });
}

function escapeHtml(str) {
    return String(str ?? '').replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
}

// ── Authorized Representative E-Signature Canvas ──
let sigCanvas, sigCtx, isDrawing = false, hasDrawn = false;

function initSigCanvas() {
    sigCanvas = document.getElementById('sigCanvas');
    if (!sigCanvas) return;
    sigCtx = sigCanvas.getContext('2d');
    sigCtx.lineWidth = 2.8;
    sigCtx.lineCap = 'round';
    sigCtx.lineJoin = 'round';
    sigCtx.strokeStyle = '#0f2b48';

    function getPos(e) {
        const rect = sigCanvas.getBoundingClientRect();
        const clientX = e.touches ? e.touches[0].clientX : e.clientX;
        const clientY = e.touches ? e.touches[0].clientY : e.clientY;
        return {
            x: (clientX - rect.left) * (sigCanvas.width / rect.width),
            y: (clientY - rect.top) * (sigCanvas.height / rect.height)
        };
    }

    function startDraw(e) {
        e.preventDefault();
        isDrawing = true;
        hasDrawn = true;
        document.getElementById('sigClearHidden').value = '0';
        const pos = getPos(e);
        sigCtx.beginPath();
        sigCtx.moveTo(pos.x, pos.y);
    }

    function draw(e) {
        if (!isDrawing) return;
        e.preventDefault();
        const pos = getPos(e);
        sigCtx.lineTo(pos.x, pos.y);
        sigCtx.stroke();
    }

    function stopDraw() {
        if (!isDrawing) return;
        isDrawing = false;
        sigCtx.closePath();
        document.getElementById('sigDataHidden').value = sigCanvas.toDataURL('image/png');
    }

    sigCanvas.addEventListener('mousedown', startDraw);
    sigCanvas.addEventListener('mousemove', draw);
    window.addEventListener('mouseup', stopDraw);
    sigCanvas.addEventListener('touchstart', startDraw, { passive: false });
    sigCanvas.addEventListener('touchmove', draw, { passive: false });
    window.addEventListener('touchend', stopDraw);
}

function clearSigPad() {
    if (!sigCtx || !sigCanvas) return;
    sigCtx.clearRect(0, 0, sigCanvas.width, sigCanvas.height);
    hasDrawn = false;
    document.getElementById('sigDataHidden').value = '';
}

function loadSampleSig() {
    clearSigPad();
    hasDrawn = true;
    document.getElementById('sigClearHidden').value = '0';

    sigCtx.save();
    sigCtx.lineWidth = 3.0;
    sigCtx.strokeStyle = '#0f2b48';
    sigCtx.lineCap = 'round';
    sigCtx.lineJoin = 'round';

    const pts = [
        [50, 75], [58, 50], [70, 30], [85, 25], [92, 40], [85, 65], [72, 85], [58, 92], [50, 80],
        [70, 45], [105, 30], [130, 65], [142, 72], [152, 55], [165, 48], [172, 60], [168, 75],
        [182, 58], [195, 48], [202, 60], [198, 75], [212, 42], [225, 32], [232, 50], [225, 75],
        [240, 62], [255, 52], [262, 65], [255, 78], [275, 40], [295, 25], [315, 35], [320, 55],
        [305, 75], [285, 80], [280, 72], [300, 58], [330, 50], [355, 65], [375, 55], [395, 60]
    ];

    sigCtx.beginPath();
    sigCtx.moveTo(pts[0][0], pts[0][1]);
    for (let i = 1; i < pts.length; i++) sigCtx.lineTo(pts[i][0], pts[i][1]);
    sigCtx.stroke();

    sigCtx.beginPath();
    sigCtx.moveTo(60, 92);
    for (let x = 60; x <= 400; x += 5) {
        sigCtx.lineTo(x, 92 + Math.sin((x - 60) / 70) * 8 - ((x - 60) * 0.04));
    }
    sigCtx.stroke();
    sigCtx.restore();

    document.getElementById('sigDataHidden').value = sigCanvas.toDataURL('image/png');
}

function handleSigFileUpload(e) {
    const file = e.target.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = function(evt) {
        const img = new Image();
        img.onload = function() {
            clearSigPad();
            hasDrawn = true;
            document.getElementById('sigClearHidden').value = '0';
            const ratio = Math.min((sigCanvas.width - 20) / img.width, (sigCanvas.height - 20) / img.height);
            const dw = img.width * ratio, dh = img.height * ratio;
            sigCtx.drawImage(img, (sigCanvas.width - dw) / 2, (sigCanvas.height - dh) / 2, dw, dh);
            document.getElementById('sigDataHidden').value = sigCanvas.toDataURL('image/png');
        };
        img.src = evt.target.result;
    };
    reader.readAsDataURL(file);
}

function switchSigMode(mode) {
    document.getElementById('sigDrawContainer').style.display = mode === 'draw' ? 'block' : 'none';
    document.getElementById('sigUploadContainer').style.display = mode === 'draw' ? 'none' : 'block';
    document.getElementById('tabDrawBtn').className = mode === 'draw' ? 'btn btn-sm btn-dark rounded-pill px-3' : 'btn btn-sm btn-outline-secondary rounded-pill px-3';
    document.getElementById('tabUploadBtn').className = mode === 'draw' ? 'btn btn-sm btn-outline-secondary rounded-pill px-3' : 'btn btn-sm btn-dark rounded-pill px-3';
}

function updateSigTextPreview() {
    const name = document.getElementById('sigNameInput').value || 'AUTHORIZED SIGNATORY';
    const desig = document.getElementById('sigDesigInput').value || 'Authorized Representative';
    document.getElementById('previewSignatoryText').innerHTML = `${escapeHtml(name)} — <span style="color:#475569; font-weight:400;">${escapeHtml(desig)}</span>`;
}

function clearActiveSignature() {
    Swal.fire({
        title: 'Remove Signature?',
        text: 'This removes the signature image from future printed invoices.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        confirmButtonText: 'Yes, remove it'
    }).then(result => {
        if (!result.isConfirmed) return;
        document.getElementById('sigClearHidden').value = '1';
        document.getElementById('sigDataHidden').value = '';
        clearSigPad();

        fetch(window.BASE_URL + 'api/save_settings.php', {
            method: 'POST',
            body: new FormData(document.getElementById('signatureForm'))
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                document.getElementById('activeSigImg').style.display = 'none';
                document.getElementById('noSigPlaceholder').style.display = 'block';
                document.getElementById('sigStatusBadge').className = 'badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill';
                document.getElementById('sigStatusBadge').innerHTML = '<i class="fa-solid fa-pen-nib me-1"></i>Setup Needed';
            }
        });
    });
}

function saveSignature(e) {
    e.preventDefault();
    const btn = document.getElementById('btnSaveSig');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i> Saving...';

    if (hasDrawn && sigCanvas) {
        document.getElementById('sigDataHidden').value = sigCanvas.toDataURL('image/png');
    }

    fetch(window.BASE_URL + 'api/save_settings.php', {
        method: 'POST',
        body: new FormData(document.getElementById('signatureForm'))
    })
    .then(r => r.json())
    .then(data => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-floppy-disk me-2"></i> Save E-Signature';

        if (data.success) {
            const curData = document.getElementById('sigDataHidden').value;
            const activeImg = document.getElementById('activeSigImg');
            const noSig = document.getElementById('noSigPlaceholder');
            const badge = document.getElementById('sigStatusBadge');

            if (curData && curData.startsWith('data:image')) {
                activeImg.src = curData;
                activeImg.style.display = 'inline-block';
                noSig.style.display = 'none';
                badge.className = 'badge bg-success-subtle text-success border border-success-subtle rounded-pill';
                badge.innerHTML = '<i class="fa-solid fa-circle-check me-1"></i>Active';
            }
            Swal.fire({ icon: 'success', title: 'Signature Saved!', text: 'Your e-signature is active for generated invoices.', confirmButtonColor: '#e11d2a' });
        } else {
            Swal.fire({ icon: 'error', title: 'Error', text: data.error || 'Failed to save signature' });
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-floppy-disk me-2"></i> Save E-Signature';
        Swal.fire({ icon: 'error', title: 'Error', text: err.message });
    });
}

let tplPreviewChannel = 'Shopee';

function setTplChannel(chan) {
    tplPreviewChannel = chan;
    document.querySelectorAll('.tpl-chan-btn').forEach(b => {
        b.classList.toggle('active', b.getAttribute('data-chan') === chan);
    });
    const pdfBtn = document.getElementById('btnPreviewSamplePdf');
    if (pdfBtn) {
        pdfBtn.href = window.BASE_URL + 'api/preview_sample_pdf.php?platform=' + encodeURIComponent(chan);
    }
    updateTplPreview();
}

function updateTplPreview() {
    const getVal = (name, fallback = '') => document.querySelector(`[name="${name}"]`)?.value?.trim() || fallback;

    const storeName    = getVal('store_name', 'ELLA MOTOR PARTS');
    const storeTin     = getVal('store_tin', '408-025-947-00000');
    const vatStatus    = getVal('vat_status', 'VAT Registered');
    const storeAddr    = getVal('store_address', '#70 Don Jose Canciller Ave., Cauayan City, Isabela');
    const storeContact = getVal('store_contact', '0917-874-7440');

    const ptiNo        = getVal('pti_no');
    const permitNo     = getVal('permit_no', 'CAS-POS-2026-00001');
    const seriesRange  = getVal('approved_series', 'EI-SHO-2026-00001 - EI-SHO-2026-99999');

    const prefixShopee = getVal('invoice_prefix_shopee', 'EI-SHO-2026-');
    const prefixLazada = getVal('invoice_prefix_lazada', 'EI-LAZ-2026-');
    const prefixTiktok = getVal('invoice_prefix_tiktok', 'EI-TIK-2026-');

    const tagline     = document.getElementById('tplTagline')?.value || '';
    const title       = document.getElementById('tplTitle')?.value || 'SALES INVOICE';
    const sub         = document.getElementById('tplSubtitle')?.value || 'ELECTRONIC SALES INVOICE';
    const accentMode  = document.getElementById('tplAccentMode')?.value || 'platform';
    const customHex   = document.getElementById('tplCustomColor')?.value || '#e11d2a';
    const saleType    = document.getElementById('tplSaleType')?.value || 'CASH';

    const showLogo    = document.getElementById('tplShowLogo')?.checked;
    const showScPwd   = document.getElementById('tplShowScPwd')?.checked;
    const showCwt     = document.getElementById('tplShowCwt')?.checked;
    const showSig     = document.getElementById('tplShowSignature')?.checked;

    const customWrap = document.getElementById('tplCustomColorWrap');
    const accentCol  = document.getElementById('tplAccentCol');
    if (customWrap) customWrap.style.display = (accentMode === 'custom') ? 'block' : 'none';
    if (accentCol) accentCol.className = (accentMode === 'custom') ? 'col-sm-5' : 'col-sm-8';

    const sigName  = document.getElementById('sigNameInput')?.value || 'JUAN DELA CRUZ';
    const sigDesig = document.getElementById('sigDesigInput')?.value || 'Authorized Representative';

    let palette = {
        primary: '#ee4d2d', lightBg: '#fff7f4', border: '#fed7aa',
        rib: ['#ee4d2d', '#ff7337', '#f59e0b', '#0f172a'],
        chanLabel: 'SHOPEE ORDER', orderLabel: 'SHOPEE ORDER SN:',
        prefix: prefixShopee, refChan: 'Shopee'
    };

    if (tplPreviewChannel === 'Lazada') {
        palette = {
            primary: '#0f56fa', lightBg: '#f0f6ff', border: '#bfdbfe',
            rib: ['#0f56fa', '#38bdf8', '#f30067', '#0f172a'],
            chanLabel: 'LAZADA ORDER', orderLabel: 'LAZADA ORDER NO:',
            prefix: prefixLazada, refChan: 'Lazada'
        };
    } else if (tplPreviewChannel === 'TikTok Shop') {
        palette = {
            primary: '#121214', lightBg: '#f5f6f8', border: '#d4d4d8',
            rib: ['#121214', '#25f4ee', '#fe2c55', '#27272a'],
            chanLabel: 'TIKTOK SHOP ORDER', orderLabel: 'TIKTOK ORDER ID:',
            prefix: prefixTiktok, refChan: 'TikTok Shop'
        };
    }

    if (accentMode === 'brand') {
        palette.primary = '#e11d2a';
        palette.lightBg = '#fef2f2';
        palette.border  = '#fecaca';
        palette.rib     = ['#e11d2a', '#ea580c', '#f59e0b', '#0f172a'];
    } else if (accentMode === 'custom') {
        palette.primary = customHex;
        palette.lightBg = customHex + '14';
        palette.border  = customHex + '55';
        palette.rib     = [customHex, customHex + 'aa', '#f59e0b', '#0f172a'];
    }

    const topBar = document.getElementById('tplTopBar');
    if (topBar) topBar.style.background = palette.primary;

    document.getElementById('prevLogoCol').style.display = showLogo ? 'block' : 'none';
    document.getElementById('prevSellerCol').className   = showLogo ? 'col-5' : 'col-8';

    document.getElementById('prevStoreName').textContent    = storeName.toUpperCase();
    document.getElementById('prevTagline').textContent      = tagline.toUpperCase();
    document.getElementById('prevTagline').style.color      = '#64748b';
    document.getElementById('prevStoreTin').textContent     = `VAT REG TIN: ${storeTin} (${vatStatus})`;
    document.getElementById('prevStoreAddr').textContent    = storeAddr;
    document.getElementById('prevStoreContact').textContent = `Hotline: ${storeContact}`;

    document.getElementById('prevTitle').textContent        = title.toUpperCase();
    document.getElementById('prevSubtitle').textContent     = sub.toUpperCase();
    document.getElementById('prevChannelLabel').textContent = palette.chanLabel;
    document.getElementById('prevChannelLabel').style.color = palette.primary;
    document.getElementById('prevInvBadge').textContent     = `Invoice No: ${palette.prefix}00001`;
    document.getElementById('prevInvBadge').style.borderColor = '#cbd5e1';
    document.getElementById('prevInvBadge').style.color       = '#0f172a';
    document.getElementById('prevInvBadge').style.background  = '#f8fafc';
    document.getElementById('prevOrderLabel').textContent     = palette.orderLabel;

    const isCharge = saleType === 'CHARGE';
    document.getElementById('prevCashCheck').textContent   = isCharge ? '\u00A0' : '✓';
    document.getElementById('prevCashCheck').style.color   = isCharge ? '#64748b' : '#0f172a';
    document.getElementById('prevChargeCheck').textContent = isCharge ? '✓' : '\u00A0';
    document.getElementById('prevChargeCheck').style.color = isCharge ? '#0f172a' : '#64748b';
    document.getElementById('prevCashWrap').style.color    = isCharge ? '#64748b' : '#1e293b';
    document.getElementById('prevChargeWrap').style.color  = isCharge ? '#1e293b' : '#64748b';

    const dueBar = document.getElementById('prevDueBar');
    if (dueBar) {
        dueBar.style.background = '#0f172a';
        dueBar.style.borderLeft = `3px solid ${palette.primary}`;
    }

    document.getElementById('prevPermitLine').textContent = ptiNo ? `PTI NO.: ${ptiNo} | PTU/CAS: ${permitNo}` : `PTU / CAS-ACN: ${permitNo}`;
    document.getElementById('prevSeriesLine').textContent = `SERIES: ${seriesRange}`;

    document.getElementById('prevScPwdBox').style.display    = showScPwd ? 'block' : 'none';
    document.getElementById('prevCwtRow').style.display      = showCwt ? 'flex' : 'none';
    document.getElementById('prevSigCardWrap').style.display = showSig ? 'block' : 'none';

    document.getElementById('prevSigName').textContent  = sigName.toUpperCase();
    document.getElementById('prevSigDesig').textContent = sigDesig;
    const activeImg = document.getElementById('activeSigImg');
    const prevSigImg = document.getElementById('prevSigImg');
    if (activeImg && prevSigImg) {
        if (activeImg.style.display !== 'none' && activeImg.src) {
            prevSigImg.src = activeImg.src;
            prevSigImg.style.display = 'inline-block';
        } else {
            prevSigImg.style.display = 'none';
        }
    }
}

document.addEventListener('DOMContentLoaded', function() {
    initSigCanvas();
    toggleProdKeyVisibility();
    updateTplPreview();

    const settingsForm = document.getElementById('settingsForm');
    if (settingsForm) {
        settingsForm.addEventListener('input', updateTplPreview);
        settingsForm.addEventListener('change', updateTplPreview);
    }
    const sigForm = document.getElementById('signatureForm');
    if (sigForm) {
        sigForm.addEventListener('input', updateTplPreview);
    }

    const hash = (window.location.hash || '').replace('#', '');
    if (['business', 'series', 'template', 'eis', 'signature', 'account'].includes(hash)) {
        switchSettingsTab(hash);
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
