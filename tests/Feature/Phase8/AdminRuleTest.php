<?php

namespace Tests\Feature\Phase8;

use App\Enums\CommissionRuleScope;
use App\Models\CommissionRule;
use Tests\TestCase;

class AdminRuleTest extends TestCase
{
    use CreatesPhase8Data;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPhase5Catalog();
    }

    public function test_super_admin_can_create_a_global_rule(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->post('/admin/commission-rules', [
                'name' => 'Global 12%',
                'scope' => 'global',
                'percentage' => 12,
                'is_active' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('commission_rules', [
            'name' => 'Global 12%',
            'scope' => 'global',
            'percentage' => 12,
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'commission_rule.created']);
    }

    public function test_admin_staff_cannot_create_a_rule(): void
    {
        $staff = $this->staffUser();

        $this->actingAs($staff)
            ->post('/admin/commission-rules', [
                'name' => 'Global 12%',
                'scope' => 'global',
                'percentage' => 12,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('commission_rules', 0);
    }

    public function test_super_admin_can_update_a_rule_and_it_is_audit_logged(): void
    {
        $admin = $this->adminUser();
        $rule = $this->globalRule(10);

        $this->actingAs($admin)
            ->put("/admin/commission-rules/{$rule->id}", [
                'name' => 'Global 15%',
                'scope' => 'global',
                'percentage' => 15,
                'is_active' => true,
            ])
            ->assertRedirect();

        $this->assertSame('15.00', (string) $rule->fresh()->percentage);
        $this->assertDatabaseHas('audit_logs', ['action' => 'commission_rule.updated']);
    }

    public function test_percentage_above_100_is_rejected(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->post('/admin/commission-rules', [
                'name' => 'Impossible',
                'scope' => 'global',
                'percentage' => 150,
            ])
            ->assertSessionHasErrors('percentage');

        $this->assertDatabaseCount('commission_rules', 0);
    }

    public function test_category_scope_without_a_category_is_rejected(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->post('/admin/commission-rules', [
                'name' => 'Category rule with no category',
                'scope' => 'category',
                'percentage' => 10,
            ])
            ->assertSessionHasErrors('occupation_category_id');

        $this->assertDatabaseCount('commission_rules', 0);
    }

    public function test_seeder_creates_no_active_rule(): void
    {
        // The business decision is still open: the seeder must never
        // invent an active percentage. It creates one explicit UNSET
        // row (0%, inactive) so the finance page shows the state.
        $this->seed(\Database\Seeders\CommissionRuleSeeder::class);

        $this->assertSame(0, CommissionRule::where('is_active', true)->count());

        $rule = CommissionRule::firstOrFail();
        $this->assertSame('0.00', (string) $rule->percentage);
        $this->assertFalse($rule->is_active);
        $this->assertSame('global', $rule->scope->value);
    }
}
