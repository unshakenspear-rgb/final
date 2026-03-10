<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.php';

$assetsDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'assets';
$modelsDir = $assetsDir . DIRECTORY_SEPARATOR . 'models';
$jsDir = $assetsDir . DIRECTORY_SEPARATOR . 'js';
@mkdir($modelsDir, 0775, true);
@mkdir($jsDir, 0775, true);

$files = [
  // Tiny Face Detector
  'tiny_face_detector_model-weights_manifest.json',
  'tiny_face_detector_model-shard1',         // some repos use no .bin
  'tiny_face_detector_model-shard1.bin',     // some repos use .bin extension
  // 68 Landmarks
  'face_landmark_68_model-weights_manifest.json',
  'face_landmark_68_model-shard1',
  'face_landmark_68_model-shard2',
  'face_landmark_68_model-shard1.bin',
  'face_landmark_68_model-shard2.bin',
  // Face Recognition
  'face_recognition_model-weights_manifest.json',
  'face_recognition_model-shard1',
  'face_recognition_model-shard2',
  'face_recognition_model-shard1.bin',
  'face_recognition_model-shard2.bin',
];

$sources = [
  // Original repo weights folder
  'https://raw.githubusercontent.com/justadudewhohacks/face-api.js/master/weights/',
  'https://cdn.jsdelivr.net/gh/justadudewhohacks/face-api.js@master/weights/',
  // Alternate maintained fork model folder (compatible names)
  'https://raw.githubusercontent.com/vladmandic/face-api/master/model/',
  'https://cdn.jsdelivr.net/gh/vladmandic/face-api@master/model/',
];

$log = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' || (isset($_GET['auto']) && $_GET['auto'] === '1')) {
  // Download model weights
  foreach ($files as $f) {
    $dest = $modelsDir . DIRECTORY_SEPARATOR . $f;
    if (file_exists($dest) && filesize($dest) > 0) {
      $log[] = "$f already exists";
      continue;
    }
    $ok = false;
    foreach ($sources as $base) {
      $url = $base . $f;
      $ctx = stream_context_create(['http' => ['timeout' => 30]]);
      $data = @file_get_contents($url, false, $ctx);
      if ($data !== false) {
        file_put_contents($dest, $data);
        $ok = true;
        $log[] = "Downloaded $f";
        break;
      }
      // cURL fallback
      $ch = curl_init($url);
      curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_USERAGENT => 'SDA-Management-System/1.0',
      ]);
      $data = curl_exec($ch);
      $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
      curl_close($ch);
      if ($data !== false && $httpCode >= 200 && $httpCode < 300) {
        file_put_contents($dest, $data);
        $ok = true;
        $log[] = "Downloaded $f (curl)";
        break;
      }
    }
    if (!$ok) {
      $log[] = "Failed to download $f";
    }
  }
  // Download face-api.js library
  $jsFile = $jsDir . DIRECTORY_SEPARATOR . 'face-api.min.js';
  if (!is_file($jsFile) || filesize($jsFile) === 0) {
    $jsSources = [
      'https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js',
      'https://unpkg.com/face-api.js@0.22.2/dist/face-api.min.js',
    ];
    $ok = false;
    foreach ($jsSources as $src) {
      $ctx = stream_context_create(['http' => ['timeout' => 30]]);
      $data = @file_get_contents($src, false, $ctx);
      if ($data !== false) {
        file_put_contents($jsFile, $data);
        $ok = true;
        $log[] = "Downloaded face-api.min.js";
        break;
      }
      // curl fallback
      $ch = curl_init($src);
      curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_USERAGENT => 'SDA-Management-System/1.0',
      ]);
      $data = curl_exec($ch);
      $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
      curl_close($ch);
      if ($data !== false && $http >= 200 && $http < 300) {
        file_put_contents($jsFile, $data);
        $ok = true;
        $log[] = "Downloaded face-api.min.js (curl)";
        break;
      }
    }
    if (!$ok) {
      $log[] = "Failed to download face-api.min.js";
    }
  } else {
    $log[] = "face-api.min.js already exists";
  }
}

function hasModels(string $dir): bool {
  $groups = [
    [
      'manifest' => 'tiny_face_detector_model-weights_manifest.json',
      'shards' => ['tiny_face_detector_model-shard1', 'tiny_face_detector_model-shard1.bin'],
    ],
    [
      'manifest' => 'face_landmark_68_model-weights_manifest.json',
      'shards' => [
        // at least shard1+shard2 variants
        'face_landmark_68_model-shard1', 'face_landmark_68_model-shard2',
        'face_landmark_68_model-shard1.bin', 'face_landmark_68_model-shard2.bin'
      ],
      'need' => 2
    ],
    [
      'manifest' => 'face_recognition_model-weights_manifest.json',
      'shards' => [
        'face_recognition_model-shard1', 'face_recognition_model-shard2',
        'face_recognition_model-shard1.bin', 'face_recognition_model-shard2.bin'
      ],
      'need' => 2
    ]
  ];
  foreach ($groups as $g) {
    $manifestPath = $dir . DIRECTORY_SEPARATOR . $g['manifest'];
    if (!is_file($manifestPath) || filesize($manifestPath) === 0) return false;
    $need = $g['need'] ?? 1;
    $have = 0;
    foreach ($g['shards'] as $s) {
      $p = $dir . DIRECTORY_SEPARATOR . $s;
      if (is_file($p) && filesize($p) > 0) $have++;
    }
    if ($have < $need) return false;
  }
  return true;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Install Face Models</title>
  <link rel="stylesheet" href="<?php echo e(APP_BASE_URL); ?>/assets/css/styles.css">
  <style>.center{max-width:720px;margin:5vh auto}</style>
  </head>
<body>
<main class="container center">
  <h2>Face Recognition Models</h2>
  <?php if ($log): ?>
    <div class="card">
      <?php foreach ($log as $line): ?>
        <div class="notice"><?php echo e($line); ?></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <div class="card">
    <p class="muted">Models will be saved to: <?php echo e($modelsDir); ?></p>
    <p class="muted">Library will be saved to: <?php echo e($jsDir . DIRECTORY_SEPARATOR . 'face-api.min.js'); ?></p>
    <form method="post">
      <button class="btn ok">Download / Verify Models</button>
      <a class="btn" href="<?php echo e(APP_BASE_URL); ?>/attendance/record.php">Back to Attendance</a>
    </form>
  </div>
  <div class="card">
    <h3>Status</h3>
    <?php if (hasModels($modelsDir)): ?>
      <div class="notice ok">All required model files are present.</div>
    <?php else: ?>
      <div class="notice">Some model files are missing. Click Download above.</div>
    <?php endif; ?>
    <ul>
      <?php foreach ($files as $f): ?>
        <li><?php echo e($f); ?> – <?php echo is_file($modelsDir . DIRECTORY_SEPARATOR . $f) ? 'OK' : 'Missing'; ?></li>
      <?php endforeach; ?>
    </ul>
    <h4>Library</h4>
    <div>face-api.min.js – <?php echo is_file($jsDir . DIRECTORY_SEPARATOR . 'face-api.min.js') ? 'OK' : 'Missing'; ?></div>
  </div>
</main>
</body>
</html>
