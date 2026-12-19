<?php $max = \SIS\Services\EnrollmentPolicy::MAX_CREDITS; ?>
<div class="welcome-row">
  <div><h2>My courses</h2><p>Approved courses and the status of every registration request.</p></div>
  <div class="credit-meter <?= $creditsUsed >= $max ? 'full' : '' ?>"><span>Credits <?= (int)$creditsUsed ?> / <?= $max ?></span><div class="bar-track"><div class="bar-fill" style="width:<?= min(100, round($creditsUsed / $max * 100)) ?>%"></div></div></div>
</div>
<section class="panel">
  <div class="panel-header"><h3>Enrolled courses</h3></div>
  <?php if (!$approved): empty_state('No approved courses yet', 'Register for a course and wait for the administrator to approve it.', 'app.php?page=courses', 'Register for a course'); else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Code</th><th>Course</th><th>Instructor</th><th>Credits</th><th>Semester</th></tr></thead>
    <tbody><?php foreach ($approved as $r): ?>
      <tr><td class="id-cell"><?= e($r['course_code']) ?></td><td><?= e($r['title']) ?></td><td><?= e($r['teacher'] ?? '—') ?></td><td><?= e($r['credits']) ?></td><td><?= e($r['semester']) ?></td></tr>
    <?php endforeach ?></tbody>
  </table></div>
  <?php endif ?>
</section>
<section class="panel">
  <div class="panel-header"><h3>Registration requests</h3></div>
  <?php if (!$requests): empty_state('No requests yet', 'Your registration requests will be listed here.'); else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Course</th><th>Credits</th><th>Requested</th><th>Status</th><th>Action</th></tr></thead>
    <tbody><?php foreach ($requests as $r): ?>
      <tr><td><?= e($r['course_code'] . ' · ' . $r['title']) ?></td><td><?= e($r['credits']) ?></td><td><?= e(substr($r['requested_at'], 0, 16)) ?></td>
      <td><span class="status <?= e(strtolower($r['status'])) ?>"><?= e($r['status']) ?></span></td>
      <td><?php if ($r['status'] === 'Pending'): ?>
        <form method="post" class="inline-form" data-confirm="Cancel your request for <?= e($r['course_code']) ?>?"><?= csrf_field() ?><input type="hidden" name="action" value="cancel_enrollment"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="return_to" value="my_courses"><button class="action-btn delete" type="submit">Cancel request</button></form>
      <?php elseif ($r['status'] === 'Rejected'): ?>
        <form method="post" class="inline-form" data-confirm="Send a new request for <?= e($r['course_code']) ?>?"><?= csrf_field() ?><input type="hidden" name="action" value="enroll"><input type="hidden" name="course_id" value="<?= (int)$r['course_id'] ?>"><input type="hidden" name="return_to" value="my_courses"><button class="action-btn" type="submit">Request again</button></form>
      <?php else: ?>—<?php endif ?></td></tr>
    <?php endforeach ?></tbody>
  </table></div>
  <?php endif ?>
</section>
