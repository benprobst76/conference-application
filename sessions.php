<?php
declare(strict_types=1);
$title = 'Session Management';
require __DIR__ . '/partials/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $sessionName = trim($_POST['session_name'] ?? '');
        $day = $_POST['day'] ?? '';
        $startTime = $_POST['start_time'] ?? '';
        $endTime = $_POST['end_time'] ?? '';
        $room = (int) ($_POST['room'] ?? 0);
        if ($sessionName === '' || $day === '' || $startTime === '' || $endTime === '' || $room <= 0) {
            throw new RuntimeException('Please provide session, day, times, and room.');
        }
        if ($endTime <= $startTime) {
            throw new RuntimeException('End time must be later than start time.');
        }
        $sessionExists = fetchOneRow('SELECT NAME FROM SESSION WHERE NAME = :name', ['name' => $sessionName]);
        if ($sessionExists === null) {
            throw new RuntimeException('Selected session does not exist.');
        }
        $roomExists = fetchOneRow('SELECT NUMBER FROM ConferenceRoom WHERE NUMBER = :room', ['room' => $room]);
        if ($roomExists === null) {
            throw new RuntimeException('Selected room does not exist.');
        }
        $overlap = fetchOneRow(
            'SELECT NAME
             FROM SESSION
             WHERE DATE = :day
               AND CRNum = :room
               AND NAME <> :name
               AND :start_time < EndTime
               AND :end_time > StartTime
             LIMIT 1',
            [
                'day' => $day,
                'room' => $room,
                'name' => $sessionName,
                'start_time' => $startTime,
                'end_time' => $endTime,
            ]
        );
        if ($overlap !== null) {
            throw new RuntimeException('Room is already booked for an overlapping session time.');
        }

        executeStatement(
            'UPDATE SESSION
             SET DATE = :day, StartTime = :start_time, EndTime = :end_time, CRNum = :room
             WHERE NAME = :name',
            [
                'day' => $day,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'room' => $room,
                'name' => $sessionName,
            ]
        );
        setFlashMessage('success', 'Session updated.');
    } catch (Throwable $e) {
        setFlashMessage('error', 'Unable to update session: ' . $e->getMessage());
    }
    redirectTo('sessions.php');
}

$sessions = fetchAllRows(
    'SELECT NAME, DATE, StartTime, EndTime, CRNum
     FROM SESSION
     ORDER BY DATE, StartTime'
);
$rooms = fetchAllRows('SELECT NUMBER, NAME FROM ConferenceRoom ORDER BY NUMBER');
$flash = pullFlashMessage();
$message = $flash !== null && $flash['type'] === 'success' ? $flash['text'] : null;
$error = $flash !== null && $flash['type'] === 'error' ? $flash['text'] : null;
?>
<h2>Switch Session Day/Time/Location</h2>
<?php if ($message !== null): ?><p class="msg success"><?= h($message) ?></p><?php endif; ?>
<?php if ($error !== null): ?><p class="msg error"><?= h($error) ?></p><?php endif; ?>

<form method="post">
    <label>Session
        <select name="session_name" required>
            <option value="">Select session</option>
            <?php foreach ($sessions as $session): ?>
                <option value="<?= h($session['NAME']) ?>">
                    <?= h($session['NAME']) ?> (<?= h($session['DATE']) ?> <?= h($session['StartTime']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>New day
        <input type="date" name="day" required>
    </label>
    <label>New start time
        <input type="time" name="start_time" required>
    </label>
    <label>New end time
        <input type="time" name="end_time" required>
    </label>
    <label>New room
        <select name="room" required>
            <option value="">Select room</option>
            <?php foreach ($rooms as $room): ?>
                <option value="<?= h((string) $room['NUMBER']) ?>">
                    <?= h((string) $room['NUMBER']) ?> - <?= h($room['NAME']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <button type="submit">Update Session</button>
</form>

<h3>Current Sessions</h3>
<?php renderTable($sessions, [
    'NAME' => 'Session',
    'DATE' => 'Date',
    'StartTime' => 'Start',
    'EndTime' => 'End',
    'CRNum' => 'Room #',
]); ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
