<?php if ($role === 'student'): ?>
<div class="stats-grid">
  <div class="stat-card"><div class="stat-top"><span>Average attendance</span><div class="stat-icon">✅</div></div><div class="stat-number"><?= $overall === null ? '—' : e($overall) . '%' ?></div><div class="stat-foot">Minimum required: <?= \SIS\Services\Grading::MIN_ATTENDANCE ?>%</div></div>
</div>
<section class="panel">
  <div class="panel-header"><h3>My attendance</h3></div>
  <?php if (!$rows): empty_state('No courses yet', 'Attendance appears once you are enrolled in a course.', 'app.php?page=courses', 'Register for a course'); else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Course</th><th>Present</th><th>Late</th><th>Absent</th><th>Attendance</th><th>Status</th></tr></thead>
    <tbody><?php foreach ($rows as $r): ?>
      <tr class="<?= $r['at_risk'] ? 'alert-row' : '' ?>"><td><div class="course-name"><strong><?= e($r['title']) ?></strong><small><?= e($r['course_code']) ?></small></div></td>
      <td><?= (int)$r['present'] ?></td><td><?= (int)$r['late'] ?></td><td><?= (int)$r['absent'] ?></td>
      <td><?php if ($r['percent'] === null): ?>—<?php else: ?>
        <div class="bar-label"><span><?= e($r['percent']) ?>%</span></div><div class="bar-track" style="min-width:90px"><div class="bar-fill" style="width:<?= e($r['percent']) ?>%;<?= $r['at_risk'] ? 'background:var(--red)' : '' ?>"></div></div><?php endif ?></td>
      <td><?php if ($r['percent'] === null): ?><span class="status pending">No lectures yet</span><?php elseif ($r['at_risk']): ?><span class="status rejected">Below <?= \SIS\Services\Grading::MIN_ATTENDANCE ?>% - at risk</span><?php else: ?><span class="status approved">Good</span><?php endif ?></td></tr>
    <?php endforeach ?></tbody>
  </table></div>
  <p class="field-hint" style="margin-top:12px">Late arrivals count as attended.</p>
  <?php endif ?>
</section>

<?php else: ?>
<section class="panel">
  <div class="panel-header"><div><h3>Take attendance</h3><p>Choose the course and the lecture date, then mark every student.</p></div></div>
  <?php if (!$courses): empty_state('No courses available', $role === 'teacher' ? 'Ask the administrator to assign courses to you.' : 'Create a course first.'); else: ?>
  <form method="get" class="toolbar">
    <input type="hidden" name="page" value="attendance">
    <select name="course" aria-label="Course"><?php foreach ($courses as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)$course['id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['course_code'] . ' · ' . $c['title']) ?></option><?php endforeach ?></select>
    <input type="date" name="date" value="<?= e($date) ?>" max="<?= date('Y-m-d') ?>" aria-label="Lecture date" style="width:auto">
    <button class="btn btn-secondary" type="submit">Load</button>
  </form>
  <?php if (!$roster): empty_state('No enrolled students', 'Approved students of this course will be listed here.'); else: ?>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="save_attendance"><input type="hidden" name="course_id" value="<?= (int)$course['id'] ?>"><input type="hidden" name="return_to" value="attendance&course=<?= (int)$course['id'] ?>&date=<?= e($date) ?>">
    <label style="max-width:220px;margin-bottom:16px">Lecture date<input type="date" name="attendance_date" value="<?= e($date) ?>" max="<?= date('Y-m-d') ?>" required></label>
    <?php if ($statuses): ?><p class="notice">Attendance was already recorded for this date; saving will update it.</p><?php endif ?>
    <div class="table-wrap"><table>
      <thead><tr><th>ID</th><th>Student</th><th>Present</th><th>Late</th><th>Absent</th></tr></thead>
      <tbody><?php foreach ($roster as $r): $eid = (int)$r['enrollment_id']; $current = $statuses[$eid] ?? 'Present'; ?>
        <tr><td class="id-cell"><?= e($r['student_number']) ?></td><td><?= e($r['student']) ?></td>
        <?php foreach (['Present', 'Late', 'Absent'] as $s): ?>
          <td><input type="radio" style="width:auto" name="status[<?= $eid ?>]" value="<?= $s ?>" <?= $current === $s ? 'checked' : '' ?> aria-label="<?= e($r['student'] . ' ' . $s) ?>"></td>
        <?php endforeach ?></tr>
      <?php endforeach ?></tbody>
    </table></div>
    <div class="btn-row" style="margin-top:16px"><button class="btn btn-primary" type="submit">Save attendance</button></div>
  </form>
  <?php endif ?>
  <?php endif ?>
</section>
<?php if ($courses && $history): ?>
<section class="panel">
  <div class="panel-header"><h3>Recorded lectures</h3></div>
  <div class="table-wrap"><table>
    <thead><tr><th>Date</th><th>Present</th><th>Late</th><th>Absent</th><th>Actions</th></tr></thead>
    <tbody><?php foreach ($history as $h): ?>
      <tr><td><?= e($h['attendance_date']) ?></td><td><?= (int)$h['present'] ?></td><td><?= (int)$h['late'] ?></td><td><?= (int)$h['absent'] ?></td>
      <td><div class="action-group"><a class="action-btn" href="app.php?page=attendance&course=<?= (int)$course['id'] ?>&date=<?= e($h['attendance_date']) ?>">Edit</a>
        <form method="post" class="inline-form" data-confirm="Delete the attendance of <?= e($h['attendance_date']) ?>?"><?= csrf_field() ?><input type="hidden" name="action" value="delete_lecture"><input type="hidden" name="course_id" value="<?= (int)$course['id'] ?>"><input type="hidden" name="attendance_date" value="<?= e($h['attendance_date']) ?>"><input type="hidden" name="return_to" value="attendance&course=<?= (int)$course['id'] ?>"><button class="action-btn delete" type="submit">Delete</button></form></div></td></tr>
    <?php endforeach ?></tbody>
  </table></div>
</section>
<?php endif ?>
<?php endif ?>
