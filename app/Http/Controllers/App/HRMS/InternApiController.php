<?php

namespace App\Http\Controllers\App\HRMS;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Department;
use App\Models\InternJoiningForm;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InternApiController extends Controller
{
    // Mirrors InternJoiningFormController::DOCUMENT_LABELS — these fields
    // live on the related InternDocument row (`documents`), not on the
    // form itself (see intern-show.blade.php's `$form->documents?->{$field}`).
    private const DOCUMENT_LABELS = [
        'document_10th_marksheet' => '10th Marksheet',
        'document_12th_marksheet' => '12th Marksheet',
        'document_consolidated_marksheet' => 'Consolidated Marksheet',
        'document_course_completion_certificate' => 'Course Completion Certificate',
        'document_degree_certificate' => 'Degree Certificate',
        'document_provisional_certificate' => 'Provisional Certificate',
        'document_tc' => 'TC',
        'document_aadhaar_card' => 'Aadhaar Card',
        'document_pan_card' => 'Pan Card',
        'document_voter_id' => 'Voter ID',
        'document_driving_licence' => 'Driving Licence',
        'document_experience_certificate' => 'Experience Certificate & Relieving Letter',
        'document_salary_slips' => 'Last 3 Salary Slips / Salary Certificate',
        'document_bank_passbook' => 'Bank Passbook',
    ];

    private function isCompanyAdmin(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->isBranchAdmin() || $user->isBranchManager()) {
            return false;
        }

        return (bool) (
            $user->isSuperAdmin()
            || $user->isSystemAdmin()
            || $user->isCompanyAdmin()
            || $user->hasRole('company_admin')
            || $user->isCbo()
            || $user->belongsToHrDepartment()
            || $user->hasHrLikeRole()
        );
    }

    // ── GET /api/mobile/hrms/interns ──────────────────────────────────────────
    public function index(Request $request): JsonResponse
    {
        $user = auth()->user();
        $isCompanyAdmin = $this->isCompanyAdmin($user);

        $userBranchIds = $user?->getMyBranchIds() ?? [];
        if (empty($userBranchIds) && $user?->branch_id) {
            $userBranchIds = [(int) $user->branch_id];
        }

        $actingBranchIds = [];
        if ($isCompanyAdmin) {
            if ($request->filled('branch_id') && $request->branch_id !== 'all') {
                $actingBranchIds = [(int) $request->branch_id];
            }
        } else {
            // Branch Admin / Manager is strictly scoped to their assigned branches
            if (empty($userBranchIds)) {
                $userBranchIds = [-1]; // Fail-safe to return no records if unassigned
            }

            if ($request->filled('branch_id') && $request->branch_id !== 'all') {
                $reqBranchId = (int) $request->branch_id;
                if (in_array($reqBranchId, $userBranchIds, true)) {
                    $actingBranchIds = [$reqBranchId];
                } else {
                    $actingBranchIds = $userBranchIds;
                }
            } else {
                $actingBranchIds = $userBranchIds;
            }
        }

        $query = InternJoiningForm::query()
            ->with(['department', 'convertedEmployee', 'educationalDetails', 'familyDetails', 'portalUser.branch'])
            ->when($request->search, function ($q) use ($request) {
                $s = trim((string) $request->search);
                $q->where(function ($sub) use ($s) {
                    $sub->where('intern_id',       'like', "%$s%")
                        ->orWhere('name',           'like', "%$s%")
                        ->orWhere('email',         'like', "%$s%")
                        ->orWhere('mobile',        'like', "%$s%")
                        ->orWhere('aadhaar_card_no','like', "%$s%");
                });
            })
            ->when($request->filled('department_id'), fn ($q) => $q->where('department_id', $request->integer('department_id')))
            ->when($request->filled('internship_status'), fn ($q) => $q->where('internship_status', $request->string('internship_status')->toString()))
            ->when($request->filled('role_id'), fn ($q) => $q->where('role_id', $request->integer('role_id')))
            ->when(!empty($actingBranchIds), function ($q) use ($actingBranchIds) {
                $branches = Branch::withoutGlobalScopes()->whereIn('id', $actingBranchIds)->get();
                $branchCodes = $branches->pluck('code')->filter()->values()->all();
                $q->where(function (Builder $sub) use ($actingBranchIds, $branchCodes) {
                    $sub->whereHas('portalUser', fn (Builder $pu) => $pu->inBranches($actingBranchIds));
                    if (!empty($branchCodes)) {
                        foreach ($branchCodes as $code) {
                            $sub->orWhere('intern_id', 'like', '%' . $code . '%');
                        }
                    }
                });
            })
            ->latest();

        $perPage = (int) ($request->per_page ?? 15);
        $interns = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data'    => [
                'interns'    => $interns->map(fn ($i) => $this->mapList($i)),
                'pagination' => [
                    'current_page' => $interns->currentPage(),
                    'last_page'    => $interns->lastPage(),
                    'per_page'     => $interns->perPage(),
                    'total'        => $interns->total(),
                    'has_more'     => $interns->hasMorePages(),
                ],
            ],
        ]);
    }

    // ── GET /api/mobile/hrms/interns/{id} ─────────────────────────────────────
    public function show(int $id): JsonResponse
    {
        $intern = InternJoiningForm::with([
            'educationalDetails',
            'employmentDetails',
            'familyDetails',
            'documents',
            'convertedEmployee',
            'department',
            'role',
            'portalUser',
        ])->findOrFail($id);

        $user = auth()->user();
        $isCompanyAdmin = $this->isCompanyAdmin($user);

        if (! $isCompanyAdmin) {
            $userBranchIds = $user?->getMyBranchIds() ?? [];
            if (empty($userBranchIds) && $user?->branch_id) {
                $userBranchIds = [(int) $user->branch_id];
            }
            $internBranchIds = $intern->portalUser ? $intern->portalUser->getMyBranchIds() : [];
            if (empty($internBranchIds) && $intern->portalUser?->branch_id) {
                $internBranchIds = [(int) $intern->portalUser->branch_id];
            }
            $branchCodes = Branch::withoutGlobalScopes()->whereIn('id', $userBranchIds)->pluck('code')->filter()->all();

            $matchesBranch = !empty(array_intersect($userBranchIds, $internBranchIds));
            if (! $matchesBranch) {
                foreach ($branchCodes as $code) {
                    if (str_contains($intern->intern_id ?? '', $code)) {
                        $matchesBranch = true;
                        break;
                    }
                }
            }

            if (! $matchesBranch && $user?->id !== $intern->portal_user_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to view intern details for another branch.',
                ], 403);
            }
        }

        return response()->json([
            'success' => true,
            'data'    => $this->mapDetail($intern),
        ]);
    }

    // ── PATCH /api/mobile/hrms/interns/{id}/status ───────────────────────────
    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $user = auth()->user();
        if (! ($this->isCompanyAdmin($user) || ($user && $user->belongsToHrDepartment()) || ($user && $user->hasHrLikeRole()) || ($user && $user->isBranchAdmin()))) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:active,inactive,resigned'],
        ]);

        $intern = InternJoiningForm::with('portalUser')->findOrFail($id);

        if (! $this->isCompanyAdmin($user)) {
            $userBranchIds = $user?->getMyBranchIds() ?? [];
            if (empty($userBranchIds) && $user?->branch_id) {
                $userBranchIds = [(int) $user->branch_id];
            }
            $internBranchIds = $intern->portalUser ? $intern->portalUser->getMyBranchIds() : [];
            if (empty($internBranchIds) && $intern->portalUser?->branch_id) {
                $internBranchIds = [(int) $intern->portalUser->branch_id];
            }
            $branchCodes = Branch::withoutGlobalScopes()->whereIn('id', $userBranchIds)->pluck('code')->filter()->all();
            $matchesBranch = !empty(array_intersect($userBranchIds, $internBranchIds));
            if (! $matchesBranch) {
                foreach ($branchCodes as $code) {
                    if (str_contains($intern->intern_id ?? '', $code)) {
                        $matchesBranch = true;
                        break;
                    }
                }
            }
            if (! $matchesBranch && $user?->id !== $intern->portal_user_id) {
                return response()->json(['success' => false, 'message' => 'Unauthorized for this branch.'], 403);
            }
        }

        $newStatus = $validated['status'];
        DB::transaction(function () use ($intern, $newStatus) {
            $intern->internship_status = $newStatus;
            $intern->save();

            if (! $intern->convertedEmployee()->exists()) {
                $portalUser = User::withoutGlobalScopes()->find($intern->portal_user_id);
                if ($portalUser) {
                    $portalUser->is_active = ($newStatus === InternJoiningForm::STATUS_ACTIVE);
                    $portalUser->save();
                }
            }
        });

        return response()->json([
            'success' => true,
            'message' => "Status for {$intern->name} updated to " . ucfirst($newStatus) . ".",
            'data'    => [
                'id'     => $intern->id,
                'status' => $newStatus,
            ],
        ]);
    }

    // ── GET /api/mobile/hrms/interns/meta ─────────────────────────────────────
    public function meta(): JsonResponse
    {
        $departments = Department::whereNull('deleted_at')
            ->orderBy('name')
            ->get(['id', 'name']);

        // Mirrors InternJoiningForm::STATUS_ACTIVE / STATUS_INACTIVE / STATUS_RESIGNED
        $statuses = [InternJoiningForm::STATUS_ACTIVE, InternJoiningForm::STATUS_INACTIVE, InternJoiningForm::STATUS_RESIGNED];

        $user = auth()->user() ?? request()->user();
        $isCompanyAdmin = $this->isCompanyAdmin($user);

        $userBranchIds = $user?->getMyBranchIds() ?? [];
        if (empty($userBranchIds) && $user?->branch_id) {
            $userBranchIds = [(int) $user->branch_id];
        }

        // Branch options — Company Admin can view and select all company branches.
        // Branch Admin / Manager can select among their assigned branches.
        $branches = [];
        if ($isCompanyAdmin) {
            $branchesQuery = Branch::where('is_active', true);
            if ($user?->company_id) {
                $branchesQuery->where('company_id', $user->company_id);
            }
            $branches = $branchesQuery->orderBy('name')->get(['id', 'name']);
        } elseif (! empty($userBranchIds)) {
            $branches = Branch::where('is_active', true)
                ->whereIn('id', $userBranchIds)
                ->orderBy('name')
                ->get(['id', 'name']);
        }

        // Role options — company-scoped, same shape as
        // EmployeeApiController::meta().
        $roles = Role::when($user?->company_id, fn ($q, $companyId) => $q->where('company_id', $companyId))
            ->orderBy('name')
            ->get(['id', 'name', 'display_name'])
            ->map(fn ($r) => ['id' => $r->id, 'name' => $r->display_name ?: $r->name])
            ->values();

        return response()->json([
            'success' => true,
            'data'    => [
                'departments'      => $departments,
                'statuses'         => $statuses,
                'branches'         => $branches,
                'roles'            => $roles,
                'is_company_admin' => $isCompanyAdmin,
                'user_branch_id'   => $user?->branch_id ? (int) $user->branch_id : ($userBranchIds[0] ?? null),
            ],
        ]);
    }

    // ── Private: list shape (compact) ─────────────────────────────────────────
    private function mapList(InternJoiningForm $i): array
    {
        return [
            'id'              => $i->id,
            'name'            => $i->name,
            'email'           => $i->email,
            'mobile'          => $i->mobile,
            'father_name'     => $i->father_name      ?? '',
            'date_of_birth'   => optional($i->date_of_birth)->format('d M Y') ?? '',
            'age'             => $i->date_of_birth
                                    ? $i->date_of_birth->age . ' yrs'
                                    : '',
            'declaration_date'=> optional($i->declaration_date)->format('d M Y') ?? '',
            'avatar_initial'  => avatar_initial($i->name),
            'created_at'      => optional($i->created_at)->format('d M Y'),

            // Mirrors the remaining intern-index.blade.php table columns
            // (Intern ID, Department, Internship Timeline, Status, and the
            // "Converted to {employee_id}" note).
            'intern_id'                  => $i->intern_id ?: '',
            'department'                 => optional($i->department)->name ?? '',
            'branch_name'                => $i->portalUser?->branch?->name ?? '',
            'internship_status'          => $i->internship_status ?: 'active',
            'internship_start_date'      => optional($i->internship_start_date)->format('d M Y') ?? '',
            'internship_end_date'        => optional($i->internship_end_date)->format('d M Y') ?? '',
            'internship_duration_months' => $i->internship_duration_months,
            'converted_to_employee'      => $i->convertedEmployee?->employee_id,
            'photograph_url'             => $i->photograph ? asset('storage/' . $i->photograph) : null,
            'profile_completion_percentage' => $this->calculateInternCompletion($i),
        ];
    }

    // ── Private: detail shape (full) ──────────────────────────────────────────
    private function mapDetail(InternJoiningForm $i): array
    {
        return [
            'id'                       => $i->id,
            'name'                     => $i->name,
            'email'                    => $i->email,
            'mobile'                   => $i->mobile,
            'avatar_initial'           => avatar_initial($i->name),
            'photograph_url'           => $i->photograph ? asset('storage/' . $i->photograph) : null,

            // Internship — mirrors the "Personal Details" card's internship
            // rows plus the sidebar's Internship Status/snapshot.
            'intern_id'                  => $i->intern_id ?: '',
            'internship_status'          => $i->internship_status ?: 'active',
            'internship_start_date'      => optional($i->internship_start_date)->format('d M Y') ?? '',
            'internship_end_date'        => optional($i->internship_end_date)->format('d M Y') ?? '',
            'internship_duration_months' => $i->internship_duration_months,
            'department'                 => optional($i->department)->name ?? '',
            'role'                       => optional($i->role)->display_name ?? optional($i->role)->name ?? '',

            // Conversion status — mirrors the "Conversion Status" row
            // (either a link to the converted employee, or "Not converted yet").
            'converted_to_employee' => $i->convertedEmployee ? [
                'id'          => $i->convertedEmployee->id,
                'employee_id' => $i->convertedEmployee->employee_id,
            ] : null,

            // Portal account — mirrors the "Portal Account" / "Portal Email" rows.
            'portal_account' => [
                'enabled' => (bool) $i->portalUser,
                'email'   => $i->portalUser?->email ?? '',
            ],

            // Personal
            'father_name'              => $i->father_name             ?? '',
            'date_of_birth'            => optional($i->date_of_birth)->format('d M Y') ?? '',
            'age'                      => $i->date_of_birth ? $i->date_of_birth->age . ' yrs' : '',
            'blood_group'              => $i->blood_group             ?? '',
            'marital_status'           => $i->marital_status          ?? '',
            'date_of_marriage'         => optional($i->date_of_marriage)->format('d M Y') ?? '',
            'aadhaar_card_no'          => $i->aadhaar_card_no         ?? '',
            'pan_card_no'              => $i->pan_card_no             ?? '',
            'correspondence_address'   => $i->correspondence_address  ?? '',
            'permanent_address'        => $i->permanent_address       ?? '',

            // Emergency
            'emergency_contact_name'   => $i->emergency_contact_name      ?? '',
            'emergency_contact_relation'=> $i->emergency_contact_relation  ?? '',
            'emergency_contact_no'     => $i->emergency_contact_no         ?? '',

            // Declaration
            'declaration_accepted'     => (bool) ($i->declaration_accepted ?? false),
            'declaration_date'         => optional($i->declaration_date)->format('d M Y') ?? '',
            'declaration_place'        => $i->declaration_place ?? '',

            // Documents — mirrors the "Document Downloads" card. These live
            // on the related InternDocument row, not on the form itself.
            'documents' => collect(self::DOCUMENT_LABELS)->map(fn ($label, $field) => [
                'field' => $field,
                'label' => $label,
                'url'   => $i->documents?->{$field} ? asset('storage/' . $i->documents->{$field}) : null,
            ])->values(),

            // Relations
            'educations' => $i->educationalDetails->map(fn ($e) => [
                'qualification'  => $e->qualification    ?? '',
                'institution'    => $e->institution_name ?? '',
                'year'           => $e->year_of_passing  ?? '',
                'percentage'     => $e->percentage       ?? '',
                'specialization' => $e->specialization   ?? '',
            ])->values(),

            'employments' => $i->employmentDetails->map(fn ($e) => [
                'organisation' => $e->organisation ?? '',
                'designation'  => $e->designation  ?? '',
                'period_from'  => optional($e->period_from)->format('d M Y') ?? ($e->period_from ?? ''),
                'period_to'    => optional($e->period_to)->format('d M Y')   ?? ($e->period_to   ?? ''),
                'annual_ctc'   => $e->annual_ctc   ?? '',
            ])->values(),

            'family_details' => $i->familyDetails->map(fn ($f) => [
                'name'         => $f->name          ?? '',
                'relation'     => $f->relation      ?? '',
                'occupation'   => $f->occupation    ?? '',
                'date_of_birth'=> optional($f->date_of_birth)->format('d M Y') ?? '',
                'mobile_no'    => $f->mobile_no     ?? '',
            ])->values(),

            'created_at' => optional($i->created_at)->format('d M Y'),
            'profile_completion_percentage' => $this->calculateInternCompletion($i),
        ];
    }

    private function calculateInternCompletion(InternJoiningForm $i): int
    {
        $checks = [
            !empty($i->name),
            !empty($i->mobile),
            !empty($i->email),
            !empty($i->date_of_birth),
            !empty($i->internship_start_date),
            !empty($i->internship_end_date),
            !empty($i->father_name),
            !empty($i->correspondence_address) || !empty($i->permanent_address),
            !empty($i->department_id),
            !empty($i->role_id),
            !empty($i->portal_user_id),
            !empty($i->emergency_contact_name) && !empty($i->emergency_contact_no),
            !empty($i->aadhaar_card_no),
            !empty($i->pan_card_no),
            !empty($i->internship_duration_months),
            $i->relationLoaded('educationalDetails') ? $i->educationalDetails->isNotEmpty() : $i->educationalDetails()->exists(),
            $i->relationLoaded('familyDetails') ? $i->familyDetails->isNotEmpty() : $i->familyDetails()->exists(),
            !empty($i->photograph),
            !empty($i->blood_group),
            !empty($i->declaration_accepted) || !empty($i->declaration_date),
        ];

        $filledCount = count(array_filter($checks));
        return (int) round(($filledCount / count($checks)) * 100);
    }
}