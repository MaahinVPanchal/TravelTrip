<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/app.php';

$email = trim($argv[1] ?? '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
    exit("Usage: php create-admin.php admin@example.com\n");
}

// Generate the password so it is never passed as a command-line argument.
$password = bin2hex(random_bytes(16));
try {
    query('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)',
        ['Administrator', $email, password_hash($password, PASSWORD_DEFAULT), 'admin']);
} catch (PDOException $exception) {
    fwrite(STDERR, $exception->getCode() === '23000'
        ? "That email address already exists.\n"
        : "Could not create the administrator. Check the database configuration and schema.\n");
    exit(1);
}
echo "Administrator created for $email. Store this password securely: $password\n";
