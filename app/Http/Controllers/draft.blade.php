<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>MLBB Draft Advisor</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-body-tertiary">
<div class="container py-4" style="max-width:980px">
  <h1 class="h4">MLBB Draft Advisor</h1>

  <div class="card mb-3"><div class="card-body d-flex flex-wrap gap-2 align-items-center">
    <div class="btn-group" role="group">
      <button class="btn btn-primary" id="first">First pick</button>
      <button class="btn btn-outline-primary" id="second">Second pick</button>
    </div>
    <button class="btn btn-outline-secondary ms-auto" id="undo">Undo</button>
    <button class="btn btn-outline-danger" id="reset">Reset</button>
  </div></div>

  <div class="card mb-3"><div class="card-body">
    <div id="status" class="fw-semibold mb-2"></div>
    <div class="d-flex justify-content-between fw-bold">
      <span class="text-primary">Tim kamu <span id="pm">50</span>%</span>
      <span class="text-danger"><span id="pe">50</span>% Musuh</span>
    </div>
    <div class="progress" style="height:22px"><div id="bar" class="progress-bar" style="width:50%"></div>
      <div id="bar2" class="progress-bar bg-danger" style="width:50%"></div></div>
  </div></div>

  <div class="row g-3 mb-3">
    <div class="col-md-6"><div class="card h-100"><div class="card-header text-primary">Tim kamu</div>
      <ul class="list-group list-group-flush" id="me"></ul></div></div>
    <div class="col-md-6"><div class="card h-100"><div class="card-header text-danger">Tim musuh</div>
      <ul class="list-group list-group-flush" id="en"></ul></div></div>
  </div>

  <div class="card mb-3" id="sugCard"><div class="card-body">
    <div class="fw-semibold">Saran untuk pick kamu</div>
    <div class="small text-secondary mb-2" id="open"></div>
    <div class="list-group" id="sug"></div>
  </div></div>

  <div class="card"><div class="card-body">
    <input id="q" class="form-control mb-2" placeholder="Cari hero…">
    <div class="row row-cols-2 row-cols-sm-3 row-cols-md-5 g-2" id="grid" style="max-height:300px;overflow-y:auto"></div>
  </div></div>
</div>

<script>
const csrf = document.querySelector('meta[name=csrf-token]').content;
const $ = id => document.getElementById(id);
let heroes = [], picks = [], first = true, state = null;

async function load() {
  heroes = await (await fetch('/draft/heroes')).json();
  await refresh();
}

async function refresh() {
  const res = await fetch('/draft/analyze', {
    method: 'POST',
    headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
    body: JSON.stringify({first_pick: first, picks})
  });
  if (!res.ok) { alert('Gagal menghubungi service Python'); picks.pop(); return; }
  state = await res.json();
  render();
}

function slots(names, total, isTurn) {
  let h = '';
  for (let i = 0; i < total; i++) {
    const cur = isTurn && i === names.length;
    h += `<li class="list-group-item ${cur ? 'active' : ''}">${names[i] ?? (cur ? 'Giliran pick…' : '—')}</li>`;
  }
  return h;
}

function render() {
  const s = state;
  $('me').innerHTML = slots(s.me, 5, s.turn === 'ME');
  $('en').innerHTML = slots(s.enemy, 5, s.turn === 'EN');
  $('pm').textContent = s.win_probability.toFixed(1);
  $('pe').textContent = (100 - s.win_probability).toFixed(1);
  $('bar').style.width = s.win_probability + '%';
  $('bar2').style.width = (100 - s.win_probability) + '%';
  $('status').textContent = s.done ? 'Draft selesai. Ini estimasi akhir peluang menang tim kamu.'
    : (s.turn === 'ME' ? `Giliran kamu: pilih ${s.picks_this_turn} hero` : `Giliran musuh: masukkan ${s.picks_this_turn} hero`)
      + ` (pick ${s.pick_number} dari 10)`;

  $('sugCard').style.display = s.turn === 'ME' ? 'block' : 'none';
  $('open').textContent = 'Lane belum terisi: ' + (s.open_lanes.join(', ') || 'semua terisi');
  $('sug').innerHTML = s.suggestions.map(x => `
    <button class="list-group-item list-group-item-action" data-p="${x.hero}">
      <b>${x.hero}</b> <span class="text-secondary small">${x.role} · estimasi menang ${x.score}%</span><br>
      <span class="small text-secondary">
        ${x.fills_lanes.length ? 'Mengisi ' + x.fills_lanes.join('/') + '. ' : ''}
        ${x.strong_against.length ? 'Unggul vs ' + x.strong_against.join(', ') + '. ' : ''}
        ${x.weak_against.length ? 'Rawan vs ' + x.weak_against.join(', ') + '.' : ''}
      </span></button>`).join('');

  const q = $('q').value.toLowerCase();
  $('grid').innerHTML = heroes.filter(h => h.name.toLowerCase().includes(q)).map(h => `
    <div class="col"><button class="btn btn-outline-secondary btn-sm w-100" data-p="${h.name}"
      ${picks.includes(h.name) || s.done ? 'disabled' : ''}>${h.name}<br><small>${h.role}</small></button></div>`).join('');
}

document.addEventListener('click', e => {
  const b = e.target.closest('button'); if (!b) return;
  if (b.dataset.p && picks.length < 10 && !picks.includes(b.dataset.p)) picks.push(b.dataset.p);
  else if (b.id === 'undo') picks.pop();
  else if (b.id === 'reset') picks = [];
  else if (b.id === 'first' || b.id === 'second') {
    first = b.id === 'first'; picks = [];
    $('first').className = 'btn ' + (first ? 'btn-primary' : 'btn-outline-primary');
    $('second').className = 'btn ' + (first ? 'btn-outline-primary' : 'btn-primary');
  } else return;
  refresh();
});
$('q').addEventListener('input', () => state && render());
load();
</script>
</body>
</html>
