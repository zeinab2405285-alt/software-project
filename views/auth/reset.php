<?php view('layout/auth_top', ['title' => 'Set a new password', 'subtitle' => 'Choose a password of at least 8 characters.']); ?>
<?php if (!$valid): ?>
  <p class="box error">This reset link is invalid or has expired. Please request a new one.</p>
  <div class="auth-links"><a href="forgot.php">Request a new link</a><a href="login.php">Back to login</a></div>
<?php else: ?>
<form class="auth-form" method="post" novalidate>
  <?= csrf_field() ?>
  <?= password_field('password', 'New password', $errors['password'] ?? '', 'new-password') ?>
  <?= password_field('confirm_password', 'Confirm new password', $errors['confirm_password'] ?? '', 'new-password') ?>
  <button class="btn btn-primary" type="submit">Reset password</button>
</form>
<div class="auth-links"><a href="login.php">Back to login</a></div>
<?php endif ?>
<?php view('layout/auth_bottom'); ?>
