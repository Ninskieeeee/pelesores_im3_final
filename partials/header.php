<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' — ' : '' ?>Alumni Information System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<nav class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon">🎓</div>
        <div class="brand-text">
            <span class="brand-title">Alumni</span>
            <span class="brand-sub">Information System</span>
        </div>
    </div>
    <ul class="nav-menu">
        <li class="nav-item">
            <a href="index.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : '' ?>">
                <span class="nav-icon">⊞</span> Dashboard
            </a>
        </li>
        <li class="nav-section">Records</li>
        <li class="nav-item">
            <a href="alumni.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'alumni.php' ? 'active' : '' ?>">
                <span class="nav-icon">👤</span> Alumni
            </a>
        </li>
        <li class="nav-item">
            <a href="employment.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'employment.php' ? 'active' : '' ?>">
                <span class="nav-icon">💼</span> Employment
            </a>
        </li>
        <li class="nav-section">Events</li>
        <li class="nav-item">
            <a href="events.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'events.php' ? 'active' : '' ?>">
                <span class="nav-icon">📅</span> Events
            </a>
        </li>
        <li class="nav-item">
            <a href="participation.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'participation.php' ? 'active' : '' ?>">
                <span class="nav-icon">✅</span> Participation
            </a>
        </li>
    </ul>
    <div class="sidebar-footer">
        <p>Alumni Affairs Office</p>
    </div>
</nav>

<div class="main-wrapper">
    <header class="topbar">
        <button class="menu-toggle" onclick="toggleSidebar()">&#9776;</button>
        <div class="topbar-title"><?= isset($pageTitle) ? htmlspecialchars($pageTitle) : 'Dashboard' ?></div>
        <div class="topbar-right">
            <span class="badge-date"><?= date('F j, Y') ?></span>
        </div>
    </header>
    <main class="main-content">
