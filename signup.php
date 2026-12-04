<?php
// Start a session so the new account can stay signed in after registration.
session_start();

// Load the database connection and users-table helper.
require_once __DIR__ . '/auth.php';

$errorMessage = '';
$username = '';
$email = '';

// Process the form after the user presses the Sign Up button. Server side validation is performed to ensure the username and password are valid strings and not empty. 
// The database is queried for the username, and if found, the password is verified against the stored hash. 
// If successful, the user is signed in and redirected to the homepage. If any errors occur, appropriate error messages are set for display.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $submittedUsername = $_POST['username'] ?? '';
    $submittedEmail = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Make sure every required field was submitted as text.
    if (
        !is_string($submittedUsername)
        || !is_string($submittedEmail)
        || !is_string($password)
        || !is_string($confirmPassword)
    ) {
        $errorMessage = 'Enter valid information in all fields.';
    } else {
        $username = trim($submittedUsername);
        $email = trim($submittedEmail);

        if (!preg_match('/\A[A-Za-z0-9_.-]{3,50}\z/', $username)) {
            $errorMessage = 'Username must be 3-50 characters using letters, numbers, dots, dashes, or underscores.';
        } elseif (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errorMessage = 'Enter a valid email address.';
        } elseif (strlen($password) < 8 || strlen($password) > 72) {
            $errorMessage = 'Password must be between 8 and 72 characters.';
        } elseif ($password !== $confirmPassword) {
            $errorMessage = 'The passwords do not match.';
        } else {
            try {
                // Save the account with a prepared query and a one-way password hash.
                $database = getUsersDatabase();
                $statement = $database->prepare(
                    'INSERT INTO users (username, email, password)
                     VALUES (:username, :email, :password)'
                );
                $statement->execute([
                    'username' => $username,
                    'email' => $email,
                    'password' => password_hash($password, PASSWORD_DEFAULT),
                ]);

                // Sign the new user in and send them to the homepage.
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $database->lastInsertId();
                $_SESSION['username'] = $username;
                header('Location: home.php');
                exit;
            } catch (PDOException $error) {
                if ($error->getCode() === '23000') {
                    $errorMessage = 'That username or email is already registered.';
                } else {
                    error_log('Digi-Pet sign-up database error: ' . $error->getMessage());
                    $errorMessage = 'Sign-up is temporarily unavailable. Please try again later.';
                }
            } catch (RuntimeException $error) {
                $errorMessage = 'Sign-up is temporarily unavailable. Please try again later.';
            }
        }
    }
}
//copilot was used to establish the database connection.
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up | Digi-Pet</title>
    <link rel="stylesheet" href="form_style.css">
</head>
<body>
    <main id="Login">
        <form method="post" action="sign_up.php">
            <h1>Create an account</h1>
            <p class="intro">Sign up for your Digi-Pet account.</p>
            <?php if ($errorMessage !== ''): ?>
                <p class="form-message error" role="alert"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <div>
                <label for="username">Username</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    minlength="3"
                    maxlength="50"
                    value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>"
                    pattern="[A-Za-z0-9_.-]{3,50}"
                    autocomplete="username"
                    required
                >
            </div>

            <div>
                <label for="email">Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    maxlength="254"
                    value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                    autocomplete="email"
                    required
                >
            </div>

            <div>
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    minlength="8"
                    maxlength="72"
                    autocomplete="new-password"
                    required
                >
            </div>

            <div>
                <label for="confirm-password">Confirm password</label>
                <input
                    type="password"
                    id="confirm-password"
                    name="confirm_password"
                    minlength="8"
                    maxlength="72"
                    autocomplete="new-password"
                    required
                >
            </div>

            <button type="submit">Sign Up</button>
            <p class="switch-link">Already have an account? <a href="sign_in.php">Sign in</a></p>
        </form>
    </main>
    <script>
        <!-- The script checks that the password fields match before submission. -->
        const password = document.getElementById("password");
        const confirmPassword = document.getElementById("confirm-password");

        function validatePasswordMatch() {
            confirmPassword.setCustomValidity(
                confirmPassword.value && confirmPassword.value !== password.value
                    ? "Passwords do not match."
                    : ""
            );
        }

        password.addEventListener("input", validatePasswordMatch);
        confirmPassword.addEventListener("input", validatePasswordMatch);
    </script>
    
</body>
</html>
