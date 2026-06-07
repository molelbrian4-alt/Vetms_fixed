<?php
// ============================================================
// appointments.php — Full CRUD for Appointments
// ============================================================
require_once 'config/db.php';
require_once 'includes/auth.php';

requireLogin();

$db     = getDB();
$userId = (int)$_SESSION['user_id'];

// ── Verify session user still exists in DB ────────────────
// Prevents foreign key errors if DB was re-imported after login
$checkUser = $db->prepare('SELECT id FROM users WHERE id = ? LIMIT 1');
$checkUser->execute([$userId]);
if (!$checkUser->fetch()) {
    // Session user no longer exists — force logout and re-login
    session_destroy();
    header('Location: login.php?reason=session_expired');
    exit;
}

// ──────────────────────────────────────────────────────────
// Handle POST actions: add / update / delete
// ──────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = input('action');

    // ── Add new appointment ───────────────────────────────
    if ($action === 'add') {
        $patient = input('patient_name');
        $date    = input('appt_date');
        $status  = input('status');
        $notes   = input('notes');

        $errors = [];
        if (empty($patient)) $errors[] = 'Patient name is required.';
        if (empty($date))    $errors[] = 'Appointment date is required.';
        if (!in_array($status, ['pending','finished','cancelled'])) {
            $errors[] = 'Invalid status.';
        }

        if (empty($errors)) {
            $stmt = $db->prepare(
                'INSERT INTO appointments (patient_name, appt_date, status, notes, created_by)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([$patient, $date, $status, $notes ?: null, $userId]);
            setFlash('success', "Appointment for '$patient' added successfully.");
        } else {
            setFlash('error', implode(' ', $errors));
        }

    // ── Update existing appointment ───────────────────────
    } elseif ($action === 'update') {
        $id      = (int)input('appt_id');
        $patient = input('patient_name');
        $date    = input('appt_date');
        $status  = input('status');
        $notes   = input('notes');

        $errors = [];
        if ($id <= 0)        $errors[] = 'Invalid appointment ID.';
        if (empty($patient)) $errors[] = 'Patient name is required.';
        if (empty($date))    $errors[] = 'Appointment date is required.';
        if (!in_array($status, ['pending','finished','cancelled'])) {
            $errors[] = 'Invalid status.';
        }

        if (empty($errors)) {
            $stmt = $db->prepare(
                'UPDATE appointments
                 SET patient_name = ?, appt_date = ?, status = ?, notes = ?
                 WHERE id = ?'
            );
            $stmt->execute([$patient, $date, $status, $notes ?: null, $id]);
            setFlash('success', "Appointment updated successfully.");
        } else {
            setFlash('error', implode(' ', $errors));
        }

    // ── Delete appointment ────────────────────────────────
    } elseif ($action === 'delete') {
        $id = (int)input('appt_id');
        if ($id > 0) {
            $stmt = $db->prepare('DELETE FROM appointments WHERE id = ?');
            $stmt->execute([$id]);
            setFlash('success', 'Appointment deleted successfully.');
        } else {
            setFlash('error', 'Invalid appointment ID.');
        }
    }

    // PRG pattern — redirect after POST
    header('Location: appointments.php');
    exit;
}

// ──────────────────────────────────────────────────────────
// Filtering & Search (GET)
// ──────────────────────────────────────────────────────────
$filterStatus = input('status', 'GET');         // 'pending'|'finished'|'cancelled'|''
$search       = input('search', 'GET');          // patient name search
$sortBy       = input('sort', 'GET', 'appt_date');
$sortDir      = input('dir',  'GET', 'desc');

// Whitelist sort column and direction to prevent SQL injection
$allowedSort = ['appt_date','patient_name','status','created_at'];
$allowedDir  = ['asc','desc'];
if (!in_array($sortBy, $allowedSort))  $sortBy = 'appt_date';
if (!in_array($sortDir, $allowedDir))  $sortDir = 'desc';

$where  = [];
$params = [];

if ($filterStatus && in_array($filterStatus, ['pending','finished','cancelled'])) {
    $where[]  = 'a.status = ?';
    $params[] = $filterStatus;
}
if ($search) {
    $where[]  = 'a.patient_name LIKE ?';
    $params[] = '%' . $search . '%';
}

$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$query = "SELECT a.*, u.full_name AS staff_name
          FROM appointments a
          JOIN users u ON u.id = a.created_by
          $whereSQL
          ORDER BY $sortBy $sortDir";

$stmt = $db->prepare($query);
$stmt->execute($params);
$appointments = $stmt->fetchAll();

// If editing, load the record to pre-fill the modal
$editRecord = null;
if (isset($_GET['edit']) && (int)$_GET['edit'] > 0) {
    $editStmt = $db->prepare('SELECT * FROM appointments WHERE id = ? LIMIT 1');
    $editStmt->execute([(int)$_GET['edit']]);
    $editRecord = $editStmt->fetch();
}

// ── Helper: sort link builder ────────────────────────────
function sortLink(string $col, string $currentCol, string $currentDir): string
{
    $newDir = ($col === $currentCol && $currentDir === 'asc') ? 'desc' : 'asc';
    $icon   = '';
    if ($col === $currentCol) {
        $icon = $currentDir === 'asc' ? ' ▲' : ' ▼';
    }
    $qs = http_build_query(array_merge($_GET, ['sort' => $col, 'dir' => $newDir]));
    return "<a href='appointments.php?$qs' class='text-decoration-none text-dark'>"
         . ucfirst(str_replace('_', ' ', $col)) . $icon . "</a>";
}

// ── Status badge helper ───────────────────────────────────
function statusBadge(string $status): string
{
    return "<span class='badge badge-$status px-2 py-1'>" . ucfirst($status) . "</span>";
}

$pageTitle = 'Appointments';
require_once 'includes/header.php';
?>

<!-- ── Page Header ────────────────────────────────────────── -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold mb-0">
        <i class="bi bi-calendar-check me-2 text-primary"></i>Appointments
    </h2>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#apptModal">
        <i class="bi bi-plus-circle me-1"></i>New Appointment
    </button>
</div>

<!-- ── Filters & Search ───────────────────────────────────── -->
<div class="card mb-4">
    <div class="card-body py-3">
        <form method="GET" action="appointments.php" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small fw-semibold mb-1">Search Patient</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control"
                           placeholder="Type patient name..."
                           value="<?= htmlspecialchars($search) ?>">
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Filter Status</label>
                <select name="status" class="form-select">
                    <option value="">All Statuses</option>
                    <option value="pending"   <?= $filterStatus === 'pending'   ? 'selected' : '' ?>>Pending</option>
                    <option value="finished"  <?= $filterStatus === 'finished'  ? 'selected' : '' ?>>Finished</option>
                    <option value="cancelled" <?= $filterStatus === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                </select>
            </div>
            <div class="col-md-auto d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-funnel me-1"></i>Filter
                </button>
                <a href="appointments.php" class="btn btn-outline-secondary">
                    <i class="bi bi-x-circle me-1"></i>Clear
                </a>
            </div>
            <!-- Preserve sort state across filter -->
            <input type="hidden" name="sort" value="<?= htmlspecialchars($sortBy) ?>">
            <input type="hidden" name="dir"  value="<?= htmlspecialchars($sortDir) ?>">
        </form>
    </div>
</div>

<!-- ── Appointments Table ─────────────────────────────────── -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th><?= sortLink('patient_name', $sortBy, $sortDir) ?></th>
                        <th><?= sortLink('appt_date', $sortBy, $sortDir) ?></th>
                        <th><?= sortLink('status', $sortBy, $sortDir) ?></th>
                        <th>Notes</th>
                        <th>Added By</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($appointments)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-5">
                            <i class="bi bi-calendar-x display-6 d-block mb-2 opacity-25"></i>
                            No appointments found.
                            <?php if ($search || $filterStatus): ?>
                                <a href="appointments.php">Clear filters</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($appointments as $i => $appt): ?>
                    <tr>
                        <td class="text-muted small"><?= $i + 1 ?></td>
                        <td class="fw-semibold"><?= htmlspecialchars($appt['patient_name']) ?></td>
                        <td><?= date('M j, Y', strtotime($appt['appt_date'])) ?></td>
                        <td><?= statusBadge($appt['status']) ?></td>
                        <td class="small text-muted" style="max-width:200px">
                            <?php if ($appt['notes']): ?>
                                <span class="d-inline-block text-truncate" style="max-width:180px"
                                      title="<?= htmlspecialchars($appt['notes']) ?>">
                                    <?= htmlspecialchars($appt['notes']) ?>
                                </span>
                            <?php else: ?>
                                <span class="opacity-50">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="small text-muted"><?= htmlspecialchars($appt['staff_name']) ?></td>
                        <td class="text-end">
                            <!-- Edit button — opens modal pre-filled -->
                            <a href="appointments.php?edit=<?= $appt['id'] ?><?=
                                ($search      ? '&search='.urlencode($search)       : '') .
                                ($filterStatus? '&status='.urlencode($filterStatus) : '') ?>"
                               class="btn btn-sm btn-outline-primary me-1"
                               title="Edit">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <!-- Delete form -->
                            <form method="POST" action="appointments.php"
                                  class="d-inline"
                                  onsubmit="return confirm('Delete appointment for <?= addslashes(htmlspecialchars($appt['patient_name'])) ?>?');">
                                <input type="hidden" name="action"   value="delete">
                                <input type="hidden" name="appt_id"  value="<?= $appt['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer text-muted small">
        <?= count($appointments) ?> record<?= count($appointments) !== 1 ? 's' : '' ?> found.
    </div>
</div>

<!-- ══════════════════════════════════════════════════════════
     Add / Edit Appointment Modal
══════════════════════════════════════════════════════════ -->
<?php
// Determine if we are in edit mode
$isEdit      = $editRecord !== null;
$modalTitle  = $isEdit ? 'Edit Appointment' : 'New Appointment';
$formAction  = 'add';
$apptId      = '';
$patientVal  = '';
$dateVal     = date('Y-m-d');
$statusVal   = 'pending';
$notesVal    = '';

if ($isEdit) {
    $formAction = 'update';
    $apptId     = $editRecord['id'];
    $patientVal = $editRecord['patient_name'];
    $dateVal    = $editRecord['appt_date'];
    $statusVal  = $editRecord['status'];
    $notesVal   = $editRecord['notes'] ?? '';
}
?>

<div class="modal fade" id="apptModal" tabindex="-1" aria-labelledby="apptModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="appointments.php">
                <input type="hidden" name="action"  value="<?= $formAction ?>">
                <input type="hidden" name="appt_id" value="<?= $apptId ?>">

                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="apptModalLabel">
                        <i class="bi bi-calendar-plus me-2"></i><?= $modalTitle ?>
                    </h5>
                    <button type="button" class="btn-close btn-close-white"
                            data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <!-- Patient Name -->
                    <div class="mb-3">
                        <label for="patient_name" class="form-label fw-semibold">Patient Name <span class="text-danger">*</span></label>
                        <input type="text"
                               id="patient_name"
                               name="patient_name"
                               class="form-control"
                               value="<?= htmlspecialchars($patientVal) ?>"
                               placeholder="Full patient name"
                               required maxlength="150">
                    </div>

                    <!-- Date -->
                    <div class="mb-3">
                        <label for="appt_date" class="form-label fw-semibold">Appointment Date <span class="text-danger">*</span></label>
                        <input type="date"
                               id="appt_date"
                               name="appt_date"
                               class="form-control"
                               value="<?= htmlspecialchars($dateVal) ?>"
                               required>
                    </div>

                    <!-- Status -->
                    <div class="mb-3">
                        <label for="status" class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
                        <select id="status" name="status" class="form-select" required>
                            <option value="pending"   <?= $statusVal === 'pending'   ? 'selected' : '' ?>>🕐 Pending</option>
                            <option value="finished"  <?= $statusVal === 'finished'  ? 'selected' : '' ?>>✅ Finished</option>
                            <option value="cancelled" <?= $statusVal === 'cancelled' ? 'selected' : '' ?>>❌ Cancelled</option>
                        </select>
                    </div>

                    <!-- Staff Notes -->
                    <div class="mb-1">
                        <label for="notes" class="form-label fw-semibold">Staff Notes</label>
                        <textarea id="notes"
                                  name="notes"
                                  class="form-control"
                                  rows="3"
                                  placeholder="Optional notes about this appointment..."
                                  maxlength="1000"><?= htmlspecialchars($notesVal) ?></textarea>
                        <div class="form-text">Max 1,000 characters.</div>
                    </div>
                </div>

                <div class="modal-footer">
                    <a href="appointments.php" class="btn btn-secondary">
                        <i class="bi bi-x me-1"></i>Cancel
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-<?= $isEdit ? 'save' : 'plus-circle' ?> me-1"></i>
                        <?= $isEdit ? 'Save Changes' : 'Add Appointment' ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
// Auto-open the modal when in edit mode or when coming from a failed add
$extraJs = '';
if ($isEdit) {
    $extraJs = '<script>
        document.addEventListener("DOMContentLoaded", function () {
            var modal = new bootstrap.Modal(document.getElementById("apptModal"));
            modal.show();
        });
    </script>';
}

require_once 'includes/footer.php';
?>
