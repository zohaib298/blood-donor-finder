<?php

namespace Tests\Feature;

use App\Models\BloodRequest;
use App\Models\Donor;
use App\Support\Replies;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RequestFlowTest extends TestCase
{
    use RefreshDatabase;

    private const FORM = ['group' => 'B+', 'place' => 'Lahore|Gulberg', 'hospital' => 'Sample Hospital, Ward 3', 'units' => 1, 'needed' => 'now'];

    /** Carry the visitor cookie from one response into the following requests. */
    private function keepCookie($response)
    {
        $this->withCookie('bdf_visitor', $response->getCookie('bdf_visitor')->getValue());

        return $response;
    }

    public function test_ask_wait_confirm(): void
    {
        $this->freezeSecond();
        Donor::factory()->count(4)->create();
        $this->keepCookie($this->post('/ask', self::FORM)->assertRedirect());
        $r = BloodRequest::firstOrFail();

        $this->get("/ask/{$r->token}")->assertOk()->assertSee('3 donors asked, 0 answered');
        $first = Replies::asked($r)->first();
        $this->post("/ask/{$r->token}/confirm", ['donor' => $first->key])->assertStatus(422);

        $this->travel(6)->seconds();
        $this->get("/ask/{$r->token}/replies")->assertSee('3 donors asked, 1 answered');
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

    public function test_only_compatible_donors_are_asked_same_group_first(): void
    {
        Donor::factory()->create(['blood_group' => 'O-']);
        Donor::factory()->create(['blood_group' => 'A+']);
        Donor::factory()->create(['blood_group' => 'B+', 'lat' => 31.38, 'lng' => 74.18]);

        $this->assertSame(['B+', 'O-'], Replies::asked(BloodRequest::factory()->create())->pluck('blood_group')->all());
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
