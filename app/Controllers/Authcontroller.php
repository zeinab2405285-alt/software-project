<?php
declare(strict_types=1);

namespace SIS\Controllers;

use PDO;
use SIS\Models\PersonRepository;
use SIS\Models\UserRepository;
use SIS\Services\Auth;
use SIS\Services\Validator;

/** Login, registration and password-reset flows (FR-A1 to FR-A9). Each method returns data for its view. */
final class AuthController
{
    /** Valid bcrypt hash of a random string; verified against when the e-mail is unknown. */
    private const DUMMY_HASH = '$2y$12$qKxv8U06SfXIL4PKOHK3r.3zLb0ANbDwuEa6gVanvdj//MV4e7LfK';

    private UserRepository $users;

    public function __construct(private PDO $db)
    {
        $this->users = new UserRepository($db);
    }

    public function login(): array
    {
        $state = ['errors' => [], 'old' => ['email' => '']];
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $state;
        }
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');
        $state['old']['email'] = $email;

        if (!Validator::email($email)) {
            $state['errors']['email'] = 'Enter a valid email address.';
        }
        if ($password === '') {
            $state['errors']['password'] = 'Password is required.';
        }
        if ($state['errors']) {
            return $state;
        }

        $user = $this->users->findByEmail($email);
        // Always run password_verify so timing does not reveal whether the e-mail exists.
        $hash = $user['password_hash'] ?? self::DUMMY_HASH;
        if (password_verify($password, $hash) && $user) {
            Auth::login($user);
            go('app.php');
        }
        $state['errors']['form'] = 'Incorrect email or password.';
        return $state;
    }

    public function register(): array
    {
        $state = ['errors' => [], 'old' => ['name' => '', 'email' => '']];
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $state;
        }
        $name = trim((string)($_POST['name'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');
        $state['old'] = ['name' => $name, 'email' => $email];
        $err = [];

        if (!Validator::name($name)) {
            $err['name'] = 'Full name must contain at least ' . Validator::NAME_MIN . ' characters.';
        }
        $role = Validator::roleFromEmail($email);
        if (!Validator::email($email)) {
            $err['email'] = 'Enter a valid email address.';
        } elseif ($role === null) {
            $err['email'] = 'Only @sisstudent.edu (students) and @sisteacher.edu (teachers) emails can register. Administrator accounts are created by the system.';
        } elseif ($this->users->emailTaken($email)) {
            $err['email'] = 'This email is already registered.';
        }
        if (!Validator::password($password)) {
            $err['password'] = 'Password must be at least ' . Validator::PASSWORD_MIN . ' characters.';
        }
        if ($confirm !== $password) {
            $err['confirm_password'] = 'Passwords do not match.';
        }
        if ($err) {
            $state['errors'] = $err;
            return $state;
        }

        $this->db->beginTransaction();
        try {
            $uid = $this->users->create($name, $email, password_hash($password, PASSWORD_DEFAULT), $role);
            (new PersonRepository($this->db, $role))->insertProfile($uid);
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $state['errors']['form'] = 'Could not create the account. Check the details and try again.';
            return $state;
        }
        flash('Account created. You can now log in.');
        go('login.php');
    }

    /** Step 1 of FR-A9: issue a one-time token. The e-mail is never confirmed to the visitor. */
    public function forgot(): array
    {
        $state = ['errors' => [], 'old' => ['email' => ''], 'sent' => false, 'link' => null];
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $state;
        }
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $state['old']['email'] = $email;
        if (!Validator::email($email)) {
            $state['errors']['email'] = 'Enter a valid email address.';
            return $state;
        }
        $user = $this->users->findByEmail($email);
        if ($user) {
            $token = bin2hex(random_bytes(32));
            $this->users->createResetToken((int)$user['id'], hash('sha256', $token), (int)app_config('reset_token_minutes'));
            if (app_config('show_reset_link')) {
                $state['link'] = 'reset.php?token=' . $token;
            }
        }
        $state['sent'] = true;
        return $state;
    }

    /** Step 2 of FR-A9: choose the new password, then return to the login page. */
    public function reset(string $token): array
    {
        $record = $token !== '' ? $this->users->findValidResetToken(hash('sha256', $token)) : null;
        $state = ['errors' => [], 'valid' => $record !== null, 'token' => $token];
        if (!$record || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $state;
        }
        $password = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');
        if (!Validator::password($password)) {
            $state['errors']['password'] = 'Password must be at least ' . Validator::PASSWORD_MIN . ' characters.';
        }
        if ($confirm !== $password) {
            $state['errors']['confirm_password'] = 'Passwords do not match.';
        }
        if ($state['errors']) {
            return $state;
        }
        $this->users->updatePassword((int)$record['user_id'], password_hash($password, PASSWORD_DEFAULT));
        $this->users->consumeResetToken((int)$record['id']);
        flash('Password updated. You can now log in.');
        go('login.php');
    }
}
