<?php
require_once '../../../includes/functions.php';
require_admin();
header('Content-Type: application/json');

try {
	$method = $_SERVER['REQUEST_METHOD'];

	if ($method === 'GET') {
		$q = trim($_GET['q'] ?? '');
		$active = $_GET['active'] ?? '';
		$limit = min(100, max(1, (int)($_GET['limit'] ?? 50)));
		$offset = max(0, (int)($_GET['offset'] ?? 0));

		$params = [];
		$sql = 'SELECT id, name, email, role, is_active, date_of_birth, fitness_level, goals, created_at FROM users';
		$where = [];
		if ($q !== '') { $where[] = '(name LIKE ? OR email LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; }
		if ($active === '1' || $active === '0') { $where[] = 'is_active = ?'; $params[] = (int)$active; }
		if ($where) { $sql .= ' WHERE ' . implode(' AND ', $where); }
		$sql .= ' ORDER BY created_at DESC LIMIT ? OFFSET ?';
		$params[] = $limit; $params[] = $offset;
		$stmt = $pdo->prepare($sql);
		$stmt->execute($params);
		$items = $stmt->fetchAll();
		// Compute derived fields (age)
		foreach ($items as &$u) {
			$u['age'] = ($u['date_of_birth'] ?? null) ? (int)floor((time() - strtotime($u['date_of_birth'])) / (365.25*24*3600)) : null;
			$u['gender'] = null; // not in schema
		}
		echo json_encode(['items' => $items]);
		exit;
	}

	if ($method === 'POST') {
		$action = $_POST['action'] ?? '';
		if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
			http_response_code(400);
			echo json_encode(['error' => 'Invalid CSRF token']);
			exit;
		}

		if ($action === 'create') {
			$name = trim($_POST['name'] ?? '');
			$email = trim($_POST['email'] ?? '');
			$password = trim($_POST['password'] ?? '');
			$role = ($_POST['role'] ?? 'user') === 'admin' ? 'admin' : 'user';
			$is_active = isset($_POST['is_active']) ? 1 : 0;
			$date_of_birth = trim($_POST['date_of_birth'] ?? '');
			$fitness_level = $_POST['fitness_level'] ?? 'beginner';
			$goals = trim($_POST['goals'] ?? '');

			if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
				http_response_code(400);
				echo json_encode(['error' => 'Invalid inputs']);
				exit;
			}
			// Unique email
			if (get_user_by_email($email)) {
				http_response_code(400);
				echo json_encode(['error' => 'Email already exists']);
				exit;
			}
			$hash = password_hash($password, PASSWORD_DEFAULT);
			$stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role, is_active, date_of_birth, fitness_level, goals) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
			$stmt->execute([$name, $email, $hash, $role, $is_active, ($date_of_birth !== '' ? $date_of_birth : null), $fitness_level, $goals]);
			echo json_encode(['id' => (int)$pdo->lastInsertId()]);
			exit;
		}

		if ($action === 'update') {
			$user_id = (int)($_POST['user_id'] ?? 0);
			if ($user_id <= 0) { http_response_code(400); echo json_encode(['error' => 'Invalid user id']); exit; }
			$fields = [];
			foreach (['name','email','role','is_active','date_of_birth','fitness_level','goals'] as $key) {
				if (isset($_POST[$key])) { $fields[$key] = $_POST[$key]; }
			}
			if (isset($fields['email']) && !filter_var($fields['email'], FILTER_VALIDATE_EMAIL)) { http_response_code(400); echo json_encode(['error' => 'Invalid email']); exit; }
			if (isset($fields['role'])) { $fields['role'] = $fields['role'] === 'admin' ? 'admin' : 'user'; }
			if (isset($fields['is_active'])) { $fields['is_active'] = (int)((int)$fields['is_active'] ? 1 : 0); }
			if (isset($fields['date_of_birth']) && $fields['date_of_birth'] === '') { $fields['date_of_birth'] = null; }
			if (!empty($_POST['password'] ?? '')) { update_user_password($user_id, password_hash($_POST['password'], PASSWORD_DEFAULT)); }
			admin_update_user_fields($user_id, $fields);
			echo json_encode(['ok' => true]);
			exit;
		}

		if ($action === 'delete') {
			$user_id = (int)($_POST['user_id'] ?? 0);
			if ($user_id <= 0) { http_response_code(400); echo json_encode(['error' => 'Invalid user id']); exit; }
			admin_delete_user($user_id);
			echo json_encode(['ok' => true]);
			exit;
		}

		http_response_code(400);
		echo json_encode(['error' => 'Unknown action']);
		exit;
	}

	http_response_code(405);
	echo json_encode(['error' => 'Method not allowed']);
} catch (Exception $e) {
	log_error('Admin users API failed', ['error' => $e->getMessage()]);
	http_response_code(500);
	echo json_encode(['error' => 'Server error']);
}
