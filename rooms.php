<?php
declare(strict_types=1);
$title = 'Students by Hotel Room';
require __DIR__ . '/partials/header.php';

$rooms = fetchAllRows('SELECT NUMBER, Beds FROM HotelRoom ORDER BY NUMBER');
$selectedRoom = $_GET['room'] ?? '';
$students = [];
if ($selectedRoom !== '') {
    $students = fetchAllRows(
        'SELECT ID, NAME
         FROM Attendee
         WHERE TYPE = \'Student\' AND HRNum = :room
         ORDER BY NAME',
        ['room' => $selectedRoom]
    );
}
?>
<h2>Students in Hotel Room</h2>
<form method="get">
    <label>Hotel room
        <select name="room" required>
            <option value="">Select room</option>
            <?php foreach ($rooms as $room): ?>
                <option value="<?= h((string) $room['NUMBER']) ?>" <?= $selectedRoom === (string) $room['NUMBER'] ? 'selected' : '' ?>>
                    <?= h((string) $room['NUMBER']) ?> (Beds: <?= h((string) $room['Beds']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <button type="submit">View Students</button>
</form>

<?php
if ($selectedRoom !== '') {
    renderTable($students, ['ID' => 'Student ID', 'NAME' => 'Student Name']);
}
require __DIR__ . '/partials/footer.php';
