@extends('layouts.mlbb')

@section('title', 'Hero — Ensiklopedia MLBB')

@section('content')
    <div class="tabs" id="tabs">
        <button class="tab on" data-mode="all">All</button>
        <button class="tab" data-mode="lane">Lane</button>
        <button class="tab" data-mode="role">Role</button>
        <input class="search" id="search" type="search" placeholder="Cari hero..." autocomplete="off">
    </div>

    <div id="content"></div>
@endsection

@push('scripts')
<script>
    const HEROES = {{ \Illuminate\Support\Js::from($heroes) }};
    const LANES = ['Roam', 'EXP Lane', 'Mid Lane', 'Gold Lane', 'Jungler'];
    const ROLES = ['Tank', 'Fighter', 'Assassin', 'Mage', 'Marksman', 'Support'];
    let mode = 'all', query = '';
    const box = document.getElementById('content');

    function tile(h) {
        const a = document.createElement('a');
        a.className = 'tile';
        a.href = h.url;

        const thumb = document.createElement('div');
        thumb.className = 'thumb';
        const ph = document.createElement('span');
        ph.className = 'ph';
        ph.textContent = h.name.charAt(0);
        const img = new Image();
        img.loading = 'lazy';
        img.alt = h.name;
        img.src = h.img;
        img.onerror = () => img.remove();   // gambar belum ada -> tampil huruf awal
        thumb.append(ph, img);

        const label = document.createElement('div');
        label.className = 'label';
        label.textContent = h.name;

        a.append(thumb, label);
        return a;
    }

    function section(title, list) {
        const g = document.createElement('div');
        g.className = 'group';
        const head = document.createElement('div');
        head.className = 'group-h';
        head.textContent = title + ' (' + list.length + ')';
        const grid = document.createElement('div');
        grid.className = 'grid';
        list.forEach(h => grid.appendChild(tile(h)));
        g.append(head, grid);
        return g;
    }

    function groups(list) {
        if (mode === 'all') return [['All Heroes', list]];
        const keysOf = mode === 'lane' ? h => h.lanes : h => [h.role];
        const order = mode === 'lane' ? LANES : ROLES;
        const map = {};
        list.forEach(h => keysOf(h).forEach(k => (map[k] = map[k] || []).push(h)));
        const keys = order.filter(k => map[k]).concat(Object.keys(map).filter(k => !order.includes(k)));
        return keys.map(k => [k, map[k]]);
    }

    function render() {
        const list = HEROES.filter(h => h.name.toLowerCase().includes(query));
        box.replaceChildren();
        if (!list.length) {
            const e = document.createElement('div');
            e.className = 'empty';
            e.textContent = 'Hero tidak ditemukan.';
            box.appendChild(e);
            return;
        }
        groups(list).forEach(([title, l]) => box.appendChild(section(title, l)));
    }

    function setMode(m) {
        mode = m;
        document.querySelectorAll('.tab').forEach(t => t.classList.toggle('on', t.dataset.mode === m));
        history.replaceState(null, '', m === 'all' ? location.pathname : '#' + m);
        render();
    }

    document.querySelectorAll('.tab').forEach(t => t.addEventListener('click', () => setMode(t.dataset.mode)));
    document.getElementById('search').addEventListener('input', e => {
        query = e.target.value.trim().toLowerCase();
        render();
    });

    const start = location.hash.replace('#', '');
    setMode(['lane', 'role'].includes(start) ? start : 'all');
</script>
@endpush
