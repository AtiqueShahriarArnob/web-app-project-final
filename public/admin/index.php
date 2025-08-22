<?php
require_once '../../includes/functions.php';
require_admin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Admin Dashboard</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
	<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
	<style>
		:root { --sidebar-width: 260px; }
		body { background: #f6f7fb; }
		.sidebar { width: var(--sidebar-width); background: #1f2937; position: fixed; top: 0; bottom: 0; color: #e5e7eb; }
		.sidebar .brand { padding: 16px; font-weight: 700; border-bottom: 1px solid #374151; }
		.sidebar .nav-link { color: #e5e7eb; border-radius: 8px; margin: 4px 12px; }
		.sidebar .nav-link.active, .sidebar .nav-link:hover { background: #374151; color: #fff; }
		.main { margin-left: var(--sidebar-width); padding: 20px; }
		.card { border: 0; border-radius: 12px; box-shadow: 0 6px 16px rgba(0,0,0,0.06); }
		.stat-card { color: #fff; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
		.badge-soft { background: #eef2ff; color: #3730a3; }
		.section { display: none; }
		.section.active { display: block; }
	</style>
</head>
<body>
	<div class="sidebar d-flex flex-column">
		<div class="brand d-flex align-items-center gap-2">
			<i class="fas fa-dumbbell"></i>
			<span>GymFit Admin</span>
		</div>
		<nav class="flex-grow-1 p-2">
			<a href="dashboard.php" class="nav-link active"><i class="fas fa-crown me-2"></i>Full Dashboard</a>
			<a href="users.php" class="nav-link"><i class="fas fa-users me-2"></i>User Management</a>
			<a href="workouts.php" class="nav-link"><i class="fas fa-dumbbell me-2"></i>Workout Management</a>
			<a href="challenges.php" class="nav-link"><i class="fas fa-trophy me-2"></i>Challenge Management</a>
			<a href="exercises.php" class="nav-link"><i class="fas fa-dumbbell me-2"></i>Exercise Library</a>
			<a href="system_control.php" class="nav-link"><i class="fas fa-cogs me-2"></i>System Control</a>
		</nav>
		<div class="p-3 border-top border-secondary">
			<a class="btn btn-sm btn-outline-light w-100" href="../logout.php"><i class="fas fa-sign-out-alt me-1"></i>Logout</a>
		</div>
	</div>

	<div class="main">
		<!-- Dashboard Section -->
		<section id="dashboard" class="section active">
			<div class="row g-3">
				<div class="col-sm-6 col-lg-3">
					<div class="card stat-card p-3">
						<div class="d-flex justify-content-between"><div><div class="small">Total Users</div><h3 id="sUsers">-</h3></div><i class="fas fa-users fa-2x opacity-75"></i></div>
					</div>
				</div>
				<div class="col-sm-6 col-lg-3">
					<div class="card stat-card p-3">
						<div class="d-flex justify-content-between"><div><div class="small">Active Challenges</div><h3 id="sChallenges">-</h3></div><i class="fas fa-trophy fa-2x opacity-75"></i></div>
					</div>
				</div>
				<div class="col-sm-6 col-lg-3">
					<div class="card stat-card p-3">
						<div class="d-flex justify-content-between"><div><div class="small">Workout Plans</div><h3 id="sPlans">-</h3></div><i class="fas fa-dumbbell fa-2x opacity-75"></i></div>
					</div>
				</div>
				<div class="col-sm-6 col-lg-3">
					<div class="card stat-card p-3">
						<div class="d-flex justify-content-between"><div><div class="small">Avg Progress %</div><h3 id="sProgress">-</h3></div><i class="fas fa-chart-line fa-2x opacity-75"></i></div>
					</div>
				</div>
			</div>
			<div class="card my-3">
				<div class="card-header">Quick Actions</div>
				<div class="card-body d-flex flex-wrap gap-2">
					<button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal"><i class="fas fa-user-plus me-1"></i>Add User</button>
					<a class="btn btn-info" href="workouts.php"><i class="fas fa-dumbbell me-1"></i>Create Workout Plan</a>
					<a class="btn btn-warning" href="challenges.php"><i class="fas fa-plus me-1"></i>Add Challenge</a>
					<a class="btn btn-success" href="exercises.php"><i class="fas fa-plus me-1"></i>Add Exercise</a>
				</div>
			</div>
			<div class="card">
				<div class="card-header">Recent Activity</div>
				<div class="card-body" id="recentFeed"><p class="text-muted mb-0">Loading...</p></div>
			</div>
		</section>

		<!-- Users Section -->
		<section id="users" class="section">
			<div class="d-flex justify-content-between align-items-center mb-3">
				<h4 class="mb-0">Users</h4>
				<div class="d-flex gap-2">
					<input type="text" id="uSearch" class="form-control" placeholder="Search name/email">
					<select id="uFilter" class="form-select"><option value="">All</option><option value="1">Active</option><option value="0">Inactive</option></select>
					<button class="btn btn-outline-secondary" id="uReload"><i class="fas fa-sync"></i></button>
					<button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal"><i class="fas fa-user-plus me-1"></i>Add</button>
				</div>
			</div>
			<div class="card">
				<div class="table-responsive">
					<table class="table table-hover align-middle mb-0" id="uTable">
						<thead class="table-light"><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Created</th><th class="text-end">Actions</th></tr></thead>
						<tbody></tbody>
					</table>
				</div>
			</div>
		</section>

		<!-- Placeholder sections for SPA navigation -->
		<section id="workouts" class="section"><div class="card p-4">Use existing Workouts page for full management. Coming soon here.</div></section>
		<section id="challenges" class="section"><div class="card p-4">Use Challenges page for full management. Coming soon here.</div></section>
		<section id="progress" class="section"><div class="card p-4">Progress tracking dashboard (charts) coming soon.</div></section>
		<section id="measurements" class="section"><div class="card p-4">Measurements analytics coming soon.</div></section>
		<section id="profile" class="section"><div class="card p-4">Use your main profile page to update details.</div></section>
	</div>

	<!-- Add User Modal -->
	<div class="modal fade" id="addUserModal" tabindex="-1">
		<div class="modal-dialog">
			<div class="modal-content">
				<div class="modal-header"><h5 class="modal-title">Add New User</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
				<form method="POST" action="users.php">
					<div class="modal-body">
						<input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
						<input type="hidden" name="create_user" value="1">
						<div class="mb-3"><label class="form-label">Name</label><input class="form-control" name="name" required></div>
						<div class="mb-3"><label class="form-label">Email</label><input type="email" class="form-control" name="email" required></div>
						<div class="mb-3"><label class="form-label">Password</label><input type="password" class="form-control" name="password" minlength="6" required></div>
						<div class="row">
							<div class="col-md-6 mb-3"><label class="form-label">Role</label><select class="form-select" name="role"><option value="user">User</option><option value="admin">Admin</option></select></div>
							<div class="col-md-6 mb-3 d-flex align-items-end"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" id="nu_active" checked><label class="form-check-label" for="nu_active">Active</label></div></div>
						</div>
					</div>
					<div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal" type="button">Cancel</button><button class="btn btn-primary" type="submit">Add</button></div>
				</form>
			</div>
		</div>
	</div>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
	<script>
		// Sidebar SPA nav
		document.querySelectorAll('.sidebar .nav-link').forEach(link => {
			link.addEventListener('click', (e) => {
				e.preventDefault();
				document.querySelectorAll('.sidebar .nav-link').forEach(l => l.classList.remove('active'));
				link.classList.add('active');
				document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
				document.getElementById(link.dataset.section).classList.add('active');
			});
		});

		async function fetchJSON(url) { const r = await fetch(url); return r.json(); }
		async function loadStats() {
			try { const d = await fetchJSON('api/stats.php');
				document.getElementById('sUsers').textContent = d.totalUsers ?? '-';
				document.getElementById('sChallenges').textContent = d.activeChallenges ?? '-';
				document.getElementById('sPlans').textContent = d.totalPlans ?? '-';
				document.getElementById('sProgress').textContent = (d.avgProgressPct ?? 0) + '%'; } catch {}
		}
		async function loadFeed() {
			try { const d = await fetchJSON('api/recent_activity.php');
				const feed = document.getElementById('recentFeed');
				feed.innerHTML = '';
				if (!d.items || d.items.length === 0) { feed.innerHTML = '<p class="text-muted mb-0">No recent activity.</p>'; return; }
				d.items.forEach(i => { const div = document.createElement('div'); div.className = 'feed-item mb-2'; div.innerHTML = `<div>${i.message}</div><small class="text-muted">${new Date(i.time).toLocaleString()}</small>`; feed.appendChild(div); }); } catch {}
		}

		// Users table loader (server-rendered on users.php; here we pull minimal view)
		async function loadUsers() {
			try {
				const q = document.getElementById('uSearch').value.trim();
				const active = document.getElementById('uFilter').value;
				// Use existing admin_list_users via a lightweight endpoint-like pattern using a simple server-render call isn't present, so we'll leave dynamic list for later. Placeholder rows:
				const tbody = document.querySelector('#uTable tbody');
				tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">Use Users page for full management.</td></tr>';
			} catch {}
		}

		loadStats();
		loadFeed();
		loadUsers();
		setInterval(loadStats, 15000);
		setInterval(loadFeed, 15000);
		document.getElementById('uReload').addEventListener('click', loadUsers);
	</script>
</body>
</html>
