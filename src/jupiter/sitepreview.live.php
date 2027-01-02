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
echo $cpanel->header('Site Preview', 'sitepreview');
?>
<style>
@font-face { font-family: 'Instrument Sans'; font-weight: 400 700; font-display: swap; src: url(instrument-sans.woff2) format('woff2'); }
.sp, .sp-box { --ink: #17171a; --soft: #53535c; --line: #dadadf; --strong: #8a8a94; --hover: #efeff1; --card: #fff; --brand: #ffc21a; --brand-press: #f2b200; --on-brand: #17171a; --mark: var(--brand); --cat: #0e7c74; --cat-soft: #cfe7e4; --tint: #e8f3f2; --good: #1a7a49; --bad: #b54708; --dim: rgb(23 23 26 / .45); --spring: linear(0, .18 6%, .62 16%, .95 25%, 1.09 33%, 1.1 38%, 1.04 50%, .99 62%, .995 75%, 1); --glide: linear(0, .15 7%, .62 22%, .9 35%, 1.01 48%, 1.02 60%, 1.005 80%, 1); color: var(--ink); font-family: 'Instrument Sans', 'Open Sans', sans-serif; font-size: 15px; line-height: 1.5; }
/* Jupiter itself is light. A panel theme that sets data-theme="dark" on the page gets dark colours here as well. */
[data-theme=dark] :is(.sp, .sp-box) { --ink: #e8eaed; --soft: #aeb3ba; --line: #33333a; --strong: #5c5c66; --hover: #26262a; --card: #1a1a1d; --cat: #6fc3b9; --cat-soft: #1f3f3c; --tint: #182423; --good: #2c8a58; --bad: #c2662a; --dim: rgb(0 0 0 / .6); color-scheme: dark; }
[data-theme=dark] body h1.page-header { color: #e8eaed; }
h1.page-header { font: 600 30px/1.2 'Instrument Sans', 'Open Sans', sans-serif; letter-spacing: -.02em; color: #17171a; border: 0; }
.sp *, .sp-box * { box-sizing: border-box; }
.sp [hidden], .sp-box [hidden] { display: none !important; }
.sp :is(h2, p), .sp-box :is(h2, p) { margin: 0; font-family: inherit; }
.sp a:not(.sp-btn) { color: inherit; text-decoration: underline; text-decoration-color: var(--mark); text-decoration-thickness: 2px; text-underline-offset: 4px; }

.sp-hero { display: grid; grid-template-columns: minmax(0, 1fr) minmax(300px, 400px); gap: 24px 56px; align-items: center; padding: 28px 36px; border-radius: 20px; background: var(--tint); }
.sp-hero h2 { max-width: 30ch; font-size: 26px; font-weight: 600; line-height: 1.25; letter-spacing: -.02em; text-wrap: balance; }
.sp-hero p { max-width: 68ch; margin-top: 8px; font-size: 16px; color: var(--soft); text-wrap: pretty; }
.sp-find { position: relative; display: block; margin: 20px 0 0; font-weight: 400; }
.sp-find svg { position: absolute; left: 16px; top: 50%; width: 18px; height: 18px; margin-top: -9px; color: var(--soft); pointer-events: none; transition: scale .4s var(--spring), color .2s; }
.sp-find:focus-within svg { scale: 1.18; color: var(--cat); }
.sp-find input { width: 100%; height: 50px; padding: 0 16px 0 46px; border: 1px solid var(--strong); border-radius: 12px; background: var(--card); color: var(--ink); font: inherit; font-size: 16px; }
.sp :is(input, button, a):focus-visible, .sp-box :is(input, select, button, a):focus-visible { outline: 2px solid var(--cat); outline-offset: 2px; box-shadow: none; }

.sp-art { display: block; width: 100%; height: auto; font-family: inherit; }
.sp-art .k { fill: var(--card); stroke: var(--strong); stroke-width: 1.25; }
.sp-art .l { fill: none; stroke: var(--line); stroke-width: 1.25; }
.sp-art .w { fill: none; stroke: var(--strong); stroke-width: 1.25; stroke-dasharray: 3 4; }
.sp-art .h { fill: none; stroke: var(--line); stroke-width: 3; stroke-linecap: round; }
.sp-art .m { fill: var(--line); }
.sp-art .c { fill: var(--cat); }
.sp-art .cl { fill: none; stroke: var(--cat); stroke-width: 2.5; stroke-linecap: round; }
.sp-art .on .k { fill: var(--cat-soft); stroke: var(--cat); }
.sp-art .on .m { fill: var(--cat); }
.sp-art .on .h { stroke: var(--card); }
.sp-art text { fill: var(--ink); font-size: 12px; }
.sp-art .s { fill: var(--soft); font-size: 11.5px; }
.sp-art .ct { fill: var(--cat); font-weight: 600; }

.sp-count { margin: 32px 0 14px !important; font-size: 21px; font-weight: 600; letter-spacing: -.015em; }
.sp-list { position: relative; display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 400px), 1fr)); margin: 0; padding: 0; list-style: none; border: 1px solid var(--line); border-radius: 20px; background: var(--card); overflow: hidden; }
.sp-list li { position: relative; display: flex; align-items: center; justify-content: space-between; gap: 16px; min-width: 0; margin: 0 -1px -1px 0; padding: 14px 20px 14px 22px; border: solid var(--line); border-width: 0 1px 1px 0; }
.sp-list li > div { min-width: 0; }
.sp-list .sp-mark { position: absolute; display: block; margin: 0; padding: 0; border: 0; z-index: 0; left: 0; top: 0; border-radius: 14px; background: var(--hover); opacity: 0; pointer-events: none; }
.sp-name { display: block; font-size: 16px; font-weight: 600; overflow-wrap: anywhere; }
.sp-under { display: block; font-size: 14px; color: var(--soft); overflow-wrap: anywhere; }
.sp .sp-under a { text-decoration-color: transparent; transition: text-decoration-color .2s; }
.sp .sp-under a:hover { text-decoration-color: var(--mark); }
.sp-live { color: var(--cat); font-weight: 550; }
.sp-list .sp-none { grid-column: 1 / -1; justify-content: center; padding: 32px 20px; color: var(--soft); }
.sp-btn { display: inline-flex; flex: none; align-items: center; justify-content: center; gap: 8px; min-height: 38px; padding: 0 15px; border: 1px solid var(--line); border-radius: 12px; background: var(--card); color: var(--ink); font: 500 15px/1.2 'Instrument Sans', 'Open Sans', sans-serif; text-decoration: none; white-space: nowrap; cursor: pointer; transition: background-color .2s, border-color .2s, color .2s, scale .4s var(--spring); }
.sp-btn:hover, .sp-btn:focus { border-color: var(--strong); color: var(--ink); text-decoration: none; }
.sp-btn:active { scale: .95; }
.sp-btn.sp-main { border-color: var(--brand); background: var(--brand); color: var(--on-brand); }
.sp-btn.sp-main:hover { border-color: var(--brand-press); background: var(--brand-press); color: var(--on-brand); }
.sp-more { display: flex; margin: 16px auto 0; }

.sp-box { width: min(480px, calc(100vw - 32px)); max-height: calc(100dvh - 32px); padding: 0; border: 0; border-radius: 20px; background: var(--card); box-shadow: 0 1px 2px rgb(23 23 26 / .08), 0 12px 32px rgb(23 23 26 / .16); }
.sp-box:focus { outline: 0; }
.sp-box::backdrop { background: var(--dim); }
.sp-stage { position: relative; background: var(--tint); }
.sp-stage .sp-art { height: 128px; }
@media (max-width: 480px) { .sp-stage .sp-art { width: calc(100% - 40px); } }
.sp-stage :is(.good, .bad, .site) { opacity: 0; }
.sp-box[data-state=done] :is(.good, .site), .sp-box[data-state=fail] .bad { opacity: 1; }
.sp-x { position: absolute; right: 12px; top: 12px; display: grid; place-items: center; width: 36px; height: 36px; padding: 0; border: 0; border-radius: 12px; background: none; color: var(--soft); cursor: pointer; transition: background-color .2s, color .2s; }
.sp-x svg { transition: rotate .5s var(--spring); }
.sp-x:hover { background: var(--card); color: var(--ink); }
.sp-x:hover svg { rotate: 90deg; }
.sp-body { padding: 20px 24px 24px; }
.sp-body h2 { font-size: 21px; font-weight: 600; line-height: 1.3; letter-spacing: -.015em; overflow-wrap: anywhere; }
.sp-swap { overflow: clip; overflow-clip-margin: 6px; }
.sp-body p { margin-top: 6px; color: var(--soft); }
.sp-body label { display: block; margin: 16px 0 6px; font-size: 15px; font-weight: 550; }
.sp-body :is(input, select) { display: block; width: 100%; height: 44px; padding: 0 14px; border: 1px solid var(--strong); border-radius: 12px; background: var(--card); color: var(--ink); font: inherit; }
.sp-link { display: flex; gap: 8px; margin-top: 14px; }
.sp-link input { flex: 1; min-width: 0; }
.sp-link .sp-btn { min-width: 92px; }
.sp-act { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 20px; }
.sp-act .sp-btn { flex: 1 1 140px; min-height: 44px; }

@media (prefers-reduced-motion: no-preference) {
    .sp-hero :is(.pop, .drop, .draw, .up), .sp-stage :is(.pop, .site) { transform-box: fill-box; }
    .sp-hero .up { animation: sp-item .6s var(--d, 0s) var(--spring) backwards; }
    .sp-hero .drop { animation: sp-drop .7s .5s var(--spring) backwards; }
    .sp-hero .draw { stroke-dasharray: 1; animation: sp-draw .5s 1s ease-out backwards; }
    .sp-hero .pop { transform-origin: center; animation: sp-pop .7s 1.45s var(--spring) backwards; }
    .sp-hero .run { animation: sp-run 2.4s .4s linear infinite both; }
    .sp-list li.sp-in { animation: sp-item .55s calc(var(--i, 0) * 28ms) var(--spring) backwards; }
    .sp-mark { transition: translate .4s var(--glide), width .4s var(--glide), height .4s var(--glide), opacity .2s; }
    .sp-box[open] { animation: sp-open .45s var(--spring); }
    .sp-box[open]::backdrop { animation: sp-fade .25s; }
    .sp-box.sp-bye { animation: sp-close .2s cubic-bezier(.5, 0, .9, .5) forwards; }
    .sp-box.sp-bye::backdrop { animation: sp-fade .2s reverse forwards; }
    .sp-swap > :not([hidden]) { animation: sp-item .45s var(--spring) backwards; }
    .sp-box[data-state=wait] .run { animation: sp-send 1.1s cubic-bezier(.5, 0, .3, 1) infinite both; }
    .sp-box[data-state=wait] .on .m { animation: sp-blink .55s ease-in-out infinite alternate; }
    .sp-box[data-state=done] .site { animation: sp-item .5s var(--spring) backwards; }
    .sp-box[data-state=done] .good, .sp-box[data-state=fail] .bad { transform-origin: center; animation: sp-pop .6s .15s var(--spring) backwards; }
    .sp-box[data-state=done] #spLink { animation: sp-type .6s .1s steps(24) backwards; }
    .sp-tick path { stroke-dasharray: 1; animation: sp-draw .3s ease-out; }
}
.sp-art .run { opacity: 0; }
@keyframes sp-item { from { translate: 0 14px; opacity: 0; } 35% { opacity: 1; } }
@keyframes sp-drop { from { transform: translateY(-34px); opacity: 0; } 30% { opacity: 1; } }
@keyframes sp-pop { from { transform: scale(0); } }
@keyframes sp-draw { from { stroke-dashoffset: 1; } to { stroke-dashoffset: 0; } }
@keyframes sp-run { 0% { transform: translateX(0); opacity: 0; } 12%, 85% { opacity: 1; } 100% { transform: translateX(132px); opacity: 0; } }
@keyframes sp-send { 0% { transform: translateX(0); opacity: 0; } 15%, 80% { opacity: 1; } 100% { transform: translateX(118px); opacity: 0; } }
@keyframes sp-blink { from { opacity: .25; } }
@keyframes sp-type { from { clip-path: inset(0 100% 0 0); } to { clip-path: inset(0); } }
@keyframes sp-open { from { translate: var(--ox, 0) var(--oy, 60px); scale: .35; opacity: 0; } 30% { opacity: 1; } }
@keyframes sp-close { 40% { opacity: 1; } to { translate: var(--ox, 0) var(--oy, 60px); scale: .35; opacity: 0; } }
@keyframes sp-fade { from { opacity: 0; } }
@media (max-width: 900px) { .sp-hero { grid-template-columns: minmax(0, 1fr); padding: 22px 20px; } .sp-hero .sp-art { max-width: 340px; margin: 0 auto; } .sp-hero h2 { font-size: 22px; } .sp-list li { padding: 12px 14px 12px 16px; } }
.sp-box .sp-body select { appearance: none; padding-right: 44px; background: var(--card) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='none' stroke='%23858590' stroke-width='1.75' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m3.5 6 4.5 4.5L12.5 6'/%3E%3C/svg%3E") right 16px center / 16px no-repeat; cursor: pointer; text-overflow: ellipsis; }
</style>

<div class="sp">
    <div class="sp-hero">
        <div>
            <h2 class="up">Look at a website before you move its domain</h2>
            <p class="up" style="--d: .06s">You get a link to the website on this server, and anyone can open it. Your DNS stays as it is. <?= $pro ? 'You choose how long a link works.' : 'A link works for 24 hours.' ?> Previews run on <a href="https://seakses.com/site-preview" target="_blank" rel="noopener">seakses.com</a>.</p>
            <?php if (count($domains) > 6): ?><label class="sp-find up" style="--d: .12s"><svg viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true"><circle cx="8" cy="8" r="5.5"/><path d="m12.2 12.2 3.8 3.8"/></svg><input type="search" id="spFind" placeholder="Find a domain" aria-label="Find a domain" autocomplete="off"></label><?php endif; ?>
        </div>
        <svg class="sp-art" viewBox="0 0 360 186" aria-hidden="true">
            <path class="w" d="M142 51h132"/><circle class="c run" cx="142" cy="51" r="4"/>
            <rect class="k" x="14" y="18" width="128" height="66" rx="8"/><path class="l" d="M14 40h128"/><circle class="m" cx="25" cy="29" r="2.5"/><circle class="m" cx="34" cy="29" r="2.5"/><text class="s" x="44" y="33">example.com</text><text class="s" x="28" y="64">Your visitors</text>
            <g class="drop"><rect class="k" x="14" y="108" width="128" height="66" rx="8"/><path class="l" d="M14 130h128"/><circle class="m" cx="25" cy="119" r="2.5"/><circle class="m" cx="34" cy="119" r="2.5"/><text class="s" x="44" y="123">Preview link</text><text class="ct" x="28" y="154">You and your client</text></g>
            <path class="cl draw" pathLength="1" d="M142 141h132"/>
            <g class=""><rect class="k" x="274" y="32" width="62" height="17" rx="4"/><rect class="k" x="274" y="52" width="62" height="17" rx="4"/><circle class="m" cx="284" cy="40.5" r="2.5"/><circle class="m" cx="284" cy="60.5" r="2.5"/><path class="h" d="M294 40.5h28M294 60.5h28"/></g><g class="pop"><g class="on"><rect class="k" x="274" y="122" width="62" height="17" rx="4"/><rect class="k" x="274" y="142" width="62" height="17" rx="4"/><circle class="m" cx="284" cy="130.5" r="2.5"/><circle class="m" cx="284" cy="150.5" r="2.5"/><path class="h" d="M294 130.5h28M294 150.5h28"/></g></g>
            <text class="s" x="305" y="88" text-anchor="middle">Old server</text><text class="s" x="305" y="178" text-anchor="middle">This server</text>
        </svg>
    </div>

    <?php if (!$domains): ?>
    <p class="sp-count">No domains were found on this account</p>
    <?php else: $n = count($domains); ?>
    <h2 class="sp-count" id="spCount" aria-live="polite"><?= $n === 1 ? 'Your domain' : "Your $n domains" ?></h2>
    <ul class="sp-list" id="spRows">
        <?php foreach ($domains as $d): $short = $home && str_starts_with($d['root'], $home . '/') ? substr($d['root'], strlen($home) + 1) : $d['root']; ?>
        <li data-name="<?= $e($d['name']) ?>">
            <div><span class="sp-name"><?= $e($d['name']) ?></span><span class="sp-under"><span class="sp-live" hidden></span><?php if ($d['root']): ?><span class="sp-dir">Folder <a href="<?= $e($files . rawurlencode($d['root'])) ?>" target="_blank" rel="noopener"><?= $e($short) ?></a></span><?php endif; ?></span></div>
            <button type="button" class="sp-btn" data-preview="<?= $e($d['name']) ?>" aria-label="Preview <?= $e($d['name']) ?>">Preview</button>
        </li>
        <?php endforeach; ?>
        <li class="sp-none" id="spNone" hidden>No domain matches.</li>
    </ul>
    <button type="button" class="sp-btn sp-more" id="spMore" hidden></button>
    <?php endif; ?>
</div>

<dialog class="sp-box" id="spBox" tabindex="-1" autofocus aria-labelledby="spTitle">
    <div class="sp-stage">
        <svg class="sp-art" viewBox="0 0 360 128" aria-hidden="true">
            <path class="w" d="M120 64h118"/><circle class="c run" cx="120" cy="64" r="4"/>
            <g class="on"><rect class="k" x="50" y="45" width="62" height="17" rx="4"/><rect class="k" x="50" y="65" width="62" height="17" rx="4"/><circle class="m" cx="60" cy="53.5" r="2.5"/><circle class="m" cx="60" cy="73.5" r="2.5"/><path class="h" d="M70 53.5h28M70 73.5h28"/></g>
            <rect class="k" x="238" y="27" width="96" height="74" rx="8"/><path class="l" d="M238 45h96"/><circle class="m" cx="248" cy="36" r="2.5"/><circle class="m" cx="257" cy="36" r="2.5"/>
            <g class="site"><rect x="248" y="54" width="32" height="37" rx="4" style="fill: var(--cat-soft)"/><path class="h" d="M290 58h34M290 69h34M290 80h20" style="stroke-width: 4"/></g>
            <g class="good"><circle cx="334" cy="99" r="12" style="fill: var(--good)"/><path d="m329 99 3.5 3.5 6.5-7" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></g>
            <g class="bad"><circle cx="179" cy="64" r="13" style="fill: var(--bad)"/><path d="M179 57.5v7.5m0 4.5v.1" fill="none" stroke="#fff" stroke-width="2.25" stroke-linecap="round"/></g>
        </svg>
        <button type="button" class="sp-x" id="spClose" aria-label="Close"><svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true"><path d="m3 3 10 10M13 3 3 13"/></svg></button>
    </div>
    <div class="sp-body">
        <h2 id="spTitle"></h2>
        <div class="sp-swap" id="spSwap">
            <form id="spForm" hidden>
                <label for="spLife">How long the link works</label>
                <select id="spLife" name="lifetime"><option value="24h">24 hours</option><option value="7d">7 days</option><option value="30d">30 days</option><option value="never">No end date</option></select>
                <label for="spPass">Password, if you want one</label>
                <input id="spPass" name="password" maxlength="200" autocomplete="off">
                <div class="sp-act"><button class="sp-btn sp-main">Make preview</button></div>
            </form>
            <p id="spWait" role="status" hidden>Checking the website and making your link</p>
            <div id="spFail" role="alert" hidden><p id="spError"></p><div class="sp-act" id="spRetry"><button type="button" class="sp-btn" id="spAgain">Try again</button></div></div>
            <div id="spDone" hidden>
                <p id="spUntil"></p>
                <div class="sp-link"><input id="spLink" aria-label="Preview link" readonly><button type="button" class="sp-btn" id="spCopy">Copy</button></div>
                <div class="sp-act"><button type="button" class="sp-btn" id="spNew">New link</button><a class="sp-btn sp-main" id="spOpen" target="_blank" rel="noopener noreferrer">Open preview</a></div>
            </div>
        </div>
    </div>
</dialog>

<script>
(() => {
    const PRO = <?= $pro ? 'true' : 'false' ?>, FIRST = innerWidth < 760 ? 12 : 24, KEY = 'sitepreview', $ = (id) => document.getElementById(id), box = $('spBox'), rows = [...document.querySelectorAll('#spRows [data-name]')];
    const calm = matchMedia('(prefers-reduced-motion: reduce)'), spring = getComputedStyle(box).getPropertyValue('--spring');
    let name = '', force = false, turn = 0, all = false, from = null;

    // One part of the popup at a time. The popup grows or shrinks to fit it.
    const show = (id, state) => {
        const swap = $('spSwap'), before = swap.offsetHeight;
        ['spForm', 'spWait', 'spFail', 'spDone'].forEach((x) => { $(x).hidden = x !== id; });
        box.dataset.state = state;
        if (box.open && !calm.matches && before !== swap.offsetHeight) swap.animate([{ height: before + 'px' }, { height: swap.offsetHeight + 'px' }], { duration: 450, easing: spring || 'ease-out' });
    };

    // Links this browser made, so nobody has to make them twice.
    const kept = () => { try { return JSON.parse(localStorage.getItem(KEY)) || {}; } catch { return {}; } };
    const live = (n) => { const r = kept()[n]; return r && Date.parse(r.expires) > Date.now() ? r : null; };
    const keep = (n, r) => { try { const k = kept(); for (const x in k) if (!(Date.parse(k[x].expires) > Date.now())) delete k[x]; k[n] = r; localStorage.setItem(KEY, JSON.stringify(k)); } catch {} };
    const until = (r, style) => { const end = new Date(r.expires); return isNaN(end) ? '' : end.getFullYear() > 9000 ? 'without an end date' : 'until ' + end.toLocaleString([], { dateStyle: style, timeStyle: 'short' }); };
    const mark = () => rows.forEach((r) => {
        const l = live(r.dataset.name), s = r.querySelector('.sp-live'), d = r.querySelector('.sp-dir');
        r.querySelector('button').textContent = l ? 'Show link' : 'Preview';
        r.querySelector('button').setAttribute('aria-label', (l ? 'Show the link of ' : 'Preview ') + r.dataset.name);
        s.hidden = !l; s.textContent = l ? 'Link works ' + until(l, 'medium') : '';
        if (d) d.hidden = !!l;
    });

    const list = () => {
        const q = ($('spFind')?.value || '').trim().toLowerCase(), hits = rows.filter((r) => r.dataset.name.includes(q)), on = new Set(all || q ? hits : hits.slice(0, FIRST));
        let i = 0;
        rows.forEach((r) => {
            const was = !r.hidden && r.dataset.seen;
            r.hidden = !on.has(r);
            r.classList.toggle('sp-in', !r.hidden && !was);
            if (!r.hidden) { r.dataset.seen = 1; if (!was) r.style.setProperty('--i', Math.min(i++, 20)); }
        });
        $('spNone').hidden = hits.length > 0;
        $('spMore').hidden = on.size === hits.length;
        $('spMore').textContent = `Show all ${hits.length} domains`;
        if (rows.length > 1) $('spCount').textContent = q ? `${hits.length} of ${rows.length} domains` : `Your ${rows.length} domains`;
        glide(null);
    };

    // The mark under the pointer slides from row to row.
    const ul = $('spRows'), m = ul && ul.insertBefore(Object.assign(document.createElement('li'), { className: 'sp-mark', ariaHidden: 'true' }), ul.firstChild);
    const glide = (r) => {
        if (!m) return;
        if (!r) { m.style.opacity = 0; return; }
        const first = m.style.opacity !== '1';
        if (first) m.style.transition = 'opacity .2s';
        m.style.translate = `${r.offsetLeft + 6}px ${r.offsetTop + 6}px`; m.style.width = r.offsetWidth - 13 + 'px'; m.style.height = r.offsetHeight - 13 + 'px';
        if (first) { m.offsetWidth; m.style.transition = ''; }
        m.style.opacity = 1;
    };
    ul?.addEventListener('pointerover', (ev) => { if (ev.pointerType === 'mouse') glide(ev.target.closest('[data-name]')); });
    ul?.addEventListener('pointerleave', () => glide(null));

    const done = (r) => {
        $('spLink').value = r.url;
        $('spOpen').href = r.url;
        const u = until(r, 'long');
        $('spUntil').textContent = (u ? `Your link works ${u}.` : 'Your link is ready.') + (Number(r.locked) ? ' Visitors need the password.' : '');
        $('spCopy').textContent = 'Copy';
        show('spDone', 'done');
    };
    const make = async () => {
        const mine = ++turn, data = new FormData(PRO ? $('spForm') : undefined);
        data.set('domain', name);
        if (force) data.set('force', '1');
        show('spWait', 'wait');
        let r;
        try { r = await (await fetch(location.href, { method: 'POST', body: data })).json(); } catch { r = { error: 'The server gave no answer. Try again.' }; }
        const good = Number(r.ok) && /^https:\/\//.test(r.url);
        if (good) { keep(name, r); mark(); }
        if (mine !== turn) return;
        if (good) return done(r);
        force = !!Number(r.confirm);
        $('spError').textContent = r.error || 'The preview could not be made.';
        $('spAgain').textContent = force ? 'Make it anyway' : 'Try again';
        $('spRetry').hidden = !!Number(r.final);
        show('spFail', 'fail');
    };
    const begin = () => { force = false; $('spForm').reset(); if (PRO) show('spForm', 'form'); else make(); };

    // The popup comes out of the button that opened it and goes back in.
    const aim = () => {
        const b = from?.getBoundingClientRect();
        if (!b) return;
        box.style.setProperty('--ox', b.left + b.width / 2 - innerWidth / 2 + 'px');
        box.style.setProperty('--oy', Math.max(-innerHeight, Math.min(innerHeight, b.top + b.height / 2 - innerHeight / 2)) + 'px');
    };
    const shut = () => {
        if (!box.open || box.classList.contains('sp-bye')) return;
        turn++;
        if (calm.matches) return box.close();
        aim();
        box.classList.add('sp-bye');
        setTimeout(() => { box.classList.remove('sp-bye'); box.close(); }, 190);
    };

    if (rows.length) { mark(); list(); }
    $('spFind')?.addEventListener('input', list);
    $('spMore')?.addEventListener('click', () => { all = true; list(); });
    ul?.addEventListener('click', (ev) => {
        const b = ev.target.closest('[data-preview]');
        if (!b || box.open) return;
        from = b; name = b.dataset.preview; turn++;
        $('spTitle').textContent = name;
        const old = live(name);
        if (old) done(old); else begin();
        aim();
        box.showModal();
        box.focus();
    });
    $('spForm').addEventListener('submit', (ev) => { ev.preventDefault(); make(); });
    $('spAgain').addEventListener('click', make);
    $('spNew').addEventListener('click', begin);
    $('spClose').addEventListener('click', shut);
    box.addEventListener('cancel', (ev) => { ev.preventDefault(); shut(); });
    box.addEventListener('click', (ev) => { if (ev.target === box) shut(); });
    $('spCopy').addEventListener('click', async () => {
        $('spLink').select();
        try { await navigator.clipboard.writeText($('spLink').value); } catch { document.execCommand('copy'); }
        $('spCopy').innerHTML = '<svg class="sp-tick" width="15" height="15" viewBox="0 0 16 16" fill="none" style="stroke: var(--good)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path pathLength="1" d="m3 8.5 3.5 3.5L13 4.5"/></svg>Copied';
    });
})();
</script>
<?php
echo $cpanel->footer();
$cpanel->end();
