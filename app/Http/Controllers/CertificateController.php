<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\Progress;
use App\Models\Roadmap;
use App\Models\UserStats;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;

class CertificateController extends Controller
{
    /**
     * GET /api/certificates  – list user's certificates
     */
    public function index(Request $request)
    {
        $certificates = Certificate::with('roadmap')
            ->where('user_id', (string) $request->user()->_id)
            ->orderBy('issued_at', 'desc')
            ->get();

        return response()->json(['success' => true, 'data' => $certificates]);
    }

    /**
     * POST /api/certificates/generate/{roadmapId}
     */
    public function generate(Request $request, $roadmapId)
    {
        try {
            $userId = (string) $request->user()->_id;

            // Check roadmap exists for user
            $roadmap = Roadmap::where('_id', $roadmapId)
                ->where('user_id', $userId)
                ->first();

            if (!$roadmap) {
                return response()->json(['message' => 'Roadmap not found'], 404);
            }

            $existing = Certificate::where('user_id', $userId)
                ->where('roadmap_id', $roadmapId)
                ->first();

            if ($existing) {
                if ($existing->revoked_at) {
                    return response()->json([
                        'message' => 'This certificate has been revoked and cannot be reissued automatically.',
                    ], 410);
                }
                // Ensure roadmap is loaded for existing too
                $existing->load('roadmap');
                return response()->json(['success' => true, 'data' => $existing]);
            }

            // Verify completion
            $progress = Progress::where('user_id', $userId)
                ->where('roadmap_id', $roadmapId)
                ->first();

            $completedNodes = $progress?->completed_nodes ?? [];
            $allNodeIds     = array_column($roadmap->nodes ?? [], 'id');

            // If no progress or not all nodes complete
            if (!$progress || empty($allNodeIds) || array_diff($allNodeIds, $completedNodes)) {
                return response()->json([
                    'message' => 'Cannot generate certificate. Roadmap is not yet completed.',
                    'completed_nodes' => count($completedNodes),
                    'total_nodes' => count($allNodeIds)
                ], 400);
            }

            $certificate = Certificate::create([
                'user_id'    => $userId,
                'roadmap_id' => $roadmapId,
                'issued_at'  => now(),
            ]);

            // Load roadmap for the response
            $certificate->load('roadmap');

            // Award XP for certificate
            $stats = UserStats::forUser($userId);
            $stats->addXp(100);

            // Add badge
            $badgeName = "Certified: {$roadmap->target_role}";
            $badges    = $stats->badges ?? [];
            if (!in_array($badgeName, $badges)) {
                $badges[]      = $badgeName;
                $stats->badges = $badges;
                $stats->save();
            }

            return response()->json(['success' => true, 'data' => $certificate], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Certificate generation failed', 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * GET /api/certificates/verify/{id}  – public, no auth
     */
    public function verify($id)
    {
        $certificate = Certificate::where('certificate_code', $id)->first();

        if (!$certificate) {
            return response()->json(['valid' => false, 'message' => 'Certificate not found'], 404);
        }

        if ($certificate->revoked_at) {
            return response()->json([
                'valid' => false,
                'message' => 'This certificate has been revoked.',
            ], 410);
        }

        $roadmap = Roadmap::find($certificate->roadmap_id);
        $user    = \App\Models\User::find($certificate->user_id);

        return response()->json([
            'valid'        => true,
            'certificate'  => [
                'id'           => (string) $certificate->_id,
                'code'         => $certificate->certificate_code,
                'issued_at'    => $certificate->issued_at,
                'target_role'  => $roadmap?->target_role ?? 'Unknown',
                'user_name'    => $user?->name ?? 'Unknown',
                'roadmap_name' => $roadmap?->target_role ?? 'Unknown',
            ],
        ]);
    }

    /**
     * GET /api/certificates/{id}/download
     */
    public function download(Request $request, $id)
    {
        try {
            $userId      = (string) $request->user()->_id;
            $certificate = Certificate::with(['roadmap', 'user'])
                ->where('_id', $id)
                ->where('user_id', $userId)
                ->first();

            if (!$certificate) {
                return response()->json(['message' => 'Certificate not found'], 404);
            }
            if ($certificate->revoked_at) {
                return response()->json(['message' => 'This certificate has been revoked.'], 410);
            }

            $format = $request->query('format', 'pdf');
            $user   = $certificate->user;
            $roadmap = $certificate->roadmap;
            $verificationUrl = rtrim(
                $request->headers->get('origin', config('app.url')),
                '/'
            ) . '/certificates/verify/' . rawurlencode($certificate->certificate_code);
            $qrResponse = Http::timeout(8)->get('https://api.qrserver.com/v1/create-qr-code/', [
                'size' => '240x240',
                'format' => 'png',
                'margin' => 2,
                'data' => $verificationUrl,
            ]);

            if (
                !$qrResponse->successful()
                || !str_starts_with($qrResponse->header('Content-Type', ''), 'image/png')
                || $qrResponse->body() === ''
            ) {
                return response()->json(['message' => 'Unable to create the certificate verification QR code. Please try again.'], 503);
            }

            $logoPath = public_path('NextStep AI Growth Logo (1).png');
            $certificateAssetsPath = public_path('certificate');
            $borderPath = $certificateAssetsPath . DIRECTORY_SEPARATOR . 'certificate-border.png';
            $badgePath = $certificateAssetsPath . DIRECTORY_SEPARATOR . 'certificate-badge.png';
            $signaturePath = $certificateAssetsPath . DIRECTORY_SEPARATOR . 'Signature.png';
            $logoBytes = file_get_contents($logoPath);
            $signatureBytes = file_get_contents($signaturePath);
            if (
                $logoBytes === false
                || $signatureBytes === false
            ) {
                throw new \RuntimeException('Certificate branding assets could not be read.');
            }

            $data = [
                'user_name'        => $user->name,
                'target_role'      => $roadmap->target_role ?? 'Professional',
                'issued_at'        => $certificate->issued_at->format('F d, Y'),
                'certificate_code' => $certificate->certificate_code,
                'verification_url' => $verificationUrl,
                'qr_code'          => 'data:image/png;base64,' . base64_encode($qrResponse->body()),
                'qr_code_bytes'    => $qrResponse->body(),
                'logo_path'        => $logoPath,
                'border_path'      => $borderPath,
                'badge_path'       => $badgePath,
                'signature_path'   => $signaturePath,
                'logo_data_uri'    => 'data:image/png;base64,' . base64_encode($logoBytes),
                'border_data_uri' => $this->scaledPngDataUri($borderPath, 1920, 1200),
                'badge_data_uri'  => $this->scaledPngDataUri($badgePath, 600, 600),
                'signature_data_uri' => 'data:image/png;base64,' . base64_encode($signatureBytes),
            ];

            if ($format === 'docx') {
                return $this->generateDocx($data);
            }

            // Default: PDF
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('certificates.certificate', $data)
                ->setPaper([0, 0, 907.0866, 566.9291]);

            return $pdf->download("Certificate_{$certificate->certificate_code}.pdf");

        } catch (\Exception $e) {
            return response()->json(['message' => 'Download failed', 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Generate the editable DOCX version of the certificate.
     */
    private function generateDocx($data)
    {
        $phpWord = new \PhpOffice\PhpWord\PhpWord();
        $phpWord->setDefaultFontName('Aptos');
        $phpWord->setDefaultFontSize(10);
        $section = $phpWord->addSection([
            'orientation' => 'landscape',
            'pageSizeW' => 18142,
            'pageSizeH' => 11339,
            'marginTop' => 1200,
            'marginBottom' => 1200,
            'marginLeft' => 1550,
            'marginRight' => 1550,
        ]);

        $qrPath = tempnam(sys_get_temp_dir(), 'certificate-qr');
        if ($qrPath === false || file_put_contents($qrPath, $data['qr_code_bytes']) === false) {
            if (is_string($qrPath) && file_exists($qrPath)) {
                unlink($qrPath);
            }

            throw new \RuntimeException('Unable to prepare the certificate verification QR code.');
        }

        $tempFile = tempnam(sys_get_temp_dir(), 'phpword');
        if ($tempFile === false) {
            unlink($qrPath);
            throw new \RuntimeException('Unable to prepare the certificate DOCX file.');
        }

        $documentSaved = false;
        try {
            $header = $section->addHeader();
            $header->addWatermark($data['border_path'], [
                'width' => 907,
                'height' => 567,
                'pos' => 'absolute',
                'hPos' => 'center',
                'vPos' => 'center',
                'hPosRelTo' => 'page',
                'vPosRelTo' => 'page',
                'wrap' => 'behind',
            ]);

            $frameStyle = [
                'borderSize' => 0,
                'cellMargin' => 120,
                'alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER,
                'width' => 15000,
            ];
            $certificateTable = $section->addTable($frameStyle);
            $certificateTable->addRow();
            $certificateCell = $certificateTable->addCell(15000, [
                'borderSize' => 0,
                'valign' => 'center',
                'cellMargin' => 100,
            ]);
            $branding = $certificateCell->addTable([
                'borderSize' => 0,
                'cellMargin' => 0,
                'width' => 14500,
            ]);
            $branding->addRow(1000);
            $branding->addCell(7000, ['valign' => 'center'])->addImage($data['logo_path'], [
                'width' => 95,
                'height' => 72,
                'alignment' => 'right',
            ]);
            $branding->addCell(7500, ['valign' => 'center'])->addImage($data['badge_path'], [
                'width' => 62,
                'height' => 62,
                'alignment' => 'left',
            ]);
            $certificateCell->addText('OFFICIAL LEARNING CREDENTIAL', [
                'bold' => true,
                'size' => 9,
                'color' => 'BC642E',
                'characterSpacing' => 2,
            ], ['alignment' => 'center', 'spaceAfter' => 70]);
            $certificateCell->addText('CERTIFICATE OF COMPLETION', [
                'bold' => true,
                'size' => 23,
                'color' => '102B4C',
                'characterSpacing' => 1.5,
            ], ['alignment' => 'center', 'spaceAfter' => 70]);
            $certificateCell->addText('A milestone worth celebrating', [
                'size' => 12,
                'italic' => true,
                'color' => '718096',
            ], ['alignment' => 'center', 'spaceAfter' => 170]);
            $certificateCell->addText('This certificate is proudly presented to', [
                'size' => 10,
                'color' => '617086',
            ], ['alignment' => 'center', 'spaceAfter' => 80]);
            $certificateCell->addText($data['user_name'], [
                'bold' => true,
                'size' => 29,
                'color' => '18365A',
                'name' => 'Georgia',
            ], ['alignment' => 'center', 'spaceAfter' => 100]);
            $certificateCell->addText('for successfully completing the professional learning roadmap and demonstrating commitment to continued growth in', [
                'size' => 10,
                'color' => '596B80',
            ], ['alignment' => 'center', 'spaceAfter' => 80]);
            $certificateCell->addText($data['target_role'], [
                'bold' => true,
                'size' => 19,
                'color' => 'BD682F',
                'name' => 'Georgia',
            ], ['alignment' => 'center', 'spaceAfter' => 160]);

            $footer = $certificateCell->addTable([
                'borderTopSize' => 6,
                'borderTopColor' => 'E4E9F0',
                'cellMargin' => 100,
                'width' => 14000,
            ]);
            $footer->addRow(1300);
            $issuerCell = $footer->addCell(4800, ['valign' => 'center']);
            $issuerCell->addImage($data['signature_path'], ['width' => 132, 'height' => 53]);
            $issuerCell->addText('NextStep AI Team', [
                'bold' => true,
                'size' => 10,
                'color' => '18365A',
                'name' => 'Georgia',
            ]);
            $issuerCell->addText('PROGRAM ADMINISTRATION', [
                'bold' => true,
                'size' => 7,
                'color' => '758397',
                'characterSpacing' => 1,
            ]);

            $qrCell = $footer->addCell(3500, ['valign' => 'center']);
            $qrCell->addImage($qrPath, [
                'width' => 60,
                'height' => 60,
                'alignment' => 'center',
            ]);
            $qrCell->addText('Scan to verify online', [
                'size' => 7,
                'color' => '758397',
            ], ['alignment' => 'center']);

            $verificationCell = $footer->addCell(5700, [
                'valign' => 'center',
                'alignment' => 'right',
            ]);
            $verificationCell->addText('ISSUED ' . strtoupper($data['issued_at']), [
                'bold' => true,
                'size' => 7,
                'color' => '758397',
                'characterSpacing' => 1,
            ], ['alignment' => 'right']);
            $verificationCell->addText('VERIFICATION ID', [
                'bold' => true,
                'size' => 7,
                'color' => '758397',
                'characterSpacing' => 1,
            ], ['alignment' => 'right', 'spaceBefore' => 60]);
            $verificationCell->addText($data['certificate_code'], [
                'bold' => true,
                'size' => 9,
                'color' => '18365A',
                'name' => 'Consolas',
            ], ['alignment' => 'right']);
            $verificationCell->addText($data['verification_url'], [
                'size' => 7,
                'color' => '718096',
            ], ['alignment' => 'right']);

            $objWriter = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');
            $objWriter->save($tempFile);
            $documentSaved = true;
        } finally {
            if (file_exists($qrPath)) {
                unlink($qrPath);
            }
            if (!$documentSaved && file_exists($tempFile)) {
                unlink($tempFile);
            }
        }

        return response()->download(
            $tempFile,
            "Certificate_{$data['certificate_code']}.docx"
        )->deleteFileAfterSend(true);
    }

    private function scaledPngDataUri(string $path, int $maxWidth, int $maxHeight): string
    {
        if (!function_exists('imagecreatefrompng')) {
            throw new \RuntimeException('The GD extension is required to prepare certificate artwork.');
        }

        $source = imagecreatefrompng($path);
        if ($source === false) {
            throw new \RuntimeException('Unable to read certificate artwork.');
        }

        $scale = min(1, $maxWidth / imagesx($source), $maxHeight / imagesy($source));
        $width = max(1, (int) round(imagesx($source) * $scale));
        $height = max(1, (int) round(imagesy($source) * $scale));
        $image = imagecreatetruecolor($width, $height);
        if ($image === false) {
            imagedestroy($source);
            throw new \RuntimeException('Unable to prepare certificate artwork.');
        }

        imagealphablending($image, false);
        imagesavealpha($image, true);
        $transparent = imagecolorallocatealpha($image, 255, 255, 255, 127);
        imagefill($image, 0, 0, $transparent);
        imagecopyresampled(
            $image,
            $source,
            0,
            0,
            0,
            0,
            $width,
            $height,
            imagesx($source),
            imagesy($source)
        );
        imagedestroy($source);

        ob_start();
        $written = imagepng($image, null, 6);
        $png = ob_get_clean();
        imagedestroy($image);
        if (!$written || $png === false) {
            throw new \RuntimeException('Unable to encode certificate artwork.');
        }

        return 'data:image/png;base64,' . base64_encode($png);
    }

}
