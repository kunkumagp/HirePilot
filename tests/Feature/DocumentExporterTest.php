<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Job;
use App\Models\Profile;
use App\Services\DocumentExporter;
use Database\Factories\ProfileFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentExporterTest extends TestCase
{
    use RefreshDatabase;

    public function test_exports_cv_and_cover_letter_as_docx_and_pdf(): void
    {
        Profile::create(['name' => 'Test Candidate', 'data' => ProfileFactory::sampleData()]);
        $job = Job::factory()->create();
        $application = Application::create([
            'job_id' => $job->id,
            'status' => 'saved',
            'cv_json' => [
                'headline' => 'Senior Laravel Developer',
                'summary' => 'Laravel developer.',
                'skills' => ['s1', 's2'],
                'experience' => [['id' => 'e1', 'bullets' => [
                    ['source_id' => 'e1b1', 'text' => 'Built a Laravel platform serving 50000 monthly users.'],
                ]]],
                'keywords_used' => ['Laravel'],
                'omitted_job_requirements' => [],
            ],
            'cover_letter' => "Dear team,\n\nI am applying for this role.",
        ]);

        $exporter = app(DocumentExporter::class);

        foreach ([$exporter->exportCvDocx($application), $exporter->exportCvPdf($application), $exporter->exportCoverDocx($application), $exporter->exportCoverPdf($application)] as $path) {
            $this->assertTrue(Storage::disk('local')->exists($path), $path);
            $this->assertGreaterThan(100, Storage::disk('local')->size($path), $path);
        }

        $this->get(route('applications.download', [$application, 'cv', 'pdf']))->assertOk();
        $this->get(route('applications.download', [$application, 'cover', 'docx']))->assertOk();
    }
}
