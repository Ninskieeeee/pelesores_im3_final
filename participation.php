<?php
$pageTitle = 'Participation';
require_once 'db_connect.php';

$msg      = '';
$msg_type = '';

// ── CREATE ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    try {
        $stmt = $pdo->prepare(
            "INSERT INTO event_participation
             (event_id, alumni_id, attendance_status, payment_status, feedback, rating)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            (int)$_POST['event_id'],
            (int)$_POST['alumni_id'],
            $_POST['attendance_status'],
            $_POST['payment_status'],
            trim($_POST['feedback']) ?: null,
            $_POST['rating'] !== '' ? (int)$_POST['rating'] : null,
        ]);
        $msg      = 'Participation record added successfully!';
        $msg_type = 'success';
    } catch (PDOException $e) {
        // Duplicate entry friendly message
        if ($e->getCode() == 23000) {
            $msg = 'This alumni is already registered for that event.';
        } else {
            $msg = 'Error: ' . $e->getMessage();
        }
        $msg_type = 'danger';
    }
}

// ── UPDATE ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update') {
    try {
        $stmt = $pdo->prepare(
            "UPDATE event_participation
             SET event_id=?, alumni_id=?, attendance_status=?, payment_status=?,
                 feedback=?, rating=?
             WHERE participation_id=?"
        );
        $stmt->execute([
            (int)$_POST['event_id'],
            (int)$_POST['alumni_id'],
            $_POST['attendance_status'],
            $_POST['payment_status'],
            trim($_POST['feedback']) ?: null,
            $_POST['rating'] !== '' ? (int)$_POST['rating'] : null,
            (int)$_POST['participation_id'],
        ]);
        $msg      = 'Participation record updated successfully!';
        $msg_type = 'success';
    } catch (PDOException $e) {
        $msg      = 'Error: ' . $e->getMessage();
        $msg_type = 'danger';
    }
}

// ── DELETE ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    try {
        $stmt = $pdo->prepare("DELETE FROM event_participation WHERE participation_id = ?");
        $stmt->execute([(int)$_POST['participation_id']]);
        $msg      = 'Participation record deleted.';
        $msg_type = 'success';
    } catch (PDOException $e) {
        $msg      = 'Error: ' . $e->getMessage();
        $msg_type = 'danger';
    }
}

// ── READ / FILTER ─────────────────────────────────────────
$filter_event  = $_GET['event_id'] ?? '';
$filter_status = $_GET['status']   ?? '';
$search        = trim($_GET['q']   ?? '');

$where  = [];
$params = [];
if ($search) {
    $where[]  = "CONCAT(a.first_name,' ',a.last_name,' ',e.event_name) LIKE ?";
    $params[] = '%' . $search . '%';
}
if ($filter_event) {
    $where[]  = "ep.event_id = ?";
    $params[] = (int)$filter_event;
}
if ($filter_status) {
    $where[]  = "ep.attendance_status = ?";
    $params[] = $filter_status;
}

$sql = "SELECT ep.*,
               e.event_name,
               CONCAT(a.first_name,' ',a.last_name) AS alumni_name
        FROM event_participation ep
        JOIN event   e ON ep.event_id  = e.event_id
        JOIN alumni  a ON ep.alumni_id = a.alumni_id";
if ($where) $sql .= " WHERE " . implode(' AND ', $where);
$sql .= " ORDER BY ep.registered_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$part_list = $stmt->fetchAll();

// Dropdowns
$events_options = $pdo->query("SELECT event_id, event_name FROM event ORDER BY event_date DESC")->fetchAll();
$alumni_options = $pdo->query("SELECT alumni_id, CONCAT(first_name,' ',last_name) AS full_name FROM alumni ORDER BY first_name")->fetchAll();

$attend_badge = [
    'Registered' => 'badge-info',
    'Attended'   => 'badge-success',
    'No-show'    => 'badge-warning',
    'Cancelled'  => 'badge-danger',
];
$pay_badge = [
    'Paid'    => 'badge-success',
    'Unpaid'  => 'badge-danger',
    'Waived'  => 'badge-warning',
    'N/A'     => 'badge-neutral',
];

require_once 'partials/header.php';
?>

<div class="page-header">
    <h1>Event Participation</h1>
    <p>Manage alumni event registrations and attendance</p>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?= $msg_type ?>"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <form method="get" class="search-bar" style="margin:0; flex-wrap:wrap;">
            <input type="text" name="q" class="form-control" placeholder="Search alumni or event..." value="<?= htmlspecialchars($search) ?>">
            <select name="event_id" class="form-control" style="max-width:200px;">
                <option value="">All Events</option>
                <?php foreach ($events_options as $ev): ?>
                <option value="<?= $ev['event_id'] ?>" <?= $filter_event == $ev['event_id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($ev['event_name']) ?>
                </option>
                <?php endforeach; ?>
            </select>
            <select name="status" class="form-control" style="max-width:150px;">
                <option value="">All Statuses</option>
                <?php foreach (['Registered','Attended','No-show','Cancelled'] as $s): ?>
                <option value="<?= $s ?>" <?= $filter_status === $s ? 'selected' : '' ?>><?= $s ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
            <?php if ($search || $filter_event || $filter_status): ?>
                <a href="participation.php" class="btn btn-secondary btn-sm">Clear</a>
            <?php endif; ?>
        </form>
        <button class="btn btn-primary" onclick="openModal('addPartModal')">+ Add Participation</button>
    </div>

    <div class="table-responsive">
        <table id="partTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Alumni</th>
                    <th>Event</th>
                    <th>Registered At</th>
                    <th>Attendance</th>
                    <th>Payment</th>
                    <th>Rating</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!empty($part_list)): $i = 1; ?>
                <?php foreach ($part_list as $p): ?>
                <tr>
                    <td><?= $i++ ?></td>
                    <td><?= htmlspecialchars($p['alumni_name']) ?></td>
                    <td><?= htmlspecialchars($p['event_name']) ?></td>
                    <td><?= date('M j, Y', strtotime($p['registered_at'])) ?></td>
                    <td><span class="badge <?= $attend_badge[$p['attendance_status']] ?? 'badge-neutral' ?>"><?= $p['attendance_status'] ?></span></td>
                    <td><span class="badge <?= $pay_badge[$p['payment_status']] ?? 'badge-neutral' ?>"><?= $p['payment_status'] ?></span></td>
                    <td>
                        <?php if ($p['rating']): ?>
                            <?= str_repeat('★', $p['rating']) ?><?= str_repeat('☆', 5 - $p['rating']) ?>
                        <?php else: ?>
                            <span style="color:var(--text-muted);">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <button class="btn btn-secondary btn-sm"
                            onclick='populateEditPart(<?= json_encode($p, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                            Edit
                        </button>
                        <form method="post" style="display:inline;" onsubmit="confirmDelete(this); return false;">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="participation_id" value="<?= $p['participation_id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="8"><div class="empty-state"><div class="empty-icon">✅</div><p>No participation records found.</p></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ── ADD MODAL ── -->
<div class="modal-overlay" id="addPartModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title">Add Participation Record</span>
            <button class="modal-close" onclick="closeModal('addPartModal')">×</button>
        </div>
        <form method="post">
        <input type="hidden" name="action" value="create">
        <div class="modal-body">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Event *</label>
                    <select name="event_id" class="form-control" required>
                        <option value="">Select event</option>
                        <?php foreach ($events_options as $ev): ?>
                        <option value="<?= $ev['event_id'] ?>"><?= htmlspecialchars($ev['event_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Alumni *</label>
                    <select name="alumni_id" class="form-control" required>
                        <option value="">Select alumni</option>
                        <?php foreach ($alumni_options as $a): ?>
                        <option value="<?= $a['alumni_id'] ?>"><?= htmlspecialchars($a['full_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Attendance Status *</label>
                    <select name="attendance_status" class="form-control" required>
                        <?php foreach (['Registered','Attended','No-show','Cancelled'] as $s): ?>
                        <option><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Payment Status *</label>
                    <select name="payment_status" class="form-control" required>
                        <?php foreach (['N/A','Paid','Unpaid','Waived'] as $s): ?>
                        <option><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Rating (1–5)</label>
                    <select name="rating" class="form-control">
                        <option value="">No rating</option>
                        <?php for ($r = 1; $r <= 5; $r++): ?>
                        <option value="<?= $r ?>"><?= str_repeat('★', $r) ?> (<?= $r ?>)</option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Feedback</label>
                <textarea name="feedback" class="form-control" rows="2" placeholder="Optional feedback from the alumni"></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeModal('addPartModal')">Cancel</button>
            <button type="submit" class="btn btn-primary">Save Record</button>
        </div>
        </form>
    </div>
</div>

<!-- ── EDIT MODAL ── -->
<div class="modal-overlay" id="editPartModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title">Edit Participation Record</span>
            <button class="modal-close" onclick="closeModal('editPartModal')">×</button>
        </div>
        <form method="post">
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="participation_id" id="edit_part_id">
        <div class="modal-body">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Event *</label>
                    <select name="event_id" id="edit_part_event_id" class="form-control" required>
                        <?php foreach ($events_options as $ev): ?>
                        <option value="<?= $ev['event_id'] ?>"><?= htmlspecialchars($ev['event_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Alumni *</label>
                    <select name="alumni_id" id="edit_part_alumni_id" class="form-control" required>
                        <?php foreach ($alumni_options as $a): ?>
                        <option value="<?= $a['alumni_id'] ?>"><?= htmlspecialchars($a['full_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label class="form-label">Attendance Status *</label>
                    <select name="attendance_status" class="form-control" required>
                        <?php foreach (['Registered','Attended','No-show','Cancelled'] as $s): ?>
                        <option><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label class="form-label">Payment Status *</label>
                    <select name="payment_status" class="form-control" required>
                        <?php foreach (['N/A','Paid','Unpaid','Waived'] as $s): ?>
                        <option><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label class="form-label">Rating (1–5)</label>
                    <select name="rating" class="form-control">
                        <option value="">No rating</option>
                        <?php for ($r = 1; $r <= 5; $r++): ?>
                        <option value="<?= $r ?>"><?= str_repeat('★', $r) ?> (<?= $r ?>)</option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>
            <div class="form-group"><label class="form-label">Feedback</label>
                <textarea name="feedback" class="form-control" rows="2"></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeModal('editPartModal')">Cancel</button>
            <button type="submit" class="btn btn-primary">Update Record</button>
        </div>
        </form>
    </div>
</div>

<script>
function populateEditPart(data) {
    document.getElementById('edit_part_id').value         = data.participation_id;
    document.getElementById('edit_part_event_id').value   = data.event_id;
    document.getElementById('edit_part_alumni_id').value  = data.alumni_id;
    const modal = document.getElementById('editPartModal');
    ['attendance_status','payment_status','feedback','rating'].forEach(key => {
        const el = modal.querySelector('[name="' + key + '"]');
        if (el) el.value = data[key] ?? '';
    });
    openModal('editPartModal');
}
</script>

<?php require_once 'partials/footer.php'; ?>
