<?php if ($role === 'admin'): ?>
<div class="report-cards">
  <div class="report-card"><span>Total courses</span><strong><?= (int)$summary['total'] ?></strong></div>
  <div class="report-card"><span>Active courses</span><strong><?= (int)$summary['active'] ?></strong></div>
  <div class="report-card"><span>Departments represented</span><strong><?= (int)$summary['departments'] ?></strong></div>
  <div class="report-card"><span>Total credit hours</span><strong><?= (int)$summary['credits'] ?></strong></div>
</div>
<section class="panel">
  <div class="panel-header"><h3><?= $edit ? 'Edit course' : 'Add course' ?></h3></div>
  <form method="post" class="form-grid cols-3">
    <?= csrf_field() ?><input type="hidden" name="action" value="save_course"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>"><input type="hidden" name="return_to" value="courses">
    <label>Course code<input name="course_code" required maxlength="30" value="<?= e($edit['course_code'] ?? '') ?>"></label>
    <label>Course name<input name="title" required maxlength="150" value="<?= e($edit['title'] ?? '') ?>"></label>
    <label>Instructor<select name="teacher_id"><option value="">Unassigned</option>
      <?php foreach ($teachers as $t): ?><option value="<?= (int)$t['id'] ?>" <?= (int)($edit['teacher_id'] ?? 0) === (int)$t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?></option><?php endforeach ?></select></label>
    <label>Department<select name="department_id"><option value="">Unassigned</option>
      <?php foreach ($departments as $d): ?><option value="<?= (int)$d['id'] ?>" <?= (int)($edit['department_id'] ?? 0) === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach ?></select></label>
    <label>Credit hours<input type="number" name="credits" min="1" max="10" required value="<?= e($edit['credits'] ?? 3) ?>"></label>
    <label>Capacity<input type="number" name="capacity" min="1" required value="<?= e($edit['capacity'] ?? 40) ?>"></label>
    <label>Semester<input name="semester" required value="<?= e($edit['semester'] ?? 'Fall 2026') ?>"></label>
    <label>Prerequisite<select name="prerequisite_id"><option value="">None</option>
      <?php foreach ($prereqOptions as $p): if ((int)$p['id'] === (int)($edit['id'] ?? 0)) continue; ?><option value="<?= (int)$p['id'] ?>" <?= (int)($edit['prerequisite_id'] ?? 0) === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['course_code'] . ' · ' . $p['title']) ?></option><?php endforeach ?></select></label>
    <label>Class day<select name="class_day"><option value="">Not scheduled</option>
      <?php foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $d): ?><option <?= ($edit['class_day'] ?? '') === $d ? 'selected' : '' ?>><?= $d ?></option><?php endforeach ?></select></label>
    <label>Class time<input name="class_time" maxlength="20" placeholder="10:00-11:30" value="<?= e($edit['class_time'] ?? '') ?>"></label>
    <label>Status<select name="status"><option <?= ($edit['status'] ?? 'Active') === 'Active' ? 'selected' : '' ?>>Active</option><option <?= ($edit['status'] ?? '') === 'Inactive' ? 'selected' : '' ?>>Inactive</option></select></label>
    <div class="full btn-row"><button class="btn btn-primary" type="submit">Save course</button><?php if ($edit): ?><a class="btn btn-secondary" href="app.php?page=courses">Cancel</a><?php endif ?></div>
  </form>
</section>
<section class="panel">
  <div class="panel-header"><div><h3>Course catalog</h3><p><?= count($rows) ?> course<?= count($rows) === 1 ? '' : 's' ?></p></div></div>
  <form method="get" class="toolbar">
    <input type="hidden" name="page" value="courses">
    <div class="search-box"><span>🔍</span><input type="search" name="q" placeholder="Search code, name or instructor" value="<?= e($filters['q']) ?>" aria-label="Search"></div>
    <select name="department_id" aria-label="Department"><option value="">All departments</option>
      <?php foreach ($departments as $d): ?><option value="<?= (int)$d['id'] ?>" <?= $filters['department_id'] === (string)$d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach ?></select>
    <select name="status" aria-label="Status"><option value="">All statuses</option><option <?= $filters['status'] === 'Active' ? 'selected' : '' ?>>Active</option><option <?= $filters['status'] === 'Inactive' ? 'selected' : '' ?>>Inactive</option></select>
    <button class="btn btn-secondary" type="submit">Filter</button>
  </form>
  <?php if (!$rows): empty_state('No courses found', 'Change the filters or add a course above.'); else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Code</th><th>Course</th><th>Instructor</th><th>Department</th><th>Credits</th><th>Seats</th><th>Semester</th><th>Prerequisite</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody><?php foreach ($rows as $r): ?>
      <tr class="<?= $r['status'] === 'Inactive' ? 'is-inactive' : '' ?>">
        <td class="id-cell"><?= e($r['course_code']) ?></td><td><?= e($r['title']) ?></td><td><?= e($r['teacher'] ?? 'Unassigned') ?></td><td><?= e($r['department'] ?? '—') ?></td>
        <td><?= e($r['credits']) ?></td><td><?= (int)$r['enrolled'] ?> / <?= (int)$r['capacity'] ?></td><td><?= e($r['semester']) ?></td><td><?= e($r['prereq_code'] ?? '—') ?></td>
        <td><span class="status <?= e(strtolower($r['status'])) ?>"><?= e($r['status']) ?></span></td>
        <td><div class="action-group">
          <a class="action-btn" href="app.php?page=courses&edit=<?= (int)$r['id'] ?>">Edit</a>
          <form method="post" class="inline-form" data-confirm="Delete course <?= e($r['course_code']) ?> and its enrollments, grades and attendance?">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete_course"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="return_to" value="courses"><button class="action-btn delete" type="submit">Delete</button></form>
        </div></td>
      </tr>
    <?php endforeach ?></tbody>
  </table></div>
  <?php endif ?>
</section>

<?php elseif ($role === 'teacher'): ?>
<section class="panel">
  <div class="panel-header"><div><h3>Courses assigned to me</h3><p><?= count($rows) ?> course<?= count($rows) === 1 ? '' : 's' ?></p></div></div>
  <?php if (!$rows): empty_state('No courses assigned', 'Ask the administrator to assign courses to you.'); else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Code</th><th>Course</th><th>Semester</th><th>Credits</th><th>Students</th><th>Schedule</th><th>Shortcuts</th></tr></thead>
    <tbody><?php foreach ($rows as $r): ?>
      <tr><td class="id-cell"><?= e($r['course_code']) ?></td><td><?= e($r['title']) ?></td><td><?= e($r['semester']) ?></td><td><?= e($r['credits']) ?></td><td><?= (int)$r['enrolled'] ?> / <?= (int)$r['capacity'] ?></td>
      <td><?= e(trim(($r['class_day'] ?? '') . ' ' . ($r['class_time'] ?? '')) ?: '—') ?></td>
      <td><div class="action-group"><a class="action-btn" href="app.php?page=students&course=<?= (int)$r['id'] ?>">Students</a><a class="action-btn" href="app.php?page=grades&course=<?= (int)$r['id'] ?>">Grades</a><a class="action-btn" href="app.php?page=attendance&course=<?= (int)$r['id'] ?>">Attendance</a></div></td></tr>
    <?php endforeach ?></tbody>
  </table></div>
  <?php endif ?>
</section>

<?php else: $max = \SIS\Services\EnrollmentPolicy::MAX_CREDITS; ?>
<div class="welcome-row">
  <div><h2>Course registration</h2><p>Send a request; the administrator approves or rejects it.</p></div>
  <div class="credit-meter <?= $creditsUsed >= $max ? 'full' : '' ?>" title="Approved and pending credit hours">
    <span>Credits <?= (int)$creditsUsed ?> / <?= $max ?></span>
    <div class="bar-track"><div class="bar-fill" style="width:<?= min(100, round($creditsUsed / $max * 100)) ?>%"></div></div>
  </div>
</div>
<section class="panel">
  <form method="get" class="toolbar">
    <input type="hidden" name="page" value="courses">
    <div class="search-box"><span>🔍</span><input type="search" name="q" placeholder="Search by code, name or instructor" value="<?= e($filters['q']) ?>" aria-label="Search courses"></div>
    <select name="department_id" aria-label="Department"><option value="">All departments</option>
      <?php foreach ($departments as $d): ?><option value="<?= (int)$d['id'] ?>" <?= $filters['department_id'] === (string)$d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach ?></select>
    <button class="btn btn-secondary" type="submit">Search</button>
  </form>
  <?php if (!$rows): empty_state('No courses found', 'Try a different search or department.'); else: ?>
  <div class="course-grid">
    <?php foreach ($rows as $r): ?>
      <article class="course-card">
        <div><span class="code"><?= e($r['course_code']) ?></span><h4><?= e($r['title']) ?></h4></div>
        <dl>
          <dt>Instructor</dt><dd><?= e($r['teacher'] ?? 'To be announced') ?></dd>
          <dt>Department</dt><dd><?= e($r['department'] ?? '—') ?></dd>
          <dt>Credit hours</dt><dd><?= e($r['credits']) ?></dd>
          <dt>Semester</dt><dd><?= e($r['semester']) ?></dd>
          <dt>Prerequisite</dt><dd><?= e($r['prereq_code'] ? $r['prereq_code'] . ' · ' . $r['prereq_title'] : 'None') ?></dd>
          <dt>Seats</dt><dd><?= (int)$r['enrolled'] ?> / <?= (int)$r['capacity'] ?></dd>
        </dl>
        <?php if ($r['my_status'] === 'Approved'): ?>
          <span class="status approved">Enrolled</span>
        <?php elseif ($r['my_status'] === 'Pending'): ?>
          <span class="status pending">Request pending</span>
        <?php else: ?>
          <?php if ($r['my_status'] === 'Rejected'): ?><span class="status rejected">Previous request rejected</span><?php endif ?>
          <form method="post" data-confirm="Send a registration request for <?= e($r['course_code'] . ' · ' . $r['title']) ?> (<?= (int)$r['credits'] ?> credit hours) to the administrator?">
            <?= csrf_field() ?><input type="hidden" name="action" value="enroll"><input type="hidden" name="course_id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="return_to" value="courses">
            <button class="btn btn-primary" type="submit" style="width:100%"><?= $r['my_status'] === 'Rejected' ? 'Request again' : 'Register' ?></button>
          </form>
        <?php endif ?>
      </article>
    <?php endforeach ?>
  </div>
  <?php endif ?>
</section>
<?php endif ?>
