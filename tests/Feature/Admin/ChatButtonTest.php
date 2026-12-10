<?php

use App\Models\Book;
use App\Models\Role;
use App\Models\User;
use App\Services\SiteSettings;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;

beforeEach(function () {
    $this->seed([RoleSeeder::class, PermissionSeeder::class]);
    $this->admin = User::factory()->withRole(Role::SuperAdmin)->create();
});

function chatForm(array $overrides = []): array
{
    return [...['enabled' => '1', 'number' => '01712345678', 'size' => 'lg', 'side' => 'left', 'shape' => 'rounded', 'color' => '#112233', 'glow' => '1', 'devices' => 'all', 'book_message' => '1'], ...$overrides];
}

test('the chat button settings are saved and shape the floating button', function () {
    $this->actingAs($this->admin)->put('/admin/settings/chat-button', chatForm())->assertSessionHasNoErrors();

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('wa.me/8801712345678')->toContain('width: 68px')->toContain('left: 1rem')->toContain('border-radius: 18px')->toContain('#112233')->toContain('chat-fab-glow');
});

test('the chat button can be switched off, uses the contact number when none is set and adds the book name on book pages', function () {
    app(SiteSettings::class)->updateContact(['whatsapp' => '01898765432']);
    $this->actingAs($this->admin)->put('/admin/settings/chat-button', chatForm(['number' => '', 'glow' => '0']))->assertSessionHasNoErrors();

    $book = Book::factory()->create(['title' => ['bn' => 'অঙ্ক খাতা', 'en' => 'Maths Notebook']]);

    $this->get("/books/{$book->slug}")->assertSee('wa.me/8801898765432', false)->assertSee('%E0%A6%85%E0%A6%99%E0%A7%8D%E0%A6%95%20%E0%A6%96%E0%A6%BE%E0%A6%A4%E0%A6%BE', false)->assertDontSee('<span class="chat-fab-glow"', false);

    $this->actingAs($this->admin)->put('/admin/settings/chat-button', chatForm(['enabled' => '0']));
    $this->get('/')->assertDontSee('chat-fab"', false);
});

test('invalid chat button values are rejected', function () {
    $this->actingAs($this->admin)->put('/admin/settings/chat-button', chatForm(['color' => 'red', 'size' => 'huge', 'number' => 'abc']))->assertSessionHasErrors(['color', 'size', 'number']);
});
