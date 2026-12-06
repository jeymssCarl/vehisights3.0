<?php

namespace Tests\Feature;

use App\Models\AdminAccessRequest;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RoleAccessWorkflowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'role_testing',
            'database.connections.role_testing' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);

        DB::purge('role_testing');
        DB::reconnect('role_testing');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('name')->nullable();
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('google_verified_at')->nullable();
            $table->string('password')->nullable();
            $table->string('department')->nullable();
            $table->string('role')->default('viewer');
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('admin_access_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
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
    }

    public function test_viewer_can_request_admin_access_but_cannot_mutate_records(): void
    {
        $viewer = User::create([
            'name' => 'Read Only User',
            'email' => 'viewer@example.test',
            'role' => 'viewer',
            'is_active' => true,
        ]);

        $this->actingAs($viewer)
            ->getJson('/access/status')
            ->assertOk()
            ->assertJson([
                'role' => 'viewer',
                'can_manage' => false,
                'request_status' => null,
            ]);

        $this->actingAs($viewer)
            ->postJson('/access/admin-request')
            ->assertOk()
            ->assertJson(['request_status' => 'pending']);

        $this->assertDatabaseHas('admin_access_requests', [
            'user_id' => $viewer->id,
            'status' => 'pending',
        ], 'role_testing');

        $this->actingAs($viewer)
            ->postJson('/manual-count/store', [])
            ->assertForbidden()
            ->assertJsonPath('success', false);

        $this->actingAs($viewer)
            ->get('/admin')
            ->assertRedirect(route('dashboard'));
    }

    public function test_regular_registration_creates_an_active_viewer(): void
    {
        $this->post('/register', [
            'first_name' => 'New',
            'last_name' => 'Viewer',
            'email' => 'new.viewer@example.test',
            'department' => 'City Planning',
            'password' => 'secure-pass-123',
            'password_confirmation' => 'secure-pass-123',
            'terms' => '1',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseHas('users', [
            'email' => 'new.viewer@example.test',
            'role' => 'viewer',
            'is_active' => true,
        ], 'role_testing');
    }

    public function test_admin_can_approve_a_request_and_promote_the_viewer(): void
    {
        $admin = User::create([
            'name' => 'System Admin',
            'email' => 'admin@example.test',
            'role' => 'admin',
            'is_active' => true,
        ]);
        $viewer = User::create([
            'name' => 'Requested User',
            'email' => 'requester@example.test',
            'role' => 'viewer',
            'is_active' => true,
        ]);
        $accessRequest = AdminAccessRequest::create([
            'user_id' => $viewer->id,
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.access-requests.approve', $accessRequest))
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $viewer->id,
            'role' => 'admin',
            'is_active' => true,
        ], 'role_testing');
        $this->assertDatabaseHas('admin_access_requests', [
            'id' => $accessRequest->id,
            'status' => 'approved',
            'reviewed_by' => $admin->id,
        ], 'role_testing');
    }
}
