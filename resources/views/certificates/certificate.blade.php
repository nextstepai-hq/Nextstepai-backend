```html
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

.page {
    position: relative;
    width: 320mm;
    height: 200mm;
    overflow: hidden;
    background: #fffefa;
}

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

/* Watermark */

.watermark {
    position: absolute;
    top: 60mm;
    left: 121mm;
    width: 78mm;
    height: 78mm;
    opacity: 0.045;
    z-index: 1;
}

/* HEADER */

.header {
    position: absolute;
    top: 15mm;
    left: 35mm;
    width: 250mm;
    height: 28mm;
    z-index: 3;
    border-collapse: collapse;
    table-layout: fixed;
}

.header td {
    vertical-align: middle;
}

.brand {
    width: 40%;
    text-align: left;
}

.badge-cell {
    width: 20%;
    text-align: center;
}

.meta-cell {
    width: 40%;
    text-align: right;
}

.logo {
    width: 43mm;
    height: 25mm;
    object-fit: contain;
}

.badge {
    width: 17mm;
    height: 17mm;
    object-fit: contain;
}

.meta {
    color: #65748a;
    font-size: 7.5pt;
    line-height: 1.8;
}

.meta .kicker {
    color: #bd682f;
    font-size: 6.5pt;
    font-weight: bold;
    letter-spacing: 1pt;
    margin-bottom: 1mm;
}

.meta strong {
    color: #18365a;
}

/* Header divider */

.header-rule {
    position: absolute;
    top: 47mm;
    left: 30mm;
    width: 260mm;
    height: 0.35mm;
    background: #e4e9f0;
    z-index: 2;
}

/* MAIN CONTENT */

.main-content {
    position: absolute;
    top: 54mm;
    left: 35mm;
    width: 250mm;
    height: 98mm;
    z-index: 2;
    text-align: center;
}

.eyebrow {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    margin: 0;
    color: #bd682f;
    font-size: 8pt;
    font-weight: bold;
    letter-spacing: 2.5pt;
    text-transform: uppercase;
}

.title {
    position: absolute;
    top: 9mm;
    left: 0;
    width: 100%;
    margin: 0;
    color: #102b4c;
    font-family: "DejaVu Serif", Georgia, serif;
    font-size: 24pt;
    font-weight: bold;
}

.subtitle {
    position: absolute;
    top: 22mm;
    left: 0;
    width: 100%;
    margin: 0;
    color: #718096;
    font-size: 9pt;
}

.recipient-label {
    position: absolute;
    top: 36mm;
    left: 0;
    width: 100%;
    margin: 0;
    color: #617086;
    font-size: 9pt;
}

.recipient {
    position: absolute;
    top: 44mm;
    left: 0;
    width: 100%;
    margin: 0;
    color: #18365a;
    font-family: "DejaVu Serif", Georgia, serif;
    font-size: 27pt;
    font-weight: bold;
    white-space: nowrap;
}

.accent {
    position: absolute;
    top: 59mm;
    left: 112.5mm;
    width: 25mm;
    height: 0.8mm;
    background: #dc9146;
}

.description {
    position: absolute;
    top: 65mm;
    left: 0;
    width: 100%;
    margin: 0;
    color: #596b80;
    font-size: 8.5pt;
    line-height: 1.8;
}

.role {
    position: absolute;
    top: 82mm;
    left: 0;
    width: 100%;
    margin: 0;
    color: #bd682f;
    font-family: "DejaVu Serif", Georgia, serif;
    font-size: 18pt;
    font-weight: bold;
}

/* FOOTER - FIXED POSITION */

.footer {
    position: absolute;
    top: 157mm;
    left: 30mm;
    width: 260mm;
    height: 25mm;
    z-index: 4;
    border-collapse: collapse;
    table-layout: fixed;
    border-top: 0.35mm solid #e4e9f0;
}

.footer td {
    padding-top: 2mm;
    vertical-align: top;
}

.issuer {
    width: 40%;
    text-align: left;
}

.qr {
    width: 20%;
    text-align: center;
}

.verification {
    width: 40%;
    text-align: right;
}

/* Signature */

.signature {
    display: block;
    width: 30mm;
    height: 8mm;
    object-fit: contain;
    object-position: left center;
}

.signature-line {
    width: 42mm;
    margin-top: 1mm;
    border-top: 0.25mm solid #9aa7b7;
}

.issuer-name {
    margin: 1mm 0 0;
    color: #18365a;
    font-family: "DejaVu Serif", Georgia, serif;
    font-size: 8pt;
    font-weight: bold;
}

.label {
    margin: 1mm 0 0;
    color: #758397;
    font-size: 6pt;
    font-weight: bold;
    letter-spacing: 0.7pt;
}

/* QR Code */

.qr-image {
    display: block;
    width: 16mm;
    height: 16mm;
    margin: 0 auto;
}

.qr-caption {
    margin: 0.8mm 0 0;
    color: #758397;
    font-size: 6pt;
}

/* Verification */

.verification .label {
    margin: 1mm 0 2mm;
}

.code {
    color: #18365a;
    font-family: "DejaVu Sans Mono", monospace;
    font-size: 7.5pt;
    font-weight: bold;
}

.issued {
    margin-top: 2mm;
    color: #68798e;
    font-size: 6.5pt;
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

                    <div class="kicker">
                        OFFICIAL LEARNING CREDENTIAL
                    </div>

                    <div>
                        <strong>ISSUED:</strong>
                        {{ $issued_at }}
                    </div>

                    <div>
                        <strong>CERTIFICATE ID:</strong>
                        {{ $certificate_code }}
                    </div>

                </td>

            </tr>
        </table>

        <div class="header-rule"></div>

        <!-- Main Content -->

        <div class="main-content">

            <p class="eyebrow">
                Certificate of Completion
            </p>

            <h1 class="title">
                A Milestone Worth Celebrating
            </h1>

            <p class="subtitle">
                Recognition of dedication, learning, and professional growth
            </p>

            <p class="recipient-label">
                This certificate is proudly presented to
            </p>

            <h2 class="recipient">
                {{ $user_name }}
            </h2>

            <div class="accent"></div>

            <p class="description">
                For successfully completing the professional learning roadmap<br>
                and demonstrating commitment to continued growth in
            </p>

            <p class="role">
                {{ $target_role }}
            </p>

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

                    <p class="issuer-name">
                        NextStep AI Team
                    </p>

                    <p class="label">
                        PROGRAM ADMINISTRATION
                    </p>

                </td>

                <td class="qr">

                    <img
                        class="qr-image"
                        src="{{ $qr_code }}"
                        alt="Certificate verification QR code"
                    >

                    <p class="qr-caption">
                        Scan to verify online
                    </p>

                </td>

                <td class="verification">

                    <p class="label">
                        VERIFICATION ID
                    </p>

                    <div class="code">
                        {{ $certificate_code }}
                    </div>

                    <p class="issued">
                        Authenticity can be confirmed online.
                    </p>

                </td>

            </tr>
        </table>

    </div>

</div>

</body>
</html>
```