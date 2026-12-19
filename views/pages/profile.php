<?php $phone = $profile['student_phone'] ?? $profile['teacher_phone'] ?? ''; $number = $profile['student_number'] ?? $profile['teacher_number'] ?? null; ?>
<section class="panel">
  <div class="profile-head"><div class="person"><div class="mini-avatar"><?= e(initials($profile['name'])) ?></div><div><h2><?= e($profile['name']) ?></h2><span class="tag"><?= e(ucfirst($role)) ?></span></div></div></div>
  <div class="info-grid" style="margin-bottom:22px">
    <div class="info-item"><span>Email</span><strong><?= e($profile['email']) ?></strong></div>
    <div class="info-item"><span>Account number</span><strong><?= e($number ?? '—') ?></strong></div>
    <div class="info-item"><span>Department</span><strong><?= e($profile['department'] ?? '—') ?></strong></div>
    <?php if ($role === 'student'): ?><div class="info-item"><span>Academic year</span><strong><?= e($profile['year_level'] ? 'Year ' . $profile['year_level'] : '—') ?></strong></div><?php endif ?>
    <?php if ($role === 'teacher'): ?><div class="info-item"><span>Specialty</span><strong><?= e($profile['specialty'] ?: '—') ?></strong></div><?php endif ?>
    <div class="info-item"><span>Member since</span><strong><?= e(substr($profile['created_at'], 0, 10)) ?></strong></div>
  </div>
  <div class="panel-header"><h3>Edit personal details</h3></div>
  <form method="post" class="form-grid">
    <?= csrf_field() ?><input type="hidden" name="action" value="update_profile"><input type="hidden" name="return_to" value="profile">
    <label>Full name<input name="name" required minlength="3" value="<?= e($profile['name']) ?>"></label>
    <label>Email<input type="email" name="email" required value="<?= e($profile['email']) ?>"></label>
    <?php if ($role !== 'admin'): ?><label>Phone<input name="phone" value="<?= e($phone) ?>"></label><?php endif ?>
    <div class="full"><button class="btn btn-primary" type="submit">Save profile</button></div>
  </form>
</section>
<section class="panel">
  <div class="panel-header"><h3>Change password</h3></div>
  <form method="post" class="form-grid cols-3">
    <?= csrf_field() ?><input type="hidden" name="action" value="change_password"><input type="hidden" name="return_to" value="profile">
    <?= password_field('current_password', 'Current password') ?>
    <?= password_field('new_password', 'New password (at least 8 characters)', '', 'new-password') ?>
    <?= password_field('confirm_password', 'Confirm new password', '', 'new-password') ?>
    <div class="full"><button class="btn btn-primary" type="submit">Change password</button></div>
  </form>
</section>
