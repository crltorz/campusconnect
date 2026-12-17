<?php

namespace Tests\Feature;

use App\Models\Announcement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnnouncementSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_module_11_seeded_announcements_include_required_metadata(): void
    {
        $this->artisan('db:seed', ['--class' => 'DatabaseSeeder']);

        $announcements = Announcement::query()->orderBy('title')->get();

        $this->assertCount(5, $announcements);

        foreach ($announcements as $announcement) {
            $this->assertNotNull($announcement->priority);
            $this->assertNotNull($announcement->category);
            $this->assertTrue(in_array($announcement->priority, ['low', 'medium', 'high'], true));
        }
    }
}
