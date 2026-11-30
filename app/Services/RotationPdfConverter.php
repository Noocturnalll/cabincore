<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

/**
 * Converts Aircraft Rotation Excel workbooks (.xls / .xlsx) into crisp Landscape A3 PDFs.
 *
 * Engine priority:
 *  1. LibreOffice headless (`soffice --headless --convert-to pdf`) — native Excel fidelity on Linux/Windows servers.
 *  2. Headless Edge / Chromium (`--headless=new --print-to-pdf`) from `ExcelHtmlRenderer::renderForPdf()`.
 */
class RotationPdfConverter
{
    public function __construct(
        private readonly ExcelHtmlRenderer $htmlRenderer
    ) {}

    /**
     * Convert the given Excel workbook into a PDF written to `$outputPdfPath`.
     *
     * @return array{ok: bool, engine: ?string, message: string}
     */
    public function convertExcelToPdf(string $excelAbsolutePath, string $outputPdfPath): array
    {
        if (! is_file($excelAbsolutePath)) {
            return ['ok' => false, 'engine' => null, 'message' => 'File Excel sumber tidak ditemukan.'];
        }

        $outDir = dirname($outputPdfPath);
        if (! is_dir($outDir)) {
            @mkdir($outDir, 0755, true);
        }

        // 1. Try LibreOffice headless (native Excel -> PDF engine)
        if ($soffice = $this->findLibreOfficeBinary()) {
            $res = $this->convertViaLibreOffice($soffice, $excelAbsolutePath, $outputPdfPath);
            if ($res['ok']) {
                return $res;
            }
        }

        // 2. Fallback: Headless Edge / Chromium from ExcelHtmlRenderer print HTML
        if ($browser = $this->findHeadlessBrowserBinary()) {
            return $this->convertViaHeadlessBrowser($browser, $excelAbsolutePath, $outputPdfPath);
        }

        return [
            'ok' => false,
            'engine' => null,
            'message' => 'Tidak ditemukan engine PDF (LibreOffice / Chromium / Edge) di server ini.',
        ];
    }

    private function convertViaLibreOffice(string $binary, string $excelPath, string $outputPdfPath): array
    {
        $tmpDir = storage_path('app/private/tmp/rotpdf_'.Str::random(10));
        @mkdir($tmpDir, 0755, true);

        try {
            $process = new Process([
                $binary,
                '--headless',
                '--norestore',
                '--nolockcheck',
                '--convert-to',
                'pdf',
                '--outdir',
                $tmpDir,
                $excelPath,
            ]);
            $process->setTimeout(180);
            $process->run();

            $expectedName = pathinfo($excelPath, PATHINFO_FILENAME).'.pdf';
            $generated = $tmpDir.DIRECTORY_SEPARATOR.$expectedName;

            if ($process->isSuccessful() && is_file($generated) && filesize($generated) > 500) {
                @rename($generated, $outputPdfPath);

                return ['ok' => true, 'engine' => 'libreoffice', 'message' => 'PDF dibuat via LibreOffice.'];
            }

            Log::warning('LibreOffice PDF conversion failed', ['stderr' => $process->getErrorOutput()]);

            return ['ok' => false, 'engine' => 'libreoffice', 'message' => 'Konversi LibreOffice gagal.'];
        } catch (\Throwable $e) {
            Log::warning('LibreOffice PDF conversion exception: '.$e->getMessage());

            return ['ok' => false, 'engine' => 'libreoffice', 'message' => $e->getMessage()];
        } finally {
            $this->removeDirectory($tmpDir);
        }
    }

    private function convertViaHeadlessBrowser(string $binary, string $excelPath, string $outputPdfPath): array
    {
        $tmpDir = storage_path('app/private/tmp/rotbrowser_'.Str::random(10));
        $profileDir = $tmpDir.DIRECTORY_SEPARATOR.'profile';
        $htmlPath = $tmpDir.DIRECTORY_SEPARATOR.'rotation.html';
        @mkdir($profileDir, 0755, true);

        try {
            $html = $this->htmlRenderer->renderForPdf($excelPath);
            file_put_contents($htmlPath, $html);

            $fileUrl = 'file:///'.str_replace('\\', '/', $htmlPath);
            $process = new Process([
                $binary,
                '--headless=new',
                '--disable-gpu',
                '--no-sandbox',
                '--disable-software-rasterizer',
                '--no-pdf-header-footer',
                '--user-data-dir='.$profileDir,
                '--print-to-pdf='.$outputPdfPath,
                $fileUrl,
            ]);
            $process->setTimeout(180);
            $process->run();

            if (is_file($outputPdfPath) && filesize($outputPdfPath) > 500) {
                return ['ok' => true, 'engine' => 'headless-browser', 'message' => 'PDF dibuat via Headless Browser (Landscape A3).'];
            }

            Log::warning('Headless browser PDF conversion failed', ['stderr' => $process->getErrorOutput()]);

            return ['ok' => false, 'engine' => 'headless-browser', 'message' => 'Konversi PDF via browser headless gagal.'];
        } catch (\Throwable $e) {
            Log::warning('Headless browser PDF conversion exception: '.$e->getMessage());

            return ['ok' => false, 'engine' => 'headless-browser', 'message' => $e->getMessage()];
        } finally {
            $this->removeDirectory($tmpDir);
        }
    }

    private function findLibreOfficeBinary(): ?string
    {
        $candidates = [
            'C:\\Program Files\\LibreOffice\\program\\soffice.exe',
            'C:\\Program Files (x86)\\LibreOffice\\program\\soffice.exe',
            '/usr/bin/soffice',
            '/usr/bin/libreoffice',
            '/usr/local/bin/soffice',
        ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    private function findHeadlessBrowserBinary(): ?string
    {
        $candidates = [
            'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
            'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
            'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
            'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
            '/usr/bin/chromium',
            '/usr/bin/chromium-browser',
            '/usr/bin/google-chrome',
            '/usr/bin/microsoft-edge',
        ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    private function removeDirectory(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($items as $item) {
            if ($item->isDir()) {
                @rmdir($item->getPathname());
            } else {
                @unlink($item->getPathname());
            }
        }
        @rmdir($dir);
    }
}
