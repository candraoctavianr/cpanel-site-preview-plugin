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
.sp-intro { max-width: 70ch; margin-bottom: 20px; }
.sp-find { max-width: 360px; margin-bottom: 16px; }
.sp-table { width: 100%; table-layout: fixed; }
.sp-table td, .sp-table th { vertical-align: middle !important; overflow-wrap: anywhere; }
.sp-table th:last-child, .sp-table td:last-child { width: 120px; text-align: right; }
.sp-note { margin-top: 16px; color: #5f6b76; }
.sp-box { width: min(480px, calc(100vw - 32px)); padding: 24px; border: 0; border-radius: 8px; box-shadow: 0 12px 40px rgb(0 0 0 / .25); }
.sp-box::backdrop { background: rgb(0 0 0 / .45); }
.sp-box h2 { margin: 0 0 4px; font-size: 20px; }
.sp-box label { display: block; margin-top: 16px; }
.sp-box input, .sp-box select { width: 100%; }
.sp-buttons { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 8px; margin-top: 20px; }
.sp-error { margin-top: 16px; color: #a94442; }
.sp-box [hidden], .sp-table [hidden] { display: none !important; }
@media (max-width: 640px) { .sp-table th:nth-child(2), .sp-table td:nth-child(2) { display: none; } }
</style>

<p class="sp-intro">See a website on this server before its domain points here. You get a link that anyone can open, without changing DNS.</p>

<?php if (!$domains): ?>
<div class="alert alert-warning">No domains were found on this account.</div>
<?php else: ?>
<?php if (count($domains) > 8): ?><input type="search" id="spFind" class="form-control sp-find" placeholder="Find a domain" aria-label="Find a domain"><?php endif; ?>
<table class="table table-striped sp-table">
    <thead><tr><th>Domain</th><th>Folder</th><th><span class="sr-only">Preview</span></th></tr></thead>
    <tbody id="spRows">
    <?php foreach ($domains as $d): $short = $home && str_starts_with($d['root'], $home . '/') ? substr($d['root'], strlen($home) + 1) : $d['root']; ?>
        <tr data-name="<?= $e($d['name']) ?>">
            <td><?= $e($d['name']) ?></td>
            <td><?php if ($d['root']): ?><a href="<?= $e($files . rawurlencode($d['root'])) ?>" target="_blank" rel="noopener"><?= $e($short) ?></a><?php endif; ?></td>
            <td><button type="button" class="btn btn-primary btn-sm" data-preview="<?= $e($d['name']) ?>" aria-label="Preview <?= $e($d['name']) ?>">Preview</button></td>
        </tr>
    <?php endforeach; ?>
        <tr id="spNone" hidden><td colspan="3">No domain matches.</td></tr>
    </tbody>
</table>
<p class="sp-note">Previews are served by <a href="https://seakses.com/site-preview" target="_blank" rel="noopener">seakses.com</a><?= $pro ? '' : ' and work for 24 hours' ?>.</p>
<?php endif; ?>

<dialog class="sp-box" id="spBox" aria-labelledby="spTitle">
    <h2 id="spTitle">Preview</h2>
    <div id="spName"></div>
    <form id="spForm" hidden>
        <label for="spLife">Works for</label>
        <select id="spLife" name="lifetime" class="form-control">
            <option value="24h">24 hours</option><option value="7d">7 days</option><option value="30d">30 days</option><option value="never">No end date</option>
        </select>
        <label for="spPass">Password (optional)</label>
        <input id="spPass" name="password" class="form-control" maxlength="200" autocomplete="off">
    </form>
    <p id="spWait" role="status" hidden style="margin-top: 16px">Making the link</p>
    <p id="spError" class="sp-error" role="alert" hidden></p>
    <div id="spDone" hidden>
        <label for="spLink">Link</label>
        <input id="spLink" class="form-control" readonly>
        <p id="spUntil" class="sp-note"></p>
    </div>
    <div class="sp-buttons">
        <button type="button" class="btn btn-default" id="spClose">Close</button>
        <button type="button" class="btn btn-primary" id="spMake" hidden>Make the link</button>
        <button type="button" class="btn btn-default" id="spCopy" hidden>Copy</button>
        <a class="btn btn-primary" id="spOpen" target="_blank" rel="noopener noreferrer" hidden>Open</a>
    </div>
</dialog>

<script>
(() => {
    const PRO = <?= $pro ? 'true' : 'false' ?>, $ = (id) => document.getElementById(id), box = $('spBox');
    let name = '', force = false, turn = 0;
    const show = (on) => ['spForm', 'spWait', 'spError', 'spDone', 'spMake', 'spCopy', 'spOpen'].forEach((id) => { $(id).hidden = !on.includes(id); });
    const fail = (text, again) => {
        $('spError').textContent = text;
        $('spMake').textContent = again ? 'Make it anyway' : 'Try again';
        show(['spError', 'spMake', ...(PRO ? ['spForm'] : [])]);
    };
    const make = async () => {
        const mine = ++turn, data = new FormData(PRO ? $('spForm') : undefined);
        data.set('domain', name);
        if (force) data.set('force', '1');
        show(['spWait']);
        let r;
        try { r = await (await fetch(location.href, { method: 'POST', body: data })).json(); } catch { r = { error: 'No answer from the server. Try again.' }; }
        if (mine !== turn) return;
        if (!Number(r.ok)) { force = !!Number(r.confirm); return fail(r.error || 'The preview could not be made.', force); }
        const end = new Date(r.expires);
        $('spLink').value = r.url;
        $('spOpen').href = r.url;
        $('spUntil').textContent = (end.getFullYear() > 9000 ? 'Works without an end date.' : isNaN(end) ? '' : 'Works until ' + end.toLocaleString([], { dateStyle: 'long', timeStyle: 'short' }) + '.') + (Number(r.locked) ? ' Visitors need the password.' : '');
        $('spCopy').textContent = 'Copy';
        show(['spDone', 'spCopy', 'spOpen']);
    };
    $('spRows')?.addEventListener('click', (ev) => {
        const b = ev.target.closest('[data-preview]');
        if (!b) return;
        name = b.dataset.preview; force = false; turn++;
        $('spName').textContent = name;
        $('spForm').reset();
        $('spMake').textContent = 'Make the link';
        show(PRO ? ['spForm', 'spMake'] : []);
        box.showModal();
        if (!PRO) make();
    });
    $('spForm').addEventListener('submit', (ev) => { ev.preventDefault(); make(); });
    $('spMake').addEventListener('click', make);
    $('spClose').addEventListener('click', () => box.close());
    box.addEventListener('close', () => { turn++; });
    box.addEventListener('click', (ev) => { if (ev.target === box) box.close(); });
    $('spCopy').addEventListener('click', async () => {
        const f = $('spLink');
        f.select();
        try { await navigator.clipboard.writeText(f.value); } catch { document.execCommand('copy'); }
        $('spCopy').textContent = 'Copied';
    });
    $('spFind')?.addEventListener('input', (ev) => {
        const q = ev.target.value.trim().toLowerCase();
        let n = 0;
        for (const r of $('spRows').querySelectorAll('[data-name]')) { r.hidden = !r.dataset.name.includes(q); n += !r.hidden; }
        $('spNone').hidden = n > 0;
    });
})();
</script>
<?php
echo $cpanel->footer();
$cpanel->end();
