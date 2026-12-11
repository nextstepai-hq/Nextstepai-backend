<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>NextStep AI — Certificate of Completion</title>
    <style>
        @page { size: 320mm 200mm; margin: 0; }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body {
            color: #172b49;
            font-family: "DejaVu Sans", Arial, sans-serif;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .page {
            position: absolute;
            top: 0;
            left: 0;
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
            padding: 45mm 65mm 55mm;
            background: #fffefa;
        }
        .certificate-border {
            position: absolute;
            top: 0;
            left: 0;
            width: 320mm;
            height: 200mm;
            z-index: 0;
        }
        .watermark {
            position: absolute;
            top: 42mm;
            left: 120mm;
            width: 78mm;
            height: 78mm;
            opacity: .055;
            z-index: 1;
        }
        .content { position: relative; z-index: 2; }
        table { border-collapse: collapse; }
        .header { width: 100%; }
        .header td { vertical-align: middle; }
        .brand { width: 38%; }
        .badge-cell { width: 24%; text-align: center; }
        .meta-cell { width: 38%; }
        .logo { width: 31mm; height: 23mm; object-fit: contain; }
        .badge { width: 20mm; height: 20mm; object-fit: contain; margin-left: 4mm; }
        .meta {
            text-align: right;
            color: #65748a;
            font-size: 8pt;
            line-height: 1.7;
        }
        .meta .kicker {
            color: #bc642e;
            font-size: 7pt;
            font-weight: bold;
            letter-spacing: 1.1pt;
        }
        .meta strong { color: #18365a; }
        .rule { height: .35mm; margin: 1.5mm 0 3mm; background: #e4e9f0; }
        .eyebrow {
            margin: 0;
            color: #bd682f;
            font-size: 8pt;
            font-weight: bold;
            letter-spacing: 2.2pt;
            text-align: center;
            text-transform: uppercase;
        }
        .title {
            margin: 2mm 0 1mm;
            color: #102b4c;
            font-family: "DejaVu Serif", Georgia, serif;
            font-size: 24pt;
            font-weight: bold;
            text-align: center;
        }
        .subtitle {
            margin: 0;
            color: #718096;
            font-size: 9pt;
            text-align: center;
        }
        .recipient-label {
            margin: 3mm 0 1mm;
            color: #617086;
            font-size: 9pt;
            text-align: center;
        }
        .recipient {
            margin: 0;
            color: #18365a;
            font-family: "DejaVu Serif", Georgia, serif;
            font-size: 29pt;
            font-weight: bold;
            text-align: center;
        }
        .accent {
            width: 23mm;
            height: .7mm;
            margin: 2mm auto 2.5mm;
            background: #dc9146;
        }
        .description {
            margin: 0 auto;
            color: #596b80;
            font-size: 9pt;
            line-height: 1.6;
            text-align: center;
        }
        .role {
            margin: 1.5mm 0 0;
            color: #bd682f;
            font-family: "DejaVu Serif", Georgia, serif;
            font-size: 18pt;
            font-weight: bold;
            text-align: center;
        }
        .footer {
            width: 100%;
            margin-top: 3mm;
            border-top: .3mm solid #e4e9f0;
        }
        .footer td { padding-top: 3mm; vertical-align: bottom; }
        .issuer { width: 38%; }
        .qr { width: 24%; text-align: center; }
        .verification { width: 38%; text-align: right; }
        .signature { width: 38mm; height: 16mm; object-fit: contain; }
        .signature-line { width: 42mm; margin-top: -1mm; border-top: .25mm solid #9aa7b7; }
        .label {
            margin: 1mm 0 0;
            color: #758397;
            font-size: 6.5pt;
            font-weight: bold;
            letter-spacing: .8pt;
        }
        .issuer-name {
            margin: 1mm 0 0;
            color: #18365a;
            font-family: "DejaVu Serif", Georgia, serif;
            font-size: 9pt;
            font-weight: bold;
        }
        .qr-image { width: 21mm; height: 21mm; }
        .qr-caption { margin: 1mm 0 0; color: #758397; font-size: 6.5pt; }
        .verification .label { margin-bottom: 1.5mm; }
        .code {
            color: #18365a;
            font-family: "DejaVu Sans Mono", monospace;
            font-size: 8pt;
            font-weight: bold;
        }
        .issued { margin-top: 2mm; color: #68798e; font-size: 7.5pt; }
    </style>
</head>
<body>
    <div class="page">
        <div class="certificate">
            <img class="certificate-border" src="{{ $border_data_uri }}" alt="">
            <img class="watermark" src="{{ $logo_data_uri }}" alt="">
            <div class="content">
                <table class="header">
                    <tr>
                        <td class="brand">
                            <img class="logo" src="{{ $logo_data_uri }}" alt="NextStep AI">
                        </td>
                        <td class="badge-cell">
                            <img class="badge" src="{{ $badge_data_uri }}" alt="Certificate of achievement">
                        </td>
                        <td class="meta meta-cell">
                            <div class="kicker">OFFICIAL LEARNING CREDENTIAL</div>
                            <div><strong>Issued:</strong> {{ $issued_at }}</div>
                            <div><strong>Certificate ID:</strong> {{ $certificate_code }}</div>
                        </td>
                    </tr>
                </table>
                <div class="rule"></div>
<<<<<<< HEAD
<!-- i am sharjeel -->
=======
<!-- sharjeel -->
>>>>>>> orignal
                <p class="eyebrow">Certificate of Completion</p>
                <h1 class="title">A milestone worth celebrating</h1>
                <p class="subtitle">Recognition of dedication, learning, and professional growth</p>
                <p class="recipient-label">This certificate is proudly presented to</p>
                <h2 class="recipient">{{ $user_name }}</h2>
                <div class="accent"></div>
                <p class="description">
                    for successfully completing the professional learning roadmap<br>
                    and demonstrating commitment to continued growth in
                </p>
                <p class="role">{{ $target_role }}</p>

                <table class="footer">
                    <tr>
                        <td class="issuer">
                            <img class="signature" src="{{ $signature_data_uri }}" alt="Authorized signature">
                            <div class="signature-line"></div>
                            <p class="issuer-name">NextStep AI Team</p>
                            <p class="label">PROGRAM ADMINISTRATION</p>
                        </td>
                        <td class="qr">
                            <img class="qr-image" src="{{ $qr_code }}" alt="Certificate verification QR code">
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
    </div>
</body>
</html>
