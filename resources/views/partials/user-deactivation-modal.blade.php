<style>
.udeact-overlay {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 1050;
    background: rgba(15, 23, 42, 0.52);
    backdrop-filter: blur(4px);
    align-items: center;
    justify-content: center;
    padding: 16px;
}
.udeact-overlay.is-open { display: flex; }
.udeact-card {
    width: min(100%, 560px);
    max-height: 90vh;
    background: #ffffff;
    border-radius: 18px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 24px 60px rgba(15, 23, 42, 0.22);
    display: flex;
    flex-direction: column;
    overflow: hidden;
}
.udeact-head {
    padding: 18px 22px;
    border-bottom: 1px solid #f1f5f9;
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
}
.udeact-title {
    font-size: 16px;
    font-weight: 800;
    color: #0f172a;
    margin: 0;
}
.udeact-sub {
    font-size: 12.5px;
    color: #64748b;
    margin-top: 4px;
}
.udeact-close {
    border: none;
    background: #f1f5f9;
    color: #475569;
    width: 30px;
    height: 30px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 700;
}
.udeact-body {
    padding: 18px 22px;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.udeact-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 800;
    background: #fff7ed;
    color: #c2410c;
    border: 1px solid #fed7aa;
    width: fit-content;
}
.udeact-list {
    max-height: 180px;
    overflow-y: auto;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    background: #f8fafc;
}
.udeact-list-item {
    padding: 9px 12px;
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    font-size: 12.5px;
}
.udeact-list-item:last-child { border-bottom: none; }
.udeact-list-title { font-weight: 700; color: #0f172a; }
.udeact-list-sub { font-size: 11.5px; color: #64748b; }
.udeact-list-meta {
    font-size: 11px;
    font-weight: 700;
    color: #475569;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    padding: 2px 8px;
    border-radius: 999px;
    white-space: nowrap;
}
.udeact-field label {
    display: block;
    font-size: 12px;
    font-weight: 700;
    color: #334155;
    margin-bottom: 6px;
}
.udeact-select {
    width: 100%;
    padding: 10px 12px;
    border-radius: 10px;
    border: 1.5px solid #cbd5e1;
    font-size: 13px;
    background: #ffffff;
}
.udeact-select:disabled {
    background: #f1f5f9;
    color: #94a3b8;
    cursor: not-allowed;
}
.udeact-hierarchy-box {
    padding: 12px 14px;
    border-radius: 12px;
    background: #f0fdf4;
    border: 1px solid #bbf7d0;
    display: flex;
    align-items: flex-start;
    gap: 10px;
    font-size: 12.5px;
    color: #166534;
}
.udeact-hierarchy-box.is-disabled {
    background: #f8fafc;
    border-color: #e2e8f0;
    color: #64748b;
}
.udeact-foot {
    padding: 14px 22px;
    border-top: 1px solid #f1f5f9;
    background: #fafafa;
    display: flex;
    justify-content: flex-end;
    gap: 10px;
}
.udeact-btn {
    padding: 9px 16px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 700;
    border: none;
    cursor: pointer;
}
.udeact-btn-cancel {
    background: #ffffff;
    border: 1px solid #cbd5e1;
    color: #475569;
}
.udeact-btn-danger {
    background: #dc2626;
    color: #ffffff;
}
.udeact-btn-danger:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}
</style>

<div class="udeact-overlay" id="userDeactivateModal" aria-hidden="true">
    <div class="udeact-card">
        <form method="POST" id="userDeactivateModalForm">
            @csrf
            @method('PATCH')
            <div class="udeact-head">
                <div>
                    <h3 class="udeact-title">Deactivate User & Reallocate Data</h3>
                    <div class="udeact-sub" id="udeactUserSubtitle">Checking assigned data...</div>
                </div>
                <button type="button" class="udeact-close" id="udeactCloseBtn" aria-label="Close">✕</button>
            </div>

            <div class="udeact-body" id="udeactModalBody">
                <div style="font-size:13px;color:#64748b;">Loading user assignments...</div>
            </div>

            <div class="udeact-foot">
                <button type="button" class="udeact-btn udeact-btn-cancel" id="udeactCancelBtn">Cancel</button>
                <button type="submit" class="udeact-btn udeact-btn-danger" id="udeactSubmitBtn" disabled>
                    Deactivate User
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('userDeactivateModal');
    const form = document.getElementById('userDeactivateModalForm');
    const body = document.getElementById('udeactModalBody');
    const subtitle = document.getElementById('udeactUserSubtitle');
    const submitBtn = document.getElementById('udeactSubmitBtn');
    const closeBtn = document.getElementById('udeactCloseBtn');
    const cancelBtn = document.getElementById('udeactCancelBtn');

    if (!modal || !form || !body || !submitBtn) return;

    let activeCheckboxRestore = null;

    function closeModal() {
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        if (typeof activeCheckboxRestore === 'function') {
            activeCheckboxRestore();
            activeCheckboxRestore = null;
        }
    }

    closeBtn?.addEventListener('click', closeModal);
    cancelBtn?.addEventListener('click', closeModal);
    modal.addEventListener('click', function (e) {
        if (e.target === modal) closeModal();
    });

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    async function openDeactivateModal(actionUrl, checkUrl, userName, restoreCallback) {
        activeCheckboxRestore = restoreCallback || null;
        form.action = actionUrl;
        subtitle.textContent = `Checking assigned leads/projects for ${userName}...`;
        body.innerHTML = '<div style="font-size:13px;color:#64748b;padding:8px 0;">Loading assigned data...</div>';
        submitBtn.disabled = true;
        submitBtn.textContent = 'Deactivate User';
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');

        try {
            const response = await fetch(checkUrl, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await response.json();

            if (!response.ok || data.error) {
                body.innerHTML = `<div style="padding:12px;border-radius:10px;background:#fef2f2;border:1px solid #fecaca;color:#991b1b;font-size:13px;font-weight:600;">${escapeHtml(data.error || 'Unable to check user assignments.')}</div>`;
                submitBtn.disabled = true;
                return;
            }

            const typeLabel = data.data_type === 'leads' ? 'Leads' : 'Projects';
            subtitle.textContent = data.department_label
                ? `${data.user_name} • ${data.department_label}`
                : data.user_name;

            if (!data.count || data.count === 0) {
                body.innerHTML = `
                    ${data.department_label ? `<div class="udeact-badge">${escapeHtml(data.department_label)}</div>` : ''}
                    <div style="padding:12px 14px;border-radius:12px;background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;font-size:13px;">
                        ✓ No assigned ${typeLabel.toLowerCase()} found for <strong>${escapeHtml(data.user_name)}</strong>. You can safely deactivate this user.
                    </div>
                `;
                submitBtn.disabled = false;
                submitBtn.textContent = 'Deactivate User';
                return;
            }

            const listItemsHtml = (data.items || []).map(item => `
                <div class="udeact-list-item">
                    <div>
                        <div class="udeact-list-title">${escapeHtml(item.title)}</div>
                        ${item.subtitle ? `<div class="udeact-list-sub">${escapeHtml(item.subtitle)}</div>` : ''}
                    </div>
                    ${item.meta ? `<span class="udeact-list-meta">${escapeHtml(item.meta)}</span>` : ''}
                </div>
            `).join('');

            const hierarchyId = data.hierarchy_user ? String(data.hierarchy_user.id) : '';
            const optionsHtml = (data.target_users || []).map(u =>
                `<option value="${u.id}" ${hierarchyId && String(u.id) === hierarchyId ? 'selected' : ''}>${escapeHtml(u.name)} (${escapeHtml(u.email)})</option>`
            ).join('');

            const hierarchyHtml = data.hierarchy_user
                ? `
                    <label class="udeact-hierarchy-box" style="cursor:pointer;">
                        <input type="checkbox" name="escalate_to_hierarchy" value="1" id="udeactHierarchyCheck" style="margin-top:3px;">
                        <span>
                            <strong>Escalate & Allocate to Hierarchy User (${escapeHtml(data.hierarchy_user.name)})</strong><br>
                            <span style="font-size:11.5px;">All ${data.count} ${typeLabel.toLowerCase()} will be allocated to ${escapeHtml(data.hierarchy_user.name)} and an email will be sent to ${escapeHtml(data.hierarchy_user.email)}.</span>
                        </span>
                    </label>
                `
                : `
                    <div class="udeact-hierarchy-box is-disabled">
                        <input type="checkbox" disabled style="margin-top:3px;">
                        <span>No active hierarchy manager configured for this user. Please select a target user above.</span>
                    </div>
                `;

            body.innerHTML = `
                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;">
                    ${data.department_label ? `<span class="udeact-badge">${escapeHtml(data.department_label)}</span>` : ''}
                    <span style="font-size:12.5px;font-weight:800;color:#dc2626;">${data.count} Assigned ${typeLabel} Must Be Reallocated</span>
                </div>

                <div class="udeact-list">${listItemsHtml}</div>

                <div class="udeact-field">
                    <label for="udeactTargetSelect">Reallocate ${typeLabel} To <span style="color:#dc2626;">*</span></label>
                    <select name="reallocate_to_user_id" id="udeactTargetSelect" class="udeact-select no-select2">
                        <option value="">-- Select user to reallocate ${typeLabel.toLowerCase()} --</option>
                        ${optionsHtml}
                    </select>
                </div>

                ${hierarchyHtml}
            `;

            const targetSelect = document.getElementById('udeactTargetSelect');
            const hierarchyCheck = document.getElementById('udeactHierarchyCheck');

            function syncSubmitState() {
                const useHierarchy = Boolean(hierarchyCheck && hierarchyCheck.checked);
                if (targetSelect) {
                    targetSelect.disabled = useHierarchy;
                    if (useHierarchy) targetSelect.value = '';
                }
                const hasManual = Boolean(targetSelect && targetSelect.value);
                submitBtn.disabled = !(useHierarchy || hasManual);
                submitBtn.textContent = `Reallocate ${typeLabel} & Deactivate`;
            }

            targetSelect?.addEventListener('change', syncSubmitState);
            hierarchyCheck?.addEventListener('change', syncSubmitState);
            syncSubmitState();
        } catch (err) {
            body.innerHTML = `<div style="padding:12px;border-radius:10px;background:#fef2f2;border:1px solid #fecaca;color:#991b1b;font-size:13px;">Failed to load user assignments. Please try again.</div>`;
        }
    }

    form.addEventListener('submit', function () {
        activeCheckboxRestore = null;
        submitBtn.disabled = true;
        submitBtn.textContent = 'Processing...';
    });

    document.querySelectorAll('input[data-deactivate-toggle]').forEach(function (checkbox) {
        checkbox.addEventListener('change', function (e) {
            const isCurrentlyActive = checkbox.dataset.currentlyActive === '1';
            if (!isCurrentlyActive) {
                checkbox.form.submit();
                return;
            }
            e.preventDefault();
            openDeactivateModal(
                checkbox.form.action,
                checkbox.dataset.checkUrl,
                checkbox.dataset.userName || 'User',
                function () { checkbox.checked = true; }
            );
        });
    });

    document.querySelectorAll('button[data-deactivate-button]').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            const isCurrentlyActive = btn.dataset.currentlyActive === '1';
            if (!isCurrentlyActive) {
                return;
            }
            e.preventDefault();
            openDeactivateModal(
                btn.form.action,
                btn.dataset.checkUrl,
                btn.dataset.userName || 'User',
                null
            );
        });
    });
});
</script>
