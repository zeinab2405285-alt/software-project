<?php view('layout/auth_top', ['title' => 'Forgot your password?', 'subtitle' => 'Enter your account email and we will let you choose a new password.']); ?>
<?php if ($sent): ?>
  <p class="box success">If the email belongs to an active account, a reset link has been created. It is valid for <?= (int)app_config('reset_token_minutes') ?> minutes.</p>
  <?php if ($link): ?>
    <p class="box">Demo mode (no mail server): <a href="<?= e($link) ?>">open the reset link</a></p>
  <?php endif ?>
<?php else: ?>
<form class="auth-form" method="post" novalidate>
  <?= csrf_field() ?>
  <label for="email">Email
    <input type="email" id="email" name="email" value="<?= e($old['email']) ?>" class="<?= isset($errors['email']) ? 'invalid' : '' ?>">
    <span class="field-error"><?= e($errors['email'] ?? '') ?></span>
  </label>
  <button class="btn btn-primary" type="submit">Send reset link</button>
</form>
<?php endif ?>
<div class="auth-links"><a href="login.php">Back to login</a></div>
<?php view('layout/auth_bottom'); ?>
