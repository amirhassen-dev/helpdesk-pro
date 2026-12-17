<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndRoleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_individual_registration_requires_phone_and_forces_external_requester_role(): void
    {
        // Missing phone fails validation
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Test Customer',
            'email' => 'missingphone@example.com',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'customer_type' => 'individual',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['phone']);

        // Attempting privilege escalation via role/user_type fields is ignored
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Abebe Bikila',
            'email' => 'abebe@example.com',
            'phone' => '+251911223344',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'customer_type' => 'individual',
            'role' => 'admin',
            'user_type' => 'internal',
        ]);

        $response->assertCreated()
            ->assertJsonStructure(['message', 'token', 'token_type', 'user'])
            ->assertJsonPath('user.role', 'requester')
            ->assertJsonPath('user.user_type', 'external')
            ->assertJsonPath('user.phone', '+251911223344')
            ->assertJsonPath('user.is_active', true);

        $this->assertDatabaseHas('users', [
            'email' => 'abebe@example.com',
            'role' => 'requester',
            'user_type' => 'external',
            'customer_organization_id' => null,
        ]);
    }

    public function test_public_company_registration_creates_customer_organization(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Selamawit Tesfaye',
            'email' => 'selam@ethiologistics.com',
            'phone' => '+251911556677',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'customer_type' => 'company',
            'organization_name' => 'Ethio Logistics PLC',
            'organization_email' => 'contact@ethiologistics.com',
            'organization_phone' => '+251115551100',
            'organization_address' => 'Bole Road, Addis Ababa',
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.role', 'requester')
            ->assertJsonPath('user.user_type', 'external')
            ->assertJsonPath('user.customer_organization.organization_name', 'Ethio Logistics PLC');

        $this->assertDatabaseHas('customer_organizations', [
            'organization_name' => 'Ethio Logistics PLC',
            'contact_email' => 'contact@ethiologistics.com',
            'is_active' => true,
        ]);
    }

    public function test_login_me_and_logout_flow_with_sanctum_token(): void
    {
        $user = User::factory()->create([
            'email' => 'requester@example.com',
            'password' => 'secret123',
            'role' => 'requester',
            'user_type' => 'external',
            'is_active' => true,
        ]);

        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'email' => 'requester@example.com',
            'password' => 'secret123',
        ]);

        $loginResponse->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('token_type', 'Bearer');

        $token = $loginResponse->json('token');

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'requester@example.com');

        $this->withToken($token)
            ->postJson('/api/v1/auth/logout')
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }

    public function test_inactive_user_cannot_login_and_existing_tokens_are_blocked(): void
    {
        $inactive = User::factory()->create([
            'email' => 'blocked@example.com',
            'password' => 'secret123',
            'role' => 'requester',
            'user_type' => 'external',
            'is_active' => false,
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'blocked@example.com',
            'password' => 'secret123',
        ])->assertForbidden();

        // Simulate user deactivated after already obtaining a token
        $token = $inactive->createToken('test-token')->plainTextToken;
        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertForbidden();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_role_and_user_type_middleware_restrict_routes_strictly(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'user_type' => 'internal']);
        $agent = User::factory()->create(['role' => 'agent', 'user_type' => 'internal']);
        $requester = User::factory()->create(['role' => 'requester', 'user_type' => 'external']);

        // Guest blocked even without Accept: application/json header
        $this->get('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertJson(['message' => 'Unauthenticated.']);
        $this->getJson('/api/v1/admin/access-check')->assertUnauthorized();

        // Admin access
        $adminToken = $admin->createToken('admin')->plainTextToken;
        $this->withToken($adminToken)->getJson('/api/v1/admin/access-check')->assertOk();
        $this->withToken($adminToken)->getJson('/api/v1/agent/access-check')->assertForbidden();
        $this->withToken($adminToken)->getJson('/api/v1/requester/access-check')->assertForbidden();

        // Agent access
        $this->app['auth']->forgetGuards();
        $agentToken = $agent->createToken('agent')->plainTextToken;
        $this->withToken($agentToken)->getJson('/api/v1/agent/access-check')->assertOk();
        $this->withToken($agentToken)->getJson('/api/v1/admin/access-check')->assertForbidden();
        $this->withToken($agentToken)->getJson('/api/v1/requester/access-check')->assertForbidden();

        // Requester access
        $this->app['auth']->forgetGuards();
        $requesterToken = $requester->createToken('requester')->plainTextToken;
        $this->withToken($requesterToken)->getJson('/api/v1/requester/access-check')->assertOk();
        $this->withToken($requesterToken)->getJson('/api/v1/admin/access-check')->assertForbidden();
        $this->withToken($requesterToken)->getJson('/api/v1/agent/access-check')->assertForbidden();
    }
}
