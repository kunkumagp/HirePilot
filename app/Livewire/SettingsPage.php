<?php

namespace App\Livewire;

use App\Models\Profile;
use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Settings')]
class SettingsPage extends Component
{
    public string $provider = 'manual';
    public string $baseUrl = '';
    public string $apiKeyInput = '';
    public bool $hasApiKey = false;
    public string $model = '';
    public string $monthlyCap = '';

    public string $prefRolesText = '';
    public bool $prefRemote = true;
    public string $prefMinSalary = '';
    public string $prefCountriesText = '';

    public ?string $flash = null;

    public function mount(): void
    {
        $this->provider = (string) (Setting::get('ai_provider', 'manual') ?: 'manual');
        $this->baseUrl = (string) (Setting::get('ai_base_url', '') ?? '');
        $this->model = (string) (Setting::get('ai_model', '') ?? '');
        $this->monthlyCap = (string) (Setting::get('ai_monthly_cap', '') ?? '');
        $this->hasApiKey = trim((string) (Setting::get('ai_api_key', '') ?? '')) !== '';

        $prefs = (array) ((Profile::singleton()->data['preferences'] ?? []));
        $this->prefRolesText = implode(', ', (array) ($prefs['roles'] ?? []));
        $this->prefRemote = (bool) ($prefs['remote'] ?? true);
        $this->prefMinSalary = isset($prefs['min_salary']) && $prefs['min_salary'] !== null ? (string) $prefs['min_salary'] : '';
        $this->prefCountriesText = implode(', ', (array) ($prefs['countries_ok'] ?? []));
    }

    public function save(): void
    {
        $this->validate([
            'provider' => 'required|in:manual,openai_compatible',
            'baseUrl' => 'nullable|string|max:500',
            'model' => 'nullable|string|max:255',
            'monthlyCap' => 'nullable|numeric|min:0',
        ], [], [
            'provider' => 'AI provider',
            'baseUrl' => 'base URL',
            'model' => 'model',
            'monthlyCap' => 'monthly call cap',
        ]);

        Setting::set('ai_provider', $this->provider);
        Setting::set('ai_base_url', trim($this->baseUrl) ?: null);
        Setting::set('ai_model', trim($this->model) ?: null);
        Setting::set('ai_monthly_cap', $this->monthlyCap !== '' ? $this->monthlyCap : null);

        if (trim($this->apiKeyInput) !== '') {
            // Stored encrypted; never displayed back or logged.
            Setting::set('ai_api_key', Crypt::encryptString(trim($this->apiKeyInput)));
            $this->hasApiKey = true;
            $this->apiKeyInput = '';
        }

        $profile = Profile::singleton();
        $data = (array) ($profile->data ?? []);
        $data['preferences'] = [
            'roles' => array_values(array_filter(array_map('trim', explode(',', $this->prefRolesText)))),
            'remote' => $this->prefRemote,
            'min_salary' => is_numeric($this->prefMinSalary) ? (float) $this->prefMinSalary : null,
            'countries_ok' => array_values(array_filter(array_map('trim', explode(',', $this->prefCountriesText)))),
        ];
        $profile->update(['data' => $data]);

        $this->flash = 'Settings saved.';
    }

    public function clearApiKey(): void
    {
        Setting::set('ai_api_key', null);
        $this->hasApiKey = false;
        $this->apiKeyInput = '';
        $this->flash = 'API key cleared.';
    }

    public function render()
    {
        return view('livewire.settings-page');
    }
}
