<?php

namespace Tests\Feature;

use App\Models\BloodRequest;
use App\Models\Donor;
use App\Support\Dispatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RequestFlowTest extends TestCase
{
    use RefreshDatabase;

    private const FORM = ['group' => 'B+', 'place' => 'Lahore|Gulberg', 'hospital' => 'Sample Hospital, Ward 3', 'units' => 1, 'needed' => 'now'];

    /** Carry the visitor cookie from one response into the following requests. */
    private function keepCookie($response)
    {
        $this->withCookie('bdf_visitor2', $response->getCookie('bdf_visitor2')->getValue());

        return $response;
    }

    public function test_ask_wait_confirm(): void
    {
        $this->freezeSecond();
        Donor::factory()->count(4)->create();
        $this->keepCookie($this->post('/ask', self::FORM)->assertRedirect());
        $r = BloodRequest::firstOrFail();

        $this->get("/ask/{$r->token}")->assertOk()->assertSee('3 donors asked within 5 km, 0 answered');
        $first = (new Dispatch($r))->asked[0]['donor'];
        $this->post("/ask/{$r->token}/confirm", ['donor' => $first->key])->assertStatus(422);

        $this->travel(6)->seconds();
        $this->get("/ask/{$r->token}/replies")->assertSee('3 donors asked within 5 km, 1 answered');
        $this->keepCookie($this->post("/ask/{$r->token}/confirm", ['donor' => $first->key])->assertRedirect());
        $this->get("/ask/{$r->token}")->assertSee('You have enough donors')->assertSee('Confirmed.');
    }

    public function test_request_survives_landing_on_a_fresh_server(): void
    {
        $this->keepCookie($this->post('/ask', self::FORM));
        $token = BloodRequest::firstOrFail()->token;
        BloodRequest::query()->delete();

        $this->get("/ask/{$token}")->assertOk()->assertSee('Sample Hospital, Ward 3');
    }

    public function test_nobody_else_can_open_a_request(): void
    {
        $this->post('/ask', self::FORM);
        $token = BloodRequest::firstOrFail()->token;
        $this->flushSession();
        $this->app->forgetScopedInstances();

        $this->get("/ask/{$token}")->assertNotFound();
        $this->get("/ask/{$token}/replies")->assertNotFound();
    }

    public function test_only_compatible_donors_are_asked_and_the_same_group_is_preferred(): void
    {
        Donor::factory()->create(['blood_group' => 'O-']);
        Donor::factory()->create(['blood_group' => 'A+']);
        Donor::factory()->create(['blood_group' => 'B+', 'lat' => 31.53, 'lng' => 74.35]);

        $this->assertSame(['B+', 'O-'], (new Dispatch(BloodRequest::factory()->create()))->asked->map(fn ($a) => $a['donor']->blood_group)->all());
    }

    public function test_search_widens_only_while_too_few_say_yes(): void
    {
        $far = ['lat' => 31.42, 'lng' => 74.3430]; // about 10 km away
        Donor::factory()->create(['name' => 'Near N.']);
        Donor::factory()->create(['name' => 'Far F.', ...$far]);
        $r = BloodRequest::factory()->create(['units' => 1]);

        $early = new Dispatch($r, 29);
        $this->assertSame([5, 1, 30], [$early->radius, $early->asked->count(), $early->nextAt]);
        $later = new Dispatch($r, 31);
        $this->assertSame([12, 2], [$later->radius, $later->asked->count()]);
        $this->assertStringContainsString('Only 1 said yes, so we widened to 12 km', $later->log[0]['text']);

        // Once enough donors are confirmed, nobody else is disturbed.
        $r->confirmed = [Donor::where('name', 'Near N.')->first()->key => 8];
        $done = new Dispatch($r, 300);
        $this->assertSame(1, $done->asked->count());
        $this->assertFalse($done->isActive());
    }

    public function test_pasted_message_fills_the_form(): void
    {
        $this->post('/ask/read', ['message' => 'O negative blood needed, 3 bags, PIMS hospital'])
            ->assertRedirect('/ask')->assertSessionHas('missing', ['when it is needed']);
        $this->get('/ask')->assertSee('Still needed: when it is needed')->assertSee('Pakistan Institute for Medical Sciences (PIMS)')
            ->assertSee('value="Islamabad|G-8" selected', false);
    }

    public function test_calendar_reminder_only_while_resting(): void
    {
        $this->keepCookie($this->post('/give', ['name' => 'Zed', 'group' => 'B+', 'place' => 'Lahore|Mozang', 'fit' => '1', 'last_donated_on' => today()->subDays(10)->toDateString()]));
        $this->get('/give/reminder.ics')->assertOk()->assertSee('DTSTART;VALUE=DATE:'.today()->addDays(74)->format('Ymd'));
        $this->post('/give/pause');
        $this->app->forgetScopedInstances();
    }

    public function test_request_validation(): void
    {
        $this->post('/ask', ['group' => 'X', 'units' => 50])->assertSessionHasErrors(['group', 'units', 'place', 'hospital', 'needed']);
    }

    public function test_donor_card_offer_and_rest(): void
    {
        $match = BloodRequest::factory()->create(['hospital' => 'Match Hospital', 'blood_group' => 'AB+']);
        $wrong = BloodRequest::factory()->create(['hospital' => 'Wrong Hospital', 'blood_group' => 'O+']);
        $card = ['name' => 'Zed', 'group' => 'B+', 'place' => 'Lahore|Mozang', 'fit' => '1'];

        $this->post('/give', [...$card, 'fit' => null])->assertSessionHasErrors('fit');
        $this->keepCookie($this->post('/give', $card)->assertRedirect('/give'));
        $this->get('/give')->assertSee('You can give today')->assertSee('Match Hospital')->assertDontSee('Wrong Hospital');

        $this->post("/give/offer/{$wrong->token}")->assertStatus(422);
        $this->keepCookie($this->post("/give/offer/{$match->token}"));
        $this->get('/give')->assertSee('You said you can come');

        $this->keepCookie($this->post('/give/donated'));
        $this->get('/give')->assertSee('Resting until '.today()->addDays(84)->format('j F'))->assertDontSee('I can come');
        $this->post('/give/donated')->assertStatus(422);

        $this->keepCookie($this->delete('/give')->assertRedirect('/'));
        $this->assertDatabaseMissing('donors', ['name' => 'Zed']);
        $this->get('/give')->assertSee('Make a donor card');
    }
}
