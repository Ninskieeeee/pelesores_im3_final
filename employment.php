<?php
$pageTitle = 'Employment';
require_once 'db_connect.php';

$msg      = '';
$msg_type = '';

// ── CREATE ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    try {
        $stmt = $pdo->prepare(
            "INSERT INTO employment
             (alumni_id, company_name, job_title, industry, employment_type,
              start_date, end_date, is_current, salary_range, location, description)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $is_current = isset($_POST['is_current']) ? 1 : 0;
        $stmt->execute([
            (int)$_POST['alumni_id'],
            trim($_POST['company_name']),
            trim($_POST['job_title']),
            trim($_POST['industry'])    ?: null,
            $_POST['employment_type'],
            $_POST['start_date'],
            $_POST['end_date']          ?: null,
            $is_current,
            trim($_POST['salary_range']) ?: null,
            trim($_POST['location'])     ?: null,
            trim($_POST['description'])  ?: null,
        ]);
        $msg      = 'Employment record added successfully!';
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
            "UPDATE employment
             SET alumni_id=?, company_name=?, job_title=?, industry=?, employment_type=?,
                 start_date=?, end_date=?, is_current=?, salary_range=?, location=?, description=?
             WHERE employment_id=?"
        );
        $is_current = isset($_POST['is_current']) ? 1 : 0;
        $stmt->execute([
            (int)$_POST['alumni_id'],
            trim($_POST['company_name']),
            trim($_POST['job_title']),
            trim($_POST['industry'])    ?: null,
            $_POST['employment_type'],
            $_POST['start_date'],
            $_POST['end_date']          ?: null,
            $is_current,
            trim($_POST['salary_range']) ?: null,
            trim($_POST['location'])     ?: null,
            trim($_POST['description'])  ?: null,
            (int)$_POST['employment_id'],
        ]);
        $msg      = 'Employment record updated successfully!';
        $msg_type = 'success';
    } catch (PDOException $e) {
        $msg      = 'Error: ' . $e->getMessage();
        $msg_type = 'danger';
    }
}

// ── DELETE ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    try {
        $stmt = $pdo->prepare("DELETE FROM employment WHERE employment_id = ?");
        $stmt->execute([(int)$_POST['employment_id']]);
        $msg      = 'Employment record deleted.';
        $msg_type = 'success';
    } catch (PDOException $e) {
        $msg      = 'Error: ' . $e->getMessage();
        $msg_type = 'danger';
    }
}

// ── READ ─────────────────────────────────────────────────
$search = trim($_GET['q'] ?? '');
if ($search) {
    $stmt = $pdo->prepare(
        "SELECT e.*, CONCAT(a.first_name,' ',a.last_name) AS alumni_name
         FROM employment e
         JOIN alumni a ON e.alumni_id = a.alumni_id
         WHERE CONCAT(a.first_name,' ',a.last_name,' ',e.company_name,' ',e.job_title) LIKE ?
         ORDER BY e.employment_id DESC"
    );
    $stmt->execute(['%' . $search . '%']);
} else {
    $stmt = $pdo->query(
        "SELECT e.*, CONCAT(a.first_name,' ',a.last_name) AS alumni_name
         FROM employment e
         JOIN alumni a ON e.alumni_id = a.alumni_id
         ORDER BY e.employment_id DESC"
    );
}
$emp_list = $stmt->fetchAll();

// Alumni dropdown list
$alumni_options = $pdo->query("SELECT alumni_id, CONCAT(first_name,' ',last_name) AS full_name FROM alumni ORDER BY first_name")->fetchAll();

require_once 'partials/header.php';
?>

<div class="page-header">
    <h1>Employment Records</h1>
    <p>Manage alumni employment history</p>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?= $msg_type ?>"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <form method="get" class="search-bar" style="margin:0;">
            <input type="text" name="q" class="form-control" placeholder="Search by name, company, title..." value="<?= htmlspecialchars($search) ?>">
            <button type="submit" class="btn btn-secondary btn-sm">Search</button>
            <?php if ($search): ?><a href="employment.php" class="btn btn-secondary btn-sm">Clear</a><?php endif; ?>
        </form>
        <button class="btn btn-primary" onclick="openModal('addEmpModal')">+ Add Employment</button>
    </div>

    <div class="table-responsive">
        <table id="empTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Alumni</th>
                    <th>Company</th>
                    <th>Job Title</th>
                    <th>Industry</th>
                    <th>Type</th>
                    <th>Start Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!empty($emp_list)): $i = 1; ?>
                <?php foreach ($emp_list as $e): ?>
                <tr>
                    <td><?= $i++ ?></td>
                    <td><?= htmlspecialchars($e['alumni_name']) ?></td>
                    <td><strong><?= htmlspecialchars($e['company_name']) ?></strong></td>
                    <td><?= htmlspecialchars($e['job_title']) ?></td>
                    <td><?= htmlspecialchars($e['industry'] ?? '—') ?></td>
                    <td><span class="badge badge-info"><?= htmlspecialchars($e['employment_type']) ?></span></td>
                    <td><?= date('M j, Y', strtotime($e['start_date'])) ?></td>
                    <td>
                        <?php if ($e['is_current']): ?>
                            <span class="badge badge-success">Current</span>
                        <?php else: ?>
                            <span class="badge badge-neutral">Past</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <button class="btn btn-secondary btn-sm"
                            onclick='populateEditEmp(<?= json_encode($e, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                            Edit
                        </button>
                        <form method="post" style="display:inline;" onsubmit="confirmDelete(this); return false;">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="employment_id" value="<?= $e['employment_id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="9"><div class="empty-state"><div class="empty-icon">💼</div><p>No employment records found.</p></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ── ADD MODAL ── -->
<div class="modal-overlay" id="addEmpModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title">Add Employment Record</span>
            <button class="modal-close" onclick="closeModal('addEmpModal')">×</button>
        </div>
        <form method="post">
        <input type="hidden" name="action" value="create">
        <div class="modal-body">
            <div class="form-grid">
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
                    <label class="form-label">Company Name *</label>
                    <input type="text" name="company_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Job Title *</label>
                    <input type="text" name="job_title" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Industry</label>
                    <input type="text" name="industry" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">Employment Type *</label>
                    <select name="employment_type" class="form-control" required>
                        <option value="">Select type</option>
                        <option>Full-time</option><option>Part-time</option><option>Contract</option>
                        <option>Freelance</option><option>Self-employed</option><option>Unemployed</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Start Date *</label>
                    <input type="date" name="start_date" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">End Date</label>
                    <input type="date" name="end_date" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">Salary Range</label>
                    <input type="text" name="salary_range" class="form-control" placeholder="e.g. 30,000 – 50,000">
                </div>
                <div class="form-group">
                    <label class="form-label">Location</label>
                    <input type="text" name="location" class="form-control">
                </div>
                <div class="form-group" style="display:flex; align-items:center; gap:10px; padding-top:24px;">
                    <input type="checkbox" name="is_current" id="add_is_current" value="1" style="width:18px; height:18px; accent-color:var(--gold);">
                    <label for="add_is_current" class="form-label" style="margin:0;">Currently working here</label>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="2"></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeModal('addEmpModal')">Cancel</button>
            <button type="submit" class="btn btn-primary">Save Record</button>
        </div>
        </form>
    </div>
</div>

<!-- ── EDIT MODAL ── -->
<div class="modal-overlay" id="editEmpModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title">Edit Employment Record</span>
            <button class="modal-close" onclick="closeModal('editEmpModal')">×</button>
        </div>
        <form method="post">
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="employment_id" id="edit_employment_id">
        <div class="modal-body">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Alumni *</label>
                    <select name="alumni_id" id="edit_alumni_id" class="form-control" required>
                        <?php foreach ($alumni_options as $a): ?>
                        <option value="<?= $a['alumni_id'] ?>"><?= htmlspecialchars($a['full_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label class="form-label">Company Name *</label><input type="text" name="company_name" class="form-control" required></div>
                <div class="form-group"><label class="form-label">Job Title *</label><input type="text" name="job_title" class="form-control" required></div>
                <div class="form-group"><label class="form-label">Industry</label><input type="text" name="industry" class="form-control"></div>
                <div class="form-group"><label class="form-label">Employment Type *</label>
                    <select name="employment_type" class="form-control" required>
                        <option>Full-time</option><option>Part-time</option><option>Contract</option>
                        <option>Freelance</option><option>Self-employed</option><option>Unemployed</option>
                    </select>
                </div>
                <div class="form-group"><label class="form-label">Start Date *</label><input type="date" name="start_date" class="form-control" required></div>
                <div class="form-group"><label class="form-label">End Date</label><input type="date" name="end_date" class="form-control"></div>
                <div class="form-group"><label class="form-label">Salary Range</label><input type="text" name="salary_range" class="form-control"></div>
                <div class="form-group"><label class="form-label">Location</label><input type="text" name="location" class="form-control"></div>
                <div class="form-group" style="display:flex; align-items:center; gap:10px; padding-top:24px;">
                    <input type="checkbox" name="is_current" id="edit_is_current" value="1" style="width:18px; height:18px; accent-color:var(--gold);">
                    <label for="edit_is_current" class="form-label" style="margin:0;">Currently working here</label>
                </div>
            </div>
            <div class="form-group"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="2"></textarea></div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeModal('editEmpModal')">Cancel</button>
            <button type="submit" class="btn btn-primary">Update Record</button>
        </div>
        </form>
    </div>
</div>

<script>
function populateEditEmp(data) {
    const modal = document.getElementById('editEmpModal');
    document.getElementById('edit_employment_id').value = data.employment_id;
    document.getElementById('edit_alumni_id').value     = data.alumni_id;
    document.getElementById('edit_is_current').checked  = data.is_current == 1;
    ['company_name','job_title','industry','employment_type','start_date','end_date','salary_range','location','description']
        .forEach(key => {
            const el = modal.querySelector('[name="' + key + '"]');
            if (el) el.value = data[key] ?? '';
        });
    openModal('editEmpModal');
}
</script>

<?php require_once 'partials/footer.php'; ?>
