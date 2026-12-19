<div class="welcome-row">
  <div><h2>Welcome back, <?= e(explode(' ', $user['name'])[0]) ?></h2>
  <p><?= e($role === 'admin' ? 'Here is what is happening across the university.' : ($role === 'teacher' ? 'Here is an overview of your courses.' : 'Here is your academic overview.')) ?></p></div>
</div>
<div class="stats-grid">
  <?php foreach ($stats as [$label, $value, $foot, $icon]): ?>
    <div class="stat-card">
      <div class="stat-top"><span><?= e($label) ?></span><div class="stat-icon"><?= $icon ?></div></div>
      <div class="stat-number"><?= e($value) ?></div>
      <div class="stat-foot"><?= e($foot) ?></div>
    </div>
  <?php endforeach ?>
</div>

<?php if ($role === 'admin'): ?>
<div class="dashboard-grid">
  <div>
    <section class="panel">
      <div class="panel-header"><h3>Recently added students</h3><a class="btn btn-secondary btn-small" href="app.php?page=students">View all</a></div>
      <?php if (!$recentStudents): empty_state('No students yet', 'Add the first student to get started.', 'app.php?page=students', 'Add student'); else: ?>
      <div class="table-wrap"><table>
        <thead><tr><th>Student</th><th>ID</th><th>Department</th><th>Status</th></tr></thead>
        <tbody><?php foreach ($recentStudents as $s): ?>
          <tr><td><div class="person"><div class="mini-avatar"><?= e(initials($s['name'])) ?></div><div><strong><?= e($s['name']) ?></strong><small><?= e($s['email']) ?></small></div></div></td>
          <td class="id-cell"><?= e($s['number']) ?></td><td><?= e($s['department'] ?? '—') ?></td><td><span class="status <?= e(strtolower($s['status'])) ?>"><?= e($s['status']) ?></span></td></tr>
        <?php endforeach ?></tbody>
      </table></div>
      <?php endif ?>
    </section>
    <section class="panel">
      <div class="panel-header"><h3>Pending enrollment requests</h3><a class="btn btn-secondary btn-small" href="app.php?page=enrollments">Open enrollments</a></div>
      <?php if (!$pending): empty_state('Nothing waiting', 'All enrollment requests have been decided.'); else: ?>
      <div class="table-wrap"><table>
        <thead><tr><th>Student</th><th>Course</th><th>Decision</th></tr></thead>
        <tbody><?php foreach ($pending as $r): ?>
          <tr><td><?= e($r['student']) ?></td><td><?= e($r['course_code'] . ' · ' . $r['title']) ?></td>
          <td><form method="post" class="action-group"><?= csrf_field() ?><input type="hidden" name="action" value="enrollment_status"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="return_to" value="dashboard">
            <button class="btn btn-primary btn-small" name="status" value="Approved">Approve</button><button class="btn btn-danger btn-small" name="status" value="Rejected">Reject</button></form></td></tr>
        <?php endforeach ?></tbody>
      </table></div>
      <?php endif ?>
    </section>
  </div>
  <aside class="panel">
    <div class="panel-header"><h3>Quick actions</h3></div>
    <div class="quick-grid">
      <a class="quick-action" href="app.php?page=students"><span class="qa-icon">🎓</span><strong>Add student</strong><small>Create a student record</small></a>
      <a class="quick-action" href="app.php?page=teachers"><span class="qa-icon">👨‍🏫</span><strong>Add teacher</strong><small>Create a teacher record</small></a>
      <a class="quick-action" href="app.php?page=courses"><span class="qa-icon">📚</span><strong>Create course</strong><small>Add to the catalog</small></a>
      <a class="quick-action" href="app.php?page=reports"><span class="qa-icon">📊</span><strong>View reports</strong><small>Summaries and CSV export</small></a>
    </div>
  </aside>
</div>

<?php elseif ($role === 'teacher'): ?>
<div class="dashboard-grid">
  <div>
    <section class="panel">
      <div class="panel-header"><div><h3>Today's schedule</h3><p><?= e(date('l, j F')) ?></p></div></div>
      <?php if (!$schedule): empty_state('No lectures today', 'Your courses have no class scheduled for today.'); else: foreach ($schedule as $c): ?>
        <div class="schedule-item"><span><strong><?= e($c['course_code']) ?></strong> · <?= e($c['title']) ?></span><span class="muted"><?= e($c['class_time'] ?? '') ?></span></div>
      <?php endforeach; endif ?>
    </section>
    <section class="panel">
      <div class="panel-header"><h3>Latest announcements</h3><a class="btn btn-secondary btn-small" href="app.php?page=announcements">Open</a></div>
      <?php if (!$announcements): empty_state('No announcements', 'Post one for your students.', 'app.php?page=announcements', 'New announcement'); else: foreach ($announcements as $a): ?>
        <div class="announcement-card"><h4><?= e($a['title']) ?></h4><p><?= e(mb_strimwidth($a['body'], 0, 140, '…')) ?></p><div class="announcement-meta"><span><?= e($a['creator'] ?? '') ?></span><span><?= e(substr($a['created_at'], 0, 10)) ?></span></div></div>
      <?php endforeach; endif ?>
    </section>
  </div>
  <aside class="panel">
    <div class="panel-header"><h3>Quick actions</h3></div>
    <div class="quick-grid">
      <a class="quick-action" href="app.php?page=grades"><span class="qa-icon">⭐</span><strong>Enter grades</strong><small>Midterm, coursework, final</small></a>
      <a class="quick-action" href="app.php?page=attendance"><span class="qa-icon">✅</span><strong>Take attendance</strong><small>Mark a lecture</small></a>
      <a class="quick-action" href="app.php?page=announcements"><span class="qa-icon">📢</span><strong>Announcement</strong><small>Write to your students</small></a>
      <a class="quick-action" href="app.php?page=courses"><span class="qa-icon">📚</span><strong>My courses</strong><small>Assigned courses</small></a>
    </div>
  </aside>
</div>

<?php else: ?>
<div class="dashboard-grid">
  <div>
    <section class="panel">
      <div class="panel-header"><h3>My courses</h3><a class="btn btn-secondary btn-small" href="app.php?page=my_courses">Details</a></div>
      <?php if (!$myCourses): empty_state('No enrolled courses yet', 'Browse the catalog and send a registration request.', 'app.php?page=courses', 'Register for a course'); else: ?>
      <div class="table-wrap"><table>
        <thead><tr><th>Course</th><th>Credits</th><th>Semester</th><th>Grade</th></tr></thead>
        <tbody><?php foreach ($myCourses as $c): ?>
          <tr><td><div class="course-name"><strong><?= e($c['title']) ?></strong><small><?= e($c['course_code']) ?></small></div></td><td><?= e($c['credits']) ?></td><td><?= e($c['semester']) ?></td><td class="grade-pill"><?= e($c['grade'] ?? '—') ?></td></tr>
        <?php endforeach ?></tbody>
      </table></div>
      <?php endif ?>
    </section>
    <section class="panel">
      <div class="panel-header"><h3>Latest announcements</h3><a class="btn btn-secondary btn-small" href="app.php?page=announcements">View all</a></div>
      <?php if (!$announcements): empty_state('No announcements', 'New announcements will appear here.'); else: foreach ($announcements as $a): ?>
        <div class="announcement-card"><h4><?= e($a['title']) ?></h4><p><?= e(mb_strimwidth($a['body'], 0, 140, '…')) ?></p><div class="announcement-meta"><span><?= e($a['course_code'] ?? 'All students') ?></span><span><?= e(substr($a['created_at'], 0, 10)) ?></span></div></div>
      <?php endforeach; endif ?>
    </section>
  </div>
  <aside class="panel">
    <div class="panel-header"><h3>Quick actions</h3></div>
    <div class="quick-grid">
      <a class="quick-action" href="app.php?page=courses"><span class="qa-icon">📚</span><strong>Register</strong><small>Browse the catalog</small></a>
      <a class="quick-action" href="app.php?page=grades"><span class="qa-icon">⭐</span><strong>Grades</strong><small>Marks and GPA</small></a>
      <a class="quick-action" href="app.php?page=attendance"><span class="qa-icon">✅</span><strong>Attendance</strong><small>Check your percentage</small></a>
      <a class="quick-action" href="app.php?page=transcript"><span class="qa-icon">📄</span><strong>Transcript</strong><small>View and print</small></a>
    </div>
  </aside>
</div>
<?php endif ?>
