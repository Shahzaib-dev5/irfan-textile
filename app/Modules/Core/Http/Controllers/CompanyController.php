<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanySetting;
use App\Modules\Core\Http\Requests\UpdateCompanyRequest;
use App\Modules\Core\Services\CompanyBranding;
use App\Modules\Core\Services\CompanySettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function edit(): View
    {
        $this->authorize('viewAny', Company::class);

        return view('module.core::company.edit', [
            'company' => Company::query()->find(1),
            'invoiceContacts' => CompanySetting::query()->where('setting_key', 'company.invoice_contacts')->first()?->value_json['contacts'] ?? [],
        ]);
    }

    public function update(UpdateCompanyRequest $request, CompanySettingsService $service): RedirectResponse
    {
        $this->authorize('update', Company::query()->find(1) ?? new Company(['id' => 1]));
        $service->update($request->validated(), $request->user(), $request->file('logo'));

        return back()->with('status', 'Company settings saved.');
    }

    public function logo(Request $request, CompanyBranding $branding): Response
    {
        $image = $branding->uploadedImage() ?? [
            'bytes' => file_get_contents(public_path(CompanyBranding::ICON)),
            'mime' => 'image/png',
        ];
        $response = response($image['bytes'], 200, [
            'Content-Type' => $image['mime'],
            'Cache-Control' => 'private, no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $response->setEtag(hash('sha256', $image['bytes']));
        $response->isNotModified($request);

        return $response;
    }
}
