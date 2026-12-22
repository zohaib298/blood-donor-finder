<?php

namespace Tests\Feature;

use App\Models\BloodRequest;
use App\Models\Donor;
use App\Support\Dispatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactTest extends TestCase
{
    use RefreshDatabase;

    private const ABOUT = ['group' => 'B+', 'place' => 'Lahore|Gulberg'];

    private function keep($response)
    {
        foreach (['bdf_chats', 'bdf_visitor2'] as $name) {
            if ($cookie = $response->getCookie($name)) {
                $this->withCookie($name, $cookie->getValue());
            }
        }

        return $response;
    }

    private function url(Donor $d): string
    {
        return "/contact/{$d->key}?".http_build_query(self::ABOUT);
    }

    public function test_number_appears_only_after_the_donor_agrees(): void
    {
        $this->freezeSecond();
        $d = Donor::factory()->create();
        $this->get('/donors?'.http_build_query(self::ABOUT))->assertSee('Contact '.$d->name)->assertDontSee('Messages');
        $this->get($this->url($d))->assertOk()->assertSee('B positive blood for a patient near Gulberg')->assertDontSee('shared their number');

        $this->keep($this->post("/contact/{$d->key}", [...self::ABOUT, 'message' => 'Please <b>help</b>'])->assertRedirect("/contact/{$d->key}"));
        $this->get("/contact/{$d->key}")->assertSee('Please <b>help</b>')->assertSee('data-waiting="1"', false)->assertDontSee('shared their number')->assertDontSee('Send message');

        $this->travel(6)->seconds();
        $this->get("/contact/{$d->key}")->assertSee('data-waiting="0"', false)->assertSee('shared their number')->assertSee('WhatsApp '.str($d->name)->before(' '));
        $this->get('/messages')->assertSee($d->name);
    }

    public function test_conversation_has_a_limit(): void
    {
        $d = Donor::factory()->create();
        foreach (range(1, 5) as $n) {
            $this->keep($this->post("/contact/{$d->key}", [...self::ABOUT, 'message' => "Message number {$n}"]));
            $this->travel(7)->seconds();
        }
        $this->get("/contact/{$d->key}")->assertSee('Message number 3')->assertDontSee('Message number 4')->assertDontSee('Send message');
    }

    public function test_cookie_stays_small_enough_for_browsers(): void
    {
        foreach (Donor::factory()->count(12)->create() as $d) {
            $r = $this->keep($this->post("/contact/{$d->key}", [...self::ABOUT, 'message' => str_repeat('خون ', 74)])->assertRedirect());
        }
        $raw = $r->getCookie('bdf_chats')->getValue();
        $this->assertLessThan(3900, strlen(rawurlencode(encrypt($raw, false))));
        $this->get('/messages')->assertOk()->assertSee($d->name);
    }

    public function test_unsuitable_donors_cannot_be_contacted(): void
    {
        $this->get($this->url(Donor::factory()->create(['blood_group' => 'A+'])))->assertNotFound();
        $this->get($this->url(Donor::factory()->create(['last_donated_on' => today()->subDays(10)])))->assertNotFound();
        $this->get($this->url(Donor::factory()->create(['visitor' => 'someone-else'])))->assertNotFound();
        $this->get('/contact/'.Donor::factory()->create()->key)->assertNotFound();
        $this->post('/contact/'.Donor::factory()->create()->key, [...self::ABOUT, 'message' => ''])->assertSessionHasErrors('message');
    }

    public function test_confirmed_donor_can_be_contacted_straight_away(): void
    {
        $this->freezeSecond();
        Donor::factory()->count(4)->create();
        $this->keep($this->post('/ask', [...self::ABOUT, 'hospital' => 'Sample Hospital', 'units' => 1, 'needed' => 'now']));
        $r = BloodRequest::firstOrFail();
        $this->travel(6)->seconds();
        $donor = (new Dispatch($r))->asked[0]['donor'];
        $this->keep($this->post("/ask/{$r->token}/confirm", ['donor' => $donor->key]));

        $this->get("/ask/{$r->token}")->assertSee("/contact/{$donor->key}", false);
        $this->get("/contact/{$donor->key}")->assertOk()->assertSee('shared their number')->assertSee('Sample Hospital');
    }
}
