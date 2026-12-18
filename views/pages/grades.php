<?php if ($role === 'student'): ?>
<div class="stats-grid">
  <div class="stat-card"><div class="stat-top"><span>GPA</span><div class="stat-icon">⭐</div></div><div class="stat-number"><?= $gpa === null ? '—' : e(number_format($gpa, 2)) ?></div><div class="stat-foot">Out of 4.00</div></div>
  <div class="stat-card"><div class="stat-top"><span>Graded courses</span><div class="stat-icon">📝</div></div><div class="stat-number"><?= (int)$graded ?></div><div class="stat-foot">Of <?= count($rows) ?> enrolled</div></div>
  <div class="stat-card"><div class="stat-top"><span>Credits earned</span><div class="stat-icon">🎓</div></div><div class="stat-number"><?= (int)$earned ?></div><div class="stat-foot">From passed courses</div></div>
  <div class="stat-card"><div class="stat-top"><span>Best grade</span><div class="stat-icon">🏆</div></div><div class="stat-number"><?= e($best ?? '—') ?></div><div class="stat-foot">Highest so far</div></div>
</div>
<section class="panel">
  <div class="panel-header"><h3>My grades</h3></div>
  <?php if (!$rows): empty_state('No courses yet', 'Grades appear here once you are enrolled in a course.', 'app.php?page=courses', 'Register for a course'); else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Course</th><th>Credits</th><th>Midterm /20</th><th>Coursework /30</th><th>Final /50</th><th>Total</th><th>Grade</th><th>Points</th><th>Status</th></tr></thead>
    <tbody><?php foreach ($rows as $r): ?>
      <tr><td><div class="course-name"><strong><?= e($r['title']) ?></strong><small><?= e($r['course_code']) ?></small></div></td><td><?= e($r['credits']) ?></td>
      <td><?= e($r['midterm'] ?? '—') ?></td><td><?= e($r['coursework'] ?? '—') ?></td><td><?= e($r['final_exam'] ?? '—') ?></td><td><?= e($r['score'] ?? '—') ?></td>
      <td class="grade-pill"><?= e($r['grade'] ?? '—') ?></td><td><?= $r['points'] === null ? '—' : e(number_format($r['points'], 1)) ?></td>
      <td><span class="status <?= $r['status'] === 'Passed' ? 'approved' : ($r['status'] === 'Failed' ? 'rejected' : 'pending') ?>"><?= e($r['status']) ?></span></td></tr>
    <?php endforeach ?></tbody>
  </table></div>
  <?php endif ?>
</section>

<?php else: ?>
<section class="panel">
  <div class="panel-header"><div><h3>Enter grades</h3><p>Midterm /20 + Coursework /30 + Final /50 = Total /100. All marks are required.</p></div></div>
  <?php if (!$courses): empty_state('No courses available', $role === 'teacher' ? 'Ask the administrator to assign courses to you.' : 'Create a course first.'); else: ?>
  <form method="get" class="toolbar">
    <input type="hidden" name="page" value="grades">
    <select name="course" aria-label="Course"><?php foreach ($courses as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)$course['id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['course_code'] . ' · ' . $c['title']) ?></option><?php endforeach ?></select>
    <button class="btn btn-secondary" type="submit">Show students</button>
  </form>
  <?php if (!$roster): empty_state('No enrolled students', 'Approved students of this course will be listed here.'); else: ?>
  <form method="post" id="marksForm">
    <?= csrf_field() ?><input type="hidden" name="action" value="save_marks"><input type="hidden" name="course_id" value="<?= (int)$course['id'] ?>"><input type="hidden" name="return_to" value="grades&course=<?= (int)$course['id'] ?>">
    <div class="table-wrap"><table>
      <thead><tr><th>ID</th><th>Student</th><th>Midterm /20</th><th>Coursework /30</th><th>Final /50</th><th>Total /100</th><th>Grade</th><th></th></tr></thead>
      <tbody><?php foreach ($roster as $r): $eid = (int)$r['enrollment_id']; ?>
        <tr data-marks>
          <td class="id-cell"><?= e($r['student_number']) ?></td><td><?= e($r['student']) ?></td>
          <?php foreach (['midterm' => 20, 'coursework' => 30, 'final_exam' => 50] as $field => $max):
              $value = $old['values'][$eid][$field] ?? $r[$field] ?? '';
              $bad = !empty($old['bad'][$eid][$field]); ?>
            <td><input class="mark-input <?= $bad ? 'invalid' : '' ?>" type="number" step="0.01" min="0" max="<?= $max ?>" data-max="<?= $max ?>" name="marks[<?= $eid ?>][<?= $field ?>]" value="<?= e($value) ?>" aria-label="<?= e($r['student'] . ' ' . $field) ?>"></td>
          <?php endforeach ?>
          <td class="total-cell" data-total><?= e($r['score'] ?? '—') ?></td>
          <td class="grade-pill"><?= e($r['grade'] ?? '—') ?></td>
          <td><?php if ($r['grade_id']): ?><button type="submit" form="delgrade-<?= (int)$r['grade_id'] ?>" class="action-btn delete">Clear</button><?php endif ?></td>
        </tr>
      <?php endforeach ?></tbody>
    </table></div>
    <div class="btn-row" style="margin-top:16px"><button class="btn btn-primary" type="submit">Save grades</button></div>
  </form>
  <?php foreach ($roster as $r): if ($r['grade_id']): ?>
    <form method="post" id="delgrade-<?= (int)$r['grade_id'] ?>" data-confirm="Remove the grade of <?= e($r['student']) ?>?" hidden>
      <?= csrf_field() ?><input type="hidden" name="action" value="delete_grade"><input type="hidden" name="id" value="<?= (int)$r['grade_id'] ?>"><input type="hidden" name="return_to" value="grades&course=<?= (int)$course['id'] ?>">
    </form>
  <?php endif; endforeach ?>
  <?php endif; endif ?>
</section>
<?php endif ?>
