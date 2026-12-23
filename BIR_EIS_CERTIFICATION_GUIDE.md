# BIR EIS (Electronic Invoicing System) Certification & Integration Guide
**System:** Multi-Platform E-Commerce E-Invoice Portal (Shopee, Lazada, TikTok Shop)  
**Specification:** BIR EIS e-Invoice API Development Guide for PILOT (Ver. 2.3) & CAS JSON Format v2.2  
**Target Gateways:**
- **Sandbox (Testing):** `https://eis-cert.bir.gov.ph`
- **Production (Live):** `https://eis.bir.gov.ph`

---

## 1. Executive Summary: How BIR EIS Certification Works

Under **RR No. 8-2022**, **RR No. 9-2022**, **EOPT Act (RA 11976)**, **CREATE MORE Act (RA 12066)**, **RR No. 11-2025 / RR No. 26-2025**, **RMC No. 98-2026**, and **RMC No. 112-2026**:
1. Covered taxpayers (Large Taxpayers, E-commerce businesses, CAS/CBA users) must issue structured electronic invoices by **December 31, 2026**.
2. A **Permit to Issue (PTI) Electronic Invoice** must be secured from your RDO / LT Office before issuing e-invoices (separate from CAS PTU / AC), followed by **EIS Certification** within 6 months of PTI issuance.
3. Buyer e-invoice issuance (Sec. 237) and direct electronic sales reporting to the BIR (Sec. 237-A) are treated as separate compliance tracks (**RMC No. 98-2026**).
4. **Creditable Withholding Tax (CWT)** must be shown as a separate line item (`WithholdIncome` / `Less: CWT`) on applicable B2B transactions by **December 31, 2026** (**RR No. 006-2026** & **RMC No. 112-2026**).
5. The BIR evaluates API transmissions against the EIS Sandbox (`https://eis-cert.bir.gov.ph`) using the **54-field CAS JSON Schema** (`classes/BirEisClient.php`) and 3-tier cryptography (HMAC-SHA256 headers, RSA-2048 handshake + AES-256-CBC session encryption, JWS `RS256` payload signing).

> **System Notes:**
> - **CWT & TransClass:** `BirEisClient.php` and `ShopeeInvoicePDF.php` support `WithholdIncome`, `TransClass` (`01` VATable, `02` Zero-Rated, `03` Exempt, `04` RBE), and `pti_no`.
> - **Production Cutover:** When switching `eis_env` to `production`, configure the **BIR Production 2048-bit RSA Public Key** in Settings.
> - **Downtime Protocol (RMC No. 98-2026):** Keep BIR-authorized manual invoices available for outages/system downtime and reconcile them once systems recover.

---

## 2. Understanding BIR Identifiers & Credentials

| Setting / Credential | BIR Meaning & Source | Purpose in Portal |
| :--- | :--- | :--- |
| **Accreditation ID** | 8-digit EIS Certificate Number (starts with `20` for CAS, e.g. `20146IT4`). | Identifies system type and builds `EisUniqueId` and `submitId`. |
| **EIS User ID & Password** | Registered login account on `https://eis-cert.bir.gov.ph`. | Encrypted with BIR RSA Public Key during `/api/authentication`. |
| **Application ID** | Registered application identifier on the EIS portal. | Sent in HTTP request header `ApplicationId`. |
| **Application Secret Key** | Shared secret generated in application settings on EIS portal. | Used as key for HMAC-SHA256 signature during authentication. |
| **Digital Signing Key ID (`kid`)** | Key-pair ID generated under application settings. | Embedded in JWS header (`{"alg":"RS256","kid":"..."}`). |
| **Digital Signing Private Key** | Taxpayer's RSA 2048-bit Private Key PEM. | Digitally signs each invoice payload with RSASSA-PKCS1-v1.5 SHA-256. |

---

## 3. The 4-Stage API Call Lifecycle

```mermaid
sequenceDiagram
    autonumber
    actor Taxpayer as Your E-Invoice Portal
    participant EIS as BIR EIS Gateway (Sandbox/Prod)

    rect rgb(240, 248, 255)
    Note over Taxpayer,EIS: Stage 1: 6-Hour Session Key Handshake
    Taxpayer->>EIS: POST /api/authentication (RSA Encrypted AuthKey + HMAC Header)
    EIS-->>Taxpayer: HTTP 200 (AES-256 Encrypted SessionKey & AuthToken)
    end

    rect rgb(255, 248, 240)
    Note over Taxpayer,EIS: Stage 2: Batch Invoice Transmission (1-100 Invoices)
    Taxpayer->>EIS: POST /api/invoices (AES Encrypted JWS Tokens + SubmitId)
    EIS-->>Taxpayer: HTTP 200 Acknowledgment (AckId & RefSubmitId)
    end

    rect rgb(240, 255, 240)
    Note over Taxpayer,EIS: Stage 3: Verification Status Polling
    Taxpayer->>EIS: GET /api/invoice_result/{submitId}
    EIS-->>Taxpayer: HTTP 200 (processStatusCode: 01=Complete, 02=Processing, SUC001 or ERR codes)
    end
```

### Stage 1: Authentication (`POST /api/authentication`)
- Negotiates a 32-character temporary AES key (`authKey`) with the BIR Sandbox.
- The returned `authToken` and `sessionKey` are cached in `einv_settings` for **6 hours**.

### Stage 2: Batch Invoice Transmission (`POST /api/invoices`)
- Can transmit **1 to 100 invoices** in a single batch.
- Each invoice is converted into the 54-attribute CAS JSON, signed with JWS (`RS256`), concatenated with commas, and encrypted with `sessionKey` via AES-256-CBC.
- Generates a 33-character `submitId`: `<AccreditationId>-<YYYYMMDD>-<12_random_hex>`.
- Returns immediate receipt code (`ackId`).

### Stage 3: Result Inquiry (`GET /api/invoice_result/{submitId}`)
- Polls processing status:
  - `02`: Still in processing.
  - `01`: Processing completed. Returns `processedDocuments` with `SUC001` (Success) or specific BIR error codes.
  - `03`: Processing not available / decryption error.

---

## 4. Key Updates in Version 2.3 (July 2026 EOPT Compliance)

1. **Document Types (`DocType`)**:
   - `01`: **Invoice** (Standard for all goods and services under the EOPT Act).
   - `02`: Debit Memo (DM/DN).
   - `03`: Credit Memo (CM/CN).
   - *Codes `04` (Special Billing) and `05` (Official Receipt) are permanently **deleted**.*
2. **Transaction Classification (`TransClass`)**:
   - `01`: VATable (12%)
   - `02`: Zero-Rated (0%)
   - `03`: VAT Exempt
   - `04`: Local Sales of Registered Business Enterprises (RBEs)
3. **Seller Types (`SellerInfo.Type`)**:
   - `0`: VAT Registered
   - `1`: Non-VAT Registered
   - `2`: Registered Business Enterprise (RBE)
4. **New Error Codes**:
   - `ERR011`: Invalid Document Type (e.g. attempting to send 04 or 05).
   - `ERR012`: Invalid Seller Type.
   - `ERR013`: Local Sales of RBEs error (seller is not an RBE).
   - `ERR014`: Transaction classification error.
   - `ERR015`: Seller TIN is not registered as an RBE.
5. **Sandbox Throttle Rule (`E19`)**:
   - Maximum **1 API request per 10 seconds** in Sandbox mode. Calling faster triggers error `E19: Too frequent sandbox requests`.

---

## 5. Using the Invoicing Portal for BIR Certification

### Step 1: Configure Credentials in Settings
1. Open the portal and navigate to **Settings** (`settings.php`).
2. Under **Business & Tax**, verify your registered Business Name, TIN, Branch Code, and Seller Type.
3. Under **Invoice Series & Permits**, enter your **PTI No. (Permit to Issue)** alongside your PTU/CAS-ACN and prefixes.
4. Under **EIS Gateway**:
   - Set Gateway Status to **Enabled**.
   - Select **Sandbox** (`https://eis-cert.bir.gov.ph`) for testing, or **Production** (`https://eis.bir.gov.ph`) with your **Production BIR RSA Public Key** once live.
   - Enter your **Accreditation ID**, **User ID**, **Password**, **Application ID**, **Application Secret Key**, **Key-Pair ID (`kid`)**, and **RSA Private Key PEM**.
5. Click **Save Settings**.

### Step 2: Run the EIS Connection & Payload Check
1. Click **Run EIS Self-Test** on the EIS Gateway tab in Settings.
2. The system checks:
   - **EIS-TC-01**: CAS Schema structure, CWT math, and VAT arithmetic.
   - **EIS-TC-02**: JWS (`RS256`) digital signature generation.
   - **EIS-TC-03**: RSA & AES-256-CBC cipher round-trip.
   - **EIS-TC-04**: Live gateway handshake with `/api/authentication`.
3. You can click **Copy JSON Payload** to inspect the generated CAS JSON.

### Step 3: Transmit Test Invoices & Sync Status
1. Navigate to **Invoices** (`history.php`).
2. Select up to 100 invoices using the table checkboxes.
3. Click **Transmit to EIS**. The portal will sign, encrypt, and submit the batch.
4. Click **Sync Status** to poll the gateway for validation results (`SUC001`).
