<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactTest extends TestCase
{
    use RefreshDatabase;

    private array $valid = [
        'name' => 'Asha Verma', 'email' => 'asha@example.com', 'phone' => '+91 98765 43210',
        'subject' => 'Bulk order', 'message' => 'Need 200 bottles with our logo.',
    ];

    public function test_about_and_contact_pages_render(): void
    {
        $this->get('/about-us')->assertOk();
        $this->get('/contact-us')->assertOk()->assertSee('name="message"', false);
    }

    public function test_customer_can_send_a_message(): void
    {
        $this->post('/contact-us', $this->valid)->assertRedirect(route('contact'))->assertSessionHas('contact_sent');

        $message = ContactMessage::firstOrFail();
        $this->assertSame('Bulk order', $message->subject);
        $this->assertNull($message->read_at);
        $this->assertNotNull($message->ip_address);
    }

    public function test_message_validation(): void
    {
        $this->post('/contact-us', ['email' => 'not-an-email', 'phone' => 'call me'])
            ->assertSessionHasErrorsIn('contact', ['name', 'email', 'phone', 'message']);
        $this->assertSame(0, ContactMessage::count());
    }

    public function test_honeypot_drops_bot_messages(): void
    {
        $this->post('/contact-us', $this->valid + ['website' => 'http://spam.example'])->assertSessionHas('contact_sent');
        $this->assertSame(0, ContactMessage::count());
    }

    public function test_admin_reads_and_deletes_messages(): void
    {
        $admin = User::factory()->admin()->create();
        $message = ContactMessage::create($this->valid);

        $this->actingAs($admin)->get('/admin/messages')->assertOk()->assertSee('Asha Verma');
        $this->actingAs($admin)->get('/admin/messages?status=unread')->assertSee('Asha Verma');
        $this->actingAs($admin)->get('/admin/messages?q=nobody')->assertDontSee('Asha Verma');

        $this->actingAs($admin)->get(route('admin.messages.show', $message))->assertOk()->assertSee('Need 200 bottles');
        $this->assertNotNull($message->fresh()->read_at);
        $this->actingAs($admin)->get('/admin/messages?status=unread')->assertDontSee('Asha Verma');

        $this->actingAs($admin)->delete(route('admin.messages.destroy', $message))->assertRedirect(route('admin.messages.index'));
        $this->assertModelMissing($message);
    }

    public function test_vendors_cannot_see_messages(): void
    {
        $message = ContactMessage::create($this->valid);

        $this->actingAs(User::factory()->create())->get('/admin/messages')->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route('admin.messages.show', $message))->assertForbidden();
    }
}
