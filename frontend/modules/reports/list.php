<?php

require_once '../includes/auth.php';

require_once '../includes/header.php';
require_once '../includes/navbar.php';
require_once '../includes/sidebar.php';

require_once '../services/ReportService.php';

$service = new ReportService();

$response = $service->getAll();

$reports = $response['data'] ?? [];

?>

<div class="content">

<h1 class="page-title">
Reports Dashboard
</h1>

<a href="generate.php">
    <button>
        Generate Report
    </button>
</a>

<div class="table-container">

<table>

<thead>

<tr>

<th>ID</th>
<th>Name</th>
<th>Type</th>
<th>Generated At</th>

</tr>

</thead>

<tbody>

<?php foreach ($reports as $report): ?>

<tr>

<td>

<?= htmlspecialchars(
$report['report_id']
?? ''
) ?>

</td>

<td>

<?= htmlspecialchars(
$report['report_name']
?? ''
) ?>

</td>

<td>

<?= htmlspecialchars(
$report['report_type']
?? ''
) ?>

</td>

<td>

<?= htmlspecialchars(
$report['generated_at']
?? ''
) ?>

</td>

</tr>

<?php endforeach; ?>

</tbody>

</table>

</div>

</div>

<?php require_once '../includes/footer.php'; ?>

