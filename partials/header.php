<?php
declare(strict_types=1);
require_once __DIR__ . '/../db.php';
$title = $title ?? 'Conference Organizer';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($title) ?></title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
<header class="site-header">
    <h1>Conference Organizer Portal</h1>
    <nav>
        <a href="conference.php">Home</a>
        <a href="committee.php">Committees</a>
        <a href="rooms.php">Rooms</a>
        <a href="schedule.php">Schedule</a>
        <a href="sponsors.php">Sponsors</a>
        <a href="jobs.php">Jobs</a>
        <a href="attendees.php">Attendees</a>
        <a href="finance.php">Finance</a>
        <a href="sessions.php">Sessions</a>
    </nav>
</header>
<main>
