<?php
// app/Http/Controllers/DraftController.php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class DraftController extends Controller
{
    private function api()
    {
        return Http::baseUrl(config('services.draft.url'))->timeout(5)->acceptJson();
    }

    public function index()
    {
        return view('draft');
    }

    public function heroes()
    {
        return Cache::remember('draft.heroes', 3600, fn () => $this->api()->get('/heroes')->json());
    }

    public function analyze(Request $request)
    {
        $data = $request->validate([
            'first_pick' => 'required|boolean',
            'picks'      => 'array|max:10',
            'picks.*'    => 'string|distinct',
        ]);
        $data['picks'] = $data['picks'] ?? [];

        $res = $this->api()->post('/analyze', $data);

        return response()->json($res->json(), $res->status());
    }
}
