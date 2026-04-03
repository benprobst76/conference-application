<?php
declare(strict_types=1);
$title = 'Sub-committee Members';
require __DIR__ . '/partials/header.php';

$subcommittees = fetchAllRows('SELECT NAME FROM SubCommittee ORDER BY NAME');
$selected = $_GET['subcommittee'] ?? '';
$members = [];
if ($selected !== '') {
    $members = fetchAllRows(
        'SELECT m.ID, m.NAME
         FROM Membership ms
         INNER JOIN Member m ON m.ID = ms.MID
         WHERE ms.SCName = :sc
         ORDER BY m.NAME',
        ['sc' => $selected]
    );
}
?>
<h2>Sub-committee Members</h2>
<form method="get">
    <label>Sub-committee
        <select name="subcommittee" required>
            <option value="">Select sub-committee</option>
            <?php foreach ($subcommittees as $row): ?>
                <option value="<?= h($row['NAME']) ?>" <?= $selected === $row['NAME'] ? 'selected' : '' ?>>
                    <?= h($row['NAME']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <button type="submit">View Members</button>
</form>

<?php
if ($selected !== '') {
    renderTable($members, ['ID' => 'Member ID', 'NAME' => 'Member Name']);
}
require __DIR__ . '/partials/footer.php';
