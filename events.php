<?php
$pageTitle = 'Events';
require_once 'db_connect.php';

$msg      = '';
$msg_type = '';

// ── CREATE ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    try {
        $stmt = $pdo->prepare(
            "INSERT INTO event
             (event_name, event_type, description, event_date, event_time, end_date,
              venue, address, is_online, meeting_link, max_capacity,
              registration_fee, organizer, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            trim($_POST['event_name']),
            $_POST['event_type'],
            trim($_POST['description'])    ?: null,
            $_POST['event_date'],
            $_POST['event_time']           ?: null,
            $_POST['end_date']             ?: null,
            trim($_POST['venue'])          ?: null,
            trim($_POST['address'])        ?: null,
            isset($_POST['is_online']) ? 1 : 0,
            trim($_POST['meeting_link'])   ?: null,
            $_POST['max_capacity'] !== '' ? (int)$_POST['max_capacity'] : null,
            $_POST['registration_fee'] !== '' ? (float)$_POST['registration_fee'] : 0.00,
            trim($_POST['organizer'])      ?: null,
            $_POST['status'],
        ]);
        $msg      = 'Event created successfully!';
        $msg_type = 'success';
    } catch (PDOException $e) {
        $msg      = 'Error: ' . $e->getMessage();
        $msg_type = 'danger';
    }
}

// ── UPDATE ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update') {
    try {
        $stmt = $pdo->prepare(
            "UPDATE event
             SET event_name=?, event_type=?, description=?, event_date=?, event_time=?,
                 end_date=?, venue=?, address=?, is_online=?, meeting_link=?,
                 max_capacity=?, registration_fee=?, organizer=?, status=?
             WHERE event_id=?"
        );
        $stmt->execute([
            trim($_POST['event_name']),
            $_POST['event_type'],
            trim($_POST['description'])    ?: null,
            $_POST['event_date'],
            $_POST['event_time']           ?: null,
            $_POST['end_date']             ?: null,
            trim($_POST['venue'])          ?: null,
            trim($_POST['address'])        ?: null,
            isset($_POST['is_online']) ? 1 : 0,
            trim($_POST['meeting_link'])   ?: null,
            $_POST['max_capacity'] !== '' ? (int)$_POST['max_capacity'] : null,
            $_POST['registration_fee'] !== '' ? (float)$_POST['registration_fee'] : 0.00,
            trim($_POST['organizer'])      ?: null,
            $_POST['status'],
            (int)$_POST['event_id'],
        ]);
        $msg      = 'Event updated successfully!';
        $msg_type = 'success';
    } catch (PDOException $e) {
        $msg      = 'Error: ' . $e->getMessage();
        $msg_type = 'danger';
    }
}

// ── DELETE ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    try {
        $stmt = $pdo->prepare("DELETE FROM event WHERE event_id = ?");
        $stmt->execute([(int)$_POST['event_id']]);
        $msg      = 'Event deleted.';
        $msg_type = 'success';
    } catch (PDOException $e) {
        $msg      = 'Error: ' . $e->getMessage();
        $msg_type = 'danger';
    }
}

// ── READ ─────────────────────────────────────────────────
$search      = trim($_GET['q'] ?? '');
$filter_type = $_GET['type'] ?? '';

$where  = [];
$params = [];
if ($search) {
    $where[]  = "CONCAT(event_name,' ',organizer) LIKE ?";
    $params[] = '%' . $search . '%';
}
if ($filter_type) {
    $where[]  = "event_type = ?";
    $params[] = $filter_type;
}

$sql = "SELECT * FROM event";
if ($where) $sql .= " WHERE " . implode(' AND ', $where);
$sql .= " ORDER BY event_date DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$events_list = $stmt->fetchAll();

$status_badge = [
    'Upcoming'  => 'badge-info',
    'Ongoing'   => 'badge-success',
    'Completed' => 'badge-neutral',
    'Cancelled' => 'badge-danger',
];

require_once 'partials/header.php';
?>

<div class="page-header">
    <h1>Events</h1>
    <p>Manage alumni events and activities</p>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?= $msg_type ?>"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <form method="get" class="search-bar" style="margin:0; flex-wrap:wrap;">
            <input type="text" name="q" class="form-control" placeholder="Search events..." value="<?= htmlspecialchars($search) ?>">
            <select name="type" class="form-control" style="max-width:160px;">
                <option value="">All Types</option>
                <?php foreach (['Reunion','Seminar','Workshop','Career Fair','Networking','Webinar','Other'] as $t): ?>
                <option value="<?= $t ?>" <?= $filter_type === $t ? 'selected' : '' ?>><?= $t ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
            <?php if ($search || $filter_type): ?><a href="events.php" class="btn btn-secondary btn-sm">Clear</a><?php endif; ?>
        </form>
        <button class="btn btn-primary" onclick="openModal('addEventModal')">+ Add Event</button>
    </div>

    <div class="table-responsive">
        <table id="eventsTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Event Name</th>
                    <th>Type</th>
                    <th>Date</th>
                    <th>Venue</th>
                    <th>Capacity</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!empty($events_list)): $i = 1; ?>
                <?php foreach ($events_list as $e): ?>
                <tr>
                    <td><?= $i++ ?></td>
                    <td>
                        <strong><?= htmlspecialchars($e['event_name']) ?></strong>
                        <?php if ($e['is_online']): ?><span class="badge badge-info" style="margin-left:6px;">Online</span><?php endif; ?>
                    </td>
                    <td><span class="badge badge-gold"><?= htmlspecialchars($e['event_type']) ?></span></td>
                    <td><?= date('M j, Y', strtotime($e['event_date'])) ?></td>
                    <td><?= htmlspecialchars($e['venue'] ?? '—') ?></td>
                    <td><?= $e['max_capacity'] ?? '—' ?></td>
                    <td><span class="badge <?= $status_badge[$e['status']] ?? 'badge-neutral' ?>"><?= $e['status'] ?></span></td>
                    <td>
                        <button class="btn btn-secondary btn-sm"
                            onclick='populateEditEvent(<?= json_encode($e, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                            Edit
                        </button>
                        <form method="post" style="display:inline;" onsubmit="confirmDelete(this); return false;">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="event_id" value="<?= $e['event_id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="8"><div class="empty-state"><div class="empty-icon">📅</div><p>No events found.</p></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ── ADD MODAL ── -->
<div class="modal-overlay" id="addEventModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title">Add Event</span>
            <button class="modal-close" onclick="closeModal('addEventModal')">×</button>
        </div>
        <form method="post">
        <input type="hidden" name="action" value="create">
        <div class="modal-body">
            <div class="form-grid">
                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Event Name *</label>
                    <input type="text" name="event_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Event Type *</label>
                    <select name="event_type" class="form-control" required>
                        <option value="">Select type</option>
                        <?php foreach (['Reunion','Seminar','Workshop','Career Fair','Networking','Webinar','Other'] as $t): ?>
                        <option><?= $t ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Status *</label>
                    <select name="status" class="form-control" required>
                        <?php foreach (['Upcoming','Ongoing','Completed','Cancelled'] as $s): ?>
                        <option><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Event Date *</label>
                    <input type="date" name="event_date" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Event Time</label>
                    <input type="time" name="event_time" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">End Date</label>
                    <input type="date" name="end_date" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">Max Capacity</label>
                    <input type="number" name="max_capacity" class="form-control" min="1">
                </div>
                <div class="form-group">
                    <label class="form-label">Registration Fee (₱)</label>
                    <input type="number" name="registration_fee" class="form-control" step="0.01" min="0" value="0">
                </div>
                <div class="form-group">
                    <label class="form-label">Organizer</label>
                    <input type="text" name="organizer" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">Venue</label>
                    <input type="text" name="venue" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">Meeting Link</label>
                    <input type="url" name="meeting_link" class="form-control">
                </div>
                <div class="form-group" style="display:flex; align-items:center; gap:10px; padding-top:24px;">
                    <input type="checkbox" name="is_online" id="add_is_online" value="1" style="width:18px; height:18px; accent-color:var(--gold);">
                    <label for="add_is_online" class="form-label" style="margin:0;">Online Event</label>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Address</label>
                <textarea name="address" class="form-control" rows="2"></textarea>
            </div>
            <div class="form-group">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="2"></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeModal('addEventModal')">Cancel</button>
            <button type="submit" class="btn btn-primary">Save Event</button>
        </div>
        </form>
    </div>
</div>

<!-- ── EDIT MODAL ── -->
<div class="modal-overlay" id="editEventModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title">Edit Event</span>
            <button class="modal-close" onclick="closeModal('editEventModal')">×</button>
        </div>
        <form method="post">
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="event_id" id="edit_event_id">
        <div class="modal-body">
            <div class="form-grid">
                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Event Name *</label>
                    <input type="text" name="event_name" class="form-control" required>
                </div>
                <div class="form-group"><label class="form-label">Event Type *</label>
                    <select name="event_type" class="form-control" required>
                        <?php foreach (['Reunion','Seminar','Workshop','Career Fair','Networking','Webinar','Other'] as $t): ?>
                        <option><?= $t ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label class="form-label">Status *</label>
                    <select name="status" class="form-control" required>
                        <?php foreach (['Upcoming','Ongoing','Completed','Cancelled'] as $s): ?>
                        <option><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label class="form-label">Event Date *</label><input type="date" name="event_date" class="form-control" required></div>
                <div class="form-group"><label class="form-label">Event Time</label><input type="time" name="event_time" class="form-control"></div>
                <div class="form-group"><label class="form-label">End Date</label><input type="date" name="end_date" class="form-control"></div>
                <div class="form-group"><label class="form-label">Max Capacity</label><input type="number" name="max_capacity" class="form-control" min="1"></div>
                <div class="form-group"><label class="form-label">Registration Fee (₱)</label><input type="number" name="registration_fee" class="form-control" step="0.01" min="0"></div>
                <div class="form-group"><label class="form-label">Organizer</label><input type="text" name="organizer" class="form-control"></div>
                <div class="form-group"><label class="form-label">Venue</label><input type="text" name="venue" class="form-control"></div>
                <div class="form-group"><label class="form-label">Meeting Link</label><input type="url" name="meeting_link" class="form-control"></div>
                <div class="form-group" style="display:flex; align-items:center; gap:10px; padding-top:24px;">
                    <input type="checkbox" name="is_online" id="edit_is_online" value="1" style="width:18px; height:18px; accent-color:var(--gold);">
                    <label for="edit_is_online" class="form-label" style="margin:0;">Online Event</label>
                </div>
            </div>
            <div class="form-group"><label class="form-label">Address</label><textarea name="address" class="form-control" rows="2"></textarea></div>
            <div class="form-group"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="2"></textarea></div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeModal('editEventModal')">Cancel</button>
            <button type="submit" class="btn btn-primary">Update Event</button>
        </div>
        </form>
    </div>
</div>

<script>
function populateEditEvent(data) {
    const modal = document.getElementById('editEventModal');
    document.getElementById('edit_event_id').value = data.event_id;
    document.getElementById('edit_is_online').checked = data.is_online == 1;
    ['event_name','event_type','description','event_date','event_time','end_date',
     'venue','address','meeting_link','max_capacity','registration_fee','organizer','status']
        .forEach(key => {
            const el = modal.querySelector('[name="' + key + '"]');
            if (el) el.value = data[key] ?? '';
        });
    openModal('editEventModal');
}
</script>

<?php require_once 'partials/footer.php'; ?>
