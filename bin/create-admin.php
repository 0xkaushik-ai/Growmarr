<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

if (PHP_SAPI !== 'cli') {
   fwrite(STDERR, "Run this setup command from the terminal.\n");
    exit(1);
}

try {
   $email = trim((string) (getenv('ADMIN_EMAIL') ?: ''));
   if ($email === '') {
       if (!function_exists('stream_isatty') || !stream_isatty(STDIN)) {
           throw new RuntimeException('Set ADMIN_EMAIL in .env before running this command.');
       }

       fwrite(STDOUT, 'Admin email: ');
       $email = trim((string) fgets(STDIN));
   }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Enter a valid email address.');
    }

   $reset = in_array('--reset', $argv, true);
   $pdo = db();
   $pdo->beginTransaction();

   $existingAdmin = $pdo->prepare('SELECT id FROM admins WHERE email = :email LIMIT 1');
   $existingAdmin->execute(['email' => $email]);
   $adminId = $existingAdmin->fetchColumn();
   $adminCount = (int) $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();

   if (!$reset && $adminCount > 0) {
       $pdo->rollBack();
       fwrite(STDOUT, "An admin account already exists. No changes were made. Use --reset to reset the configured admin.\n");
       exit(0);
   }
   if ($reset && $adminCount > 0 && $adminId === false) {
       throw new RuntimeException('ADMIN_EMAIL is not an existing admin. No account was changed.');
    }

   $password = rtrim(strtr(base64_encode(random_bytes(24)), '+/', '-_'), '=');
   $passwordHash = password_hash($password, PASSWORD_DEFAULT);
   if (!is_string($passwordHash)) {
       throw new RuntimeException('Could not securely hash the generated password.');
   }

   if ($adminId === false) {
       $statement = $pdo->prepare('INSERT INTO admins (email, password_hash) VALUES (:email, :password_hash)');
       $statement->execute(['email' => $email, 'password_hash' => $passwordHash]);
       $action = 'created';
   } else {
       $statement = $pdo->prepare('UPDATE admins SET password_hash = :password_hash WHERE id = :id');
       $statement->execute(['password_hash' => $passwordHash, 'id' => (int) $adminId]);
       $action = 'reset';
   }

   $pdo->commit();
   fwrite(STDOUT, "Admin account {$action} for {$email}.\n");
   fwrite(STDOUT, "Generated password (shown once; save it now): {$password}\n");
} catch (PDOException $exception) {
   if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
       $pdo->rollBack();
   }
   $sqlState = (string) ($exception->errorInfo[0] ?? $exception->getCode());
   $driverCode = (string) ($exception->errorInfo[1] ?? 'unknown');
   error_log(sprintf('Growmarr admin setup database failure (SQLSTATE %s, driver %s).', $sqlState, $driverCode));
   fwrite(STDERR, "Admin setup failed. Check the local database credentials and imported schema.\n");
   exit(1);
} catch (RuntimeException $exception) {
   if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
       $pdo->rollBack();
   }
   fwrite(STDERR, $exception->getMessage() . "\n");
   exit(1);
} catch (Throwable $exception) {
   if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
       $pdo->rollBack();
    }
   error_log('Growmarr admin setup failed (' . get_class($exception) . ').');
   fwrite(STDERR, "Admin setup failed. Check the local database credentials and imported schema.\n");
    exit(1);
}
