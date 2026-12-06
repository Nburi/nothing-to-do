<?php

namespace App\Livewire\Shell;

use App\Support\ApiReference;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * The REST API reference (/docs/api): a short guide to the first request, a Shortcut example and the
 * list of every endpoint with a copy button. The content lives in App\Support\ApiReference; this page
 * only lays it out. Reached from the settings of the new app.
 */
#[Layout('layouts.shell')]
class ApiDocs extends Component
{
    public function render(): View
    {
        return view('docs.api', [
            'apiBase' => url('/api'),
            'groups' => ApiReference::groups(),
        ])->title('API-Dokumentation · nothing-to-do');
    }
}
