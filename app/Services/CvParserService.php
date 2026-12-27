<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Smalot\PdfParser\Parser;
use Throwable;

class CvParserService
{
    public function __construct(
        protected ?Parser $parser = null
    ) {
        $this->parser ??= new Parser();
    }

    /**
     * Extract clean raw text from a PDF stored on a Laravel filesystem disk.
     * Returns an empty string if the file is missing, encrypted, image-only, or unreadable.
     */
    public function extractText(string $relativePath, string $disk = 'public'): string
    {
        if (! Storage::disk($disk)->exists($relativePath)) {
            Log::warning('CvParserService: PDF file not found on disk.', [
                'disk' => $disk,
                'path' => $relativePath,
            ]);

            return '';
        }

        $absolutePath = Storage::disk($disk)->path($relativePath);

        return $this->extractTextFromPath($absolutePath);
    }

    /**
     * Extract clean raw text directly from an absolute PDF file path.
     */
    public function extractTextFromPath(string $absolutePath): string
    {
        if (! is_file($absolutePath) || ! is_readable($absolutePath)) {
            Log::warning('CvParserService: PDF path is not readable.', [
                'path' => $absolutePath,
            ]);

            return '';
        }

        try {
            $pdf = $this->parser->parseFile($absolutePath);
            $rawText = $pdf->getText();

            return $this->cleanText($rawText);
        } catch (Throwable $e) {
            Log::error('CvParserService: Failed to parse PDF CV.', [
                'path' => $absolutePath,
                'error' => $e->getMessage(),
            ]);

            return '';
        }
    }

    /**
     * Normalize extracted PDF text for clean storage and LLM prompting.
     */
    protected function cleanText(string $text): string
    {
        // Strip invalid UTF-8 sequences
        if (! mb_check_encoding($text, 'UTF-8')) {
            $converted = @mb_convert_encoding($text, 'UTF-8', 'UTF-8, ISO-8859-1, Windows-1252');
            $text = is_string($converted) ? $converted : '';
        }

        // Remove control characters except newline and tab
        $text = preg_replace('/[^\P{C}\n\t]+/u', ' ', $text) ?? $text;

        // Normalize line endings and collapse excessive whitespace
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = preg_replace('/[ \t]+/', ' ', $text) ?? $text;
        $text = preg_replace('/\n[ \t]+/', "\n", $text) ?? $text;
        $text = preg_replace('/\n{3,}/', "\n\n", $text) ?? $text;

        $text = trim($text);

        // Keep text within a safe length for LLM token limits
        if (mb_strlen($text) > 20000) {
            $text = mb_substr($text, 0, 20000);
        }

        return $text;
    }
}
