<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'auth.php';
require_login();
verify_csrf();
$conn = db_connect();
$conn->query("CREATE TABLE IF NOT EXISTS contributions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  member_id INT NULL,
  type ENUM('tithe','offering','donation') NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  date DATE NOT NULL,
  notes VARCHAR(255) NULL,
  recorded_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $type = $_POST['type'] ?? 'tithe';
    $amount = (float)($_POST['amount'] ?? 0);
    $date = $_POST['date'] ?: (new DateTime())->format('Y-m-d');
    $member_id = $_POST['member_id'] ? (int)$_POST['member_id'] : null;
    $notes = trim($_POST['notes'] ?? '');
    $rec_by = current_user()['id'];
    if ($amount > 0) {
        $stmt = db_prepare($conn, "INSERT INTO contributions (member_id, type, amount, date, notes, recorded_by) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('isdssi', $member_id, $type, $amount, $date, $notes, $rec_by);
        $stmt->execute();
    }
}

$from = $_GET['from'] ?? (new DateTime('first day of this month'))->format('Y-m-d');
$to = $_GET['to'] ?? (new DateTime('last day of this month'))->format('Y-m-d');
$stmt = db_prepare($conn, "SELECT c.*, CONCAT(m.first_name,' ',m.last_name) as name FROM contributions c LEFT JOIN members m ON m.id=c.member_id WHERE c.date BETWEEN ? AND ? ORDER BY c.date DESC, c.id DESC");
$stmt->bind_param('ss', $from, $to);
$stmt->execute();
$rows = $stmt->get_result();
?>
<?php require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'header.php'; ?>
  <div class="card">
    <h3>Contributions</h3>
    <form method="get" class="form-row">
      <div><label>From</label><input type="date" name="from" value="<?php echo e($from); ?>"></div>
      <div><label>To</label><input type="date" name="to" value="<?php echo e($to); ?>"></div>
      <div style="align-self:end"><button class="btn secondary">Filter</button></div>
    </form>
    <div class="grid cols-3" style="margin-top:1rem">
      <div>
        <h4>Add Contribution</h4>
        <form method="post">
          <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
          <div class="form-row">
            <div>
              <label>Type</label>
              <select name="type">
                <option value="tithe">Tithe</option>
                <option value="offering">Offering</option>
                <option value="donation">Donation</option>
              </select>
            </div>
            <div>
              <label>Amount</label>
              <input type="number" step="0.01" name="amount" required>
            </div>
          </div>
          <div class="form-row">
            <div>
              <label>Date</label>
              <input type="date" name="date" value="<?php echo (new DateTime())->format('Y-m-d'); ?>">
            </div>
            <div>
              <label>Member (optional)</label>
              <select name="member_id">
                <option value="">—</option>
                <?php
                $rs = $conn->query("SELECT id, first_name, last_name FROM members ORDER BY last_name, first_name");
                while ($m = $rs->fetch_assoc()) {
                  echo '<option value="'.(int)$m['id'].'">'.e($m['last_name'].', '.$m['first_name']).'</option>';
                }
                ?>
              </select>
            </div>
          </div>
          <div><label>Notes</label><input name="notes"></div>
          <button class="btn ok" name="add" value="1">Add</button>
        </form>
      </div>
      <div style="grid-column: span 2;">
        <h4>Records</h4>
        <table>
          <thead><tr><th>Date</th><th>Type</th><th>Amount</th><th>Member</th><th>Notes</th></tr></thead>
          <tbody>
            <?php $total=0.0; while ($r = $rows->fetch_assoc()): $total += (float)$r['amount']; ?>
              <tr>
                <td><?php echo e($r['date']); ?></td>
                <td><?php echo e($r['type']); ?></td>
                <td>₱ <?php echo number_format((float)$r['amount'],2); ?></td>
                <td><?php echo e($r['name'] ?: '—'); ?></td>
                <td><?php echo e($r['notes']); ?></td>
              </tr>
            <?php endwhile; ?>
          </tbody>
          <tfoot><tr><th colspan="2">Total</th><th>₱ <?php echo number_format($total,2); ?></th><th colspan="2"></th></tr></tfoot>
        </table>
      </div>
    </div>
  </div>
<?php require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'footer.php'; ?>

