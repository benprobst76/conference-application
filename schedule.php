<?php
declare(strict_types=1);
$title = 'Schedule by Day';
require __DIR__ . '/partials/header.php';

$days = fetchAllRows('SELECT DISTINCT DATE FROM SESSION ORDER BY DATE');
$selectedDay = $_GET['day'] ?? '';
$sessions = [];
if ($selectedDay !== '') {
    $sessions = fetchAllRows(
        'SELECT s.NAME, s.DATE, s.StartTime, s.EndTime, s.CRNum, cr.NAME AS RoomName
         FROM SESSION s
         INNER JOIN ConferenceRoom cr ON cr.NUMBER = s.CRNum
         WHERE s.DATE = :day
         ORDER BY s.StartTime, s.NAME',
        ['day' => $selectedDay]
    );
}
?>
<h2>Conference Schedule by Day</h2>
<form method="get">
    <label>Conference day
        <select name="day" required>
            <option value="">Select day</option>
            <?php foreach ($days as $day): ?>
                <option value="<?= h($day['DATE']) ?>" <?= $selectedDay === $day['DATE'] ? 'selected' : '' ?>>
                    <?= h($day['DATE']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <button type="submit">View Schedule</button>
</form>

<?php
if ($selectedDay !== '') {
    renderTable($sessions, [
        'NAME' => 'Session',
        'DATE' => 'Date',
        'StartTime' => 'Start',
        'EndTime' => 'End',
        'CRNum' => 'Room #',
        'RoomName' => 'Room Name',
    ]);
}
require __DIR__ . '/partials/footer.php';
