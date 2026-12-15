<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $modules = $this->input('enabled_modules');
        if ($modules === null && ! $this->has('modules_submitted')) {
            $modules = \App\Models\Company::defaultModules();
        } elseif (! is_array($modules)) {
            $modules = $modules ? (array) $modules : [];
        }

        $this->merge([
            'enabled_modules'        => $modules,
            'show_price_request'     => $this->boolean('show_price_request'),
            'show_production_update' => $this->boolean('show_production_update'),
            'show_approval_history'  => $this->boolean('show_approval_history'),
            'show_cst_updates'       => $this->boolean('show_cst_updates'),
        ]);
    }

    public function rules(): array
    {
        return [
            'company_name'           => ['required', 'string', 'max:150'],
            'email'                  => ['required', 'email', 'max:150', 'unique:companies,email'],
            'mobile_number'          => ['required', 'string', 'max:20'],
            'address'                => ['required', 'string', 'max:1000'],
            'number_of_accounts'     => ['required', 'integer', 'min:1'],
            'plan_type'              => ['required', Rule::in(['trial', 'production'])],
            'expiry_date'            => ['required_if:plan_type,production', 'nullable', 'date'],
            'company_status'         => ['required', Rule::in(['active', 'inactive'])],
            'facebook_client_id'     => ['required', 'string', 'max:255'],
            'facebook_client_secret' => ['required', 'string', 'max:255'],
            'show_price_request'     => ['nullable', 'boolean'],
            'show_production_update' => ['nullable', 'boolean'],
            'show_approval_history'  => ['nullable', 'boolean'],
            'show_cst_updates'       => ['nullable', 'boolean'],
            'enabled_modules'        => ['nullable', 'array'],
            'enabled_modules.*'      => ['string', Rule::in(\App\Models\Company::defaultModules())],
            'super_admin_name'       => ['required', 'string', 'max:100'],
            'super_admin_email'      => ['required', 'email', 'max:150', 'unique:users,email'],
            'super_admin_password'   => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }
}
