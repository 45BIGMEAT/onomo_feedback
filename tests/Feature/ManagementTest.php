<?php

namespace Tests\Feature;

use App\Models\AssistanceRequest;
use App\Models\FeedbackSubmission;
use App\Models\RestaurantTable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function user(string $role, bool $active = true, ?string $email = null): User
    {
        $u = new User(['name' => ucfirst($role), 'email' => $email ?? "$role@example.com", 'password' => 'Password123']);
        $u->forceFill(['role' => $role, 'is_active' => $active])->save();

        return $u;
    }

    private function feedback(array $over = []): FeedbackSubmission
    {
        $table = RestaurantTable::firstOrCreate(['number' => '01'], ['is_active' => true]);

        return FeedbackSubmission::create($over + [
            'reference' => 'FB-'.strtoupper(substr(md5(uniqid()), 0, 6)), 'restaurant_table_id' => $table->id,
            'type' => 'compliment', 'food_quality' => 5, 'staff_friendliness' => 5, 'staff_responsiveness' => 5,
            'waiting_time' => 5, 'cleanliness' => 5, 'overall_satisfaction' => 5, 'status' => 'new', 'locale' => 'en',
            'guest_name' => 'Secret Guest', 'guest_contact' => 'guest@example.com',
        ]);
    }

    public function test_visitors_are_sent_to_login(): void
    {
        foreach (['/management', '/management/feedback', '/management/assistance', '/management/staff', '/management/settings'] as $url) {
            $this->get($url)->assertRedirect('/management/login');
        }
        $this->get('/management/login')->assertOk();
    }

    public function test_login_logout_and_failures(): void
    {
        $this->user('staff');
        $this->post('/management/login', ['email' => 'staff@example.com', 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => 'These credentials do not match an active account.']);
        $this->post('/management/login', ['email' => 'staff@example.com', 'password' => 'Password123'])->assertRedirect('/management');
        $this->assertAuthenticated();
        $this->post('/management/logout')->assertRedirect('/management/login');
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login_or_continue(): void
    {
        $this->user('manager', false, 'off@example.com');
        $this->post('/management/login', ['email' => 'off@example.com', 'password' => 'Password123'])->assertSessionHasErrors('email');

        $u = $this->user('manager');
        $this->actingAs($u)->get('/management')->assertOk();
        $u->forceFill(['is_active' => false])->save();
        $this->get('/management')->assertRedirect('/management/login');
        $this->assertGuest();
    }

    public function test_dashboard_shows_statistics_and_no_cache(): void
    {
        $this->feedback(['overall_satisfaction' => 1]);
        $this->feedback();
        $r = $this->actingAs($this->user('manager'))->get('/management')->assertOk();
        $r->assertSee('Total feedback')->assertSee('Needs attention');
        $this->assertStringContainsString('no-store', $r->headers->get('Cache-Control'));
        $this->get('/management?range=7')->assertOk();
    }

    public function test_staff_can_view_feedback_but_not_contact_or_status(): void
    {
        $f = $this->feedback();
        $this->actingAs($this->user('staff'))->get("/management/feedback/{$f->id}")
            ->assertOk()->assertDontSee('Secret Guest')->assertDontSee('guest@example.com');
        $this->patch("/management/feedback/{$f->id}", ['status' => 'resolved'])->assertForbidden();
        $this->assertSame('new', $f->fresh()->status);
    }

    public function test_manager_sees_contact_and_changes_status(): void
    {
        $f = $this->feedback();
        $this->actingAs($this->user('manager'))->get("/management/feedback/{$f->id}")->assertSee('Secret Guest')->assertSee('guest@example.com');
        $this->patch("/management/feedback/{$f->id}", ['status' => 'resolved'])->assertRedirect();
        $this->assertSame('resolved', $f->fresh()->status);
        $this->patch("/management/feedback/{$f->id}", ['status' => 'bogus'])->assertSessionHasErrors('status');
    }

    public function test_feedback_filters_and_search(): void
    {
        $this->feedback(['reference' => 'FB-AAAAAA', 'type' => 'complaint', 'comments' => 'cold soup']);
        $this->feedback(['reference' => 'FB-BBBBBB']);
        $this->actingAs($this->user('manager'))->get('/management/feedback?type=complaint')->assertSee('FB-AAAAAA')->assertDontSee('FB-BBBBBB');
        $this->get('/management/feedback?q=BBBBBB')->assertSee('FB-BBBBBB')->assertDontSee('FB-AAAAAA');
        $this->get('/management/feedback?q=%25')->assertOk();
    }

    public function test_photo_is_only_served_to_signed_in_staff(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('feedback/p.jpg', 'img');
        $f = $this->feedback(['photo_path' => 'feedback/p.jpg']);
        $this->get("/management/feedback/{$f->id}/photo")->assertRedirect('/management/login');
        $this->actingAs($this->user('staff'))->get("/management/feedback/{$f->id}/photo")->assertOk();
    }

    public function test_every_role_can_update_assistance(): void
    {
        $table = RestaurantTable::create(['number' => '02', 'is_active' => true]);
        $a = AssistanceRequest::create(['reference' => 'AR-AAAAAA', 'restaurant_table_id' => $table->id, 'type' => 'waiter', 'status' => 'received']);
        $this->actingAs($this->user('staff'))->get('/management/assistance')->assertOk()->assertSee('AR-AAAAAA');
        $this->patch("/management/assistance/{$a->id}", ['status' => 'done'])->assertRedirect();
        $this->assertSame('done', $a->fresh()->status);
    }

    public function test_only_administrators_reach_staff_and_settings(): void
    {
        foreach (['staff', 'manager'] as $role) {
            $this->actingAs($this->user($role, true, "$role@x.com"));
            $this->get('/management/staff')->assertForbidden();
            $this->get('/management/settings')->assertForbidden();
            $this->post('/management/staff', [])->assertForbidden();
        }
        $this->actingAs($this->user('administrator'));
        $this->get('/management/staff')->assertOk();
        $this->get('/management/settings')->assertOk();
    }

    public function test_administrator_creates_staff_with_role_not_mass_assignable(): void
    {
        $this->actingAs($this->user('administrator'))->post('/management/staff', [
            'name' => 'New Person', 'email' => 'new@example.com', 'role' => 'manager', 'password' => 'Longpassword12',
        ])->assertRedirect('/management/staff');
        $u = User::where('email', 'new@example.com')->firstOrFail();
        $this->assertSame('manager', $u->role);
        $this->assertTrue($u->is_active);
        $this->assertTrue(Hash::check('Longpassword12', $u->password));

        $this->post('/management/staff', ['name' => 'X', 'email' => 'x@example.com', 'role' => 'manager', 'password' => 'short'])->assertSessionHasErrors('password');
        $this->post('/management/staff', ['name' => 'X', 'email' => 'x@example.com', 'role' => 'owner', 'password' => 'Longpassword12'])->assertSessionHasErrors('role');
    }

    public function test_admin_cannot_lock_themselves_out(): void
    {
        $admin = $this->user('administrator');
        $this->actingAs($admin)->put("/management/staff/{$admin->id}", ['name' => 'A', 'email' => $admin->email, 'role' => 'staff', 'is_active' => '1'])->assertSessionHasErrors('role');
        $this->put("/management/staff/{$admin->id}", ['name' => 'A', 'email' => $admin->email, 'role' => 'administrator'])->assertSessionHasErrors('role');
        $this->assertSame('administrator', $admin->fresh()->role);
        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_deactivating_staff_ends_their_sessions(): void
    {
        $admin = $this->user('administrator');
        $staff = $this->user('staff');
        DB::table('sessions')->insert(['id' => 's1', 'user_id' => $staff->id, 'payload' => '', 'last_activity' => time()]);
        $this->actingAs($admin)->put("/management/staff/{$staff->id}", ['name' => 'S', 'email' => $staff->email, 'role' => 'staff'])->assertRedirect('/management/staff');
        $this->assertFalse($staff->fresh()->is_active);
        $this->assertDatabaseMissing('sessions', ['id' => 's1']);
    }

    public function test_settings_are_validated_and_saved(): void
    {
        $this->actingAs($this->user('administrator'));
        $this->put('/management/settings', ['manager_phone' => 'abc'])->assertSessionHasErrors('manager_phone');
        $this->put('/management/settings', ['manager_phone' => '+250 788 000 111', 'privacy_notice' => 'Hello'])->assertRedirect();
        $this->assertDatabaseHas('restaurant_settings', ['manager_phone' => '+250 788 000 111']);
    }
}
