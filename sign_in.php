<?php
// Start the session so a successful sign-in can remember the user.
session_start();

//Load the database table creation logic.
require_once __DIR__ . '/auth.php';

$errorMessage = '';
$username = '';

// Process the form after the user presses the Sign In button. Server side validation is performed to ensure the username and password are valid strings and not empty. 
// The database is queried for the username, and if found, the password is verified against the stored hash. If successful, the user is signed in and redirected to the homepage. 
// If any errors occur, appropriate error messages are set for display.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $submittedUsername = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    // Make sure the required fields were submitted as text.
    if (!is_string($submittedUsername) || !is_string($password)) {
        $errorMessage = 'Enter a valid username and password.';
    } else {
        $username = trim($submittedUsername);
        if ($username === '' || $password === '') {
            $errorMessage = 'Enter a username and password.';
        } else {
            try {
                // Look up this username in the database.
                $database = getUsersDatabase();
                $statement = $database->prepare(
                    'SELECT id, username, password FROM users WHERE username = :username LIMIT 1'
                );
                $statement->execute(['username' => $username]);
                $user = $statement->fetch();

                // Compare the entered password with the saved password hash.
                if ($user && password_verify($password, $user['password'])) {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int) $user['id'];
                    $_SESSION['username'] = $user['username'];

                    // Send the signed-in user to the homepage.
                    header('Location: home.php');
                    exit;
                }

                $errorMessage = 'Incorrect username or password.';
            } catch (PDOException $error) {
                error_log('Digi-Pet sign-in database error: ' . $error->getMessage());
                $errorMessage = 'Sign-in is temporarily unavailable. Please try again later.';
            } catch (RuntimeException $error) {
                $errorMessage = 'Sign-in is temporarily unavailable. Please try again later.';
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
    <title>Sign In | Digi-Pet</title>
    <link rel="stylesheet" href="form_style.css">
</head>
<body>
    <main id="Login">
        <form method="post" action="sign_in.php">
            <h1>Welcome back</h1>
            <p class="intro">Sign in to your Digi-Pet account.</p>
            <?php if ($errorMessage !== ''): ?>
                <p class="form-message error" role="alert"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <div> <!-- client side validation for username and password fields -->
                <label for="username">Username</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    maxlength="50"
                    value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>"
                    autocomplete="username"
                    required
                >
            </div>

            <div>
                <label for="password">Password</label>
                <div class="password-input">
                    <input
                        type="password"
                        id="password"
                        name="password"
                        autocomplete="current-password"
                        required
                    >
                    <button
                        class="password-toggle"
                        id="password-toggle"
                        type="button"
                        aria-label="Show password"
                        aria-controls="password"
                        aria-pressed="false"
                    >
                        <img
                            id="password-toggle-icon"
                            src="https://img.icons8.com/?size=100&id=85035&format=png&color=000000"
                            alt=""
                        >
                    </button>
                </div>
            </div>

            <button type="submit">Sign In</button>
            <p class="switch-link">Don't have an account? <a href="signup.php">Sign up</a></p>
        </form>
    </main>
    <script>
        <!-- JavaScript to toggle password visibility -->
        const passwordInput = document.getElementById("password");
        const passwordToggle = document.getElementById("password-toggle");
        const passwordToggleIcon = document.getElementById("password-toggle-icon");

        passwordToggle.addEventListener("click", () => {
            const isVisible = passwordInput.type === "text";
            passwordInput.type = isVisible ? "password" : "text";
            passwordToggle.setAttribute("aria-label", isVisible ? "Show password" : "Hide password");
            passwordToggle.setAttribute("aria-pressed", String(!isVisible));
            passwordToggleIcon.src = isVisible
                ? "https://img.icons8.com/?size=100&id=85035&format=png&color=000000"
                : "https://img.icons8.com/?size=100&id=85028&format=png&color=000000";
        });
    </script>
</body>
</html>
