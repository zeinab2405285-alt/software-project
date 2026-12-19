<section class="panel">
  <div class="panel-header"><div><h3>Add enrollment manually</h3><p>The same prerequisite, credit-limit and capacity rules apply.</p></div></div>
  <form method="post" class="form-grid">
    <?= csrf_field() ?><input type="hidden" name="action" value="add_enrollment"><input type="hidden" name="return_to" value="enrollments">
    <label>Student<select name="student_id" required><option value="">Choose a student</option>
      <?php foreach ($students as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name'] . ' (' . $s['number'] . ')') ?></option><?php endforeach ?></select></label>
    <label>Course<select name="course_id" required><option value="">Choose a course</option>
      <?php foreach ($courses as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['course_code'] . ' · ' . $c['title']) ?></option><?php endforeach ?></select></label>
    <div class="full"><button class="btn btn-primary" type="submit">Enroll student</button></div>
  </form>
</section>
<section class="panel">
  <div class="panel-header"><div><h3>Enrollment requests</h3><p><?= count($rows) ?> request<?= count($rows) === 1 ? '' : 's' ?></p></div></div>
  <form method="get" class="toolbar">
    <input type="hidden" name="page" value="enrollments">
    <select name="status" aria-label="Status"><option value="">All statuses</option>
      <?php foreach (['Pending', 'Approved', 'Rejected'] as $s): ?><option <?= $status === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach ?></select>
    <button class="btn btn-secondary" type="submit">Filter</button>
  </form>
  <?php if (!$rows): empty_state('No requests', 'Students\' registration requests will appear here.'); else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Student</th><th>Course</th><th>Credits</th><th>Requested</th><th>Status</th><th>Decision</th></tr></thead>
    <tbody><?php foreach ($rows as $r): ?>
      <tr><td><?= e($r['student']) ?> <small class="muted">(<?= e($r['student_number']) ?>)</small></td><td><?= e($r['course_code'] . ' · ' . $r['title']) ?></td><td><?= e($r['credits']) ?></td><td><?= e(substr($r['requested_at'], 0, 16)) ?></td>
      <td><span class="status <?= e(strtolower($r['status'])) ?>"><?= e($r['status']) ?></span></td>
      <td><?php if ($r['status'] === 'Pending'): ?>
        <form method="post" class="action-group"><?= csrf_field() ?><input type="hidden" name="action" value="enrollment_status"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="return_to" value="enrollments">
          <button class="btn btn-primary btn-small" name="status" value="Approved">Approve</button><button class="btn btn-danger btn-small" name="status" value="Rejected">Reject</button></form>
      <?php else: ?>—<?php endif ?></td></tr>
    <?php endforeach ?></tbody>
  </table></div>
  <?php endif ?>
</section>
