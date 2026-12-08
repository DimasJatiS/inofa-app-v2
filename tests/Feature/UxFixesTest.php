<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\ProjectAgreement;
use App\Models\Skill;
use App\Models\User;
use Database\Seeders\SkillSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UxFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_blank_extra_proposal_rows_are_ignored(): void
    {
        $consumer = User::factory()->create(['role' => 'consumer']);
        $developer = User::factory()->create(['role' => 'developer']);

        $this->actingAs($developer)->post('/proposals', [
            'to_id' => $consumer->id,
            'project_title' => 'Booking site',
            'client_name' => $consumer->name,
            'description' => 'Overview',
            'scope_projects' => 'Scope',
            'terms' => 'Terms',
            'final_price' => 5000000,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
            'price_details' => [['item' => 'Build', 'price' => 5000000], ['item' => '', 'price' => '']],
            'mvp_features' => [['name' => 'Booking', 'priority' => 1, 'description' => ''], ['name' => '', 'priority' => '', 'description' => '']],
            'deliverables' => ['Source code', ''],
        ])->assertSessionHasNoErrors();

        $agreement = ProjectAgreement::firstOrFail();
        $this->assertCount(1, $agreement->price_details);
        $this->assertCount(1, $agreement->projects_mvp);
        $this->assertSame(['Source code'], $agreement->deliverables);
    }

    public function test_skill_level_labels_use_the_one_to_four_scale(): void
    {
        $this->assertSame('Beginner', Project::skillLevelLabel(1));
        $this->assertSame('Intermediate', Project::skillLevelLabel(2));
        $this->assertSame('Advanced', Project::skillLevelLabel(2.5));
        $this->assertSame('Expert', Project::skillLevelLabel(4));
        $this->assertNull(Project::skillLevelLabel(null));
    }

    public function test_skill_seeder_can_run_twice_and_keeps_existing_skills(): void
    {
        $existing = Skill::create(['name' => 'Laravel', 'slug' => 'laravel', 'category' => 'Other']);

        $this->seed(SkillSeeder::class);
        $count = Skill::count();
        $this->seed(SkillSeeder::class);

        $this->assertSame($count, Skill::count());
        $this->assertGreaterThan(40, $count);
        $this->assertSame('Other', $existing->fresh()->category);
    }

    public function test_google_login_without_credentials_returns_to_login(): void
    {
        config(['services.google.client_id' => null]);

        $this->get('/auth/google')->assertRedirect(route('login'))->assertSessionHasErrors('email');
    }
}
