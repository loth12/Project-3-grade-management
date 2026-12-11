<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(array $attributes = []): User
    {
        return User::create(array_merge([
            'name' => 'Test User',
            'email' => Str::uuid() . '@example.test',
            'password' => 'Password123!',
            'role' => User::ROLE_ADMIN,
            'account_status' => User::STATUS_APPROVED,
            'is_active' => true,
        ], $attributes));
    }

    private function createTeacherProfile(): Teacher
    {
        return Teacher::create([
            'first_name' => 'John',
            'last_name' => 'Teacher',
            'phone_number' => '97000001',
            'email' => Str::uuid() . '@example.test',
            'is_active' => true,
        ]);
    }

    private function createStudentProfile(): Student
    {
        return Student::create([
            'first_name' => 'Jane',
            'last_name' => 'Student',
            'date_of_birth' => '2008-04-12',
            'gender' => 'Female',
            'place_of_birth' => 'Cotonou',
            'address' => '123 School Street',
            'phone_number' => '97000002',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Unauthenticated & Login Enforcement
    |--------------------------------------------------------------------------
    */

    public function test_unauthenticated_requests_cannot_access_protected_routes(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
        $this->getJson('/api/users')->assertUnauthorized();
        $this->getJson('/api/students')->assertUnauthorized();
        $this->getJson('/api/deliberation-results')->assertUnauthorized();
        $this->postJson('/api/logout')->assertUnauthorized();
    }

    public function test_unauthenticated_api_request_without_json_accept_header_returns_json_401(): void
    {
        $response = $this->get('/api/user');

        $response
            ->assertUnauthorized()
            ->assertHeader('content-type', 'application/json')
            ->assertJson(['message' => 'Unauthenticated.']);
    }

    public function test_pending_and_rejected_accounts_cannot_log_in(): void
    {
        $pending = $this->createUser([
            'role' => null,
            'account_status' => User::STATUS_PENDING,
        ]);

        $this->postJson('/api/login', [
            'email' => $pending->email,
            'password' => 'Password123!',
        ])
            ->assertForbidden()
            ->assertJsonPath('account_status', User::STATUS_PENDING);

        $rejected = $this->createUser([
            'role' => null,
            'account_status' => User::STATUS_REJECTED,
        ]);

        $this->postJson('/api/login', [
            'email' => $rejected->email,
            'password' => 'Password123!',
        ])
            ->assertForbidden()
            ->assertJsonPath('account_status', User::STATUS_REJECTED);
    }

    public function test_inactive_approved_account_cannot_log_in(): void
    {
        $inactive = $this->createUser([
            'role' => User::ROLE_TEACHER,
            'account_status' => User::STATUS_APPROVED,
            'is_active' => false,
        ]);

        $this->postJson('/api/login', [
            'email' => $inactive->email,
            'password' => 'Password123!',
        ])
            ->assertForbidden()
            ->assertJsonPath('message', 'Your account has been deactivated.');
    }

    /*
    |--------------------------------------------------------------------------
    | Protected Route Middleware Enforcement
    |--------------------------------------------------------------------------
    */

    public function test_pending_account_is_blocked_from_protected_routes_by_middleware(): void
    {
        $pending = $this->createUser([
            'role' => null,
            'account_status' => User::STATUS_PENDING,
        ]);

        Sanctum::actingAs($pending);

        $this->getJson('/api/user')
            ->assertForbidden()
            ->assertJsonPath('account_status', User::STATUS_PENDING);

        $this->getJson("/api/users/{$pending->id}")
            ->assertForbidden();

        $this->getJson('/api/deliberation-results')
            ->assertForbidden();
    }

    public function test_rejected_account_is_blocked_from_protected_routes_by_middleware(): void
    {
        $rejected = $this->createUser([
            'role' => null,
            'account_status' => User::STATUS_REJECTED,
        ]);

        Sanctum::actingAs($rejected);

        $this->getJson('/api/user')
            ->assertForbidden()
            ->assertJsonPath('account_status', User::STATUS_REJECTED);

        $this->getJson("/api/users/{$rejected->id}")
            ->assertForbidden();
    }

    public function test_deactivated_account_is_blocked_from_protected_routes_by_middleware(): void
    {
        $inactiveAdmin = $this->createUser([
            'role' => User::ROLE_ADMIN,
            'account_status' => User::STATUS_APPROVED,
            'is_active' => false,
        ]);

        Sanctum::actingAs($inactiveAdmin);

        $this->getJson('/api/user')
            ->assertForbidden()
            ->assertJsonPath('message', 'Your account has been deactivated.');

        $this->getJson('/api/users')
            ->assertForbidden();

        $this->getJson('/api/students')
            ->assertForbidden();

        $inactiveTeacher = $this->createUser([
            'role' => User::ROLE_TEACHER,
            'account_status' => User::STATUS_APPROVED,
            'is_active' => false,
        ]);

        Sanctum::actingAs($inactiveTeacher);

        $this->getJson('/api/deliberation-results')
            ->assertForbidden();
    }

    public function test_non_admin_is_forbidden_before_validation_on_admin_create_requests(): void
    {
        Sanctum::actingAs($this->createUser(['role' => User::ROLE_TEACHER]));

        foreach ([
            '/api/academic-periods',
            '/api/academic-years',
            '/api/assessments',
            '/api/assessment-types',
            '/api/class-subjects',
            '/api/deliberations',
            '/api/education-levels',
            '/api/education-programs',
            '/api/enrollments',
            '/api/grades',
            '/api/grade-validations',
            '/api/grading-scales',
            '/api/guardians',
            '/api/report-cards',
            '/api/school-classes',
            '/api/specializations',
            '/api/student-guardians',
            '/api/students',
            '/api/subjects',
            '/api/teacher-assignments',
            '/api/teachers',
        ] as $uri) {
            $this->postJson($uri, [])
                ->assertForbidden();
        }
    }

    public function test_non_admin_is_forbidden_before_validation_on_admin_update_requests(): void
    {
        $student = $this->createStudentProfile();
        Sanctum::actingAs($this->createUser(['role' => User::ROLE_TEACHER]));

        $this->patchJson("/api/students/{$student->id}", [])
            ->assertForbidden();
    }

    public function test_logout_remains_accessible_under_sanctum_even_when_account_is_deactivated(): void
    {
        $user = $this->createUser([
            'role' => User::ROLE_STUDENT,
            'account_status' => User::STATUS_APPROVED,
            'is_active' => false,
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Logout successful.');
    }

    /*
    |--------------------------------------------------------------------------
    | Sanctum Bearer Token Lifecycle & Revocation
    |--------------------------------------------------------------------------
    */

    public function test_existing_bearer_token_is_revoked_when_account_is_deactivated(): void
    {
        $admin = $this->createUser(['role' => User::ROLE_ADMIN]);
        $teacher = $this->createUser(['role' => User::ROLE_TEACHER]);

        $loginResponse = $this->postJson('/api/login', [
            'email' => $teacher->email,
            'password' => 'Password123!',
        ])->assertOk();

        $token = $loginResponse->json('token');

        $this->withToken($token)
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('user.id', $teacher->id);

        app('auth')->forgetGuards();

        Sanctum::actingAs($admin);

        $this->patchJson("/api/users/{$teacher->id}", [
            'is_active' => false,
        ])
            ->assertOk()
            ->assertJsonPath('user.is_active', false);

        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_type' => User::class,
            'tokenable_id' => $teacher->id,
        ]);

        app('auth')->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/user')
            ->assertUnauthorized();

        $this->withToken($token)
            ->getJson('/api/deliberation-results')
            ->assertUnauthorized();
    }

    public function test_existing_bearer_token_is_revoked_when_account_role_changes(): void
    {
        $admin = $this->createUser(['role' => User::ROLE_ADMIN]);
        $teacherProfile = $this->createTeacherProfile();
        $studentProfile = $this->createStudentProfile();

        $user = $this->createUser(['role' => User::ROLE_TEACHER]);
        $teacherProfile->user_id = $user->id;
        $teacherProfile->save();

        $token = $user->createToken('sgms-web')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/deliberation-results')
            ->assertOk();

        app('auth')->forgetGuards();

        Sanctum::actingAs($admin);

        $this->patchJson("/api/users/{$user->id}", [
            'account_status' => User::STATUS_APPROVED,
            'role' => User::ROLE_STUDENT,
            'profile_id' => $studentProfile->id,
        ])
            ->assertOk()
            ->assertJsonPath('user.role', User::ROLE_STUDENT);

        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_type' => User::class,
            'tokenable_id' => $user->id,
        ]);

        app('auth')->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/user')
            ->assertUnauthorized();
    }

    public function test_existing_bearer_token_is_revoked_when_account_is_unapproved(): void
    {
        $admin = $this->createUser(['role' => User::ROLE_ADMIN]);
        $pendingUser = $this->createUser([
            'role' => null,
            'account_status' => User::STATUS_PENDING,
        ]);

        $token = $pendingUser->createToken('sgms-web')->plainTextToken;

        app(UserService::class)->update(
            $pendingUser,
            ['account_status' => User::STATUS_REJECTED],
            $admin
        );

        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_type' => User::class,
            'tokenable_id' => $pendingUser->id,
        ]);

        $this->withToken($token)
            ->getJson('/api/user')
            ->assertUnauthorized();
    }

    public function test_non_admin_own_profile_update_preserves_token_and_cannot_escalate_privileges(): void
    {
        $studentUser = $this->createUser(['role' => User::ROLE_STUDENT]);
        $otherUser = $this->createUser(['role' => User::ROLE_TEACHER]);

        $token = $studentUser->createToken('sgms-web')->plainTextToken;

        $this->withToken($token)
            ->patchJson("/api/users/{$studentUser->id}", [
                'name' => 'Updated Name',
            ])
            ->assertOk()
            ->assertJsonPath('user.name', 'Updated Name');

        app('auth')->forgetGuards();

        // Token remains valid after a normal profile update.
        $this->withToken($token)
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('user.name', 'Updated Name');

        // Cannot modify another user or escalate own role/status/active flags.
        $this->withToken($token)
            ->getJson("/api/users/{$otherUser->id}")
            ->assertForbidden();

        $this->withToken($token)
            ->patchJson("/api/users/{$studentUser->id}", [
                'role' => User::ROLE_ADMIN,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['role']);
    }

    public function test_admin_permissions_and_approval_workflow_remain_intact(): void
    {
        $admin = $this->createUser(['role' => User::ROLE_ADMIN]);
        $teacherProfile = $this->createTeacherProfile();

        $registerResponse = $this->postJson('/api/register', [
            'name' => 'New Teacher',
            'email' => 'new.teacher@example.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertCreated();

        $newUserId = $registerResponse->json('user.id');

        Sanctum::actingAs($admin);

        $this->getJson('/api/users')
            ->assertOk();

        $this->patchJson("/api/users/{$newUserId}", [
            'account_status' => User::STATUS_APPROVED,
            'role' => User::ROLE_TEACHER,
            'profile_id' => $teacherProfile->id,
        ])
            ->assertOk()
            ->assertJsonPath('user.role', User::ROLE_TEACHER)
            ->assertJsonPath('user.account_status', User::STATUS_APPROVED);

        app('auth')->forgetGuards();

        $this->postJson('/api/login', [
            'email' => 'new.teacher@example.test',
            'password' => 'Password123!',
        ])
            ->assertOk()
            ->assertJsonPath('user.role', User::ROLE_TEACHER);
    }

    public function test_admin_can_relink_an_already_approved_student_account_to_the_correct_profile(): void
    {
        $admin = $this->createUser();
        $previousProfile = $this->createStudentProfile();
        $correctProfile = $this->createStudentProfile();
        $studentUser = $this->createUser([
            'role' => User::ROLE_STUDENT,
            'account_status' => User::STATUS_APPROVED,
        ]);
        $previousProfile->user_id = $studentUser->id;
        $previousProfile->save();

        Sanctum::actingAs($admin);

        $this->getJson('/api/users')->assertOk()
            ->assertJsonFragment(['id' => $studentUser->id, 'profile_id' => $previousProfile->id]);

        $this->patchJson("/api/users/{$studentUser->id}", [
            'account_status' => User::STATUS_APPROVED,
            'role' => User::ROLE_STUDENT,
            'profile_id' => $correctProfile->id,
        ])->assertOk()
            ->assertJsonPath('user.profile_id', $correctProfile->id);

        $this->assertDatabaseHas('students', ['id' => $previousProfile->id, 'user_id' => null]);
        $this->assertDatabaseHas('students', ['id' => $correctProfile->id, 'user_id' => $studentUser->id]);

        Sanctum::actingAs($studentUser);
        $this->getJson('/api/student/profile')->assertOk()
            ->assertJsonPath('data.id', $correctProfile->id)
            ->assertJsonPath('data.first_name', $correctProfile->first_name)
            ->assertJsonPath('data.last_name', $correctProfile->last_name);
    }
}
