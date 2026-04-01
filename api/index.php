<?php
/**
 * QuizForge API — single entry-point
 * All requests are JSON in / JSON out.
 * URL pattern: /api/index.php?action=<action>
 */

declare(strict_types=1);
require_once __DIR__ . '/../includes/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');

$action = $_GET['action'] ?? '';

try {
    match ($action) {
        // Auth
        'login'         => handleLogin(),
        'admin_login'   => handleAdminLogin(),
        'register'      => handleRegister(),
        'logout'        => handleLogout(),
        'me'            => handleMe(),

        // Questions
        'questions'     => handleGetQuestions(),
        'add_question'  => handleAddQuestion(),
        'delete_question' => handleDeleteQuestion(),

        // Quiz results
        'save_result'   => handleSaveResult(),
        'leaderboard'   => handleLeaderboard(),

        // Admin
        'admin_stats'   => handleAdminStats(),
        'admin_users'   => handleAdminUsers(),
        'admin_results' => handleAdminResults(),
        'create_admin'  => handleCreateAdmin(),
        'delete_admin'  => handleDeleteAdmin(),
        'delete_user'   => handleDeleteUser(),

        default         => jsonResponse(['ok' => false, 'msg' => 'Unknown action'], 400),
    };
} catch (PDOException $e) {
    jsonResponse(['ok' => false, 'msg' => 'Database error: ' . $e->getMessage()], 500);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'msg' => $e->getMessage()], 500);
}

// ─── Auth ─────────────────────────────────────────────────────

function handleLogin(): void {
    $b = getRequestBody();
    $email = trim($b['email'] ?? '');
    $pass  = trim($b['password'] ?? '');
    if (!$email || !$pass) jsonResponse(['ok' => false, 'msg' => 'Please fill all fields']);

    $db   = getDB();
    $stmt = $db->prepare('SELECT * FROM users WHERE email = ? AND active = 1 LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($pass, $user['password'])) {
        jsonResponse(['ok' => false, 'msg' => 'Invalid email or password']);
    }
    if ($user['role'] === 'admin') {
        jsonResponse(['ok' => false, 'msg' => 'Please use Admin Login for admin accounts']);
    }

    $_SESSION['user'] = safeUser($user);
    jsonResponse(['ok' => true, 'user' => safeUser($user)]);
}

function handleAdminLogin(): void {
    $b = getRequestBody();
    $email = trim($b['email'] ?? '');
    $pass  = trim($b['password'] ?? '');
    if (!$email || !$pass) jsonResponse(['ok' => false, 'msg' => 'Please fill all fields']);

    $db   = getDB();
    $stmt = $db->prepare('SELECT * FROM users WHERE email = ? AND role = "admin" AND active = 1 LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($pass, $user['password'])) {
        jsonResponse(['ok' => false, 'msg' => 'Invalid admin credentials']);
    }

    $_SESSION['user'] = safeUser($user);
    jsonResponse(['ok' => true, 'user' => safeUser($user)]);
}

function handleRegister(): void {
    $b    = getRequestBody();
    $name = trim($b['name'] ?? '');
    $email = strtolower(trim($b['email'] ?? ''));
    $pass  = $b['password'] ?? '';

    if (!$name || !$email || !$pass) jsonResponse(['ok' => false, 'msg' => 'Please fill all fields']);
    if (strlen($pass) < 6)           jsonResponse(['ok' => false, 'msg' => 'Password must be at least 6 characters']);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) jsonResponse(['ok' => false, 'msg' => 'Invalid email address']);

    $db = getDB();
    $chk = $db->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $chk->execute([$email]);
    if ($chk->fetch()) jsonResponse(['ok' => false, 'msg' => 'Email already registered']);

    $hash = password_hash($pass, PASSWORD_BCRYPT, ['cost' => 12]);
    $ins  = $db->prepare('INSERT INTO users (name, email, password, role, joined) VALUES (?, ?, ?, "user", CURDATE())');
    $ins->execute([$name, $email, $hash]);

    jsonResponse(['ok' => true, 'msg' => 'Account created! Sign in now 🎉']);
}

function handleLogout(): void {
    session_destroy();
    jsonResponse(['ok' => true]);
}

function handleMe(): void {
    $u = sessionUser();
    if (!$u) jsonResponse(['ok' => false]);
    // refresh from DB
    $db   = getDB();
    $stmt = $db->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$u['id']]);
    $user = $stmt->fetch();
    if (!$user) { session_destroy(); jsonResponse(['ok' => false]); }
    $_SESSION['user'] = safeUser($user);
    jsonResponse(['ok' => true, 'user' => safeUser($user)]);
}

// ─── Questions ────────────────────────────────────────────────

function handleGetQuestions(): void {
    $db   = getDB();
    $cat  = $_GET['category'] ?? '';
    $diff = $_GET['difficulty'] ?? '';

    $sql    = 'SELECT * FROM questions WHERE 1=1';
    $params = [];
    if ($cat)  { $sql .= ' AND category = ?';   $params[] = $cat; }
    if ($diff) { $sql .= ' AND difficulty = ?';  $params[] = $diff; }
    $sql .= ' ORDER BY RAND() LIMIT 10';

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $questions = array_map(fn($q) => formatQuestion($q), $rows);
    jsonResponse(['ok' => true, 'questions' => $questions]);
}

function handleAddQuestion(): void {
    requireAdmin();
    $b    = getRequestBody();
    $text = trim($b['text'] ?? '');
    $cat  = $b['category'] ?? '';
    $diff = $b['difficulty'] ?? 'easy';
    $opts = $b['options'] ?? [];
    $cor  = (int)($b['correct'] ?? 0);

    if (!$text || count($opts) < 4 || array_filter($opts, fn($o) => $o === '') )
        jsonResponse(['ok' => false, 'msg' => 'All fields required']);

    $user = sessionUser();
    $db   = getDB();
    $stmt = $db->prepare('INSERT INTO questions (category, difficulty, text, opt_a, opt_b, opt_c, opt_d, correct, added_by) VALUES (?,?,?,?,?,?,?,?,?)');
    $stmt->execute([$cat, $diff, $text, $opts[0], $opts[1], $opts[2], $opts[3], $cor, $user['id']]);

    jsonResponse(['ok' => true, 'msg' => 'Question saved ✅']);
}

function handleDeleteQuestion(): void {
    requireAdmin();
    $b  = getRequestBody();
    $id = (int)($b['id'] ?? 0);
    if (!$id) jsonResponse(['ok' => false, 'msg' => 'Invalid ID']);

    $db = getDB();
    $db->prepare('DELETE FROM questions WHERE id = ?')->execute([$id]);
    jsonResponse(['ok' => true]);
}

// ─── Quiz Results ─────────────────────────────────────────────

function handleSaveResult(): void {
    $user = requireAuth();
    $b    = getRequestBody();
    $cat  = $b['category'] ?? '';
    $score   = (int)($b['score'] ?? 0);
    $correct = (int)($b['correct'] ?? 0);
    $wrong   = (int)($b['wrong'] ?? 0);

    $db = getDB();
    $db->prepare('INSERT INTO results (user_id, category, score, correct, wrong) VALUES (?,?,?,?,?)')
       ->execute([$user['id'], $cat, $score, $correct, $wrong]);

    // update user stats
    $db->prepare('UPDATE users SET quizzes = quizzes + 1, best_score = GREATEST(best_score, ?) WHERE id = ?')
       ->execute([$score, $user['id']]);

    jsonResponse(['ok' => true]);
}

function handleLeaderboard(): void {
    $db   = getDB();
    $stmt = $db->query('SELECT id, name, quizzes, best_score, joined FROM users WHERE role = "user" AND active = 1 ORDER BY best_score DESC, quizzes DESC LIMIT 50');
    jsonResponse(['ok' => true, 'players' => $stmt->fetchAll()]);
}

// ─── Admin ────────────────────────────────────────────────────

function handleAdminStats(): void {
    requireAdmin();
    $db = getDB();
    $stats = [
        'questions'   => $db->query('SELECT COUNT(*) FROM questions')->fetchColumn(),
        'users'       => $db->query('SELECT COUNT(*) FROM users WHERE role="user"')->fetchColumn(),
        'results'     => $db->query('SELECT COUNT(*) FROM results')->fetchColumn(),
        'admins'      => $db->query('SELECT COUNT(*) FROM users WHERE role="admin"')->fetchColumn(),
        'avg_score'   => (int)$db->query('SELECT COALESCE(AVG(score),0) FROM results')->fetchColumn(),
        'best_score'  => (int)$db->query('SELECT COALESCE(MAX(score),0) FROM results')->fetchColumn(),
    ];
    jsonResponse(['ok' => true, 'stats' => $stats]);
}

function handleAdminUsers(): void {
    requireAdmin();
    $db   = getDB();
    $stmt = $db->query('SELECT id, name, email, role, quizzes, best_score, joined, active FROM users ORDER BY role DESC, created_at DESC');
    jsonResponse(['ok' => true, 'users' => $stmt->fetchAll()]);
}

function handleAdminResults(): void {
    requireAdmin();
    $db   = getDB();
    $stmt = $db->query('SELECT r.*, u.name as user_name FROM results r JOIN users u ON u.id = r.user_id ORDER BY r.played_at DESC LIMIT 200');
    jsonResponse(['ok' => true, 'results' => $stmt->fetchAll()]);
}

function handleCreateAdmin(): void {
    $creator = requireAdmin();
    $b       = getRequestBody();
    $name    = trim($b['name'] ?? '');
    $email   = strtolower(trim($b['email'] ?? ''));
    $pass    = $b['password'] ?? '';
    $pass2   = $b['password2'] ?? '';

    if (!$name || !$email || !$pass || !$pass2) jsonResponse(['ok' => false, 'msg' => 'Please fill all fields']);
    if ($pass !== $pass2)     jsonResponse(['ok' => false, 'msg' => 'Passwords do not match']);
    if (strlen($pass) < 6)   jsonResponse(['ok' => false, 'msg' => 'Password must be at least 6 characters']);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) jsonResponse(['ok' => false, 'msg' => 'Invalid email address']);

    $db  = getDB();
    $chk = $db->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $chk->execute([$email]);
    if ($chk->fetch()) jsonResponse(['ok' => false, 'msg' => 'Email already registered']);

    $hash = password_hash($pass, PASSWORD_BCRYPT, ['cost' => 12]);
    $ins  = $db->prepare('INSERT INTO users (name, email, password, role, joined, created_by) VALUES (?,?,?,"admin",CURDATE(),?)');
    $ins->execute([$name, $email, $hash, $creator['id']]);

    jsonResponse(['ok' => true, 'msg' => "Admin account \"$name\" created 🔐"]);
}

function handleDeleteAdmin(): void {
    $me = requireAdmin();
    $b  = getRequestBody();
    $id = (int)($b['id'] ?? 0);
    if (!$id)         jsonResponse(['ok' => false, 'msg' => 'Invalid ID']);
    if ($id === $me['id']) jsonResponse(['ok' => false, 'msg' => 'You cannot delete your own account']);

    $db = getDB();
    $db->prepare('DELETE FROM users WHERE id = ? AND role = "admin"')->execute([$id]);
    jsonResponse(['ok' => true]);
}

function handleDeleteUser(): void {
    requireAdmin();
    $b  = getRequestBody();
    $id = (int)($b['id'] ?? 0);
    if (!$id) jsonResponse(['ok' => false, 'msg' => 'Invalid ID']);

    $db = getDB();
    $db->prepare('DELETE FROM users WHERE id = ? AND role = "user"')->execute([$id]);
    jsonResponse(['ok' => true]);
}

// ─── Helpers ──────────────────────────────────────────────────

function safeUser(array $u): array {
    return [
        'id'         => (int)$u['id'],
        'name'       => $u['name'],
        'email'      => $u['email'],
        'role'       => $u['role'],
        'quizzes'    => (int)$u['quizzes'],
        'best_score' => (int)$u['best_score'],
        'joined'     => $u['joined'],
    ];
}

function formatQuestion(array $q): array {
    return [
        'id'         => (int)$q['id'],
        'category'   => $q['category'],
        'difficulty' => $q['difficulty'],
        'text'       => $q['text'],
        'options'    => [$q['opt_a'], $q['opt_b'], $q['opt_c'], $q['opt_d']],
        'correct'    => (int)$q['correct'],
    ];
}
