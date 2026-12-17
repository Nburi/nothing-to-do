<?php

namespace Tests\Feature\Refactor;

use App\Livewire\Shell\Board;
use App\Models\EventCategory;
use App\Models\Task;
use App\Models\User;
use App\Planning\Size;
use App\Services\FocusSession;
use App\Services\Planning\DueSoon;
use App\Services\Planning\WeekPlanEditor;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Fixes from the persona review of 2026-12-17 (docs/steps/persona-review.md).
 *
 * Week plan Mon–Fri: Deep work (pomodoro) 19:30–21:30, Zurich. Monday 9 November 2026, 20:00.
 */
class PersonaReviewTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $this->travelTo(CarbonImmutable::parse('2026-11-09 20:00', 'Europe/Zurich'));
        $this->user = User::factory()->create(['timezone_offset' => 1, 'timezone_auto_dst' => true]);
        $deep = EventCategory::factory()->for($this->user)->pomodoro()->create(['name' => 'Deep work']);
        (new WeekPlanEditor)->addRepeating($this->user, [1, 2, 3, 4, 5], '19:30', '21:30', $deep->id);
    }

    private function task(string $title, string $list = 'tasks', array $attrs = []): Task
    {
        return Task::forceCreate(array_merge(['user_id' => $this->user->id, 'title' => $title, 'list' => $list, 'size' => Size::Short], $attrs));
    }

    /** @return array<string, array{date: string, hard: bool, for: ?string}> */
    private function due(): array
    {
        $out = [];
        foreach (app(DueSoon::class)->for($this->user) as $group) {
            foreach ($group['tasks'] as $row) {
                $out[$row['task']->title] = ['date' => $row['date'], 'hard' => $row['hard'], 'for' => $row['for']?->title];
            }
        }

        return $out;
    }

    /** R0a F4d: a blocker is listed in „Demnächst fällig“ with the deadline of what waits on it, along a chain too. */
    public function test_r0a_a_blocker_carries_the_waiting_tasks_deadline_into_demnaechst_faellig(): void
    {
        $race = $this->task('Wettkampfanmeldung', attrs: ['hard_deadline' => '2026-11-11']);
        $fee = $this->task('Startgeld überweisen', 'todos', ['size' => Size::Quick, 'soft_deadline' => '2026-11-14']);
        $card = $this->task('Karte freischalten', 'todos', ['size' => Size::Quick]);
        $race->forceFill(['waits_on_id' => $fee->id])->save();
        $fee->forceFill(['waits_on_id' => $card->id])->save();

        $due = $this->due();

        $this->assertSame(['date' => '2026-11-11', 'hard' => true, 'for' => null], $due['Wettkampfanmeldung']);
        $this->assertSame(['date' => '2026-11-11', 'hard' => true, 'for' => 'Wettkampfanmeldung'], $due['Startgeld überweisen'], 'the earlier hard date wins over its own soft one');
        $this->assertSame(['date' => '2026-11-11', 'hard' => true, 'for' => 'Wettkampfanmeldung'], $due['Karte freischalten'], 'along the chain');

        Livewire::actingAs($this->user)->test(Board::class)->set('dueOpen', true)
            ->assertSee('damit „Wettkampfanmeldung“ weitergeht');
    }

    /** R0a F4d: a blocker whose own deadline is earlier keeps it; a done waiter passes nothing on. */
    public function test_r0a_a_blockers_own_earlier_deadline_stays_and_done_waiters_carry_nothing(): void
    {
        $paper = $this->task('Vortrag', attrs: ['soft_deadline' => '2026-11-13']);
        $slides = $this->task('Folien', attrs: ['hard_deadline' => '2026-11-10']);
        $paper->forceFill(['waits_on_id' => $slides->id])->save();
        $old = $this->task('Alte Sache', attrs: ['hard_deadline' => '2026-11-10', 'is_completed' => true, 'completed_at' => now()]);
        $free = $this->task('Freie Sache');
        $old->forceFill(['waits_on_id' => $free->id])->save();

        $due = $this->due();

        $this->assertSame(['date' => '2026-11-10', 'hard' => true, 'for' => null], $due['Folien']);
        $this->assertArrayNotHasKey('Freie Sache', $due);
    }

    /** R0a finding 3: a blocked or set-aside task in „Demnächst fällig“ offers no „In diese Sitzung“ / Starten. */
    public function test_r0a_a_blocked_task_offers_no_start_in_demnaechst_faellig(): void
    {
        $race = $this->task('Wettkampfanmeldung', attrs: ['hard_deadline' => '2026-11-11']);
        $fee = $this->task('Startgeld überweisen', 'todos', ['size' => Size::Quick]);
        $race->forceFill(['waits_on_id' => $fee->id])->save();

        $html = Livewire::actingAs($this->user)->test(Board::class)->set('dueOpen', true)->html();

        $this->assertStringContainsString('wartet auf „Startgeld überweisen“', $html);
        $this->assertStringNotContainsString('aria-label="„Wettkampfanmeldung“ jetzt starten"', $html);
        $this->assertStringContainsString('aria-label="„Startgeld überweisen“ jetzt starten"', $html);
    }

    /** R0a finding 2: in its last minute the plan still says „noch 1 min“, not „Zeit um“, while the timer runs. */
    public function test_r0a_the_plan_says_time_up_only_when_the_timer_does(): void
    {
        $this->user->forceFill(['focus_pomodoro' => false])->save();
        $a = $this->task('A', 'todos', ['size' => Size::Quick]);
        $sessions = app(FocusSession::class);
        $sessions->start($this->user, $a->id);
        $s = $sessions->setLength($this->user->fresh(), 25);

        $this->travel(24 * 60 + 43)->seconds();
        $this->assertSame(1, $sessions->plan($this->user->fresh(), $sessions->current($this->user->fresh()))->workMinutesLeft);

        $this->travel(20)->seconds();
        $this->assertSame(0, $sessions->plan($this->user->fresh(), $sessions->current($this->user->fresh()))->workMinutesLeft);
    }
}
