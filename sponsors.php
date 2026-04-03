<?php
declare(strict_types=1);
$title = 'Sponsors';
require __DIR__ . '/partials/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'add') {
            $name = trim($_POST['name'] ?? '');
            $tier = $_POST['tier'] ?? '';
            if ($name === '' || !in_array($tier, ['Platinum', 'Gold', 'Silver', 'Bronze'], true)) {
                throw new RuntimeException('Please provide a valid sponsor company name and tier.');
            }
            $existing = fetchOneRow('SELECT NAME FROM SponsorCompany WHERE NAME = :name', ['name' => $name]);
            if ($existing !== null) {
                throw new RuntimeException('Sponsor company already exists.');
            }
            executeStatement(
                'INSERT INTO SponsorCompany (NAME, Tier) VALUES (:name, :tier)',
                ['name' => $name, 'tier' => $tier]
            );
            setFlashMessage('success', 'Sponsor company added.');
        } elseif ($action === 'update_tier') {
            $name = trim($_POST['update_name'] ?? '');
            $tier = $_POST['update_tier'] ?? '';
            if ($name === '' || !in_array($tier, ['Platinum', 'Gold', 'Silver', 'Bronze'], true)) {
                throw new RuntimeException('Please select a valid sponsor company and tier.');
            }
            $existing = fetchOneRow('SELECT NAME FROM SponsorCompany WHERE NAME = :name', ['name' => $name]);
            if ($existing === null) {
                throw new RuntimeException('Selected sponsor company does not exist.');
            }
            executeStatement(
                'UPDATE SponsorCompany SET Tier = :tier WHERE NAME = :name',
                ['tier' => $tier, 'name' => $name]
            );
            setFlashMessage('success', 'Sponsor tier updated.');
        } elseif ($action === 'delete') {
            $name = trim($_POST['delete_name'] ?? '');
            if ($name === '') {
                throw new RuntimeException('Please select a sponsor company to delete.');
            }
            $existing = fetchOneRow('SELECT NAME FROM SponsorCompany WHERE NAME = :name', ['name' => $name]);
            if ($existing === null) {
                throw new RuntimeException('Selected sponsor company does not exist.');
            }
            $pdo = getPdo();
            $pdo->beginTransaction();
            executeStatement('DELETE FROM Attendee WHERE TYPE = \'Sponsor\' AND SponsorCompany = :name', ['name' => $name]);
            executeStatement('DELETE FROM SponsorCompany WHERE NAME = :name', ['name' => $name]);
            $pdo->commit();
            setFlashMessage('success', 'Sponsor company and associated sponsor attendees deleted.');
        }
    } catch (Throwable $e) {
        if (getPdo()->inTransaction()) {
            getPdo()->rollBack();
        }
        setFlashMessage('error', 'Operation failed: ' . $e->getMessage());
    }
    redirectTo('sponsors.php');
}

$sponsors = fetchAllRows('SELECT NAME, Tier, EmailLimit, EmailsSent FROM SponsorCompany ORDER BY NAME');
$selectedDelete = $_GET['delete_name'] ?? '';
$selectedUpdate = $_GET['update_name'] ?? '';
$selectedTier = $_GET['update_tier'] ?? '';
$flash = pullFlashMessage();
$message = $flash !== null && $flash['type'] === 'success' ? $flash['text'] : null;
$error = $flash !== null && $flash['type'] === 'error' ? $flash['text'] : null;
?>
<h2>Sponsors and Sponsorship Level</h2>
<?php if ($message !== null): ?><p class="msg success"><?= h($message) ?></p><?php endif; ?>
<?php if ($error !== null): ?><p class="msg error"><?= h($error) ?></p><?php endif; ?>

<?php renderTable($sponsors, [
    'NAME' => 'Company',
    'Tier' => 'Tier',
    'EmailLimit' => 'Email Limit',
    'EmailsSent' => 'Emails Sent',
]); ?>

<h3 id="add-sponsor">Add Sponsoring Company</h3>
<form method="post">
    <input type="hidden" name="action" value="add">
    <label>Company name
        <input type="text" name="name" required maxlength="20">
    </label>
    <label>Tier
        <select name="tier" required>
            <option value="Platinum">Platinum</option>
            <option value="Gold">Gold</option>
            <option value="Silver">Silver</option>
            <option value="Bronze">Bronze</option>
        </select>
    </label>
    <button type="submit">Add Sponsor</button>
</form>

<h3 id="update-sponsor">Update Sponsor Tier</h3>
<form method="post">
    <input type="hidden" name="action" value="update_tier">
    <label>Company
        <select name="update_name" required>
            <option value="">Select company</option>
            <?php foreach ($sponsors as $sponsor): ?>
                <option value="<?= h($sponsor['NAME']) ?>" <?= $selectedUpdate === $sponsor['NAME'] ? 'selected' : '' ?>>
                    <?= h($sponsor['NAME']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>New tier
        <select name="update_tier" required>
            <option value="Platinum" <?= $selectedTier === 'Platinum' ? 'selected' : '' ?>>Platinum</option>
            <option value="Gold" <?= $selectedTier === 'Gold' ? 'selected' : '' ?>>Gold</option>
            <option value="Silver" <?= $selectedTier === 'Silver' ? 'selected' : '' ?>>Silver</option>
            <option value="Bronze" <?= $selectedTier === 'Bronze' ? 'selected' : '' ?>>Bronze</option>
        </select>
    </label>
    <button type="submit">Update Tier</button>
</form>

<h3 id="delete-sponsor">Delete Sponsor Company and Associated Sponsor Attendees</h3>
<form method="post">
    <input type="hidden" name="action" value="delete">
    <label>Company
        <select name="delete_name" required>
            <option value="">Select company</option>
            <?php foreach ($sponsors as $sponsor): ?>
                <option value="<?= h($sponsor['NAME']) ?>" <?= $selectedDelete === $sponsor['NAME'] ? 'selected' : '' ?>><?= h($sponsor['NAME']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button type="submit">Delete Sponsor</button>
</form>
<?php require __DIR__ . '/partials/footer.php'; ?>
