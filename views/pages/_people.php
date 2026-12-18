<?php
/** Admin management of students ($kind = 'student') or teachers ($kind = 'teacher'). Shares the scope of its includer. */
$isStudent = $kind === 'student';
$label = $isStudent ? 'student' : 'teacher';
$pageKey = $isStudent ? 'students' : 'teachers';
?>
<section class="panel">
  <div class="panel-header"><div><h3><?= $edit ? 'Edit ' : 'Add ' ?><?= e($label) ?></h3><?php if (!$edit): ?><p>New <?= e($label) ?> accounts need an @sis<?= e($label) ?>.edu email.</p><?php endif ?></div></div>
  <form method="post" class="form-grid">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save_person"><input type="hidden" name="kind" value="<?= e($label) ?>">
    <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>"><input type="hidden" name="return_to" value="<?= e($pageKey) ?>">
    <label>Full name<input name="name" required minlength="3" value="<?= e($edit['name'] ?? '') ?>"></label>
    <label>Email<input type="email" name="email" required placeholder="name@sis<?= e($label) ?>.edu" value="<?= e($edit['email'] ?? '') ?>"></label>
    <?php if (!$edit): ?><label>Initial password <span class="field-hint">(at least 8 characters)</span><input type="password" name="password" required minlength="8" autocomplete="new-password"></label><?php endif ?>
    <label>Department<select name="department_id"><option value="">Unassigned</option>
      <?php foreach ($departments as $d): ?><option value="<?= (int)$d['id'] ?>" <?= (int)($edit['department_id'] ?? 0) === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach ?></select></label>
    <?php if ($isStudent): ?>
      <label>Academic year<select name="year_level"><option value="">Choose</option>
        <?php for ($y = 1; $y <= 6; $y++): ?><option value="<?= $y ?>" <?= (int)($edit['year_level'] ?? 0) === $y ? 'selected' : '' ?>>Year <?= $y ?></option><?php endfor ?></select></label>
    <?php else: ?>
      <label>Specialty<input name="specialty" value="<?= e($edit['specialty'] ?? '') ?>"></label>
    <?php endif ?>
    <label>Phone<input name="phone" value="<?= e($edit['phone'] ?? '') ?>"></label>
    <label>Status<select name="status"><option <?= ($edit['status'] ?? 'Active') === 'Active' ? 'selected' : '' ?>>Active</option><option <?= ($edit['status'] ?? '') === 'Inactive' ? 'selected' : '' ?>>Inactive</option></select></label>
    <div class="full btn-row">
      <button class="btn btn-primary" type="submit">Save <?= e($label) ?></button>
      <?php if ($edit): ?><a class="btn btn-secondary" href="app.php?page=<?= e($pageKey) ?>">Cancel</a><?php endif ?>
    </div>
  </form>
</section>

<section class="panel">
  <div class="panel-header"><div><h3><?= $isStudent ? 'All students' : 'All teachers' ?></h3><p><?= count($rows) ?> record<?= count($rows) === 1 ? '' : 's' ?></p></div></div>
  <form method="get" class="toolbar">
    <input type="hidden" name="page" value="<?= e($pageKey) ?>">
    <div class="search-box"><span>🔍</span><input type="search" name="q" placeholder="Search by name, ID or email" value="<?= e($filters['q']) ?>" aria-label="Search"></div>
    <select name="department_id" aria-label="Department"><option value="">All departments</option>
      <?php foreach ($departments as $d): ?><option value="<?= (int)$d['id'] ?>" <?= $filters['department_id'] === (string)$d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach ?></select>
    <select name="status" aria-label="Status"><option value="">All statuses</option><option <?= $filters['status'] === 'Active' ? 'selected' : '' ?>>Active</option><option <?= $filters['status'] === 'Inactive' ? 'selected' : '' ?>>Inactive</option></select>
    <button class="btn btn-secondary" type="submit">Filter</button>
  </form>
  <?php if (!$rows): empty_state('No ' . $label . 's found', 'Change the filters or add a new ' . $label . ' above.'); else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>ID</th><th><?= e(ucfirst($label)) ?></th><th>Department</th><th><?= $isStudent ? 'Year' : 'Specialty' ?></th><th>Status</th><th>Actions</th></tr></thead>
    <tbody><?php foreach ($rows as $r): ?>
      <tr class="<?= $r['status'] === 'Inactive' ? 'is-inactive' : '' ?>">
        <td class="id-cell"><?= e($r['number']) ?></td>
        <td><div class="person"><div class="mini-avatar"><?= e(initials($r['name'])) ?></div><div><strong><?= e($r['name']) ?></strong><small><?= e($r['email']) ?></small></div></div></td>
        <td><?= e($r['department'] ?? '—') ?></td>
        <td><?= $isStudent ? e($r['year_level'] ? 'Year ' . $r['year_level'] : '—') : e($r['specialty'] ?: '—') ?></td>
        <td><span class="status <?= e(strtolower($r['status'])) ?>"><?= e($r['status']) ?></span></td>
        <td><div class="action-group">
          <a class="action-btn" href="app.php?page=<?= e($pageKey) ?>&edit=<?= (int)$r['id'] ?>">Edit</a>
          <form method="post" class="inline-form" data-confirm="Delete <?= e($r['name']) ?> and all related records? This cannot be undone.">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete_person"><input type="hidden" name="kind" value="<?= e($label) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="return_to" value="<?= e($pageKey) ?>">
            <button class="action-btn delete" type="submit">Delete</button></form>
        </div></td>
      </tr>
    <?php endforeach ?></tbody>
  </table></div>
  <?php endif ?>
</section>
