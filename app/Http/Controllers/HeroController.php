<?php

namespace App\Http\Controllers;

use App\Models\Hero;

class HeroController extends Controller
{
    /** Library semua hero. */
    public function index()
    {
        $heroes = Hero::orderBy('name')->get()->map(fn (Hero $h) => [
            'id'    => $h->id,
            'name'  => $h->name,
            'role'  => $h->role,
            'lanes' => $h->laneList(),
            'img'   => asset($h->image_url ?: 'img/heroes/' . $h->id . '.png'),
            'url'   => route('heroes.show', $h->id),
        ])->values();

        return view('heroes.index', ['heroes' => $heroes]);
    }

    /** Detail satu hero: statistik dasar + semua skill. */
    public function show(int $id)
    {
        $hero = Hero::with('skills')->findOrFail($id);

        // Kelompokkan skill per bentuk ("Utama", "Bentuk 2", ...) lalu urutkan slotnya.
        $forms = $hero->skills
            ->sortBy(fn ($s) => $s->sortKey())
            ->groupBy(fn ($s) => $s->formName() ?? 'Utama')
            ->sortKeysUsing(fn ($a, $b) => $a === 'Utama' ? -1 : ($b === 'Utama' ? 1 : strnatcmp($a, $b)));

        return view('heroes.show', [
            'hero'  => $hero,
            'forms' => $forms,
            'prev'  => Hero::where('id', '<', $id)->orderByDesc('id')->first(['id', 'name']),
            'next'  => Hero::where('id', '>', $id)->orderBy('id')->first(['id', 'name']),
        ]);
    }
}
