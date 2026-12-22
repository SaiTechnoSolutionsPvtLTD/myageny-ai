<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Http\Requests\StoreInternJoiningFormRequest;
use App\Http\Requests\UpdateInternJoiningFormRequest;
use App\Http\Requests\ConvertInternToEmployeeRequest;
use App\Models\Branch;
use App\Models\Department;
use App\Models\EmployeeOnboarding;
use App\Models\InternDocument;
use App\Models\InternJoiningForm;
use App\Models\Role;
use App\Models\User;
use App\Models\UserMapping;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class InternJoiningFormController extends Controller
{
    private const FILE_DIRECTORY = 'interns';
    private const EMPLOYEE_FILE_DIRECTORY = 'employee_onboarding';
    private const EMPLOYEE_ID_PREFIX = 'STS';
    private const TEAM_LEAD_ROLE_KEYS = ['tl', 'team_lead', 'team_leader', 'teamlead', 'manager'];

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

    public function index(Request $request): View
    {
        $forms = InternJoiningForm::query()
            ->with(['documents', 'convertedEmployee', 'department', 'role', 'portalUser.branch'])
            ->when($request->search, function ($query) use ($request) {
                $search = trim((string) $request->search);

                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('intern_id', 'like', '%' . $search . '%')
                        ->orWhere('name', 'like', '%' . $search . '%')
                        ->orWhere('email', 'like', '%' . $search . '%')
                        ->orWhere('mobile', 'like', '%' . $search . '%')
                        ->orWhere('aadhaar_card_no', 'like', '%' . $search . '%');
                });
            })
            ->when($request->filled('branch_id'), function ($query) use ($request) {
                $branchId = $request->integer('branch_id');
                $branch = Branch::withoutGlobalScopes()->find($branchId);
                $query->where(function ($sub) use ($branchId, $branch) {
                    $sub->whereHas('portalUser', fn ($q) => $q->inBranches([$branchId]));
                    if ($branch && $branch->code) {
                        $sub->orWhere(function ($q2) use ($branch) {
                            $q2->whereNull('portal_user_id')
                               ->where('intern_id', 'like', '%' . $branch->code . '%');
                        });
                    }
                });
            })
            ->when($request->filled('department_id'), function ($query) use ($request) {
                $query->where('department_id', $request->integer('department_id'));
            })
            ->when($request->filled('role_id'), function ($query) use ($request) {
                $query->where('role_id', $request->integer('role_id'));
            })
            ->when($request->filled('internship_status'), function ($query) use ($request) {
                $query->where('internship_status', $request->string('internship_status')->toString());
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('internship_status', $request->string('status')->toString());
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $companyId = $this->currentCompanyId();
        $departments = Department::when($companyId, fn ($q) => $q->where('company_id', $companyId))->orderBy('name')->get(['id', 'name']);
        $branches = Branch::where('is_active', true)->when($companyId, fn ($q) => $q->where('company_id', $companyId))->orderBy('name')->get(['id', 'name', 'code']);
        $roles = Role::with(['department', 'roleParentMapping.parentRole'])
            ->where('company_id', $companyId)
            ->orderByRaw('COALESCE(display_name, name)')
            ->get();

        return view('pages.hrms.Interns.intern_joining_forms.index', compact('forms', 'departments', 'branches', 'roles'));
    }

    public function create(): View
    {
        $companyId = $this->currentCompanyId();
        $roles = Role::with(['department', 'roleParentMapping.parentRole'])
            ->where('company_id', $companyId)
            ->orderByRaw('COALESCE(display_name, name)')
            ->get();
        $roles = $this->attachAncestorRoleIds($roles);

        return view('pages.hrms.Interns.intern_joining_forms.create', [
            'documentLabels' => self::DOCUMENT_LABELS,
            'roles' => $roles,
            'departments' => Department::when($companyId, fn ($q) => $q->where('company_id', $companyId))->orderBy('name')->get(),
            'branches' => Branch::where('is_active', true)->when($companyId, fn ($q) => $q->where('company_id', $companyId))->orderBy('name')->get(),
            'tlUsers' => $this->teamLeadUsers($companyId),
        ]);
    }

    public function store(StoreInternJoiningFormRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $form = DB::transaction(function () use ($request, $validated) {
            $attributes = $this->extractMainAttributes($validated, $request);
            $attributes['intern_id'] = $this->generateNextInternId();

            $portalUser = null;
            if (! empty($validated['create_portal_account'])) {
                $portalUser = $this->syncPortalAccount(null, $validated);
                $attributes['portal_user_id'] = $portalUser->id;
                $attributes['role_id'] = $validated['role_id'];
                $attributes['department_id'] = $validated['department_id'];
            }

            $form = InternJoiningForm::create($attributes);
            $this->syncEducationalDetails($form, $validated['educational_details'] ?? []);
            $this->syncEmploymentDetails($form, $validated['employment_details'] ?? []);
            $this->syncFamilyDetails($form, $validated['family_details'] ?? []);
            $this->syncDocuments($form, $request);

            if ($portalUser) {
                $this->syncPortalMapping($portalUser, $validated['tl_user_id'] ?? null);
            }

            return $form;
        });

        return redirect()
            ->route('interns.show', $form)
            ->with('success', "Intern joining form for <strong>{$form->name}</strong> created successfully.");
    }

    public function show(InternJoiningForm $intern): View
    {
        $intern->load([
            'educationalDetails',
            'employmentDetails',
            'familyDetails',
            'documents',
            'convertedEmployee',
            'role.department',
            'department',
            'portalUser.branch',
            'portalUser.roles',
            'portalUser.managerMappings.manager',
        ]);

        return view('pages.hrms.Interns.intern_joining_forms.show', [
            'form' => $intern,
            'documentLabels' => self::DOCUMENT_LABELS,
        ]);
    }

    public function edit(InternJoiningForm $intern): View
    {
        $intern->load([
            'educationalDetails',
            'employmentDetails',
            'familyDetails',
            'documents',
            'role.department',
            'department',
            'portalUser.branch',
            'portalUser.roles',
            'portalUser.managerMappings.manager',
        ]);

        $companyId = $this->currentCompanyId($intern);

        $roles = Role::with(['department', 'roleParentMapping.parentRole'])
            ->where(function ($q) use ($companyId, $intern) {
                $q->where('company_id', $companyId);
                if ($intern->role_id) {
                    $q->orWhere('id', $intern->role_id);
                }
            })
            ->orderByRaw('COALESCE(display_name, name)')
            ->get();
        $roles = $this->attachAncestorRoleIds($roles);

        return view('pages.hrms.Interns.intern_joining_forms.edit', [
            'form' => $intern,
            'documentLabels' => self::DOCUMENT_LABELS,
            'roles' => $roles,
            'departments' => Department::when($companyId, fn ($q) => $q->where('company_id', $companyId))->orderBy('name')->get(),
            'branches' => Branch::where('is_active', true)->when($companyId, fn ($q) => $q->where('company_id', $companyId))->orderBy('name')->get(),
            'tlUsers' => $this->teamLeadUsers($companyId),
        ]);
    }

    public function update(UpdateInternJoiningFormRequest $request, InternJoiningForm $intern): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($request, $validated, $intern) {
            $attributes = $this->extractMainAttributes($validated, $request, $intern);
            $portalUser = null;

            if (! empty($validated['create_portal_account'])) {
                $portalUser = $this->syncPortalAccount($intern->portalUser, $validated, ! $intern->convertedEmployee()->exists());
                $attributes['portal_user_id'] = $portalUser->id;
                $attributes['role_id'] = $validated['role_id'];
                $attributes['department_id'] = $validated['department_id'];
            } elseif ($intern->portal_user_id) {
                $attributes['portal_user_id'] = $intern->portal_user_id;
                $attributes['role_id'] = $intern->role_id;
                $attributes['department_id'] = $intern->department_id;
            } else {
                $attributes['portal_user_id'] = null;
                $attributes['role_id'] = null;
                $attributes['department_id'] = null;
            }

            $intern->update($attributes);
            $this->syncEducationalDetails($intern, $validated['educational_details'] ?? []);
            $this->syncEmploymentDetails($intern, $validated['employment_details'] ?? []);
            $this->syncFamilyDetails($intern, $validated['family_details'] ?? []);
            $this->syncDocuments($intern, $request, true);

            if ($portalUser) {
                $this->syncPortalMapping($portalUser, $validated['tl_user_id'] ?? null);
            }
        });

        return redirect()
            ->route('interns.show', $intern)
            ->with('success', "Intern joining form for <strong>{$intern->name}</strong> updated successfully.");
    }

    public function updateStatus(Request $request, InternJoiningForm $intern): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        abort_unless(auth()->user()?->isHrOrAdmin(), 403, 'Unauthorized.');

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:active,inactive,resigned'],
        ]);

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

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Status for {$intern->name} updated to " . ucfirst($newStatus) . ".",
                'status' => $newStatus,
                'status_label' => ucfirst($newStatus),
                'portal_user_active' => $intern->portalUser?->is_active,
            ]);
        }

        return back()->with('success', "Status for <strong>{$intern->name}</strong> updated to <strong>" . ucfirst($newStatus) . "</strong>.");
    }

    public function destroy(InternJoiningForm $intern): RedirectResponse
    {
        $name = $intern->name;

        DB::transaction(function () use ($intern) {
            $this->deleteStoredFile($intern->photograph);

            if ($intern->documents) {
                foreach (InternJoiningForm::DOCUMENT_FIELDS as $field) {
                    $this->deleteStoredFile($intern->documents->{$field});
                }
            }

            $intern->educationalDetails()->delete();
            $intern->employmentDetails()->delete();
            $intern->familyDetails()->delete();
            $intern->documents()?->delete();
            $intern->delete();
        });

        return redirect()
            ->route('interns.index')
            ->with('success', "Intern joining form for <strong>{$name}</strong> deleted successfully.");
    }

    public function showConvertToEmployeeForm(InternJoiningForm $intern): View
    {
        $intern->loadMissing('convertedEmployee');
        $companyId = $this->currentCompanyId($intern);

        $roles = Role::with(['department', 'roleParentMapping.parentRole'])
            ->where('company_id', $companyId)
            ->orderByRaw('COALESCE(display_name, name)')
            ->get();
        $roles = $this->attachAncestorRoleIds($roles);

        if ($intern->convertedEmployee) {
            return view('pages.hrms.Interns.intern_joining_forms.convert_to_employee', [
                'form' => $intern,
                'generatedEmployeeId' => $intern->convertedEmployee->employee_id,
                'roles' => $roles,
                'departments' => Department::when($companyId, fn ($q) => $q->where('company_id', $companyId))->orderBy('name')->get(),
                'branches' => Branch::where('is_active', true)->when($companyId, fn ($q) => $q->where('company_id', $companyId))->orderBy('name')->get(),
                'tlUsers' => $this->teamLeadUsers($companyId),
            ]);
        }

        return view('pages.hrms.Interns.intern_joining_forms.convert_to_employee', [
            'form' => $intern,
            'generatedEmployeeId' => $this->generateNextEmployeeId($intern->portalUser?->branch_id ?? auth()->user()?->branch_id),
            'roles' => $roles,
            'departments' => Department::when($companyId, fn ($q) => $q->where('company_id', $companyId))->orderBy('name')->get(),
            'branches' => Branch::where('is_active', true)->when($companyId, fn ($q) => $q->where('company_id', $companyId))->orderBy('name')->get(),
            'tlUsers' => $this->teamLeadUsers($companyId),
        ]);
    }

    public function convertToEmployee(ConvertInternToEmployeeRequest $request, InternJoiningForm $intern): RedirectResponse
    {
        $intern->loadMissing(['educationalDetails', 'employmentDetails', 'familyDetails', 'documents', 'convertedEmployee']);

        if ($intern->convertedEmployee) {
            return redirect()
                ->route('interns.show', $intern)
                ->with('error', 'This intern has already been converted to an employee.');
        }

        $validated = $request->validated();

        $employee = DB::transaction(function () use ($intern, $validated) {
            $portalUser = $this->createPortalUser($intern, $validated);

            $employee = new EmployeeOnboarding();
            $employee->fill([
                'employee_id' => $this->generateNextEmployeeId($validated['branch_id'] ?? null),
                'source_intern_joining_form_id' => $intern->id,
                'role_id' => $validated['role_id'],
                'department_id' => $validated['department_id'],
                'portal_user_id' => $portalUser->id,
                'name' => $intern->name,
                'father_name' => $intern->father_name,
                'correspondence_address' => $intern->correspondence_address,
                'permanent_address' => $intern->permanent_address,
                'mobile' => $intern->mobile,
                'email' => $intern->email,
                'date_of_birth' => $intern->date_of_birth,
                'blood_group' => $intern->blood_group,
                'marital_status' => $intern->marital_status,
                'date_of_marriage' => $intern->date_of_marriage,
                'aadhaar_card_no' => $intern->aadhaar_card_no,
                'pan_card_no' => $intern->pan_card_no,
                'emergency_contact_name' => $intern->emergency_contact_name,
                'emergency_relation' => $intern->emergency_contact_relation,
                'emergency_contact_no' => $intern->emergency_contact_no,
                'declaration_date' => $intern->declaration_date,
                'declaration_place' => $intern->declaration_place,
                'status' => EmployeeOnboarding::STATUS_ACTIVE,
                'created_by' => auth()->id(),
                'updated_by' => auth()->id(),
            ]);

            $employee->photograph = $this->cloneStoredFile($intern->photograph, self::EMPLOYEE_FILE_DIRECTORY);

            if ($intern->documents) {
                foreach (InternJoiningForm::DOCUMENT_FIELDS as $field) {
                    if ($field === 'signature_path') {
                        continue;
                    }

                    $employee->{$field} = $this->cloneStoredFile($intern->documents->{$field}, self::EMPLOYEE_FILE_DIRECTORY);
                }

                $employee->signature = $this->cloneStoredFile($intern->documents->signature_path, self::EMPLOYEE_FILE_DIRECTORY);
            }

            $employee->save();

            $educationRows = $intern->educationalDetails->map(fn ($row) => [
                'qualification' => $row->qualification,
                'institution_name' => $row->institution_name,
                'year_of_passing' => $row->year_of_passing,
                'percentage' => $row->percentage,
                'specialization' => $row->specialization,
                'sort_order' => $row->sort_order,
            ])->all();

            if ($educationRows !== []) {
                $employee->educations()->createMany($educationRows);
            }

            $employmentRows = $intern->employmentDetails->map(fn ($row) => [
                'organisation' => $row->organisation,
                'designation' => $row->designation,
                'period_from' => $row->period_from,
                'period_to' => $row->period_to,
                'annual_ctc' => $row->annual_ctc,
                'sort_order' => $row->sort_order,
            ])->all();

            if ($employmentRows !== []) {
                $employee->employments()->createMany($employmentRows);
            }

            $familyRows = $intern->familyDetails->map(fn ($row) => [
                'name' => $row->name,
                'relation' => $row->relation,
                'occupation' => $row->occupation,
                'date_of_birth' => $row->date_of_birth,
                'mobile_no' => $row->mobile_no,
                'sort_order' => $row->sort_order,
            ])->all();

            if ($familyRows !== []) {
                $employee->familyDetails()->createMany($familyRows);
            }

            $this->syncPortalMapping($portalUser, $validated['tl_user_id']);

            $intern->update([
                'internship_status' => InternJoiningForm::STATUS_INACTIVE,
            ]);

            return $employee;
        });

        return redirect()
            ->route('employee-onboarding.show', $employee)
            ->with('success', "Intern <strong>{$intern->name}</strong> was converted to employee <strong>{$employee->employee_id}</strong>.");
    }

    private function extractMainAttributes(array $validated, Request $request, ?InternJoiningForm $form = null): array
    {
        $attributes = Arr::only($validated, [
            'name',
            'father_name',
            'correspondence_address',
            'permanent_address',
            'mobile',
            'email',
            'date_of_birth',
            'internship_start_date',
            'internship_duration_months',
            'internship_end_date',
            'internship_status',
            'blood_group',
            'marital_status',
            'date_of_marriage',
            'aadhaar_card_no',
            'pan_card_no',
            'emergency_contact_name',
            'emergency_contact_relation',
            'emergency_contact_no',
            'declaration_accepted',
            'declaration_date',
            'declaration_place',
        ]);

        if (($attributes['marital_status'] ?? null) !== 'married') {
            $attributes['date_of_marriage'] = null;
        }

        $attributes['internship_end_date'] = $this->calculateInternshipEndDate(
            $validated['internship_start_date'] ?? null,
            $validated['internship_duration_months'] ?? null
        );

        if ($request->hasFile('photograph')) {
            if ($form?->photograph) {
                $this->deleteStoredFile($form->photograph);
            }

            $attributes['photograph'] = $request->file('photograph')->store(self::FILE_DIRECTORY . '/photographs', 'public');
        }

        return $attributes;
    }

    private function calculateInternshipEndDate(?string $startDate, mixed $durationMonths): ?string
    {
        if (! $startDate || ! $durationMonths) {
            return null;
        }

        return Carbon::parse($startDate)
            ->addMonthsNoOverflow((int) $durationMonths)
            ->subDay()
            ->toDateString();
    }

    private function syncEducationalDetails(InternJoiningForm $form, array $rows): void
    {
        $form->educationalDetails()->delete();

        $preparedRows = collect(array_values($rows))
            ->map(fn (array $row, int $index) => [
                'qualification' => trim((string) ($row['qualification'] ?? '')),
                'institution_name' => trim((string) ($row['institution_name'] ?? '')),
                'year_of_passing' => trim((string) ($row['year_of_passing'] ?? '')),
                'percentage' => trim((string) ($row['percentage'] ?? '')),
                'specialization' => trim((string) ($row['specialization'] ?? '')),
                'sort_order' => $index + 1,
            ])
            ->all();

        $form->educationalDetails()->createMany($preparedRows);
    }

    private function syncEmploymentDetails(InternJoiningForm $form, array $rows): void
    {
        $form->employmentDetails()->delete();

        $preparedRows = collect(array_values($rows))
            ->filter(fn ($row) => $this->rowHasData((array) $row, ['organisation', 'designation', 'period_from', 'period_to', 'annual_ctc']))
            ->map(fn (array $row, int $index) => [
                'organisation' => trim((string) ($row['organisation'] ?? '')),
                'designation' => trim((string) ($row['designation'] ?? '')),
                'period_from' => $row['period_from'] ?: null,
                'period_to' => $row['period_to'] ?: null,
                'annual_ctc' => trim((string) ($row['annual_ctc'] ?? '')),
                'sort_order' => $index + 1,
            ])
            ->values()
            ->all();

        if ($preparedRows !== []) {
            $form->employmentDetails()->createMany($preparedRows);
        }
    }

    private function syncFamilyDetails(InternJoiningForm $form, array $rows): void
    {
        $form->familyDetails()->delete();

        $preparedRows = collect(array_values($rows))
            ->filter(fn ($row) => $this->rowHasData((array) $row, ['name', 'relation', 'occupation', 'date_of_birth', 'mobile_no']))
            ->map(fn (array $row, int $index) => [
                'name' => trim((string) ($row['name'] ?? '')),
                'relation' => trim((string) ($row['relation'] ?? '')),
                'occupation' => trim((string) ($row['occupation'] ?? '')),
                'date_of_birth' => $row['date_of_birth'] ?: null,
                'mobile_no' => trim((string) ($row['mobile_no'] ?? '')),
                'sort_order' => $index + 1,
            ])
            ->values()
            ->all();

        if ($preparedRows !== []) {
            $form->familyDetails()->createMany($preparedRows);
        }
    }

    private function syncDocuments(InternJoiningForm $form, Request $request, bool $isUpdate = false): void
    {
        $documents = $form->documents ?: new InternDocument();
        $documents->intern_joining_form_id = $form->id;

        foreach (InternJoiningForm::DOCUMENT_FIELDS as $field) {
            if ($field === 'signature_path') {
                continue;
            }

            if (! $request->hasFile($field)) {
                continue;
            }

            if ($isUpdate && $documents->{$field}) {
                $this->deleteStoredFile($documents->{$field});
            }

            $documents->{$field} = $request->file($field)->store(self::FILE_DIRECTORY . '/documents', 'public');
        }

        if ($request->hasFile('signature_upload')) {
            if ($isUpdate && $documents->signature_path) {
                $this->deleteStoredFile($documents->signature_path);
            }

            $documents->signature_path = $request->file('signature_upload')->store(self::FILE_DIRECTORY . '/signatures', 'public');
        } elseif ($signatureData = $request->input('signature_data')) {
            if ($isUpdate && $documents->signature_path) {
                $this->deleteStoredFile($documents->signature_path);
            }

            $storedPath = $this->storeSignatureData($signatureData);
            if ($storedPath !== '') {
                $documents->signature_path = $storedPath;
            }
        }

        $documents->save();
    }

    private function storeSignatureData(string $signatureData): string
    {
        if (! preg_match('/^data:image\/png;base64,/', $signatureData)) {
            return '';
        }

        $encoded = substr($signatureData, strpos($signatureData, ',') + 1);
        $binary = base64_decode($encoded, true);

        if ($binary === false) {
            return '';
        }

        $path = self::FILE_DIRECTORY . '/signatures/' . Str::uuid() . '.png';
        Storage::disk('public')->put($path, $binary);

        return $path;
    }

    private function rowHasData(array $row, array $keys): bool
    {
        foreach ($keys as $key) {
            $value = $row[$key] ?? null;

            if ($value !== null && $value !== '') {
                return true;
            }
        }

        return false;
    }

    private function deleteStoredFile(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    private function createPortalUser(InternJoiningForm $intern, array $validated): User
    {
        $role = Role::withoutGlobalScopes()->findOrFail($validated['role_id']);
        $email = trim((string) $validated['portal_email']);

        $user = $intern->portalUser ?? User::where('email', $email)->first();

        if (! $user) {
            $user = User::create([
                'name' => $intern->name,
                'email' => $email,
                'password' => Hash::make($validated['portal_password']),
                'company_id' => auth()->user()?->company_id,
                'branch_id' => $validated['branch_id'],
                'is_active' => true,
            ]);
        } else {
            $user->update([
                'name' => $intern->name,
                'email' => $email,
                'password' => Hash::make($validated['portal_password']),
                'branch_id' => $validated['branch_id'],
                'is_active' => true,
            ]);
        }

        $user->syncRoles([$role->name]);

        if (array_key_exists('branches', $validated)) {
            $user->branches()->sync($validated['branches'] ?? []);
        }

        return $user;
    }

    private function syncPortalAccount(?User $user, array $validated, bool $syncActiveStatus = true): User
    {
        $role = Role::withoutGlobalScopes()->findOrFail($validated['role_id']);

        $attributes = [
            'name' => $validated['name'],
            'email' => trim((string) $validated['portal_email']),
            'branch_id' => $validated['branch_id'],
        ];

        if ($syncActiveStatus && array_key_exists('internship_status', $validated)) {
            $attributes['is_active'] = ($validated['internship_status'] === InternJoiningForm::STATUS_ACTIVE);
        }

        if (! $user) {
            $attributes['company_id'] = auth()->user()?->company_id;
            $attributes['is_active'] = array_key_exists('internship_status', $validated)
                ? ($validated['internship_status'] === InternJoiningForm::STATUS_ACTIVE)
                : true;
            $attributes['password'] = Hash::make($validated['portal_password']);

            $user = User::create($attributes);
        } else {
            if (! empty($validated['portal_password'])) {
                $attributes['password'] = Hash::make($validated['portal_password']);
            }

            $user->update($attributes);
        }

        $user->syncRoles([$role->name]);

        return $user;
    }

    private function syncPortalMapping(User $user, mixed $tlUserId): void
    {
        if (empty($tlUserId)) {
            UserMapping::withoutGlobalScopes()->where('user_id', $user->id)->delete();
            return;
        }

        UserMapping::withoutGlobalScopes()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'manager_id' => $tlUserId,
                'company_id' => $user->company_id ?: auth()->user()?->company_id,
            ]
        );
    }

    private function cloneStoredFile(?string $path, string $directory): ?string
    {
        if (! $path || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $targetPath = trim($directory, '/') . '/' . Str::uuid() . ($extension ? '.' . $extension : '');

        Storage::disk('public')->copy($path, $targetPath);

        return $targetPath;
    }

    private function generateNextInternId(): string
    {
        $prefix = InternJoiningForm::INTERN_ID_PREFIX;
        $cleanPrefix = rtrim($prefix, '-') . '-';

        $internIds = InternJoiningForm::withoutGlobalScopes()
            ->pluck('intern_id');

        $lastNumber = 0;

        foreach ($internIds as $internId) {
            if (!$internId) {
                continue;
            }

            if (preg_match('/(\d+)$/', $internId, $matches)) {
                $num = (int) $matches[1];
                if ($num > $lastNumber) {
                    $lastNumber = $num;
                }
            }
        }

        $nextNumber = $lastNumber > 0 ? $lastNumber + 1 : 1001;

        return $cleanPrefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }

    private function generateNextEmployeeId(?int $branchId = null): string
    {
        $branchCode = null;
        if ($branchId) {
            $branchCode = Branch::withoutGlobalScopes()->where('id', $branchId)->value('code');
        }

        $prefix = $branchCode ?: self::EMPLOYEE_ID_PREFIX;
        $prefix = trim((string) $prefix);

        $employeeIds = EmployeeOnboarding::withoutGlobalScopes()
            ->where('employee_id', 'like', $prefix . '%')
            ->pluck('employee_id');

        $lastNumber = 0;
        foreach ($employeeIds as $empId) {
            $numPart = substr($empId, strlen($prefix));
            if (is_numeric($numPart)) {
                $lastNumber = max($lastNumber, (int) $numPart);
            }
        }

        return $prefix . str_pad((string) ($lastNumber + 1), 4, '0', STR_PAD_LEFT);
    }

    private function currentCompanyId(?InternJoiningForm $intern = null): int
    {
        return (int) (
            $intern?->portalUser?->company_id
            ?: ($intern?->portalUser?->branch?->company_id
            ?: (auth()->user()?->company_id
            ?: (\App\Models\Company::first()?->id ?: 1)))
        );
    }

    private function attachAncestorRoleIds(Collection $roles): Collection
    {
        $rolesById = $roles->keyBy('id');

        foreach ($roles as $role) {
            $ancestorIds = [];
            $currentParentId = $role->roleParentMapping?->parent_role_id;
            $visited = [$role->id];

            while ($currentParentId && ! in_array($currentParentId, $visited, true)) {
                $ancestorIds[] = (int) $currentParentId;
                $visited[] = (int) $currentParentId;
                $parentRole = $rolesById->get($currentParentId);
                $currentParentId = $parentRole?->roleParentMapping?->parent_role_id;
            }

            $role->ancestor_role_ids = $ancestorIds;
        }

        return $roles;
    }

    private function teamLeadUsers(?int $companyId = null): Collection
    {
        $companyId = $companyId ?: $this->currentCompanyId();
        $companySuperAdminId = null;

        if ($companyId) {
            $companySuperAdminId = optional(\App\Models\Company::find($companyId))->super_admin_user_id;
        }

        return User::withoutGlobalScopes()
            ->with(['roles.roleMapping', 'branch'])
            ->where('is_active', true)
            ->when($companyId, fn ($query) => $query->where('company_id', $companyId))
            ->orderBy('name')
            ->get()
            ->filter(fn (User $user) => $user->roles->isNotEmpty() || (int) $user->id === (int) $companySuperAdminId || $user->isSuperAdmin() || $user->isCompanyAdmin())
            ->map(function (User $user) use ($companySuperAdminId) {
                $teamLeadRoles = $user->roles->filter(fn (Role $role) => $this->roleLooksLikeTeamLead($role));
                $displayRoles = $teamLeadRoles->isNotEmpty() ? $teamLeadRoles : $user->roles;
                $isSuperAdmin = $user->isSuperAdmin() || (int) $user->id === (int) $companySuperAdminId;
                $isCompanyAdmin = $user->isCompanyAdmin() || $isSuperAdmin || $user->hasRole('company_admin') || Str::contains($user->roles->pluck('name')->implode(','), 'company_admin');
                $isExecutive = $isCompanyAdmin || $isSuperAdmin || $this->isExecutiveUser($user);

                return [
                    'id' => (string) $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'branch_id' => (string) ($user->branch_id ?? ''),
                    'branch_name' => $user->branch?->name,
                    'department_ids' => $displayRoles
                        ->map(fn (Role $role) => (string) ($role->department_id ?? ''))
                        ->unique()
                        ->values()
                        ->all(),
                    'role_ids' => $user->roles
                        ->map(fn (Role $role) => (string) $role->id)
                        ->unique()
                        ->values()
                        ->all(),
                    'role_label' => $displayRoles
                        ->map(fn (Role $role) => $this->roleLabel($role))
                        ->filter()
                        ->unique()
                        ->implode(', ') ?: ($isSuperAdmin ? 'Super Admin' : ($isCompanyAdmin ? 'Company Admin' : 'Team Lead')),
                    'is_super_admin' => $isSuperAdmin,
                    'is_company_admin' => $isCompanyAdmin,
                    'is_executive' => $isExecutive,
                    'is_branch_admin_or_manager' => $this->isBranchAdminOrManager($user),
                ];
            })
            ->values();
    }

    private function isExecutiveUser(User $user): bool
    {
        if ($user->isSuperAdmin() || $user->isCompanyAdmin() || $user->hasRole('company_admin')) {
            return true;
        }

        $executiveKeys = [
            'company_admin',
            'super_admin',
            'admin',
            'chief_business_officer',
            'cheif_business_officer',
            'cbo',
            'chief_operating_officer',
            'cheif_operating_officer',
            'coo',
            'managing_director',
            'director',
            'president',
            'vice_president',
            'vp',
        ];

        return $user->roles->contains(function (Role $role) use ($executiveKeys) {
            $roleKeys = collect([$role->name, $role->display_name])
                ->filter()
                ->flatMap(function (string $roleName) {
                    $normalized = $this->normalizeRoleKey($roleName);

                    return [$normalized, Str::afterLast($normalized, '__')];
                })
                ->unique();

            return $roleKeys->intersect($executiveKeys)->isNotEmpty();
        });
    }

    private function isBranchAdminOrManager(User $user): bool
    {
        if ($user->isSuperAdmin() || $user->isCompanyAdmin() || $user->isBranchAdmin()) {
            return true;
        }

        $adminOrManagerKeys = [
            'branch_admin',
            'branch_manager',
            'manager',
            'admin',
            'company_admin',
            'super_admin',
            'coo',
            'cbo',
            'chief_operating_officer',
            'cheif_operating_officer',
            'chief_business_officer',
        ];

        return $user->roles->contains(function (Role $role) use ($adminOrManagerKeys) {
            $roleKeys = collect([$role->name, $role->display_name])
                ->filter()
                ->flatMap(function (string $roleName) {
                    $normalized = $this->normalizeRoleKey($roleName);

                    return [$normalized, Str::afterLast($normalized, '__')];
                })
                ->unique();

            return $roleKeys->intersect($adminOrManagerKeys)->isNotEmpty();
        });
    }

    private function roleLooksLikeTeamLead(Role $role): bool
    {
        if ($role->relationLoaded('roleMapping') && $role->roleMapping?->access_level === 'team') {
            return true;
        }

        $roleKeys = collect([$role->name, $role->display_name])
            ->filter()
            ->flatMap(function (string $roleName) {
                $normalized = $this->normalizeRoleKey($roleName);

                return [$normalized, Str::afterLast($normalized, '__')];
            })
            ->unique();

        return $roleKeys->intersect(self::TEAM_LEAD_ROLE_KEYS)->isNotEmpty();
    }

    private function normalizeRoleKey(string $value): string
    {
        return Str::of($value)
            ->lower()
            ->replace(['-', ' '], '_')
            ->replaceMatches('/[^a-z0-9_]+/', '')
            ->replaceMatches('/_+/', '_')
            ->trim('_')
            ->value();
    }

    private function roleLabel(Role $role): string
    {
        return $role->display_name ?: Str::of(Str::afterLast($role->name, '__'))->replace('_', ' ')->title()->value();
    }
}
