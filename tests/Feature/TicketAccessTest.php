<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Ticket actions are limited by role and ownership: export is for Admin/Super
 * Admin only; edit, update and delete are for the creator of the ticket only
 * (administrators use edit_status/update_status). Another user's ticket is a
 * 404, the same as an unknown ID.
 */
class TicketAccessTest extends TestCase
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

    private function ticketOf(User $owner, string $subject = 'Bantuan'): Ticket
    {
        return Ticket::create([
            'user_id' => $owner->id,
            'code' => strtoupper(substr(md5($subject.$owner->id), 0, 8)),
            'subject' => $subject,
            'description' => 'Tolong dibantu',
            'status' => 'OPEN',
        ]);
    }

    public function test_export_is_only_for_administrators()
    {
        $this->ticketOf($this->user());

        $this->get('/ticket/export')->assertRedirect();
        $this->as($this->user('Peserta'))->get('/ticket/export')->assertForbidden();

        foreach (['Admin', 'Super Admin'] as $role) {
            $response = $this->as($this->user($role))->get('/ticket/export');
            $response->assertOk();
            $this->assertStringContainsString('Data Tiket Pelaporan', (string) $response->headers->get('content-disposition'));
        }
    }

    public function test_a_participant_cannot_open_update_or_delete_another_participants_ticket()
    {
        $owner = $this->user();
        $other = $this->user();
        $ticket = $this->ticketOf($owner);

        $this->as($other)->get('/ticket/edit?id='.$ticket->id)->assertNotFound();
        $this->as($other)->post('/ticket/update', ['id' => $ticket->id, 'subject' => 'Diubah', 'description' => 'Diubah'])->assertNotFound();
        $this->as($other)->post('/ticket/delete', ['id' => getEncryptId($ticket->id)])->assertNotFound();

        $fresh = $ticket->fresh();
        $this->assertSame('Bantuan', $fresh->subject);
        $this->assertSame('Tolong dibantu', $fresh->description);
        $this->assertNull($fresh->deleted_at);
    }

    public function test_administrators_use_the_status_actions_instead_of_edit_update_and_delete()
    {
        $ticket = $this->ticketOf($this->user());

        foreach (['Admin', 'Super Admin'] as $role) {
            $admin = $this->user($role);
            $this->as($admin)->get('/ticket/edit?id='.$ticket->id)->assertNotFound();
            $this->as($admin)->post('/ticket/update', ['id' => $ticket->id, 'subject' => 'Diubah', 'description' => 'Diubah'])->assertNotFound();
            $this->as($admin)->post('/ticket/delete', ['id' => getEncryptId($ticket->id)])->assertNotFound();
            $this->as($admin)->get('/ticket/edit_status?id='.$ticket->id)->assertOk();
        }

        $this->assertSame('Bantuan', $ticket->fresh()->subject);
        $this->assertNull($ticket->fresh()->deleted_at);
    }

    public function test_the_owner_can_still_edit_update_and_delete_their_ticket()
    {
        $owner = $this->user();
        $ticket = $this->ticketOf($owner);

        $this->as($owner)->get('/ticket/edit?id='.$ticket->id)->assertOk()->assertSee('Bantuan');

        $this->as($owner)->post('/ticket/update', ['id' => $ticket->id, 'subject' => 'Diubah', 'description' => 'Deskripsi baru'])
            ->assertSessionHasNoErrors()->assertRedirect(url('ticket/index'));
        $this->assertSame('Diubah', $ticket->fresh()->subject);
        $this->assertSame('Deskripsi baru', $ticket->fresh()->description);

        $this->as($owner)->post('/ticket/delete', ['id' => getEncryptId($ticket->id)])->assertOk()->assertJson(['status' => 'OK']);
        $this->assertNotNull($ticket->fresh()->deleted_at);
    }

    public function test_deleted_unknown_and_malformed_tickets_are_not_found()
    {
        $owner = $this->user();
        $deleted = $this->ticketOf($owner, 'Lama');
        $deleted->forceFill(['deleted_at' => now()])->save();

        $this->as($owner)->get('/ticket/edit?id='.$deleted->id)->assertNotFound();
        $this->as($owner)->post('/ticket/delete', ['id' => getEncryptId($deleted->id)])->assertNotFound();
        $this->as($owner)->get('/ticket/edit?id=00000000-0000-4000-8000-000000000000')->assertNotFound();
        $this->as($owner)->post('/ticket/delete', ['id' => 'bukan-id'])->assertNotFound();
    }

    private function ticketWithAttachment(User $owner): Ticket
    {
        $ticket = $this->ticketOf($owner, 'Lampiran');
        Storage::disk('local')->put('ticket/fs/lama.png', 'lama');
        $ticket->forceFill(['file_support' => 'ticket/fs/lama.png'])->save();

        return $ticket->fresh();
    }

    public function test_replacing_an_attachment_removes_the_old_file_after_saving()
    {
        $owner = $this->user();
        $ticket = $this->ticketWithAttachment($owner);

        $this->as($owner)->post('/ticket/update', [
            'id' => $ticket->id, 'subject' => 'Lampiran', 'description' => 'Ganti lampiran',
            'file_support' => \Illuminate\Http\UploadedFile::fake()->image('bukti.png', 10, 10),
        ])->assertSessionHasNoErrors()->assertRedirect(url('ticket/index'));

        $new = $ticket->fresh()->file_support;
        $this->assertNotSame('ticket/fs/lama.png', $new);
        Storage::disk('local')->assertExists($new);
        Storage::disk('local')->assertMissing('ticket/fs/lama.png');
    }

    public function test_a_failed_update_keeps_the_old_attachment_and_removes_the_new_file()
    {
        $owner = $this->user();
        $ticket = $this->ticketWithAttachment($owner);
        Ticket::saving(function () {
            throw new \RuntimeException('database unavailable');
        });

        $this->as($owner)->post('/ticket/update', [
            'id' => $ticket->id, 'subject' => 'Lampiran', 'description' => 'Ganti lampiran',
            'file_support' => \Illuminate\Http\UploadedFile::fake()->image('bukti.png', 10, 10),
        ])->assertSessionHas('failed');

        $this->assertSame('ticket/fs/lama.png', $ticket->fresh()->file_support);
        $this->assertSame(['ticket/fs/lama.png'], Storage::disk('local')->allFiles());
    }

    public function test_update_status_only_accepts_the_offered_statuses()
    {
        $admin = $this->user('Admin');
        $ticket = $this->ticketOf($this->user());

        $this->as($admin)->post('/ticket/update_status', ['id' => $ticket->id, 'status' => 'CLOSED', 'respond' => 'x'])
            ->assertSessionHasErrors('status');
        $this->assertSame('OPEN', $ticket->fresh()->status);
        $this->assertNull($ticket->fresh()->respond);

        $this->as($admin)->post('/ticket/update_status', ['id' => $ticket->id, 'status' => 'DONE', 'respond' => 'Selesai'])
            ->assertSessionHasNoErrors()->assertRedirect(url('ticket/list'));
        $this->assertSame('DONE', $ticket->fresh()->status);
        $this->assertSame($admin->id, $ticket->fresh()->admin_id);
    }
}
