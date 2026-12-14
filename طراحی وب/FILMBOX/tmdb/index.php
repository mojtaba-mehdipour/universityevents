<?php
/**
 * TMDB Movie Info Fetcher
 * - دریافت اطلاعات فیلم با کد TMDB
 * - نمایش پوستر، ۴ بک‌دراپ، ۵ بازیگر اول با تصویر و نام و نقش
 * - لینک تریلر
 * - دانلود همه تصاویر در پوشه‌ای با نام کد TMDB
 */

// ================== تنظیمات ==================
// API Key خود را اینجا وارد کنید
$TMDB_API_KEY = 'API Key';

// مسیر ذخیره فایل‌ها (همان‌جا که index.php است)
$SAVE_BASE_DIR = __DIR__;

// زبان پیش‌فرض
$LANGUAGE = 'fa-IR'; // برای انگلیسی: en-US

// ================== توابع کمکی ==================

/**
 * درخواست به TMDB API
 */
function tmdbRequest($endpoint, $params = []) {
    global $TMDB_API_KEY, $LANGUAGE;
    $params['api_key'] = $TMDB_API_KEY;
    $params['language'] = $LANGUAGE;
    $url = 'https://api.themoviedb.org/3' . $endpoint . '?' . http_build_query($params);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTPHEADER     => ['Accept: application/json'],
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err      = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        return ['error' => 'cURL error: ' . $err];
    }
    if ($httpCode >= 400) {
        $decoded = json_decode($response, true);
        return ['error' => 'HTTP ' . $httpCode . ' - ' . ($decoded['status_message'] ?? 'Unknown error')];
    }
    $decoded = json_decode($response, true);
    if (!is_array($decoded)) {
        return ['error' => 'Invalid JSON response'];
    }
    return $decoded;
}

/**
 * دانلود یک فایل با cURL
 */
function downloadFile($url, $savePath) {
    $ch = curl_init($url);
    $fp = fopen($savePath, 'wb');
    if (!$fp) return false;
    curl_setopt_array($ch, [
        CURLOPT_FILE           => $fp,
        CURLOPT_TIMEOUT        => 60,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_USERAGENT      => 'Mozilla/5.0',
    ]);
    $ok = curl_exec($ch);
    curl_close($ch);
    fclose($fp);
    return $ok !== false && filesize($savePath) > 0;
}

/**
 * ساخت نام امن فایل
 */
function safeFilename($name) {
    $name = preg_replace('/[^\w\-\.]+/u', '_', $name);
    return trim($name, '_');
}

/**
 * دانلود همه تصاویر در پوشه‌ای به نام کد فیلم
 */
function downloadAllImages($movieId, $poster, $backdrops, $cast, $saveBase) {
    $dir = $saveBase . DIRECTORY_SEPARATOR . $movieId;
    if (!is_dir($dir)) {
        if (!mkdir($dir, 0777, true)) {
            return ['error' => 'امکان ساخت پوشه وجود ندارد: ' . $dir];
        }
    }

    $results = ['saved' => [], 'failed' => []];
    $posterBase = 'https://image.tmdb.org/t/p/original';

    // پوستر
    if (!empty($poster)) {
        $file = $dir . DIRECTORY_SEPARATOR . 'poster_' . safeFilename(basename($poster));
        if (downloadFile($posterBase . $poster, $file)) {
            $results['saved'][] = $file;
        } else {
            $results['failed'][] = $poster;
        }
    }

    // بک‌دراپ‌ها
    foreach ($backdrops as $i => $bd) {
        $file = $dir . DIRECTORY_SEPARATOR . 'backdrop_' . ($i + 1) . '_' . safeFilename(basename($bd));
        if (downloadFile($posterBase . $bd, $file)) {
            $results['saved'][] = $file;
        } else {
            $results['failed'][] = $bd;
        }
    }

    // بازیگران
    foreach ($cast as $i => $actor) {
        if (empty($actor['profile_path'])) continue;
        $file = $dir . DIRECTORY_SEPARATOR . 'actor_' . ($i + 1) . '_' . safeFilename($actor['name']) . '.jpg';
        if (downloadFile($posterBase . $actor['profile_path'], $file)) {
            $results['saved'][] = $file;
        } else {
            $results['failed'][] = $actor['profile_path'];
        }
    }

    return $results;
}

// ================== پردازش درخواست ==================

$movieCode   = trim($_POST['movie_code'] ?? $_GET['code'] ?? '');
$action      = $_POST['action'] ?? '';
$movieData   = null;
$creditsData = null;
$videosData  = null;
$error       = null;
$downloadMsg = null;

if ($movieCode !== '') {
    if (!ctype_digit($movieCode)) {
        $error = 'کد فیلم باید فقط عدد باشد.';
    } elseif (empty($TMDB_API_KEY) || $TMDB_API_KEY === 'YOUR_TMDB_API_KEY_HERE') {
        $error = 'ابتدا API Key خود را در بالای فایل تنظیم کنید.';
    } else {
        // دریافت اطلاعات فیلم
        $movieData = tmdbRequest('/movie/' . $movieCode);

        if (isset($movieData['error'])) {
            $error = $movieData['error'];
            $movieData = null;
        } else {
            // دریافت بازیگران
            $creditsData = tmdbRequest('/movie/' . $movieCode . '/credits');
            // دریافت ویدیوها
            $videosData  = tmdbRequest('/movie/' . $movieCode . '/videos');

            // آماده‌سازی داده‌ها برای دانلود
            $poster    = $movieData['poster_path'] ?? null;
            $backdrops = array_slice(array_column($movieData['images']['backdrops'] ?? [], 'file_path'), 0, 4);

            // اگر images در اطلاعات اصلی نبود، جداگانه بگیر
            if (empty($backdrops)) {
                $images = tmdbRequest('/movie/' . $movieCode . '/images', ['include_image_language' => 'null,en,fa']);
                $backdrops = array_slice(array_column($images['backdrops'] ?? [], 'file_path'), 0, 4);
            }

            $cast = array_slice($creditsData['cast'] ?? [], 0, 5);

            // دانلود
            if ($action === 'download') {
                $res = downloadAllImages($movieCode, $poster, $backdrops, $cast, $SAVE_BASE_DIR);
                if (isset($res['error'])) {
                    $downloadMsg = ['type' => 'error', 'text' => $res['error']];
                } else {
                    $downloadMsg = [
                        'type' => 'success',
                        'saved' => $res['saved'],
                        'failed' => $res['failed'],
                    ];
                }
            }
        }
    }
}

// تریلر
$trailerUrl = null;
if ($videosData && !empty($videosData['results'])) {
    foreach ($videosData['results'] as $vid) {
        if ($vid['site'] === 'YouTube' && in_array($vid['type'], ['Trailer', 'Teaser'])) {
            $trailerUrl = 'https://www.youtube.com/watch?v=' . $vid['key'];
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<title>اطلاعات فیلم TMDB</title>
<style>
    * { box-sizing: border-box; }
    body {
        font-family: Tahoma, Arial, sans-serif;
        background: #0f1117;
        color: #e6e6e6;
        margin: 0;
        padding: 20px;
        direction: rtl;
    }
    .container { max-width: 1100px; margin: 0 auto; }
    h1 { color: #f5c518; text-align: center; }
    form.search-box {
        background: #1a1d24;
        padding: 20px;
        border-radius: 12px;
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        justify-content: center;
        margin-bottom: 25px;
    }
    form.search-box input[type="text"] {
        flex: 1 1 300px;
        padding: 12px;
        border-radius: 8px;
        border: 1px solid #333;
        background: #0f1117;
        color: #fff;
        font-size: 16px;
    }
    form.search-box button {
        padding: 12px 24px;
        border: none;
        border-radius: 8px;
        background: #f5c518;
        color: #000;
        font-weight: bold;
        cursor: pointer;
        font-size: 16px;
    }
    form.search-box button:hover { background: #ffd84d; }
    .movie-card {
        background: #1a1d24;
        border-radius: 12px;
        padding: 25px;
        margin-bottom: 25px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.4);
    }
    .movie-header { display: flex; gap: 25px; flex-wrap: wrap; }
    .poster img { width: 250px; border-radius: 10px; box-shadow: 0 4px 20px rgba(0,0,0,0.6); }
    .movie-info { flex: 1; min-width: 250px; }
    .movie-info h2 { margin-top: 0; color: #f5c518; }
    .meta { color: #aaa; margin-bottom: 8px; }
    .overview { line-height: 1.8; color: #ccc; margin-top: 15px; }
    .section-title {
        color: #f5c518;
        border-right: 4px solid #f5c518;
        padding-right: 10px;
        margin: 25px 0 15px;
    }
    .gallery { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 12px; }
    .gallery img { width: 100%; border-radius: 8px; display: block; }
    .cast-list { display: flex; gap: 15px; flex-wrap: wrap; }
    .cast-item {
        background: #23262f;
        border-radius: 10px;
        padding: 10px;
        width: 150px;
        text-align: center;
    }
    .cast-item img { width: 100%; border-radius: 8px; margin-bottom: 8px; }
    .cast-item .name { font-weight: bold; color: #fff; }
    .cast-item .role { color: #f5c518; font-size: 13px; margin-top: 4px; }
    .trailer-btn {
        display: inline-block;
        background: #ff0000;
        color: #fff;
        padding: 12px 22px;
        border-radius: 8px;
        text-decoration: none;
        font-weight: bold;
        margin-top: 15px;
    }
    .trailer-btn:hover { background: #cc0000; }
    .alert { padding: 15px; border-radius: 8px; margin-bottom: 15px; }
    .alert-error { background: #4a1a1a; border: 1px solid #a33; color: #ffb3b3; }
    .alert-success { background: #1a3a1a; border: 1px solid #3a3; color: #b3ffb3; }
    .download-btn {
        display: block;
        margin: 20px auto 0;
        padding: 14px 30px;
        background: #28a745;
        color: #fff;
        border: none;
        border-radius: 8px;
        font-size: 17px;
        font-weight: bold;
        cursor: pointer;
    }
    .download-btn:hover { background: #218838; }
    .file-list { margin-top: 10px; font-size: 14px; }
    .file-list li { margin: 3px 0; color: #ccc; }
</style>
</head>
<body>
<div class="container">
    <h1>🎬 اطلاعات فیلم از TMDB</h1>

    <form class="search-box" method="post">
        <input type="text" name="movie_code" placeholder="کد TMDB فیلم (مثلاً 27205)" value="<?= htmlspecialchars($movieCode) ?>" required>
        <button type="submit">نمایش اطلاعات</button>
    </form>

    <?php if ($error): ?>
        <div class="alert alert-error">❌ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($downloadMsg): ?>
        <?php if ($downloadMsg['type'] === 'error'): ?>
            <div class="alert alert-error">❌ <?= htmlspecialchars($downloadMsg['text']) ?></div>
        <?php else: ?>
            <div class="alert alert-success">
                ✅ <?= count($downloadMsg['saved']) ?> فایل با موفقیت در پوشه <strong><?= htmlspecialchars($movieCode) ?></strong> ذخیره شد.
                <?php if (!empty($downloadMsg['failed'])): ?>
                    <br>⚠️ <?= count($downloadMsg['failed']) ?> فایل دانلود نشد.
                <?php endif; ?>
                <ul class="file-list">
                    <?php foreach ($downloadMsg['saved'] as $f): ?>
                        <li><?= htmlspecialchars(basename($f)) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($movieData && !isset($movieData['error'])): ?>
        <?php
        $posterUrl   = $movieData['poster_path'] ?? null ? 'https://image.tmdb.org/t/p/w500' . $movieData['poster_path'] : null;
        $backdrops   = array_slice(array_column($movieData['images']['backdrops'] ?? [], 'file_path'), 0, 4);
        if (empty($backdrops)) {
            $images = tmdbRequest('/movie/' . $movieCode . '/images', ['include_image_language' => 'null,en,fa']);
            $backdrops = array_slice(array_column($images['backdrops'] ?? [], 'file_path'), 0, 4);
        }
        $cast = array_slice($creditsData['cast'] ?? [], 0, 5);
        ?>

        <div class="movie-card">
            <div class="movie-header">
                <div class="poster">
                    <?php if ($posterUrl): ?>
                        <img src="<?= htmlspecialchars($posterUrl) ?>" alt="پوستر">
                    <?php else: ?>
                        <div style="width:250px;height:375px;background:#333;border-radius:10px;display:flex;align-items:center;justify-content:center;">بدون پوستر</div>
                    <?php endif; ?>
                </div>
                <div class="movie-info">
                    <h2><?= htmlspecialchars($movieData['title'] ?? '') ?>
                        <?php if (!empty($movieData['original_title']) && $movieData['original_title'] !== $movieData['title']): ?>
                            <small style="color:#888;">(<?= htmlspecialchars($movieData['original_title']) ?>)</small>
                        <?php endif; ?>
                    </h2>
                    <div class="meta">
                        📅 <?= htmlspecialchars($movieData['release_date'] ?? '—') ?>
                        &nbsp;|&nbsp; ⏱ <?= !empty($movieData['runtime']) ? $movieData['runtime'] . ' دقیقه' : '—' ?>
                        &nbsp;|&nbsp; ⭐ <?= number_format($movieData['vote_average'] ?? 0, 1) ?> / 10
                    </div>
                    <div class="meta">
                        🎭 ژانرها:
                        <?= htmlspecialchars(implode(', ', array_column($movieData['genres'] ?? [], 'name'))) ?: '—' ?>
                    </div>
                    <div class="overview">
                        <?= htmlspecialchars($movieData['overview'] ?? 'خلاصه‌ای موجود نیست.') ?>
                    </div>
                    <?php if ($trailerUrl): ?>
                        <a class="trailer-btn" href="<?= htmlspecialchars($trailerUrl) ?>" target="_blank" rel="noopener">▶ تماشای تریلر</a>
                    <?php else: ?>
                        <p style="color:#888;margin-top:15px;">تریلری یافت نشد.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if (!empty($backdrops)): ?>
            <h3 class="section-title">🖼 بک‌دراپ‌ها (۴ عدد)</h3>
            <div class="gallery">
                <?php foreach ($backdrops as $bd): ?>
                    <img src="https://image.tmdb.org/t/p/w780<?= htmlspecialchars($bd) ?>" alt="backdrop">
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($cast)): ?>
            <h3 class="section-title">🎭 ۵ بازیگر اول</h3>
            <div class="cast-list">
                <?php foreach ($cast as $actor): ?>
                    <div class="cast-item">
                        <?php if (!empty($actor['profile_path'])): ?>
                            <img src="https://image.tmdb.org/t/p/w185<?= htmlspecialchars($actor['profile_path']) ?>" alt="<?= htmlspecialchars($actor['name']) ?>">
                        <?php else: ?>
                            <div style="width:100%;height:180px;background:#333;border-radius:8px;display:flex;align-items:center;justify-content:center;">بدون تصویر</div>
                        <?php endif; ?>
                        <div class="name"><?= htmlspecialchars($actor['name']) ?></div>
                        <div class="role"><?= htmlspecialchars($actor['character'] ?? '—') ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="movie_code" value="<?= htmlspecialchars($movieCode) ?>">
            <input type="hidden" name="action" value="download">
            <button class="download-btn" type="submit">⬇ دانلود همه تصاویر در پوشه <?= htmlspecialchars($movieCode) ?></button>
        </form>
    <?php endif; ?>
</div>
</body>
</html>