<div class="noprint btn-row" style="margin-bottom:16px"><button class="btn btn-primary" type="button" data-print>🖨 Print transcript</button></div>
<section class="panel transcript">
  <h2>Academic transcript</h2>
  <p class="muted">Student Information System · issued <?= e(date('j F Y')) ?></p>
  <div class="info-grid" style="margin:18px 0">
    <div class="info-item"><span>Student</span><strong><?= e($profile['name']) ?></strong></div>
    <div class="info-item"><span>Student ID</span><strong><?= e($profile['student_number']) ?></strong></div>
    <div class="info-item"><span>Email</span><strong><?= e($profile['email']) ?></strong></div>
    <div class="info-item"><span>Department</span><strong><?= e($profile['department'] ?? '—') ?></strong></div>
    <div class="info-item"><span>Academic year</span><strong><?= e($profile['year_level'] ? 'Year ' . $profile['year_level'] : '—') ?></strong></div>
    <div class="info-item"><span>Cumulative GPA</span><strong><?= $gpa === null ? '—' : e(number_format($gpa, 2)) . ' / 4.00' ?></strong></div>
  </div>
  <?php if (!$rows): empty_state('No graded courses yet', 'Your transcript lists courses once your teachers have entered grades.'); else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Code</th><th>Course</th><th>Semester</th><th>Credits</th><th>Total</th><th>Grade</th><th>Points</th></tr></thead>
    <tbody><?php foreach ($rows as $r): ?>
      <tr><td class="id-cell"><?= e($r['course_code']) ?></td><td><?= e($r['title']) ?></td><td><?= e($r['semester']) ?></td><td><?= e($r['credits']) ?></td><td><?= e($r['score']) ?></td><td class="grade-pill"><?= e($r['grade']) ?></td><td><?= e(number_format($r['points'], 1)) ?></td></tr>
    <?php endforeach ?></tbody>
  </table></div>
  <p style="margin-top:14px"><strong>Credits earned:</strong> <?= (int)$earned ?> &nbsp;·&nbsp; <strong>Cumulative GPA:</strong> <?= e(number_format((float)$gpa, 2)) ?></p>
  <?php endif ?>
</section>
