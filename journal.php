<?php
// Start a browser session so this visitor can have a separate journal entry.
session_start();

// Load the users table helper so journal entries can reference signed-in accounts.
require_once __DIR__ . '/auth.php';

// Send a JSON response and stop before the page's HTML is printed.
function sendJson($data, $statusCode = 200)
{
    // Set the HTTP status and tell the browser the response contains JSON.
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

// journal.js uses ?action=load to get the entry and ?action=save to store it.
if (isset($_GET['action'])) {
    $action = $_GET['action'];

    $userId = (int) ($_SESSION['user_id'] ?? 0);
    if ($userId <= 0) {
        sendJson(['error' => 'Sign in to access your journal.'], 401);
    }

    // Only allow the two actions used by the journal editor.
    if (!in_array($action, ['load', 'save'], true)) {
        sendJson(['error' => 'Unknown journal action.'], 404);
    }

    try {
        // Connect to MySQL and create the account table if it does not exist yet.
        $database = getUsersDatabase();

        // Associate each journal entry with its account.
        $database->exec(
            'CREATE TABLE IF NOT EXISTS journal_entries (
                session_id CHAR(64) NOT NULL PRIMARY KEY,
                user_id BIGINT UNSIGNED NULL,
                content LONGTEXT NOT NULL,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                    ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_journal_entries_user_id (user_id),
                CONSTRAINT fk_journal_entries_user_id
                    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );

        // Add account linkage to tables created by older versions of the journal.
        $userIdColumn = $database->query(
            "SHOW COLUMNS FROM journal_entries LIKE 'user_id'"
        )->fetch();
        if (!$userIdColumn) {
            $database->exec(
                'ALTER TABLE journal_entries ADD COLUMN user_id BIGINT UNSIGNED NULL'
            );
        }

        $userIdIndex = $database->query(
            "SHOW INDEX FROM journal_entries WHERE Key_name = 'uq_journal_entries_user_id'"
        )->fetch();
        if (!$userIdIndex) {
            $database->exec(
                'CREATE UNIQUE INDEX uq_journal_entries_user_id ON journal_entries (user_id)'
            );
        }

        $foreignKey = $database->prepare(
            'SELECT 1 FROM information_schema.KEY_COLUMN_USAGE
             WHERE CONSTRAINT_SCHEMA = DATABASE()
               AND TABLE_NAME = :table_name
               AND CONSTRAINT_NAME = :constraint_name'
        );
        $foreignKey->execute([
            'table_name' => 'journal_entries',
            'constraint_name' => 'fk_journal_entries_user_id',
        ]);
        if (!$foreignKey->fetch()) {
            $database->exec(
                'ALTER TABLE journal_entries
                 ADD CONSTRAINT fk_journal_entries_user_id
                 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE'
            );
        }

        // For a load request, look up the signed-in user's saved entry.
        if ($action === 'load' && $_SERVER['REQUEST_METHOD'] === 'GET') {
            $statement = $database->prepare(
                'SELECT content FROM journal_entries WHERE user_id = :user_id'
            );
            $statement->execute(['user_id' => $userId]);
            $entry = $statement->fetch();
            sendJson(['content' => $entry ? $entry['content'] : '']);
        }

        // For a save request, read the entry sent by journal.js as JSON.
        if ($action === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $request = json_decode(file_get_contents('php://input'), true);

            // Make sure the request contains text before saving it.
            if (!is_array($request) || !isset($request['content']) || !is_string($request['content'])) {
                sendJson(['error' => 'A journal entry is required.'], 400);
            }

            // Reject entries larger than 5 MB.
            if (strlen($request['content']) > 5 * 1024 * 1024) {
                sendJson(['error' => 'The journal entry is too large to save.'], 413);
            }

            // Use an account-derived key and update the user's existing entry.
            $statement = $database->prepare(
                'INSERT INTO journal_entries (session_id, user_id, content)
                 VALUES (:session_id, :user_id, :content)
                 ON DUPLICATE KEY UPDATE content = VALUES(content), updated_at = CURRENT_TIMESTAMP'
            );
            $statement->execute([
                'session_id' => hash('sha256', 'user:' . $userId),
                'user_id' => $userId,
                'content' => $request['content'],
            ]);
            sendJson(['saved' => true]);
        }

        // The load and save actions require GET and POST, respectively.
        sendJson(['error' => 'Method not allowed.'], 405);
    } catch (PDOException $error) {
        // Log the technical database error, but send a simple message to the page.
        error_log('Digi-Pet journal database error: ' . $error->getMessage());
        sendJson(['error' => 'Could not connect to or save in the journal database.'], 500);
    } catch (RuntimeException $error) {
        sendJson(['error' => 'Journal database is not available.'], 500);
    }
}

// Keep the journal page itself available only to signed-in users.
if ((int) ($_SESSION['user_id'] ?? 0) <= 0) {
    header('Location: sign_in.php');
    exit;
}
//copilot was used to establish the database connection and journal entry saving/loading functionality.
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Journal | Digi-Pet</title>
    <!-- Load the journal's layout and editor behavior. -->
    <link rel="stylesheet" href="journal_style.css">
    <script src="journal.js" defer></script>
</head>
<body>
    <!-- Main journal page, including today's date and entry form. -->
    <main class="journal">
        <header class="journal-header">
            <p class="eyebrow">A little space for you</p>
            <h1>Journal</h1>
            <p class="journal-date" id="journal-date"></p>
        </header>

        <section class="entry-card" aria-labelledby="entry-title">
            <h2 id="entry-title">Today's entry</h2>
            <!-- Formatting controls are connected to the editable entry by journal.js. -->
            <div class="toolbar" role="toolbar" aria-label="Text formatting">
                <label class="sr-only" for="font-family">Font family</label>
                <select id="font-family" aria-label="Font family">
                    <option value="Arial">Arial</option>
                    <option value="Georgia">Georgia</option>
                    <option value="Times New Roman">Times New Roman</option>
                    <option value="Verdana">Verdana</option>
                    <option value="Courier New">Courier New</option>
                </select>

                <label class="sr-only" for="font-size">Font size</label>
                <select id="font-size" aria-label="Font size">
                    <option value="3">Normal</option>
                    <option value="2">Small</option>
                    <option value="4">Large</option>
                    <option value="5">Extra large</option>
                </select>

                <span class="toolbar-divider" aria-hidden="true"></span>
                <button class="format-button" type="button" data-command="bold" aria-label="Bold" title="Bold"><strong>B</strong></button>
                <button class="format-button italic-button" type="button" data-command="italic" aria-label="Italic" title="Italic">I</button>
                <button class="format-button underline-button" type="button" data-command="underline" aria-label="Underline" title="Underline">U</button>

                <label class="color-control" title="Text color">
                    <span aria-hidden="true">A</span>
                    <input id="font-color" type="color" aria-label="Text color" value="#463c5b">
                </label>
                <span class="toolbar-divider" aria-hidden="true"></span>
                <button class="image-button" id="add-image" type="button" aria-label="Add an image">
                    <span aria-hidden="true">＋</span> Add image
                </button>
                <input id="image-input" type="file" accept="image/*" multiple hidden>
            </div>

            <!-- Content is editable and supports formatted text and inserted images. -->
            <div
                id="journal-editor"
                class="journal-editor"
                contenteditable="false"
                aria-busy="true"
                role="textbox"
                aria-label="Journal entry"
                aria-multiline="true"
                data-placeholder="Write what's on your mind... You can also paste or drop images here."
                spellcheck="true"
            ></div>
            <p class="editor-hint">Tip: paste or drag an image into your entry, or use Add image.</p>

            <!-- The script updates this status after saving the entry locally. -->
            <footer class="entry-footer">
                <p id="save-status" class="save-status" role="status" aria-live="polite"></p>
                <button id="save-entry" class="save-button" type="button" disabled>Save entry</button>
                
                <!-- return home button -->
                <a href="home.php" class="home-button">
                Return Home
                </a>
            </footer>
        </section>
    </main>
</body>
</html>