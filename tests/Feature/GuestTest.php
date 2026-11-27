<?php

namespace Tests\Feature;

use App\Models\AssistanceRequest;
use App\Models\FeedbackSubmission;
use App\Models\RestaurantSetting;
use App\Models\RestaurantTable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GuestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        RestaurantTable::create(['number' => '08', 'is_active' => true]);
        RestaurantTable::create(['number' => '09', 'is_active' => false]);
    }

    private function seated(): static
    {
        return $this->withSession(['table_id' => RestaurantTable::where('number', '08')->value('id')]);
    }

    private function ratings(int $value = 5): array
    {
        return array_fill_keys(array_keys(FeedbackSubmission::RATINGS), $value);
    }

    private function submitFeedback(array $extra = [], $test = null)
    {
        $test ??= $this->seated()->withSession(['feedback_token' => 'tok']);

        return $test->post('/feedback', array_merge(['form_token' => 'tok', 'type' => 'compliment'], $this->ratings(), $extra));
    }

    public function test_table_page_and_selection(): void
    {
        $this->get('/table')->assertOk()->assertSee('08')->assertDontSee('>09<', false);
        $this->post('/table', ['number' => '08'])->assertRedirect('/welcome');
        $this->assertNotNull(session('table_id'));
    }

    public function test_unknown_or_inactive_table_is_rejected(): void
    {
        $this->post('/table', ['number' => '99'])->assertSessionHasErrors('number');
        $this->post('/table', ['number' => '09'])->assertSessionHasErrors('number');
        $this->assertNull(session('table_id'));
    }

    public function test_guest_pages_need_a_table(): void
    {
        foreach (['/welcome', '/feedback', '/assist', '/manager', '/done'] as $url) {
            $this->get($url)->assertRedirect('/table');
        }
    }

    public function test_deactivated_table_loses_access(): void
    {
        $this->seated()->get('/welcome')->assertOk();
        RestaurantTable::where('number', '08')->update(['is_active' => false]);
        $this->get('/welcome')->assertRedirect('/table');
    }

    public function test_welcome_and_privacy_render(): void
    {
        $this->seated()->get('/welcome')->assertOk()->assertSee('Table 08');
        $this->get('/privacy')->assertOk();
    }

    public function test_language_switch_translates(): void
    {
        $this->seated()->post('/language', ['locale' => 'fr'])->assertRedirect();
        $this->get('/welcome')->assertSee('Donner votre avis');
        $this->post('/language', ['locale' => 'rw']);
        $this->get('/welcome')->assertSee('Tanga ibitekerezo');
        $this->post('/language', ['locale' => 'xx'])->assertSessionHasErrors('locale');
    }

    public function test_feedback_is_saved_and_confirmation_shown(): void
    {
        $this->submitFeedback(['comments' => 'Lovely evening', 'guest_name' => 'Aline', 'guest_contact' => 'aline@example.com'])->assertRedirect('/done');

        $f = FeedbackSubmission::firstOrFail();
        $this->assertSame('Aline', $f->guest_name);
        $this->assertSame(5, $f->overall_satisfaction);
        $this->assertSame('new', $f->status);
        $this->assertMatchesRegularExpression('/^FB-[A-Z0-9]{6}$/', $f->reference);
        $this->get('/done')->assertOk()->assertSee($f->reference);
    }

    public function test_double_submit_creates_one_record(): void
    {
        $this->submitFeedback();
        $this->post('/feedback', ['form_token' => 'tok', 'type' => 'compliment'] + $this->ratings())->assertRedirect('/done');
        $this->assertSame(1, FeedbackSubmission::count());
    }

    public function test_ratings_are_required_and_limited(): void
    {
        $this->submitFeedback(['food_quality' => 7])->assertSessionHasErrors('food_quality');
        $this->submitFeedback(['cleanliness' => null])->assertSessionHasErrors('cleanliness');
        $this->assertSame(0, FeedbackSubmission::count());
    }

    public function test_complaint_and_suggestion_need_a_message(): void
    {
        $this->submitFeedback(['type' => 'complaint'])->assertSessionHasErrors('comments');
        $this->submitFeedback(['type' => 'suggestion', 'comments' => 'More veg dishes'])->assertRedirect('/done');
    }

    public function test_contact_must_be_email_or_phone(): void
    {
        $this->submitFeedback(['guest_contact' => 'not a contact'])->assertSessionHasErrors('guest_contact');
        $this->submitFeedback(['guest_contact' => '+250 788 123 456'])->assertRedirect('/done');
    }

    public function test_anonymous_drops_name_and_contact(): void
    {
        $this->submitFeedback(['anonymous' => '1', 'guest_name' => 'Aline', 'guest_contact' => 'a@b.rw']);
        $f = FeedbackSubmission::firstOrFail();
        $this->assertNull($f->guest_name);
        $this->assertNull($f->guest_contact);
    }

    public function test_followups_only_kept_for_low_ratings(): void
    {
        $this->submitFeedback([
            'food_quality' => 1, 'followups' => ['food_quality' => 'Cold food', 'cleanliness' => 'Ignored'],
        ]);
        $this->assertSame(['food_quality' => 'Cold food'], FeedbackSubmission::firstOrFail()->followups);
    }

    public function test_photo_is_stored_privately_and_validated(): void
    {
        Storage::fake('local');
        $this->submitFeedback(['photo' => UploadedFile::fake()->image('p.jpg')])->assertRedirect('/done');
        $path = FeedbackSubmission::firstOrFail()->photo_path;
        Storage::disk('local')->assertExists($path);

        $this->submitFeedback(['photo' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])->assertSessionHasErrors('photo');
    }

    public function test_confirmation_is_not_shown_for_another_table(): void
    {
        $other = RestaurantTable::create(['number' => '10', 'is_active' => true]);
        $this->submitFeedback();
        $this->withSession(['table_id' => $other->id])->get('/done')->assertRedirect('/welcome');
    }

    public function test_assistance_request_is_saved(): void
    {
        $this->seated()->post('/assist', ['type' => 'waiter', 'message' => 'Water please'])->assertRedirect('/done');
        $a = AssistanceRequest::firstOrFail();
        $this->assertSame('received', $a->status);
        $this->assertMatchesRegularExpression('/^AR-[A-Z0-9]{6}$/', $a->reference);
        $this->seated()->post('/assist', ['type' => 'nonsense'])->assertSessionHasErrors('type');
    }

    public function test_manager_page_shows_safe_tel_link_only(): void
    {
        RestaurantSetting::current()->update(['manager_phone' => '+250 788 000 111']);
        $this->seated()->get('/manager')->assertSee('tel:+250788000111', false);
        RestaurantSetting::current()->update(['manager_phone' => 'javascript:alert(1)']);
        $this->seated()->get('/manager')->assertDontSee('javascript:', false);
    }
}
