@extends('layouts.app')

@section('title', 'Companies')

@push('styles')
<style>
.cmp-page { display:flex; flex-direction:column; min-height:100%; background:#f4f5f7; font-family:'Inter',sans-serif; }
.cmp-topbar { display:flex; align-items:center; justify-content:space-between; padding:0 28px; height:60px; background:#fff; border-bottom:1px solid #e1dee3; }
.cmp-page-title { font-size:18px; font-weight:800; color:#121212; }
.cmp-breadcrumb { font-size:12px; color:#9e9e9e; margin-top:2px; }
.cmp-actions { display:flex; gap:10px; align-items:center; }
.cmp-btn { display:inline-flex; align-items:center; gap:6px; padding:8px 16px; border-radius:9px; font-size:13px; font-weight:700; border:none; cursor:pointer; text-decoration:none; font-family:inherit; }
.cmp-btn-primary { background:linear-gradient(135deg,#fe5f04,#ff7c30); color:#fff; }
.cmp-btn-ghost { background:#fff; color:#121212; border:1px solid #e1dee3; }
.cmp-body { padding:20px 28px 32px; display:flex; flex-direction:column; gap:16px; }
.cmp-alert { padding:12px 16px; border-radius:10px; font-size:13px; display:flex; align-items:center; gap:10px; }
.cmp-alert-success { background:#f0fdf4; border:1px solid #bbf7d0; color:#166534; }
.cmp-alert-error { background:#fef2f2; border:1px solid #fecaca; color:#dc2626; }
.cmp-stats-grid { display:grid; grid-template-columns:repeat(5, minmax(0, 1fr)); gap:14px; }
.cmp-stat-card { background:#fff; border:1px solid #e1dee3; border-radius:14px; padding:16px 18px; display:flex; align-items:center; justify-content:space-between; gap:12px; text-decoration:none; transition:all .15s ease; }
.cmp-stat-card:hover { border-color:#fe5f04; transform:translateY(-1px); box-shadow:0 4px 14px rgba(0,0,0,.04); }
.cmp-stat-card.is-active { border-color:#fe5f04; background:#fffaf6; box-shadow:0 0 0 1px #fe5f04; }
.cmp-stat-label { font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.5px; color:#888; }
.cmp-stat-value { font-size:24px; font-weight:800; color:#121212; margin-top:4px; line-height:1.1; }
.cmp-stat-sub { font-size:11px; color:#9e9e9e; margin-top:4px; }
.cmp-stat-icon { width:42px; height:42px; border-radius:11px; display:inline-flex; align-items:center; justify-content:center; flex-shrink:0; }
.cmp-filter-card, .cmp-table-card { background:#fff; border:1px solid #e1dee3; border-radius:14px; overflow:hidden; }
.cmp-filter-form { display:flex; gap:10px; flex-wrap:wrap; padding:16px; align-items:end; }
.cmp-field { display:flex; flex-direction:column; gap:6px; min-width:200px; flex:1; }
.cmp-label { font-size:12px; font-weight:700; color:#666; }
.cmp-input, .cmp-select { width:100%; padding:10px 12px; border:1px solid #e1dee3; border-radius:10px; font-size:14px; font-family:inherit; outline:none; background:#fff; }
.cmp-input:focus, .cmp-select:focus { border-color:#fe5f04; box-shadow:0 0 0 3px rgba(254,95,4,.1); }
.cmp-table-head { display:flex; justify-content:space-between; align-items:center; padding:14px 18px; border-bottom:1px solid #f0eef2; }
.cmp-table-title { font-size:15px; font-weight:700; color:#121212; }
.cmp-table-sub { font-size:11px; color:#9e9e9e; margin-top:2px; }
.cmp-results { font-size:12px; color:#9e9e9e; }
.cmp-table { width:100%; border-collapse:collapse; }
.cmp-table th { font-size:10px; font-weight:800; text-transform:uppercase; letter-spacing:.6px; color:#9e9e9e; padding:10px 16px; text-align:left; border-bottom:1px solid #f0eef2; background:#fafafa; }
.cmp-table td { padding:14px 16px; border-bottom:1px solid #f7f6f9; font-size:13px; color:#121212; vertical-align:middle; }
.cmp-table tbody tr:hover td { background:#fdf9f6; }
.cmp-badge { display:inline-flex; align-items:center; padding:4px 10px; border-radius:999px; font-size:11px; font-weight:700; border:1px solid transparent; }
.cmp-active { background:#f0fdf4; color:#16a34a; border-color:#bbf7d0; }
.cmp-inactive { background:#fef2f2; color:#dc2626; border-color:#fecaca; }
.cmp-cell-title { font-size:13px; font-weight:700; color:#121212; }
.cmp-cell-sub { font-size:11px; color:#9e9e9e; margin-top:2px; }
.cmp-actions-row { display:flex; gap:6px; align-items:center; }
.cmp-icon-btn { width:32px; height:32px; display:inline-flex; align-items:center; justify-content:center; border-radius:8px; border:1px solid #e1dee3; background:#fafafa; color:#7c7c7c; text-decoration:none; cursor:pointer; }
.cmp-icon-btn:hover { border-color:#fe5f04; color:#fe5f04; background:#fff7ed; }
.cmp-icon-btn.danger:hover { border-color:#dc2626; color:#dc2626; background:#fef2f2; }
.cmp-empty { text-align:center; padding:56px 20px; color:#9e9e9e; }
.cmp-pagination { display:flex; justify-content:space-between; align-items:center; padding:14px 18px; border-top:1px solid #f0eef2; gap:10px; flex-wrap:wrap; }
.cmp-page-links { display:flex; gap:6px; }
.cmp-page-link { padding:6px 10px; border-radius:8px; font-size:12px; font-weight:600; text-decoration:none; color:#666; border:1px solid #e1dee3; }
.cmp-page-link.active, .cmp-page-link:hover { background:#fe5f04; border-color:#fe5f04; color:#fff; }
.cmp-page-link.disabled { opacity:.4; pointer-events:none; }
.cmp-modal-backdrop { position:fixed; inset:0; background:rgba(18,18,18,.48); display:none; align-items:center; justify-content:center; z-index:1200; padding:16px; }
.cmp-modal-backdrop.open { display:flex; }
.cmp-modal { width:100%; max-width:520px; background:#fff; border-radius:16px; border:1px solid #e1dee3; box-shadow:0 20px 50px rgba(0,0,0,.18); overflow:hidden; }
.cmp-modal-head { display:flex; align-items:center; justify-content:space-between; padding:16px 20px; border-bottom:1px solid #f0eef2; }
.cmp-modal-title { font-size:16px; font-weight:800; color:#121212; }
.cmp-modal-sub { font-size:12px; color:#888; margin-top:2px; }
.cmp-modal-close { width:32px; height:32px; border-radius:8px; border:1px solid #e1dee3; background:#fafafa; color:#666; cursor:pointer; font-size:16px; display:inline-flex; align-items:center; justify-content:center; }
.cmp-modal-body { padding:18px 20px; display:flex; flex-direction:column; gap:12px; }
.cmp-cred-row { display:flex; flex-direction:column; gap:5px; }
.cmp-cred-label { font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:.5px; color:#888; }
.cmp-cred-box { display:flex; align-items:center; gap:8px; background:#fafafa; border:1px solid #e1dee3; border-radius:10px; padding:8px 10px; }
.cmp-cred-input { border:none; background:transparent; width:100%; font-size:13px; font-weight:600; color:#121212; outline:none; font-family:inherit; }
.cmp-copy-btn { padding:5px 10px; border-radius:7px; border:1px solid #e1dee3; background:#fff; color:#444; font-size:11px; font-weight:700; cursor:pointer; white-space:nowrap; font-family:inherit; }
.cmp-copy-btn:hover { border-color:#fe5f04; color:#fe5f04; background:#fff7ed; }
.cmp-modal-foot { padding:14px 20px; border-top:1px solid #f0eef2; display:flex; justify-content:space-between; align-items:center; gap:10px; }
@media (max-width: 1100px) {
    .cmp-stats-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 768px) {
    .cmp-topbar { height:auto; padding:16px 20px; flex-direction:column; align-items:flex-start; gap:12px; }
    .cmp-body { padding:16px 20px 24px; }
    .cmp-stats-grid { grid-template-columns:1fr; }
    .cmp-filter-form { flex-direction:column; align-items:stretch; }
    .cmp-field { min-width:100%; }
}
</style>
@endpush

@section('content')
<div class="cmp-page">
    <div class="cmp-topbar">
        <div>
            <div class="cmp-page-title">Company Management</div>
            <div class="cmp-breadcrumb">Admin > Companies</div>
        </div>
        <div class="cmp-actions">
            @if(!empty($monthlyQuota['enforced']))
                <span class="cmp-badge" style="padding:7px 12px;{{ $monthlyQuota['remaining'] <= 0 ? 'background:#fef2f2;color:#dc2626;border-color:#fecaca;' : 'background:#fff7ed;color:#fe5f04;border-color:#fed7aa;' }}">
                    This Month: {{ $monthlyQuota['used'] }} / {{ $monthlyQuota['limit'] }}
                </span>
            @endif
            <a href="{{ route('dashboard') }}" class="cmp-btn cmp-btn-ghost">Back</a>
            @can('companies.create')
                @if(!empty($monthlyQuota['enforced']) && $monthlyQuota['remaining'] <= 0)
                    <button type="button" class="cmp-btn cmp-btn-ghost" disabled style="opacity:.6;cursor:not-allowed;" title="Monthly limit of {{ $monthlyQuota['limit'] }} companies reached">
                        Create Company (Limit Reached)
                    </button>
                @else
                    <a href="{{ route('companies.create') }}" class="cmp-btn cmp-btn-primary">Create Company</a>
                @endif
            @endcan
        </div>
    </div>

    <div class="cmp-body">
        @if(session('success'))
            <div class="cmp-alert cmp-alert-success">{{ strip_tags(session('success')) }}</div>
        @endif
        @if(session('error'))
            <div class="cmp-alert cmp-alert-error">{{ strip_tags(session('error')) }}</div>
        @endif

        <div class="cmp-stats-grid">
            <a href="{{ route('companies.index') }}" class="cmp-stat-card {{ !request()->hasAny(['status', 'plan_type', 'renewal']) ? 'is-active' : '' }}">
                <div>
                    <div class="cmp-stat-label">Total Companies</div>
                    <div class="cmp-stat-value">{{ $stats['total'] ?? $companies->total() }}</div>
                    <div class="cmp-stat-sub">All visible companies</div>
                </div>
                <span class="cmp-stat-icon" style="background:#fff7ed;color:#fe5f04;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 21h18"></path>
                        <path d="M5 21V7l8-4v18"></path>
                        <path d="M19 21V11l-6-4"></path>
                    </svg>
                </span>
            </a>

            <a href="{{ route('companies.index', ['status' => 'active']) }}" class="cmp-stat-card {{ request('status') === 'active' ? 'is-active' : '' }}">
                <div>
                    <div class="cmp-stat-label">Active Companies</div>
                    <div class="cmp-stat-value" style="color:#16a34a;">{{ $stats['active'] ?? 0 }}</div>
                    <div class="cmp-stat-sub">Currently active</div>
                </div>
                <span class="cmp-stat-icon" style="background:#f0fdf4;color:#16a34a;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    </svg>
                </span>
            </a>

            <a href="{{ route('companies.index', ['status' => 'inactive']) }}" class="cmp-stat-card {{ request('status') === 'inactive' ? 'is-active' : '' }}">
                <div>
                    <div class="cmp-stat-label">Inactive Companies</div>
                    <div class="cmp-stat-value" style="color:#dc2626;">{{ $stats['inactive'] ?? 0 }}</div>
                    <div class="cmp-stat-sub">Deactivated / expired</div>
                </div>
                <span class="cmp-stat-icon" style="background:#fef2f2;color:#dc2626;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="15" y1="9" x2="9" y2="15"></line>
                        <line x1="9" y1="9" x2="15" y2="15"></line>
                    </svg>
                </span>
            </a>

            <a href="{{ route('companies.index', ['renewal' => 'current_month']) }}" class="cmp-stat-card {{ request('renewal') === 'current_month' ? 'is-active' : '' }}">
                <div>
                    <div class="cmp-stat-label">Current Month Renewal</div>
                    <div class="cmp-stat-value" style="color:#2563eb;">{{ $stats['current_month_renewal'] ?? 0 }}</div>
                    <div class="cmp-stat-sub">{{ now()->format('M Y') }} expiries</div>
                </div>
                <span class="cmp-stat-icon" style="background:#eff6ff;color:#2563eb;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                        <line x1="16" y1="2" x2="16" y2="6"></line>
                        <line x1="8" y1="2" x2="8" y2="6"></line>
                        <line x1="3" y1="10" x2="21" y2="10"></line>
                    </svg>
                </span>
            </a>

            <a href="{{ route('companies.index', ['plan_type' => 'trial']) }}" class="cmp-stat-card {{ request('plan_type') === 'trial' ? 'is-active' : '' }}">
                <div>
                    <div class="cmp-stat-label">Trial Companies</div>
                    <div class="cmp-stat-value" style="color:#d97706;">{{ $stats['trial'] ?? 0 }}</div>
                    <div class="cmp-stat-sub">7-day trial accounts</div>
                </div>
                <span class="cmp-stat-icon" style="background:#fffbeb;color:#d97706;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 16 14"></polyline>
                    </svg>
                </span>
            </a>
        </div>

        <div class="cmp-filter-card">
            <form method="GET" action="{{ route('companies.index') }}" class="cmp-filter-form">
                <div class="cmp-field">
                    <label class="cmp-label" for="search">Search</label>
                    <input id="search" type="text" name="search" class="cmp-input" value="{{ request('search') }}" placeholder="Company name, email, mobile">
                </div>
                <div class="cmp-field" style="max-width:220px">
                    <label class="cmp-label" for="status">Status</label>
                    <select id="status" name="status" class="cmp-select">
                        <option value="">All Status</option>
                        <option value="active" @selected(request('status') === 'active')>Activate</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>Deactivate</option>
                    </select>
                </div>
                <div class="cmp-actions">
                    <button type="submit" class="cmp-btn cmp-btn-primary">Filter</button>
                    @if(request()->hasAny(['search', 'status', 'plan_type', 'renewal']))
                        <a href="{{ route('companies.index') }}" class="cmp-btn cmp-btn-ghost">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="cmp-table-card">
            <div class="cmp-table-head">
                <div>
                    <div class="cmp-table-title">Companies</div>
                    <div class="cmp-table-sub">Manage company profile and Facebook credentials</div>
                </div>
                <div class="cmp-results">{{ $companies->total() }} company(s)</div>
            </div>

            @if($companies->isEmpty())
                <div class="cmp-empty">No companies found.</div>
            @else
                <div style="overflow-x:auto">
                    <table class="cmp-table">
                        <thead>
                            <tr>
                                <th>Company</th>
                                <th>Contact</th>
                                <th>Accounts</th>
                                <th>Plan / Expiry</th>
                                <th>Status</th>
                                <th>Created By</th>
                                <th>Facebook Client ID</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($companies as $company)
                                <tr>
                                    <td>
                                        <div class="cmp-cell-title">
                                            {{ $company->company_name }}
                                            @if($company->is_go_only)
                                                <span class="cmp-badge" style="background:#f3f4f6;color:#4b5563;border-color:#d1d5db;margin-left:6px;">Go DB</span>
                                            @endif
                                        </div>
                                        <div class="cmp-cell-sub">{{ \Illuminate\Support\Str::limit($company->address, 50) }}</div>
                                    </td>
                                    <td>
                                        <div class="cmp-cell-title">{{ $company->email }}</div>
                                        <div class="cmp-cell-sub">{{ $company->mobile_number }}</div>
                                    </td>
                                    <td>{{ $company->number_of_accounts }}</td>
                                    <td>
                                        <div class="cmp-cell-title">
                                            <span class="cmp-badge" style="{{ $company->isTrial() ? 'background:#fffbeb;color:#d97706;border-color:#fde68a;' : 'background:#eff6ff;color:#2563eb;border-color:#bfdbfe;' }}">
                                                {{ $company->plan_type_label }}
                                            </span>
                                        </div>
                                        <div class="cmp-cell-sub" style="{{ $company->isExpired() ? 'color:#dc2626;font-weight:600;' : '' }}">
                                            {{ $company->expiry_date ? $company->expiry_date->format('d M Y') : 'No expiry' }}
                                            @if($company->isExpired()) (Expired) @endif
                                        </div>
                                    </td>
                                    <td>
                                        <span class="cmp-badge {{ $company->company_status === 'active' ? 'cmp-active' : 'cmp-inactive' }}">
                                            {{ $company->status_label }}
                                        </span>
                                    </td>
                                    <td>{{ $company->creator?->name ?? ($company->go_creator_name ?: 'System Admin') }}</td>
                                    <td>{{ \Illuminate\Support\Str::limit($company->facebook_client_id, 18) }}</td>
                                    <td>
                                        <div class="cmp-actions-row">
                                            <a href="{{ $company->is_go_only ? route('companies.go.show', $company->id) : route('companies.show', $company) }}" class="cmp-icon-btn" title="View" aria-label="View company">
                                                <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                                    <circle cx="12" cy="12" r="3"/>
                                                </svg>
                                            </a>
                                            <button type="button"
                                                class="cmp-icon-btn"
                                                title="Login Credentials"
                                                aria-label="Login Credentials"
                                                onclick="openCredentialsModal(this)"
                                                data-company-name="{{ $company->company_name }}"
                                                data-login-link="https://go.myagenci.ai/login"
                                                data-username="{{ $company->superAdminUser?->email ?? $company->email }}"
                                                data-password="{{ $company->decrypted_super_admin_password ?? '' }}"
                                                data-user-count="{{ $company->number_of_accounts }}"
                                                data-expiry-date="{{ $company->expiry_date ? $company->expiry_date->format('d M Y') : 'No expiry' }}">
                                                <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <circle cx="7.5" cy="15.5" r="4.5"/>
                                                    <path d="m21 2-9.6 9.6"/>
                                                    <path d="m15.5 7.5 3 3L22 7l-3-3"/>
                                                </svg>
                                            </button>
                                            @if(!$company->is_go_only && $company->isTrial() && (auth()->user()->isSystemAdmin() || auth()->user()->isCompanyAdmin() || auth()->user()->isCompanyAdminRole() || auth()->user()->isBranchAdmin() || auth()->user()->isSalesTl() || (auth()->user()->isSalesExecutive() && (int) $company->created_by === (int) auth()->id())))
                                            <form action="{{ route('companies.extend-trial', $company) }}" method="POST" onsubmit="return confirm('Extend trial period by 7 days?')">
                                                @csrf
                                                <button type="submit" class="cmp-icon-btn" title="Extend +7 Days" aria-label="Extend trial by 7 days" style="width:auto;padding:0 8px;font-size:11px;font-weight:700;color:#d97706;border-color:#fde68a;background:#fffbeb;">
                                                    +7d
                                                </button>
                                            </form>
                                            @endif
                                            @if(auth()->user()->isSystemAdmin())
                                            <a href="{{ $company->is_go_only ? route('companies.go.edit', $company->id) : route('companies.edit', $company) }}" class="cmp-icon-btn" title="Edit" aria-label="Edit company">
                                                <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path d="M12 20h9"/>
                                                    <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5z"/>
                                                </svg>
                                            </a>
                                            @if(!$company->is_go_only)
                                            <form action="{{ route('companies.destroy', $company) }}" method="POST" onsubmit="return confirm('Delete this company?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="cmp-icon-btn danger" title="Delete" aria-label="Delete company">
                                                    <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <polyline points="3 6 5 6 21 6"/>
                                                        <path d="M19 6l-1 14H6L5 6"/>
                                                        <path d="M10 11v6"/>
                                                        <path d="M14 11v6"/>
                                                        <path d="M9 6V4h6v2"/>
                                                    </svg>
                                                </button>
                                            </form>
                                            @endif
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($companies->hasPages())
                    @include('partials.table-pagination', ['paginator' => $companies])
                @endif
                @if(false && $companies->hasPages())
                    <div class="cmp-pagination">
                        <div>Page {{ $companies->currentPage() }} of {{ $companies->lastPage() }}</div>
                        <div class="cmp-page-links">
                            @if ($companies->onFirstPage())
                                <span class="cmp-page-link disabled">Prev</span>
                            @else
                                <a href="{{ $companies->previousPageUrl() }}" class="cmp-page-link">Prev</a>
                            @endif

                            @foreach ($companies->getUrlRange(max(1, $companies->currentPage() - 2), min($companies->lastPage(), $companies->currentPage() + 2)) as $page => $url)
                                <a href="{{ $url }}" class="cmp-page-link {{ $page === $companies->currentPage() ? 'active' : '' }}">{{ $page }}</a>
                            @endforeach

                            @if ($companies->hasMorePages())
                                <a href="{{ $companies->nextPageUrl() }}" class="cmp-page-link">Next</a>
                            @else
                                <span class="cmp-page-link disabled">Next</span>
                            @endif
                        </div>
                    </div>
                @endif
            @endif
        </div>
    </div>
</div>

<div class="cmp-modal-backdrop" id="credentialsModal" onclick="if (event.target === this) closeCredentialsModal()">
    <div class="cmp-modal" role="dialog" aria-modal="true" aria-labelledby="credModalTitle">
        <div class="cmp-modal-head">
            <div>
                <div class="cmp-modal-title" id="credModalTitle">Login Credentials</div>
                <div class="cmp-modal-sub" id="credCompanySub">Company access details</div>
            </div>
            <button type="button" class="cmp-modal-close" onclick="closeCredentialsModal()" aria-label="Close">&times;</button>
        </div>

        <div class="cmp-modal-body">
            <div class="cmp-cred-row">
                <span class="cmp-cred-label">Login Link</span>
                <div class="cmp-cred-box">
                    <input type="text" id="credLoginLink" class="cmp-cred-input" readonly>
                    <button type="button" class="cmp-copy-btn" onclick="copyCredField('credLoginLink', this)">Copy</button>
                </div>
            </div>

            <div class="cmp-cred-row">
                <span class="cmp-cred-label">User Name</span>
                <div class="cmp-cred-box">
                    <input type="text" id="credUsername" class="cmp-cred-input" readonly>
                    <button type="button" class="cmp-copy-btn" onclick="copyCredField('credUsername', this)">Copy</button>
                </div>
            </div>

            <div class="cmp-cred-row">
                <span class="cmp-cred-label">Password</span>
                <div class="cmp-cred-box">
                    <input type="password" id="credPassword" class="cmp-cred-input" readonly>
                    <button type="button" class="cmp-copy-btn" id="credToggleBtn" onclick="toggleCredPassword()">Show</button>
                    <button type="button" class="cmp-copy-btn" id="credCopyPassBtn" onclick="copyCredField('credPassword', this)">Copy</button>
                </div>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                <div class="cmp-cred-row">
                    <span class="cmp-cred-label">User Count</span>
                    <div class="cmp-cred-box">
                        <input type="text" id="credUserCount" class="cmp-cred-input" readonly>
                        <button type="button" class="cmp-copy-btn" onclick="copyCredField('credUserCount', this)">Copy</button>
                    </div>
                </div>

                <div class="cmp-cred-row">
                    <span class="cmp-cred-label">Expiry Date</span>
                    <div class="cmp-cred-box">
                        <input type="text" id="credExpiryDate" class="cmp-cred-input" readonly>
                        <button type="button" class="cmp-copy-btn" onclick="copyCredField('credExpiryDate', this)">Copy</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="cmp-modal-foot">
            <button type="button" class="cmp-btn cmp-btn-ghost" onclick="closeCredentialsModal()">Close</button>
            <button type="button" class="cmp-btn cmp-btn-primary" id="copyAllCredsBtn" onclick="copyAllCredentials(this)">Copy All Credentials</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function openCredentialsModal(btn) {
    const modal = document.getElementById('credentialsModal');
    const passInput = document.getElementById('credPassword');
    const toggleBtn = document.getElementById('credToggleBtn');
    const copyPassBtn = document.getElementById('credCopyPassBtn');

    document.getElementById('credCompanySub').textContent = btn.dataset.companyName || 'Company access details';
    document.getElementById('credLoginLink').value = btn.dataset.loginLink || '';
    document.getElementById('credUsername').value = btn.dataset.username || '';
    document.getElementById('credUserCount').value = btn.dataset.userCount || '';
    document.getElementById('credExpiryDate').value = btn.dataset.expiryDate || '';

    const rawPassword = btn.dataset.password || '';
    if (rawPassword) {
        passInput.type = 'password';
        passInput.value = rawPassword;
        toggleBtn.style.display = 'inline-block';
        toggleBtn.textContent = 'Show';
        copyPassBtn.disabled = false;
    } else {
        passInput.type = 'text';
        passInput.value = 'Not stored (created before update)';
        toggleBtn.style.display = 'none';
        copyPassBtn.disabled = true;
    }

    modal.classList.add('open');
}

function closeCredentialsModal() {
    document.getElementById('credentialsModal').classList.remove('open');
}

function toggleCredPassword() {
    const passInput = document.getElementById('credPassword');
    const toggleBtn = document.getElementById('credToggleBtn');
    if (passInput.type === 'password') {
        passInput.type = 'text';
        toggleBtn.textContent = 'Hide';
    } else {
        passInput.type = 'password';
        toggleBtn.textContent = 'Show';
    }
}

function copyTextWithFeedback(text, btn) {
    const original = btn.textContent;
    const onCopied = () => {
        btn.textContent = 'Copied!';
        setTimeout(() => { btn.textContent = original; }, 1400);
    };

    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(onCopied);
    } else {
        const tmp = document.createElement('textarea');
        tmp.value = text;
        document.body.appendChild(tmp);
        tmp.select();
        document.execCommand('copy');
        document.body.removeChild(tmp);
        onCopied();
    }
}

function copyCredField(inputId, btn) {
    const val = document.getElementById(inputId).value;
    copyTextWithFeedback(val, btn);
}

function copyAllCredentials(btn) {
    const company = document.getElementById('credCompanySub').textContent;
    const link = document.getElementById('credLoginLink').value;
    const user = document.getElementById('credUsername').value;
    const pass = document.getElementById('credPassword').value;
    const count = document.getElementById('credUserCount').value;
    const expiry = document.getElementById('credExpiryDate').value;

    const text = [
        `Company: ${company}`,
        `Login Link: ${link}`,
        `User Name: ${user}`,
        `Password: ${pass}`,
        `User Count: ${count}`,
        `Expiry Date: ${expiry}`,
    ].join('\n');

    copyTextWithFeedback(text, btn);
}
</script>
@endpush
