<?php

namespace Tests\Feature\Refactor;

use App\Livewire\Shell\Board;
use App\Livewire\Shell\GroupPage;
use App\Livewire\Shell\ItemEditor;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\User;
use App\Services\Planning\SetAside;
use App\Services\Projects\ProjectEditor;
use App\Shell\TaskFace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Decision 8 (Niels, 2026-12-17, option b): "Wartet auf" / "Blockiert durch" only inside one project or one group.
 * Loose tasks and To-Dos neither wait nor block. Links made before across that line are kept: visible on the row
 * and let go with "Nicht mehr warten" (docs/steps/persona-decisions.md › 8).
 */
class WaitsInsideTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Project $project;

    private TaskGroup $group;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $this->user = User::factory()->create();
        $this->project = app(ProjectEditor::class)->createProject($this->user, 'Umzug');
        $this->group = app(ProjectEditor::class)->createGroup($this->user, 'Einkauf', 'tasks');
    }

    private function task(string $title, array $place = []): Task
    {
        return Task::factory()->for($this->user)->create(['title' => $title, 'list' => 'tasks'] + $place);
    }

    public function test_a_step_waits_only_inside_its_project_or_group(): void
    {
        $a = $this->task('Kisten', ['project_id' => $this->project->id]);
        $b = $this->task('Packen', ['project_id' => $this->project->id]);
        $g1 = $this->task('Brot', ['group_id' => $this->group->id]);
        $g2 = $this->task('Milch', ['group_id' => $this->group->id]);
        $loose = $this->task('Lose');
        $editor = app(ProjectEditor::class);

        $editor->setWaitsOn($b, $a);
        $editor->setWaitsOn($g2, $g1);
        $this->assertSame([$a->id, $g1->id], [$b->fresh()->waits_on_id, $g2->fresh()->waits_on_id]);

        foreach ([[$a, $g1], [$g1, $a], [$a, $loose], [$loose, $a]] as [$waiter, $on]) {
            try {
                $editor->setWaitsOn($waiter->fresh(), $on);
                $this->fail("{$waiter->title} must not wait on {$on->title}");
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_blockiert_durch_is_not_there_for_a_loose_task(): void
    {
        $loose = $this->task('Steuern');
        $other = $this->task('Belege');

        try {
            app(SetAside::class)->apply($this->user, $loose->id, 'blocked', ['blocker_id' => $other->id]);
            $this->fail('a loose task cannot be blocked');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('reason', $e->errors());
        }
        $this->assertNull($loose->fresh()->waits_on_id);
    }

    public function test_blockiert_durch_offers_and_takes_only_the_same_project_or_group(): void
    {
        $step = $this->task('Packen', ['project_id' => $this->project->id]);
        $sibling = $this->task('Kisten holen', ['project_id' => $this->project->id]);
        $outside = $this->task('Kisten zählen');

        try {
            app(SetAside::class)->apply($this->user, $step->id, 'blocked', ['blocker_id' => $outside->id]);
            $this->fail('a blocker from outside the project is refused');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('blocker', $e->errors());
        }

        $board = Livewire::actingAs($this->user)->test(Board::class)->set('blockerFor', $step->id)->set('blockerSearch', 'Kisten');
        $this->assertSame([$sibling->id], $board->instance()->blockerOptions['tasks']->pluck('id')->all());

        $board->set('blockerFor', $outside->id);
        $this->assertSame([], $board->instance()->blockerOptions['tasks']->pluck('id')->all(), 'a loose task gets no candidates');

        app(SetAside::class)->apply($this->user, $step->id, 'blocked', ['blocker_id' => $sibling->id]);
        $this->assertSame($sibling->id, $step->fresh()->waits_on_id);
    }

    public function test_a_typed_blocker_lands_in_the_same_group(): void
    {
        $step = $this->task('Kuchen', ['group_id' => $this->group->id]);
        $record = app(SetAside::class)->apply($this->user, $step->id, 'blocked', ['title' => 'Mehl kaufen']);

        $made = Task::find($record['created']);
        $this->assertSame($this->group->id, $made->group_id);
        $this->assertSame($made->id, $step->fresh()->waits_on_id);
    }

    public function test_too_big_on_a_loose_task_makes_the_piece_without_a_link(): void
    {
        $loose = $this->task('Garage aufräumen');
        $record = app(SetAside::class)->apply($this->user, $loose->id, 'too_big', ['title' => 'Eine Ecke']);

        $this->assertNotNull($record['created']);
        $this->assertNull($loose->fresh()->waits_on_id);
        $this->assertNull(Task::find($record['created'])->group_id);
    }

    public function test_a_link_made_before_across_the_line_stays_visible_and_can_be_let_go(): void
    {
        $blocker = $this->task('Vertrag');
        $loose = $this->task('Kündigen');
        $loose->forceFill(['waits_on_id' => $blocker->id])->save(); // made before decision 8

        $this->assertStringContainsString('„Vertrag“', TaskFace::aside($loose->fresh()));

        Livewire::actingAs($this->user)->test(ItemEditor::class)->call('wake', $loose->id);
        $this->assertNull($loose->fresh()->waits_on_id);
        $this->assertSame($blocker->id, $blocker->fresh()->id, 'nothing is deleted');
    }

    public function test_a_group_page_has_wartet_auf_and_a_waiting_step_is_not_next(): void
    {
        $first = $this->task('Brot', ['group_id' => $this->group->id, 'sort_order' => 1]);
        $second = $this->task('Milch', ['group_id' => $this->group->id, 'sort_order' => 2]);
        $third = $this->task('Käse', ['group_id' => $this->group->id, 'sort_order' => 3]);

        $page = Livewire::actingAs($this->user)->test(GroupPage::class, ['group' => $this->group->id])
            ->call('setWaitsOn', $first->id, (string) $third->id);

        $this->assertSame($third->id, $first->fresh()->waits_on_id);
        $this->assertSame([$second->id, $third->id], $page->instance()->nextIds);
        $page->assertSee('Wartet auf')->assertSeeHtml('data-waits-on="'.$third->id.'"');

        $page->call('setWaitsOn', $first->id, '');
        $this->assertNull($first->fresh()->waits_on_id);
    }
}
