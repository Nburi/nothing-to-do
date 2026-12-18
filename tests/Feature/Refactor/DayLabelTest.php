<?php

namespace Tests\Feature\Refactor;

use App\Http\Controllers\ShellCaptureController;
use App\Models\Task;
use App\Models\User;
use App\Services\Planning\DayLabel;
use App\Shell\TaskFace;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Round 2 (Niels 2026-12-18): "For me its better with a week day, if it's in the next 7 days, else a date".
 * One rule wherever a deadline is shown: heute, morgen, the weekday up to six days on, after that the date with its
 * weekday. Text the hub stores always carries the date.
 */
class DayLabelTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_weekday_within_seven_days_date_after(): void
    {
        $now = CarbonImmutable::parse('2026-12-17 10:00', 'Europe/Zurich'); // a Thursday

        $this->assertSame('heute', DayLabel::short('2026-12-17', $now));
        $this->assertSame('morgen', DayLabel::short('2026-12-18', $now));
        $this->assertSame('Sa', DayLabel::short('2026-12-19', $now));
        $this->assertSame('Mi', DayLabel::short('2026-12-23', $now), 'six days on');
        $this->assertSame('Do 24.12.', DayLabel::short('2026-12-24', $now), 'seven days on is the same weekday as today');
        $this->assertSame('Di 29.12.', DayLabel::short('2026-12-29', $now));

        $this->assertSame('Samstag', DayLabel::for('2026-12-19', $now));
        $this->assertSame('Di 29.12.', DayLabel::for('2026-12-29', $now));
        $this->assertSame('Sa 19.12.', DayLabel::dated('2026-12-19'));
    }

    public function test_cards_toasts_and_the_hub_say_it_the_same_way(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-17 09:00', 'UTC'));
        $user = User::factory()->create(['timezone' => 'Europe/Zurich']);
        $this->actingAs($user);

        $soon = Task::factory()->for($user)->create(['list' => 'todos', 'hard_deadline' => '2026-12-19']);
        $later = Task::factory()->for($user)->create(['list' => 'todos', 'soft_deadline' => '2026-12-29']);
        $this->assertSame('muss bis Sa', TaskFace::hard($soon));
        $this->assertSame('wäre schön bis Di 29.12.', TaskFace::soft($later));

        // „Demnächst fällig“ heads a day with its label and date, never the date twice (R2).
        // Every heading reads „<Wochentag> · <Datum>“ (persona Markus: „Sonntag · 20.12.“ next to „So 27.12.“ was odd).
        $this->get('/board?due=1')->assertOk()->assertDontSee('Di 29.12. · 29.12.')
            ->assertSeeInOrder(['Samstag', '· 19.12.', 'Dienstag', '· 29.12.']);
        $this->assertSame('Dienstag', DayLabel::heading('2026-12-29', CarbonImmutable::parse('2026-12-17 10:00', 'Europe/Zurich')));
        $this->assertSame('morgen', DayLabel::heading('2026-12-18', CarbonImmutable::parse('2026-12-17 10:00', 'Europe/Zurich')));

        $this->assertSame('Samstag', ShellCaptureController::dueLabel($user, '2026-12-19'));
        $this->assertSame('morgen', ShellCaptureController::dueLabel($user, '2026-12-18'));

        $shape = \App\Hub\HubShapes::deadline($soon);
        $this->assertSame('Muss bis Sa 19.12.', $shape['description'], 'stored in the hub: always the date');
    }
}
