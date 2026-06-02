<?php

namespace Tests\Feature;

use App\Models\Subdivision;
use App\Models\User;
use App\Services\BirthdayVisibilityService;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * @group database
 */
class BirthdayVisibilityServiceTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(int $n, ?int $subdivisionId = null): User
    {
        return User::query()->create([
            'name' => 'U'.$n,
            'surname' => 'Test',
            'middle_name' => null,
            'username' => 'bvis_'.$n.'_'.uniqid(),
            'email' => "bvis{$n}_".uniqid().'@test.local',
            'password' => bcrypt('password'),
            'subdivision_id' => $subdivisionId,
        ]);
    }

    /** @test */
    public function empty_branch_selection_shows_only_own_branch_users(): void
    {
        $root = Subdivision::create(['name' => 'Root', 'parent_id' => null, 'level' => 1, 'order' => 0]);
        $branchA = Subdivision::create(['name' => 'BranchA', 'parent_id' => $root->id, 'level' => 2, 'order' => 0]);
        $branchB = Subdivision::create(['name' => 'BranchB', 'parent_id' => $root->id, 'level' => 2, 'order' => 1]);

        $viewer = $this->makeUser(1, $branchA->id);
        $colleague = $this->makeUser(2, $branchA->id);
        $foreign = $this->makeUser(3, $branchB->id);

        $service = app(BirthdayVisibilityService::class);
        $ids = $service->getVisibleUserIds($viewer);

        $this->assertContains($viewer->id, $ids);
        $this->assertContains($colleague->id, $ids);
        $this->assertNotContains($foreign->id, $ids);
    }

    /** @test */
    public function selected_branches_union_users_from_multiple_branches(): void
    {
        $root = Subdivision::create(['name' => 'Root', 'parent_id' => null, 'level' => 1, 'order' => 0]);
        $branchA = Subdivision::create(['name' => 'BranchA', 'parent_id' => $root->id, 'level' => 2, 'order' => 0]);
        $branchB = Subdivision::create(['name' => 'BranchB', 'parent_id' => $root->id, 'level' => 2, 'order' => 1]);

        $viewer = $this->makeUser(10, $branchA->id);
        $inB = $this->makeUser(11, $branchB->id);

        $viewer->birthdayBranches()->sync([$branchA->id, $branchB->id]);

        $service = app(BirthdayVisibilityService::class);
        $ids = $service->getVisibleUserIds($viewer->fresh(['birthdayBranches']));

        $this->assertContains($inB->id, $ids);
    }

    /** @test */
    public function should_notify_about_respects_branch_selection_and_notification_toggle(): void
    {
        $root = Subdivision::create(['name' => 'Root', 'parent_id' => null, 'level' => 1, 'order' => 0]);
        $branchA = Subdivision::create(['name' => 'BranchA', 'parent_id' => $root->id, 'level' => 2, 'order' => 0]);
        $branchB = Subdivision::create(['name' => 'BranchB', 'parent_id' => $root->id, 'level' => 2, 'order' => 1]);

        $recipient = $this->makeUser(20, $branchA->id);
        $birthdayPerson = $this->makeUser(21, $branchB->id);

        $this->mock(NotificationService::class, function ($mock) {
            $mock->shouldReceive('userWantsNotification')->andReturn(true);
        });

        $service = app(BirthdayVisibilityService::class);

        $this->assertFalse($service->shouldNotifyAbout($recipient, $birthdayPerson));

        $recipient->birthdayBranches()->sync([$branchB->id]);

        $this->assertTrue($service->shouldNotifyAbout($recipient->fresh(['birthdayBranches']), $birthdayPerson));
    }

    /** @test */
    public function selected_subdivision_matches_users_by_profile_subdivision_only(): void
    {
        $root = Subdivision::create(['name' => 'Root', 'parent_id' => null, 'level' => 1, 'order' => 0]);
        $management = Subdivision::create(['name' => 'Management', 'parent_id' => $root->id, 'level' => 2, 'order' => 0]);
        $network = Subdivision::create(['name' => 'Сеть POLZA', 'parent_id' => $management->id, 'level' => 3, 'order' => 0]);
        $storeA = Subdivision::create(['name' => 'POLZA 1', 'parent_id' => $network->id, 'level' => 4, 'order' => 0]);
        $storeB = Subdivision::create(['name' => 'POLZA 2', 'parent_id' => $network->id, 'level' => 4, 'order' => 1]);

        $viewer = $this->makeUser(30, $storeA->id);
        $networkManager = $this->makeUser(31, $network->id);
        $storeEmployee = $this->makeUser(32, $storeB->id);

        $viewer->birthdayBranches()->sync([$network->id]);

        $service = app(BirthdayVisibilityService::class);
        $ids = $service->getVisibleUserIds($viewer->fresh(['birthdayBranches']));

        $this->assertContains($networkManager->id, $ids);
        $this->assertNotContains($storeEmployee->id, $ids);
    }

    /** @test */
    public function employee_role_ignores_saved_branch_selection_and_uses_own_branch(): void
    {
        $root = Subdivision::create(['name' => 'Root', 'parent_id' => null, 'level' => 1, 'order' => 0]);
        $branchA = Subdivision::create(['name' => 'BranchA', 'parent_id' => $root->id, 'level' => 2, 'order' => 0]);
        $branchB = Subdivision::create(['name' => 'BranchB', 'parent_id' => $root->id, 'level' => 2, 'order' => 1]);
        $childA = Subdivision::create(['name' => 'ChildA', 'parent_id' => $branchA->id, 'level' => 3, 'order' => 0]);

        $employee = $this->makeUser(40, $childA->id);
        Role::create(['name' => 'Сотрудник', 'guard_name' => 'web']);
        $employee->assignRole('Сотрудник');
        $colleagueInBranch = $this->makeUser(41, $childA->id);
        $foreign = $this->makeUser(42, $branchB->id);

        $employee->birthdayBranches()->sync([$branchB->id]);

        $service = app(BirthdayVisibilityService::class);
        $ids = $service->getVisibleUserIds($employee->fresh(['birthdayBranches', 'roles']));

        $this->assertContains($colleagueInBranch->id, $ids);
        $this->assertNotContains($foreign->id, $ids);
    }
}
