<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FormComponentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_reusable_form_components_keep_their_name_attribute(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('tickets.create'))
            ->assertOk()
            // x-input
            ->assertSee('name="title"', false)
            // x-textarea
            ->assertSee('name="description"', false)
            // x-select
            ->assertSee('name="service_unit_id"', false)
            ->assertSee('name="priority"', false);
    }

    public function test_anonymous_report_form_fields_have_name_attributes(): void
    {
        $this->get(route('anonymous.create'))
            ->assertOk()
            ->assertSee('name="title"', false)
            ->assertSee('name="description"', false)
            ->assertSee('name="contact_email"', false);
    }
}
