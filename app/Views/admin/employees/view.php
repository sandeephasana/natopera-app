<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="row">
    <div class="col-12">
        <div class="page-title-box">
             <div class="page-title-right">
                <a data-back href="<?= base_url('admin/employees') ?>" class="btn btn-secondary btn-sm"><i class="ri-arrow-left-line me-1"></i> Back to List</a>
            </div>
             <h4 class="ds-page-title">Employee Details</h4>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-xl-4 col-lg-5">
        <div class="ds-card text-center">
            <div class="card-body">
                <?php 
                    $avatar = $employee['profile_image'] ?? '';
                    if (empty($avatar) || !file_exists(FCPATH . $avatar)) {
                         $avatar = 'assets/images/users/avatar-1.jpg';
                    }
                ?>
                <img src="<?= base_url($avatar) ?>" class="rounded-circle avatar-lg img-thumbnail" alt="profile-image" width="60" height="60" style="object-fit: cover;">

                <h4 class="mb-0 mt-2"><?= htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']) ?></h4>
                <p class="text-muted font-14"><?= htmlspecialchars($employee['empDesignation'] ?? 'N/A') ?></p>
                
                <span class="ds-badge bg-<?= ($employee['empStatus'] ?? '0') == '1' ? 'success' : 'danger' ?>">
                    <?= ($employee['empStatus'] ?? '0') == '1' ? 'Active' : 'Inactive' ?>
                </span>

                <div class="text-start mt-3">
                    <h4 class="font-13 text-uppercase">About :</h4>
                    <p class="text-muted font-13 mb-3">
                        Employee ID: <strong><?= htmlspecialchars($employee['empCode'] ?? 'N/A') ?></strong>
                    </p>
                    <p class="text-muted mb-2 font-13"><strong>Full Name :</strong> <span class="ms-2"><?= htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']) ?></span></p>

                    <p class="text-muted mb-2 font-13"><strong>Mobile :</strong><span class="ms-2"><?= htmlspecialchars($employee['empContact'] ?? 'N/A') ?></span></p>

                    <p class="text-muted mb-2 font-13"><strong>Email :</strong> <span class="ms-2"><?= htmlspecialchars($employee['empEmail']) ?></span></p>

                    <p class="text-muted mb-1 font-13"><strong>Location :</strong> <span class="ms-2">IND</span></p>
                </div>

                <div class="text-start mt-3">
                    <h4 class="font-13 text-uppercase">Emergency Contact :</h4>
                    <p class="text-muted mb-2 font-13"><strong>Person :</strong> <span class="ms-2"><?= htmlspecialchars($employee['emergency_contact_person'] ?? 'N/A') ?></span></p>
                    <p class="text-muted mb-2 font-13"><strong>Number :</strong> <span class="ms-2"><?= htmlspecialchars($employee['emergency_contact_num'] ?? 'N/A') ?></span></p>
                </div>

            </div> <!-- end card-body -->
        </div> <!-- end card -->
        
        <div class="ds-card">
            <div class="card-body">
                <h4 class="header-title mb-3">Employment Info</h4>
                <div class="table-responsive">
                    <table class="table table-sm table-borderless table-centered mb-0">
                        <tbody>
                            <tr>
                                <th>Joining Date:</th>
                                <td><?= isset($employee['empJoin']) ? date('d M Y', strtotime($employee['empJoin'])) : 'N/A' ?></td>
                            </tr>
                            <tr>
                                <th>Date of Birth:</th>
                                <td><?= isset($employee['empDob']) ? date('d M Y', strtotime($employee['empDob'])) : 'N/A' ?></td>
                            </tr>
                            <tr>
                                <th>DOB (PAN):</th>
                                <td><?= isset($employee['pan_dob']) && $employee['pan_dob'] != '0000-00-00' ? date('d M Y', strtotime($employee['pan_dob'])) : 'N/A' ?></td>
                            </tr>
                             <tr>
                                <th>CTC (Annual):</th>
                                <td><?= isset($employee['emCpostToCompany']) ? number_format($employee['emCpostToCompany']) : 'N/A' ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div> <!-- end col-->

    <div class="col-xl-8 col-lg-7">
        <div class="ds-card">
            <div class="card-body">
                <h4 class="header-title mb-3">Address Information</h4>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                             <label class="form-label fw-bold">Current Address</label>
                             <p class="text-muted p-2 bg-light rounded"><?= nl2br(htmlspecialchars($employee['empCurrentaddr'] ?? 'N/A')) ?></p>
                        </div>
                    </div>
                     <div class="col-md-6">
                        <div class="mb-3">
                             <label class="form-label fw-bold">Permanent Address</label>
                             <p class="text-muted p-2 bg-light rounded"><?= nl2br(htmlspecialchars($employee['empPermanentaddr'] ?? 'N/A')) ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        

        
        <div class="ds-card">
            <div class="card-body">
                 <h4 class="header-title mb-3">Documents</h4>
                 
                 <!-- ID & Address Proof (Existing) -->
                 <div class="row mb-4">
                    <div class="col-md-6">
                        <label class="form-label fw-bold d-block">ID Proof</label>
                        <?php if (!empty($employee['empIdProof']) && file_exists(FCPATH . $employee['empIdProof'])): 
                            $ext = strtolower(pathinfo($employee['empIdProof'], PATHINFO_EXTENSION));
                        ?>
                            <a href="<?= base_url($employee['empIdProof']) ?>" target="_blank" class="text-decoration-none">
                                <?php if ($ext === 'pdf'): ?>
                                    <div class="p-2 border rounded text-center bg-light">
                                        <i class="ri-file-pdf-line text-danger h4"></i> <span class="text-dark small">View PDF</span>
                                    </div>
                                <?php else: ?>
                                    <img src="<?= base_url($employee['empIdProof']) ?>" class="img-thumbnail" style="max-height: 100px;" alt="ID Proof">
                                <?php endif; ?>
                            </a>
                        <?php else: ?>
                            <span class="text-muted small">Not uploaded</span>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold d-block">Address Proof</label>
                        <?php if (!empty($employee['empAddressProof']) && file_exists(FCPATH . $employee['empAddressProof'])): 
                             $ext = strtolower(pathinfo($employee['empAddressProof'], PATHINFO_EXTENSION));
                        ?>
                             <a href="<?= base_url($employee['empAddressProof']) ?>" target="_blank" class="text-decoration-none">
                                <?php if ($ext === 'pdf'): ?>
                                    <div class="p-2 border rounded text-center bg-light">
                                        <i class="ri-file-pdf-line text-danger h4"></i> <span class="text-dark small">View PDF</span>
                                    </div>
                                <?php else: ?>
                                    <img src="<?= base_url($employee['empAddressProof']) ?>" class="img-thumbnail" style="max-height: 100px;" alt="Address Proof">
                                <?php endif; ?>
                            </a>
                        <?php else: ?>
                            <span class="text-muted small">Not uploaded</span>
                        <?php endif; ?>
                    </div>
                 </div>

                 <hr>
                 
                 <div class="d-flex justify-content-between align-items-center mb-3">
                     <h4 class="header-title mb-0">Documents</h4>
                     <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#uploadDocModal">
                         <i class="ri-add-line"></i> Add Document
                     </button>
                 </div>

                 <!-- HR Documents List -->
                 <div class="row">
                     <?php if(empty($documents)): ?>
                        <div class="col-12 text-muted">No documents uploaded yet.</div>
                     <?php else: ?>
                        <?php foreach ($documents as $doc): 
                            $ext = strtolower(pathinfo($doc['file_path'], PATHINFO_EXTENSION));
                        ?>
                        <div class="col-md-4 mb-3">
                            <div class="ds-card border mb-0">
                                <div class="card-body p-2">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="text-truncate">
                                            <h5 class="font-14 text-truncate my-1" title="<?= htmlspecialchars($doc['doc_name']) ?>">
                                                <?= htmlspecialchars($doc['doc_name']) ?>
                                            </h5>
                                            <p class="mb-0 text-muted font-12"><?= date('d M Y', strtotime($doc['uploaded_at'])) ?></p>
                                        </div>
                                        <div class="dropdown float-end">
                                            <a href="#" class="dropdown-toggle arrow-none text-muted" data-bs-toggle="dropdown" aria-expanded="false">
                                                <i class="ri-more-fill"></i>
                                            </a>
                                            <div class="dropdown-menu dropdown-menu-end">
                                                <a href="<?= base_url($doc['file_path']) ?>" target="_blank" class="dropdown-item">
                                                    <i class="ri-eye-line me-2"></i> View
                                                </a>
                                                <div class="dropdown-divider"></div>
                                                <form action="<?= base_url('admin/employees/delete_document') ?>" method="POST" onsubmit="return confirm('Are you sure?');">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="document_id" value="<?= $doc['id'] ?>">
                                                    <button type="submit" class="dropdown-item text-danger">
                                                        <i class="ri-delete-bin-line me-2"></i> Delete
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mt-2">
                                        <a href="<?= base_url($doc['file_path']) ?>" target="_blank" class="text-decoration-none">
                                            <?php if ($ext === 'pdf'): ?>
                                                <i class="ri-file-pdf-line text-danger me-1"></i>
                                            <?php else: ?>
                                                <i class="ri-image-line text-success me-1"></i>
                                            <?php endif; ?>
                                            View File
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                     <?php endif; ?>
                 </div>

                 <!-- Generic Upload Modal -->
                 <div class="modal fade" id="uploadDocModal" tabindex="-1">
                     <div class="modal-dialog">
                         <form action="<?= base_url('admin/employees/upload_document') ?>" method="POST" enctype="multipart/form-data">
                             <?= csrf_field() ?>
                             <div class="modal-content">
                                 <div class="modal-header">
                                     <h5 class="modal-title">Upload New Document</h5>
                                     <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                 </div>
                                 <div class="modal-body">
                                     <input type="hidden" name="employee_id" value="<?= $employee['id'] ?>">
                                     <div class="mb-3">
                                         <label class="form-label">Document Name <span class="text-danger">*</span></label>
                                         <input type="text" name="document_name" class="form-control" placeholder="e.g. Offer Letter, Visa, Certificate" required>
                                     </div>
                                     <div class="mb-3">
                                         <label class="form-label">File <span class="text-danger">*</span></label>
                                         <input type="file" name="document_file" class="form-control" required>
                                     </div>
                                 </div>
                                 <div class="modal-footer">
                                     <button type="submit" class="btn btn-primary">Upload</button>
                                 </div>
                             </div>
                         </form>
                     </div>
                 </div>
            </div>
        </div>

        <!-- Exit Details Card -->
        <div class="ds-card">
            <div class="card-body">
                <h4 class="header-title mb-3">Exit Details</h4>
                <form action="<?= base_url('admin/employees/update_exit_details') ?>" method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="employee_id" value="<?= $employee['id'] ?>">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Last Working Day</label>
                            <input type="date" name="last_working_day" class="form-control" value="<?= $employee['last_working_day'] ?? '' ?>">
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Exit Notes / Comments</label>
                            <textarea name="exit_notes" class="form-control" rows="3"><?= htmlspecialchars($employee['exit_notes'] ?? '') ?></textarea>
                        </div>
                    </div>
                    
                    <div class="text-end">
                        <button type="submit" class="btn btn-primary">Save Exit Details</button>
                    </div>
                </form>
            </div>
        </div>
        <!-- 
        <div class="ds-card">
            <div class="card-body">
                 <h4 class="header-title mb-3">Recent Activity</h4>
                 <p class="text-muted">No recent activity recorded.</p>
            </div>
        </div>
        -->

    </div> <!-- end col -->
</div>
<?= $this->endSection() ?>
