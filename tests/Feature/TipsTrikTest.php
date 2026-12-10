<?php

namespace Tests\Feature;

use App\Models\Tip;
use App\Models\TipAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TipsTrikTest extends TestCase
{
    use RefreshDatabase;

    public function test_free_user_can_view_catalog_and_free_tip_but_not_premium_content(): void
    {
        $user = User::factory()->create(['is_premium' => false]);

        $freeTip = Tip::create([
            'slug' => 'free-tip',
            'title' => 'Trik Gratis',
            'category' => 'TIU',
            'key_takeaway' => 'INTI RAHASIA GRATIS',
            'preview_summary' => 'Ringkasan gratis.',
            'quick_challenge' => [
                'question' => '1+1?',
                'options' => ['1', '2'],
                'correct_option' => '2',
                'feedback' => 'Benar!',
            ],
            'access_level' => 'free',
            'status' => 'published',
        ]);

        $premiumTip = Tip::create([
            'slug' => 'premium-tip',
            'title' => 'Trik Premium',
            'category' => 'TIU',
            'key_takeaway' => 'RAHASIA_PREMIUM_TIDAK_BOLEH_BOCOR',
            'preview_summary' => 'Ringkasan teaser saja.',
            'quick_challenge' => [
                'question' => '2+2?',
                'options' => ['3', '4'],
                'correct_option' => '4',
                'feedback' => 'Benar!',
            ],
            'access_level' => 'premium',
            'status' => 'published',
        ]);

        $this->actingAs($user)
            ->get(route('tips.index'))
            ->assertOk()
            ->assertSee('Trik Gratis')
            ->assertSee('Trik Premium');

        $this->actingAs($user)
            ->get(route('tips.show', $freeTip->slug))
            ->assertOk()
            ->assertSee('INTI RAHASIA GRATIS');

        $this->actingAs($user)
            ->get(route('tips.show', $premiumTip->slug))
            ->assertOk()
            ->assertSee('Ringkasan teaser saja.')
            ->assertDontSee('RAHASIA_PREMIUM_TIDAK_BOLEH_BOCOR');

        $this->actingAs($user)
            ->postJson(route('tips.challenge', $premiumTip->slug), ['selected_option' => '4'])
            ->assertForbidden();
    }

    public function test_premium_user_can_complete_challenge_with_idempotency(): void
    {
        $user = User::factory()->create(['is_premium' => true]);

        $tip = Tip::create([
            'slug' => 'premium-tip-2',
            'title' => 'Trik Premium 2',
            'category' => 'TWK',
            'key_takeaway' => 'Inti TWK',
            'preview_summary' => 'Ringkasan TWK.',
            'quick_challenge' => [
                'question' => 'Sila ke berapa?',
                'options' => ['Sila 1', 'Sila 4'],
                'correct_option' => 'Sila 4',
                'feedback' => 'Tepat!',
            ],
            'access_level' => 'premium',
            'status' => 'published',
        ]);

        $payload = [
            'selected_option' => 'Sila 4',
            'idempotency_key' => 'idem-key-123',
        ];

        $this->actingAs($user)
            ->postJson(route('tips.challenge', $tip->slug), $payload)
            ->assertOk()
            ->assertJson(['is_correct' => true, 'status' => 'dikuasai']);

        // Kirim ulang dengan idempotency_key yang sama tidak boleh membuat attempt duplikat
        $this->actingAs($user)
            ->postJson(route('tips.challenge', $tip->slug), $payload)
            ->assertOk()
            ->assertJson(['is_correct' => true, 'status' => 'dikuasai']);

        $this->assertEquals(1, TipAttempt::where('user_id', $user->id)->count());
    }

    public function test_draft_tip_is_not_accessible_to_regular_user(): void
    {
        $user = User::factory()->create(['is_premium' => true]);

        Tip::create([
            'slug' => 'draft-tip',
            'title' => 'Draft Tip',
            'category' => 'TKP',
            'key_takeaway' => 'Draft',
            'preview_summary' => 'Draft',
            'access_level' => 'free',
            'status' => 'draft',
        ]);

        $this->actingAs($user)
            ->get(route('tips.show', 'draft-tip'))
            ->assertNotFound();
    }
}
