<?php

namespace Tests\Feature;

use App\Models\BloodRequest;
use App\Models\Donor;
use App\Support\Shortages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardAndApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_shortage_levels(): void
    {
        BloodRequest::factory()->create(['blood_group' => 'O-', 'units' => 1]);
        $status = fn () => collect(Shortages::table())->firstWhere('region', 'Lahore')['cells']['O-']['status'];

        Donor::factory()->count(2)->create(['blood_group' => 'O-']);
        $this->assertSame('short', $status());
        Donor::factory()->create(['blood_group' => 'O-']);
        $this->assertSame('tight', $status());
        Donor::factory()->count(3)->create(['blood_group' => 'O-']);
        $this->assertSame('enough', $status());
        Donor::factory()->count(5)->create(['blood_group' => 'O+']); // cannot give to O negative
        $this->assertSame(6, collect(Shortages::table())->firstWhere('region', 'Lahore')['cells']['O-']['ready']);
    }

    public function test_every_resting_donor_is_counted_once_in_the_forecast(): void
    {
        foreach ([0, 1, 40, 83] as $days) {
            Donor::factory()->create(['last_donated_on' => today()->subDays($days)]);
        }
        Donor::factory()->create(['last_donated_on' => today()->subDays(84)]);

        $this->assertSame(4, array_sum(array_column(Shortages::returning(), 'n')));
        $this->get('/dashboard')->assertOk()->assertSee('4 are resting');
    }

    public function test_api_ranks_donors_and_hides_names(): void
    {
        Donor::factory()->create(['name' => 'Secret S.', 'reply_rate' => 50]);
        Donor::factory()->create(['reply_rate' => 100]);
        Donor::factory()->create(['blood_group' => 'O-', 'reply_rate' => 100]);

        $res = $this->getJson('/api/v1/donors?group=B%2B&place=Lahore%7CGulberg')->assertOk()->assertJsonPath('total', 3)
            ->assertJsonPath('data.0.match', 100)->assertJsonPath('data.1.match', 88)->assertJsonPath('data.2.blood_group', 'O-');
        $this->assertStringNotContainsString('Secret', $res->getContent());
        $this->getJson('/api/v1/donors?group=Z')->assertStatus(422);
    }

    public function test_api_helpers(): void
    {
        $this->getJson('/api/v1/compatibility/O-')->assertJsonPath('can_receive_from', ['O-'])->assertJsonCount(8, 'can_give_to');
        $this->getJson('/api/v1/hospitals?q=shifa')->assertOk()->assertJsonFragment(['name' => 'Shifa International Hospital', 'place' => 'Islamabad|H-8']);
        $this->postJson('/api/v1/read-message', ['message' => 'need B+ 2 bags'])->assertExactJson(['group' => 'B+', 'units' => 2, 'hospital' => null, 'place' => null, 'needed' => null]);
        $this->get('/developers')->assertOk();
    }

    public function test_the_interface_is_english_only(): void
    {
        foreach (['/', '/ask', '/give', '/dashboard', '/developers', '/donors?group=B%2B&place=Lahore%7CGulberg'] as $url) {
            $this->assertDoesNotMatchRegularExpression('/[\x{0600}-\x{06FF}]/u', $this->get($url)->assertOk()->getContent(), $url);
        }
    }
}
