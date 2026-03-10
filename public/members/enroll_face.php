<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'auth.php';
require_login();
verify_csrf();
$conn = db_connect();

$modelsDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'models';
$requiredManifests = [
    'tiny_face_detector_model-weights_manifest.json',
    'face_landmark_68_model-weights_manifest.json',
    'face_recognition_model-weights_manifest.json'
];
foreach ($requiredManifests as $mf) {
    if (!is_file($modelsDir . DIRECTORY_SEPARATOR . $mf)) {
        header('Location: ' . APP_BASE_URL . '/models/install.php?auto=1');
        exit;
    }
}

$id = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['embedding'])) {
    $embedding = $_POST['embedding'];
    $stmt = db_prepare($conn, "UPDATE members SET face_embedding = ? WHERE id = ?");
    $stmt->bind_param('si', $embedding, $id);
    if ($stmt->execute()) {
        header('Content-Type: application/json');
        echo json_encode(['ok' => true]);
        exit;
    } else {
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => $conn->error]);
        exit;
    }
}

$stmt = db_prepare($conn, "SELECT id, first_name, last_name FROM members WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$member = $stmt->get_result()->fetch_assoc();
if (!$member) { http_response_code(404); die('Member not found'); }
?>
<?php require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'header.php'; ?>
<div class="card">
  <h3>Enroll Face: <?php echo e($member['first_name'] . ' ' . $member['last_name']); ?></h3>
  <p class="muted">Grant camera permission. Align face within the frame and click Save.</p>
  <div class="form-row">
    <div>
      <video id="video" width="320" height="240" autoplay muted playsinline style="background:#000;border-radius:.5rem"></video>
    </div>
    <div>
      <canvas id="canvas" width="320" height="240" style="display:none"></canvas>
      <div id="status" class="notice">Loading face models…</div>
      <button id="capture" class="btn" disabled>Capture & Save</button>
      <a class="btn secondary" href="<?php echo e(APP_BASE_URL); ?>/members/list.php">Back</a>
    </div>
  </div>
</div>
<script src="<?php echo e(APP_BASE_URL); ?>/assets/js/face-api.min.js"></script>
<script>
  const video = document.getElementById('video');
  const canvas = document.getElementById('canvas');
  const statusBox = document.getElementById('status');
  const captureBtn = document.getElementById('capture');
  const csrf = "<?php echo e(csrf_token()); ?>";
  const modelsUrl = "<?php echo e(APP_BASE_URL); ?>/assets/models";

  async function ensureFaceApi() {
    if (window.faceapi) return;
    await new Promise((resolve, reject) => {
      const s = document.createElement('script');
      s.src = 'https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js';
      s.onload = resolve;
      s.onerror = reject;
      document.head.appendChild(s);
    });
  }

  async function init() {
    try {
      await ensureFaceApi();
      await Promise.all([
        faceapi.nets.tinyFaceDetector.loadFromUri(modelsUrl),
        faceapi.nets.faceLandmark68Net.loadFromUri(modelsUrl),
        faceapi.nets.faceRecognitionNet.loadFromUri(modelsUrl)
      ]);
      const stream = await navigator.mediaDevices.getUserMedia({video: true});
      video.srcObject = stream;
      statusBox.textContent = 'Models loaded. Ready.';
      captureBtn.disabled = false;
    } catch (e) {
      statusBox.textContent = 'Camera or model load error: ' + e + '. Visit <?php echo e(APP_BASE_URL); ?>/models/install.php to download models.';
    }
  }

  captureBtn.addEventListener('click', async () => {
    statusBox.textContent = 'Detecting face…';
    const detection = await faceapi.detectSingleFace(video, new faceapi.TinyFaceDetectorOptions()).withFaceLandmarks().withFaceDescriptor();
    if (!detection) {
      statusBox.textContent = 'No face detected. Try again.';
      return;
    }
    const descriptor = Array.from(detection.descriptor);
    statusBox.textContent = 'Face captured. Saving…';
    const form = new FormData();
    form.append('csrf_token', csrf);
    form.append('embedding', JSON.stringify(descriptor));
    const res = await fetch(location.href, {method: 'POST', body: form});
    const json = await res.json();
    if (json.ok) {
      statusBox.textContent = 'Saved face embedding successfully.';
    } else {
      statusBox.textContent = 'Save failed: ' + (json.error || 'Unknown error');
    }
  });

  init();
</script>
<?php require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'footer.php'; ?>
