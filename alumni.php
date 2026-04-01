<?php
$pageTitle = 'Alumni';
require_once 'db_connect.php';

$msg      = '';
$msg_type = '';

// ── CREATE ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    try {
        $stmt = $pdo->prepare(
            "INSERT INTO alumni
             (student_id, first_name, last_name, middle_name, email, phone, address,
              gender, date_of_birth, degree, major, graduation_year, gpa)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            trim($_POST['student_id']),
            trim($_POST['first_name']),
            trim($_POST['last_name']),
            trim($_POST['middle_name'])     ?: null,
            trim($_POST['email']),
            trim($_POST['phone'])           ?: null,
            trim($_POST['address'])         ?: null,
            $_POST['gender'],
            $_POST['date_of_birth']         ?: null,
            trim($_POST['degree']),
            trim($_POST['major'])           ?: null,
            (int)$_POST['graduation_year'],
            $_POST['gpa'] !== '' ? (float)$_POST['gpa'] : null,
        ]);
        $msg      = 'Alumni record added successfully!';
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
            "UPDATE alumni
             SET student_id=?, first_name=?, last_name=?, middle_name=?, email=?,
                 phone=?, address=?, gender=?, date_of_birth=?, degree=?,
                 major=?, graduation_year=?, gpa=?
             WHERE alumni_id=?"
        );
        $stmt->execute([
            trim($_POST['student_id']),
            trim($_POST['first_name']),
            trim($_POST['last_name']),
            trim($_POST['middle_name'])     ?: null,
            trim($_POST['email']),
            trim($_POST['phone'])           ?: null,
            trim($_POST['address'])         ?: null,
            $_POST['gender'],
            $_POST['date_of_birth']         ?: null,
            trim($_POST['degree']),
            trim($_POST['major'])           ?: null,
            (int)$_POST['graduation_year'],
            $_POST['gpa'] !== '' ? (float)$_POST['gpa'] : null,
            (int)$_POST['alumni_id'],
        ]);
        $msg      = 'Alumni record updated successfully!';
        $msg_type = 'success';
    } catch (PDOException $e) {
        $msg      = 'Error: ' . $e->getMessage();
        $msg_type = 'danger';
    }
}

// ── DELETE ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    try {
        $stmt = $pdo->prepare("DELETE FROM alumni WHERE alumni_id = ?");
        $stmt->execute([(int)$_POST['alumni_id']]);
        $msg      = 'Alumni record deleted.';
        $msg_type = 'success';
    } catch (PDOException $e) {
        $msg      = 'Error: ' . $e->getMessage();
        $msg_type = 'danger';
    }
}

// ── READ / SEARCH ────────────────────────────────────────
$search = trim($_GET['q'] ?? '');
if ($search) {
    $stmt = $pdo->prepare(
        "SELECT * FROM alumni
         WHERE CONCAT(first_name,' ',last_name,' ',student_id,' ',email) LIKE ?
         ORDER BY created_at DESC"
    );
    $stmt->execute(['%' . $search . '%']);
} else {
    $stmt = $pdo->query("SELECT * FROM alumni ORDER BY created_at DESC");
}
$alumni_list = $stmt->fetchAll();

require_once 'partials/header.php';
?>

<div class="page-header">
    <h1>Alumni Records</h1>
    <p>Manage registered alumni information</p>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?= $msg_type ?>"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <form method="get" class="search-bar" style="margin:0;">
            <input type="text" name="q" class="form-control" placeholder="Search alumni..." value="<?= htmlspecialchars($search) ?>">
            <button type="submit" class="btn btn-secondary btn-sm">Search</button>
            <?php if ($search): ?><a href="alumni.php" class="btn btn-secondary btn-sm">Clear</a><?php endif; ?>
        </form>
        <button class="btn btn-primary" onclick="openModal('addAlumniModal')">+ Add Alumni</button>
    </div>

    <div class="table-responsive">
        <table id="alumniTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Student ID</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Degree / Major</th>
                    <th>Year</th>
                    <th>Gender</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!empty($alumni_list)): $i = 1; ?>
                <?php foreach ($alumni_list as $a): ?>
                <tr>
                    <td><?= $i++ ?></td>
                    <td><?= htmlspecialchars($a['student_id']) ?></td>
                    <td><strong><?= htmlspecialchars(
                        $a['first_name'] . ' ' .
                        ($a['middle_name'] ? $a['middle_name'][0] . '. ' : '') .
                        $a['last_name']
                    ) ?></strong></td>
                    <td><?= htmlspecialchars($a['email']) ?></td>
                    <td><?= htmlspecialchars($a['degree']) ?><?= $a['major'] ? ' – ' . htmlspecialchars($a['major']) : '' ?></td>
                    <td><span class="badge badge-gold"><?= $a['graduation_year'] ?></span></td>
                    <td><?= htmlspecialchars($a['gender']) ?></td>
                    <td>
                        <button class="btn btn-secondary btn-sm"
                            onclick='populateEdit("editAlumniModal", <?= json_encode($a, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                            Edit
                        </button>
                        <form method="post" style="display:inline;" onsubmit="confirmDelete(this); return false;">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="alumni_id" value="<?= $a['alumni_id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="8"><div class="empty-state"><div class="empty-icon">🎓</div><p>No alumni records found.</p></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ── ADD MODAL ── -->
<div class="modal-overlay" id="addAlumniModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title">Add Alumni</span>
            <button class="modal-close" onclick="closeModal('addAlumniModal')">×</button>
        </div>
        <form method="post">
        <input type="hidden" name="action" value="create">
        <div class="modal-body">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Student ID *</label>
                    <input type="text" name="student_id" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">First Name *</label>
                    <input type="text" name="first_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Middle Name</label>
                    <input type="text" name="middle_name" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">Last Name *</label>
                    <input type="text" name="last_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Email *</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Phone</label>
                    <input type="text" name="phone" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">Gender *</label>
                    <select name="gender" class="form-control" required>
                        <option value="">Select gender</option>
                        <option>Male</option><option>Female</option><option>Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Date of Birth</label>
                    <input type="date" name="date_of_birth" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">Degree *</label>
                    <input type="text" name="degree" class="form-control" required placeholder="e.g. Bachelor of Science">
                </div>
                <div class="form-group">
                    <label class="form-label">Major</label>
                    <input type="text" name="major" class="form-control" placeholder="e.g. Computer Science">
                </div>
                <div class="form-group">
                    <label class="form-label">Graduation Year *</label>
                    <input type="number" name="graduation_year" class="form-control" min="1950" max="2099" required>
                </div>
                <div class="form-group">
                    <label class="form-label">GPA</label>
                    <input type="number" name="gpa" class="form-control" step="0.01" min="0" max="5">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Address</label>
                <textarea name="address" class="form-control" rows="2"></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeModal('addAlumniModal')">Cancel</button>
            <button type="submit" class="btn btn-primary">Save Alumni</button>
        </div>
        </form>
    </div>
</div>

<!-- ── EDIT MODAL ── -->
<div class="modal-overlay" id="editAlumniModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title">Edit Alumni</span>
            <button class="modal-close" onclick="closeModal('editAlumniModal')">×</button>
        </div>
        <form method="post">
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="alumni_id" id="edit_alumni_id">
        <div class="modal-body">
            <div class="form-grid">
                <div class="form-group"><label class="form-label">Student ID *</label><input type="text" name="student_id" class="form-control" required></div>
                <div class="form-group"><label class="form-label">First Name *</label><input type="text" name="first_name" class="form-control" required></div>
                <div class="form-group"><label class="form-label">Middle Name</label><input type="text" name="middle_name" class="form-control"></div>
                <div class="form-group"><label class="form-label">Last Name *</label><input type="text" name="last_name" class="form-control" required></div>
                <div class="form-group"><label class="form-label">Email *</label><input type="email" name="email" class="form-control" required></div>
                <div class="form-group"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control"></div>
                <div class="form-group"><label class="form-label">Gender *</label>
                    <select name="gender" class="form-control" required>
                        <option>Male</option><option>Female</option><option>Other</option>
                    </select>
                </div>
                <div class="form-group"><label class="form-label">Date of Birth</label><input type="date" name="date_of_birth" class="form-control"></div>
                <div class="form-group"><label class="form-label">Degree *</label><input type="text" name="degree" class="form-control" required></div>
                <div class="form-group"><label class="form-label">Major</label><input type="text" name="major" class="form-control"></div>
                <div class="form-group"><label class="form-label">Graduation Year *</label><input type="number" name="graduation_year" class="form-control" min="1950" max="2099" required></div>
                <div class="form-group"><label class="form-label">GPA</label><input type="number" name="gpa" class="form-control" step="0.01" min="0" max="5"></div>
            </div>
            <div class="form-group"><label class="form-label">Address</label><textarea name="address" class="form-control" rows="2"></textarea></div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeModal('editAlumniModal')">Cancel</button>
            <button type="submit" class="btn btn-primary">Update Alumni</button>
        </div>
        </form>
    </div>
</div>

<script>
function populateEdit(modalId, data) {
    const modal = document.getElementById(modalId);
    document.getElementById('edit_alumni_id').value = data.alumni_id;
    for (const [key, val] of Object.entries(data)) {
        const el = modal.querySelector('[name="' + key + '"]');
        if (el) el.value = val ?? '';
    }
    openModal(modalId);
}
</script>

<?php require_once 'partials/footer.php'; ?>
