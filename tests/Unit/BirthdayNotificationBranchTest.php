<?php

namespace Tests\Unit;

use App\Console\Commands\SendBirthdayNotifications;
use App\Models\Subdivision;
use ReflectionClass;
use Tests\TestCase;

/**
 * Pure unit test: no database — checks branch key logic used for Telegram birthday filtering.
 */
class BirthdayNotificationBranchTest extends TestCase
{
    private function invokeBranchKey(Subdivision $subdivision): int
    {
        $cmd = new SendBirthdayNotifications;
        $ref = new ReflectionClass($cmd);
        $m = $ref->getMethod('branchKeyForSubdivision');
        $m->setAccessible(true);

        return $m->invoke($cmd, $subdivision);
    }

    /** @test */
    public function branch_key_for_direct_child_of_root_is_that_child_id(): void
    {
        $root = (new Subdivision)->forceFill(['id' => 1, 'name' => 'Root', 'parent_id' => null, 'level' => 1, 'order' => 0]);
        $dfs = (new Subdivision)->forceFill(['id' => 2, 'name' => 'DFS', 'parent_id' => 1, 'level' => 2, 'order' => 0]);
        $polza = (new Subdivision)->forceFill(['id' => 3, 'name' => 'POLZA', 'parent_id' => 1, 'level' => 2, 'order' => 1]);
        $dfs->setRelation('parent', $root);
        $polza->setRelation('parent', $root);

        $this->assertSame(2, $this->invokeBranchKey($dfs));
        $this->assertSame(3, $this->invokeBranchKey($polza));
    }

    /** @test */
    public function branch_key_for_deep_node_matches_top_level_branch_under_root(): void
    {
        $root = (new Subdivision)->forceFill(['id' => 1, 'name' => 'Root', 'parent_id' => null, 'level' => 1, 'order' => 0]);
        $dfs = (new Subdivision)->forceFill(['id' => 2, 'name' => 'DFS', 'parent_id' => 1, 'level' => 2, 'order' => 0]);
        $shop = (new Subdivision)->forceFill(['id' => 4, 'name' => 'Shop', 'parent_id' => 2, 'level' => 3, 'order' => 0]);
        $dfs->setRelation('parent', $root);
        $shop->setRelation('parent', $dfs);

        $this->assertSame(2, $this->invokeBranchKey($shop));
    }
}
