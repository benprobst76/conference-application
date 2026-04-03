<?php
declare(strict_types=1);
$title = 'Conference Intake';
require __DIR__ . '/partials/header.php';

$totals = fetchOneRow(
    'SELECT
        COALESCE((SELECT SUM(Fee) FROM Attendee), 0) AS RegistrationTotal,
        COALESCE((
            SELECT SUM(
                CASE Tier
                    WHEN \'Platinum\' THEN 5000
                    WHEN \'Gold\' THEN 2500
                    WHEN \'Silver\' THEN 1000
                    WHEN \'Bronze\' THEN 500
                    ELSE 0
                END
            )
            FROM SponsorCompany
        ), 0) AS SponsorshipTotal'
);
?>
<h2>Conference Intake Summary</h2>
<p>This report breaks total intake into registration and sponsorship amounts.</p>
<table>
    <thead>
    <tr>
        <th>Metric</th>
        <th>Amount</th>
    </tr>
    </thead>
    <tbody>
    <tr>
        <td>Total registration amount</td>
        <td><?= h(number_format((float) ($totals['RegistrationTotal'] ?? 0), 2)) ?></td>
    </tr>
    <tr>
        <td>Total sponsorship amount</td>
        <td><?= h(number_format((float) ($totals['SponsorshipTotal'] ?? 0), 2)) ?></td>
    </tr>
    </tbody>
</table>
<?php require __DIR__ . '/partials/footer.php'; ?>
