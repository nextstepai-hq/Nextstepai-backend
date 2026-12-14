<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>NextStep AI - Certificate of Completion</title>

<style>
@page {
    size: 320mm 200mm;
    margin: 0;
}

* {
    box-sizing: border-box;
}

html, body {
    margin: 0;
    padding: 0;
    width: 320mm;
    height: 200mm;
}

body {
    font-family: "DejaVu Sans", Arial, sans-serif;
    color: #172b49;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}

.page,
.certificate {
    position: relative;
    width: 320mm;
    height: 200mm;
    overflow: hidden;
    background: #fffefa;
}

/* Decorative border */
.certificate-border {
    position: absolute;
    top: 0;
    left: 0;
    width: 320mm;
    height: 200mm;
    z-index: 0;
}

/* Subtle inner frame for clean visual polish */
.inner-frame {
    position: absolute;
    top: 21mm;
    left: 29mm;
    width: 262mm;
    height: 158mm;
    border: 0.35mm solid rgba(24, 54, 90, 0.14);
    pointer-events: none;
    z-index: 1;
}

/* Watermark */
.watermark {
    position: absolute;
    top: 61mm;
    left: 121mm;
    width: 78mm;
    height: 78mm;
    opacity: 0.045;
    object-fit: contain;
    z-index: 1;
}

/* HEADER - safely inside border */
.header {
    position: absolute;
    top: 24mm;
    left: 34mm;
    width: 252mm;
    height: 22mm;
    z-index: 3;
    border-collapse: collapse;
    table-layout: fixed;
}

.header td {
    vertical-align: middle;
}

.brand {
    width: 36%;
    text-align: left;
}

.badge-cell {
    width: 22%;
    text-align: center;
}

.meta-cell {
    width: 42%;
    text-align: right;
}

.logo {
    width: 40mm;
    height: 19mm;
    object-fit: contain;
}

.badge {
    width: 15mm;
    height: 15mm;
    object-fit: contain;
}

.meta {
    color: #5f6f85;
    font-size: 7.2pt;
    line-height: 1.55;
}

.meta .kicker {
    color: #bd682f;
    font-size: 6.5pt;
    font-weight: bold;
    letter-spacing: 1.1pt;
    margin-bottom: 1mm;
}

.meta strong {
    color: #18365a;
}

/* Header divider */
.header-rule {
    position: absolute;
    top: 48.5mm;
    left: 34mm;
    width: 252mm;
    height: 0.35mm;
    background: #e2e8f0;
    z-index: 2;
}

/* MAIN CONTENT - cleanly spaced & centered */
.main-content {
    position: absolute;
    top: 52mm;
    left: 38mm;
    width: 244mm;
    height: 96mm;
    z-index: 2;
    text-align: center;
    padding-top: 1.5mm;
}

.eyebrow {
    margin: 0 0 2mm;
    color: #bd682f;
    font-size: 7.8pt;
    font-weight: bold;
    letter-spacing: 2.4pt;
    text-transform: uppercase;
}

.title {
    margin: 0 0 1.8mm;
    color: #102b4c;
    font-family: "DejaVu Serif", Georgia, serif;
    font-size: 22pt;
    font-weight: bold;
    line-height: 1.2;
}

.subtitle {
    margin: 0 0 4.5mm;
    color: #6c7c93;
    font-size: 8.5pt;
}

.recipient-label {
    margin: 0 0 2mm;
    color: #5d6d82;
    font-size: 8.5pt;
}

.recipient {
    margin: 0 auto 2.5mm;
    max-width: 225mm;
    color: #18365a;
    font-family: "DejaVu Serif", Georgia, serif;
    font-size: 25pt;
    font-weight: bold;
    line-height: 1.15;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.accent {
    width: 28mm;
    height: 0.8mm;
    margin: 0 auto 3.5mm;
    background: #dc9146;
}

.description {
    margin: 0 auto 3.5mm;
    max-width: 195mm;
    color: #55667c;
    font-size: 8.3pt;
    line-height: 1.65;
}

.role {
    margin: 0;
    color: #bd682f;
    font-family: "DejaVu Serif", Georgia, serif;
    font-size: 16.5pt;
    font-weight: bold;
    line-height: 1.25;
}

/* FOOTER - safely inside border */
.footer {
    position: absolute;
    top: 151mm;
    left: 34mm;
    width: 252mm;
    height: 24mm;
    z-index: 4;
    border-collapse: collapse;
    table-layout: fixed;
    border-top: 0.35mm solid #e2e8f0;
}

.footer td {
    padding-top: 2mm;
    vertical-align: top;
}

.issuer {
    width: 38%;
    text-align: left;
}

.qr {
    width: 24%;
    text-align: center;
}

.verification {
    width: 38%;
    text-align: right;
}

/* Signature */
.signature {
    display: block;
    width: 28mm;
    height: 7.5mm;
    object-fit: contain;
    object-position: left center;
}

.signature-line {
    width: 42mm;
    margin-top: 0.8mm;
    border-top: 0.3mm solid #94a3b8;
}

.issuer-name {
    margin: 1.2mm 0 0;
    color: #18365a;
    font-family: "DejaVu Serif", Georgia, serif;
    font-size: 7.8pt;
    font-weight: bold;
}

.label {
    margin: 0.8mm 0 0;
    color: #6f7e94;
    font-size: 5.8pt;
    font-weight: bold;
    letter-spacing: 0.8pt;
}

/* QR Code */
.qr-image {
    display: block;
    width: 14.5mm;
    height: 14.5mm;
    margin: 0 auto;
}

.qr-caption {
    margin: 0.8mm 0 0;
    color: #6f7e94;
    font-size: 5.8pt;
}

/* Verification */
.verification .label {
    margin: 0 0 1.2mm;
}

.code {
    color: #18365a;
    font-family: "DejaVu Sans Mono", monospace;
    font-size: 7.5pt;
    font-weight: bold;
}

.issued {
    margin: 1.5mm 0 0;
    color: #64748b;
    font-size: 6.2pt;
}
</style>
</head>

<body>

<div class="page">
    <div class="certificate">

        <!-- Decorative Border -->
        <img
            class="certificate-border"
            src="{{ $border_data_uri }}"
            alt=""
        >

        <!-- Subtle Inner Frame -->
        <div class="inner-frame"></div>

        <!-- Watermark -->
        <img
            class="watermark"
            src="{{ $logo_data_uri }}"
            alt=""
        >

        <!-- Header -->
        <table class="header">
            <tr>
                <td class="brand">
                    <img
                        class="logo"
                        src="{{ $logo_data_uri }}"
                        alt="NextStep AI"
                    >
                </td>

                <td class="badge-cell">
                    <img
                        class="badge"
                        src="{{ $badge_data_uri }}"
                        alt="Achievement"
                    >
                </td>

                <td class="meta-cell meta">
                    <div class="kicker">OFFICIAL LEARNING CREDENTIAL</div>
                    <div><strong>ISSUED:</strong> {{ $issued_at }}</div>
                    <div><strong>CERTIFICATE ID:</strong> {{ $certificate_code }}</div>
                </td>
            </tr>
        </table>

        <div class="header-rule"></div>

        <!-- Main Content -->
        <div class="main-content">
            <p class="eyebrow">Certificate of Completion</p>
            <h1 class="title">A Milestone Worth Celebrating</h1>
            <p class="subtitle">Recognition of dedication, learning, and professional growth</p>

            <p class="recipient-label">This certificate is proudly presented to</p>
            <h2 class="recipient">{{ $user_name }}</h2>
            <div class="accent"></div>

            <p class="description">
                For successfully completing the professional learning roadmap<br>
                and demonstrating commitment to continued growth in
            </p>

            <p class="role">{{ $target_role }}</p>
        </div>

        <!-- Footer -->
        <table class="footer">
            <tr>
                <td class="issuer">
                    <img
                        class="signature"
                        src="{{ $signature_data_uri }}"
                        alt="Authorized signature"
                    >
                    <div class="signature-line"></div>
                    <p class="issuer-name">NextStep AI Team</p>
                    <p class="label">PROGRAM ADMINISTRATION</p>
                </td>

                <td class="qr">
                    <img
                        class="qr-image"
                        src="{{ $qr_code }}"
                        alt="Certificate verification QR code"
                    >
                    <p class="qr-caption">Scan to verify online</p>
                </td>

                <td class="verification">
                    <p class="label">VERIFICATION ID</p>
                    <div class="code">{{ $certificate_code }}</div>
                    <p class="issued">Authenticity can be confirmed online.</p>
                </td>
            </tr>
        </table>

    </div>
</div>

</body>
</html>