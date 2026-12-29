<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>

<style>
/* ══════════════════════════════════════════════════════════════
   Task Board (Kanban) — Modern UI
══════════════════════════════════════════════════════════════ */
:root {
    --kb-radius:  14px;
    --kb-border:  #e4e8f0;
    --kb-shadow:  0 2px 12px rgba(0,0,0,.07);
}

.kb-root { padding: 4px 0 48px; }

/* ── Hero header ── */
.kb-hero {
    background: linear-gradient(135deg, #0d1b2a, #0f3460);
    border-radius: var(--kb-radius);
    padding: 22px 28px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 14px;
    margin-bottom: 22px;
    box-shadow: 0 4px 24px rgba(13,27,42,.18);
}
.kb-hero-left { display: flex; flex-direction: column; gap: 4px; }
.kb-hero-title {
    font-size: 22px;
    font-weight: 900;
    color: #fff;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
}
.kb-hero-sub { font-size: 15px; color: rgba(255,255,255,.55); margin: 0; }

/* ── Stat chips inside hero ── */
.kb-stat-chips { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
.kb-chip {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    background: rgba(255,255,255,.10);
    border: 1px solid rgba(255,255,255,.18);
    border-radius: 30px;
    padding: 6px 14px;
    font-size: 14.5px;
    font-weight: 700;
    color: #fff;
    white-space: nowrap;
}
.kb-chip-dot {
    width: 9px;
    height: 9px;
    border-radius: 50%;
    flex-shrink: 0;
}

/* ── Filter toolbar ── */
.kb-toolbar {
    background: #fff;
    border: 1px solid var(--kb-border);
    border-radius: var(--kb-radius);
    padding: 14px 18px;
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 22px;
    box-shadow: var(--kb-shadow);
}

/* ── Kanban columns ── */
.kb-col-card {
    background: #fff;
    border-radius: var(--kb-radius);
    box-shadow: var(--kb-shadow);
    border: 1px solid var(--kb-border);
    overflow: hidden;
}
.kb-col-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 14px 16px 12px;
    border-bottom: 2px solid var(--kb-border);
}
.kb-col-title {
    display: flex;
    align-items: center;
    gap: 9px;
    font-size: 16px;
    font-weight: 700;
    color: #1a2942;
    margin: 0;
}
.kb-col-accent {
    width: 11px;
    height: 11px;
    border-radius: 50%;
    flex-shrink: 0;
}
.kb-col-count {
    font-size: 13.5px;
    font-weight: 700;
    padding: 2px 9px;
    border-radius: 20px;
}
.kb-col-body {
    padding: 12px;
    min-height: 120px;
}

/* ── Drag handle cursor on the list ── */
.tasklist { min-height: 60px; }

/* ── Task cards ── */
.task-card {
    border-radius: 10px !important;
    border: 1px solid var(--kb-border) !important;
    box-shadow: 0 1px 6px rgba(0,0,0,.05) !important;
    transition: transform .16s ease, box-shadow .16s ease;
    cursor: grab;
    margin-bottom: 10px !important;
}
.task-card:last-child { margin-bottom: 0 !important; }
.task-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(0,0,0,.12) !important;
}
.task-card:active { cursor: grabbing; }

/* Priority badges */
.badge-priority-high    { background: #fee2e2; color: #b91c1c; font-size: 13px; font-weight: 700; padding: 3px 9px; border-radius: 20px; }
.badge-priority-medium  { background: #fef3c7; color: #92400e; font-size: 13px; font-weight: 700; padding: 3px 9px; border-radius: 20px; }
.badge-priority-low     { background: #d1fae5; color: #065f46; font-size: 13px; font-weight: 700; padding: 3px 9px; border-radius: 20px; }
.badge-priority-default { background: #f1f5f9; color: #475569; font-size: 13px; font-weight: 700; padding: 3px 9px; border-radius: 20px; }

/* Priority left-border accent */
.task-card.priority-high   { border-left: 3px solid #ef4444 !important; }
.task-card.priority-medium { border-left: 3px solid #f59e0b !important; }
.task-card.priority-low    { border-left: 3px solid #10b981 !important; }

/* Avatar */
.kb-avatar {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid #fff;
    box-shadow: 0 1px 4px rgba(0,0,0,.12);
}
.kb-avatar-initials {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: linear-gradient(135deg, #0f3460, #3b82f6);
    color: #fff;
    font-size: 14px;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 2px solid #fff;
    box-shadow: 0 1px 4px rgba(0,0,0,.12);
    flex-shrink: 0;
}

/* ── Dragula ghost ── */
.gu-mirror {
    opacity: .85;
    transform: rotate(1.5deg);
    box-shadow: 0 10px 30px rgba(0,0,0,.18) !important;
}
.gu-transit { opacity: .4; }
</style>

<div class="container-fluid kb-root">

    <!-- ── Hero Bar ── -->
    <div class="kb-hero">
        <div class="kb-hero-left">
            <h4 class="kb-hero-title">
                <i class="ri-layout-column-line"></i> Task Board
            </h4>
            <p class="kb-hero-sub">Drag cards between columns to update task status.</p>
        </div>

        <!-- Stat chips -->
        <div class="kb-stat-chips">
            <span class="kb-chip">
                <span class="kb-chip-dot" style="background:#94a3b8;"></span>
                To Do &nbsp;<strong><?= count($kanban['todo']) ?></strong>
            </span>
            <span class="kb-chip">
                <span class="kb-chip-dot" style="background:#3b82f6;"></span>
                In Progress &nbsp;<strong><?= count($kanban['progress']) ?></strong>
            </span>
            <span class="kb-chip">
                <span class="kb-chip-dot" style="background:#f59e0b;"></span>
                On Hold &nbsp;<strong><?= count($kanban['on_hold']) ?></strong>
            </span>
            <span class="kb-chip">
                <span class="kb-chip-dot" style="background:#10b981;"></span>
                Done &nbsp;<strong><?= count($kanban['done']) ?></strong>
            </span>
        </div>
    </div>

    <!-- ── Filter Toolbar ── -->
    <form class="kb-toolbar" method="get" action="<?= base_url('admin/kanban') ?>">

        <!-- View Type Toggle -->
        <div class="btn-group" role="group" aria-label="Filter Type">
            <input type="radio" class="btn-check" name="filter_type" id="filterAll" value="all" <?= ($filterType === 'all') ? 'checked' : '' ?>>
            <label class="btn btn-outline-secondary btn-sm" for="filterAll">All</label>

            <input type="radio" class="btn-check" name="filter_type" id="filterDay" value="day" <?= ($filterType === 'day') ? 'checked' : '' ?>>
            <label class="btn btn-outline-secondary btn-sm" for="filterDay">Day</label>

            <input type="radio" class="btn-check" name="filter_type" id="filterMonth" value="month" <?= ($filterType === 'month') ? 'checked' : '' ?>>
            <label class="btn btn-outline-secondary btn-sm" for="filterMonth">Month</label>
        </div>

        <!-- Date Input -->
        <div class="input-group input-group-sm" id="dayInputGroup" style="width: 180px; <?= ($filterType !== 'day') ? 'display:none;' : '' ?>">
            <input type="text" class="form-control" name="date" value="<?= $selectedDate ?>" placeholder="Select Date" data-provider="flatpickr" data-date-format="Y-m-d">
            <span class="input-group-text bg-primary border-primary text-white">
                <i class="ri-calendar-line"></i>
            </span>
        </div>

        <!-- Month Input -->
        <div class="input-group input-group-sm" id="monthInputGroup" style="width: 180px; <?= ($filterType !== 'month') ? 'display:none;' : '' ?>">
            <input type="month" class="form-control" name="month" value="<?= $selectedMonth ?>">
        </div>

        <!-- Employee Select -->
        <div style="min-width: 200px; max-width: 250px;">
            <select class="form-select form-select-sm select2" name="employee_id">
                <option value="">All Employees</option>
                <?php foreach ($employees as $emp): ?>
                    <option value="<?= $emp['id'] ?>" <?= ($selectedEmployee == $emp['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit" class="btn btn-primary btn-sm">
            <i class="ri-equalizer-line me-1"></i> Filter
        </button>

        <a href="<?= base_url('admin/kanban') ?>" class="btn btn-light btn-sm">
            <i class="ri-refresh-line me-1"></i> Reset
        </a>

        <!-- On Hold toggle — pushed to right -->
        <div class="ms-auto d-flex align-items-center gap-2">
            <div class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" id="toggleOnHold">
                <label class="form-check-label text-nowrap small fw-semibold text-muted" for="toggleOnHold">
                    Show On Hold
                </label>
            </div>
        </div>
    </form>

    <!-- ── Kanban Board ── -->
    <div class="row kanban-board g-3" data-plugin="dragula" data-containers='["todo", "progress", "on_hold", "done"]'>

        <!-- To Do -->
        <div class="col-lg-4 kanban-col">
            <div class="kb-col-card">
                <div class="kb-col-header" style="border-bottom-color: #94a3b8;">
                    <h6 class="kb-col-title">
                        <span class="kb-col-accent" style="background:#94a3b8;"></span>
                        To Do
                    </h6>
                    <span class="kb-col-count" style="background:#f1f5f9; color:#475569;">
                        <?= count($kanban['todo']) ?>
                    </span>
                </div>
                <div class="kb-col-body">
                    <div class="tasklist" id="todo">
                        <?php foreach ($kanban['todo'] as $task): ?>
                            <?= view('admin/kanban/card_partial', ['task' => $task]) ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- In Progress -->
        <div class="col-lg-4 kanban-col">
            <div class="kb-col-card">
                <div class="kb-col-header" style="border-bottom-color: #3b82f6;">
                    <h6 class="kb-col-title">
                        <span class="kb-col-accent" style="background:#3b82f6;"></span>
                        In Progress
                    </h6>
                    <span class="kb-col-count" style="background:#dbeafe; color:#1e40af;">
                        <?= count($kanban['progress']) ?>
                    </span>
                </div>
                <div class="kb-col-body">
                    <div class="tasklist" id="progress">
                        <?php foreach ($kanban['progress'] as $task): ?>
                            <?= view('admin/kanban/card_partial', ['task' => $task]) ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- On Hold (hidden by default) -->
        <div class="col-lg-3 d-none kanban-col" id="col-on-hold">
            <div class="kb-col-card">
                <div class="kb-col-header" style="border-bottom-color: #f59e0b;">
                    <h6 class="kb-col-title">
                        <span class="kb-col-accent" style="background:#f59e0b;"></span>
                        On Hold
                    </h6>
                    <span class="kb-col-count" style="background:#fef3c7; color:#92400e;">
                        <?= count($kanban['on_hold']) ?>
                    </span>
                </div>
                <div class="kb-col-body">
                    <div class="tasklist" id="on_hold">
                        <?php foreach ($kanban['on_hold'] as $task): ?>
                            <?= view('admin/kanban/card_partial', ['task' => $task]) ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Done -->
        <div class="col-lg-4 kanban-col">
            <div class="kb-col-card">
                <div class="kb-col-header" style="border-bottom-color: #10b981;">
                    <h6 class="kb-col-title">
                        <span class="kb-col-accent" style="background:#10b981;"></span>
                        Done
                    </h6>
                    <span class="kb-col-count" style="background:#d1fae5; color:#065f46;">
                        <?= count($kanban['done']) ?>
                    </span>
                </div>
                <div class="kb-col-body">
                    <div class="tasklist" id="done">
                        <?php foreach ($kanban['done'] as $task): ?>
                            <?= view('admin/kanban/card_partial', ['task' => $task]) ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

    </div><!-- /.kanban-board -->

</div><!-- /.kb-root -->

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<!-- Dragula js -->
<script src="<?= base_url('assets/vendor/dragula/dragula.min.js') ?>"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Toggle On Hold Column Logic
    const toggleSwitch = document.getElementById('toggleOnHold');
    const onHoldCol = document.getElementById('col-on-hold');
    const allCols = document.querySelectorAll('.kanban-col');

    toggleSwitch.addEventListener('change', function() {
        if (this.checked) {
            // Show On Hold
            onHoldCol.classList.remove('d-none');
            // Change all cols to col-lg-3
            allCols.forEach(col => {
                col.classList.remove('col-lg-4');
                col.classList.add('col-lg-3');
            });
        } else {
            // Hide On Hold
            onHoldCol.classList.add('d-none');
            // Change visible cols to col-lg-4
            allCols.forEach(col => {
                if(col.id !== 'col-on-hold') {
                    col.classList.remove('col-lg-3');
                    col.classList.add('col-lg-4');
                }
            });
        }
    });

    // Filter Toggle Toggle
    const filterRadios = document.getElementsByName('filter_type');
    const dayGroup = document.getElementById('dayInputGroup');
    const monthGroup = document.getElementById('monthInputGroup');

    filterRadios.forEach(radio => {
        radio.addEventListener('change', function() {
            if (this.value === 'day') {
                dayGroup.style.display = 'flex';
                monthGroup.style.display = 'none';
            } else if (this.value === 'month') {
                dayGroup.style.display = 'none';
                monthGroup.style.display = 'flex';
            } else {
                // All
                dayGroup.style.display = 'none';
                monthGroup.style.display = 'none';
            }
        });
    });

    // Initialize Dragula
    var containers = [
        document.getElementById('todo'),
        document.getElementById('progress'),
        document.getElementById('on_hold'),
        document.getElementById('done')
    ];

    var drake = dragula(containers);

    drake.on('drop', function (el, target, source, sibling) {
        var taskId = el.getAttribute('data-id');
        var newStatus = target.getAttribute('id'); // The ID of the container is the status

        // Calculate new position (index)
        var children = Array.from(target.children);
        var newIndex = children.indexOf(el);

        // Send AJAX request
        var formData = new FormData();
        formData.append('task_id', taskId);
        formData.append('status', newStatus);
        formData.append('position', newIndex);

        fetch('<?= base_url('admin/kanban/update') ?>', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if(data.status !== 'success') {
                 // Revert move if failed (Dragula doesn't strictly support easy revert, usually reload or move back)
                 alert('Failed to update task status');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred');
        });
    });
});
</script>
<?= $this->endSection() ?>
