<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudentManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Sanctum::actingAs(User::where('role', 'admin')->firstOrFail(), ['*']);
    }

    public function test_admin_can_search_and_paginate_student_accounts(): void
    {
        $student = $this->createStudent([
            'name' => 'Maria Searchable',
            'email' => 'maria.searchable@university.edu',
            'course' => 'BSCS',
            'student_id' => 'CC-1001',
        ]);

        $this->getJson('/api/v1/admin/students?search=CC-1001&per_page=1')
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.current_page', 1)
            ->assertJsonPath('data.students.0.id', $student->id)
            ->assertJsonPath('data.students.0.student_number', 'CC-1001')
            ->assertJsonMissingPath('data.students.0.password');
    }

    public function test_admin_can_create_and_update_a_student_account(): void
    {
        $this->postJson('/api/v1/admin/students', [
            'name' => 'Ana Student',
            'email' => 'ana.student@university.edu',
            'password' => 'StudentPass123!',
            'password_confirmation' => 'StudentPass123!',
            'student_number' => 'CC-2001',
            'course' => 'BSIT',
            'year_level' => 2,
        ])->assertCreated()
            ->assertJsonPath('data.student.role', 'student')
            ->assertJsonPath('data.student.student_id', 'CC-2001')
            ->assertJsonPath('data.student.student_number', 'CC-2001')
            ->assertJsonPath('data.student.course', 'BSIT')
            ->assertJsonPath('data.student.year_level', 2)
            ->assertJsonMissingPath('data.student.password');

        $student = User::where('email', 'ana.student@university.edu')->firstOrFail();
        $this->assertDatabaseHas('users', [
            'id' => $student->id,
            'role' => 'student',
            'course' => 'BSIT',
            'year_level' => 2,
            'student_id' => 'CC-2001',
        ]);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('StudentPass123!', $student->password));

        $this->putJson("/api/v1/admin/students/{$student->id}", [
            'name' => 'Ana Updated',
            'email' => 'ana.updated@university.edu',
            'student_number' => 'CC-2002',
            'course' => 'BSCS',
            'year_level' => 3,
        ])->assertOk()
            ->assertJsonPath('data.student.name', 'Ana Updated')
            ->assertJsonPath('data.student.student_number', 'CC-2002')
            ->assertJsonPath('data.student.course', 'BSCS')
            ->assertJsonPath('data.student.year_level', 3);
    }

    public function test_student_creation_validates_required_profile_and_password_fields(): void
    {
        $this->postJson('/api/v1/admin/students', [
            'name' => '',
            'email' => 'not-an-email',
            'password' => 'short',
            'password_confirmation' => 'different',
            'course' => '',
            'year_level' => 6,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors([
                'name',
                'email',
                'password',
                'course',
                'year_level',
            ]);
    }

    public function test_student_accounts_can_be_deleted_but_other_roles_are_not_exposed(): void
    {
        $student = $this->createStudent();
        $faculty = User::where('role', 'faculty')->firstOrFail();

        $this->getJson("/api/v1/admin/students/{$student->id}")
            ->assertOk()
            ->assertJsonPath('data.student.id', $student->id);

        $this->deleteJson("/api/v1/admin/students/{$student->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('users', ['id' => $student->id]);
        $this->getJson("/api/v1/admin/students/{$faculty->id}")->assertNotFound();
        $this->deleteJson('/api/v1/admin/students/999999')->assertNotFound();
    }

    public function test_non_admin_users_cannot_access_student_management(): void
    {
        Sanctum::actingAs(User::where('role', 'student')->firstOrFail(), ['*']);

        $this->getJson('/api/v1/admin/students')->assertForbidden();
        $this->postJson('/api/v1/admin/students', [])->assertForbidden();
    }

    private function createStudent(array $attributes = []): User
    {
        static $sequence = 0;
        $sequence++;

        return User::create(array_merge([
            'name' => "Student {$sequence}",
            'email' => "student{$sequence}@university.edu",
            'password' => 'StudentPass123!',
            'role' => 'student',
        ], $attributes));
    }
}
