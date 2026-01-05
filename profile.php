<?php
require_once __DIR__ . '/components/connection.php';
require_once __DIR__ . '/components/helpers.php';

// ----- Personal data  -----
$profile = [
    'name'      => $_SESSION['user_name'] ?? 'Bela Rahmatalia',
    'username'  => 'be-sketch',
    'role'      => 'Informatics Student',
    'location'  => 'Bintaran Housing Complex, Bantul, Yogyakarta, Indonesia',
    'email'     => $_SESSION['user_email'] ?? 'belarahmatalia@gmail.com',
    'phone'     => '+62 895-3559-71122',
    'bio'       => "Halo, saya Bela Rahmatalia, mahasiswi semester 3 Program Studi Informatika yang memiliki ketertarikan pada desain yang estetis dan fungsional. Saya tertarik mengeksplorasi bagaimana visual yang rapi dan interaksi yang tepat dapat membentuk pengalaman digital yang bermakna. Di luar perkuliahan, saya gemar menonton film, mengeksplorasi isu dan budaya negara-negara berkembang, berolahraga, serta menekuni fotografi. Minat tersebut membentuk cara pandang saya dalam menciptakan karya digital yang tidak hanya berfungsi dengan baik, tetapi juga menarik, seimbang, dan berorientasi pada pengguna.",
    'likes'     => 5230,
    'followers' => 1149,
    'avatar'    => 'img/avatar.jpg',
    'cover'     => 'image/me.jpg',  

    // playlist 
    'playlist'  => [
        ['title'=>'About Youʼ','artist'=>'The 1975'],
        ['title'=>'Bittersweet','artist'=>'Madison Beer'],
    ],

    // Ars Codicis & languages
    'ars_codicis'    => ['UI/UX','HTML','CSS','JavaScript','PHP','Figma','Photoshop', 'Python', 'SQL'],
    'languages' => ['Bahasa Indonesia'=>100, 'English'=>57, 'Mandarin'=>10, 'Korea'=>15, 'Deutsch'=>49, 'Francais'=>5],
];

function fmt($n){ return number_format((int)$n,0,',','.'); }
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Profil — <?= esc($profile['name']) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
  <style>
    :root{
      --bg:#0f0d0f;
      --card:#111;
      --accent:#d99b6a;
      --muted:#bfb7ae;
      --glass: rgba(105, 0, 0, 0.77);
      --header-height: 84px; 
    }
    html,body { height:100%; margin:0; font-family:Inter,system-ui,-apple-system,"Segoe UI",Roboto,Arial; background:linear-gradient(180deg,#0b0b0b,#121212); color:#fff; }

    body { padding-top: var(--header-height); }

    .wrap { max-width:1100px; margin:20px auto; padding:10px; box-sizing:border-box; height: calc(100vh - var(--header-height) - 40px); }

    .card-screen {
      width:100%; height:100%; background:linear-gradient(180deg, rgba(124, 176, 255, 0.72), rgba(2, 42, 94, 0.84));
      border-radius:14px; padding:16px; box-shadow: 40px 20px 27px rgba(255, 208, 0, 0.91); display:grid;
      grid-template-columns: 320px 1fr 280px; grid-template-rows: auto 1fr; gap:12px; overflow:hidden;
    }
    
    .left {
      grid-column:1; grid-row:1 / span 2; background:var(--card); border-radius:12px; padding:12px; box-shadow: inset 0 1px 0 rgba(255,255,255,0.02);
      display:flex; flex-direction:column; gap:12px;
    }
    .avatar { width:100%; height:260px; border-radius:10px; overflow:hidden; background:#222; display:flex; align-items:center; justify-content:center; }
    .avatar img { width:100%; height:100%; object-fit:cover; display:block; }

    .basic { padding:6px 4px; }
    .name { font-weight:700; color:var(--accent); font-size:1.2rem; margin-bottom:2px; }
    .meta-small { color:var(--muted); font-size:.95rem; }

    .btns { display:flex; gap:8px; margin-top:8px; flex-wrap:wrap; }
    .btn-follow { background:linear-gradient(90deg,var(--accent), #c88653); color:#111; border:none; padding:8px 12px; border-radius:999px; font-weight:700; }

    /* Middle column */
    .hero {
      grid-column:2; grid-row:1; background:linear-gradient(180deg, rgba(217,155,106,0.04), rgba(0,0,0,0.01)); border-radius:12px; padding:14px;
      display:flex; flex-direction:column; justify-content:space-between;
    }
    .hero h2 { margin:0; color:var(--accent); font-size:1.25rem; font-weight:700; }
    .hero p { margin:8px 0 0 0; color:var(--muted); line-height:1.45; }

    .quick-cards { display:flex; gap:10px; margin-top:10px; }
    .mini { flex:1; background:var(--card); padding:8px; border-radius:10px; color:var(--muted); }

    /* Middle bottom */
    .ars_codicis {
      grid-column:2; grid-row:2; background:var(--card); border-radius:12px; padding:12px; overflow:auto;
    }
    .chips { display:flex; gap:8px; flex-wrap:wrap; }
    .chip { background:var(--glass); padding:8px 10px; border-radius:999px; color:var(--muted); font-weight:600; font-size:.88rem; }

    .exp-list { display:grid; grid-template-columns: repeat(3,1fr); gap:10px; margin-top:12px; }
    .exp-item { background:linear-gradient(180deg,#0f0f0f,#131313); padding:10px; border-radius:10px; font-size:.92rem; color:var(--muted); }

    /* Right column */
    .right { grid-column:3; grid-row:1 / span 2; display:flex; flex-direction:column; gap:12px; }
    .widget { background:var(--card); border-radius:12px; padding:12px; }
    .widget h6 { margin:0 0 8px 0; color:var(--accent); }

    .playlist .item { display:flex; gap:10px; align-items:center; padding:8px; border-radius:8px; cursor:pointer; color:var(--muted); }
    .mini-badge { width:44px; height:44px; border-radius:8px; background:linear-gradient(90deg,var(--accent),#c88653); color:#111; display:flex; align-items:center; justify-content:center; font-weight:800; }

    /* small-screen adapt */
    @media (max-width:1100px) {
      .card-screen { grid-template-columns: 1fr; grid-template-rows: auto auto auto auto; height: calc(100vh - var(--header-height) - 40px); }
      .left { grid-column:1; grid-row:1; flex-direction:row; gap:12px; align-items:flex-start; }
      .avatar { width:160px; height:160px; }
      .hero { grid-column:1; grid-row:2; }
      .ars_codicis { grid-column:1; grid-row:3; }
      .right { grid-column:1; grid-row:4; flex-direction:row; overflow:auto; gap:8px; }
      .exp-list { grid-template-columns:1fr; }
    }
  </style>
</head>
<body>
  <?php include __DIR__ . '/components/header.php'; 
  ?>
  <main class="wrap">
    <div class="card-screen" role="region" aria-label="Profile single screen">
      <!-- LEFT: avatar & contact -->
      <div class="left">
        <div class="avatar" aria-hidden="false">
          <img src="<?= esc($profile['avatar']) ?>" alt="<?= esc($profile['name']) ?>" onerror="this.src='image/258.png'">
        </div>

        <div class="basic">
          <div class="name"><?= esc($profile['name']) ?></div>
          <div class="meta-small">@<?= esc($profile['username']) ?></div>
          <div class="meta-small"><?= esc($profile['role']) ?> • <?= esc($profile['location']) ?></div>

          <div class="btns">
            <button id="followBtn" class="btn-follow"><i class='bx bx-heart'></i>&nbsp;Follow</button>
            <button id="msgBtn" class="btn btn-sm btn-outline-light" data-bs-toggle="modal" data-bs-target="#msgModal"><i class='bx bx-chat'></i> Message</button>
          </div>

          <div style="margin-top:12px;">
            <div class="meta-small">Email</div>
            <div style="color:var(--muted)"><?= esc($profile['email']) ?> <button id="copyBtn" style="background:none;border:none;color:var(--muted)"><i class='bx bx-copy'></i></button></div>
          </div>
        </div>
      </div>

      <!-- CENTER TOP: hero -->
      <div class="center">
        <div class="hero">
          <div>
            <h2>Hi, I build cozy yet sharp web experiences</h2>
            <p><?= esc($profile['bio']) ?></p>
          </div>

          <div class="quick-cards">
            <div class="mini">University <div class="small-muted">UNIVERSITAS PGRI YOGYAKARTA</div></div>
            <div class="mini">Contact <div class="small-muted"><?= esc($profile['phone']) ?></div></div>
          </div>
        </div>
      </div>

      <!-- RIGHT: widgets -->
      <div class="right">
        <div class="widget">
          <h6>Followers</h6>
          <div style="font-weight:800;font-size:1.3rem;color:var(--accent)"><?= fmt($profile['followers']) ?></div>
          <div class="small-muted">Community engaged</div>
        </div>

        <div class="widget playlist">
          <h6>Playlist (click to preview)</h6>
          <?php if (!empty($profile['playlist']) && is_array($profile['playlist'])): ?>
            <?php foreach ($profile['playlist'] as $pl): ?>
              <div class="item" tabindex="0" data-title="<?= esc($pl['title']) ?>">
                <div class="mini-badge">▶</div>
                <div>
                  <div style="font-weight:700"><?= esc($pl['title']) ?></div>
                  <div class="small-muted"><?= esc($pl['artist']) ?></div>
                </div>
              </div>
            <?php endforeach; ?>
          <?php else: ?>
            <div class="small-muted">No playlist available.</div>
          <?php endif; ?>
        </div>

        <div class="widget">
          <h6>Languages</h6>
          <?php foreach ($profile['languages'] as $lang => $val): ?>
            <div style="margin-top:6px;">
              <div style="display:flex;justify-content:space-between;color:var(--muted)"><div><?= esc($lang) ?></div><div><?= (int)$val ?>%</div></div>
              <div style="height:8px;background:rgba(153, 1, 51, 0.58);border-radius:999px;margin-top:6px;overflow:hidden">
                <div style="width:<?= (int)$val ?>%;height:100%;background:linear-gradient(90deg,var(--accent),#c88653)"></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- CENTER BOTTOM: ars_codicis + experience -->
      <div class="ars_codicis">
        <div style="display:flex;justify-content:space-between;align-items:center">
          <div style="font-weight:800;color:var(--accent)">Ars Codicis</div>
        </div>

        <div class="chips" style="margin-top:8px">
          <?php foreach ($profile['ars_codicis'] as $sk): ?>
            <div class="chip" tabindex="0"><?= esc($sk) ?></div>
          <?php endforeach; ?>
        </div>
    </div>
  </main>

  <!-- Message Modal (demo) -->
  <div class="modal fade" id="msgModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
      <form class="modal-content" id="msgForm">
        <div class="modal-header">
          <h5 class="modal-title">Kirim pesan</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <textarea name="message" class="form-control" rows="4" placeholder="Tulis pesan..." required></textarea>
          <div class="form-text small text-muted mt-2">Pesan terkirim.</div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary">Kirim</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Toast -->
  <div class="position-fixed bottom-0 end-0 p-3" style="z-index:12000;">
    <div id="toast" class="toast text-bg-dark align-items-center" role="alert" aria-live="polite" aria-atomic="true">
      <div class="d-flex">
        <div id="toastBody" class="toast-body">Message</div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    (function(){
      const followKey = 'follow_<?= esc($profile['username']) ?>';
      const btnFollow = document.getElementById('followBtn');
      const copyBtn = document.getElementById('copyBtn');
      const toast = new bootstrap.Toast(document.getElementById('toast'));
      const toastBody = document.getElementById('toastBody');

      let followed = localStorage.getItem(followKey) === '1';
      function renderFollow(){
        btnFollow.innerHTML = followed ? "<i class='bx bx-user-check'></i> Following" : "<i class='bx bx-heart'></i> Follow";
        btnFollow.style.background = followed ? 'transparent' : 'linear-gradient(90deg,#d99b6a,#c88653)';
        btnFollow.style.color = followed ? '#fff' : '#111';
      }
      btnFollow.addEventListener('click', function(){ followed = !followed; localStorage.setItem(followKey, followed ? '1' : '0'); renderFollow(); showToast(followed ? 'Anda mengikuti <?= esc($profile['name']) ?>' : 'Anda berhenti mengikuti'); });

      copyBtn.addEventListener('click', function(){ navigator.clipboard?.writeText('<?= esc($profile['email']) ?>').then(()=>showToast('Email tersalin'), ()=>showToast('Gagal menyalin')); });

      document.getElementById('msgForm').addEventListener('submit', function(e){ e.preventDefault(); const btn=this.querySelector('button[type="submit"]'); btn.disabled=true; setTimeout(()=>{ btn.disabled=false; bootstrap.Modal.getInstance(document.getElementById('msgModal')).hide(); showToast('Pesan terkirim (demo)'); this.reset(); },700); });

      document.querySelectorAll('.chip').forEach(c => c.addEventListener('click', ()=> showToast(c.textContent + ' — tag')));
      document.querySelectorAll('.playlist .item').forEach(it => it.addEventListener('click', ()=> showToast('Preview: ' + it.dataset.title)));

      function showToast(text){ toastBody.textContent = text; toast.show(); }
      renderFollow();
    })();
  </script>
</body>
</html>