<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../config/meta-catalog.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: ../../login.php');
    exit;
}

$conn = getDB();
$admin_name = $_SESSION['admin_name'] ?? 'Admin';
$site_url = rtrim(SITE_URL, '/');
// Force https display for Meta
if (strpos($site_url, 'http://') === 0) {
    $site_url_https = 'https://' . substr($site_url, 7);
} else {
    $site_url_https = $site_url;
}

$message = '';
$message_type = '';

$token = meta_catalog_ensure_token($conn);

// Regenerate token
if (isset($_POST['regen_token'])) {
    $token = bin2hex(random_bytes(16));
    $conn->query("UPDATE settings SET meta_catalog_feed_token = '" . $conn->real_escape_string($token) . "' WHERE id = 1");
    $message = 'Feed token regenerated. Update the URL in Meta Commerce Manager.';
    $message_type = 'success';
}

// Clear cache
if (isset($_POST['clear_cache'])) {
    $dir = dirname(__DIR__, 3) . '/data/feeds';
    if (is_dir($dir)) {
        foreach (glob($dir . '/meta-catalog.*') as $f) {
            @unlink($f);
        }
    }
    $message = 'Catalog cache cleared. Next pull will rebuild fresh data.';
    $message_type = 'success';
}

$feed_url = $site_url_https . '/api/meta-catalog-feed.php?token=' . rawurlencode($token);
$feed_url_oos = $feed_url . '&include_oos=1';
$health_url = $feed_url . '&health=1&refresh=1';

// Live preview stats (lightweight)
$built = meta_catalog_build_rows($conn, ['include_out_of_stock' => false]);
$stats = $built['stats'];
$preview = array_slice($built['rows'], 0, 8);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Meta Catalog Sync - TechPinik Admin</title>
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #00b4d8 0%, #0077b6 25%, #6a4c93 50%, #9d4edd 75%, #00b4d8 100%);
            background-attachment: fixed; background-size: 200% 200%;
            animation: bodyGradientShift 15s ease infinite;
        }
        @keyframes bodyGradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        .main-content {
            margin-top: 70px; margin-left: 260px; padding: 25px;
            transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .main-content.collapsed { margin-left: 70px; }
        .page-card {
            background: rgba(255,255,255,0.12); backdrop-filter: blur(16px);
            border: 1px solid rgba(255,255,255,0.18); border-radius: 20px;
            padding: 28px; color: #fff; margin-bottom: 20px;
        }
        .page-card h1 { font-size: 24px; margin-bottom: 6px; }
        .page-card .sub { opacity: 0.85; font-size: 14px; margin-bottom: 22px; }
        .stats {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 12px; margin-bottom: 22px;
        }
        .stat {
            background: rgba(0,0,0,0.18); border-radius: 14px; padding: 16px;
            border: 1px solid rgba(255,255,255,0.08);
        }
        .stat .n { font-size: 26px; font-weight: 800; color: #ffd166; }
        .stat .l { font-size: 12px; opacity: 0.8; margin-top: 4px; }
        .label { font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; opacity: .75; margin-bottom: 8px; }
        .feed-box {
            background: rgba(0,0,0,0.28); border-radius: 12px; padding: 14px 16px;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 13px; word-break: break-all; margin-bottom: 10px;
            border: 1px solid rgba(255,255,255,0.1);
        }
        .actions { display: flex; flex-wrap: wrap; gap: 10px; margin: 14px 0 8px; }
        .btn {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 10px 16px; border-radius: 10px; border: none; cursor: pointer;
            font-weight: 600; font-size: 13px; text-decoration: none; color: #1a1a2e;
            background: #ffd166;
        }
        .btn.secondary { background: rgba(255,255,255,0.15); color: #fff; }
        .btn.danger { background: #ff6b6b; color: #fff; }
        .steps { list-style: none; counter-reset: step; }
        .steps li {
            counter-increment: step; position: relative;
            padding: 12px 12px 12px 48px; margin-bottom: 10px;
            background: rgba(0,0,0,0.15); border-radius: 12px; font-size: 14px; line-height: 1.5;
        }
        .steps li:before {
            content: counter(step); position: absolute; left: 12px; top: 12px;
            width: 26px; height: 26px; border-radius: 50%; background: #ffd166; color: #1a1a2e;
            display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 12px;
        }
        .tips { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; }
        .tip {
            background: rgba(0,0,0,0.18); border-radius: 12px; padding: 14px;
            border-left: 3px solid #ffd166; font-size: 13px; line-height: 1.45;
        }
        .tip strong { display: block; margin-bottom: 4px; color: #ffd166; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th, td { padding: 10px 8px; text-align: left; border-bottom: 1px solid rgba(255,255,255,0.08); }
        th { opacity: 0.7; font-weight: 600; font-size: 11px; text-transform: uppercase; }
        .thumb { width: 40px; height: 40px; object-fit: cover; border-radius: 8px; background: #fff; }
        .badge {
            display: inline-block; padding: 2px 8px; border-radius: 999px;
            font-size: 11px; font-weight: 600; background: rgba(255,209,102,0.2); color: #ffd166;
        }
        .alert {
            padding: 14px 18px; border-radius: 12px; margin-bottom: 16px;
            display: flex; justify-content: space-between; align-items: center;
        }
        .alert-success { background: rgba(40,167,69,0.25); color: #88ff9e; }
        .grid-2 { display: grid; grid-template-columns: 1.2fr 1fr; gap: 20px; }
        @media (max-width: 980px) {
            .main-content { margin-left: 0; padding: 16px; }
            .grid-2 { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<?php include __DIR__ . '/../../includes/sidebar.php'; ?>
<?php include __DIR__ . '/../../includes/topbar.php'; ?>

<div class="main-content" id="adminMainContent">
    <?php if ($message): ?>
    <div class="alert alert-<?php echo $message_type; ?>">
        <span><?php echo htmlspecialchars($message); ?></span>
        <button onclick="this.parentElement.remove()" style="background:none;border:none;color:inherit;font-size:18px;cursor:pointer">&times;</button>
    </div>
    <?php endif; ?>

    <div class="page-card">
        <h1><i class="fab fa-meta"></i> Meta Catalog Sync</h1>
        <p class="sub">Auto-updating product feed for Advantage+ catalog ads. Catalog <code>id</code> = Pixel <code>content_ids</code> for cheaper, more accurate ads.</p>

        <div class="stats">
            <div class="stat"><div class="n"><?php echo (int)$stats['in_feed']; ?></div><div class="l">In feed (in stock)</div></div>
            <div class="stat"><div class="n"><?php echo (int)$stats['in_stock']; ?></div><div class="l">In stock products</div></div>
            <div class="stat"><div class="n"><?php echo (int)$stats['out_of_stock']; ?></div><div class="l">Out of stock (excluded)</div></div>
            <div class="stat"><div class="n"><?php echo (int)$stats['skipped_no_image']; ?></div><div class="l">Skipped (no image)</div></div>
        </div>

        <div class="label">Scheduled feed URL (paste into Commerce Manager)</div>
        <div class="feed-box" id="feedUrl"><?php echo htmlspecialchars($feed_url); ?></div>

        <div class="actions">
            <button type="button" class="btn" onclick="copyFeed()"><i class="fas fa-copy"></i> Copy feed URL</button>
            <a class="btn secondary" href="<?php echo htmlspecialchars($feed_url); ?>&refresh=1" target="_blank"><i class="fas fa-external-link-alt"></i> Open / preview CSV</a>
            <a class="btn secondary" href="<?php echo htmlspecialchars($health_url); ?>" target="_blank"><i class="fas fa-heartbeat"></i> Health JSON</a>
            <form method="post" style="display:inline" onsubmit="return confirm('Clear cached feed files?');">
                <button type="submit" name="clear_cache" value="1" class="btn secondary"><i class="fas fa-sync"></i> Refresh cache</button>
            </form>
            <form method="post" style="display:inline" onsubmit="return confirm('Regenerate token? You must update Meta Commerce Manager with the new URL.');">
                <button type="submit" name="regen_token" value="1" class="btn danger"><i class="fas fa-key"></i> Regenerate token</button>
            </form>
        </div>
        <p style="font-size:12px;opacity:.75;margin-top:8px">
            Optional (include out-of-stock as unavailable): <span style="word-break:break-all"><?php echo htmlspecialchars($feed_url_oos); ?></span>
        </p>
    </div>

    <div class="grid-2">
        <div class="page-card">
            <h1 style="font-size:18px;margin-bottom:14px"><i class="fas fa-list-ol"></i> Connect in Meta (once)</h1>
            <ol class="steps">
                <li>Open <strong>Meta Commerce Manager</strong> → your Catalog → <strong>Data sources</strong>.</li>
                <li>Add data source → <strong>Scheduled feed</strong> → paste the feed URL above.</li>
                <li>Set fetch schedule to <strong>Hourly</strong> (or every 4–6 hours).</li>
                <li>File type: <strong>CSV</strong>, currency <strong>BDT</strong>, country <strong>Bangladesh</strong>.</li>
                <li>After first sync, link this catalog to your Pixel/dataset in Events Manager / Ads Manager.</li>
                <li>Create <strong>Advantage+ catalog ads</strong> (or DPA) using product sets filtered by <code>custom_label_*</code>.</li>
            </ol>
        </div>

        <div class="page-card">
            <h1 style="font-size:18px;margin-bottom:14px"><i class="fas fa-chart-line"></i> Lower Meta ads cost</h1>
            <div class="tips">
                <div class="tip"><strong>Match IDs</strong> Catalog <code>id</code> = website Pixel <code>content_ids</code> (product ID). This unlocks retargeting + catalog optimization.</div>
                <div class="tip"><strong>Exclude OOS</strong> Out-of-stock items are omitted by default so Meta doesn’t waste spend.</div>
                <div class="tip"><strong>Labels for sets</strong> Use custom_label_1 (hot_offers / new_arrivals) and custom_label_4 (budget/mid/premium) for cheaper, tighter audiences.</div>
                <div class="tip"><strong>Optimize for Purchase</strong> Prefer Purchase (CAPI+Pixel) over Link Clicks — already wired on checkout.</div>
                <div class="tip"><strong>Fix images</strong> Products without images are skipped — add a primary image to get them into ads.</div>
                <div class="tip"><strong>Sale price</strong> When compare price &gt; price, feed sends sale_price so Meta can show discounts.</div>
            </div>
        </div>
    </div>

    <div class="page-card">
        <h1 style="font-size:18px;margin-bottom:14px"><i class="fas fa-eye"></i> Feed preview</h1>
        <div style="overflow-x:auto">
            <table>
                <thead>
                    <tr>
                        <th>Img</th>
                        <th>ID</th>
                        <th>Title</th>
                        <th>Price</th>
                        <th>Label</th>
                        <th>Category</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($preview)): ?>
                    <tr><td colspan="6">No products ready for catalog (need active + in stock + image).</td></tr>
                <?php else: foreach ($preview as $row): ?>
                    <tr>
                        <td><img class="thumb" src="<?php echo htmlspecialchars($row['image_link']); ?>" alt=""></td>
                        <td><code><?php echo htmlspecialchars($row['id']); ?></code></td>
                        <td><?php echo htmlspecialchars(mb_substr($row['title'], 0, 48)); ?></td>
                        <td><?php echo htmlspecialchars($row['sale_price'] ?: $row['price']); ?></td>
                        <td><span class="badge"><?php echo htmlspecialchars($row['custom_label_1']); ?></span></td>
                        <td><?php echo htmlspecialchars($row['custom_label_0']); ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function copyFeed() {
    var t = document.getElementById('feedUrl').innerText;
    navigator.clipboard.writeText(t).then(function() {
        alert('Feed URL copied');
    }).catch(function() {
        prompt('Copy this URL:', t);
    });
}
(function() {
    var main = document.getElementById('adminMainContent');
    function update() {
        var side = document.getElementById('techSidebar');
        if (side && side.classList.contains('collapsed')) main.classList.add('collapsed');
        else main.classList.remove('collapsed');
    }
    window.addEventListener('sidebarStateChange', update);
    document.addEventListener('DOMContentLoaded', update);
})();
</script>
</body>
</html>
