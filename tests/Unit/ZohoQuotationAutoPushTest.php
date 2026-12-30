<?php

namespace Tests\Unit;

use App\Models\Quotation;
use App\Models\ZohoIntegration;
use App\Services\ZohoBooksService;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Mockery;
use Tests\TestCase;

class ZohoQuotationAutoPushTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('zoho_integrations')) {
            Schema::create('zoho_integrations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable();
                $table->boolean('is_connected')->default(false);
                $table->string('organization_id')->nullable();
                $table->string('region')->nullable();
                $table->string('accounts_url')->nullable();
                $table->string('api_url')->nullable();
                $table->string('redirect_uri')->nullable();
                $table->timestamps();
            });
        }
    }

    public function test_auto_push_returns_not_pushed_when_zoho_is_not_connected(): void
    {
        $quotation = new Quotation();
        $quotation->company_id = 999;
        $quotation->quotation_no = 'QT-009999';

        $service = new ZohoBooksService();
        $result = $service->tryAutoPushQuotation($quotation);

        $this->assertFalse($result['pushed']);
        $this->assertNull($result['error']);
    }

    public function test_auto_push_calls_create_estimate_when_connected(): void
    {
        ZohoIntegration::query()->create([
            'company_id'      => 1,
            'is_connected'    => true,
            'organization_id' => 'org_123',
            'api_url'         => 'https://www.zohoapis.in',
        ]);

        $quotation = new Quotation();
        $quotation->company_id = 1;
        $quotation->quotation_no = 'QT-001980';

        $service = Mockery::mock(ZohoBooksService::class)->makePartial();
        $service->shouldReceive('createEstimateInZoho')
            ->once()
            ->with($quotation, Mockery::type(ZohoIntegration::class))
            ->andReturn(['estimate_id' => 'est_123', 'estimate_number' => 'QT-001980']);

        $result = $service->tryAutoPushQuotation($quotation);

        $this->assertTrue($result['pushed']);
        $this->assertNull($result['error']);
    }

    public function test_auto_push_catches_exceptions_without_blocking_creation(): void
    {
        ZohoIntegration::query()->create([
            'company_id'      => 2,
            'is_connected'    => true,
            'organization_id' => 'org_456',
            'api_url'         => 'https://www.zohoapis.in',
        ]);

        $quotation = new Quotation();
        $quotation->company_id = 2;
        $quotation->quotation_no = 'QT-001981';

        $service = Mockery::mock(ZohoBooksService::class)->makePartial();
        $service->shouldReceive('createEstimateInZoho')
            ->once()
            ->andThrow(new \RuntimeException('Zoho API unavailable'));

        $result = $service->tryAutoPushQuotation($quotation);

        $this->assertFalse($result['pushed']);
        $this->assertSame('Zoho API unavailable', $result['error']);
    }
}
