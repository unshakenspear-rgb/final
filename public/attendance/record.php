<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'auth.php';
require_login();
verify_csrf();
$conn = db_connect();

// Ensure models present; auto-run installer if missing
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

// Ensure table exists
$conn->query("CREATE TABLE IF NOT EXISTS attendance (
  id INT AUTO_INCREMENT PRIMARY KEY,
  member_id INT NULL,
  event_name VARCHAR(120) NOT NULL,
  event_date DATE NOT NULL,
  recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  method ENUM('manual','face') NOT NULL DEFAULT 'manual',
  confidence FLOAT NULL,
  image_path VARCHAR(255) NULL,
  CONSTRAINT fk_att_member FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// Face submit
if (isset($_POST['face_mark'])) {
    $event = trim($_POST['event_name'] ?? '');
    $date = $_POST['event_date'] ?: (new DateTime())->format('Y-m-d');
    $member_id = (int)($_POST['member_id'] ?? 0);
    $confidence = isset($_POST['confidence']) ? (float)$_POST['confidence'] : null;
    if ($event && $member_id) {
        $stmt = db_prepare($conn, "INSERT INTO attendance (member_id, event_name, event_date, method, confidence) VALUES (?, ?, ?, 'face', ?)");
        $stmt->bind_param('issd', $member_id, $event, $date, $confidence);
        $stmt->execute();
        http_response_code(204);
        exit;
    } else {
        http_response_code(400);
        echo 'missing event or member';
        exit;
    }
}

// Load members for manual select and embeddings for face matching
$members = $conn->query("SELECT id, first_name, last_name, face_embedding FROM members ORDER BY last_name, first_name");
$embedding_data = [];
while ($m = $members->fetch_assoc()) {
    if ($m['face_embedding']) {
        $embedding_data[] = [
            'id' => (int)$m['id'],
            'name' => $m['first_name'] . ' ' . $m['last_name'],
            'embedding' => json_decode($m['face_embedding'], true)
        ];
    }
}
?>
<?php require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'header.php'; ?>
  <div class="card">
    <h3>Attendance – Record</h3>
    <div class="grid cols-3">
      <div>
        <h4>Face Recognition</h4>
        <video id="video" width="320" height="240" autoplay muted playsinline style="background:#000;border-radius:.5rem"></video>
        <div id="face-status" class="notice">Loading models…</div>
        <form id="face-form" method="post" style="display:none">
          <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
          <input type="hidden" name="event_name" id="face_event_name">
          <input type="hidden" name="event_date" id="face_event_date">
          <input type="hidden" name="member_id" id="face_member_id">
          <input type="hidden" name="face_mark" value="1">
          <input type="hidden" name="confidence" id="face_confidence">
        </form>
        <div class="form-row">
          <div>
            <label>Event</label>
            <input type="text" id="faceEvent" placeholder="e.g., Sabbath Worship">
          </div>
          <div>
            <label>Date</label>
            <input type="date" id="faceDate" value="<?php echo (new DateTime())->format('Y-m-d'); ?>">
          </div>
        </div>
        <button class="btn" id="scanBtn" disabled>Scan & Mark</button>
      </div>
      <div>
        <h4>Today’s Records</h4>
        <table>
          <thead><tr><th>Member</th><th>Event</th><th>Time</th></tr></thead>
          <tbody>
            <?php
            $today = (new DateTime())->format('Y-m-d');
            $q = $conn->query("SELECT a.*, CONCAT(m.first_name,' ',m.last_name) as name FROM attendance a LEFT JOIN members m ON m.id=a.member_id WHERE a.event_date = '{$today}' ORDER BY a.recorded_at DESC");
            while ($row = $q->fetch_assoc()):
            ?>
              <tr>
                <td><?php echo e($row['name'] ?: 'Unknown'); ?></td>
                <td><?php echo e($row['event_name']); ?></td>
                <td class="muted"><?php echo e($row['recorded_at']); ?></td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
<script src="<?php echo e(APP_BASE_URL); ?>/assets/js/face-api.min.js"></script>
<script>
  const knownEmbeddings = <?php echo json_encode($embedding_data, JSON_UNESCAPED_SLASHES); ?>;
  const video = document.getElementById('video');
  const statusBox = document.getElementById('face-status');
  const scanBtn = document.getElementById('scanBtn');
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
      statusBox.textContent = 'Models loaded. Ready to scan.';
      scanBtn.disabled = false;
    } catch (e) {
      statusBox.textContent = 'Camera or model load error: ' + e + '. Visit <?php echo e(APP_BASE_URL); ?>/models/install.php to download models.';
    }
  }
  function distance(a, b) {
    let s=0; for (let i=0;i<a.length;i++){const d=a[i]-b[i]; s+=d*d;}
    return Math.sqrt(s);
  }
  scanBtn.addEventListener('click', async () => {
    statusBox.textContent = 'Detecting face…';
    const detection = await faceapi.detectSingleFace(video, new faceapi.TinyFaceDetectorOptions()).withFaceLandmarks().withFaceDescriptor();
    if (!detection) { statusBox.textContent = 'No face detected.'; return; }
    const desc = Array.from(detection.descriptor);
    let best = {id:null,name:null,dist:99};
    for (const k of knownEmbeddings) {
      if (!k.embedding) continue;
      const d = distance(desc, k.embedding);
      if (d < best.dist) { best = {id:k.id, name:k.name, dist:d}; }
    }
    if (best.id && best.dist < 0.52) {
      const ev = document.getElementById('faceEvent').value.trim();
      const dt = document.getElementById('faceDate').value;
      if (!ev) { statusBox.textContent = 'Enter event name first.'; return; }
      // Submit via hidden form using fetch
      const fd = new FormData();
      fd.append('csrf_token', "<?php echo e(csrf_token()); ?>");
      fd.append('face_mark', '1');
      fd.append('member_id', best.id);
      fd.append('event_name', ev);
      fd.append('event_date', dt);
      const confidence = Math.max(0, Math.min(1, 1 - best.dist));
      fd.append('confidence', confidence.toString());
      const res = await fetch(location.href, { method:'POST', body: fd });
      if (res.ok) {
        statusBox.textContent = 'Marked ' + best.name + ' (dist ' + best.dist.toFixed(3) + ')';
        location.reload();
      } else {
        statusBox.textContent = 'Failed to record attendance.';
      }
    } else {
      statusBox.textContent = 'No match found.';
    }
  });
  init();
</script>
<?php require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'footer.php'; ?>
