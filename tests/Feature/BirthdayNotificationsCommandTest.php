<?php

namespace Tests\Feature;

use App\Jobs\SendTelegramNotification;
use App\Models\Subdivision;
use App\Models\User;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

/**
 * @group database
 */
class BirthdayNotificationsCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Bus::fake();
        $this->mock(NotificationService::class, function ($mock) {
            $mock->shouldReceive('userWantsNotification')->andReturn(true);
        });
    }

    private function makeUser(array $overrides = []): User
    {
        static $n = 0;
        $n++;

        return User::query()->create(array_merge([
            'name' => 'U'.$n,
            'surname' => 'Test',
            'middle_name' => null,
            'username' => 'user_'.$n.'_'.uniqid(),
            'email' => "u{$n}_".uniqid().'@test.local',
            'password' => bcrypt('password'),
            'birth_date' => '1990-01-01',
            'telegram_id' => (string) (900000000 + $n),
        ], $overrides));
    }

    /** @test */
    public function colleague_in_sibling_branch_does_not_receive_birthday_broadcast(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-10 12:00:00', 'UTC'));

        $root = Subdivision::create(['name' => 'Root', 'parent_id' => null, 'level' => 1, 'order' => 0]);
        $branchA = Subdivision::create(['name' => 'BranchA', 'parent_id' => $root->id, 'level' => 2, 'order' => 0]);
        $branchB = Subdivision::create(['name' => 'BranchB', 'parent_id' => $root->id, 'level' => 2, 'order' => 1]);

        $birthdayPerson = $this->makeUser([
            'subdivision_id' => $branchA->id,
            'birth_date' => '1995-06-10',
            'telegram_id' => '111111',
        ]);

        $foreignColleague = $this->makeUser([
            'subdivision_id' => $branchB->id,
            'birth_date' => '1990-01-01',
            'telegram_id' => '222222',
        ]);

        $this->artisan('notify:birthdays')->assertSuccessful();

        $toForeign = Bus::dispatched(SendTelegramNotification::class, function (SendTelegramNotification $job) use ($foreignColleague) {
            return (string) $this->jobChatId($job) === (string) $foreignColleague->telegram_id
                && str_contains($job->message ?? '', 'Сегодня день рождения');
        });
        $this->assertCount(0, $toForeign);

        $toBirthday = Bus::dispatched(SendTelegramNotification::class, function (SendTelegramNotification $job) use ($birthdayPerson) {
            return (string) $this->jobChatId($job) === (string) $birthdayPerson->telegram_id;
        });
        $this->assertCount(1, $toBirthday);

        Carbon::setTestNow();
    }

    /** @test */
    public function recipient_with_selected_branch_receives_foreign_branch_birthday_broadcast(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-10 12:00:00', 'UTC'));

        $root = Subdivision::create(['name' => 'Root', 'parent_id' => null, 'level' => 1, 'order' => 0]);
        $branchA = Subdivision::create(['name' => 'BranchA', 'parent_id' => $root->id, 'level' => 2, 'order' => 0]);
        $branchB = Subdivision::create(['name' => 'BranchB', 'parent_id' => $root->id, 'level' => 2, 'order' => 1]);

        $birthdayPerson = $this->makeUser([
            'subdivision_id' => $branchA->id,
            'birth_date' => '1995-06-10',
            'telegram_id' => '111111',
        ]);

        $foreignColleague = $this->makeUser([
            'subdivision_id' => $branchB->id,
            'birth_date' => '1990-01-01',
            'telegram_id' => '222222',
        ]);

        $foreignColleague->birthdayBranches()->sync([$branchA->id]);

        $this->artisan('notify:birthdays')->assertSuccessful();

        $toForeign = Bus::dispatched(SendTelegramNotification::class, function (SendTelegramNotification $job) use ($foreignColleague) {
            return (string) $this->jobChatId($job) === (string) $foreignColleague->telegram_id
                && str_contains($job->message ?? '', 'Сегодня день рождения');
        });
        $this->assertCount(1, $toForeign);

        Carbon::setTestNow();
    }

    /** @test */
    public function colleague_in_same_branch_receives_birthday_broadcast(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-10 12:00:00', 'UTC'));

        $root = Subdivision::create(['name' => 'Root', 'parent_id' => null, 'level' => 1, 'order' => 0]);
        $branchA = Subdivision::create(['name' => 'BranchA', 'parent_id' => $root->id, 'level' => 2, 'order' => 0]);

        $birthdayPerson = $this->makeUser([
            'subdivision_id' => $branchA->id,
            'birth_date' => '1995-06-10',
            'telegram_id' => '333333',
        ]);

        $sameBranch = $this->makeUser([
            'subdivision_id' => $branchA->id,
            'birth_date' => '1990-01-01',
            'telegram_id' => '444444',
        ]);

        $this->artisan('notify:birthdays')->assertSuccessful();

        $toColleague = Bus::dispatched(SendTelegramNotification::class, function (SendTelegramNotification $job) use ($sameBranch) {
            return (string) $this->jobChatId($job) === (string) $sameBranch->telegram_id;
        });
        $this->assertCount(1, $toColleague);

        Bus::assertDispatchedTimes(SendTelegramNotification::class, 2);

        Carbon::setTestNow();
    }

    private function jobChatId(SendTelegramNotification $job): int|string|null
    {
        $ref = new \ReflectionClass($job);
        $p = $ref->getProperty('chatId');
        $p->setAccessible(true);

        return $p->getValue($job);
    }
}
