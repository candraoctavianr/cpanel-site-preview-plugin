<?php
require_once '/usr/local/cpanel/php/cpanel.php';
$cpanel = new CPANEL();

function sp_uapi(CPANEL $cpanel, string $module, string $func, array $args = []): array
{
    return $cpanel->uapi($module, $func, $args)['cpanelresult']['result'] ?? [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = array_map('strval', array_intersect_key($_POST, array_flip(['domain', 'lifetime', 'password', 'force'])));
    $answer = sp_uapi($cpanel, 'SeaksesSitePreview', 'create', $in)['data'] ?? null;
    header('Content-Type: application/json');
    header('Cache-Control: no-store');
    echo json_encode($answer ?: ['ok' => 0, 'error' => 'The preview could not be made. Ask your hosting provider to look at the cPanel error log.']);
    $cpanel->end();
    exit;
}

$pro = (sp_uapi($cpanel, 'SeaksesSitePreview', 'info')['data']['mode'] ?? '') === 'pro';
$data = sp_uapi($cpanel, 'DomainInfo', 'domains_data', ['format' => 'hash'])['data'] ?? [];
$main = $data['main_domain'] ?? [];
$domains = [];
$add = function (?string $name, ?string $root) use (&$domains) {
    if ($name && !str_starts_with($name, '*.')) $domains[$name] = ['name' => $name, 'root' => (string)$root];
};
$add($main['domain'] ?? null, $main['documentroot'] ?? '');
foreach ($data['addon_domains'] ?? [] as $d) $add($d['domain'] ?? null, $d['documentroot'] ?? '');
foreach ($data['parked_domains'] ?? [] as $d) $add(is_array($d) ? ($d['domain'] ?? null) : $d, $main['documentroot'] ?? '');
foreach ($data['sub_domains'] ?? [] as $d) $add($d['domain'] ?? null, $d['documentroot'] ?? '');
ksort($domains);

$home = $main['homedir'] ?? '';
$files = preg_replace('#/sitepreview/[^/]*$#', '/filemanager/index.html?dir=', strtok($_SERVER['REQUEST_URI'], '?'));
$e = fn(string $s): string => htmlspecialchars($s, ENT_QUOTES);
echo $cpanel->header('Site Preview');
?>
<style>
.sp, .sp-box { --ink: #1d2730; --soft: #5f6b76; --line: #dfe4e8; --blue: #1f6fb8; --tint: #eef5fb; color: var(--ink); }
.sp { max-width: 1040px; }
.sp-top { display: grid; grid-template-columns: minmax(0, 1fr) 260px; gap: 32px; align-items: center; margin-bottom: 28px; padding: 20px 28px; border-radius: 12px; background: var(--tint); }
.sp-top p { margin: 0; max-width: 56ch; font-size: 16px; line-height: 1.55; }
.sp-top small { display: block; margin-top: 10px; font-size: 14px; color: var(--soft); }
.sp-top svg { display: block; width: 100%; height: auto; }
.sp-bar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 12px; }
.sp-bar h2 { margin: 0; font-size: 19px; }
.sp-bar input { width: 280px; max-width: 100%; height: 38px; padding: 0 14px; border: 1px solid var(--line); border-radius: 8px; background: #fff; font-size: 15px; }
.sp-list { margin: 0; padding: 0; list-style: none; border: 1px solid var(--line); border-radius: 12px; background: #fff; overflow: hidden; }
.sp-list li { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 4px 16px; align-items: center; padding: 13px 20px; transition: background-color .15s; }
.sp-list li + li { border-top: 1px solid var(--line); }
.sp-list li:hover { background: #f7fafc; }
.sp-name { font-size: 16px; font-weight: 600; overflow-wrap: anywhere; }
.sp-under { display: block; margin-top: 2px; font-size: 14px; color: var(--soft); overflow-wrap: anywhere; }
.sp-under a { color: inherit; }
.sp-btn { display: inline-flex; align-items: center; justify-content: center; min-height: 36px; padding: 0 16px; border: 1px solid #c5d0d9; border-radius: 8px; background: #fff; color: var(--ink); font-size: 15px; font-weight: 600; line-height: 1.2; text-decoration: none; cursor: pointer; transition: background-color .15s, border-color .15s, color .15s; }
.sp-btn:hover, .sp-btn:focus { border-color: var(--blue); color: var(--blue); text-decoration: none; }
.sp-btn.sp-main { border-color: var(--blue); background: var(--blue); color: #fff; }
.sp-btn.sp-main:hover, .sp-btn.sp-main:focus { background: #185a96; color: #fff; }
.sp-btn:focus-visible, .sp-bar input:focus-visible, .sp-x:focus-visible { outline: 3px solid #9cc6ea; outline-offset: 1px; }
.sp-more { display: block; width: 100%; margin-top: 12px; }
.sp-empty { padding: 28px 20px; text-align: center; color: var(--soft); }
.sp-box { width: min(460px, calc(100vw - 32px)); padding: 0; border: 0; border-radius: 14px; color: var(--ink); box-shadow: 0 24px 64px rgb(15 30 45 / .32); }
.sp-box:focus { outline: 0; }
.sp-box::backdrop { background: rgb(15 25 35 / .5); }
.sp-box header { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; padding: 22px 24px 0; }
.sp-box h2 { margin: 0; font-size: 19px; line-height: 1.35; overflow-wrap: anywhere; }
.sp-x { flex: none; width: 34px; height: 34px; margin: -4px -8px 0 0; padding: 0; border: 0; border-radius: 8px; background: none; color: var(--soft); cursor: pointer; }
.sp-x:hover { background: #eef1f4; color: var(--ink); }
.sp-body { padding: 14px 24px 24px; }
.sp-body label { display: block; margin: 14px 0 6px; font-size: 14px; font-weight: 600; }
.sp-body input, .sp-body select { display: block; width: 100%; height: 42px; padding: 0 12px; border: 1px solid #c5d0d9; border-radius: 8px; background: #fff; font-size: 15px; }
.sp-body p { margin: 0; font-size: 15px; line-height: 1.55; }
.sp-link { display: flex; gap: 8px; }
.sp-link input { flex: 1; min-width: 0; background: #f7fafc; }
.sp-link .sp-btn { min-height: 42px; }
.sp-body .sp-until { margin-top: 10px; font-size: 14px; color: var(--soft); }
.sp-act { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 20px; }
.sp-act .sp-btn { flex: 1 1 140px; min-height: 42px; }
.sp-wait { height: 6px; margin: 14px 0 4px; border-radius: 3px; background: #e4ebf1; overflow: hidden; }
.sp-wait::after { content: ""; display: block; width: 40%; height: 100%; border-radius: 3px; background: var(--blue); }
.sp [hidden], .sp-box [hidden] { display: none !important; }
@media (prefers-reduced-motion: no-preference) {
    .sp-box[open] { animation: sp-in .24s cubic-bezier(.2, .9, .3, 1.15); }
    .sp-box[open]::backdrop { animation: sp-fade .2s; }
    .sp-part { animation: sp-up .22s ease-out; }
    .sp-wait::after { animation: sp-run 1.1s ease-in-out infinite; }
    .sp-draw { stroke-dasharray: 60; animation: sp-line .7s .25s ease-out backwards; }
    .sp-pop { transform-box: fill-box; transform-origin: center; animation: sp-in .4s .75s cubic-bezier(.2, .9, .3, 1.3) backwards; }
}
@keyframes sp-in { from { opacity: 0; transform: scale(.94); } }
@keyframes sp-up { from { opacity: 0; transform: translateY(6px); } }
@keyframes sp-fade { from { opacity: 0; } }
@keyframes sp-line { from { stroke-dashoffset: 60; } }
@keyframes sp-run { from { transform: translateX(-100%); } to { transform: translateX(250%); } }
@media (max-width: 760px) { .sp-top { grid-template-columns: minmax(0, 1fr); padding: 20px; } .sp-top svg { display: none; } .sp-bar input { width: 100%; } .sp-list li { padding: 12px 14px; } }
</style>

<div class="sp">
    <div class="sp-top">
        <div>
            <p>See a website on this server before its domain points here. You get a link that anyone can open. Nothing changes in your DNS.</p>
            <small><?= $pro ? 'You choose how long a link works.' : 'Links work for 24 hours.' ?> Previews are shown through <a href="https://seakses.com/site-preview" target="_blank" rel="noopener">seakses.com</a>.</small>
        </div>
        <svg viewBox="0 0 260 116" fill="none" aria-hidden="true">
            <rect x="1" y="26" width="72" height="64" rx="8" fill="#fff" stroke="#8fa3b5" stroke-width="1.5"/>
            <path d="M1 48h72M1 69h72" stroke="#8fa3b5" stroke-width="1.5"/><circle cx="14" cy="37" r="3" fill="#2e8540"/><circle cx="14" cy="58.5" r="3" fill="#2e8540"/><circle cx="14" cy="80" r="3" fill="#2e8540"/><path d="M26 37h32M26 58.500h32M26 80h32" stroke="#d5dfe8" stroke-width="4" stroke-linecap="round"/>
            <path class="sp-draw" d="M81 58h38m-7-6 7 6-7 6" stroke="#1f6fb8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            <rect x="129" y="8" width="130" height="100" rx="8" fill="#fff" stroke="#8fa3b5" stroke-width="1.5"/><path d="M129 30h130" stroke="#8fa3b5" stroke-width="1.5"/><circle cx="140" cy="19" r="2.5" fill="#c3cfd9"/><circle cx="149" cy="19" r="2.5" fill="#c3cfd9"/><rect x="160" y="13" width="88" height="12" rx="6" fill="#e6f0f9"/><path d="M168 19h56" stroke="#1f6fb8" stroke-width="2.5" stroke-linecap="round"/>
            <rect x="142" y="42" width="50" height="34" rx="4" fill="#dcebf7"/><path d="M204 47h40M204 59h40M204 71h24M142 90h102" stroke="#d5dfe8" stroke-width="5" stroke-linecap="round"/>
            <g class="sp-pop"><circle cx="248" cy="98" r="11" fill="#2e8540" stroke="#eef5fb" stroke-width="3"/><path d="m243.5 98 3.2 3.2 6-6.2" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></g>
        </svg>
    </div>

    <?php if (!$domains): ?>
    <div class="sp-list"><div class="sp-empty">No domains were found on this account.</div></div>
    <?php else: ?>
    <div class="sp-bar">
        <h2><?= count($domains) === 1 ? 'Your domain' : 'Your ' . count($domains) . ' domains' ?></h2>
        <?php if (count($domains) > 6): ?><input type="search" id="spFind" placeholder="Find a domain" aria-label="Find a domain"><?php endif; ?>
    </div>
    <ul class="sp-list" id="spRows">
        <?php foreach ($domains as $d): $short = $home && str_starts_with($d['root'], $home . '/') ? substr($d['root'], strlen($home) + 1) : $d['root']; ?>
        <li data-name="<?= $e($d['name']) ?>">
            <div><span class="sp-name"><?= $e($d['name']) ?></span><span class="sp-under"><?php if ($d['root']): ?>Folder <a href="<?= $e($files . rawurlencode($d['root'])) ?>" target="_blank" rel="noopener"><?= $e($short) ?></a><?php endif; ?></span></div>
            <button type="button" class="sp-btn" data-preview="<?= $e($d['name']) ?>" aria-label="Preview <?= $e($d['name']) ?>">Preview</button>
        </li>
        <?php endforeach; ?>
        <li class="sp-empty" id="spNone" hidden>No domain matches.</li>
    </ul>
    <button type="button" class="sp-btn sp-more" id="spMore" hidden></button>
    <?php endif; ?>
</div>

<dialog class="sp-box" id="spBox" tabindex="-1" autofocus aria-labelledby="spTitle">
    <header><h2 id="spTitle"></h2><button type="button" class="sp-x" id="spClose" aria-label="Close"><svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m3 3 10 10M13 3 3 13"/></svg></button></header>
    <div class="sp-body">
        <form id="spForm" class="sp-part" hidden>
            <label for="spLife">How long the link works</label>
            <select id="spLife" name="lifetime"><option value="24h">24 hours</option><option value="7d">7 days</option><option value="30d">30 days</option><option value="never">No end date</option></select>
            <label for="spPass">Password, if you want one</label>
            <input id="spPass" name="password" maxlength="200" autocomplete="off">
            <div class="sp-act"><button class="sp-btn sp-main">Make the link</button></div>
        </form>
        <div id="spWait" class="sp-part" role="status" hidden><p>Checking the website and making the link</p><div class="sp-wait"></div></div>
        <div id="spFail" class="sp-part" role="alert" hidden><p id="spError"></p><div class="sp-act"><button type="button" class="sp-btn" id="spAgain">Try again</button></div></div>
        <div id="spDone" class="sp-part" hidden>
            <div class="sp-link"><input id="spLink" aria-label="Preview link" readonly><button type="button" class="sp-btn" id="spCopy">Copy</button></div>
            <p class="sp-until" id="spUntil"></p>
            <div class="sp-act"><button type="button" class="sp-btn" id="spNew">New link</button><a class="sp-btn sp-main" id="spOpen" target="_blank" rel="noopener noreferrer">Open preview</a></div>
        </div>
    </div>
</dialog>

<script>
(() => {
    const PRO = <?= $pro ? 'true' : 'false' ?>, FIRST = 12, KEY = 'sitepreview', $ = (id) => document.getElementById(id), box = $('spBox'), rows = [...document.querySelectorAll('#spRows [data-name]')];
    let name = '', force = false, turn = 0, all = false;
    const show = (id) => ['spForm', 'spWait', 'spFail', 'spDone'].forEach((x) => { $(x).hidden = x !== id; });

    // Links this browser made, so nobody has to make them twice.
    const kept = () => { try { return JSON.parse(localStorage.getItem(KEY)) || {}; } catch { return {}; } };
    const live = (n) => { const r = kept()[n]; return r && Date.parse(r.expires) > Date.now() ? r : null; };
    const keep = (n, r) => { try { const k = kept(); for (const x in k) if (!(Date.parse(k[x].expires) > Date.now())) delete k[x]; k[n] = r; localStorage.setItem(KEY, JSON.stringify(k)); } catch {} };
    const mark = () => rows.forEach((r) => { r.querySelector('button').textContent = live(r.dataset.name) ? 'Show link' : 'Preview'; });

    const list = () => {
        const q = ($('spFind')?.value || '').trim().toLowerCase(), hits = rows.filter((r) => r.dataset.name.includes(q)), on = new Set(all || q ? hits : hits.slice(0, FIRST));
        rows.forEach((r) => { r.hidden = !on.has(r); });
        $('spNone').hidden = hits.length > 0;
        $('spMore').hidden = on.size === hits.length;
        $('spMore').textContent = `Show all ${hits.length} domains`;
    };
    const done = (r) => {
        const end = new Date(r.expires);
        $('spLink').value = r.url;
        $('spOpen').href = r.url;
        $('spUntil').textContent = (end.getFullYear() > 9000 ? 'Works without an end date.' : isNaN(end) ? '' : 'Works until ' + end.toLocaleString([], { dateStyle: 'long', timeStyle: 'short' }) + '.') + (Number(r.locked) ? ' Visitors need the password.' : '');
        $('spCopy').textContent = 'Copy';
        show('spDone');
    };
    const make = async () => {
        const mine = ++turn, data = new FormData(PRO ? $('spForm') : undefined);
        data.set('domain', name);
        if (force) data.set('force', '1');
        show('spWait');
        let r;
        try { r = await (await fetch(location.href, { method: 'POST', body: data })).json(); } catch { r = { error: 'The server gave no answer. Try again.' }; }
        if (Number(r.ok) && /^https:\/\//.test(r.url)) { keep(name, r); mark(); }
        if (mine !== turn) return;
        if (Number(r.ok)) return done(r);
        force = !!Number(r.confirm);
        $('spError').textContent = r.error || 'The preview could not be made.';
        $('spAgain').textContent = force ? 'Make it anyway' : 'Try again';
        $('spAgain').hidden = !!Number(r.final);
        show('spFail');
    };
    const begin = () => { force = false; $('spForm').reset(); if (PRO) show('spForm'); else make(); };

    if (rows.length) { list(); mark(); }
    $('spFind')?.addEventListener('input', list);
    $('spMore')?.addEventListener('click', () => { all = true; list(); });
    $('spRows')?.addEventListener('click', (ev) => {
        const b = ev.target.closest('[data-preview]');
        if (!b) return;
        name = b.dataset.preview; turn++;
        $('spTitle').textContent = name;
        const old = live(name);
        if (old) done(old); else begin();
        box.showModal();
    });
    $('spForm').addEventListener('submit', (ev) => { ev.preventDefault(); make(); });
    $('spAgain').addEventListener('click', make);
    $('spNew').addEventListener('click', begin);
    $('spClose').addEventListener('click', () => box.close());
    box.addEventListener('close', () => { if (!box.open) turn++; });
    box.addEventListener('click', (ev) => { if (ev.target === box) box.close(); });
    $('spCopy').addEventListener('click', async () => {
        $('spLink').select();
        try { await navigator.clipboard.writeText($('spLink').value); } catch { document.execCommand('copy'); }
        $('spCopy').textContent = 'Copied';
    });
})();
</script>
<?php
echo $cpanel->footer();
$cpanel->end();
