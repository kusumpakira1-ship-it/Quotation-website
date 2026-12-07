/**
 * Commercial Layer Chicks Vaccination Schedule Manager
 * Frontend Controller with Multi-Batch & Custom Batch Dropdown
 */

document.addEventListener('DOMContentLoaded', () => {
    let state = {
        activeBatch: null,
        batchesList: [],
        items: [],
        filter: 'all',
        search: '',
        activeEditId: null
    };

    // DOM Elements
    const batchCustomDropdown = document.getElementById('batchCustomDropdown');
    const batchDropdownToggle = document.getElementById('batchDropdownToggle');
    const activeBatchText = document.getElementById('activeBatchText');
    const dropdownMenuList = document.getElementById('dropdownMenuList');

    const arrivalDateInput = document.getElementById('arrivalDate');
    const birdsCountInput = document.getElementById('birdsCount');
    const farmNameInput = document.getElementById('farmName');
    const scheduleTableBody = document.getElementById('scheduleTableBody');
    const mobileCardsView = document.getElementById('mobileCardsView');
    const searchInput = document.getElementById('searchInput');
    const filterBtns = document.querySelectorAll('.btn-filter');

    // Stats Elements
    const statTotal = document.getElementById('statTotal');
    const statDone = document.getElementById('statDone');
    const statPending = document.getElementById('statPending');
    const statOverdue = document.getElementById('statOverdue');

    // Modals
    const vaccineModal = document.getElementById('vaccineModal');
    const modalTitle = document.getElementById('modalTitle');
    const vaccineForm = document.getElementById('vaccineForm');
    
    const statusModal = document.getElementById('statusModal');
    const statusForm = document.getElementById('statusForm');

    const newBatchModal = document.getElementById('newBatchModal');
    const newBatchForm = document.getElementById('newBatchForm');

    // Initialize saved theme (defaults to light)
    const savedTheme = localStorage.getItem('vaccine_theme') || 'light';
    document.documentElement.setAttribute('data-theme', savedTheme);

    // Initial Load
    fetchScheduleData();

    // Toggle Custom Dropdown
    if (batchDropdownToggle && batchCustomDropdown) {
        batchDropdownToggle.addEventListener('click', (e) => {
            e.stopPropagation();
            batchCustomDropdown.classList.toggle('open');
        });
    }

    // Close Dropdown on Click Outside
    document.addEventListener('click', (e) => {
        if (batchCustomDropdown && !batchCustomDropdown.contains(e.target)) {
            batchCustomDropdown.classList.remove('open');
        }
    });

    // Event Listeners for Active Batch Details Auto-Save
    [arrivalDateInput, birdsCountInput, farmNameInput].forEach(input => {
        if (input) {
            input.addEventListener('change', saveBatchSettings);
        }
    });

    // Filtering
    filterBtns.forEach(btn => {
        btn.addEventListener('click', (e) => {
            filterBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            state.filter = btn.dataset.filter;
            renderTable();
        });
    });

    // Search
    if (searchInput) {
        searchInput.addEventListener('input', (e) => {
            state.search = e.target.value.toLowerCase();
            renderTable();
        });
    }

    // Modal Triggers & Controls
    document.getElementById('btnOpenNewBatch')?.addEventListener('click', () => openModal(newBatchModal));
    document.getElementById('btnCloseNewBatchModal')?.addEventListener('click', () => closeModal(newBatchModal));
    document.getElementById('btnCancelNewBatchModal')?.addEventListener('click', () => closeModal(newBatchModal));

    document.getElementById('btnAddVaccine')?.addEventListener('click', () => openVaccineModal());
    document.getElementById('btnCloseModal')?.addEventListener('click', () => closeModal(vaccineModal));
    document.getElementById('btnCancelModal')?.addEventListener('click', () => closeModal(vaccineModal));

    document.getElementById('btnCloseStatusModal')?.addEventListener('click', () => closeModal(statusModal));
    document.getElementById('btnCancelStatusModal')?.addEventListener('click', () => closeModal(statusModal));

    document.getElementById('btnResetDefault')?.addEventListener('click', resetDefaultSchedule);
    document.getElementById('btnExportCsv')?.addEventListener('click', exportToCsv);
    document.getElementById('btnPrintSchedule')?.addEventListener('click', () => window.print());

    document.getElementById('themeToggle')?.addEventListener('click', toggleTheme);

    // Form Submissions
    if (newBatchForm) {
        newBatchForm.addEventListener('submit', handleNewBatchSubmit);
    }
    if (vaccineForm) {
        vaccineForm.addEventListener('submit', handleVaccineFormSubmit);
    }
    if (statusForm) {
        statusForm.addEventListener('submit', handleStatusFormSubmit);
    }

    // API Calls
    async function fetchScheduleData(batchId = null) {
        try {
            const url = batchId ? `api.php?action=get_data&batch_id=${encodeURIComponent(batchId)}` : 'api.php?action=get_data';
            const res = await fetch(url);
            const data = await res.json();
            if (data.success) {
                state.activeBatch = data.active_batch;
                state.batchesList = data.batches_list;
                state.items = data.items;
                
                // Populate Custom Dropdown List
                populateBatchCustomDropdown();

                // Populate controls for active batch
                if (arrivalDateInput) arrivalDateInput.value = state.activeBatch.arrival_date || '';
                if (birdsCountInput) birdsCountInput.value = state.activeBatch.birds_count || '';
                if (farmNameInput) farmNameInput.value = state.activeBatch.farm_name || '';

                // Update Print Headers
                updatePrintHeaders(state.activeBatch);

                renderStats();
                renderTable();
            }
        } catch (err) {
            console.error('Failed to load schedule data:', err);
        }
    }

    function updatePrintHeaders(batch) {
        if (!batch) return;
        const formattedArrival = batch.formatted_arrival_date || formatDate(batch.arrival_date);
        const printFarmEl = document.getElementById('printFarmName');
        const printFlockEl = document.getElementById('printFlockName');
        const printBirdsEl = document.getElementById('printBirdsCount');
        const printArrivalEl = document.getElementById('printArrivalDate');

        if (printFarmEl) printFarmEl.textContent = batch.farm_name || '';
        if (printFlockEl) printFlockEl.textContent = batch.batch_id || '';
        if (printBirdsEl) printBirdsEl.textContent = batch.birds_count || '';
        if (printArrivalEl) printArrivalEl.textContent = formattedArrival;
    }

    function populateBatchCustomDropdown() {
        if (!dropdownMenuList) return;
        
        if (state.activeBatch && activeBatchText) {
            const formattedArrival = state.activeBatch.formatted_arrival_date || formatDate(state.activeBatch.arrival_date);
            activeBatchText.textContent = `${state.activeBatch.batch_id} (${formattedArrival})`;
        }

        let html = state.batchesList.map(b => {
            const batchNumId = Number(b.id);
            const isActive = state.activeBatch && batchNumId === Number(state.activeBatch.id);
            const formattedDate = b.formatted_arrival_date || formatDate(b.arrival_date);
            return `
                <div class="dropdown-item-row ${isActive ? 'active-item' : ''}">
                    <div class="dropdown-item-info" onclick="window.selectBatch(${batchNumId})">
                        ${escapeHtml(b.batch_id)} (${formattedDate})
                    </div>
                    <button type="button" class="btn-delete-batch-red" title="Delete batch '${escapeHtml(b.batch_id)}'" onclick="window.deleteSpecificBatch(${batchNumId}, event)">
                        🗑️
                    </button>
                </div>
            `;
        }).join('');

        html += `
            <div class="dropdown-item-new" onclick="window.openNewBatchFromDropdown()">
                <span>+</span> Create New Batch...
            </div>
        `;

        dropdownMenuList.innerHTML = html;
    }

    window.selectBatch = function(batchId) {
        if (batchCustomDropdown) batchCustomDropdown.classList.remove('open');
        fetchScheduleData(batchId);
    };

    window.openNewBatchFromDropdown = function() {
        if (batchCustomDropdown) batchCustomDropdown.classList.remove('open');
        openModal(newBatchModal);
    };

    window.deleteSpecificBatch = async function(batchId, event) {
        if (event) event.stopPropagation();

        const targetBatch = state.batchesList.find(b => Number(b.id) === Number(batchId));
        const batchName = targetBatch ? targetBatch.batch_id : `#${batchId}`;
        const confirmMsg = `Are you sure you want to delete batch '${batchName}' and all its vaccination records? This action cannot be undone.`;
        if (!confirm(confirmMsg)) return;

        try {
            const res = await fetch('api.php?action=delete_batch', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ batch_fk_id: batchId })
            });
            const data = await res.json();
            if (data.success) {
                if (batchCustomDropdown) batchCustomDropdown.classList.remove('open');
                // Fetch default remaining batch
                fetchScheduleData();
            } else {
                alert(data.message || 'Failed to delete batch');
            }
        } catch (err) {
            console.error('Delete batch error:', err);
        }
    };

    async function saveBatchSettings() {
        if (!state.activeBatch) return;

        const payload = {
            batch_fk_id: state.activeBatch.id,
            arrival_date: arrivalDateInput.value,
            birds_count: birdsCountInput.value,
            farm_name: farmNameInput.value
        };

        try {
            const res = await fetch('api.php?action=update_batch', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (!data.success) {
                alert(data.message || data.error || 'Failed to update batch settings');
                return;
            }

            updatePrintHeaders({
                ...state.activeBatch,
                arrival_date: payload.arrival_date,
                birds_count: payload.birds_count,
                farm_name: payload.farm_name,
                formatted_arrival_date: formatDate(payload.arrival_date)
            });

            // Refresh schedule dates for active batch
            fetchScheduleData(state.activeBatch.id);
        } catch (err) {
            console.error('Failed to save batch settings:', err);
        }
    }

    async function handleNewBatchSubmit(e) {
        e.preventDefault();

        const payload = {
            batch_id: document.getElementById('newBatchId').value,
            arrival_date: document.getElementById('newBatchArrivalDate').value,
            birds_count: document.getElementById('newBatchBirdsCount').value,
            farm_name: document.getElementById('newBatchFarmName').value
        };

        try {
            const res = await fetch('api.php?action=create_batch', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (data.success) {
                closeModal(newBatchModal);
                document.getElementById('newBatchId').value = '';
                // Load newly created batch
                fetchScheduleData(data.batch_fk_id);
            } else {
                alert(data.message || 'Failed to create batch');
            }
        } catch (err) {
            console.error('New batch creation error:', err);
        }
    }

    function renderStats() {
        const total = state.items.length;
        const done = state.items.filter(i => i.status === 'Done').length;
        const pending = state.items.filter(i => i.status === 'Pending' && i.timeline_tag !== 'Overdue').length;
        const overdue = state.items.filter(i => i.timeline_tag === 'Overdue').length;

        if (statTotal) statTotal.textContent = total;
        if (statDone) statDone.textContent = done;
        if (statPending) statPending.textContent = pending;
        if (statOverdue) statOverdue.textContent = overdue;
    }

    function renderTable() {
        let filtered = state.items.filter(item => {
            const textMatch = 
                item.vaccine_name.toLowerCase().includes(state.search) ||
                item.age_label.toLowerCase().includes(state.search) ||
                item.route.toLowerCase().includes(state.search) ||
                (item.company_batch && item.company_batch.toLowerCase().includes(state.search));

            if (!textMatch) return false;

            if (state.filter === 'done') return item.status === 'Done';
            if (state.filter === 'pending') return item.status === 'Pending' && item.timeline_tag !== 'Overdue';
            if (state.filter === 'overdue') return item.timeline_tag === 'Overdue';
            return true;
        });

        if (filtered.length === 0) {
            const emptyHtml = `
                <div style="text-align: center; padding: 2.5rem; color: var(--text-muted);">
                    No vaccination records found matching criteria for this batch.
                </div>
            `;
            if (scheduleTableBody) scheduleTableBody.innerHTML = `<tr><td colspan="8">${emptyHtml}</td></tr>`;
            if (mobileCardsView) mobileCardsView.innerHTML = emptyHtml;
            return;
        }

        // Render Desktop Table Rows
        if (scheduleTableBody) {
            scheduleTableBody.innerHTML = filtered.map(item => {
                const isDone = item.status === 'Done';
                const { badgeClass, badgeLabel } = getStatusBadge(item);
                const displayExecutedDate = item.formatted_executed_date || (item.executed_date ? formatDate(item.executed_date) : null);

                return `
                    <tr class="${isDone ? 'is-done' : ''}">
                        <td><strong>${escapeHtml(item.age_label)}</strong></td>
                        <td>
                            <span class="date-pill">${item.formatted_date}</span>
                        </td>
                        <td>
                            <div class="vaccine-name">${escapeHtml(item.vaccine_name)}</div>
                            ${item.notes ? `<small style="color: var(--text-dim);">${escapeHtml(item.notes)}</small>` : ''}
                        </td>
                        <td>${escapeHtml(item.route || '-')}</td>
                        <td>${escapeHtml(item.dose || '-')}</td>
                        <td>${escapeHtml(item.company_batch || (state.activeBatch ? state.activeBatch.batch_id : '-'))}</td>
                        <td>
                            <span class="badge ${badgeClass}" style="cursor: pointer;" onclick="window.openStatusModal(${item.id})">
                                ${badgeLabel}
                            </span>
                            ${displayExecutedDate ? `<br><small style="font-size:0.78rem; color:var(--text-muted); font-weight:600;">on ${displayExecutedDate}</small>` : ''}
                        </td>
                        <td class="no-print">
                            <div style="display:flex; gap:0.4rem;">
                                <button class="btn-icon" title="Edit Item" onclick="window.openEditModal(${item.id})">
                                    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                </button>
                                <button class="btn-icon" style="color: #ef4444;" title="Delete Item" onclick="window.deleteItem(${item.id})">
                                    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        // Render Mobile Stacked Touch Cards
        if (mobileCardsView) {
            mobileCardsView.innerHTML = filtered.map(item => {
                const isDone = item.status === 'Done';
                const { badgeClass, badgeLabel } = getStatusBadge(item);
                const displayExecutedDate = item.formatted_executed_date || (item.executed_date ? formatDate(item.executed_date) : null);

                return `
                    <div class="vaccine-card-item ${isDone ? 'is-done' : ''}">
                        <div class="vaccine-card-header">
                            <div>
                                <span class="date-pill" style="font-size:0.78rem;">${escapeHtml(item.age_label)}</span>
                                <h4 class="vaccine-name" style="margin-top:0.3rem; font-size:1.05rem;">${escapeHtml(item.vaccine_name)}</h4>
                            </div>
                            <span class="badge ${badgeClass}" style="cursor: pointer;" onclick="window.openStatusModal(${item.id})">
                                ${badgeLabel}
                            </span>
                        </div>
                        <div class="vaccine-card-body">
                            <div><strong>Date:</strong> ${item.formatted_date}</div>
                            <div><strong>Dose:</strong> ${escapeHtml(item.dose || '-')}</div>
                            <div><strong>Route:</strong> ${escapeHtml(item.route || '-')}</div>
                            <div><strong>Batch ID:</strong> ${escapeHtml(item.company_batch || (state.activeBatch ? state.activeBatch.batch_id : '-'))}</div>
                            ${displayExecutedDate ? `<div><strong>Done On:</strong> ${displayExecutedDate}</div>` : ''}
                        </div>
                        ${item.notes ? `<div style="font-size:0.8rem; color:var(--text-muted);"><strong>Note:</strong> ${escapeHtml(item.notes)}</div>` : ''}
                        <div class="vaccine-card-footer">
                            <button class="btn btn-secondary" style="font-size:0.8rem; padding:0.3rem 0.7rem;" onclick="window.openStatusModal(${item.id})">
                                ⚙️ Change Status
                            </button>
                            <div style="display:flex; gap:0.4rem;">
                                <button class="btn-icon" title="Edit Item" onclick="window.openEditModal(${item.id})">
                                    ✏️
                                </button>
                                <button class="btn-icon" style="color: #ef4444;" title="Delete Item" onclick="window.deleteItem(${item.id})">
                                    🗑️
                                </button>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');
        }
    }

    function getStatusBadge(item) {
        if (item.status === 'Done') {
            return { badgeClass: 'badge-done', badgeLabel: 'Completed' };
        }
        if (item.status === 'Skipped') {
            return { badgeClass: 'badge-skipped', badgeLabel: 'Skipped' };
        }
        if (item.timeline_tag === 'Overdue') {
            return { badgeClass: 'badge-overdue', badgeLabel: 'Overdue' };
        }
        if (item.timeline_tag === 'Today') {
            return { badgeClass: 'badge-today', badgeLabel: 'Due Today' };
        }
        return { badgeClass: 'badge-pending', badgeLabel: escapeHtml(item.status || 'Pending') };
    }

    // Modal Controllers
    function openVaccineModal(item = null) {
        state.activeEditId = item ? item.id : null;
        modalTitle.textContent = item ? 'Edit Vaccination Record' : 'Add New Vaccination / Task';

        document.getElementById('fieldId').value = item ? item.id : '';
        document.getElementById('fieldDayOffset').value = item ? item.day_offset : 0;
        document.getElementById('fieldAgeLabel').value = item ? item.age_label : '';
        document.getElementById('fieldVaccineName').value = item ? item.vaccine_name : '';
        document.getElementById('fieldRoute').value = item ? item.route : '';
        document.getElementById('fieldDose').value = item ? item.dose : '';
        document.getElementById('fieldCompanyBatch').value = item ? item.company_batch : (state.activeBatch ? state.activeBatch.batch_id : '');
        document.getElementById('fieldNotes').value = item ? item.notes : '';

        openModal(vaccineModal);
    }

    window.openEditModal = function(id) {
        const item = state.items.find(i => i.id == id);
        if (item) openVaccineModal(item);
    };

    window.openStatusModal = function(id) {
        const item = state.items.find(i => i.id == id);
        if (!item) return;

        state.activeEditId = id;
        document.getElementById('statusFieldId').value = id;
        document.getElementById('statusSelect').value = item.status || 'Pending';
        document.getElementById('statusExecutedDate').value = item.executed_date || getTodayLocalDate();
        document.getElementById('statusBatch').value = item.company_batch || (state.activeBatch ? state.activeBatch.batch_id : '');
        document.getElementById('statusNotes').value = item.notes || '';

        openModal(statusModal);
    };

    async function handleVaccineFormSubmit(e) {
        e.preventDefault();

        const payload = {
            batch_fk_id: state.activeBatch ? state.activeBatch.id : 1,
            id: document.getElementById('fieldId').value,
            day_offset: parseInt(document.getElementById('fieldDayOffset').value, 10),
            age_label: document.getElementById('fieldAgeLabel').value,
            vaccine_name: document.getElementById('fieldVaccineName').value,
            route: document.getElementById('fieldRoute').value,
            dose: document.getElementById('fieldDose').value,
            company_batch: document.getElementById('fieldCompanyBatch').value,
            notes: document.getElementById('fieldNotes').value
        };

        const action = payload.id ? 'update_item' : 'add_item';

        try {
            const res = await fetch(`api.php?action=${action}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (data.success) {
                closeModal(vaccineModal);
                fetchScheduleData(state.activeBatch.id);
            } else {
                alert(data.message || 'Action failed');
            }
        } catch (err) {
            console.error('Form error:', err);
        }
    }

    async function handleStatusFormSubmit(e) {
        e.preventDefault();

        const payload = {
            id: document.getElementById('statusFieldId').value,
            status: document.getElementById('statusSelect').value,
            executed_date: document.getElementById('statusExecutedDate').value,
            company_batch: document.getElementById('statusBatch').value,
            notes: document.getElementById('statusNotes').value
        };

        try {
            const res = await fetch('api.php?action=update_status', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (data.success) {
                closeModal(statusModal);
                fetchScheduleData(state.activeBatch.id);
            } else {
                alert(data.message || data.error || 'Failed to update status');
            }
        } catch (err) {
            console.error('Status update error:', err);
        }
    }

    window.deleteItem = async function(id) {
        if (!confirm('Are you sure you want to delete this vaccination record?')) return;

        try {
            const res = await fetch('api.php?action=delete_item', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id })
            });
            const data = await res.json();
            if (data.success) {
                fetchScheduleData(state.activeBatch.id);
            } else {
                alert(data.message || data.error || 'Failed to delete item');
            }
        } catch (err) {
            console.error('Delete failed:', err);
        }
    };

    async function resetDefaultSchedule() {
        if (!state.activeBatch) return;
        if (!confirm(`This will restore the standard photo vaccination schedule for ${state.activeBatch.batch_id}. Any custom changes in this batch will be reset. Continue?`)) return;

        try {
            const res = await fetch('api.php?action=reset_schedule', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ batch_fk_id: state.activeBatch.id })
            });
            const data = await res.json();
            if (data.success) {
                fetchScheduleData(state.activeBatch.id);
            } else {
                alert(data.message || data.error || 'Failed to reset schedule');
            }
        } catch (err) {
            console.error('Reset failed:', err);
        }
    }

    function csvEscape(val) {
        const str = val == null ? '' : String(val);
        return `"${str.replace(/"/g, '""')}"`;
    }

    function exportToCsv() {
        if (!state.items.length || !state.activeBatch) return;

        const headers = ["Age", "Scheduled Date", "Vaccine Name", "Route", "Dose / Bird", "Batch ID", "Status", "Executed Date", "Notes"];
        const rows = state.items.map(i => [
            csvEscape(i.age_label),
            csvEscape(i.formatted_date || i.scheduled_date),
            csvEscape(i.vaccine_name),
            csvEscape(i.route),
            csvEscape(i.dose),
            csvEscape(i.company_batch || state.activeBatch.batch_id),
            csvEscape(i.status),
            csvEscape(i.formatted_executed_date || i.executed_date || ''),
            csvEscape(i.notes || '')
        ]);

        const csvString = "\uFEFF" + [headers.map(csvEscape).join(","), ...rows.map(r => r.join(","))].join("\r\n");
        const blob = new Blob([csvString], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const safeBatchName = (state.activeBatch.batch_id || 'batch').replace(/[\\/:*?"<>|]+/g, '_');

        const link = document.createElement("a");
        link.setAttribute("href", url);
        link.setAttribute("download", `Vaccination_Schedule_${safeBatchName}.csv`);
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        URL.revokeObjectURL(url);
    }

    function getTodayLocalDate() {
        const now = new Date();
        const y = now.getFullYear();
        const m = String(now.getMonth() + 1).padStart(2, '0');
        const d = String(now.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }

    function formatDate(dateStr) {
        if (!dateStr) return '';
        const parts = dateStr.split('-');
        if (parts.length === 3 && parts[0].length === 4) {
            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            const y = parts[0];
            const m = parseInt(parts[1], 10) - 1;
            const d = parts[2];
            if (m >= 0 && m < 12) {
                return `${d} ${months[m]} ${y}`;
            }
        }
        return dateStr;
    }

    function toggleTheme() {
        const currentTheme = document.documentElement.getAttribute('data-theme');
        const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', newTheme);
        localStorage.setItem('vaccine_theme', newTheme);
    }

    function openModal(modal) {
        if (modal) modal.classList.add('active');
    }

    function closeModal(modal) {
        if (modal) modal.classList.remove('active');
    }

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }
});
