<?php

namespace Tests\Feature\Shop;

use Tests\TestCase;

class ShopAiTest extends TestCase
{
    public function test_beginner_reading_explains_the_jargon(): void
    {
        $response = $this->postJson(route('shop.explain', 'velo-gravel-grvl-af-apex'), ['level' => 'beginner'])
            ->assertOk()
            ->assertJsonPath('level', 'beginner');

        $this->assertStringContainsString('freins à disque (', (string) $response->json('text'));
    }

    public function test_expert_reading_keeps_the_technical_text(): void
    {
        $response = $this->postJson(route('shop.explain', 'velo-gravel-grvl-af-apex'), ['level' => 'expert'])
            ->assertOk();

        $this->assertStringContainsString('SRAM Apex XPLR 1x12', (string) $response->json('text'));
        $this->assertStringNotContainsString('sans chambre à air', (string) $response->json('text'));
    }

    public function test_reviews_are_ranked_for_the_level_and_stay_flagged_as_demo(): void
    {
        $response = $this->postJson(route('shop.explain', 'chaussettes-rs-100-lot-de-3'), ['level' => 'expert'])
            ->assertOk()
            ->assertJsonCount(3, 'reviews');

        foreach ($response->json('reviews') as $review) {
            $this->assertTrue($review['demo']);
        }
    }

    public function test_unknown_level_is_rejected(): void
    {
        $this->postJson(route('shop.explain', 'chaussettes-rs-100-lot-de-3'), ['level' => 'oracle'])
            ->assertUnprocessable();
    }

    public function test_unknown_product_is_not_found(): void
    {
        $this->postJson(route('shop.explain', 'gourde-cameleon'))->assertNotFound();
    }
}
