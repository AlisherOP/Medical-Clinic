<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\LabTest;
use App\Models\Medicine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_services_page(): void
    {
        $this->get('/services')->assertRedirect(route('login'));
    }

    public function test_services_page_aggregates_real_clinical_catalog_items(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Department::factory()->create(['name' => 'Neurology Unit']);
        LabTest::factory()->create(['test_name' => 'Complete Blood Count']);
        Medicine::factory()->create(['name' => 'Amoxicillin 500mg', 'stock_quantity' => 25]);

        $response = $this->actingAs($user)->get('/services');

        $response->assertOk();
        $response->assertSee('Neurology Unit');
        $response->assertSee('Complete Blood Count');
        $response->assertSee('Amoxicillin 500mg');
        $response->assertViewHas('counts', [
            'all' => 3,
            'departments' => 1,
            'diagnostics' => 1,
            'procedures' => 0,
            'pharmacy' => 1,
        ]);
    }

    public function test_services_can_be_filtered_by_category_and_search_query(): void
    {
        $user = User::factory()->create(['role' => 'receptionist']);
        Department::factory()->create(['name' => 'Cardiology Dept']);
        LabTest::factory()->create(['test_name' => 'Lipid Panel']);
        Medicine::factory()->create(['name' => 'Ibuprofen 400mg', 'stock_quantity' => 0]);

        $catResponse = $this->actingAs($user)->get('/services?category=diagnostics');
        $catResponse->assertOk();
        $catResponse->assertSee('Lipid Panel');
        $catResponse->assertDontSee('Cardiology Dept');
        $catResponse->assertDontSee('Ibuprofen 400mg');

        $searchResponse = $this->actingAs($user)->get('/services?q=Ibuprofen');
        $searchResponse->assertOk();
        $searchResponse->assertSee('Ibuprofen 400mg');
        $searchResponse->assertSee('Out of Stock');
        $searchResponse->assertDontSee('Lipid Panel');
    }
}
