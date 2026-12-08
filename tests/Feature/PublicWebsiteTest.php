<?php

use App\Data\SibhnContent;

test('all primary public pages render successfully', function (string $uri, string $expectedText) {
    $response = $this->get($uri);

    $response->assertStatus(200);
    $response->assertSeeText($expectedText);
})->with([
    'home' => ['/', 'Building a Better Humanity, One Community at a Time.'],
    'about' => ['/about', '8543930'],
    'programmes index' => ['/programmes', 'Humanitarian Assistance and Social Welfare'],
    'impact' => ['/impact', 'Awoja Community, Bende LGA'],
    'stories index' => ['/stories', 'Ndoru'],
    'get involved' => ['/get-involved', 'Become a Partner'],
    'contact' => ['/contact', 'No. 5 Area 5, Agbama Housing Estate'],
]);

test('homepage includes static typewriter fallback, rotating phrases, and scroll motion hooks', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
    $response->assertSeeText('Building stronger communities.');
    $response->assertSee('sibhnTypewriter', false);
    $response->assertSee('data-reveal', false);
    $response->assertSee('data-counter', false);
    $response->assertSee('data-parallax', false);
    $response->assertSee('images/logo.png', false);
    expect(file_exists(public_path('images/logo.png')))->toBeTrue();

    // Official logo appears in admin login screen with object-contain and 500x500 aspect preservation
    $this->get(route('admin.login'))
        ->assertOk()
        ->assertSee('images/logo.png', false)
        ->assertSee('object-contain', false);
});

test('all programme detail routes render and unknown slug returns 404', function () {
    foreach (SibhnContent::programmes() as $programme) {
        $this->get('/programmes/'.$programme['slug'])
            ->assertStatus(200)
            ->assertSeeText($programme['title']);
    }

    $this->get('/programmes/non-existent-programme')->assertStatus(404);
});

test('all story detail routes render and unknown slug returns 404', function () {
    foreach (SibhnContent::stories() as $story) {
        $this->get('/stories/'.$story['slug'])
            ->assertStatus(200)
            ->assertSeeText($story['title']);
    }

    $this->get('/stories/non-existent-story')->assertStatus(404);
});

test('contact form validates required fields and accepts valid submissions', function () {
    $this->post('/contact', [])
        ->assertSessionHasErrors(['full_name', 'phone', 'subject', 'message']);

    $response = $this->post('/contact', [
        'full_name' => 'Adaobi Okafor',
        'organisation' => 'Umuahia Civic Partners',
        'phone' => '08030000000',
        'reply_email' => 'adaobi@example.org',
        'subject' => 'Partnership & Institutional Collaboration',
        'message' => 'We would like to discuss collaborating on a community health outreach.',
    ]);

    $response->assertRedirect(route('contact'));
    $response->assertSessionHas('contact_status');
});

test('contact form honeypot silently discards bot submissions without errors', function () {
    $response = $this->post('/contact', [
        'website' => 'https://spam.example.com',
    ]);

    $response->assertRedirect(route('contact'));
    $response->assertSessionHas('contact_status');
});
