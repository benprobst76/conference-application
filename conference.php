<?php
declare(strict_types=1);
$title = 'Conference Home';
require __DIR__ . '/partials/header.php';

$kpis = fetchOneRow(
    'SELECT
        (SELECT COUNT(*) FROM Attendee) AS attendee_count,
        (SELECT COUNT(*) FROM SESSION) AS session_count,
        (SELECT COUNT(*) FROM SponsorCompany) AS sponsor_count,
        (SELECT COUNT(*) FROM JobAd) AS job_count'
);
?>
<h2>Organizer Dashboard</h2>
<p>Use this portal to run conference operations, view reports, and manage scheduling, attendees, and sponsors.</p>
<img class="hero" src="convention-centre.jpg" alt="Conference convention centre">

<div class="kpi-grid">
    <article class="kpi-card">
        <h3>Total Attendees</h3>
        <p><?= h((string) ($kpis['attendee_count'] ?? '0')) ?></p>
    </article>
    <article class="kpi-card">
        <h3>Total Sessions</h3>
        <p><?= h((string) ($kpis['session_count'] ?? '0')) ?></p>
    </article>
    <article class="kpi-card">
        <h3>Total Sponsors</h3>
        <p><?= h((string) ($kpis['sponsor_count'] ?? '0')) ?></p>
    </article>
    <article class="kpi-card">
        <h3>Total Job Ads</h3>
        <p><?= h((string) ($kpis['job_count'] ?? '0')) ?></p>
    </article>
</div>

<div class="grid-two">
    <section>
        <h3>Lookup and Reports</h3>
        <ul>
            <li><a href="committee.php">Sub-committee members</a></li>
            <li><a href="rooms.php">Students by hotel room</a></li>
            <li><a href="schedule.php">Schedule by day</a></li>
            <li><a href="sponsors.php">Sponsors and levels</a></li>
            <li><a href="jobs.php">Job listings</a></li>
            <li><a href="attendees.php">Attendee lists</a></li>
            <li><a href="finance.php">Conference intake totals</a></li>
        </ul>
    </section>
    <section>
        <h3>Management Actions</h3>
        <ul>
            <li><a href="attendees.php#add-attendee">Add attendee</a></li>
            <li><a href="attendees.php#edit-attendee">Edit attendee</a></li>
            <li><a href="sponsors.php#add-sponsor">Add sponsor company</a></li>
            <li><a href="sponsors.php#update-sponsor">Update sponsor tier</a></li>
            <li><a href="sponsors.php#delete-sponsor">Delete sponsor company and attendees</a></li>
            <li><a href="jobs.php#add-job">Add job listing</a></li>
            <li><a href="jobs.php#delete-job">Delete job listing</a></li>
            <li><a href="sessions.php">Switch session day/time/location</a></li>
        </ul>
    </section>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
