<?php
declare(strict_types=1);
$title = 'Job Listings';
require __DIR__ . '/partials/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'add') {
            $sponsor = trim($_POST['sponsor'] ?? '');
            $titleValue = trim($_POST['title'] ?? '');
            $city = trim($_POST['city'] ?? '');
            $province = strtoupper(trim($_POST['province'] ?? ''));
            $salary = (float) ($_POST['salary'] ?? 0);

            if ($sponsor === '' || $titleValue === '' || $city === '' || $province === '' || $salary <= 0) {
                throw new RuntimeException('Please provide valid sponsor, title, city, province, and salary.');
            }
            if (strlen($province) !== 2) {
                throw new RuntimeException('Province must be a 2-character code.');
            }

            $sponsorExists = fetchOneRow('SELECT NAME FROM SponsorCompany WHERE NAME = :name', ['name' => $sponsor]);
            if ($sponsorExists === null) {
                throw new RuntimeException('Selected sponsor company does not exist.');
            }

            executeStatement(
                'INSERT INTO JobAd (Sponsor, Title, City, Province, Salary)
                 VALUES (:sponsor, :title, :city, :province, :salary)',
                [
                    'sponsor' => $sponsor,
                    'title' => $titleValue,
                    'city' => $city,
                    'province' => $province,
                    'salary' => $salary,
                ]
            );
            setFlashMessage('success', 'Job ad added.');
        } elseif ($action === 'delete') {
            $sponsor = trim($_POST['delete_sponsor'] ?? '');
            $titleValue = trim($_POST['delete_title'] ?? '');
            $city = trim($_POST['delete_city'] ?? '');
            $province = trim($_POST['delete_province'] ?? '');
            if ($sponsor === '' || $titleValue === '' || $city === '' || $province === '') {
                throw new RuntimeException('Please select a valid job listing to delete.');
            }

            $job = fetchOneRow(
                'SELECT Sponsor FROM JobAd WHERE Sponsor = :sponsor AND Title = :title AND City = :city AND Province = :province',
                ['sponsor' => $sponsor, 'title' => $titleValue, 'city' => $city, 'province' => $province]
            );
            if ($job === null) {
                throw new RuntimeException('Selected job listing does not exist.');
            }

            executeStatement(
                'DELETE FROM JobAd
                 WHERE Sponsor = :sponsor AND Title = :title AND City = :city AND Province = :province',
                ['sponsor' => $sponsor, 'title' => $titleValue, 'city' => $city, 'province' => $province]
            );
            setFlashMessage('success', 'Job ad deleted.');
        }
    } catch (Throwable $e) {
        setFlashMessage('error', 'Job action failed: ' . $e->getMessage());
    }
    redirectTo('jobs.php');
}

$companies = fetchAllRows('SELECT NAME FROM SponsorCompany ORDER BY NAME');
$selectedCompany = $_GET['company'] ?? '';
$flash = pullFlashMessage();
$message = $flash !== null && $flash['type'] === 'success' ? $flash['text'] : null;
$error = $flash !== null && $flash['type'] === 'error' ? $flash['text'] : null;

$allJobs = fetchAllRows(
    'SELECT Sponsor, Title, City, Province, Salary
     FROM JobAd
     ORDER BY Sponsor, Title'
);
$companyJobs = [];
if ($selectedCompany !== '') {
    $companyJobs = fetchAllRows(
        'SELECT Sponsor, Title, City, Province, Salary
         FROM JobAd
         WHERE Sponsor = :company
         ORDER BY Title',
        ['company' => $selectedCompany]
    );
}
$jobOptions = fetchAllRows(
    'SELECT Sponsor, Title, City, Province
     FROM JobAd
     ORDER BY Sponsor, Title, City'
);
?>
<h2>Jobs by Company</h2>
<?php if ($message !== null): ?><p class="msg success"><?= h($message) ?></p><?php endif; ?>
<?php if ($error !== null): ?><p class="msg error"><?= h($error) ?></p><?php endif; ?>
<form method="get">
    <label>Company
        <select name="company" required>
            <option value="">Select company</option>
            <?php foreach ($companies as $company): ?>
                <option value="<?= h($company['NAME']) ?>" <?= $selectedCompany === $company['NAME'] ? 'selected' : '' ?>>
                    <?= h($company['NAME']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <button type="submit">View Company Jobs</button>
</form>

<?php if ($selectedCompany !== ''): ?>
    <?php renderTable($companyJobs, [
        'Sponsor' => 'Company',
        'Title' => 'Title',
        'City' => 'City',
        'Province' => 'Province',
        'Salary' => 'Salary',
    ]); ?>
<?php endif; ?>

<h2 id="add-job">Add Job Listing</h2>
<form method="post">
    <input type="hidden" name="action" value="add">
    <label>Company
        <select name="sponsor" required>
            <option value="">Select company</option>
            <?php foreach ($companies as $company): ?>
                <option value="<?= h($company['NAME']) ?>"><?= h($company['NAME']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Title
        <input type="text" name="title" required maxlength="30">
    </label>
    <label>City
        <input type="text" name="city" required maxlength="25">
    </label>
    <label>Province
        <input type="text" name="province" required maxlength="2" placeholder="ON">
    </label>
    <label>Salary
        <input type="number" name="salary" required min="1" step="0.01">
    </label>
    <button type="submit">Add Job</button>
</form>

<h2 id="delete-job">Delete Job Listing</h2>
<form method="post">
    <input type="hidden" name="action" value="delete">
    <label>Job listing
        <select name="delete_key" onchange="
            const selected = this.options[this.selectedIndex];
            document.getElementById('delete_sponsor').value = selected.dataset.sponsor || '';
            document.getElementById('delete_title').value = selected.dataset.title || '';
            document.getElementById('delete_city').value = selected.dataset.city || '';
            document.getElementById('delete_province').value = selected.dataset.province || '';
        " required>
            <option value="">Select job</option>
            <?php foreach ($jobOptions as $job): ?>
                <option
                    value="<?= h($job['Sponsor'] . '|' . $job['Title'] . '|' . $job['City'] . '|' . $job['Province']) ?>"
                    data-sponsor="<?= h($job['Sponsor']) ?>"
                    data-title="<?= h($job['Title']) ?>"
                    data-city="<?= h($job['City']) ?>"
                    data-province="<?= h($job['Province']) ?>"
                >
                    <?= h($job['Sponsor']) ?> - <?= h($job['Title']) ?> (<?= h($job['City']) ?>, <?= h($job['Province']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <input id="delete_sponsor" type="hidden" name="delete_sponsor">
    <input id="delete_title" type="hidden" name="delete_title">
    <input id="delete_city" type="hidden" name="delete_city">
    <input id="delete_province" type="hidden" name="delete_province">
    <button type="submit">Delete Job</button>
</form>

<h2>All Available Jobs</h2>
<?php renderTable($allJobs, [
    'Sponsor' => 'Company',
    'Title' => 'Title',
    'City' => 'City',
    'Province' => 'Province',
    'Salary' => 'Salary',
]); ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
