<?php view('layout/auth_top', ['title' => 'Welcome back', 'subtitle' => 'Log in to access your dashboard.']); ?>
<?php if (!empty($notice)): ?><p class="box success"><?= e($notice) ?></p><?php endif ?>
<?php if (!empty($errors['form'])): ?><p class="box error"><?= e($errors['form']) ?></p><?php endif ?>
<form class="auth-form" method="post" novalidate>
  <?= csrf_field() ?>
  <label for="email">Email
    <input type="email" id="email" name="email" autocomplete="username" value="<?= e($old['email']) ?>" class="<?= isset($errors['email']) ? 'invalid' : '' ?>">
    <span class="field-error"><?= e($errors['email'] ?? '') ?></span>
  </label>
  <?= password_field('password', 'Password', $errors['password'] ?? '') ?>
  <button class="btn btn-primary" type="submit">Log in</button>
</form>
<div class="auth-links"><a href="register.php">Create an account</a><a href="forgot.php">Forgot password?</a></div>
<?php view('layout/auth_bottom'); ?>
