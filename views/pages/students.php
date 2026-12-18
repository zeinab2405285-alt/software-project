<?php if ($role === 'admin'): $kind = 'student'; require __DIR__ . '/_people.php'; else: ?>
<section class="panel">
  <div class="panel-header"><div><h3>Students of <?= $course ? e($course['course_code'] . ' · ' . $course['title']) : 'your courses' ?></h3><p><?= count($rows) ?> enrolled</p></div></div>
  <?php if (!$courses): empty_state('No courses assigned', 'Ask the administrator to assign courses to you.'); else: ?>
  <form method="get" class="toolbar">
    <input type="hidden" name="page" value="students">
    <select name="course" aria-label="Course"><?php foreach ($courses as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)$course['id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['course_code'] . ' · ' . $c['title']) ?></option><?php endforeach ?></select>
    <div class="search-box"><span>🔍</span><input type="search" name="q" placeholder="Search by student name" value="<?= e($q) ?>" aria-label="Search students"></div>
    <button class="btn btn-secondary" type="submit">Show</button>
  </form>
  <?php if (!$rows): empty_state('No students found', $q !== '' ? 'No student matches this name.' : 'No approved enrollments in this course yet.'); else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>ID</th><th>Student</th><th>Email</th><th>Total</th><th>Grade</th></tr></thead>
    <tbody><?php foreach ($rows as $r): ?>
      <tr><td class="id-cell"><?= e($r['student_number']) ?></td><td><?= e($r['student']) ?></td><td><?= e($r['email']) ?></td><td><?= e($r['score'] ?? '—') ?></td><td class="grade-pill"><?= e($r['grade'] ?? '—') ?></td></tr>
    <?php endforeach ?></tbody>
  </table></div>
  <?php endif; endif ?>
</section>
<?php endif ?>
