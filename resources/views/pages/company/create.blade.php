@extends('layouts.app')

@section('title', 'Create Company')

@push('styles')
<style>
.cform-page { display:flex; flex-direction:column; min-height:100%; background:#f4f5f7; font-family:'Inter',sans-serif; }
.cform-topbar { display:flex; justify-content:space-between; align-items:center; padding:0 28px; height:60px; background:#fff; border-bottom:1px solid #e1dee3; }
.cform-title { font-size:18px; font-weight:800; color:#121212; }
.cform-breadcrumb { font-size:12px; color:#9e9e9e; margin-top:2px; }
.cform-btn { display:inline-flex; align-items:center; gap:6px; padding:8px 16px; border-radius:9px; font-size:13px; font-weight:700; text-decoration:none; border:none; cursor:pointer; font-family:inherit; }
.cform-btn-primary { background:linear-gradient(135deg,#fe5f04,#ff7c30); color:#fff; }
.cform-btn-ghost { background:#fff; color:#121212; border:1px solid #e1dee3; }
.cform-body { padding:24px 28px 36px; }
.cform-card { max-width:980px; margin:0 auto; background:#fff; border:1px solid #e1dee3; border-radius:16px; overflow:hidden; }
.cform-card-head { padding:18px 22px; border-bottom:1px solid #f0eef2; }
.cform-card-title { font-size:16px; font-weight:700; color:#121212; }
.cform-card-sub { font-size:12px; color:#9e9e9e; margin-top:4px; }
.cform-card-body { padding:22px; display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:16px; }
.cform-group { display:flex; flex-direction:column; gap:6px; }
.cform-group.full { grid-column:1 / -1; }
.cform-label { font-size:13px; font-weight:700; color:#444; }
.cform-input, .cform-select, .cform-textarea { width:100%; padding:11px 12px; border:1px solid #e1dee3; border-radius:10px; font-size:14px; font-family:inherit; outline:none; background:#fff; }
.cform-textarea { min-height:110px; resize:vertical; }
.cform-input:focus, .cform-select:focus, .cform-textarea:focus { border-color:#fe5f04; box-shadow:0 0 0 3px rgba(254,95,4,.1); }
.cform-error { font-size:12px; color:#dc2626; }
.cform-foot { padding:18px 22px; border-top:1px solid #f0eef2; display:flex; justify-content:flex-end; gap:10px; }
.module-select-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:12px; }
.module-select-card { display:flex; align-items:flex-start; gap:12px; padding:14px; border:1.5px solid #e1dee3; border-radius:12px; background:#fff; cursor:pointer; transition:all .2s ease; position:relative; }
.module-select-card:hover { border-color:#fe5f04; background:#fffbf8; }
.module-select-card.selected { border-color:#fe5f04; background:#fff8f4; box-shadow:0 0 0 1px #fe5f04; }
.module-checkbox { width:18px; height:18px; accent-color:#fe5f04; margin-top:3px; flex-shrink:0; cursor:pointer; }
.module-select-icon { width:38px; height:38px; border-radius:10px; display:inline-flex; align-items:center; justify-content:center; font-size:18px; flex-shrink:0; }
.module-select-icon--crm { background:#e0f2fe; color:#0284c7; }
.module-select-icon--hrms { background:#dcfce7; color:#16a34a; }
.module-select-icon--projects { background:#fef3c7; color:#d97706; }
.module-select-icon--accounts { background:#ede9fe; color:#7c3aed; }
.module-select-icon--cst { background:#fce7f3; color:#db2777; }
.module-select-info { display:flex; flex-direction:column; gap:2px; flex:1; min-width:0; }
.module-select-title { font-size:14px; font-weight:700; color:#121212; }
.module-select-desc { font-size:12px; color:#6b7280; line-height:1.4; }
.module-quick-btn { background:#f4f5f7; border:1px solid #e1dee3; color:#444; padding:5px 12px; border-radius:7px; font-size:12px; font-weight:600; cursor:pointer; transition:all .15s ease; font-family:inherit; }
.module-quick-btn:hover { background:#e5e7eb; color:#121212; }
@media (max-width: 768px) {
    .cform-topbar { height:auto; padding:16px 20px; flex-direction:column; align-items:flex-start; gap:10px; }
    .cform-body { padding:16px 20px 24px; }
    .cform-card-body { grid-template-columns:1fr; padding:18px; }
    .cform-foot { padding:16px 18px; flex-direction:column; }
}
</style>
@endpush

@section('content')
<div class="cform-page">
    <div class="cform-topbar">
        <div>
            <div class="cform-title">Create Company</div>
            <div class="cform-breadcrumb">Companies > Create</div>
        </div>
        <a href="{{ route('companies.index') }}" class="cform-btn cform-btn-ghost">Back</a>
    </div>

    <div class="cform-body">
        <form method="POST" action="{{ route('companies.store') }}">
            @csrf
            <div class="cform-card">
                <div class="cform-card-head">
                    <div class="cform-card-title">Company Details</div>
                    <div class="cform-card-sub">Create a company profile, set the user limit, and provision the company super admin.</div>
                </div>

                <div class="cform-card-body">
                    <div class="cform-group">
                        <label class="cform-label">Company Name</label>
                        <input type="text" name="company_name" class="cform-input" value="{{ old('company_name') }}" required>
                        @error('company_name')<div class="cform-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="cform-group">
                        <label class="cform-label">Email</label>
                        <input type="email" name="email" class="cform-input" value="{{ old('email') }}" required>
                        @error('email')<div class="cform-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="cform-group">
                        <label class="cform-label">Mobile Number</label>
                        <input type="text" name="mobile_number" class="cform-input" value="{{ old('mobile_number') }}" required>
                        @error('mobile_number')<div class="cform-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="cform-group">
                        <label class="cform-label">Number of Users</label>
                        <input type="number" min="1" name="number_of_accounts" class="cform-input" value="{{ old('number_of_accounts', 1) }}" required>
                        @error('number_of_accounts')<div class="cform-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="cform-group">
                        <label class="cform-label">Plan Type</label>
                        <select name="plan_type" id="plan_type_select" class="cform-select" required>
                            <option value="trial" @selected(old('plan_type', 'trial') === 'trial')>Trial Version (7 Days)</option>
                            <option value="production" @selected(old('plan_type') === 'production')>Production</option>
                        </select>
                        @error('plan_type')<div class="cform-error">{{ $message }}</div>@enderror
                        <div id="plan_help_text" style="font-size:12px; margin-top:4px; color:#666;"></div>
                    </div>

                    <div class="cform-group">
                        <label class="cform-label">Expiry Date</label>
                        <input type="date" name="expiry_date" id="expiry_date_input" class="cform-input" value="{{ old('expiry_date', now()->addDays(7)->format('Y-m-d')) }}" required>
                        @error('expiry_date')<div class="cform-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="cform-group">
                        <label class="cform-label">Company Status</label>
                        <select name="company_status" id="company_status_select" class="cform-select" required>
                            <option value="active" @selected(old('company_status', 'active') === 'active')>Activate</option>
                            <option value="inactive" @selected(old('company_status') === 'inactive')>Deactivate</option>
                        </select>
                        @error('company_status')<div class="cform-error">{{ $message }}</div>@enderror
                        <div id="status_help_text" style="font-size:12px; margin-top:4px;"></div>
                    </div>

                    <div class="cform-group full" style="margin-top:8px;">
                        <label class="cform-label" style="font-size:14px;color:#121212;">Company Super Admin</label>
                        <div style="font-size:12px;color:#9e9e9e;">This user will manage users, roles, permissions, and CRM data only for this company.</div>
                    </div>

                    <div class="cform-group">
                        <label class="cform-label">Super Admin Name</label>
                        <input type="text" name="super_admin_name" class="cform-input" value="{{ old('super_admin_name') }}" required>
                        @error('super_admin_name')<div class="cform-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="cform-group">
                        <label class="cform-label">Super Admin Email</label>
                        <input type="email" name="super_admin_email" class="cform-input" value="{{ old('super_admin_email') }}" required>
                        @error('super_admin_email')<div class="cform-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="cform-group">
                        <label class="cform-label">Super Admin Password</label>
                        <input type="password" name="super_admin_password" class="cform-input" required>
                        @error('super_admin_password')<div class="cform-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="cform-group">
                        <label class="cform-label">Confirm Password</label>
                        <input type="password" name="super_admin_password_confirmation" class="cform-input" required>
                    </div>

                    <div class="cform-group full">
                        <label class="cform-label">Address</label>
                        <textarea name="address" class="cform-textarea" required>{{ old('address') }}</textarea>
                        @error('address')<div class="cform-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="cform-group">
                        <label class="cform-label">Facebook Client ID</label>
                        <input type="text" name="facebook_client_id" class="cform-input" value="{{ old('facebook_client_id') }}" required>
                        @error('facebook_client_id')<div class="cform-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="cform-group">
                        <label class="cform-label">Facebook Client Secret</label>
                        <input type="text" name="facebook_client_secret" class="cform-input" value="{{ old('facebook_client_secret') }}" required>
                        @error('facebook_client_secret')<div class="cform-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="cform-group full" style="margin-top:12px; padding-top:16px; border-top:1px dashed #e1dee3;">
                        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                            <div>
                                <label class="cform-label" style="font-size:14px;color:#121212;margin-bottom:2px;">Company Modules</label>
                                <div style="font-size:12px;color:#9e9e9e;">Select which modules should be enabled and accessible for this company.</div>
                            </div>
                            <div style="display:flex; gap:8px;">
                                <button type="button" class="module-quick-btn" onclick="toggleAllModules(true)">Select All</button>
                                <button type="button" class="module-quick-btn" onclick="toggleAllModules(false)">Deselect All</button>
                            </div>
                        </div>
                    </div>

                    <input type="hidden" name="modules_submitted" value="1">

                    <div class="cform-group full">
                        <div class="module-select-grid">
                            @php
                                $selectedModules = old('enabled_modules', ['crm']);
                                if (!is_array($selectedModules)) {
                                    $selectedModules = [];
                                }
                            @endphp
                            @foreach(\App\Models\Company::AVAILABLE_MODULES as $key => $module)
                                @php
                                    $isChecked = in_array($key, $selectedModules, true);
                                @endphp
                                <label class="module-select-card {{ $isChecked ? 'selected' : '' }}" id="module_card_{{ $key }}">
                                    <input type="checkbox" name="enabled_modules[]" value="{{ $key }}"
                                        class="module-checkbox"
                                        {{ $isChecked ? 'checked' : '' }}
                                        onchange="onModuleChange(this, '{{ $key }}')">
                                    <div class="module-select-icon module-select-icon--{{ $key }}">
                                        <i class="bi {{ $module['icon'] }}"></i>
                                    </div>
                                    <div class="module-select-info">
                                        <div class="module-select-title">{{ $module['title'] }}</div>
                                        <div class="module-select-desc">{{ $module['description'] }}</div>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                        @error('enabled_modules')<div class="cform-error" style="margin-top:6px;">{{ $message }}</div>@enderror
                    </div>

                    <div class="cform-group full" style="margin-top:12px; padding-top:16px; border-top:1px dashed #e1dee3;">
                        <label class="cform-label" style="font-size:14px;color:#121212;">Company Feature Settings</label>
                        <div style="font-size:12px;color:#9e9e9e;">Select which features/sections should be enabled and visible for this company.</div>
                    </div>

                    <div class="cform-group full" style="display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:12px; background:#fafafa; padding:16px; border-radius:12px; border:1px solid #f0eef2;">
                        <label style="display:flex; align-items:center; gap:10px; cursor:pointer; font-size:13px; font-weight:600; color:#333;">
                            <input type="checkbox" name="show_price_request" value="1" {{ old('show_price_request', 0) ? 'checked' : '' }} style="width:18px; height:18px; accent-color:#fe5f04;">
                            Price Request Option
                        </label>

                        <label style="display:flex; align-items:center; gap:10px; cursor:pointer; font-size:13px; font-weight:600; color:#333;">
                            <input type="checkbox" name="show_production_update" value="1" {{ old('show_production_update', 0) ? 'checked' : '' }} style="width:18px; height:18px; accent-color:#fe5f04;">
                            Move to Production Option
                        </label>

                        <label style="display:flex; align-items:center; gap:10px; cursor:pointer; font-size:13px; font-weight:600; color:#333;">
                            <input type="checkbox" name="show_approval_history" value="1" {{ old('show_approval_history', 0) ? 'checked' : '' }} style="width:18px; height:18px; accent-color:#fe5f04;">
                            Approval History
                        </label>

                        <label style="display:flex; align-items:center; gap:10px; cursor:pointer; font-size:13px; font-weight:600; color:#333;">
                            <input type="checkbox" name="show_cst_updates" value="1" {{ old('show_cst_updates', 0) ? 'checked' : '' }} style="width:18px; height:18px; accent-color:#fe5f04;">
                            CST Updates
                        </label>
                    </div>
                </div>

                <div class="cform-foot">
                    <a href="{{ route('companies.index') }}" class="cform-btn cform-btn-ghost">Cancel</a>
                    <button type="submit" class="cform-btn cform-btn-primary">Create Company</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function onModuleChange(checkbox, key) {
    const card = document.getElementById('module_card_' + key);
    if (!card) return;
    if (checkbox.checked) {
        card.classList.add('selected');
    } else {
        card.classList.remove('selected');
    }
}

function toggleAllModules(select) {
    document.querySelectorAll('.module-checkbox').forEach(cb => {
        cb.checked = select;
        const key = cb.value;
        const card = document.getElementById('module_card_' + key);
        if (card) {
            if (select) {
                card.classList.add('selected');
            } else {
                card.classList.remove('selected');
            }
        }
    });
}

document.addEventListener('DOMContentLoaded', function () {
    const planSelect = document.getElementById('plan_type_select');
    const planHelp = document.getElementById('plan_help_text');
    const expiryInput = document.getElementById('expiry_date_input');
    const statusSelect = document.getElementById('company_status_select');
    const statusHelp = document.getElementById('status_help_text');

    if (!expiryInput || !statusSelect) return;

    function getTrialExpiryDate() {
        const d = new Date();
        d.setDate(d.getDate() + 7);
        return d.toISOString().split('T')[0];
    }

    function evaluatePlanType() {
        if (!planSelect) return;

        if (planSelect.value === 'trial') {
            const trialDate = getTrialExpiryDate();
            expiryInput.value = trialDate;
            expiryInput.readOnly = true;
            expiryInput.style.backgroundColor = '#f9fafb';
            if (statusSelect.value !== 'active') {
                statusSelect.value = 'active';
            }
            if (planHelp) {
                planHelp.innerHTML = '<span style="color:#d97706; font-weight:600;">7-day Trial Period: expires on ' + trialDate + '. Can be extended manually later.</span>';
            }
        } else {
            expiryInput.readOnly = false;
            expiryInput.style.backgroundColor = '#fff';
            if (planHelp) {
                planHelp.innerHTML = '<span style="color:#666;">Production plan: set a custom expiry date.</span>';
            }
        }
        evaluateDate();
    }

    function evaluateDate() {
        if (!expiryInput.value) {
            if (statusHelp) statusHelp.innerHTML = '';
            return;
        }

        const today = new Date().toISOString().split('T')[0];
        if (expiryInput.value < today) {
            statusSelect.value = 'inactive';
            if (statusHelp) {
                statusHelp.innerHTML = '<span style="color:#dc2626; font-weight:600;">⚠️ Expiry date is in the past. Status is set to Deactivate (company and users will be created as deactivated).</span>';
            }
        } else {
            if (statusSelect.value === 'inactive' && statusHelp && statusHelp.innerText.includes('in the past')) {
                statusSelect.value = 'active';
            }
            if (statusHelp) {
                if (statusSelect.value === 'inactive') {
                    statusHelp.innerHTML = '<span style="color:#d97706; font-weight:600;">ℹ️ Status is Deactivate. Company and all its users will be created as deactivated.</span>';
                } else {
                    statusHelp.innerHTML = '<span style="color:#16a34a; font-weight:600;">✓ Company and its users will be created as Active.</span>';
                }
            }
        }
    }

    expiryInput.addEventListener('change', evaluateDate);
    statusSelect.addEventListener('change', function () {
        const today = new Date().toISOString().split('T')[0];
        if (statusSelect.value === 'active' && expiryInput.value && expiryInput.value < today) {
            alert('Cannot activate company with a past expiry date. Please set a future expiry date.');
            statusSelect.value = 'inactive';
        }
        evaluateDate();
    });

    if (planSelect) {
        planSelect.addEventListener('change', evaluatePlanType);
        evaluatePlanType();
    } else {
        evaluateDate();
    }
});
</script>
@endpush
