<?php

use App\Http\Controllers\ApplicationDownloadController;
use App\Livewire\AiTasksPage;
use App\Livewire\ApplicationDetailPage;
use App\Livewire\ApplicationsPage;
use App\Livewire\JobDetailPage;
use App\Livewire\JobsPage;
use App\Livewire\ProfilePage;
use App\Livewire\SettingsPage;
use App\Livewire\SourcesPage;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/jobs');

Route::get('/profile', ProfilePage::class)->name('profile');
Route::get('/sources', SourcesPage::class)->name('sources');
Route::get('/jobs', JobsPage::class)->name('jobs');
Route::get('/jobs/{job}', JobDetailPage::class)->name('jobs.show');
Route::get('/applications', ApplicationsPage::class)->name('applications');
Route::get('/applications/{application}', ApplicationDetailPage::class)->name('applications.show');
Route::get('/applications/{application}/download/{kind}/{format}', ApplicationDownloadController::class)->name('applications.download');
Route::get('/ai-tasks', AiTasksPage::class)->name('ai-tasks');
Route::get('/settings', SettingsPage::class)->name('settings');
