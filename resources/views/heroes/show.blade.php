@extends('layouts.mlbb')

@section('title', $hero->name . ' — Ensiklopedia MLBB')

@section('content')
    <div class="crumb">
        <a href="{{ route('heroes.index') }}">Hero</a> / {{ $hero->name }}
    </div>

    <section class="hero-card">
        <div class="portrait">
            <span class="ph">{{ mb_substr($hero->name, 0, 1) }}</span>
            @if ($hero->image_url)
                <img src="{{ asset($hero->image_url) }}" alt="{{ $hero->name }}" onerror="this.remove()">
            @endif
        </div>

        <div>
            <h1 class="hero-name">{{ $hero->name }}</h1>

            <div class="chips">
                <span class="chip role">{{ $hero->role }}</span>
                @foreach ($hero->laneList() as $lane)
                    <span class="chip lane">{{ $lane }}</span>
                @endforeach
            </div>

            @if ($hero->specialtyList())
                <div class="label-sm">Specialty</div>
                <div class="chips">
                    @foreach ($hero->specialtyList() as $sp)
                        <span class="chip">{{ $sp }}</span>
                    @endforeach
                </div>
            @endif

            <div class="stats">
                <div class="stat hp"><b>{{ number_format($hero->hp_base) }}</b><small>HP dasar</small></div>
                <div class="stat mana"><b>{{ $hero->manaText() }}</b><small>Mana dasar</small></div>
                <div class="stat ms"><b>{{ $hero->movement_speed ?? '—' }}</b><small>Movement speed</small></div>
            </div>
        </div>
    </section>

    @forelse ($forms as $formName => $skills)
        <h2 class="sec-h">
            @if ($forms->count() > 1)
                {{ $formName === 'Utama' ? 'Skill — Bentuk Utama' : 'Skill — ' . $formName }}
            @else
                Skill
            @endif
        </h2>

        @foreach ($skills as $skill)
            @php $base = $skill->baseSlot(); @endphp
            <article class="skill">
                <div class="s-icon">
                    <span class="ph">{{ $skill->iconLetter() }}</span>
                    @if ($skill->icon_url)
                        <img src="{{ asset($skill->icon_url) }}" alt="{{ $skill->name }}" onerror="this.remove()">
                    @endif
                </div>
                <div>
                    <div class="s-top">
                        <span class="s-name">{{ $skill->name }}</span>
                        <span class="slot {{ $base === 'Ultimate' ? 'ult' : ($base === 'Passive' ? 'pas' : '') }}">{{ $base }}</span>
                        <div class="meta">
                            @if ($skill->cooldownText())
                                <span class="cd">Cooldown {{ $skill->cooldownText() }}</span>
                            @endif
                            @if ($skill->costText())
                                <span class="mp">{{ $skill->costText() }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="s-desc">{!! nl2br(e($skill->cleanDescription())) !!}</div>
                </div>
            </article>
        @endforeach
    @empty
        <h2 class="sec-h">Skill</h2>
        <div class="notice">Data skill hero ini belum tersedia di database.</div>
    @endforelse

    <nav class="pager">
        @if ($prev)
            <a href="{{ route('heroes.show', $prev->id) }}">← {{ $prev->name }}</a>
        @else
            <span></span>
        @endif
        <a class="mid" href="{{ route('heroes.index') }}">Semua hero</a>
        @if ($next)
            <a href="{{ route('heroes.show', $next->id) }}">{{ $next->name }} →</a>
        @else
            <span></span>
        @endif
    </nav>
@endsection
