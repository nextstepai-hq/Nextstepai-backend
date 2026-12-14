```html
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>NextStep AI — Certificate of Completion</title>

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
            color: #172b49;
            font-family: "DejaVu Sans", Arial, sans-serif;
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

        /* Certificate decorative border */

        .certificate-border {
            position: absolute;
            top: 0;
            left: 0;
            width: 320mm;
            height: 200mm;
            z-index: 0;
        }

        /* Center watermark */

        .watermark {
            position: absolute;
            top: 58mm;
            left: 121mm;
            width: 78mm;
            height: 78mm;
            opacity: 0.045;
            z-index: 1;
        }

        /* Header */

        .header {
            position: absolute;
            top: 17mm;
            left: 24mm;
            width: 272mm;
            height: 27mm;
            z-index: 2;
            border-collapse: collapse;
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
            height: 27mm;
            object-fit: contain;
        }

        .badge {
            width: 19mm;
            height: 19mm;
            object-fit: contain;
        }

        .meta {
            color: #65748a;
            font-size: 8pt;
            line-height: 1.8;
        }

        .meta .kicker {
            margin-bottom: 2mm;
            color: #bd682f;
            font-size: 7pt;
            font-weight: bold;
            letter-spacing: 1.2pt;
        }

        .meta strong {
            color: #18365a;
        }

        /* Header separator */

        .header-rule {
            position: absolute;
            top: 49mm;
            left: 24mm;
            width: 272mm;
            height: 0.35mm;
            background: #e4e9f0;
            z-index: 2;
        }

        /* Main certificate content */

        .main-content {
            position: absolute;
            top: 57mm;
            left: 30mm;
            width: 260mm;
            height: 96mm;
            z-index: 2;
            text-align: center;
        }

        .eyebrow {
            margin: 0 0 3mm;
            color: #bd682f;
            font-size: 8pt;
            font-weight: bold;
            letter-spacing: 2.5pt;
            text-transform: uppercase;
        }

        .title {
            margin: 0 0 2mm;
            color: #102b4c;
            font-family: "DejaVu Serif", Georgia, serif;
            font-size: 25pt;
            font-weight: bold;
            line-height: 1.25;
        }

        .subtitle {
            margin: 0;
            color: #718096;
            font-size: 9pt;
        }

        .recipient-label {
            margin: 9mm 0 2mm;
            color: #617086;
            font-size: 9pt;
        }

        .recipient {
            margin: 0;
            color: #18365a;
            font-family: "DejaVu Serif", Georgia, serif;
            font-size: 29pt;
            font-weight: bold;
            line-height: 1.3;
        }

        .accent {
            width: 25mm;
            height: 0.8mm;
            margin: 3mm auto;
            background: #dc9146;
        }

        .description {
            margin: 0;
            color: #596b80;
            font-size: 9pt;
            line-height: 1.8;
        }

        .role {
            margin: 4mm 0 0;
            color: #bd682f;
            font-family: "DejaVu Serif", Georgia, serif;
            font-size: 19pt;
            font-weight: bold;
            line-height: 1.3;
        }

        /* Footer - Fixed independent positioning */

        .footer {
            position: absolute;
            left: 24mm;
            bottom: 13mm;
            width: 272mm;
            height: 30mm;
            z-index: 3;
            border-collapse: collapse;
            border-top: 0.35mm solid #e4e9f0;
        }

        .footer td {
            vertical-align: bottom;
            padding-top: 2mm;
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

        .signature {
            display: block;
            width: 36mm;
            height: 11mm;
            object-fit: contain;
            object-position: left center;
        }

        .signature-line {
            width: 42mm;
            margin-top: 1mm;
            border-top: 0.25mm solid #9aa7b7;
        }

        .issuer-name {
            margin: 1.5mm 0 0;
            color: #18365a;
            font-family: "DejaVu Serif", Georgia, serif;
            font-size: 9pt;
            font-weight: bold;
        }

        .label {
            margin: 1mm 0 0;
            color: #758397;
            font-size: 6.5pt;
            font-weight: bold;
            letter-spacing: 0.8pt;
        }

        .qr-image {
            display: block;
            width: 19mm;
            height: 19mm;
            margin: 0 auto;
        }

        .qr-caption {
            margin: 1mm 0 0;
            color: #758397;
            font-size: 6.5pt;
        }

        .verification .label {
            margin-bottom: 2mm;
        }

        .code {
            color: #18365a;
            font-family: "DejaVu Sans Mono", monospace;
            font-size: 8pt;
            font-weight: bold;
        }

        .issued {
            margin-top: 2mm;
            color: #68798e;
            font-size: 7.5pt;
        }

    </style>
</head>

<body>

<div class="page">

    <div class="certificate">

        <!-- Decorative certificate border -->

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
                        alt="Certificate achievement"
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

                <!-- Authorized Signature -->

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

                <!-- Verification QR -->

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

                <!-- Verification Details -->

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