<?php
// ============================================================
//  index.php — Todo CRUD App (Amazon RDS Lab #5)
//  READ  → Read Replica | WRITE → Master Instance
// ============================================================
require_once __DIR__ . '/config.php';

$message = '';
$messageType = '';

// ── WRITE OPERATIONS (master) ────────────────────────────────

// CREATE todo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $pdo = getMasterPDO();

    if ($action === 'create_todo') {
        $title      = trim($_POST['title'] ?? '');
        $status     = $_POST['status']      ?? 'Pending';
        $categoryId = (int)($_POST['category_id'] ?? 0);
        if ($title && $categoryId) {
            $stmt = $pdo->prepare('INSERT INTO todos (title, status, category_id) VALUES (?, ?, ?)');
            $stmt->execute([$title, $status, $categoryId]);
            $message = '✅ Task created on <strong>Master RDS</strong>';
            $messageType = 'success';
        } else {
            $message = '⚠️ Please fill in all fields.';
            $messageType = 'warning';
        }
    }

    if ($action === 'update_todo') {
        $id     = (int)$_POST['id'];
        $title  = trim($_POST['title'] ?? '');
        $status = $_POST['status'] ?? 'Pending';
        $catId  = (int)($_POST['category_id'] ?? 0);
        if ($id && $title && $catId) {
            $stmt = $pdo->prepare('UPDATE todos SET title=?, status=?, category_id=? WHERE id=?');
            $stmt->execute([$title, $status, $catId, $id]);
            $message = '✏️ Task updated on <strong>Master RDS</strong>';
            $messageType = 'info';
        }
    }

    if ($action === 'delete_todo') {
        $id = (int)$_POST['id'];
        if ($id) {
            $pdo->prepare('DELETE FROM todos WHERE id=?')->execute([$id]);
            $message = '🗑️ Task deleted from <strong>Master RDS</strong>';
            $messageType = 'danger';
        }
    }

    if ($action === 'create_category') {
        $name = trim($_POST['cat_name'] ?? '');
        if ($name) {
            $pdo->prepare('INSERT INTO categories (name) VALUES (?)')->execute([$name]);
            $message = '✅ Category created on <strong>Master RDS</strong>';
            $messageType = 'success';
        }
    }

    if ($action === 'delete_category') {
        $id = (int)$_POST['id'];
        if ($id) {
            // nullify FK before deleting
            $pdo->prepare('UPDATE todos SET category_id=NULL WHERE category_id=?')->execute([$id]);
            $pdo->prepare('DELETE FROM categories WHERE id=?')->execute([$id]);
            $message = '🗑️ Category deleted from <strong>Master RDS</strong>';
            $messageType = 'danger';
        }
    }
}

// ── READ OPERATIONS (replica) ────────────────────────────────
$edit = null;
$filter = $_GET['filter'] ?? 'all';
$search = trim($_GET['search'] ?? '');

try {
    $replica = getReplicaPDO();
    $replicaOk = true;

    // categories list
    $categories = $replica->query('SELECT * FROM categories ORDER BY name')->fetchAll();

    // todos with JOIN
    $where  = '';
    $params = [];
    if ($filter !== 'all') {
        $where = 'WHERE todos.status = ?';
        $params[] = $filter;
    }
    if ($search) {
        $where = $where ? $where . ' AND todos.title LIKE ?' : 'WHERE todos.title LIKE ?';
        $params[] = "%$search%";
    }
    $sql = "SELECT todos.id, todos.title, todos.status, todos.category_id,
                   categories.name AS category_name
            FROM todos
            LEFT JOIN categories ON todos.category_id = categories.id
            $where
            ORDER BY todos.id DESC";
    $stmt = $replica->prepare($sql);
    $stmt->execute($params);
    $todos = $stmt->fetchAll();

    // stats (also from replica)
    $stats = $replica->query(
        "SELECT status, COUNT(*) as cnt FROM todos GROUP BY status"
    )->fetchAll(PDO::FETCH_KEY_PAIR);

    $totalTodos      = array_sum($stats);
    $doneTodos       = $stats['Done'] ?? 0;
    $inProgressTodos = $stats['In Progress'] ?? 0;
    $pendingTodos    = $stats['Pending'] ?? 0;

    // edit mode?
    if (isset($_GET['edit'])) {
        $editId = (int)$_GET['edit'];
        $editStmt = $replica->prepare('SELECT * FROM todos WHERE id=?');
        $editStmt->execute([$editId]);
        $edit = $editStmt->fetch();
    }

} catch (PDOException $e) {
    $replicaOk = false;
    $replicaError = $e->getMessage();
    $todos = $categories = [];
    $totalTodos = $doneTodos = $inProgressTodos = $pendingTodos = 0;
}

$statuses = ['Pending', 'In Progress', 'Done'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Todo Manager · RDS Lab</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet"/>
<style>
:root {
  --bg:        #0d0f14;
  --surface:   #161921;
  --card:      #1e2130;
  --border:    #2a2f45;
  --text:      #e2e6f0;
  --muted:     #6b7394;
  --accent:    #5b8dee;
  --green:     #3ecf8e;
  --orange:    #f59e0b;
  --red:       #ef4444;
  --mono:      'DM Mono', monospace;
  --sans:      'DM Sans', system-ui, sans-serif;
}

* { box-sizing: border-box; margin: 0; padding: 0; }

body {
  background: var(--bg);
  color: var(--text);
  font-family: var(--sans);
  min-height: 100vh;
  line-height: 1.6;
}

/* ── HEADER ── */
.header {
  background: var(--surface);
  border-bottom: 1px solid var(--border);
  padding: 1rem 2rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
  position: sticky; top: 0; z-index: 50;
}
.header-brand {
  font-family: var(--mono);
  font-size: 1.1rem;
  color: var(--accent);
  letter-spacing: -.01em;
}
.header-brand span { color: var(--muted); }
.db-badges { display: flex; gap: .6rem; }
.badge {
  font-family: var(--mono);
  font-size: .7rem;
  padding: .25rem .6rem;
  border-radius: 4px;
  letter-spacing: .04em;
}
.badge-master  { background: rgba(91,141,238,.15); color: var(--accent); border: 1px solid rgba(91,141,238,.3); }
.badge-replica { background: rgba(62,207,142,.15); color: var(--green);  border: 1px solid rgba(62,207,142,.3); }
.badge-dot { display: inline-block; width: 6px; height: 6px; border-radius: 50%; margin-right: .35rem; vertical-align: middle; }
.badge-master  .badge-dot { background: var(--accent); }
.badge-replica .badge-dot { background: var(--green);  }

/* ── LAYOUT ── */
.layout {
  display: grid;
  grid-template-columns: 280px 1fr;
  max-width: 1400px;
  margin: 0 auto;
  padding: 2rem;
  gap: 2rem;
}

/* ── SIDEBAR ── */
.sidebar { display: flex; flex-direction: column; gap: 1.5rem; }
.card {
  background: var(--card);
  border: 1px solid var(--border);
  border-radius: 10px;
  overflow: hidden;
}
.card-header {
  padding: .8rem 1.2rem;
  background: var(--surface);
  border-bottom: 1px solid var(--border);
  font-size: .7rem;
  letter-spacing: .12em;
  text-transform: uppercase;
  color: var(--muted);
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.card-header .tag {
  font-size: .65rem;
  padding: .15rem .45rem;
  border-radius: 3px;
}
.card-body { padding: 1.2rem; }

/* stats */
.stats-grid { display: grid; grid-template-columns: 1fr 1fr; gap: .8rem; }
.stat-box { background: var(--surface); border: 1px solid var(--border); border-radius: 8px; padding: .8rem; text-align: center; }
.stat-num { font-family: var(--mono); font-size: 1.6rem; font-weight: 500; }
.stat-label { font-size: .72rem; color: var(--muted); text-transform: uppercase; letter-spacing: .08em; margin-top: .2rem; }
.stat-total .stat-num { color: var(--accent); }
.stat-done  .stat-num { color: var(--green); }
.stat-prog  .stat-num { color: var(--orange); }
.stat-pend  .stat-num { color: var(--muted); }

/* form inputs */
.form-group { margin-bottom: .9rem; }
.form-label { display: block; font-size: .72rem; letter-spacing: .1em; text-transform: uppercase; color: var(--muted); margin-bottom: .35rem; }
.form-control {
  width: 100%;
  background: var(--surface);
  border: 1px solid var(--border);
  color: var(--text);
  padding: .55rem .8rem;
  border-radius: 6px;
  font-family: var(--sans);
  font-size: .9rem;
  outline: none;
  transition: border-color .15s;
}
.form-control:focus { border-color: var(--accent); }
select.form-control option { background: var(--surface); }

.btn {
  display: inline-flex; align-items: center; gap: .4rem;
  padding: .55rem 1rem;
  border: none; border-radius: 6px;
  font-family: var(--sans); font-size: .85rem; font-weight: 500;
  cursor: pointer; transition: opacity .15s, transform .1s;
  text-decoration: none;
}
.btn:hover { opacity: .85; transform: translateY(-1px); }
.btn:active { transform: translateY(0); }
.btn-primary  { background: var(--accent); color: #fff; }
.btn-success  { background: var(--green);  color: #0d1f14; }
.btn-danger   { background: var(--red);    color: #fff; }
.btn-sm { padding: .3rem .65rem; font-size: .78rem; }
.btn-full { width: 100%; justify-content: center; }

/* categories list */
.cat-item {
  display: flex; align-items: center; justify-content: space-between;
  padding: .5rem .8rem;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 6px;
  margin-bottom: .5rem;
  font-size: .9rem;
}
.cat-name { display: flex; align-items: center; gap: .5rem; }
.cat-dot { width: 8px; height: 8px; border-radius: 50%; background: var(--accent); flex-shrink: 0; }

/* filters */
.filter-bar { display: flex; flex-wrap: wrap; gap: .5rem; margin-bottom: 1.2rem; }
.filter-btn {
  padding: .35rem .85rem;
  border: 1px solid var(--border);
  border-radius: 20px;
  background: transparent;
  color: var(--muted);
  font-family: var(--sans); font-size: .82rem;
  cursor: pointer; transition: all .15s;
  text-decoration: none;
}
.filter-btn:hover, .filter-btn.active { border-color: var(--accent); color: var(--accent); background: rgba(91,141,238,.08); }

/* search */
.search-row { display: flex; gap: .5rem; margin-bottom: 1.2rem; }
.search-row .form-control { flex: 1; }

/* todos table */
.todos-table { width: 100%; border-collapse: collapse; }
.todos-table th {
  font-size: .7rem; letter-spacing: .1em; text-transform: uppercase;
  color: var(--muted); padding: .6rem 1rem; text-align: left;
  border-bottom: 1px solid var(--border); font-weight: 500;
}
.todos-table td {
  padding: .75rem 1rem;
  border-bottom: 1px solid rgba(42,47,69,.6);
  font-size: .9rem;
  vertical-align: middle;
}
.todos-table tr:last-child td { border-bottom: none; }
.todos-table tr:hover td { background: rgba(91,141,238,.04); }

.todo-title { font-weight: 500; }
.todo-title.done { text-decoration: line-through; color: var(--muted); }

.status-pill {
  display: inline-block;
  font-size: .72rem; font-weight: 500; letter-spacing: .06em;
  padding: .2rem .55rem; border-radius: 20px;
}
.status-Done       { background: rgba(62,207,142,.15); color: var(--green); }
.status-Pending    { background: rgba(107,115,148,.15); color: var(--muted); }
.status-In.Progress { background: rgba(245,158,11,.15);  color: var(--orange); }

.cat-pill {
  font-size: .75rem; padding: .15rem .5rem; border-radius: 4px;
  background: rgba(91,141,238,.12); color: var(--accent);
  font-family: var(--mono);
}

.actions { display: flex; gap: .4rem; }

/* edit form (inline) */
.edit-card {
  background: rgba(91,141,238,.06);
  border: 1px solid rgba(91,141,238,.25);
  border-radius: 10px;
  padding: 1.5rem;
  margin-bottom: 1.5rem;
}
.edit-card h3 { font-size: .8rem; letter-spacing: .1em; text-transform: uppercase; color: var(--accent); margin-bottom: 1rem; }
.edit-grid { display: grid; grid-template-columns: 1fr 1fr 1fr auto; gap: .8rem; align-items: end; }

/* alert */
.alert {
  padding: .85rem 1.2rem; border-radius: 8px; margin-bottom: 1.5rem;
  font-size: .9rem; border: 1px solid;
}
.alert-success { background: rgba(62,207,142,.1);  border-color: rgba(62,207,142,.3); color: var(--green); }
.alert-info    { background: rgba(91,141,238,.1);  border-color: rgba(91,141,238,.3); color: var(--accent); }
.alert-warning { background: rgba(245,158,11,.1);  border-color: rgba(245,158,11,.3); color: var(--orange); }
.alert-danger  { background: rgba(239,68,68,.1);   border-color: rgba(239,68,68,.3);  color: var(--red); }

/* empty */
.empty-state { text-align: center; padding: 3rem 1rem; color: var(--muted); }
.empty-state .icon { font-size: 2.5rem; margin-bottom: .8rem; }

/* responsive */
@media (max-width: 900px) {
  .layout { grid-template-columns: 1fr; }
  .edit-grid { grid-template-columns: 1fr 1fr; }
}
@media (max-width: 600px) {
  .header { padding: .8rem 1rem; }
  .layout { padding: 1rem; }
  .edit-grid { grid-template-columns: 1fr; }
}
</style>
</head>
<body>

<!-- HEADER -->
<header class="header">
  <div class="header-brand">todo<span>_</span>manager <span>// RDS Lab #5</span></div>
  <div class="db-badges">
    <span class="badge badge-replica"><span class="badge-dot"></span>Replica — READ</span>
    <span class="badge badge-master"><span class="badge-dot"></span>Master — WRITE</span>
  </div>
</header>

<div class="layout">

  <!-- SIDEBAR -->
  <aside class="sidebar">

    <!-- Stats (from Replica) -->
    <div class="card">
      <div class="card-header">
        Statistics
        <span class="badge badge-replica tag">read replica</span>
      </div>
      <div class="card-body">
        <div class="stats-grid">
          <div class="stat-box stat-total">
            <div class="stat-num"><?= $totalTodos ?></div>
            <div class="stat-label">Total</div>
          </div>
          <div class="stat-box stat-done">
            <div class="stat-num"><?= $doneTodos ?></div>
            <div class="stat-label">Done</div>
          </div>
          <div class="stat-box stat-prog">
            <div class="stat-num"><?= $inProgressTodos ?></div>
            <div class="stat-label">In Progress</div>
          </div>
          <div class="stat-box stat-pend">
            <div class="stat-num"><?= $pendingTodos ?></div>
            <div class="stat-label">Pending</div>
          </div>
        </div>
      </div>
    </div>

    <!-- Add Todo (to Master) -->
    <div class="card">
      <div class="card-header">
        New Task
        <span class="badge badge-master tag">master</span>
      </div>
      <div class="card-body">
        <form method="POST">
          <input type="hidden" name="action" value="create_todo"/>
          <div class="form-group">
            <label class="form-label">Title</label>
            <input type="text" name="title" class="form-control" placeholder="Task title…" required/>
          </div>
          <div class="form-group">
            <label class="form-label">Category</label>
            <select name="category_id" class="form-control" required>
              <option value="">— select —</option>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Status</label>
            <select name="status" class="form-control">
              <?php foreach ($statuses as $s): ?>
                <option><?= $s ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <button type="submit" class="btn btn-primary btn-full">＋ Add Task</button>
        </form>
      </div>
    </div>

    <!-- Categories (from Replica) -->
    <div class="card">
      <div class="card-header">
        Categories
        <span class="badge badge-replica tag">read replica</span>
      </div>
      <div class="card-body">
        <?php foreach ($categories as $cat): ?>
          <div class="cat-item">
            <span class="cat-name">
              <span class="cat-dot"></span>
              <?= htmlspecialchars($cat['name']) ?>
            </span>
            <form method="POST" style="margin:0;" onsubmit="return confirm('Delete category?')">
              <input type="hidden" name="action" value="delete_category"/>
              <input type="hidden" name="id" value="<?= $cat['id'] ?>"/>
              <button type="submit" class="btn btn-danger btn-sm">✕</button>
            </form>
          </div>
        <?php endforeach; ?>
        <!-- Add category -->
        <form method="POST" style="display:flex;gap:.5rem;margin-top:.8rem;">
          <input type="hidden" name="action" value="create_category"/>
          <input type="text" name="cat_name" class="form-control" placeholder="New category…" required style="flex:1;"/>
          <button type="submit" class="btn btn-success" style="flex-shrink:0;">＋</button>
        </form>
      </div>
    </div>

  </aside>

  <!-- MAIN CONTENT -->
  <main>

    <!-- Alert -->
    <?php if ($message): ?>
      <div class="alert alert-<?= $messageType ?>"><?= $message ?></div>
    <?php endif; ?>

    <?php if (!$replicaOk): ?>
      <div class="alert alert-danger">⚠️ Read Replica connection failed: <?= htmlspecialchars($replicaError ?? '') ?></div>
    <?php endif; ?>

    <!-- Edit form -->
    <?php if ($edit): ?>
      <div class="edit-card">
        <h3>✏️ Edit Task — Writing to Master RDS</h3>
        <form method="POST">
          <input type="hidden" name="action" value="update_todo"/>
          <input type="hidden" name="id" value="<?= $edit['id'] ?>"/>
          <div class="edit-grid">
            <div class="form-group" style="margin:0">
              <label class="form-label">Title</label>
              <input type="text" name="title" class="form-control"
                     value="<?= htmlspecialchars($edit['title']) ?>" required/>
            </div>
            <div class="form-group" style="margin:0">
              <label class="form-label">Category</label>
              <select name="category_id" class="form-control">
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= $cat['id'] ?>"
                    <?= $cat['id'] == $edit['category_id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cat['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group" style="margin:0">
              <label class="form-label">Status</label>
              <select name="status" class="form-control">
                <?php foreach ($statuses as $s): ?>
                  <option <?= $edit['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <button type="submit" class="btn btn-primary" style="margin-top:1.6rem;">Save</button>
            </div>
          </div>
        </form>
      </div>
    <?php endif; ?>

    <!-- Filter + Search (Replica) -->
    <div class="card">
      <div class="card-header">
        Task List
        <span class="badge badge-replica tag">read replica</span>
      </div>
      <div class="card-body">
        <!-- Search -->
        <form method="GET" class="search-row">
          <input type="text" name="search" class="form-control"
                 placeholder="Search tasks…" value="<?= htmlspecialchars($search) ?>"/>
          <?php if ($filter !== 'all'): ?>
            <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>"/>
          <?php endif; ?>
          <button type="submit" class="btn btn-primary">🔍</button>
          <?php if ($search || $filter !== 'all'): ?>
            <a href="index.php" class="btn" style="background:var(--surface);border:1px solid var(--border);">✕ Clear</a>
          <?php endif; ?>
        </form>

        <!-- Filters -->
        <div class="filter-bar">
          <?php
          $filterOpts = ['all' => 'All', 'Pending' => 'Pending', 'In Progress' => 'In Progress', 'Done' => 'Done'];
          foreach ($filterOpts as $val => $label):
            $active = $filter === $val ? 'active' : '';
            $href = 'index.php?filter=' . urlencode($val) . ($search ? '&search='.urlencode($search) : '');
          ?>
            <a href="<?= $href ?>" class="filter-btn <?= $active ?>"><?= $label ?></a>
          <?php endforeach; ?>
        </div>

        <!-- Table -->
        <?php if (empty($todos)): ?>
          <div class="empty-state">
            <div class="icon">📭</div>
            <div>No tasks found.</div>
          </div>
        <?php else: ?>
          <table class="todos-table">
            <thead>
              <tr>
                <th>#</th>
                <th>Title</th>
                <th>Category</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($todos as $todo): ?>
                <tr>
                  <td style="color:var(--muted);font-family:var(--mono);font-size:.8rem;"><?= $todo['id'] ?></td>
                  <td>
                    <span class="todo-title <?= $todo['status'] === 'Done' ? 'done' : '' ?>">
                      <?= htmlspecialchars($todo['title']) ?>
                    </span>
                  </td>
                  <td>
                    <?php if ($todo['category_name']): ?>
                      <span class="cat-pill"><?= htmlspecialchars($todo['category_name']) ?></span>
                    <?php else: ?>
                      <span style="color:var(--muted);font-size:.8rem;">—</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php
                    $sc = str_replace(' ', '.', $todo['status']);
                    ?>
                    <span class="status-pill status-<?= $sc ?>"><?= $todo['status'] ?></span>
                  </td>
                  <td>
                    <div class="actions">
                      <a href="?edit=<?= $todo['id'] ?>&filter=<?= urlencode($filter) ?><?= $search ? '&search='.urlencode($search) : '' ?>"
                         class="btn btn-primary btn-sm">✏️ Edit</a>
                      <form method="POST" style="margin:0;" onsubmit="return confirm('Delete this task?')">
                        <input type="hidden" name="action" value="delete_todo"/>
                        <input type="hidden" name="id" value="<?= $todo['id'] ?>"/>
                        <button type="submit" class="btn btn-danger btn-sm">🗑️</button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>

      </div>
    </div>

    <!-- DB Info Footer -->
    <div style="margin-top:1.5rem;padding:1rem 1.2rem;background:var(--surface);border:1px solid var(--border);border-radius:8px;font-family:var(--mono);font-size:.75rem;color:var(--muted);display:flex;gap:2rem;flex-wrap:wrap;">
      <span>📖 <strong style="color:var(--green)">READ</strong> → <?= htmlspecialchars(DB_REPLICA_HOST) ?></span>
      <span>✏️  <strong style="color:var(--accent)">WRITE</strong> → <?= htmlspecialchars(DB_MASTER_HOST) ?></span>
    </div>

  </main>
</div>

</body>
</html>
