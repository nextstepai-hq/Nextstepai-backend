
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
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
        color: #183452;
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

    /* Decorative border */
    .border-image {
        position: absolute;
        top: 0;
        left: 0;
        width: 320mm;
        height: 200mm;
        z-index: 0;
    }

    /* Background watermark */
    .watermark {
        position: absolute;
        width: 75mm;
        height: 75mm;
        left: 122.5mm;
        top: 65mm;
        opacity: 0.045;
        z-index: 1;
    }

    /* Main safe content area */
    .content {
        position: absolute;
        top: 21mm;
        left: 27mm;
        width: 266mm;
        height: 158mm;
        z-index: 2;
    }

    table {
        border-collapse: collapse;
    }

    /* HEADER */
    .header {
        width: 100%;
        height: 26mm;
    }

    .header td {
        vertical-align: middle;
    }

    .logo-cell {
        width: 36%;
        text-align: left;
    }

    .badge-cell {
        width: 28%;
        text-align: center;
    }

    .meta-cell {
        width: 36%;
        text-align: right;
    }

    .logo {
        width: 34mm;
        height: 24mm;
        object-fit: contain;
    }

    .badge {
        width: 19mm;
        height: 19mm;
        object-fit: contain;
    }

    .meta-kicker {
        font-size: 7pt;
        font-weight: bold;
        color: #b77a2e;
        letter-spacing: 1.5pt;
        margin-bottom: 3mm;
    }

    .meta-text {
        font-size: 8pt;
        color: #718096;
        line-height: 1.9;
    }

    .meta-text strong {
        color: #183452;
    }

    .divider {
        width: 100%;
        height: 0.4mm;
        background: #e8dfce;
        margin-top: 3mm;
    }

    /* MAIN CONTENT */
    .main {
        width: 100%;
        text-align: center;
        padding-top: 9mm;
    }

    .eyebrow {
        color: #b77a2e;
        font-size: 9pt;
        font-weight: bold;
        letter-spacing: 3pt;
        margin: 0 0 3mm;
        text-transform: uppercase;
    }

    .title {
        font-family: "DejaVu Serif", Georgia, serif;
        font-size: 25pt;
        font-weight: bold;
        color: #183452;
        margin: 0 0 2mm;
    }

    .subtitle {
        color: #718096;
        font-size: 9pt;
        margin: 0;
    }

    .recipient-label {
        color: #718096;
        font-size: 9pt;
        margin: 8mm 0 2mm;
    }

    .recipient {
        font-family: "DejaVu Serif", Georgia, serif;
        font-size: 30pt;
        font-weight: bold;
        color: #183452;
        margin: 0;
    }

    .gold-line {
        width: 25mm;
        height: 0.9mm;
        background: #c99545;
        margin: 3mm auto;
    }

    .description {
        color: #63748a;
        font-size: 9pt;
        line-height: 1.8;
        margin: 0;
    }

    .role {
        font-family: "DejaVu Serif", Georgia, serif;
        font-size: 19pt;
        font-weight: bold;
        color: #b77a2e;
        margin: 3mm 0 0;
    }

    /* FOOTER */
    .footer {
        position: absolute;
        bottom: 0;
        left: 0;
        width: 100%;
        border-top: 0.4mm solid #e8dfce;
        padding-top: 4mm;
    }

    .footer-table {
        width: 100%;
    }

    .footer-table td {
        vertical-align: bottom;
    }

    .signature-cell {
        width: 40%;
        text-align: left;
    }

    .qr-cell {
        width: 20%;
        text-align: center;
    }

    .verification-cell {
        width: 40%;
        text-align: right;
    }

    .signature {
        width: 35mm;
        height: 13mm;
        object-fit: contain;
    }

    .signature-line {
        width: 43mm;
        border-top: 0.3mm solid #aab4c0;
        margin-top: 1mm;
    }

    .issuer-name {
        font-family: "DejaVu Serif", Georgia, serif;
        color: #183452;
        font-size: 10pt;
        font-weight: bold;
        margin: 2mm 0 1mm;
    }

    .footer-label {
        font-size: 6.5pt;
        font-weight: bold;
        color: #8793a2;
        letter-spacing: 1pt;
        margin: 0;
    }

    .qr-image {
        width: 19mm;
        height: 19mm;
    }

    .qr-caption {
        color: #8793a2;
        font-size: 6.5pt;
        margin: 1mm 0 0;
    }

    .verification-title {
        color: #b77a2e;
        font-size: 7pt;
        font-weight: bold;
        letter-spacing: 1.2pt;
        margin: 0 0 2mm;
    }

    .certificate-code {
        font-family: "DejaVu Sans Mono", monospace;
        font-size: 10pt;
        font-weight: bold;
        color: #183452;
        margin: 0;
    }

    .issued {
        color: #8793a2;
        font-size: 7pt;
        margin-top: 2mm;
    }

</style>
</head>

<body>

<div class="page">

    <!-- Certificate Border -->
    <img class="border-image"
         src="{{ $border_data_uri }}"
         alt="">

    <!-- Watermark -->
    <img class="watermark"
         src="{{ $logo_data_uri }}"
         alt="">

    <div class="content">

        <!-- HEADER -->
        <table class="header">
            <tr>

                <td class="logo-cell">
                    <img class="logo"
                         src="{{ $logo_data_uri }}"
                         alt="NextStep AI">
                </td>

                <td class="badge-cell">
                    <img class="badge"
                         src="{{ $badge_data_uri }}"
                         alt="Achievement">
                </td>

                <td class="meta-cell">

                    <div class="meta-kicker">
                        OFFICIAL LEARNING CREDENTIAL
                    </div>

                    <div class="meta-text">
                        <strong>ISSUED:</strong> {{ $issued_at }}
                    </div>

                    <div class="meta-text">
                        <strong>CERTIFICATE ID:</strong>
                        {{ $certificate_code }}
                    </div>

                </td>

            </tr>
        </table>

        <div class="divider"></div>

        <!-- MAIN CERTIFICATE CONTENT -->
        <div class="main">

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

            <div class="gold-line"></div>

            <p class="description">
                For successfully completing the professional learning roadmap
                <br>
                and demonstrating commitment to continued growth in
            </p>

            <p class="role">
                {{ $target_role }}
            </p>

        </div>

        <!-- FOOTER -->
        <div class="footer">

            <table class="footer-table">

                <tr>

                    <!-- SIGNATURE -->
                    <td class="signature-cell">

                        <img class="signature"
                             src="{{ $signature_data_uri }}"
                             alt="Authorized Signature">

                        <div class="signature-line"></div>

                        <p class="issuer-name">
                            NextStep AI Team
                        </p>

                        <p class="footer-label">
                            PROGRAM ADMINISTRATION
                        </p>

                    </td>

                    <!-- QR CODE -->
                    <td class="qr-cell">

                        <img class="qr-image"
                             src="{{ $qr_code }}"
                             alt="Verification QR">

                        <p class="qr-caption">
                            Scan to verify online
                        </p>

                    </td>

                    <!-- VERIFICATION -->
                    <td class="verification-cell">

                        <p class="verification-title">
                            VERIFICATION ID
                        </p>

                        <p class="certificate-code">
                            {{ $certificate_code }}
                        </p>

                        <p class="issued">
                            Authenticity can be confirmed online.
                        </p>

                    </td>

                </tr>

            </table>

        </div>

    </div>

</div>

</body>
</html>
