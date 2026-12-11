<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Services\DocumentExporter;
use Illuminate\Support\Facades\Storage;

class ApplicationDownloadController extends Controller
{
    /** Downloads (generating fresh from current data) a CV or cover letter as DOCX/PDF. */
    public function __invoke(Application $application, string $kind, string $format, DocumentExporter $exporter)
    {
        abort_unless(in_array($kind, ['cv', 'cover'], true), 404);
        abort_unless(in_array($format, ['docx', 'pdf'], true), 404);

        if ($kind === 'cv') {
            $path = $format === 'pdf' ? $exporter->exportCvPdf($application) : $exporter->exportCvDocx($application);
            $application->update(['cv_path' => $path]);
            $name = 'cv-application-'.$application->id.'.'.$format;
        } else {
            abort_if(trim((string) $application->cover_letter) === '', 404, 'No cover letter yet for this application.');
            $path = $format === 'pdf' ? $exporter->exportCoverPdf($application) : $exporter->exportCoverDocx($application);
            $application->update(['cover_letter_path' => $path]);
            $name = 'cover-letter-application-'.$application->id.'.'.$format;
        }

        return Storage::disk('local')->download($path, $name);
    }
}
