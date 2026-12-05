<?php

declare(strict_types=1);

namespace App\Support\Pdf;

use Illuminate\Http\Response;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Exports any standalone printable Blade view as an A4 PDF download.
 *
 * Uses headless Chromium/Chrome when available (full UTF-8 Bangla + CSS fidelity). Without a
 * browser (shared hosting), the "auto" driver serves the same page ready to print, so the user's
 * own browser saves it as a PDF with Bangla intact. The "simple" driver forces SimplePdfWriter.
 */
final class PdfExporter
{
    /**
     * @param  array<string, mixed>  $data
     * @param  callable(SimplePdfWriter): void  $fallbackBuilder
     */
    public function downloadFromView(
        string $view,
        array $data,
        string $filename,
        callable $fallbackBuilder,
        bool $landscape = false,
    ): Response {
        $html = view($view, $data + ['isPdfExport' => true])->render();
        $pdfBytes = $this->renderWithBrowser($html, $landscape);

        if ($pdfBytes === null && config('kcam.pdf_driver') !== 'simple') {
            return response(view($view, $data + ['isPdfExport' => false, 'autoPrint' => true])->render(), 200, [
                'Content-Type' => 'text/html; charset=UTF-8',
                'Cache-Control' => 'private, no-store',
            ]);
        }

        if ($pdfBytes === null) {
            $writer = new SimplePdfWriter;
            $fallbackBuilder($writer);
            $pdfBytes = $writer->output();
        }

        $safeName = preg_replace('/[^A-Za-z0-9._-]/', '-', $filename) ?: 'document.pdf';

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$safeName.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function renderWithBrowser(string $html, bool $landscape): ?string
    {
        if (in_array(config('kcam.pdf_driver'), ['simple', 'print'], true)) {
            return null;
        }

        $binary = $this->findBrowserBinary();

        if ($binary === null) {
            return null;
        }

        $tmpDir = sys_get_temp_dir();
        $base = tempnam($tmpDir, 'kcam_pdf_');

        if ($base === false) {
            return null;
        }

        $htmlPath = $base.'.html';
        $pdfPath = $base.'.pdf';
        @unlink($base);

        try {
            if ($landscape && ! str_contains($html, '@page')) {
                $html = str_replace('</head>', '<style>@page { size: A4 landscape; margin: 12mm; }</style></head>', $html);
            }

            file_put_contents($htmlPath, $html);

            $process = new Process([
                $binary,
                '--headless',
                '--disable-gpu',
                '--no-sandbox',
                '--disable-dev-shm-usage',
                '--print-to-pdf='.$pdfPath,
                '--no-pdf-header-footer',
                'file://'.$htmlPath,
            ]);
            $process->setTimeout(15);
            $process->run();

            if ($process->isSuccessful() && is_file($pdfPath)) {
                $bytes = file_get_contents($pdfPath);

                if (is_string($bytes) && str_starts_with($bytes, '%PDF-')) {
                    return $bytes;
                }
            }
        } catch (Throwable) {
            return null;
        } finally {
            @unlink($htmlPath);
            @unlink($pdfPath);
        }

        return null;
    }

    private function findBrowserBinary(): ?string
    {
        foreach (['chromium', 'chromium-browser', 'google-chrome'] as $candidate) {
            $path = trim((string) @shell_exec('command -v '.$candidate.' 2>/dev/null'));

            if ($path !== '' && is_executable($path)) {
                return $path;
            }
        }

        return null;
    }
}
