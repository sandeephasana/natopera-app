<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
.pg{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;background:var(--bg-primary);min-height:100vh;padding:22px 24px 60px;color:var(--text-primary);}

/* This page has 5 KPI tiles, not the shared grid's default 4 — same component, a wider desktop row. */
.ds-kpi-grid.cols-5{grid-template-columns:repeat(5,1fr);}
@media(max-width:1100px){.ds-kpi-grid.cols-5{grid-template-columns:repeat(3,1fr);}}
@media(max-width:768px){.ds-kpi-grid.cols-5{grid-template-columns:repeat(2,1fr);}}

/* Modern Filter trigger button */
.btn-filter {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: var(--bg-card);
  border: 1.5px solid var(--border-color);
  color: var(--text-body);
  border-radius: 12px;
  padding: 8px 16px;
  font-size: 15px;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.2s;
  margin-bottom: 20px;
}
.btn-filter:hover {
  border-color: var(--color-info);
  color: var(--color-info);
  background: var(--bg-hover);
}
.filter-count-badge {
  background: var(--color-info);
  color: #fff;
  border-radius: 99px;
  font-size: 12px;
  padding: 2px 6px;
  font-weight: 800;
  line-height: 1;
}

/* Filter Modal Popup Overlay */
.filter-overlay {
  display: none;
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.45);
  z-index: 9999;
  align-items: center;
  justify-content: center;
}
.filter-overlay.open {
  display: flex;
}
.filter-modal {
  background: var(--bg-card);
  border-radius: 22px;
  padding: 28px 30px;
  width: 100%;
  max-width: 440px;
  box-shadow: var(--shadow-modal);
  position: relative;
  color: var(--text-primary);
  animation: filterModalFade 0.2s ease-out;
}
@keyframes filterModalFade {
  from { opacity: 0; margin-top: -15px; }
  to { opacity: 1; margin-top: 0; }
}
.filter-close-btn {
  position: absolute;
  top: 18px;
  right: 18px;
  background: none;
  border: none;
  font-size: 26px;
  color: var(--text-secondary);
  cursor: pointer;
  transition: color 0.15s;
  line-height: 1;
}
.filter-close-btn:hover {
  color: var(--text-primary);
}
.filter-modal-title {
  font-size: 19px;
  font-weight: 900;
  color: var(--text-primary);
  margin: 0 0 20px;
  display: flex;
  align-items: center;
  gap: 8px;
}
.modal-label {
  display: block;
  font-size: 14px;
  font-weight: 700;
  color: var(--text-body);
  margin-bottom: 6px;
}
.modal-input {
  width: 100%;
  padding: 10px 14px;
  border: 1.5px solid var(--border-field);
  border-radius: 12px;
  font-size: 15px;
  font-weight: 600;
  outline: none;
  background: var(--bg-field);
  color: var(--text-primary);
  box-sizing: border-box;
  transition: all 0.2s;
}
.modal-input:focus {
  border-color: var(--border-focus);
  box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.08);
}
.filter-modal-actions {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-top: 24px;
}
.btn-reset-filters {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 11px 20px;
  background: var(--bg-card-2);
  color: var(--text-body);
  border: none;
  border-radius: 12px;
  font-size: 15px;
  font-weight: 700;
  text-decoration: none;
  cursor: pointer;
  flex: 1;
  transition: background 0.15s;
}
.btn-reset-filters:hover {
  background: var(--bg-hover);
}
.btn-apply-filters {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 11px 20px;
  background: linear-gradient(135deg, #0284c7, #38bdf8);
  color: #fff;
  border: none;
  border-radius: 12px;
  font-size: 15px;
  font-weight: 800;
  cursor: pointer;
  flex: 2;
  box-shadow: 0 4px 12px rgba(2, 132, 199, 0.2);
  transition: transform 0.15s;
}
.btn-apply-filters:hover {
  transform: translateY(-1px);
}

/* Custom Option Chips Selection */
.chip-group {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-top: 4px;
}
.chip-opt {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 8px 14px;
  background: var(--bg-card-2);
  border: 1.5px solid transparent;
  color: var(--text-body);
  border-radius: 10px;
  font-size: 14px;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.2s;
  user-select: none;
}
.chip-opt:hover {
  background: var(--bg-hover);
  color: var(--text-primary);
}
.chip-opt input[type="radio"] {
  display: none;
}
.chip-opt.active {
  background: var(--bg-info);
  border-color: var(--color-info);
  color: var(--color-info);
}
.date-range-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
}

/* Table */
table{width:100%;border-collapse:collapse;}
th{font-size:12.5px;font-weight:800;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.8px;padding:10px 14px;border-bottom:1px solid var(--border-2);text-align:left;background:var(--bg-card-2);white-space:nowrap;}
td{padding:11px 14px;border-bottom:1px solid var(--border-2);font-size:15px;color:var(--text-body);vertical-align:middle;}
tr:last-child td{border-bottom:none;}
tr:hover td{background:var(--bg-hover);}
tr.clickable-row{cursor:pointer;}

/* Action buttons */
.act-btn{display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:8px;font-size:14px;border:none;cursor:pointer;text-decoration:none;transition:transform 0.15s;}
.act-btn:hover{transform:translateY(-1px);}
.act-approve{background:var(--bg-success);color:var(--text-success);}
.act-reject{background:var(--bg-danger);color:var(--text-danger);}
.act-edit{background:var(--bg-info);color:var(--color-info);}
.act-del{background:var(--bg-card-2);color:var(--text-secondary);}

/* Review Modal */
.modal-backdrop{display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:9999;align-items:center;justify-content:center;}
.modal-backdrop.open{display:flex;}
.nmodal{background:var(--bg-card);border-radius:22px;padding:28px 30px;width:100%;max-width:420px;box-shadow:var(--shadow-modal);position:relative;box-sizing:border-box;color:var(--text-primary);}
.modal-title{font-size:19px;font-weight:900;color:var(--text-primary);margin:0 0 18px;}
.nmodal textarea{width:100%;padding:11px 14px;border:1.5px solid var(--border-field);border-radius:12px;font-size:15px;font-family:inherit;outline:none;resize:vertical;min-height:85px;box-sizing:border-box;background:var(--bg-field);color:var(--text-primary);}
.nmodal textarea:focus{border-color:var(--border-focus);}
.modal-actions{display:flex;gap:10px;margin-top:20px;justify-content:flex-end;}
.modal-cancel{padding:10px 20px;border-radius:12px;border:1.5px solid var(--border-color);background:var(--bg-card);color:var(--text-primary);font-size:15px;font-weight:700;cursor:pointer;}
.modal-confirm{padding:10px 22px;border-radius:12px;border:none;font-size:15px;font-weight:800;cursor:pointer;color:#fff;}
.modal-confirm.approve{background:#059669;}
.modal-confirm.reject{background:#dc2626;}

.mb {
  margin-bottom: 18px;
}

@media (max-width: 768px) {
  .wrapper,
  html[data-layout-mode=detached]:not([data-layout=topnav]) .wrapper {
    margin-left: 0 !important;
    margin-right: 0 !important;
    width: 100% !important;
  }
}

@media (max-width: 640px) {
  .page-content {
    padding: 0 !important;
  }
  .page-container {
    padding: 0 !important;
  }
  .pg {
    padding: 16px 12px 40px;
  }
  .ds-page-hd {
    flex-direction: column;
    align-items: stretch;
    gap: 10px;
  }
  .ds-btn {
    width: 100%;
    justify-content: center;
    box-sizing: border-box;
  }

  .btn-filter {
    width: 100%;
    justify-content: center;
    padding: 11px !important;
  }

  .filter-modal {
    max-width: calc(100% - 24px);
    padding: 22px;
  }
  .date-range-grid {
    grid-template-columns: 1fr !important;
    gap: 10px !important;
  }

  /* Desktop table hide, mobile card show */
  .requests-desktop {
    display: none;
  }
  .requests-mobile {
    display: block;
    padding: 8px 12px;
  }

  .request-mobile-card {
    background: var(--bg-card);
    border-radius: 18px;
    border: 1px solid var(--border-color);
    box-shadow: var(--shadow-card);
    padding: 16px;
    margin-bottom: 12px;
    position: relative;
    transition: transform 0.2s;
  }
  .request-mobile-card:hover {
    transform: translateY(-2px);
  }
  .request-mobile-hd {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
  }
  .request-mobile-id {
    font-size: 13px;
    font-weight: 700;
    color: var(--text-secondary);
  }
  .request-mobile-affiliate {
    font-size: 16px;
    font-weight: 800;
    color: var(--text-primary);
    margin-bottom: 4px;
  }
  .request-mobile-school {
    font-size: 13.5px;
    color: var(--text-secondary);
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    gap: 4px;
  }
  .request-mobile-details {
    background: var(--bg-card-2);
    border: 1px solid var(--border-2);
    border-radius: 12px;
    padding: 10px 12px;
    font-size: 14px;
    color: var(--text-body);
    margin-bottom: 12px;
  }
  .request-mobile-details div {
    margin-bottom: 4px;
    display: flex;
    align-items: center;
    gap: 6px;
  }
  .request-mobile-details div:last-child {
    margin-bottom: 0;
  }
  .request-mobile-details i {
    color: var(--text-secondary);
    width: 14px;
  }
  .request-mobile-reason {
    font-size: 13.5px;
    color: var(--text-secondary);
    background: var(--bg-card-2);
    border: 1px solid var(--border-2);
    padding: 8px 10px;
    border-radius: 8px;
    word-break: break-word;
    margin-bottom: 12px;
  }
  .request-mobile-actions {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
  }
  .request-mobile-actions button,
  .request-mobile-actions a {
    flex: 1;
    justify-content: center;
    box-sizing: border-box;
    padding: 9px !important;
    font-size: 14px !important;
  }
  .request-mobile-actions form {
    flex: 1;
    display: flex;
  }
  .request-mobile-actions form button {
    width: 100%;
  }
}

@media (min-width: 641px) {
  .requests-desktop {
    display: block;
  }
  .requests-mobile {
    display: none;
  }
}
</style>

<div class="pg">

    <!-- Header -->
    <div class="ds-page-hd">
        <div>
            <h1 class="ds-page-title">Additional Hours Requests<?= help_button('admin.additional_hours') ?></h1>
            <p class="ds-page-sub">Rental affiliate requests for extra studio time beyond their weekly schedule</p>
        </div>
        <?php if (in_array($role ?? '', ['super_admin','school_admin','affiliate_admin'])): ?>
        <a href="<?= base_url('admin/additional-hours/create') ?>" class="ds-btn">
            <i class="ri-add-line"></i> New Request
        </a>
        <?php endif; ?>
    </div>

    <!-- Flash messages -->
    <?php if (session()->getFlashdata('success')): ?>
        <div class="ds-alert ds-alert-success"><i class="ri-checkbox-circle-line"></i> <?= session()->getFlashdata('success') ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?>
        <div class="ds-alert ds-alert-danger"><i class="ri-error-warning-line"></i> <?= session()->getFlashdata('error') ?></div>
    <?php endif; ?>

    <!-- KPI cards -->
    <div class="ds-kpi-grid cols-5">
        <div class="ds-kpi">
            <div class="ds-kpi-ic blue"><i class="ri-folders-line"></i></div>
            <div><div class="ds-kpi-val"><?= $stats['total'] ?></div><div class="ds-kpi-lbl">Total</div></div>
        </div>
        <div class="ds-kpi">
            <div class="ds-kpi-ic amber"><i class="ri-time-line"></i></div>
            <div><div class="ds-kpi-val"><?= $stats['pending'] ?></div><div class="ds-kpi-lbl">Pending</div></div>
        </div>
        <div class="ds-kpi">
            <div class="ds-kpi-ic green"><i class="ri-checkbox-circle-line"></i></div>
            <div><div class="ds-kpi-val"><?= $stats['approved'] ?></div><div class="ds-kpi-lbl">Approved</div></div>
        </div>
        <div class="ds-kpi">
            <div class="ds-kpi-ic red"><i class="ri-close-circle-line"></i></div>
            <div><div class="ds-kpi-val"><?= $stats['rejected'] ?></div><div class="ds-kpi-lbl">Rejected</div></div>
        </div>
        <div class="ds-kpi">
            <div class="ds-kpi-ic purple"><i class="ri-history-line"></i></div>
            <div><div class="ds-kpi-val"><?= $stats['approved_hours_month'] ?>h</div><div class="ds-kpi-lbl">Approved Hrs</div></div>
        </div>
    </div>

    <!-- Filter Button Trigger -->
    <button type="button" class="btn-filter" onclick="openFilters()">
      <i class="ri-equalizer-line"></i> Filter Requests
      <?php
        $activeFilterCount = 0;
        if(!empty($filters['status'])) $activeFilterCount++;
        if(!empty($filters['affiliate_id'])) $activeFilterCount++;
        if(!empty($filters['date_from'])) $activeFilterCount++;
        if(!empty($filters['date_to'])) $activeFilterCount++;
        if($activeFilterCount > 0):
      ?>
        <span class="filter-count-badge"><?= $activeFilterCount ?></span>
      <?php endif; ?>
    </button>

    <!-- Table / Content -->
    <div class="ds-tbl">
        <?php if (empty($requests)): ?>
            <div class="ds-empty"><i class="ri-time-line"></i><p>No additional hours requests found.</p></div>
        <?php else: ?>

        <!-- Desktop Table View -->
        <div class="requests-desktop" style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Affiliate</th>
                        <th>School</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Duration</th>
                        <th>Location</th>
                        <th>Status</th>
                        <th>Reason</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($requests as $r): ?>
                    <tr class="clickable-row" onclick="if(!event.target.closest('button') && !event.target.closest('a') && !event.target.closest('form')) window.location='<?= base_url('admin/additional-hours/view/'.$r['id']) ?>'">
                        <td style="color:var(--text-secondary);font-size:13px;">#<?= $r['id'] ?></td>
                        <td>
                            <div style="font-weight:700;font-size:14px;"><?= esc($r['affiliate_name'] ?? '—') ?></div>
                        </td>
                        <td style="font-size:14px;"><?= esc($r['school_name'] ?? '—') ?></td>
                        <td>
                            <div style="font-weight:700;font-size:14px;"><?= date('D, d M Y', strtotime($r['request_date'])) ?></div>
                        </td>
                        <td style="font-size:14px;font-weight:600;">
                            <?= date('g:i A', strtotime($r['start_time'])) ?> – <?= date('g:i A', strtotime($r['end_time'])) ?>
                        </td>
                        <td style="font-size:14px;">
                            <?php
                                $mins = $r['duration_minutes'] ?? 0;
                                echo $mins >= 60 ? floor($mins/60).'h '.($mins%60 ? ($mins%60).'m' : '') : $mins.'m';
                            ?>
                        </td>
                        <td style="font-size:14px;"><?= esc($r['location_name'] ?? '—') ?></td>
                        <td><span class="ds-badge-<?= esc($r['status'], 'attr') ?>"><?= ucfirst($r['status']) ?></span></td>
                        <td>
                            <div style="max-width:160px;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="<?= esc($r['reason'] ?? '') ?>">
                                <?= esc($r['reason'] ?? '—') ?>
                            </div>
                        </td>
                        <td>
                            <div style="display:flex;gap:4px;flex-wrap:wrap;">
                                <?php if ($r['status'] === 'pending' && in_array($role ?? '', ['super_admin','school_admin'])): ?>
                                    <button class="act-btn act-approve"
                                        onclick="openReviewModal(<?= $r['id'] ?>,'approve')"
                                        title="Approve"><i class="ri-check-line"></i></button>
                                    <button class="act-btn act-reject"
                                        onclick="openReviewModal(<?= $r['id'] ?>,'reject')"
                                        title="Reject"><i class="ri-close-line"></i></button>
                                <?php endif; ?>
                                <?php if ($r['status'] === 'pending'): ?>
                                    <a href="<?= base_url('admin/additional-hours/edit/'.$r['id']) ?>"
                                       class="act-btn act-edit" title="Edit"><i class="ri-edit-line"></i></a>
                                    <form method="post" action="<?= base_url('admin/additional-hours/delete/'.$r['id']) ?>"
                                        onsubmit="return confirm('Delete this request?');" style="display:inline;margin:0;">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="act-btn act-del" title="Delete"><i class="ri-delete-bin-line"></i></button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Mobile Requests List View -->
        <div class="requests-mobile">
            <?php foreach ($requests as $r): ?>
            <div class="request-mobile-card" onclick="if(!event.target.closest('button') && !event.target.closest('a') && !event.target.closest('form')) window.location='<?= base_url('admin/additional-hours/view/'.$r['id']) ?>'">
                <div class="request-mobile-hd">
                    <span class="request-mobile-id">#<?= $r['id'] ?></span>
                    <span class="ds-badge-<?= esc($r['status'], 'attr') ?>"><?= ucfirst($r['status']) ?></span>
                </div>

                <div class="request-mobile-affiliate"><?= esc($r['affiliate_name'] ?? '—') ?></div>
                <div class="request-mobile-school"><i class="ri-bank-line"></i> <?= esc($r['school_name'] ?? '—') ?></div>

                <div class="request-mobile-details">
                    <div><i class="ri-calendar-line"></i> <?= date('D, d M Y', strtotime($r['request_date'])) ?></div>
                    <div><i class="ri-time-line"></i> <?= date('g:i A', strtotime($r['start_time'])) ?> – <?= date('g:i A', strtotime($r['end_time'])) ?></div>
                    <div><i class="ri-hourglass-line"></i> <?php $mins = $r['duration_minutes'] ?? 0; echo $mins >= 60 ? floor($mins/60).'h '.($mins%60 ? ($mins%60).'m' : '') : $mins.'m'; ?></div>
                    <?php if(!empty($r['location_name'])): ?>
                        <div><i class="ri-map-pin-line"></i> <?= esc($r['location_name']) ?></div>
                    <?php endif; ?>
                </div>

                <?php if(!empty($r['reason'])): ?>
                <div class="request-mobile-reason">
                    <strong>Reason:</strong> <?= esc($r['reason']) ?>
                </div>
                <?php endif; ?>

                <div class="request-mobile-actions">
                    <?php if ($r['status'] === 'pending' && in_array($role ?? '', ['super_admin','school_admin'])): ?>
                        <button class="act-btn act-approve" onclick="openReviewModal(<?= $r['id'] ?>,'approve')"><i class="ri-check-line"></i> Approve</button>
                        <button class="act-btn act-reject" onclick="openReviewModal(<?= $r['id'] ?>,'reject')"><i class="ri-close-line"></i> Reject</button>
                    <?php endif; ?>
                    <?php if ($r['status'] === 'pending'): ?>
                        <a href="<?= base_url('admin/additional-hours/edit/'.$r['id']) ?>" class="act-btn act-edit"><i class="ri-edit-line"></i> Edit</a>
                        <form method="post" action="<?= base_url('admin/additional-hours/delete/'.$r['id']) ?>" onsubmit="return confirm('Delete this request?');" style="margin:0;">
                            <?= csrf_field() ?>
                            <button type="submit" class="act-btn act-del"><i class="ri-delete-bin-line"></i> Delete</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php endif; ?>
    </div>
</div>

<!-- Filters Modal Popup Overlay -->
<div class="filter-overlay" id="filter-overlay">
  <div class="filter-modal">
    <button type="button" onclick="closeFilters()" class="filter-close-btn">&times;</button>
    <h3 class="filter-modal-title"><i class="ri-equalizer-line" style="color:var(--color-info);"></i> Filter Requests</h3>

    <form method="GET" id="filterForm">
      <!-- Status Option Chips -->
      <div class="mb">
        <label class="modal-label">Status</label>
        <div class="chip-group">
          <label class="chip-opt <?= empty($filters['status'])?'active':'' ?>">
            <input type="radio" name="status" value="" <?= empty($filters['status'])?'checked':'' ?>>
            All Statuses
          </label>
          <?php foreach (['pending','approved','rejected'] as $s): ?>
            <label class="chip-opt <?= ($filters['status'] ?? '') === $s ? 'active' : '' ?>">
              <input type="radio" name="status" value="<?= $s ?>" <?= ($filters['status'] ?? '') === $s ? 'checked' : '' ?>>
              <?= ucfirst($s) ?>
            </label>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Affiliate Option Chips -->
      <?php if (!empty($affiliates)): ?>
      <div class="mb">
        <label class="modal-label">Rental Affiliate</label>
        <div class="chip-group">
          <label class="chip-opt <?= empty($filters['affiliate_id'])?'active':'' ?>">
            <input type="radio" name="affiliate_id" value="" <?= empty($filters['affiliate_id'])?'checked':'' ?>>
            All Affiliates
          </label>
          <?php foreach ($affiliates as $a): ?>
            <label class="chip-opt <?= (int)($filters['affiliate_id'] ?? 0) === (int)$a['id'] ? 'active' : '' ?>">
              <input type="radio" name="affiliate_id" value="<?= $a['id'] ?>" <?= (int)($filters['affiliate_id'] ?? 0) === (int)$a['id'] ? 'checked' : '' ?>>
              <?= esc($a['name']) ?>
            </label>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <!-- Date Range picker -->
      <div class="mb date-range-grid">
        <div>
          <label class="modal-label">From Date</label>
          <input type="date" name="date_from" value="<?= esc($filters['date_from'] ?? '') ?>" class="modal-input">
        </div>
        <div>
          <label class="modal-label">To Date</label>
          <input type="date" name="date_to" value="<?= esc($filters['date_to'] ?? '') ?>" class="modal-input">
        </div>
      </div>

      <div class="filter-modal-actions">
        <a href="<?= base_url('admin/additional-hours') ?>" class="btn-reset-filters">Reset</a>
        <button type="submit" class="btn-apply-filters">Apply Filters</button>
      </div>
    </form>
  </div>
</div>

<!-- Review Modal -->
<div class="modal-backdrop" id="reviewModal">
    <div class="nmodal">
        <h3 class="modal-title" id="modalTitle">Review Request</h3>
        <form method="post" id="reviewForm">
            <?= csrf_field() ?>
            <label class="modal-label">Notes (optional)</label>
            <textarea name="notes" placeholder="Add a note for the affiliate..."></textarea>
            <div class="modal-actions">
                <button type="button" class="modal-cancel" onclick="closeModal()">Cancel</button>
                <button type="submit" class="modal-confirm" id="modalConfirmBtn">Confirm</button>
            </div>
        </form>
    </div>
</div>

<script>
function openFilters() {
  document.getElementById('filter-overlay').classList.add('open');
}

function closeFilters() {
  document.getElementById('filter-overlay').classList.remove('open');
}

document.getElementById('filter-overlay').addEventListener('click', function(e) {
  if (e.target === this) closeFilters();
});

// Javascript to handle chip selection highlight
document.querySelectorAll('.chip-opt').forEach(chip => {
  chip.addEventListener('click', function() {
    const group = this.parentElement;
    group.querySelectorAll('.chip-opt').forEach(c => c.classList.remove('active'));
    this.classList.add('active');
  });
});

function openReviewModal(id, action) {
    const modal = document.getElementById('reviewModal');
    const form  = document.getElementById('reviewForm');
    const title = document.getElementById('modalTitle');
    const btn   = document.getElementById('modalConfirmBtn');
    const base  = '<?= base_url('admin/additional-hours') ?>';

    form.action = base + '/' + action + '/' + id;
    title.textContent = action === 'approve' ? 'Approve Request' : 'Reject Request';
    btn.className = 'modal-confirm ' + action;
    btn.textContent = action === 'approve' ? 'Approve' : 'Reject';
    modal.classList.add('open');
}
function closeModal() {
    document.getElementById('reviewModal').classList.remove('open');
}
document.getElementById('reviewModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});
</script>
<?= $this->endSection() ?>
