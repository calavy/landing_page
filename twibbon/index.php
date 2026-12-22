<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$slug = strtolower(trim((string) ($_GET['s'] ?? '')));
$campaign = null;
$notFound = true;

if ($slug !== '' && preg_match('/^[a-z0-9-]+$/', $slug)) {
    try {
        $campaign = content()->getTwibbonBySlug($slug, true);
        $notFound = $campaign === null;
    } catch (Throwable $e) {
        $notFound = true;
    }
}

$siteName = 'A.P.I Nailul Muna';
try {
    $settings = content()->getSettings();
    $siteName = $settings['site_name'] ?? $siteName;
} catch (Throwable $e) {
    // Halaman publik tetap tampil meski pengaturan belum tersedia.
}

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$pageTitle = $notFound ? 'Twibbon tidak ditemukan' : (string) $campaign['title'];
$pageDescription = 'Kampanye twibbon tidak tersedia.';
if (!$notFound) {
    $desc = trim((string) ($campaign['description'] ?? ''));
    $pageDescription = $desc !== '' ? $desc : ('Buat twibbon ' . $campaign['title'] . ' — ' . $siteName);
}
$canonicalPath = $notFound ? public_url('twibbon/') : public_url('twibbon/' . $campaign['slug']);
$canonicalUrl = $scheme . '://' . $host . $canonicalPath;
$ogImage = '';
$frameUrls = [];
if (!$notFound) {
    $frames = $campaign['frames'] ?? [];
    if (!$frames && !empty($campaign['frame_path'])) {
        $frames = [['frame_path' => $campaign['frame_path']]];
    }
    foreach ($frames as $frame) {
        $url = twibbon_frame_url($frame['frame_path'] ?? '');
        if ($url !== '') {
            $frameUrls[] = $url;
        }
    }
    $frameUrl = $frameUrls[0] ?? twibbon_frame_url($campaign['frame_path'] ?? '');
    $ogImage = preg_match('#^https?://#i', $frameUrl) ? $frameUrl : ($scheme . '://' . $host . $frameUrl);
}
$caption = $notFound ? '' : trim((string) ($campaign['caption_template'] ?? ''));
$waText = trim($caption . ($caption !== '' ? "\n\n" : '') . $canonicalUrl);
$waUrl = 'https://wa.me/?text=' . rawurlencode($waText);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <meta name="description" content="<?= e($pageDescription) ?>">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($pageDescription) ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= e($canonicalUrl) ?>">
    <?php if ($ogImage !== ''): ?>
    <meta property="og:image" content="<?= e($ogImage) ?>">
    <?php endif; ?>
    <title><?= e($pageTitle) ?> — <?= e($siteName) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #e8eef2;
            --card: #ffffff;
            --ink: #163024;
            --muted: #5d6f66;
            --accent: #0d6e4f;
            --accent-dark: #0a5840;
            --wa: #128c7e;
            --line: #d7e0db;
        }
        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            min-height: 100%;
            font-family: 'Poppins', sans-serif;
            background: var(--bg);
            color: var(--ink);
        }
        body {
            display: flex;
            justify-content: center;
        }
        .app {
            width: 100%;
            max-width: 430px;
            min-height: 100vh;
            background: var(--card);
            box-shadow: 0 0 40px rgba(16, 40, 30, 0.08);
            display: flex;
            flex-direction: column;
        }
        .app-header {
            padding: 14px 16px 8px;
        }
        .app-header .brand {
            font-size: 12px;
            color: var(--muted);
            font-weight: 500;
        }
        .app-header h1 {
            margin: 2px 0 0;
            font-size: 1.15rem;
            line-height: 1.3;
        }
        .app-header p {
            margin: 6px 0 0;
            font-size: 0.82rem;
            color: var(--muted);
        }
        .stage {
            padding: 8px 16px 0;
        }
        .canvas-wrap {
            width: 100%;
            aspect-ratio: 1 / 1;
            background:
                linear-gradient(45deg, #edf1ef 25%, transparent 25%) 0 0 / 16px 16px,
                linear-gradient(-45deg, #edf1ef 25%, transparent 25%) 0 8px / 16px 16px,
                linear-gradient(45deg, transparent 75%, #edf1ef 75%) 8px -8px / 16px 16px,
                linear-gradient(-45deg, transparent 75%, #edf1ef 75%) -8px 0 / 16px 16px,
                #f7faf8;
            border-radius: 18px;
            overflow: hidden;
            position: relative;
        }
        canvas#twibbon-canvas {
            width: 100%;
            height: 100%;
            display: block;
            touch-action: none;
            cursor: grab;
        }
        canvas#twibbon-canvas.is-dragging { cursor: grabbing; }
        .hint {
            margin: 8px 0 0;
            text-align: center;
            font-size: 0.75rem;
            color: var(--muted);
        }
        .theme-picker {
            display: flex;
            gap: 8px;
            overflow-x: auto;
            padding: 12px 16px 0;
        }
        .theme-picker button {
            flex: 0 0 auto;
            width: 64px;
            height: 64px;
            padding: 4px;
            border: 2px solid var(--line);
            border-radius: 12px;
            background: #f7faf8;
            cursor: pointer;
        }
        .theme-picker button.is-on {
            border-color: var(--accent);
        }
        .theme-picker img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            display: block;
            pointer-events: none;
        }
        .controls {
            padding: 12px 16px 24px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .btn-app {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            min-height: 52px;
            border: 0;
            border-radius: 14px;
            font: inherit;
            font-weight: 600;
            font-size: 1rem;
            text-decoration: none;
            cursor: pointer;
        }
        .btn-pick { background: #eef6f2; color: var(--accent); }
        .btn-download { background: var(--accent); color: #fff; }
        .btn-download:disabled { opacity: 0.45; cursor: not-allowed; }
        .btn-share { background: #163024; color: #fff; }
        .btn-wa { background: var(--wa); color: #fff; }
        .zoom-box {
            background: #f4f7f5;
            border-radius: 14px;
            padding: 10px 14px 12px;
        }
        .zoom-box label {
            display: flex;
            justify-content: space-between;
            font-size: 0.8rem;
            color: var(--muted);
            margin-bottom: 6px;
        }
        input[type="range"] {
            width: 100%;
            height: 28px;
            accent-color: var(--accent);
        }
        .caption-box {
            border: 1px solid var(--line);
            border-radius: 14px;
            padding: 12px 14px;
            background: #fbfcfb;
        }
        .caption-box .caption-label {
            font-size: 0.75rem;
            color: var(--muted);
            margin-bottom: 6px;
        }
        .caption-text {
            white-space: pre-wrap;
            font-size: 0.9rem;
            line-height: 1.45;
            min-height: 48px;
        }
        .caption-box button {
            margin-top: 8px;
            width: 100%;
            min-height: 44px;
            border: 0;
            border-radius: 12px;
            background: #eef6f2;
            color: var(--accent);
            font: inherit;
            font-weight: 600;
        }
        .empty {
            padding: 48px 24px;
            text-align: center;
        }
        .empty h1 { font-size: 1.2rem; }
        .empty p { color: var(--muted); }
        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            overflow: hidden;
            clip: rect(0,0,0,0);
        }
        .toast {
            position: fixed;
            left: 50%;
            bottom: 18px;
            transform: translateX(-50%);
            background: #163024;
            color: #fff;
            padding: 10px 16px;
            border-radius: 999px;
            font-size: 0.85rem;
            display: none;
            z-index: 20;
        }
        .toast.show { display: block; }
    </style>
</head>
<body>
<?php if ($notFound): ?>
    <div class="app">
        <div class="empty">
            <h1>Twibbon tidak ditemukan</h1>
            <p>Kampanye ini tidak tersedia atau sudah dinonaktifkan.</p>
        </div>
    </div>
<?php else: ?>
    <div class="app">
        <header class="app-header">
            <div class="brand"><?= e($siteName) ?></div>
            <h1><?= e($campaign['title']) ?></h1>
            <?php if (!empty($campaign['description'])): ?>
            <p><?= e($campaign['description']) ?></p>
            <?php endif; ?>
        </header>

        <div class="stage">
            <div class="canvas-wrap">
                <canvas id="twibbon-canvas" width="1080" height="1080"></canvas>
            </div>
            <p class="hint">Geser foto dengan jari, lalu atur zoom.</p>
        </div>
        <?php if (count($frameUrls) > 1): ?>
        <div class="theme-picker" id="theme-picker" role="listbox" aria-label="Pilih tema twibbon">
            <?php foreach ($frameUrls as $i => $url): ?>
            <button type="button" class="<?= $i === 0 ? 'is-on' : '' ?>" data-index="<?= (int) $i ?>" aria-label="Tema <?= (int) $i + 1 ?>">
                <img src="<?= e($url) ?>" alt="">
            </button>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="controls">
            <input class="sr-only" type="file" id="photo-input" accept="image/*">
            <button type="button" class="btn-app btn-pick" id="btn-pick">Pilih Foto</button>

            <div class="zoom-box">
                <label for="zoom-range"><span>Zoom</span><span id="zoom-value">100%</span></label>
                <input type="range" id="zoom-range" min="100" max="300" value="100" disabled>
            </div>

            <button type="button" class="btn-app btn-download" id="btn-download" disabled>Download PNG</button>
            <button type="button" class="btn-app btn-share" id="btn-share" disabled>Share ke Sosmed</button>

            <div class="caption-box" id="caption-box">
                <div class="caption-label">Caption — ketuk untuk menyalin</div>
                <div class="caption-text" id="caption-text"><?= e($caption !== '' ? $caption : $pageTitle) ?></div>
                <button type="button" id="btn-copy-caption">Salin Caption</button>
            </div>

            <a class="btn-app btn-wa" id="btn-wa" href="<?= e($waUrl) ?>" target="_blank" rel="noopener">Share ke WhatsApp</a>
        </div>
    </div>
    <div class="toast" id="toast"></div>

    <script>
    (function () {
        var SIZE = 1080;
        var canvas = document.getElementById('twibbon-canvas');
        var ctx = canvas.getContext('2d');
        var photoInput = document.getElementById('photo-input');
        var btnPick = document.getElementById('btn-pick');
        var btnDownload = document.getElementById('btn-download');
        var btnShare = document.getElementById('btn-share');
        var zoomRange = document.getElementById('zoom-range');
        var zoomValue = document.getElementById('zoom-value');
        var captionText = document.getElementById('caption-text');
        var captionBox = document.getElementById('caption-box');
        var btnCopyCaption = document.getElementById('btn-copy-caption');
        var toast = document.getElementById('toast');
        var frameList = <?= json_encode(array_values($frameUrls), JSON_UNESCAPED_SLASHES) ?>;
        var frameIndex = 0;
        var slugName = <?= json_encode((string) $campaign['slug']) ?>;
        var downloadName = 'twibbon-' + slugName + '.png';

        var frameImg = new Image();
        var photoImg = null;
        var zoom = 1;
        var offsetX = 0;
        var offsetY = 0;
        var dragging = false;
        var lastX = 0;
        var lastY = 0;
        var frameReady = false;

        function downloadNameFor(index) {
            return frameList.length > 1
                ? ('twibbon-' + slugName + '-' + (index + 1) + '.png')
                : ('twibbon-' + slugName + '.png');
        }

        function loadFrame(index) {
            frameIndex = index;
            frameReady = false;
            downloadName = downloadNameFor(index);
            frameImg = new Image();
            frameImg.onload = function () {
                frameReady = true;
                draw();
            };
            frameImg.src = frameList[index] || '';
            var picker = document.getElementById('theme-picker');
            if (picker) {
                picker.querySelectorAll('button').forEach(function (btn) {
                    btn.classList.toggle('is-on', Number(btn.getAttribute('data-index')) === index);
                });
            }
        }

        loadFrame(0);
        var themePicker = document.getElementById('theme-picker');
        if (themePicker) {
            themePicker.querySelectorAll('button[data-index]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    loadFrame(Number(btn.getAttribute('data-index')) || 0);
                });
            });
        }

        function showToast(msg) {
            toast.textContent = msg;
            toast.classList.add('show');
            setTimeout(function () { toast.classList.remove('show'); }, 1600);
        }

        function coverScale() {
            if (!photoImg) return 1;
            return Math.max(SIZE / photoImg.width, SIZE / photoImg.height);
        }

        function clampOffsets() {
            if (!photoImg) return;
            var scale = coverScale() * zoom;
            var drawW = photoImg.width * scale;
            var drawH = photoImg.height * scale;
            var maxX = Math.max(0, (drawW - SIZE) / 2);
            var maxY = Math.max(0, (drawH - SIZE) / 2);
            offsetX = Math.min(maxX, Math.max(-maxX, offsetX));
            offsetY = Math.min(maxY, Math.max(-maxY, offsetY));
        }

        function draw() {
            ctx.clearRect(0, 0, SIZE, SIZE);
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, SIZE, SIZE);

            if (photoImg) {
                var scale = coverScale() * zoom;
                var drawW = photoImg.width * scale;
                var drawH = photoImg.height * scale;
                var x = (SIZE - drawW) / 2 + offsetX;
                var y = (SIZE - drawH) / 2 + offsetY;
                ctx.drawImage(photoImg, x, y, drawW, drawH);
            }

            if (frameReady) {
                ctx.drawImage(frameImg, 0, 0, SIZE, SIZE);
            }
        }

        function setReady(ready) {
            btnDownload.disabled = !ready;
            btnShare.disabled = !ready;
            zoomRange.disabled = !ready;
        }

        function canvasPoint(evt) {
            var rect = canvas.getBoundingClientRect();
            var src = evt.touches && evt.touches[0] ? evt.touches[0] : evt;
            return {
                x: (src.clientX - rect.left) * (SIZE / rect.width),
                y: (src.clientY - rect.top) * (SIZE / rect.height)
            };
        }

        function startDrag(evt) {
            if (!photoImg) return;
            dragging = true;
            canvas.classList.add('is-dragging');
            var p = canvasPoint(evt);
            lastX = p.x;
            lastY = p.y;
            if (evt.cancelable) evt.preventDefault();
        }

        function moveDrag(evt) {
            if (!dragging || !photoImg) return;
            var p = canvasPoint(evt);
            offsetX += p.x - lastX;
            offsetY += p.y - lastY;
            lastX = p.x;
            lastY = p.y;
            clampOffsets();
            draw();
            if (evt.cancelable) evt.preventDefault();
        }

        function endDrag() {
            dragging = false;
            canvas.classList.remove('is-dragging');
        }

        canvas.addEventListener('mousedown', startDrag);
        window.addEventListener('mousemove', moveDrag);
        window.addEventListener('mouseup', endDrag);
        canvas.addEventListener('touchstart', startDrag, { passive: false });
        canvas.addEventListener('touchmove', moveDrag, { passive: false });
        canvas.addEventListener('touchend', endDrag);
        canvas.addEventListener('touchcancel', endDrag);

        btnPick.addEventListener('click', function () { photoInput.click(); });
        photoInput.addEventListener('change', function () {
            var file = photoInput.files && photoInput.files[0];
            if (!file) return;
            var reader = new FileReader();
            reader.onload = function () {
                var img = new Image();
                img.onload = function () {
                    photoImg = img;
                    zoom = 1;
                    offsetX = 0;
                    offsetY = 0;
                    zoomRange.value = '100';
                    zoomValue.textContent = '100%';
                    setReady(true);
                    draw();
                };
                img.src = reader.result;
            };
            reader.readAsDataURL(file);
        });

        zoomRange.addEventListener('input', function () {
            zoom = Number(zoomRange.value) / 100;
            zoomValue.textContent = zoomRange.value + '%';
            clampOffsets();
            draw();
        });

        function canvasBlob() {
            return new Promise(function (resolve, reject) {
                if (canvas.toBlob) {
                    canvas.toBlob(function (blob) {
                        if (blob) resolve(blob);
                        else reject(new Error('Gagal membuat PNG'));
                    }, 'image/png');
                } else {
                    try {
                        var data = canvas.toDataURL('image/png');
                        var bin = atob(data.split(',')[1]);
                        var arr = new Uint8Array(bin.length);
                        for (var i = 0; i < bin.length; i++) arr[i] = bin.charCodeAt(i);
                        resolve(new Blob([arr], { type: 'image/png' }));
                    } catch (err) {
                        reject(err);
                    }
                }
            });
        }

        function downloadBlob(blob) {
            var url = URL.createObjectURL(blob);
            var a = document.createElement('a');
            a.href = url;
            a.download = downloadName;
            document.body.appendChild(a);
            a.click();
            a.remove();
            setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
        }

        btnDownload.addEventListener('click', function () {
            canvasBlob().then(downloadBlob).catch(function () {
                showToast('Gagal mengunduh PNG');
            });
        });

        btnShare.addEventListener('click', function () {
            canvasBlob().then(function (blob) {
                var file = new File([blob], downloadName, { type: 'image/png' });
                var payload = { files: [file], title: document.title, text: captionText.textContent || '' };
                if (navigator.canShare && navigator.canShare({ files: [file] }) && navigator.share) {
                    return navigator.share(payload);
                }
                if (navigator.share) {
                    return navigator.share({ title: document.title, text: captionText.textContent || '', url: <?= json_encode($canonicalUrl) ?> });
                }
                downloadBlob(blob);
                showToast('Browser ini belum mendukung share. File diunduh.');
            }).catch(function () {
                showToast('Share dibatalkan atau tidak didukung');
            });
        });

        function copyCaption() {
            var text = captionText.textContent || '';
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(function () {
                    showToast('Caption disalin');
                }).catch(function () {
                    window.prompt('Salin caption:', text);
                });
            } else {
                window.prompt('Salin caption:', text);
            }
        }

        captionBox.addEventListener('click', function (evt) {
            if (evt.target === btnCopyCaption) return;
            copyCaption();
        });
        btnCopyCaption.addEventListener('click', copyCaption);

        draw();
    })();
    </script>
<?php endif; ?>
</body>
</html>
