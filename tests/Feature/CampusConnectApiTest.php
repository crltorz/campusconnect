<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\Announcement;
use App\Models\Event;
use App\Models\Notification;
use App\Models\Schedule;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

class CampusConnectApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Sanctum::actingAs(User::where('role', 'student')->firstOrFail(), ['*']);
    }

    public function test_health_check_returns_api_metadata(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('version', '1.0.0');
    }

    public function test_registration_rejects_an_existing_email_with_a_clear_message(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Another Student',
            'email' => 'student@university.edu',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertUnprocessable()
            ->assertJsonPath('message', 'There is an existing account already.');

        $this->assertDatabaseCount('users', 3);
    }

    public function test_registration_creates_a_student_account_and_returns_a_token(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'New Student',
            'email' => 'new.student@university.edu',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'student_id' => '2025-00001',
        ])->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.role', 'student')
            ->assertJsonPath('data.user.student_id', '2025-00001')
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonMissingPath('data.user.password')
            ->assertJsonStructure(['data' => ['token']]);

        $this->assertDatabaseHas('users', ['email' => 'new.student@university.edu']);
    }

    public function test_seeded_admin_can_log_in(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@university.edu',
            'password' => 'admin@2025',
        ])->assertOk()
            ->assertJsonPath('data.user.role', 'admin')
            ->assertJsonStructure(['data' => ['token']]);
    }

    public function test_admin_can_create_a_faculty_account_with_the_requested_role(): void
    {
        Sanctum::actingAs(User::where('role', 'admin')->firstOrFail(), ['*']);

        $this->postJson('/api/v1/admin/users', [
            'name' => 'New Faculty',
            'email' => 'new.faculty@university.edu',
            'password' => 'FacultyPass123!',
            'password_confirmation' => 'FacultyPass123!',
            'role' => 'faculty',
        ])->assertCreated()
            ->assertJsonPath('data.user.role', 'faculty')
            ->assertJsonMissingPath('data.user.password');

        $this->assertDatabaseHas('users', [
            'email' => 'new.faculty@university.edu',
            'role' => 'faculty',
        ]);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check(
            'FacultyPass123!',
            User::where('email', 'new.faculty@university.edu')->value('password')
        ));
    }

    public function test_admin_can_create_another_admin_account(): void
    {
        Sanctum::actingAs(User::where('role', 'admin')->firstOrFail(), ['*']);

        $this->postJson('/api/v1/admin/users', [
            'name' => 'Second Admin',
            'email' => 'second.admin@university.edu',
            'password' => 'SecondAdmin123!',
            'password_confirmation' => 'SecondAdmin123!',
            'role' => 'admin',
        ])->assertCreated()
            ->assertJsonPath('data.user.role', 'admin');

        $this->assertDatabaseHas('users', [
            'email' => 'second.admin@university.edu',
            'role' => 'admin',
        ]);
    }

    public function test_students_cannot_create_accounts_with_elevated_roles(): void
    {
        $this->postJson('/api/v1/admin/users', [
            'name' => 'Unauthorized Faculty',
            'email' => 'unauthorized.faculty@university.edu',
            'password' => 'FacultyPass123!',
            'password_confirmation' => 'FacultyPass123!',
            'role' => 'faculty',
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', [
            'email' => 'unauthorized.faculty@university.edu',
        ]);
    }

    public function test_login_revokes_previous_tokens_and_returns_a_scoped_token(): void
    {
        $student = User::where('role', 'student')->firstOrFail();
        $oldToken = $student->createToken('old-device', $student->tokenAbilities())->plainTextToken;

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $student->email,
            'password' => 'password123',
        ])->assertOk()
            ->assertJsonPath('data.token_type', 'Bearer');

        $newToken = $response->json('data.token');
        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->app['auth']->forgetGuards();
        $this->withToken($oldToken)->getJson('/api/v1/auth/me')->assertUnauthorized();

        $this->app['auth']->forgetGuards();
        $this->withToken($newToken)->getJson('/api/v1/auth/me')->assertOk();
    }

    public function test_authenticated_user_can_retrieve_and_update_profile(): void
    {
        $this->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.role', 'student')
            ->assertJsonMissingPath('data.password');

        $this->putJson('/api/v1/auth/profile', [
            'name' => 'Updated Student',
            'student_id' => '2025-00002',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Updated Student')
            ->assertJsonPath('data.student_id', '2025-00002');
    }

    public function test_logout_revokes_only_the_current_bearer_token(): void
    {
        $student = User::where('role', 'student')->firstOrFail();
        $token = $student->createToken('mobile', $student->tokenAbilities())->plainTextToken;
        $student->createToken('tablet', $student->tokenAbilities());

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_logout_all_revokes_every_token_and_reports_the_count(): void
    {
        $student = User::where('role', 'student')->firstOrFail();
        $student->createToken('mobile', $student->tokenAbilities());
        $student->createToken('tablet', $student->tokenAbilities());

        $this->postJson('/api/v1/auth/logout-all')
            ->assertOk()
            ->assertJsonPath('message', 'Logged out from 2 device(s) successfully.');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_announcements_can_be_listed(): void
    {
        $this->getJson('/api/v1/announcements')
            ->assertOk()
            ->assertJsonCount(5, 'data');
    }

    public function test_missing_announcement_returns_not_found(): void
    {
        $this->getJson('/api/v1/announcements/99')
            ->assertNotFound()
            ->assertJsonPath('success', false);
    }

    public function test_announcement_creation_validates_input(): void
    {
        Sanctum::actingAs(User::where('role', 'admin')->firstOrFail(), ['*']);

        $this->postJson('/api/v1/announcements', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'body', 'category']);
    }

    public function test_students_cannot_create_announcements(): void
    {
        $this->postJson('/api/v1/announcements', [
            'title' => 'Student Announcement',
            'body' => 'This should be blocked.',
            'category' => 'Academic',
        ])->assertForbidden()
            ->assertJsonPath('success', false);
    }

    public function test_students_cannot_update_student_names(): void
    {
        $student = User::where('role', 'student')->firstOrFail();

        $this->patchJson("/api/v1/admin/students/{$student->id}", [
            'name' => 'Unauthorized Name Change',
        ])->assertForbidden();
    }

    public function test_announcements_are_persisted(): void
    {
        Sanctum::actingAs(User::where('role', 'admin')->firstOrFail(), ['*']);

        $this->postJson('/api/v1/announcements', [
            'title' => 'Library Hours Extended',
            'body' => 'The library will remain open until 10 PM during finals week.',
            'category' => 'Academic',
        ])->assertCreated();

        $this->getJson('/api/v1/announcements?category=Academic')
            ->assertOk()
            ->assertJsonFragment(['title' => 'Library Hours Extended']);
    }

    public function test_announcements_support_filters_and_optional_fields(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        Sanctum::actingAs($admin, ['*']);

        $response = $this->postJson('/api/v1/announcements', [
            'title' => 'Pinned Academic Update',
            'body' => 'A pinned announcement for students.',
            'category' => 'Academic',
            'priority' => 'high',
            'is_pinned' => true,
            'expires_at' => now()->addDays(3)->toDateTimeString(),
            'user_id' => User::where('role', 'student')->value('id'),
        ])->assertCreated()
            ->assertJsonPath('data.priority', 'high')
            ->assertJsonPath('data.is_pinned', true)
            ->assertJsonPath('data.user.id', $admin->id);

        $announcementId = $response->json('data.id');

        $this->getJson('/api/v1/announcements?category=Academic&pinned=true')
            ->assertOk()
            ->assertJsonFragment(['id' => $announcementId]);

        $this->putJson("/api/v1/announcements/{$announcementId}", [
            'title' => 'Updated Pinned Academic Update',
        ])->assertOk()
            ->assertJsonPath('data.title', 'Updated Pinned Academic Update');

        $this->deleteJson("/api/v1/announcements/{$announcementId}")->assertOk();
        $this->getJson("/api/v1/announcements/{$announcementId}")->assertNotFound();
    }

    public function test_events_accept_module_12_fields_and_enforce_rsvp_checks(): void
    {
        $faculty = User::where('role', 'faculty')->firstOrFail();
        Sanctum::actingAs($faculty, ['*']);

        $eventResponse = $this->postJson('/api/v1/events', [
            'title' => 'Module 12 Capacity Test',
            'description' => 'A test event using the mobile API contract.',
            'location' => 'Innovation Hall',
            'date' => now()->addDays(10)->toDateString(),
            'time_start' => '09:00:00',
            'time_end' => '11:00:00',
            'category' => 'Academic',
            'capacity' => 1,
            'is_free' => false,
            'contact_email' => 'events@university.edu',
            'registration_deadline' => now()->addDays(5)->toDateString(),
        ])->assertCreated()
            ->assertJsonPath('data.category', 'Academic')
            ->assertJsonPath('data.status', 'upcoming')
            ->assertJsonPath('data.is_free', false)
            ->assertJsonPath('data.seats_available', 1)
            ->assertJsonPath('data.is_full', false);

        $eventId = $eventResponse->json('data.id');
        $this->patchJson("/api/v1/events/{$eventId}", [
            'title' => 'Updated Module 12 Capacity Test',
        ])->assertOk()
            ->assertJsonPath('data.title', 'Updated Module 12 Capacity Test');

        $this->getJson('/api/v1/events?category=Academic&status=upcoming&free=false')
            ->assertOk()
            ->assertJsonFragment(['id' => $eventId]);

        $student = User::where('role', 'student')->firstOrFail();
        Sanctum::actingAs($student, ['*']);

        $this->postJson("/api/v1/events/{$eventId}/rsvp")
            ->assertCreated()
            ->assertJsonPath('data.event_id', $eventId);

        $this->getJson("/api/v1/events/{$eventId}")
            ->assertOk()
            ->assertJsonPath('data.is_rsvped', true);

        $this->postJson("/api/v1/events/{$eventId}/rsvp")
            ->assertConflict();

        $anotherStudent = User::factory()->create(['role' => 'student']);
        Sanctum::actingAs($anotherStudent, ['*']);
        $this->postJson("/api/v1/events/{$eventId}/rsvp")->assertConflict();

        Sanctum::actingAs($faculty, ['*']);
        $this->deleteJson("/api/v1/events/{$eventId}")->assertOk();
        $this->getJson("/api/v1/events/{$eventId}")->assertNotFound();
    }

    public function test_event_rsvp_rejects_a_past_registration_deadline(): void
    {
        Sanctum::actingAs(User::where('role', 'faculty')->firstOrFail(), ['*']);

        $event = Event::create([
            'user_id' => User::where('role', 'faculty')->value('id'),
            'title' => 'Deadline Test',
            'description' => 'Registration has closed.',
            'location' => 'Lecture Hall',
            'date' => now()->addDays(5)->toDateString(),
            'time_start' => '09:00:00',
            'time_end' => '10:00:00',
            'starts_at' => now()->addDays(5)->setTime(9, 0),
            'ends_at' => now()->addDays(5)->setTime(10, 0),
            'category' => 'Academic',
            'capacity' => 10,
            'registration_deadline' => now()->subDay()->toDateString(),
            'status' => 'upcoming',
        ]);

        Sanctum::actingAs(User::where('role', 'student')->firstOrFail(), ['*']);
        $this->postJson("/api/v1/events/{$event->id}/rsvp")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Registration deadline has passed.');
    }

    public function test_schedule_is_grouped_ordered_and_isolated_for_each_user(): void
    {
        $student = User::where('role', 'student')->firstOrFail();
        $this->getJson('/api/v1/schedules')
            ->assertOk()
            ->assertJsonPath('data.weekly_schedule.0.day', 'Monday')
            ->assertJsonPath('data.weekly_schedule.0.classes.0.subject_code', 'IT101')
            ->assertJsonPath('data.weekly_schedule.1.day', 'Tuesday')
            ->assertJsonPath('data.summary.total_subjects', 1)
            ->assertJsonPath('data.summary.total_units', 3);

        $this->getJson('/api/v1/schedules?day=Monday')
            ->assertOk()
            ->assertJsonCount(1, 'data.weekly_schedule.0.classes')
            ->assertJsonCount(0, 'data.weekly_schedule.1.classes');

        Schedule::create([
            'user_id' => $student->id,
            'subject_code' => 'IT202',
            'subject_name' => 'Mobile App Development',
            'day' => 'Tuesday',
            'time_start' => '10:00',
            'time_end' => '12:00',
            'room' => 'Lab 1',
            'semester' => '1st',
            'school_year' => '2025-2026',
            'units' => 3,
        ]);

        $admin = User::where('role', 'admin')->firstOrFail();
        Sanctum::actingAs($admin, ['*']);
        $this->getJson('/api/v1/schedules')
            ->assertOk()
            ->assertJsonCount(0, 'data.weekly_schedule.0.classes')
            ->assertJsonCount(0, 'data.weekly_schedule.1.classes');
    }

    public function test_notifications_filter_count_mark_read_and_protect_other_users(): void
    {
        $student = User::where('role', 'student')->firstOrFail();
        $warning = Notification::create([
            'user_id' => $student->id,
            'title' => 'Registration closing',
            'message' => 'Registration closes soon.',
            'type' => 'warning',
        ]);
        $otherUserNotification = Notification::create([
            'user_id' => User::where('role', 'faculty')->value('id'),
            'title' => 'Faculty notice',
            'message' => 'Faculty-only notification.',
            'type' => 'info',
        ]);

        $this->getJson('/api/v1/notifications?unread=true&type=warning')
            ->assertOk()
            ->assertJsonPath('data.unread_count', 2)
            ->assertJsonCount(1, 'data.notifications')
            ->assertJsonPath('data.notifications.0.id', $warning->id);

        $this->getJson("/api/v1/notifications/{$warning->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $warning->id);

        $readResponse = $this->patchJson("/api/v1/notifications/{$warning->id}/read")
            ->assertOk()
            ->assertJsonPath('data.is_read', true);
        $this->assertNotNull($readResponse->json('data.read_at'));

        $this->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonPath('data.unread_count', 1);

        Sanctum::actingAs(User::where('role', 'admin')->firstOrFail(), ['*']);
        $this->getJson("/api/v1/notifications/{$otherUserNotification->id}")
            ->assertNotFound();
    }

    public function test_module_12_chatbot_persists_conversations_and_returns_history(): void
    {
        $response = $this->postJson('/api/v1/chatbot', [
            'message' => 'When is enrollment?',
            'conversation_id' => 'module-12-test',
        ])->assertOk()
            ->assertJsonPath('data.conversation_id', 'module-12-test')
            ->assertJsonPath('data.bot_name', 'Campus')
            ->assertJsonPath('data.suggestions.0', 'Enrollment requirements?');

        $this->assertDatabaseHas('chatbot_messages', [
            'user_id' => User::where('role', 'student')->value('id'),
            'message' => 'When is enrollment?',
            'conversation_id' => 'module-12-test',
        ]);

        $this->getJson('/api/v1/chatbot/history')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.response', $response->json('data.bot_response'));
    }

    public function test_faculty_cannot_write_announcements_but_can_create_events(): void
    {
        Sanctum::actingAs(User::where('role', 'faculty')->firstOrFail(), ['*']);

        $this->postJson('/api/v1/announcements', [
            'title' => 'Faculty Announcement',
            'body' => 'This write must be admin-only.',
            'category' => 'Academic',
        ])->assertForbidden();

        $this->postJson('/api/v1/events', [
            'title' => 'Faculty Event',
            'description' => 'A faculty-created event.',
            'location' => 'Lecture Hall',
            'starts_at' => now()->addDays(2)->toDateTimeString(),
            'ends_at' => now()->addDays(2)->addHour()->toDateTimeString(),
        ])->assertCreated();
    }

    public function test_student_cannot_create_events_and_admin_cannot_rsvp(): void
    {
        $this->postJson('/api/v1/events', [
            'title' => 'Student Event',
            'description' => 'This write is restricted.',
            'location' => 'Lecture Hall',
            'starts_at' => now()->addDays(2)->toDateTimeString(),
            'ends_at' => now()->addDays(2)->addHour()->toDateTimeString(),
        ])->assertForbidden();

        Sanctum::actingAs(User::where('role', 'admin')->firstOrFail(), ['*']);
        $event = Event::firstOrFail();

        $this->postJson("/api/v1/events/{$event->id}/rsvp")->assertForbidden();
    }

    public function test_admin_token_must_have_announcement_write_ability(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $token = $admin->createToken('read-only', ['announcements:read'])->plainTextToken;
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->postJson('/api/v1/announcements', [
            'title' => 'Read-only token attempt',
            'body' => 'This token lacks the write ability.',
            'category' => 'Academic',
        ])->assertForbidden();
    }

    public function test_admin_can_create_announcements_and_update_student_names(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $student = User::where('role', 'student')->firstOrFail();
        Sanctum::actingAs($admin, ['*']);

        $this->postJson('/api/v1/announcements', [
            'title' => 'Admin Announcement',
            'body' => 'Created by the admin.',
            'category' => 'Academic',
        ])->assertCreated();

        $this->patchJson("/api/v1/admin/students/{$student->id}", [
            'name' => 'Updated Student Name',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Updated Student Name');

        $this->assertDatabaseHas('users', [
            'id' => $student->id,
            'name' => 'Updated Student Name',
        ]);
    }

    public function test_gradebook_returns_seeded_grades_for_the_student(): void
    {
        $this->getJson('/api/v1/grades')
            ->assertOk()
            ->assertJsonCount(5, 'data');
    }

    public function test_chatbot_history_and_message_creation_work(): void
    {
        $this->getJson('/api/v1/chatbot/messages')
            ->assertOk();

        $this->postJson('/api/v1/chatbot/messages', [
            'message' => 'What is my class schedule?',
        ])->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user_message.role', 'user')
            ->assertJsonPath('data.assistant_message.role', 'assistant');

        $this->getJson('/api/v1/chatbot/messages')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_chatbot_message_requires_text(): void
    {
        $this->postJson('/api/v1/chatbot/messages', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['message']);
    }
}