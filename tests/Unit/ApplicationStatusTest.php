<?php

namespace Tests\Unit;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use PHPUnit\Framework\TestCase;

/**
 * Kiểm thử quy trình trạng thái hồ sơ (không cần database).
 */
class ApplicationStatusTest extends TestCase
{
    public function test_status_only_moves_forward(): void
    {
        $application = new Application(['status' => ApplicationStatus::Viewed->value]);

        $this->assertTrue($application->canTransitionTo('interview'));
        $this->assertTrue($application->canTransitionTo('accepted'));
        $this->assertFalse($application->canTransitionTo('submitted'));
        $this->assertFalse($application->canTransitionTo('khong-ton-tai'));
    }

    public function test_final_statuses_cannot_change(): void
    {
        foreach ([ApplicationStatus::Accepted, ApplicationStatus::Rejected, ApplicationStatus::Withdrawn] as $status) {
            $application = new Application(['status' => $status->value]);

            $this->assertTrue($application->isFinal());
            $this->assertSame([], $application->nextStatusesForEmployer());
        }
    }

    public function test_contact_is_hidden_until_employer_processes_application(): void
    {
        $this->assertFalse((new Application(['status' => 'submitted']))->isContactVisible());
        $this->assertTrue((new Application(['status' => 'viewed']))->isContactVisible());
        $this->assertFalse((new Application(['status' => 'rejected']))->isContactVisible());
    }

    public function test_only_submitted_application_can_be_withdrawn(): void
    {
        $this->assertTrue((new Application(['status' => 'submitted']))->canWithdraw());
        $this->assertFalse((new Application(['status' => 'viewed']))->canWithdraw());
    }

    public function test_labels_and_colors_come_from_enum(): void
    {
        $application = new Application(['status' => 'interview']);

        $this->assertSame('Mời phỏng vấn', $application->status_label);
        $this->assertSame('badge-amber', $application->status_color);
        $this->assertSame(['submitted', 'viewed', 'interview'], ApplicationStatus::activeValues());
    }
}
