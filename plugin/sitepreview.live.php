<?php
session_start();
require_once "/usr/local/cpanel/php/cpanel.php";
require_once __DIR__ . "/sitepreview.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['preview'])) {
    $ip = $_POST['ip'] ?? '';
    $domain = $_POST['domain'] ?? '';
    $link = SitePreview::link($ip, $domain);

    $_SESSION['modal'] = [
        'domain' => $domain,
        'url' => $link ?: '',
        'error' => !$link
    ];

    header("Location: " . strtok($_SERVER["REQUEST_URI"], '?'));
    exit;
}

$cpanel = new CPANEL();
echo $cpanel->header("Site Preview");

preg_match('#^(/cpsess[^/]+/frontend/[^/]+/)#', $_SERVER['PHP_SELF'], $matches);
$basePath = $matches[1] ?? '/';

$api = $cpanel->uapi('DomainInfo', 'domains_data', ['format' => 'hash']);
if (!isset($api['cpanelresult']['result']['data'])) {
    echo "<div class='alert alert-danger'>Failed to retrieve domain data from cPanel.</div>";
    echo $cpanel->footer();
    $cpanel->end();
    exit;
}

$data = $api['cpanelresult']['result']['data'];
$domains[] = [
    'ip_address' => $data['main_domain']['ip'],
    'url' => $data['main_domain']['domain'],
    'root' => $data['main_domain']['documentroot'] ?? 'public_html'
];
foreach ($data['parked_domains'] ?? [] as $parked)
    $domains[] = ['ip_address' => $domains[0]['ip_address'], 'url' => $parked, 'root' => 'public_html'];
foreach ($data['addon_domains'] ?? [] as $addon)
    $domains[] = ['ip_address' => $addon['ip'], 'url' => $addon['domain'], 'root' => $addon['documentroot'] ?? ''];
foreach ($data['sub_domains'] ?? [] as $sub)
    $domains[] = ['ip_address' => $sub['ip'], 'url' => $sub['domain'], 'root' => $sub['documentroot'] ?? ''];

foreach ($domains as &$d) {
    $d['display_root'] = basename($d['root']);
    $d['fileman_url'] = $basePath . 'filemanager/index.html?dir=' . urlencode($d['root']);
}
unset($d);

usort($domains, fn($a, $b) => strcmp($a['url'], $b['url']));
?>

<style>
.input-group {
    margin-bottom: 0 !important;
}

.form-inline .form-control {
    vertical-align: middle;
}

.text-center {
  text-align: center !important;
}

.table-fixed {
    width: 100%;
    table-layout: fixed;
}

.table-fixed thead {
    border-top: 1px solid #000000;
}

.table-fixed th,
.table-fixed td {
    vertical-align: middle;
    text-align: left;
    padding: 8px 12px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    font-size: 14px;
}

.table-fixed th:nth-child(1),
.table-fixed td:nth-child(1) {
    width: 20%; /* Domain */
}

.table-fixed th:nth-child(2),
.table-fixed td:nth-child(2) {
    width: 60%; /* Document Root */
}

.table-fixed th:nth-child(3),
.table-fixed td:nth-child(3) {
    width: 20%; /* Action */
    text-align: left;
    padding-left: 12px;
    padding-right: 12px;
}

.table-fixed td:nth-child(3) form {
    display: inline;
}

/* ================== */

.pagination li {
    display: inline;
}
.pagination li a {
    padding: 5px 10px;
    border: 1px solid #ccc;
    text-decoration: none;
    height: 34px;
    line-height: 22px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.pagination li.disabled a {
    color: #aaa;
    pointer-events: none;
}

#searchContainer {
    max-width: 400px;
    gap: 0;
    display: flex;
    align-items: center;
    width: 100%;
}

#search {
    width: 320px;
    border-top-right-radius: 0;
    border-bottom-right-radius: 0;
}

#searchContainer .input-group-btn .btn {
    height: 34px;
    min-width: 40px;
    padding: 0 10px;
    display: flex;
    justify-content: center;
    align-items: center;
    border-top-left-radius: 0;
    border-bottom-left-radius: 0;
}

#searchContainer .form-control {
    height: 34px;
}

#paginationControls {
    display: flex;
    flex-direction: row;
    flex-wrap: nowrap;
    align-items: center;
    gap: 10px;
    margin-left: auto;
    overflow-x: auto;
}

#paginationControls label,
#paginationControls select,
#paginationControls .pagination {
    height: 34px;
    line-height: 34px;
    white-space: nowrap;
    flex-shrink: 0;
    margin: 0;
}

#paginationControls .pagination {
    display: flex;
    align-items: center;
    margin: 0;
    padding: 0;
    list-style: none;
}

.menu-toolbar {
    margin-bottom: 25px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
}

#displayInfo {
    margin-top: 10px;
    margin-bottom: 20px;
    font-size: 13px;
    text-align: right !important;
}

#domainTable {
    display: none;
}

.label.label-warning {
    white-space: normal;
    word-break: break-word;
    max-width: 100%;
    display: inline-block;
}

.modal-backdrop {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
    z-index: 999;
}

.modal-custom {
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    background: #fff;
    padding: 20px;
    border-radius: 6px;
    z-index: 1000;
    max-width: 500px;
    width: 90%;
    box-shadow: 0 0 20px rgba(0,0,0,0.2);
}

.description-text {
    margin-bottom: 20px;
}

/* ========== MOBILE FIX ========== */
@media (max-width: 768px) {
    .table-fixed thead th:nth-child(2),
    .table-fixed tbody td:nth-child(2) {
        display: none !important; /* Hide Document Root */
    }

    .table-fixed td:first-child,
    .table-fixed th:first-child {
        width: 60%;
        max-width: 60%;
    }

    .table-fixed td:nth-child(3),
    .table-fixed th:nth-child(3) {
        width: 40%;
        max-width: 40%;
        display: table-cell !important;
    }

    .table-fixed td:nth-child(3) form {
        display: inline-flex;
        justify-content: flex-start;
        align-items: center;
    }

    .table-fixed td:nth-child(3) .label {
        display: inline-block;
        text-align: left;
    }

    .table-fixed .btn {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 100%;
    }

    #paginationControls {
        flex-direction: row;
        justify-content: flex-start;
        align-items: center;
        margin-top: 20px;
    }

    .menu-toolbar {
        flex-direction: column;
        align-items: stretch;
    }

    #searchContainer {
        width: 100%;
        max-width: 100%;
        padding-right: 36px;
        box-sizing: border-box;
    }

    #search {
        flex: 1;
        width: 100%;
        min-width: 0;
    }

    #searchContainer .input-group-btn {
        flex-shrink: 0;
    }

    .btn {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 100%;
    }

    #displayInfo {
        text-align: right !important;
        margin-bottom: 20px;
    }
}

@media (max-width: 480px) {
    #paginationControls {
        flex-wrap: wrap;
        gap: 6px;
    }

    #paginationControls .pagination {
        margin-top: 4px;
    }
}
</style>

<?php if (isset($_SESSION['modal'])): ?>
<?php $modal = $_SESSION['modal']; unset($_SESSION['modal']); ?>
<div class="modal-backdrop" onclick="closeModal()"></div>
<div class="modal-custom" id="previewModal">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <h4 style="margin: 0;"><?= $modal['error'] ? 'Error' : 'Preview Link Generated' ?></h4>
        <button onclick="closeModal()" style="border: none; background: none; font-size: 20px;">&times;</button>
    </div>
    <p style="margin-top: 10px;"><strong><?= htmlspecialchars($modal['domain']) ?></strong></p>
    <?php if ($modal['error']): ?>
        <div style="color: #a94442;">Failed to generate preview link. Please try again.</div>
    <?php else: ?>
        <input type="text" id="previewUrl" class="form-control" value="<?= htmlspecialchars($modal['url']) ?>" readonly style="margin-bottom: 10px;">
        <div class="text-right">
            <button class="btn btn-primary" style="margin-right: 8px;" onclick="window.open(document.getElementById('previewUrl').value, '_blank')">Open in New Tab</button>
            <button class="btn btn-secondary" onclick="copyAndClose()">Copy and Close</button>
        </div>
    <?php endif; ?>
</div>
<script>
function copyAndClose() {
    const input = document.getElementById('previewUrl');
    input.select(); input.setSelectionRange(0, 99999);
    document.execCommand("copy");
    closeModal();
}
function closeModal() {
    document.getElementById('previewModal')?.remove();
    document.querySelector('.modal-backdrop')?.remove();
}
</script>
<?php endif; ?>

<p class="description-text">
    This tool lets you generate and preview temporary links for your domains before DNS changes take effect. It’s a handy way to check website updates, migrations, or DNS configurations without affecting live traffic or waiting for DNS propagation.
</p>

<div class="row">
    <div class="col-md-12">
        <div class="form-inline menu-toolbar">
            <div id="searchContainer" class="input-group">
                <input type="text" id="search" class="form-control input-sm" placeholder="Search" oninput="toggleSearchIcon()">
                <span class="input-group-btn">
                    <button class="btn btn-default btn-sm" id="searchBtn" type="button">
                        <span id="searchIcon" class="glyphicon glyphicon-search"></span>
                    </button>
                </span>
            </div>

            <div id="paginationControls">
                <label for="pageSize" style="margin: 0;">Page Size</label>
                <select id="pageSize" class="form-control input-sm" style="width: auto;">
                    <option value="10" selected>10</option>
                    <option value="20">20</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
                <ul class="pagination" id="pagination" style="margin: 0;"></ul>
            </div>
        </div>

        <div id="displayInfo" class="text-right text-muted"></div>
    </div>
</div>

<table class="table table-striped table-fixed">
    <thead>
      <tr>
        <th>Domain</th>
        <th>Document Root</th>
        <th>Action</th>
      </tr>
    </thead>
    <tbody id="domainTable"></tbody>
    <div id="loadingMessage" class="text-center text-muted" style="margin-top: 15px;">Loading domain data...</div>
</table>

<script>
const allDomains = <?= json_encode($domains) ?>;
let filtered = [...allDomains];
let currentPage = 1;
let pageSize = 10;

const searchInput = document.getElementById('search');
const pageSizeSelect = document.getElementById('pageSize');
const table = document.getElementById('domainTable');
const pagination = document.getElementById('pagination');
const searchIcon = document.getElementById('searchIcon');

// Truncate long text based on pixel width
function truncate(str, maxPx = 180) {
    const el = document.createElement('span');
    el.style.visibility = 'hidden';
    el.style.position = 'absolute';
    el.style.whiteSpace = 'nowrap';
    el.style.font = '14px Arial'; // match table font
    document.body.appendChild(el);

    for (let i = 1; i <= str.length; i++) {
        el.innerText = str.slice(0, i);
        if (el.offsetWidth >= maxPx) {
            document.body.removeChild(el);
            return str.slice(0, i - 1) + '...';
        }
    }

    document.body.removeChild(el);
    return str;
}

// Render main domain table
function renderTable() {
    table.innerHTML = '';
    const start = (currentPage - 1) * pageSize;
    const end = start + pageSize;
    const pageData = filtered.slice(start, end);

    if (pageData.length === 0) {
        table.innerHTML = `<tr><td colspan="3" class="text-center text-muted">No matching domains found.</td></tr>`;
    } else {
        pageData.forEach(d => {
            const isWildcard = d.url.startsWith("*.");
            table.innerHTML += `
                <tr>
                    <td>${
                        isWildcard 
                            ? truncate(d.url) 
                            : `<a href="https://${d.url}" target="_blank" title="Click to display the &quot;${d.url}&quot; website.">
                                 <i class="fas fa-external-link-alt" style="margin-right: 5px;"></i>${truncate(d.url)}
                               </a>`
                    }</td>
                    <td>${d.display_root
                        ? `<a href="${d.fileman_url}" target="_blank" title="${d.root}">
                            <i class="fas fa-home fa-lg" style="margin-right: 5px;"></i>/${truncate(d.display_root)}
                           </a>`
                        : '-'}</td>
                    <td>
                        ${isWildcard
                            ? `<button type="button" class="btn btn-outline-primary btn-sm" title="Wildcard domains are not supported" disabled>
                                    <i class="fas fa-info-circle" style="margin-right: 5px;"></i>Preview
                               </button>`
                            : `<form method="POST" style="display:inline;" onsubmit="return handlePreviewSubmit(this)">
                                <input type="hidden" name="preview" value="1">
                                <input type="hidden" name="ip" value="${d.ip_address}">
                                <input type="hidden" name="domain" value="${d.url}">
                                <button type="submit" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-solid fa-link" style="margin-right: 5px;"></i>Preview
                                </button>
                            </form>`
                        }
                    </td>
                </tr>
            `;
        });
    }

    renderPagination();

    const info = document.getElementById('displayInfo');
    if (pageData.length > 0) {
        const startDisplay = start + 1;
        const endDisplay = Math.min(end, filtered.length);
        info.textContent = `Displaying ${startDisplay} through ${endDisplay} out of ${filtered.length} domains`;
    } else {
        info.textContent = '';
    }

    document.getElementById('loadingMessage').style.display = 'none';
    table.style.display = 'table-row-group'; // restore table display
}

// Render pagination controls
function renderPagination() {
    pagination.innerHTML = '';
    const total = filtered.length;
    const totalPages = Math.ceil(total / pageSize);

    const sizeOptions = [10, 20, 50, 100];
    let visibleOptions = [];

    for (let i = 0; i < sizeOptions.length; i++) {
        const size = sizeOptions[i];
        visibleOptions.push(size);
        if (total <= size) break;
    }

    const showPageSize = total > 10;
    pageSizeSelect.innerHTML = '';

    if (showPageSize && visibleOptions.length > 0) {
        visibleOptions.forEach(size => {
            const option = document.createElement('option');
            option.value = size;
            option.text = size;
            if (size === pageSize) option.selected = true;
            pageSizeSelect.appendChild(option);
        });

        if (!visibleOptions.includes(pageSize)) {
            pageSize = visibleOptions[0];
            pageSizeSelect.value = pageSize;
            currentPage = 1;
        }
    }

    pageSizeSelect.parentElement.style.display = showPageSize ? 'flex' : 'none';
    pagination.style.display = (totalPages <= 1) ? 'none' : 'flex';

    if (totalPages > 1) {
        const add = (label, page, disabled = false) => {
            const li = document.createElement('li');
            li.className = disabled ? 'disabled' : '';
            const a = document.createElement('a');
            a.href = '#';
            a.innerText = label;
            if (!disabled) {
                a.onclick = e => {
                    e.preventDefault();
                    currentPage = page;
                    renderTable();
                };
            }
            li.appendChild(a);
            pagination.appendChild(li);
        };

        add('<<', 1, currentPage === 1);
        add('<', currentPage - 1, currentPage === 1);
        add('>', currentPage + 1, currentPage === totalPages);
        add('>>', totalPages, currentPage === totalPages);
    }
}

// Handle preview form submission
function handlePreviewSubmit(form) {
    const btn = form.querySelector('button');
    btn.innerText = 'Loading...';
    btn.disabled = true;

    const state = {
        search: searchInput.value,
        pageSize: pageSizeSelect.value,
        currentPage: currentPage
    };
    sessionStorage.setItem('domainState', JSON.stringify(state));
    return true;
}

// Toggle search icon behavior
function toggleSearchIcon() {
    const hasValue = searchInput.value.trim().length > 0;
    searchIcon.className = hasValue ? 'glyphicon glyphicon-remove' : 'glyphicon glyphicon-search';
    searchBtn.onclick = hasValue
        ? () => {
            searchInput.value = '';
            searchInput.dispatchEvent(new Event('input'));
            toggleSearchIcon();
        }
        : null;
}

// Handle search input
searchInput.addEventListener('input', () => {
    const keyword = searchInput.value.toLowerCase();
    filtered = allDomains.filter(d => d.url.toLowerCase().includes(keyword));
    currentPage = 1;
    renderTable();
});

// Handle page size change
pageSizeSelect.addEventListener('change', () => {
    pageSize = parseInt(pageSizeSelect.value);
    currentPage = 1;
    renderTable();
});

// Restore session state
const savedState = sessionStorage.getItem('domainState');
if (savedState) {
    const state = JSON.parse(savedState);
    if (state.search) {
        searchInput.value = state.search;
        filtered = allDomains.filter(d => d.url.toLowerCase().includes(state.search.toLowerCase()));
    }
    if (state.pageSize) {
        pageSize = parseInt(state.pageSize);
        pageSizeSelect.value = state.pageSize;
    }
    if (state.currentPage) {
        currentPage = parseInt(state.currentPage);
    }
    sessionStorage.removeItem('domainState');
}

// Initial render + auto focus on search
window.addEventListener('DOMContentLoaded', () => {
    renderTable();  
    searchInput.focus(); 
});
</script>

<?php
echo $cpanel->footer();
$cpanel->end();
?>
