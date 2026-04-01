<?php
$pageTitle = 'Dashboard';
require_once 'db_connect.php';
require_once 'partials/header.php';

// Summary statistics using PDO
$total_alumni      = $pdo->query("SELECT COUNT(*) FROM alumni")->fetchColumn();
$total_employed    = $pdo->query("SELECT COUNT(DISTINCT alumni_id) FROM employment WHERE is_current = 1")->fetchColumn();
$total_events      = $pdo->query("SELECT COUNT(*) FROM event")->fetchColumn();
$total_participate = $pdo->query("SELECT COUNT(*) FROM event_participation")->fetchColumn();

// Recent alumni
$recent_alumni = $pdo->query("SELECT * FROM alumni ORDER BY created_at DESC LIMIT 5")->fetchAll();

// Upcoming events
$upcoming_events = $pdo->query("SELECT * FROM event WHERE status = 'Upcoming' ORDER BY event_date ASC LIMIT 5")->fetchAll();

// Employment breakdown
$emp_breakdown = $pdo->query("SELECT employment_type, COUNT(*) as cnt FROM employment WHERE is_current=1 GROUP BY employment_type")->fetchAll();
?>

<div class="page-header">
    <h1>Dashboard</h1>
    <p>Overview of the Alumni Information System</p>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon gold">🎓</div>
        <div>
            <div class="stat-value"><?= $total_alumni ?></div>
            <div class="stat-label">Total Alumni</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green">💼</div>
        <div>
            <div class="stat-value"><?= $total_employed ?></div>
            <div class="stat-label">Currently Employed</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue">📅</div>
        <div>
            <div class="stat-value"><?= $total_events ?></div>
            <div class="stat-label">Total Events</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon orange">✅</div>
        <div>
            <div class="stat-value"><?= $total_participate ?></div>
            <div class="stat-label">Participations</div>
        </div>
    </div>
</div>

<div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; flex-wrap:wrap;">

    <!-- Recent Alumni -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">Recent Alumni</span>
            <a href="alumni.php" class="btn btn-secondary btn-sm">View All</a>
        </div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Degree</th>
                        <th>Year</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!empty($recent_alumni)): ?>
                    <?php foreach ($recent_alumni as $a): ?>
                    <tr>
                        <td><?= htmlspecialchars($a['first_name'] . ' ' . $a['last_name']) ?></td>
                        <td><?= htmlspecialchars($a['major'] ?? $a['degree']) ?></td>
                        <td><span class="badge badge-gold"><?= $a['graduation_year'] ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="3" style="text-align:center; color:var(--text-muted);">No records found</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Upcoming Events -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">Upcoming Events</span>
            <a href="events.php" class="btn btn-secondary btn-sm">View All</a>
        </div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Event</th>
                        <th>Date</th>
                        <th>Type</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!empty($upcoming_events)): ?>
                    <?php foreach ($upcoming_events as $e): ?>
                    <tr>
                        <td><?= htmlspecialchars($e['event_name']) ?></td>
                        <td><?= date('M j, Y', strtotime($e['event_date'])) ?></td>
                        <td><span class="badge badge-info"><?= htmlspecialchars($e['event_type']) ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="3" style="text-align:center; color:var(--text-muted);">No upcoming events</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Employment Breakdown -->
    <div class="card" style="grid-column: span 2;">
        <div class="card-header">
            <span class="card-title">Current Employment Breakdown</span>
        </div>
        <div style="display:flex; gap:12px; flex-wrap:wrap;">
        <?php
        $badge_map = [
            'Full-time'     => 'badge-success',
            'Part-time'     => 'badge-warning',
            'Contract'      => 'badge-info',
            'Freelance'     => 'badge-gold',
            'Self-employed' => 'badge-gold',
            'Unemployed'    => 'badge-danger',
        ];
        foreach ($emp_breakdown as $r):
            $cls = $badge_map[$r['employment_type']] ?? 'badge-neutral';
        ?>
            <div class="stat-card" style="flex:1; min-width:160px;">
                <div>
                    <div class="stat-value"><?= $r['cnt'] ?></div>
                    <div class="stat-label"><?= htmlspecialchars($r['employment_type']) ?></div>
                </div>
            </div>
        <?php endforeach; ?>
        </div>
    </div>
</div>

<?php require_once 'partials/footer.php'; ?>
