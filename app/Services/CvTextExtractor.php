<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use RuntimeException;
use Smalot\PdfParser\Parser as PdfParser;

class CvTextExtractor
{
    /** Extracts plain text from an uploaded PDF or DOCX (CV / LinkedIn "Save to PDF" export). */
    public function extract(UploadedFile $file): string
    {
        $extension = mb_strtolower($file->getClientOriginalExtension());
        $mime = $file->getMimeType();

        if ($extension === 'pdf' || $mime === 'application/pdf') {
            return $this->extractPdf($file);
        }
        if ($extension === 'docx' || str_contains((string) $mime, 'wordprocessingml')) {
            return $this->extractDocx($file);
        }

        throw new RuntimeException('Unsupported file type. Upload a PDF or DOCX CV.');
    }

    public function extractPdf(UploadedFile $file): string
    {
        $parser = new PdfParser;
        $pdf = $parser->parseFile($file->getRealPath());
        $text = $pdf->getText();

        return trim(preg_replace("/\n{3,}/", "\n\n", $text) ?? $text);
    }

    public function extractDocx(UploadedFile $file): string
    {
        $phpWord = \PhpOffice\PhpWord\IOFactory::load($file->getRealPath());
        $lines = [];

        foreach ($phpWord->getSections() as $section) {
            foreach ($section->getElements() as $element) {
                $text = $this->elementText($element);
                if ($text !== '') {
                    $lines[] = $text;
                }
            }
        }

        return trim(implode("\n", $lines));
    }

    private function elementText(object $element): string
    {
        if ($element instanceof \PhpOffice\PhpWord\Element\TextRun) {
            $parts = [];
            foreach ($element->getElements() as $child) {
                $parts[] = $this->elementText($child);
            }

            return trim(implode(' ', array_filter($parts)));
        }
        if ($element instanceof \PhpOffice\PhpWord\Element\Text) {
            return (string) $element->getText();
        }
        if ($element instanceof \PhpOffice\PhpWord\Element\Table) {
            $rows = [];
            foreach ($element->getRows() as $row) {
                $cells = [];
                foreach ($row->getCells() as $cell) {
                    $cellText = [];
                    foreach ($cell->getElements() as $child) {
                        $cellText[] = $this->elementText($child);
                    }
                    $cells[] = trim(implode(' ', array_filter($cellText)));
                }
                $rows[] = implode(' | ', $cells);
            }

            return trim(implode("\n", $rows));
        }

        return '';
    }
}
