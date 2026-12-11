<?php

namespace App\Services;

use App\Models\Application;
use App\Models\Profile;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class DocumentExporter
{
    /**
     * Builds the tailored CV document data shared by DOCX and PDF export.
     * Layout is intentionally a clean single column (ATS-friendly, no tables/images).
     */
    public function cvData(Application $application): array
    {
        $profile = Profile::singleton();
        $data = (array) ($profile->data ?? []);
        $cv = (array) ($application->cv_json ?? []);

        $skillById = [];
        foreach ((array) ($data['skills'] ?? []) as $skill) {
            $skillById[(string) ($skill['id'] ?? '')] = $skill;
        }
        $skillNames = [];
        foreach ((array) ($cv['skills'] ?? []) as $skillId) {
            $skill = $skillById[(string) $skillId] ?? null;
            $skillNames[] = $skill['name'] ?? (string) $skillId;
        }

        $expById = [];
        foreach ((array) ($data['experience'] ?? []) as $exp) {
            $expById[(string) ($exp['id'] ?? '')] = $exp;
        }
        $experience = [];
        foreach ((array) ($cv['experience'] ?? []) as $exp) {
            $source = $expById[(string) ($exp['id'] ?? '')] ?? [];
            $experience[] = [
                'title' => $source['title'] ?? '',
                'company' => $source['company'] ?? '',
                'start' => $source['start'] ?? '',
                'end' => $source['end'] ?? '',
                'bullets' => array_map(
                    fn ($b) => (string) ($b['text'] ?? ''),
                    (array) ($exp['bullets'] ?? [])
                ),
            ];
        }

        $identity = (array) ($data['identity'] ?? []);

        return [
            'name' => $identity['name'] ?? ($profile->name ?? ''),
            'email' => $identity['email'] ?? '',
            'phone' => $identity['phone'] ?? '',
            'location' => $identity['location'] ?? ($profile->location ?? ''),
            'links' => (array) ($identity['links'] ?? []),
            'headline' => $cv['headline'] ?? '',
            'summary' => $cv['summary'] ?? '',
            'skills' => $skillNames,
            'experience' => $experience,
            'education' => (array) ($data['education'] ?? []),
            'job_title' => $application->job?->title ?? '',
            'company' => $application->job?->company ?? '',
        ];
    }

    public function exportCvDocx(Application $application): string
    {
        $data = $this->cvData($application);
        $word = new \PhpOffice\PhpWord\PhpWord;
        $section = $word->addSection();

        $section->addText($data['name'], ['bold' => true, 'size' => 16]);
        if ($data['headline'] !== '') {
            $section->addText($data['headline'], ['size' => 11]);
        }
        $contact = array_filter([$data['email'], $data['phone'], $data['location']]);
        if ($contact) {
            $section->addText(implode(' | ', $contact), ['size' => 10]);
        }
        foreach ($data['links'] as $link) {
            $section->addText(is_string($link) ? $link : (string) ($link['url'] ?? ''), ['size' => 10]);
        }

        if ($data['summary'] !== '') {
            $section->addText('Summary', ['bold' => true, 'size' => 12], ['spaceBefore' => 240]);
            $section->addText($data['summary'], ['size' => 11]);
        }

        if ($data['skills']) {
            $section->addText('Skills', ['bold' => true, 'size' => 12], ['spaceBefore' => 240]);
            $section->addText(implode(', ', $data['skills']), ['size' => 11]);
        }

        if ($data['experience']) {
            $section->addText('Experience', ['bold' => true, 'size' => 12], ['spaceBefore' => 240]);
            foreach ($data['experience'] as $exp) {
                $heading = trim(implode(' — ', array_filter([$exp['title'], $exp['company']])));
                $dates = trim(implode(' - ', array_filter([$exp['start'], $exp['end']])));
                $section->addText($heading.($dates !== '' ? " ({$dates})" : ''), ['bold' => true, 'size' => 11], ['spaceBefore' => 120]);
                foreach ($exp['bullets'] as $bullet) {
                    $section->addListItem($bullet, 0, ['size' => 11]);
                }
            }
        }

        if ($data['education']) {
            $section->addText('Education', ['bold' => true, 'size' => 12], ['spaceBefore' => 240]);
            foreach ($data['education'] as $edu) {
                $section->addText(trim((string) ($edu['name'] ?? '').' '.(string) ($edu['year'] ?? '')), ['size' => 11]);
            }
        }

        $relative = 'exports/application-'.$application->id.'/cv.docx';
        $path = Storage::disk('local')->path($relative);
        $this->ensureDirectory(dirname($path));
        \PhpOffice\PhpWord\IOFactory::createWriter($word, 'Word2007')->save($path);

        return $relative;
    }

    public function exportCvPdf(Application $application): string
    {
        $relative = 'exports/application-'.$application->id.'/cv.pdf';
        $this->ensureDirectory(Storage::disk('local')->path(dirname($relative)));
        Storage::disk('local')->put($relative, Pdf::loadView('exports.cv', $this->cvData($application))->output());

        return $relative;
    }

    public function exportCoverDocx(Application $application): string
    {
        $word = new \PhpOffice\PhpWord\PhpWord;
        $section = $word->addSection();
        foreach (preg_split("/\n\s*\n/", (string) ($application->cover_letter ?? '')) ?: [] as $paragraph) {
            if (trim($paragraph) !== '') {
                $section->addText(trim($paragraph), ['size' => 11], ['spaceAfter' => 120]);
            }
        }
        $relative = 'exports/application-'.$application->id.'/cover-letter.docx';
        $path = Storage::disk('local')->path($relative);
        $this->ensureDirectory(dirname($path));
        \PhpOffice\PhpWord\IOFactory::createWriter($word, 'Word2007')->save($path);

        return $relative;
    }

    public function exportCoverPdf(Application $application): string
    {
        $relative = 'exports/application-'.$application->id.'/cover-letter.pdf';
        $this->ensureDirectory(Storage::disk('local')->path(dirname($relative)));
        Storage::disk('local')->put($relative, Pdf::loadView('exports.cover-letter', [
            'cover_letter' => (string) ($application->cover_letter ?? ''),
        ])->output());

        return $relative;
    }

    private function ensureDirectory(string $directory): void
    {
        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }
    }
}
