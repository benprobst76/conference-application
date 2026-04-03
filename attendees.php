<?php
declare(strict_types=1);
$title = 'Attendees';
require __DIR__ . '/partials/header.php';

$allowedTypes = ['Student', 'Professional', 'Sponsor'];
$typeFilter = $_GET['type'] ?? '';
$nameFilter = trim($_GET['name'] ?? '');
$sponsorFilter = $_GET['sponsor'] ?? '';
$editAttendeeId = (int) ($_GET['edit_id'] ?? 0);

if ($typeFilter !== '' && !in_array($typeFilter, $allowedTypes, true)) {
    $typeFilter = '';
}

$roomsById = [];
$companiesByName = [];
$rooms = fetchAllRows('SELECT NUMBER, Beds FROM HotelRoom ORDER BY NUMBER');
$sponsorCompanies = fetchAllRows('SELECT NAME FROM SponsorCompany ORDER BY NAME');
foreach ($rooms as $room) {
    $roomsById[(int) $room['NUMBER']] = true;
}
foreach ($sponsorCompanies as $company) {
    $companiesByName[$company['NAME']] = true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'add') {
            $id = (int) ($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $type = $_POST['type'] ?? '';
            $room = (int) ($_POST['room'] ?? 0);
            $sponsor = trim($_POST['sponsor'] ?? '');

            if ($id <= 0 || $name === '' || !in_array($type, $allowedTypes, true)) {
                throw new RuntimeException('Please provide a valid attendee ID, name, and type.');
            }

            $hrNum = null;
            $sponsorCompany = null;
            if ($type === 'Student') {
                if ($room <= 0) {
                    throw new RuntimeException('Student attendees must have a hotel room selected.');
                }
                if (!isset($roomsById[$room])) {
                    throw new RuntimeException('Selected hotel room does not exist.');
                }
                $hrNum = $room;
            } elseif ($type === 'Sponsor') {
                if ($sponsor === '') {
                    throw new RuntimeException('Sponsor attendees must have a sponsor company selected.');
                }
                if (!isset($companiesByName[$sponsor])) {
                    throw new RuntimeException('Selected sponsor company does not exist.');
                }
                $sponsorCompany = $sponsor;
            }

            executeStatement(
                'INSERT INTO Attendee (ID, NAME, TYPE, HRNum, SponsorCompany)
                 VALUES (:id, :name, :type, :hrnum, :sponsor)',
                [
                    'id' => $id,
                    'name' => $name,
                    'type' => $type,
                    'hrnum' => $hrNum,
                    'sponsor' => $sponsorCompany,
                ]
            );
            setFlashMessage('success', 'Attendee added successfully.');
        } elseif ($action === 'edit') {
            $id = (int) ($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $room = (int) ($_POST['room'] ?? 0);
            $sponsor = trim($_POST['sponsor'] ?? '');
            $current = fetchOneRow('SELECT TYPE FROM Attendee WHERE ID = :id', ['id' => $id]);
            if ($current === null) {
                throw new RuntimeException('Selected attendee does not exist.');
            }
            if ($name === '') {
                throw new RuntimeException('Please provide a name.');
            }

            $type = $current['TYPE'];
            $hrNum = null;
            $sponsorCompany = null;

            if ($type === 'Student') {
                if ($room <= 0) {
                    throw new RuntimeException('Student attendees must have a hotel room selected.');
                }
                if (!isset($roomsById[$room])) {
                    throw new RuntimeException('Selected hotel room does not exist.');
                }
                $hrNum = $room;
            } elseif ($type === 'Sponsor') {
                if ($sponsor === '' || !isset($companiesByName[$sponsor])) {
                    throw new RuntimeException('Please select a valid sponsor company.');
                }
                $sponsorCompany = $sponsor;
            }

            executeStatement(
                'UPDATE Attendee
                 SET NAME = :name, HRNum = :hrnum, SponsorCompany = :sponsor
                 WHERE ID = :id',
                [
                    'name' => $name,
                    'hrnum' => $hrNum,
                    'sponsor' => $sponsorCompany,
                    'id' => $id,
                ]
            );
            setFlashMessage('success', 'Attendee updated successfully.');
        }
    } catch (Throwable $e) {
        setFlashMessage('error', 'Unable to process attendee action: ' . $e->getMessage());
    }
    redirectTo('attendees.php');
}

$flash = pullFlashMessage();
$message = $flash !== null && $flash['type'] === 'success' ? $flash['text'] : null;
$error = $flash !== null && $flash['type'] === 'error' ? $flash['text'] : null;

$where = [];
$params = [];
if ($typeFilter !== '') {
    $where[] = 'TYPE = :type';
    $params['type'] = $typeFilter;
}
if ($nameFilter !== '') {
    $where[] = 'NAME LIKE :name';
    $params['name'] = '%' . $nameFilter . '%';
}
if ($sponsorFilter !== '') {
    $where[] = 'SponsorCompany = :sponsor';
    $params['sponsor'] = $sponsorFilter;
}
$whereClause = count($where) > 0 ? ('WHERE ' . implode(' AND ', $where)) : '';

$filteredAttendees = fetchAllRows(
    "SELECT ID, NAME, TYPE, HRNum, SponsorCompany
     FROM Attendee
     {$whereClause}
     ORDER BY TYPE, NAME",
    $params
);

$students = fetchAllRows(
    'SELECT ID, NAME, HRNum
     FROM Attendee
     WHERE TYPE = \'Student\'
     ORDER BY NAME'
);
$professionals = fetchAllRows(
    'SELECT ID, NAME
     FROM Attendee
     WHERE TYPE = \'Professional\'
     ORDER BY NAME'
);
$sponsors = fetchAllRows(
    'SELECT ID, NAME, SponsorCompany
     FROM Attendee
     WHERE TYPE = \'Sponsor\'
     ORDER BY NAME'
);

$editableAttendees = fetchAllRows('SELECT ID, NAME, TYPE, HRNum, SponsorCompany FROM Attendee ORDER BY NAME');
$editingAttendee = null;
if ($editAttendeeId > 0) {
    $editingAttendee = fetchOneRow(
        'SELECT ID, NAME, TYPE, HRNum, SponsorCompany FROM Attendee WHERE ID = :id',
        ['id' => $editAttendeeId]
    );
}
?>
<h2>Conference Attendees</h2>
<?php if ($message !== null): ?><p class="msg success"><?= h($message) ?></p><?php endif; ?>
<?php if ($error !== null): ?><p class="msg error"><?= h($error) ?></p><?php endif; ?>

<h3>Search and Filter</h3>
<form method="get">
    <label>Name contains
        <input type="text" name="name" value="<?= h($nameFilter) ?>" maxlength="40">
    </label>
    <label>Type
        <select name="type">
            <option value="">All types</option>
            <?php foreach ($allowedTypes as $type): ?>
                <option value="<?= h($type) ?>" <?= $typeFilter === $type ? 'selected' : '' ?>><?= h($type) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Sponsor company
        <select name="sponsor">
            <option value="">Any sponsor company</option>
            <?php foreach ($sponsorCompanies as $company): ?>
                <option value="<?= h($company['NAME']) ?>" <?= $sponsorFilter === $company['NAME'] ? 'selected' : '' ?>>
                    <?= h($company['NAME']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <button type="submit">Apply Filters</button>
    <a href="attendees.php">Clear</a>
</form>
<?php renderTable($filteredAttendees, [
    'ID' => 'ID',
    'NAME' => 'Name',
    'TYPE' => 'Type',
    'HRNum' => 'Hotel Room',
    'SponsorCompany' => 'Sponsor Company',
]); ?>

<h3>Students</h3>
<?php renderTable($students, ['ID' => 'ID', 'NAME' => 'Name', 'HRNum' => 'Hotel Room']); ?>

<h3>Professionals</h3>
<?php renderTable($professionals, ['ID' => 'ID', 'NAME' => 'Name']); ?>

<h3>Sponsors</h3>
<?php renderTable($sponsors, ['ID' => 'ID', 'NAME' => 'Name', 'SponsorCompany' => 'Sponsor Company']); ?>

<h3 id="edit-attendee">Edit Attendee</h3>
<form method="get">
    <label>Attendee
        <select name="edit_id" required>
            <option value="">Select attendee</option>
            <?php foreach ($editableAttendees as $attendee): ?>
                <option value="<?= h((string) $attendee['ID']) ?>" <?= $editAttendeeId === (int) $attendee['ID'] ? 'selected' : '' ?>>
                    <?= h((string) $attendee['ID']) ?> - <?= h($attendee['NAME']) ?> (<?= h($attendee['TYPE']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <button type="submit">Load Attendee</button>
</form>

<?php if ($editingAttendee !== null): ?>
<form method="post">
    <input type="hidden" name="action" value="edit">
    <input type="hidden" name="id" value="<?= h((string) $editingAttendee['ID']) ?>">
    <label>Name
        <input type="text" name="name" required maxlength="40" value="<?= h($editingAttendee['NAME']) ?>">
    </label>
    <?php if ($editingAttendee['TYPE'] === 'Student'): ?>
        <label>Hotel room
            <select name="room" required>
                <option value="">Select room</option>
                <?php foreach ($rooms as $room): ?>
                    <option value="<?= h((string) $room['NUMBER']) ?>" <?= (int) $editingAttendee['HRNum'] === (int) $room['NUMBER'] ? 'selected' : '' ?>>
                        <?= h((string) $room['NUMBER']) ?> (Beds: <?= h((string) $room['Beds']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
    <?php elseif ($editingAttendee['TYPE'] === 'Sponsor'): ?>
        <label>Sponsor company
            <select name="sponsor" required>
                <option value="">Select sponsor company</option>
                <?php foreach ($sponsorCompanies as $company): ?>
                    <option value="<?= h($company['NAME']) ?>" <?= $editingAttendee['SponsorCompany'] === $company['NAME'] ? 'selected' : '' ?>>
                        <?= h($company['NAME']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
    <?php endif; ?>
    <button type="submit">Update Attendee</button>
</form>
<?php endif; ?>

<h3 id="add-attendee">Add New Attendee</h3>
<p>For students, choose a hotel room if applicable. For sponsors, choose their sponsor company.</p>
<form method="post">
    <input type="hidden" name="action" value="add">
    <label>Attendee ID
        <input type="number" name="id" required>
    </label>
    <label>Name
        <input type="text" name="name" required maxlength="40">
    </label>
    <label>Type
        <select name="type" required>
            <option value="Student">Student</option>
            <option value="Professional">Professional</option>
            <option value="Sponsor">Sponsor</option>
        </select>
    </label>
    <label>Hotel room (students only)
        <select name="room">
            <option value="">Select room</option>
            <?php foreach ($rooms as $room): ?>
                <option value="<?= h((string) $room['NUMBER']) ?>">
                    <?= h((string) $room['NUMBER']) ?> (Beds: <?= h((string) $room['Beds']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Sponsor company (sponsor attendees only)
        <select name="sponsor">
            <option value="">None</option>
            <?php foreach ($sponsorCompanies as $company): ?>
                <option value="<?= h($company['NAME']) ?>"><?= h($company['NAME']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button type="submit">Add Attendee</button>
</form>
<?php require __DIR__ . '/partials/footer.php'; ?>
