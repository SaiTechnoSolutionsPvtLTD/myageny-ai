<?php

namespace Tests\Feature;

use App\Models\DeviceToken;
use App\Models\PushSubscription;
use App\Models\User;
use App\Notifications\AppNotification;
use App\Notifications\HrmsApprovalFlowNotification;
use App\Services\Push\FcmPushService;
use App\Services\Push\WebPushService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class PushNotificationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::disableForeignKeyConstraints();

        foreach (['notifications', 'device_tokens', 'push_subscriptions', 'users', 'companies'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('company_name')->nullable();
            $table->string('company_status')->default('active');
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable();
            $table->foreignId('branch_id')->nullable();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('user_status')->default('active');
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('push_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('endpoint');
            $table->char('endpoint_hash', 64)->unique();
            $table->string('public_key')->nullable();
            $table->string('auth_token')->nullable();
            $table->string('content_encoding', 32)->default('aesgcm');
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });

        Schema::create('device_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('token');
            $table->char('token_hash', 64)->unique();
            $table->string('platform', 20)->default('android');
            $table->string('device_id', 191)->nullable();
            $table->string('device_name', 191)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });

        Schema::enableForeignKeyConstraints();
    }

    private function makeUser(string $email = 'push@example.com'): User
    {
        return User::create([
            'name' => 'Push Tester',
            'email' => $email,
            'password' => bcrypt('password'),
            'is_active' => true,
            'user_status' => 'active',
        ]);
    }

    public function test_mobile_api_registers_and_removes_device_token(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/mobile/device-tokens', [
                'token' => 'fcm-token-abc-123',
                'platform' => 'android',
                'device_id' => 'pixel-8',
                'device_name' => 'Pixel 8',
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.platform', 'android')
            ->assertJsonPath('data.is_active', true);

        $this->assertDatabaseHas('device_tokens', [
            'user_id' => $user->id,
            'device_id' => 'pixel-8',
            'is_active' => 1,
        ]);

        // Rotating token for the same device deactivates the previous token
        $this->actingAs($user, 'sanctum')
            ->postJson('/api/mobile/device-tokens', [
                'token' => 'fcm-token-xyz-999',
                'platform' => 'android',
                'device_id' => 'pixel-8',
            ])
            ->assertOk();

        $this->assertDatabaseHas('device_tokens', [
            'token_hash' => hash('sha256', 'fcm-token-abc-123'),
            'is_active' => 0,
        ]);
        $this->assertDatabaseHas('device_tokens', [
            'token_hash' => hash('sha256', 'fcm-token-xyz-999'),
            'is_active' => 1,
        ]);

        $this->actingAs($user, 'sanctum')
            ->deleteJson('/api/mobile/device-tokens', [
                'token' => 'fcm-token-xyz-999',
            ])
            ->assertOk()
            ->assertJsonPath('data.removed_count', 1);

        $this->assertDatabaseMissing('device_tokens', [
            'token_hash' => hash('sha256', 'fcm-token-xyz-999'),
        ]);
    }

    public function test_web_push_subscribe_and_unsubscribe_endpoints(): void
    {
        $user = $this->makeUser('webpush@example.com');
        config(['services.webpush.public_key' => 'test-vapid-public-key']);

        $this->actingAs($user)
            ->getJson('/push/vapid-public-key')
            ->assertOk()
            ->assertJson(['publicKey' => 'test-vapid-public-key']);

        $endpoint = 'https://fcm.googleapis.com/fcm/send/sample-endpoint-123';

        $this->actingAs($user)
            ->postJson('/push/subscribe', [
                'endpoint' => $endpoint,
                'keys' => [
                    'p256dh' => 'BExamplePublicKey123',
                    'auth' => 'AuthSecret123',
                ],
                'contentEncoding' => 'aes128gcm',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('push_subscriptions', [
            'user_id' => $user->id,
            'endpoint_hash' => hash('sha256', $endpoint),
            'content_encoding' => 'aes128gcm',
        ]);

        $this->actingAs($user)
            ->postJson('/push/unsubscribe', [
                'endpoint' => $endpoint,
            ])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'removed' => true,
            ]);

        $this->assertDatabaseCount('push_subscriptions', 0);
    }

    public function test_app_and_hrms_notifications_dispatch_through_push_channel(): void
    {
        $user = $this->makeUser('channel@example.com');

        $fcmMock = Mockery::mock(FcmPushService::class);
        $fcmMock->shouldReceive('sendToUser')
            ->twice()
            ->withArgs(function (User $notifiable, array $payload) use ($user) {
                return $notifiable->id === $user->id
                    && ! empty($payload['title'])
                    && ! empty($payload['body']);
            })
            ->andReturn(1);

        $webPushMock = Mockery::mock(WebPushService::class);
        $webPushMock->shouldReceive('sendToUser')
            ->twice()
            ->withArgs(function (User $notifiable, array $payload) use ($user) {
                return $notifiable->id === $user->id
                    && ! empty($payload['title'])
                    && ! empty($payload['body']);
            })
            ->andReturn(1);

        $this->app->instance(FcmPushService::class, $fcmMock);
        $this->app->instance(WebPushService::class, $webPushMock);

        $user->notify(new AppNotification([
            'module' => 'crm',
            'notification_type' => 'lead_assigned',
            'title' => 'New Lead Assigned',
            'message' => 'Lead Acme Corp was assigned to you.',
            'action_url' => 'https://app.myagenci.ai/leads/42',
            'priority' => 'high',
        ]));

        $user->notify(new HrmsApprovalFlowNotification([
            'title' => 'Leave Request Pending',
            'message' => 'Alex requested 2 days of leave.',
            'request_type' => 'leave',
            'event_type' => 'leave_pending',
            'request_id' => 99,
            'action_url' => 'https://app.myagenci.ai/hrms/leaves/99',
        ]));

        $this->assertDatabaseCount('notifications', 2);
    }

    public function test_fcm_push_service_sends_http_v1_and_deactivates_unregistered_token(): void
    {
        $user = $this->makeUser('fcm@example.com');
        $activeToken = DeviceToken::create([
            'user_id' => $user->id,
            'token' => 'valid-fcm-token',
            'token_hash' => hash('sha256', 'valid-fcm-token'),
            'platform' => 'android',
            'is_active' => true,
        ]);
        $staleToken = DeviceToken::create([
            'user_id' => $user->id,
            'token' => 'stale-fcm-token',
            'token_hash' => hash('sha256', 'stale-fcm-token'),
            'platform' => 'ios',
            'is_active' => true,
        ]);

        // Generate an RSA private key for the temporary service account JSON
        $opensslConf = PHP_OS_FAMILY === 'Windows' && file_exists('D:\\Development_8.2\\php\\extras\\ssl\\openssl.cnf')
            ? ['config' => 'D:\\Development_8.2\\php\\extras\\ssl\\openssl.cnf']
            : [];
        $keyResource = openssl_pkey_new(array_merge([
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
            'private_key_bits' => 2048,
        ], $opensslConf));
        openssl_pkey_export($keyResource, $privateKeyPem, null, $opensslConf);

        $credFile = storage_path('app/test-firebase-sa.json');
        if (! is_dir(dirname($credFile))) {
            mkdir(dirname($credFile), 0755, true);
        }
        file_put_contents($credFile, json_encode([
            'project_id' => 'myagenci-20aa8',
            'client_email' => 'firebase-adminsdk@myagenci-20aa8.iam.gserviceaccount.com',
            'private_key' => $privateKeyPem,
        ]));

        config([
            'services.fcm.enabled' => true,
            'services.fcm.project_id' => 'myagenci-20aa8',
            'services.fcm.credentials' => $credFile,
        ]);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'ya29.mock-access-token',
                'expires_in' => 3600,
            ], 200),
            'https://fcm.googleapis.com/v1/projects/myagenci-20aa8/messages:send' => Http::sequence()
                ->push(['name' => 'projects/myagenci-20aa8/messages/1'], 200)
                ->push(['error' => ['status' => 'UNREGISTERED', 'message' => 'Requested entity was not found.']], 404),
        ]);

        try {
            $sent = app(FcmPushService::class)->sendToUser($user, [
                'title' => 'Test Title',
                'body' => 'Test Body',
                'module' => 'crm',
                'request_id' => 77,
            ]);

            $this->assertSame(1, $sent);
            $this->assertTrue($activeToken->fresh()->is_active);
            $this->assertFalse($staleToken->fresh()->is_active);
        } finally {
            @unlink($credFile);
        }
    }
}
