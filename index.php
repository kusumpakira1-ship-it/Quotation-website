<?php
/**
 * Commercial Layer Chicks Vaccination Schedule Manager
 * Main Interface Template with Multi-Batch Management & Custom Batch Dropdown
 */
require_once __DIR__ . '/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vaccination Schedule Manager | Commercial Layer Chicks</title>
    <meta name="description" content="Commercial Layer Chicks Vaccination Schedule Manager for poultry farming - Dynamic date calculator and multi-batch flock vaccine tracking system.">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="container">
    <!-- Top Header -->
    <header class="app-header">
        <div class="brand">
            <div class="brand-icon">
                <svg width="28" height="28" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                </svg>
            </div>
            <div class="brand-text">
                <h1>Vaccine Schedule Manager</h1>
                <p>Commercial Layer Chicks Management System</p>
            </div>
        </div>

        <div class="header-actions">
            <button class="theme-toggle" id="themeToggle" title="Toggle Theme">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="5"></circle>
                    <path d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"></path>
                </svg>
                <span>Theme</span>
            </button>
            <button class="btn btn-secondary" id="btnExportCsv">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                    <polyline points="7 10 12 15 17 10"></polyline>
                    <line x1="12" y1="15" x2="12" y2="3"></line>
                </svg>
                Export Excel/CSV
            </button>
            <button class="btn btn-primary" id="btnPrintSchedule">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <polyline points="6 9 6 2 18 2 18 9"></polyline>
                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                    <rect x="6" y="14" width="12" height="8"></rect>
                </svg>
                Print / Save PDF
            </button>
        </div>
    </header>

    <!-- Print Only Header Information -->
    <div class="print-header-info">
        <div>
            <strong>Farm Name:</strong> <span id="printFarmName">Commercial Layer Poultry Farm</span><br>
            <strong>Batch ID:</strong> <span id="printFlockName">Flock #1</span>
        </div>
        <div>
            <strong>Total Birds:</strong> <span id="printBirdsCount">24,000</span><br>
            <strong>Chicks Arrival Date:</strong> <span id="printArrivalDate">--</span>
        </div>
    </div>

    <!-- Controls & Multi-Batch Selector Card -->
    <section class="controls-card">
        <div class="controls-grid">
            <!-- 1st: Custom Interactive Batch ID Dropdown -->
            <div class="form-group">
                <label for="batchDropdownToggle">Batch ID (Select or Create)</label>
                <div style="display: flex; gap: 0.4rem; position: relative;">
                    <div class="custom-dropdown" id="batchCustomDropdown">
                        <button type="button" class="dropdown-toggle-btn" id="batchDropdownToggle">
                            <span id="activeBatchText">Loading Batches...</span>
                            <span class="dropdown-arrow">▼</span>
                        </button>
                        <div class="dropdown-menu-list" id="dropdownMenuList">
                            <!-- Populated dynamically via JS -->
                        </div>
                    </div>
                    <button type="button" class="btn btn-primary" id="btnOpenNewBatch" title="Create New Batch / Flock" style="padding: 0 0.8rem; font-size: 0.8rem; flex-shrink: 0;">
                        + New
                    </button>
                </div>
            </div>

            <!-- 2nd: Chicks Arrival Date (1st Day) -->
            <div class="form-group">
                <label for="arrivalDate">Chicks Arrival Date (1st Day)</label>
                <input type="date" id="arrivalDate" class="input-control" value="<?php echo date('Y-m-d'); ?>">
            </div>

            <!-- 3rd: Total Birds Count -->
            <div class="form-group">
                <label for="birdsCount">Total Birds Count</label>
                <input type="text" id="birdsCount" class="input-control" placeholder="e.g. 24,000 Birds">
            </div>

            <!-- 4th: Farm / Doctor Notes -->
            <div class="form-group">
                <label for="farmName">Farm / Doctor Notes</label>
                <input type="text" id="farmName" class="input-control" placeholder="e.g. Green Valley Farm">
            </div>
        </div>
    </section>

    <!-- Metrics Summary Cards -->
    <section class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon total">📋</div>
            <div class="stat-info">
                <div class="num" id="statTotal">0</div>
                <div class="label">Total Vaccines</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon done">✅</div>
            <div class="stat-info">
                <div class="num" id="statDone">0</div>
                <div class="label">Completed</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon pending">⏳</div>
            <div class="stat-info">
                <div class="num" id="statPending">0</div>
                <div class="label">Pending</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon overdue">⚠️</div>
            <div class="stat-info">
                <div class="num" id="statOverdue">0</div>
                <div class="label">Overdue Tasks</div>
            </div>
        </div>
    </section>

    <!-- Toolbar & Filters -->
    <section class="toolbar">
        <div class="filters-group">
            <button class="btn-filter active" data-filter="all">All Items</button>
            <button class="btn-filter" data-filter="pending">Pending</button>
            <button class="btn-filter" data-filter="overdue">Overdue</button>
            <button class="btn-filter" data-filter="done">Completed</button>
        </div>

        <div class="toolbar-right">
            <div class="search-box">
                <span class="search-icon">🔍</span>
                <input type="text" id="searchInput" class="input-control" placeholder="Search vaccine name...">
            </div>
            <button class="btn btn-primary" id="btnAddVaccine">
                <span>+</span> Add Vaccine / Task
            </button>
            <button class="btn btn-secondary btn-danger" id="btnResetDefault" title="Reset Active Batch to Original Photo Schedule">
                ↺ Reset Schedule
            </button>
        </div>
    </section>

    <!-- Vaccination Schedule Table & Mobile Cards -->
    <section class="table-card">
        <div class="table-responsive">
            <table class="schedule-table">
                <thead>
                    <tr>
                        <th>Age (Day / Week)</th>
                        <th>Scheduled Date</th>
                        <th>Name of the Vaccine / Activity</th>
                        <th>Route</th>
                        <th>Dose / Bird</th>
                        <th>Batch ID</th>
                        <th>Status</th>
                        <th class="no-print">Actions</th>
                    </tr>
                </thead>
                <tbody id="scheduleTableBody">
                    <!-- Populated dynamically via JS -->
                </tbody>
            </table>
        </div>

        <!-- Mobile Stacked Card View for Small Screens -->
        <div class="mobile-cards-view" id="mobileCardsView">
            <!-- Populated dynamically via JS on mobile -->
        </div>
    </section>

    <!-- Print Only Signatures -->
    <div class="print-footer-signatures">
        <div class="sig-box">
            Farm Manager Signature
        </div>
        <div class="sig-box">
            Veterinary Doctor Signature
        </div>
    </div>
</div>

<!-- Modal: Create New Batch / Flock -->
<div class="modal-overlay" id="newBatchModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Create New Batch / Flock Block</h3>
            <button class="btn-icon" id="btnCloseNewBatchModal">✕</button>
        </div>
        <form id="newBatchForm">
            <div class="form-group" style="margin-bottom: 1rem;">
                <label for="newBatchId">Batch ID (Unique Name)</label>
                <input type="text" id="newBatchId" class="input-control" required placeholder="e.g. Flock #2 or BATCH-2026-B">
            </div>
            <div class="form-group" style="margin-bottom: 1rem;">
                <label for="newBatchArrivalDate">Chicks Arrival Date (1st Day)</label>
                <input type="date" id="newBatchArrivalDate" class="input-control" required value="<?php echo date('Y-m-d'); ?>">
            </div>
            <div class="form-group" style="margin-bottom: 1rem;">
                <label for="newBatchBirdsCount">Total Birds Count</label>
                <input type="text" id="newBatchBirdsCount" class="input-control" value="24,000" placeholder="e.g. 24,000 Birds">
            </div>
            <div class="form-group" style="margin-bottom: 1.5rem;">
                <label for="newBatchFarmName">Farm / Doctor Notes</label>
                <input type="text" id="newBatchFarmName" class="input-control" value="Commercial Layer Poultry Farm">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" id="btnCancelNewBatchModal">Cancel</button>
                <button type="submit" class="btn btn-primary">Create & Initialize Batch</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Add / Edit Vaccine -->
<div class="modal-overlay" id="vaccineModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modalTitle">Add New Vaccination Record</h3>
            <button class="btn-icon" id="btnCloseModal">✕</button>
        </div>
        <form id="vaccineForm">
            <input type="hidden" id="fieldId">
            <div class="form-group" style="margin-bottom: 1rem;">
                <label for="fieldDayOffset">Day Offset from Arrival Date (e.g. 0 for Day 1, 2 for Day 3, 77 for Week 12)</label>
                <input type="number" id="fieldDayOffset" class="input-control" required min="0">
            </div>
            <div class="form-group" style="margin-bottom: 1rem;">
                <label for="fieldAgeLabel">Age Display Label (e.g. "3rd day", "12th week")</label>
                <input type="text" id="fieldAgeLabel" class="input-control" required placeholder="e.g. 3rd day">
            </div>
            <div class="form-group" style="margin-bottom: 1rem;">
                <label for="fieldVaccineName">Name of the Vaccine / Activity</label>
                <input type="text" id="fieldVaccineName" class="input-control" required placeholder="e.g. Mareks (HVT + SB1)">
            </div>
            <div class="form-group" style="margin-bottom: 1rem;">
                <label for="fieldRoute">Route</label>
                <input type="text" id="fieldRoute" class="input-control" placeholder="e.g. S/C (Subcutaneous)">
            </div>
            <div class="form-group" style="margin-bottom: 1rem;">
                <label for="fieldDose">Dose / Bird</label>
                <input type="text" id="fieldDose" class="input-control" placeholder="e.g. 0.2 ml">
            </div>
            <div class="form-group" style="margin-bottom: 1rem;">
                <label for="fieldCompanyBatch">Batch ID</label>
                <input type="text" id="fieldCompanyBatch" class="input-control" placeholder="e.g. BATCH-2026-001">
            </div>
            <div class="form-group" style="margin-bottom: 1.5rem;">
                <label for="fieldNotes">Notes / Observations</label>
                <textarea id="fieldNotes" class="input-control" rows="2" placeholder="Optional notes..."></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" id="btnCancelModal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Record</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Update Status -->
<div class="modal-overlay" id="statusModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Update Execution Status</h3>
            <button class="btn-icon" id="btnCloseStatusModal">✕</button>
        </div>
        <form id="statusForm">
            <input type="hidden" id="statusFieldId">
            <div class="form-group" style="margin-bottom: 1rem;">
                <label for="statusSelect">Status</label>
                <select id="statusSelect" class="input-control">
                    <option value="Pending">Pending</option>
                    <option value="Done">Completed (Done)</option>
                    <option value="Skipped">Skipped / N/A</option>
                </select>
            </div>
            <div class="form-group" style="margin-bottom: 1rem;">
                <label for="statusExecutedDate">Actual Execution Date</label>
                <input type="date" id="statusExecutedDate" class="input-control" value="<?php echo date('Y-m-d'); ?>">
            </div>
            <div class="form-group" style="margin-bottom: 1rem;">
                <label for="statusBatch">Batch ID</label>
                <input type="text" id="statusBatch" class="input-control" placeholder="e.g. BATCH-2026-001">
            </div>
            <div class="form-group" style="margin-bottom: 1.5rem;">
                <label for="statusNotes">Vaccinator Notes / Signature</label>
                <input type="text" id="statusNotes" class="input-control" placeholder="e.g. Administered by Dr. Sharma">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" id="btnCancelStatusModal">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Status</button>
            </div>
        </form>
    </div>
</div>

<script src="assets/js/app.js"></script>
</body>
</html>
