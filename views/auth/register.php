<?php view('layout/auth_top', ['title' => 'Create your account', 'subtitle' => 'Your role is chosen from your email domain (@sisstudent.edu or @sisteacher.edu).']); ?>
<?php if (!empty($errors['form'])): ?><p class="box error"><?= e($errors['form']) ?></p><?php endif ?>
<form class="auth-form" method="post" novalidate>
  <?= csrf_field() ?>
  <label for="name">Full name
    <input id="name" name="name" autocomplete="name" value="<?= e($old['name']) ?>" class="<?= isset($errors['name']) ? 'invalid' : '' ?>">
    <span class="field-error"><?= e($errors['name'] ?? '') ?></span>
  </label>
  <label for="email">Email
    <input type="email" id="email" name="email" autocomplete="username" placeholder="you@sisstudent.edu" value="<?= e($old['email']) ?>" class="<?= isset($errors['email']) ? 'invalid' : '' ?>">
    <span class="field-error"><?= e($errors['email'] ?? '') ?></span>
  </label>
  <?= password_field('password', 'Password (at least 8 characters)', $errors['password'] ?? '', 'new-password') ?>
  <?= password_field('confirm_password', 'Confirm password', $errors['confirm_password'] ?? '', 'new-password') ?>
  <button class="btn btn-primary" type="submit">Create account</button>
</form>
<div class="auth-links"><a href="login.php">Already registered? Log in</a></div>
<?php view('layout/auth_bottom'); ?>
