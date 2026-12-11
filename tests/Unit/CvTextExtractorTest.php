<?php

namespace Tests\Unit;

use App\Services\CvTextExtractor;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use Tests\TestCase;

class CvTextExtractorTest extends TestCase
{
    public function test_extracts_text_from_docx(): void
    {
        $word = new PhpWord;
        $section = $word->addSection();
        $section->addText('Jane Doe - Laravel Developer');
        $section->addText('Skilled in PHP and Laravel.');

        $path = tempnam(sys_get_temp_dir(), 'cv').'.docx';
        IOFactory::createWriter($word, 'Word2007')->save($path);

        try {
            $file = new UploadedFile($path, 'cv.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', null, true);
            $text = (new CvTextExtractor)->extract($file);
            $this->assertStringContainsString('Jane Doe', $text);
            $this->assertStringContainsString('Laravel', $text);
        } finally {
            @unlink($path);
        }
    }

    public function test_rejects_unsupported_file_type(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'cv').'.txt';
        file_put_contents($path, 'hello');
        try {
            $file = new UploadedFile($path, 'cv.txt', 'text/plain', null, true);
            $this->expectException(\RuntimeException::class);
            (new CvTextExtractor)->extract($file);
        } finally {
            @unlink($path);
        }
    }
}
