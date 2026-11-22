<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The ticket status only accepts the choices of the status form (Ticket::STATUSES).
 * Any other value is rejected with a validation message and the ticket is left
 * unchanged; the form and the list filter use the same list.
 */
class TicketStatusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.env' => 'local']);
        Storage::fake('local');
        Storage::fake('public');
    }

    private function user(string $role = 'Peserta'): User
    {
        return User::factory()->create([
            'role' => $role,
            'status' => 'Aktif',
            'type' => 'Pelaku Usaha',
            'phone_number' => '08'.random_int(1000000000, 9999999999),
            'nik' => (string) random_int(1000000000000000, 9999999999999999),
        ])->fresh();
    }

    private function as(User $user)
    {
        return $this->withSession([
            'id' => $user->id,
            'name' => $user->name,
            'role' => $user->role,
            'session_version' => (int) $user->session_version,
        ]);
    }

    private function ticket(array $attributes = []): Ticket
    {
        return Ticket::create(array_merge([
            'user_id' => $this->user()->id,
            'code' => strtoupper(substr(md5(uniqid('', true)), 0, 8)),
            'subject' => 'Bantuan',
            'description' => 'Tolong dibantu',
            'status' => 'OPEN',
        ], $attributes));
    }

    public function test_the_statuses_are_the_choices_of_the_form()
    {
        $this->assertSame(['OPEN', 'ON_PROCESS', 'DONE'], Ticket::STATUSES);
        $this->assertSame(['OPEN' => 'OPEN', 'ON_PROCESS' => 'ON_PROCESS', 'DONE' => 'DONE'], Ticket::statusOptions());
    }

    public function test_an_administrator_can_set_each_valid_status()
    {
        $admin = $this->user('Admin');
        $ticket = $this->ticket();

        foreach (['ON_PROCESS', 'DONE'] as $status) {
            $this->as($admin)->post('/ticket/update_status', ['id' => $ticket->id, 'status' => $status, 'respond' => 'Ditindaklanjuti'])
                ->assertSessionHasNoErrors()->assertRedirect(url('ticket/list'));

            $fresh = $ticket->fresh();
            $this->assertSame($status, $fresh->status);
            $this->assertSame('Ditindaklanjuti', $fresh->respond);
            $this->assertNotNull($fresh->respond_at);
            $this->assertSame((string) $admin->id, (string) $fresh->admin_id);
        }

        // Back to OPEN clears the responder, as before.
        $this->as($admin)->post('/ticket/update_status', ['id' => $ticket->id, 'status' => 'OPEN', 'respond' => 'Dibuka lagi'])
            ->assertSessionHasNoErrors()->assertRedirect(url('ticket/list'));
        $fresh = $ticket->fresh();
        $this->assertSame('OPEN', $fresh->status);
        $this->assertNull($fresh->respond_at);
        $this->assertNull($fresh->admin_id);
    }

    public static function invalidStatuses(): array
    {
        return [
            'unknown' => ['CLOSED'],
            'lower case' => ['done'],
            'markup' => ['<b>DONE</b>'],
            'list filter value' => ['ALL'],
            'array' => [['DONE']],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('invalidStatuses')]
    public function test_an_invalid_status_is_rejected_and_the_ticket_is_unchanged($status)
    {
        $responder = $this->user('Admin');
        $ticket = $this->ticket([
            'status' => 'ON_PROCESS',
            'respond' => 'Sedang dicek',
            'respond_at' => '2026-11-01 08:00:00',
            'admin_id' => $responder->id,
        ]);
        $before = $ticket->fresh()->only(['status', 'respond', 'respond_at', 'admin_id', 'updated_at']);

        $this->as($this->user('Super Admin'))
            ->from('/ticket/edit_status?id='.$ticket->id)
            ->post('/ticket/update_status', ['id' => $ticket->id, 'status' => $status, 'respond' => 'Diubah'])
            ->assertRedirect('/ticket/edit_status?id='.$ticket->id)
            ->assertSessionHasErrors(['status' => 'Status tidak valid.']);

        $this->assertEquals($before, $ticket->fresh()->only(['status', 'respond', 'respond_at', 'admin_id', 'updated_at']));
    }

    public function test_an_empty_status_is_still_required()
    {
        $ticket = $this->ticket();

        $this->as($this->user('Admin'))->post('/ticket/update_status', ['id' => $ticket->id, 'status' => '', 'respond' => 'x'])
            ->assertSessionHasErrors(['status' => 'Wajib diisi!']);
        $this->assertSame('OPEN', $ticket->fresh()->status);
    }

    public function test_participants_still_cannot_change_the_status()
    {
        $ticket = $this->ticket();

        $this->as($this->user())->post('/ticket/update_status', ['id' => $ticket->id, 'status' => 'DONE'])->assertForbidden();
        $this->assertSame('OPEN', $ticket->fresh()->status);
    }

    public function test_the_status_form_and_the_list_filter_offer_the_same_statuses()
    {
        $admin = $this->user('Admin');
        $ticket = $this->ticket();

        $form = $this->as($admin)->get('/ticket/edit_status?id='.$ticket->id)->assertOk();
        $list = $this->as($admin)->get('/ticket/list')->assertOk();
        foreach (Ticket::STATUSES as $status) {
            $form->assertSee('value="'.$status.'"', false);
            $list->assertSee('value="'.$status.'"', false);
        }
        $list->assertSee('value="ALL"', false);
    }
}
