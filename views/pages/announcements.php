<?php $canWrite = $role !== 'student'; ?>
<?php if ($canWrite): ?>
<section class="panel">
  <div class="panel-header"><div><h3>New announcement</h3><p><?= $role === 'teacher' ? 'Visible to your students.' : 'Choose who should see it.' ?></p></div></div>
  <form method="post" class="form-grid">
    <?= csrf_field() ?><input type="hidden" name="action" value="save_announcement"><input type="hidden" name="return_to" value="announcements">
    <label>Title<input name="title" required maxlength="180"></label>
    <label>Target course<select name="course_id"><option value=""><?= $role === 'teacher' ? 'All my students' : 'No specific course' ?></option>
      <?php foreach ($courseOptions as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['course_code'] . ' · ' . $c['title']) ?></option><?php endforeach ?></select></label>
    <?php if ($role === 'admin'): ?>
      <label>Audience<select name="audience"><option>All</option><option>Students</option><option>Teachers</option></select></label>
    <?php endif ?>
    <label>Status<select name="status"><option>Published</option><option>Draft</option></select></label>
    <label class="full">Message<textarea name="body" rows="3" required></textarea></label>
    <div class="full"><button class="btn btn-primary" type="submit">Publish</button></div>
  </form>
</section>
<?php endif ?>
<section class="panel">
  <div class="panel-header"><h3><?= $role === 'teacher' ? 'Announcements' : 'All announcements' ?></h3></div>
  <?php if (!$rows): empty_state('No announcements yet', $canWrite ? 'Write the first one above.' : 'New announcements will appear here.'); else: foreach ($rows as $r):
    $mine = $role === 'admin' || ($role === 'teacher' && (int)$r['created_by'] === (int)$user['id']); ?>
    <div class="announcement-card">
      <h4><?= e($r['title']) ?> <?php if ($r['status'] === 'Draft'): ?><span class="tag warn">Draft</span><?php endif ?></h4>
      <p><?= nl2br(e($r['body'])) ?></p>
      <div class="announcement-meta"><span><?= e($r['creator'] ?? 'System') ?> · <?= e($r['course_code'] ?? $r['audience']) ?></span><span><?= e(substr($r['created_at'], 0, 16)) ?></span></div>
      <?php if ($mine): ?>
      <details class="edit-details"><summary>Edit or delete</summary>
        <form method="post" class="form-grid">
          <?= csrf_field() ?><input type="hidden" name="action" value="save_announcement"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="return_to" value="announcements">
          <input type="hidden" name="course_id" value="<?= e($r['course_id'] ?? '') ?>">
          <label>Title<input name="title" required value="<?= e($r['title']) ?>"></label>
          <?php if ($role === 'admin'): ?><label>Audience<select name="audience"><?php foreach (['All', 'Students', 'Teachers'] as $a): ?><option <?= $r['audience'] === $a ? 'selected' : '' ?>><?= $a ?></option><?php endforeach ?></select></label><?php endif ?>
          <label>Status<select name="status"><option <?= $r['status'] === 'Published' ? 'selected' : '' ?>>Published</option><option <?= $r['status'] === 'Draft' ? 'selected' : '' ?>>Draft</option></select></label>
          <label class="full">Message<textarea name="body" rows="2" required><?= e($r['body']) ?></textarea></label>
          <div class="full btn-row"><button class="btn btn-secondary" type="submit">Update</button></div>
        </form>
        <form method="post" class="inline-form" style="margin-top:8px" data-confirm="Delete this announcement?">
          <?= csrf_field() ?><input type="hidden" name="action" value="delete_announcement"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="return_to" value="announcements"><button class="btn btn-danger btn-small" type="submit">Delete</button></form>
      </details>
      <?php endif ?>
    </div>
  <?php endforeach; endif ?>
</section>
