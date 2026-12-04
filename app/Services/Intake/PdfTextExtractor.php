<?php

namespace App\Services\Intake;

use Smalot\PdfParser\Parser;

/**
 * Extracts plain text from an uploaded PDF.
 * Tries the smalot/pdfparser library first, then the `pdftotext` CLI
 * (poppler-utils) as a fallback. Never throws for a bad file — returns
 * an empty string and lets the caller record the failure.
 */
class PdfTextExtractor
{
    public function extract(string $path): string
    {
        try {
            $parser = new Parser();
            $pdf = $parser->parseFile($path);
            $text = trim($pdf->getText());
            if ($text !== '') {
                return $text;
            }
        } catch (\Throwable) {
            // fall through to the CLI
        }

        $escaped = escapeshellarg($path);
        $output = shell_exec("pdftotext -layout {$escaped} - 2>/dev/null");

        return trim((string) $output);
    }
}
