<div class="stats-grid">
  <?php foreach ($stats as [$label, $value]): ?>
    <div class="stat-card"><div class="stat-top"><span><?= e($label) ?></span></div><div class="stat-number"><?= e($value) ?></div></div>
  <?php endforeach ?>
</div>
<section class="panel">
  <div class="panel-header"><div><h3>Export data (CSV)</h3><p>Open the files in Excel or any spreadsheet program.</p></div></div>
  <div class="btn-row">
    <a class="btn btn-primary" href="app.php?export=students">Students CSV</a>
    <a class="btn btn-primary" href="app.php?export=enrollments">Enrollments CSV</a>
    <a class="btn btn-primary" href="app.php?export=academic">Academic summary CSV</a>
  </div>
</section>
<section class="panel">
  <div class="panel-header"><h3>Students by department</h3></div>
  <?php $max = max(1, ...array_map(static fn($r) => (int)$r['total'], $byDepartment ?: [['total' => 1]])); ?>
  <?php if (!$byDepartment): empty_state('No students', 'Add students to see this report.'); else: ?>
  <div class="bar-list"><?php foreach ($byDepartment as $r): ?>
    <div><div class="bar-label"><span><?= e($r['department']) ?></span><strong><?= (int)$r['total'] ?></strong></div><div class="bar-track"><div class="bar-fill" style="width:<?= round($r['total'] / $max * 100) ?>%"></div></div></div>
  <?php endforeach ?></div>
  <?php endif ?>
</section>
<section class="panel">
  <div class="panel-header"><h3>Enrollment summary</h3></div>
  <?php if (!$enrollmentSummary): empty_state('No courses', 'Create courses to see enrollments.'); else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Course</th><th>Capacity</th><th>Approved</th><th>Pending</th><th>Rejected</th></tr></thead>
    <tbody><?php foreach ($enrollmentSummary as $r): ?><tr><td><?= e($r['course_code'] . ' · ' . $r['title']) ?></td><td><?= (int)$r['capacity'] ?></td><td><?= (int)$r['approved'] ?></td><td><?= (int)$r['pending'] ?></td><td><?= (int)$r['rejected'] ?></td></tr><?php endforeach ?></tbody>
  </table></div>
  <?php endif ?>
</section>
<section class="panel">
  <div class="panel-header"><h3>Academic summary</h3></div>
  <?php if (!$academicSummary): empty_state('No data', 'Grades appear here once teachers enter them.'); else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Course</th><th>Graded students</th><th>Average total</th><th>Passed</th><th>Failed</th></tr></thead>
    <tbody><?php foreach ($academicSummary as $r): ?><tr><td><?= e($r['course_code'] . ' · ' . $r['title']) ?></td><td><?= (int)$r['graded'] ?></td><td><?= e($r['avg_score'] ?? '—') ?></td><td><?= (int)$r['passed'] ?></td><td><?= (int)$r['failed'] ?></td></tr><?php endforeach ?></tbody>
  </table></div>
  <?php endif ?>
</section>
