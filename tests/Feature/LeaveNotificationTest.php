<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\LeaveStatusNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class LeaveNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_leave_submission_approval_and_rejection_send_formatted_emails(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['role' => 'Admin']);
        $hr = User::factory()->create(['role' => 'HR']);
        $employee = User::factory()->create(['role' => 'Employee']);

        $this->actingAs($employee);
        $this->post('/leave', [
            'day' => '2027-01-10',
            'until' => '2027-01-11',
            'title' => 'Casual',
            'handover_to' => 'Sureshbhai',
            'notes' => 'Family function',
        ])->assertSessionHasNoErrors();

        $leaveId = (int) DB::table('entries')->where('area', 'Leave')->value('id');

        Notification::assertSentTo($hr, LeaveStatusNotification::class, fn (LeaveStatusNotification $n) => $n->event === 'submitted' && $n->status === 'Pending');
        Notification::assertSentTo($admin, LeaveStatusNotification::class, fn (LeaveStatusNotification $n) => $n->event === 'submitted');
        Notification::assertSentTo($employee, LeaveStatusNotification::class, fn (LeaveStatusNotification $n) => $n->event === 'submitted');

        $this->actingAs($hr)->post('/state/'.$leaveId, ['action' => 'Approved'])->assertForbidden();
        $this->actingAs($admin);
        $this->post('/state/'.$leaveId, ['action' => 'Approved', 'decision_note' => 'Handover checked'])->assertRedirect();
        $this->get('/leave?mode=view&id='.$leaveId)->assertOk()->assertSee('Handover checked');
        $this->post('/state/'.$leaveId, ['action' => 'Rejected'])->assertStatus(409);
        $this->assertDatabaseHas('audit_logs', ['record_id' => $leaveId, 'module' => 'Leave', 'action' => 'Approved']);

        Notification::assertSentTo($employee, LeaveStatusNotification::class, function (LeaveStatusNotification $n) use ($employee): bool {
            if ($n->event !== 'approved' || $n->status !== 'Approved') {
                return false;
            }
            $mail = $n->toMail($employee);
            $html = view($mail->view, $mail->viewData)->render();

            return str_contains($html, 'SATYAM METALS') && str_contains($html, 'SMR HR 05') && str_contains($html, 'Approved');
        });

        $this->actingAs($employee);
        $this->post('/leave', [
            'day' => '2027-01-15',
            'until' => '2027-01-15',
            'title' => 'Sick',
        ])->assertSessionHasNoErrors();

        $leave2Id = (int) DB::table('entries')->where('area', 'Leave')->orderByDesc('id')->value('id');
        $this->actingAs($hr)->post('/state/'.$leave2Id, ['action' => 'Rejected'])->assertForbidden();
        $this->actingAs($admin);
        $this->post('/state/'.$leave2Id, ['action' => 'Rejected'])->assertRedirect();

        Notification::assertSentTo($employee, LeaveStatusNotification::class, fn (LeaveStatusNotification $n) => $n->event === 'rejected' && $n->status === 'Rejected');
    }
}
