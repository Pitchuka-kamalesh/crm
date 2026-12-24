<?php

namespace Modules\Mail\Services;

use Modules\Mail\Mail\DailyCrmReportMail;
use Modules\Mail\Mail\GenericNotificationMail; // Ensure this matches the namespace in File 1
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class MailService
{
    protected function sendEmail(string $toEmail, string $subject, string $title, string $studentName, array $data): array
    {
        if (empty($toEmail) || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            Log::warning("[MailService] Skipping email send: invalid or empty email address '{$toEmail}'.");
            return ['success' => false, 'message' => 'Invalid email address'];
        }

        try {
            Mail::to($toEmail)->send(new GenericNotificationMail($subject, $title, $studentName, $data));

            Log::info("[MailService] Email '{$subject}' sent successfully to '{$toEmail}'.");
            return ['success' => true, 'message' => 'Email sent successfully'];

        } catch (\Throwable $e) {
            Log::error("[MailService] Failed to send email '{$subject}' to '{$toEmail}'.", [
                'error' => $e->getMessage()
            ]);
            return ['success' => false, 'message' => 'Failed to send email: ' . $e->getMessage()];
        }
    }

    public function sendAdmissionDetails(string $toEmail, array $details): array
    {
        return $this->sendEmail(
            toEmail: $toEmail,
            subject: 'Vignan University - Admission Application Details',
            title: 'Your admission application has been successfully received.',
            studentName: $details['name'] ?? 'Student',
            data: [
                'Application No' => $details['application_no'] ?? 'N/A',
                'Program'        => $details['program'] ?? 'N/A',
                'Branch'         => $details['branch'] ?? 'N/A',
                'Campus'         => $details['campus'] ?? 'N/A',
                'Phone Number'   => $details['phone'] ?? 'N/A',
            ]
        );
    }

    /**
     * Build and send the daily CRM & Bulk Counsellor operations report email.
     *
     * @param string|null $date YYYY-MM-DD (defaults to today)
     * @param array<int, string>|null $recipients Optional override list of email addresses
     * @return array{success: bool, message: string, recipients?: array<int, string>, report_date?: string}
     */
    public function sendDailyReport(?string $date = null, ?array $recipients = null): array
    {
        $configured = $recipients;
        if ($configured === null) {
            $rawTo = (string) config('mail.daily_report.to', env('MAIL_DAILY_REPORT_TO', ''));
            $configured = array_values(array_filter(array_map('trim', explode(',', $rawTo))));
        }

        $validRecipients = array_values(array_filter(
            $configured,
            fn (string $email): bool => filter_var($email, FILTER_VALIDATE_EMAIL) !== false
        ));

        if (empty($validRecipients)) {
            Log::warning('[MailService] Daily CRM report skipped: no valid MAIL_DAILY_REPORT_TO recipient configured.');
            return ['success' => false, 'message' => 'No valid recipient email configured (MAIL_DAILY_REPORT_TO).'];
        }

        try {
            $report = app(DailyReportService::class)->buildReport($date);

            Mail::to($validRecipients)->send(new DailyCrmReportMail($report));

            $joined = implode(', ', $validRecipients);
            Log::info("[MailService] Daily CRM report for {$report['report_date']} sent to: {$joined}");

            return [
                'success' => true,
                'message' => "Daily CRM report for {$report['report_date']} sent successfully to {$joined}.",
                'recipients' => $validRecipients,
                'report_date' => $report['report_date'],
            ];
        } catch (\Throwable $e) {
            Log::error('[MailService] Failed to send daily CRM report.', [
                'recipients' => $validRecipients,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Failed to send daily CRM report: ' . $e->getMessage(),
            ];
        }
    }
}
