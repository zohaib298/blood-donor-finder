<?php

namespace Tests\Feature;

use App\Models\Donor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DonorSearchTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/donors?group=B%2B&place=Lahore%7CGulberg';

    public function test_every_page_says_donors_are_made_up_and_gives_a_real_number(): void
    {
        foreach (['/', '/ask', '/give', self::URL] as $url) {
            $this->get($url)->assertOk()->assertSee('Every donor here is made up')->assertSee('tel:1030');
        }
    }

    public function test_nearest_same_group_first_then_matching_groups_and_never_unsafe_ones(): void
    {
        Donor::factory()->create(['name' => 'Far Same', 'area' => 'Bahria Town', 'lat' => 31.3814, 'lng' => 74.1863]);
        Donor::factory()->create(['name' => 'Near Same']);
        Donor::factory()->create(['name' => 'O Neg', 'blood_group' => 'O-']);
        Donor::factory()->create(['name' => 'Unsafe A', 'blood_group' => 'A+']);

        $this->get(self::URL)->assertSeeInOrder(['Within 3 km', 'Near Same', 'More than 8 km', 'Far Same', 'Other groups that can match', 'O Neg'])->assertDontSee('Unsafe A');
    }

    public function test_resting_paused_and_other_visitors_donors_are_not_offered(): void
    {
        Donor::factory()->create(['name' => 'Resting R', 'last_donated_on' => today()->subDays(83)]);
        Donor::factory()->create(['name' => 'Rested R', 'last_donated_on' => today()->subDays(84)]);
        Donor::factory()->create(['name' => 'Paused P', 'paused' => true]);
        Donor::factory()->create(['name' => 'Private V', 'visitor' => 'someone-else']);

        $this->get(self::URL)->assertSee('Rested R')->assertDontSee('Resting R')->assertDontSee('Paused P')->assertDontSee('Private V')
            ->assertSee('1 more is resting');
    }

    public function test_islamabad_and_rawalpindi_share_donors(): void
    {
        Donor::factory()->create(['name' => 'Pindi Donor', 'city' => 'Rawalpindi', 'area' => 'Faizabad', 'lat' => 33.6622, 'lng' => 73.0834]);
        Donor::factory()->create(['name' => 'Lahore Donor']);

        $this->get('/donors?group=B%2B&place=Islamabad%7CI-8')->assertSee('Pindi Donor')->assertDontSee('Lahore Donor');
    }

    public function test_bad_input_is_sent_back(): void
    {
        $this->from('/')->get('/donors?group=C%2B&place=Paris')->assertRedirect('/')->assertSessionHasErrors(['group', 'place']);
    }
}
