<?php

namespace App\Services;

use App\Models\Application;
use App\Models\Interview;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class MailjetService
{
    /**
     * Send a transactional email via Mailjet Send API v3.1.
     */
    public function sendEmail(
        string $toEmail,
        string $toName,
        string $subject,
        string $htmlPart,
        string $textPart = ''
    ): bool {
        $apiKey = trim((string) config('services.mailjet.api_key', ''));
        $secretKey = trim((string) config('services.mailjet.secret_key', ''));
        $fromEmail = trim((string) config('services.mailjet.from_email', 'hello@example.com'));
        $fromName = trim((string) config('services.mailjet.from_name', config('app.name', 'HIRE_MIIND AI')));

        if ($apiKey === '' || $secretKey === '') {
            Log::info('MailjetService: Credentials not configured; skipping external email send.', [
                'to' => $toEmail,
                'subject' => $subject,
            ]);

            return false;
        }

        try {
            $response = Http::timeout(15)
                ->acceptJson()
                ->withBasicAuth($apiKey, $secretKey)
                ->post('https://api.mailjet.com/v3.1/send', [
                    'Messages' => [
                        [
                            'From' => [
                                'Email' => $fromEmail,
                                'Name' => $fromName,
                            ],
                            'To' => [
                                [
                                    'Email' => $toEmail,
                                    'Name' => $toName,
                                ],
                            ],
                            'Subject' => $subject,
                            'TextPart' => $textPart !== '' ? $textPart : strip_tags($htmlPart),
                            'HTMLPart' => $htmlPart,
                        ],
                    ],
                ]);

            if (! $response->successful()) {
                Log::error('MailjetService: Failed to send email via API.', [
                    'to' => $toEmail,
                    'subject' => $subject,
                    'status' => $response->status(),
                    'body' => mb_substr($response->body(), 0, 500),
                ]);

                return $this->sendViaSmtp($toEmail, $toName, $subject, $htmlPart);
            }

            Log::info('MailjetService: Email sent successfully.', [
                'to' => $toEmail,
                'subject' => $subject,
            ]);

            return true;
        } catch (Throwable $e) {
            Log::error('MailjetService: Exception while sending email via API.', [
                'to' => $toEmail,
                'subject' => $subject,
                'error' => $e->getMessage(),
            ]);

            return $this->sendViaSmtp($toEmail, $toName, $subject, $htmlPart);
        }
    }

    /**
     * Fallback to configured Laravel SMTP mailer (e.g., Mailjet SMTP on port 587).
     */
    protected function sendViaSmtp(string $toEmail, string $toName, string $subject, string $htmlPart): bool
    {
        if (config('mail.default') === 'log' || config('mail.default') === 'array') {
            return false;
        }

        try {
            Mail::html($htmlPart, function ($message) use ($toEmail, $toName, $subject) {
                $message->to($toEmail, $toName)->subject($subject);
            });

            Log::info('MailjetService: Email sent via SMTP fallback.', [
                'to' => $toEmail,
                'subject' => $subject,
            ]);

            return true;
        } catch (Throwable $e) {
            Log::error('MailjetService: SMTP fallback also failed.', [
                'to' => $toEmail,
                'subject' => $subject,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Send a 6-digit registration OTP verification email.
     */
    public function sendRegistrationOtp(User $user, string $otp): bool
    {
        $appName = e((string) config('app.name', 'HIRE_MIIND AI'));
        $name = e($user->name);
        $safeOtp = e($otp);

        $html = <<<HTML
<div style="font-family: Arial, sans-serif; background-color: #faf7f2; padding: 32px 16px; color: #1f1610;">
  <div style="max-width: 520px; margin: 0 auto; background: #ffffff; border: 1px solid #e8dfd1; border-radius: 12px; overflow: hidden;">
    <div style="background: #1c120c; padding: 20px 24px; color: #faf7f2;">
      <strong style="font-size: 18px; color: #e6c27a;">{$appName}</strong>
    </div>
    <div style="padding: 28px 24px;">
      <h2 style="margin: 0 0 12px; font-size: 20px; color: #1c120c;">Verify Your Email Address</h2>
      <p style="margin: 0 0 18px; line-height: 1.6; color: #4a3c31;">
        Hi {$name},<br>
        Use the 6-digit verification code below to complete your registration on {$appName}:
      </p>
      <div style="text-align: center; margin: 24px 0;">
        <span style="display: inline-block; background: #fef3c7; border: 1px solid #c89b3c; color: #1c120c; font-size: 28px; font-weight: 700; letter-spacing: 6px; padding: 12px 24px; border-radius: 8px;">
          {$safeOtp}
        </span>
      </div>
      <p style="margin: 0; font-size: 13px; color: #6b5b4e;">
        This code will expire in <strong>10 minutes</strong>. If you did not create an account, you can safely ignore this email.
      </p>
    </div>
  </div>
</div>
HTML;

        $text = "Hi {$user->name}, your {$appName} verification OTP is: {$otp}. It expires in 10 minutes.";

        return $this->sendEmail(
            $user->email,
            $user->name,
            "Your {$appName} Verification Code: {$otp}",
            $html,
            $text
        );
    }

    /**
     * Send a welcome email after registration / OTP verification succeeds.
     */
    public function sendWelcomeEmail(User $user): bool
    {
        $appName = e((string) config('app.name', 'HIRE_MIIND AI'));
        $name = e($user->name);
        $portalUrl = route($user->homeRouteName());
        $isRecruiter = $user->isRecruiter();

        $roleLine = $isRecruiter
            ? 'Your <strong>Recruiter</strong> account is active. You can now post jobs, screen CVs automatically with AI, and review candidates on your ATS board.'
            : 'Your <strong>Candidate</strong> account is active. You can now browse open developer roles, upload your PDF resume, and take automated AI interviews.';

        $ctaLabel = $isRecruiter ? 'Open Recruiter Dashboard' : 'Explore Open Jobs';

        $html = <<<HTML
<div style="font-family: Arial, sans-serif; background-color: #faf7f2; padding: 32px 16px; color: #1f1610;">
  <div style="max-width: 520px; margin: 0 auto; background: #ffffff; border: 1px solid #e8dfd1; border-radius: 12px; overflow: hidden;">
    <div style="background: #1c120c; padding: 20px 24px; color: #faf7f2;">
      <strong style="font-size: 18px; color: #e6c27a;">{$appName}</strong>
    </div>
    <div style="padding: 28px 24px;">
      <h2 style="margin: 0 0 12px; font-size: 20px; color: #1c120c;">Welcome to {$appName}, {$name}!</h2>
      <p style="margin: 0 0 22px; line-height: 1.6; color: #4a3c31;">
        {$roleLine}
      </p>
      <div style="margin: 24px 0;">
        <a href="{$portalUrl}" style="display: inline-block; background: #c89b3c; color: #1c120c; text-decoration: none; font-weight: 700; padding: 12px 24px; border-radius: 8px;">
          {$ctaLabel}
        </a>
      </div>
      <p style="margin: 0; font-size: 13px; color: #6b5b4e;">
        Thank you for joining {$appName} — Smart HR &amp; Automated Recruitment.
      </p>
    </div>
  </div>
</div>
HTML;

        $text = "Welcome to {$appName}, {$user->name}! Visit your portal here: {$portalUrl}";

        return $this->sendEmail(
            $user->email,
            $user->name,
            "Welcome to {$appName}!",
            $html,
            $text
        );
    }

    /**
     * Send an AI Interview invitation email with a direct Start Interview link.
     */
    public function sendInterviewInvite(Application $application): bool
    {
        $application->loadMissing(['candidate', 'job.recruiter', 'interview']);

        if (! $application->candidate || ! $application->job || ! $application->interview) {
            return false;
        }

        $appName = e((string) config('app.name', 'HIRE_MIIND AI'));
        $candidateName = e($application->candidate->name);
        $jobTitle = e($application->job->title);
        $company = e($application->job->recruiter->company_name ?? $application->job->recruiter->name);
        $interviewUrl = route('interview.show', $application->interview->access_token);

        $html = $this->wrapBrandedEmail(
            'You Are Invited to an AI Interview',
            "<p style=\"margin:0 0 16px;line-height:1.6;color:#4a3c31;\">Hi {$candidateName},</p>"
            . "<p style=\"margin:0 0 16px;line-height:1.6;color:#4a3c31;\">Congratulations! Your application for <strong>{$jobTitle}</strong> at <strong>{$company}</strong> has advanced to the automated AI interview stage.</p>"
            . "<p style=\"margin:0 0 22px;line-height:1.6;color:#4a3c31;\">The interview consists of 6 targeted questions and takes about 10–15 minutes. You can start right now using the button below:</p>"
            . "<div style=\"margin:24px 0;\"><a href=\"{$interviewUrl}\" style=\"display:inline-block;background:#c89b3c;color:#1c120c;text-decoration:none;font-weight:700;padding:12px 24px;border-radius:8px;\">Start AI Interview</a></div>"
            . "<p style=\"margin:0;font-size:12px;color:#6b5b4e;\">Or copy this link: {$interviewUrl}</p>"
        );

        return $this->sendEmail(
            $application->candidate->email,
            $application->candidate->name,
            "{$appName}: AI Interview Invitation for {$application->job->title}",
            $html,
            "Hi {$application->candidate->name}, you are invited to the AI interview for {$application->job->title} at {$company}. Start here: {$interviewUrl}"
        );
    }

    /**
     * Notify the recruiter when a candidate finishes the automated AI interview.
     */
    public function sendInterviewCompletedToRecruiter(Interview $interview): bool
    {
        $interview->loadMissing(['application.candidate', 'application.job.recruiter']);
        $application = $interview->application;

        if (! $application || ! $application->job || ! $application->job->recruiter || ! $application->candidate) {
            return false;
        }

        $recruiter = $application->job->recruiter;
        $candidateName = e($application->candidate->name);
        $jobTitle = e($application->job->title);
        $score = (int) ($interview->ai_overall_score ?? 0);
        $atsUrl = route('recruiter.jobs.show', $application->job);

        $html = $this->wrapBrandedEmail(
            'AI Interview Completed',
            "<p style=\"margin:0 0 16px;line-height:1.6;color:#4a3c31;\">Hi " . e($recruiter->name) . ",</p>"
            . "<p style=\"margin:0 0 16px;line-height:1.6;color:#4a3c31;\"><strong>{$candidateName}</strong> has completed the automated AI interview for <strong>{$jobTitle}</strong>.</p>"
            . "<div style=\"background:#fef3c7;border:1px solid #c89b3c;border-radius:8px;padding:14px 18px;margin:18px 0;\">"
            . "<strong style=\"color:#1c120c;font-size:16px;\">Overall Interview Score: {$score}%</strong>"
            . "</div>"
            . "<p style=\"margin:0 0 22px;line-height:1.6;color:#4a3c31;\">Open your Recruiter ATS Board to review the full Hiring Recommendation Report and Q&amp;A transcript.</p>"
            . "<div style=\"margin:24px 0;\"><a href=\"{$atsUrl}\" style=\"display:inline-block;background:#c89b3c;color:#1c120c;text-decoration:none;font-weight:700;padding:12px 24px;border-radius:8px;\">View Interview Report</a></div>"
        );

        return $this->sendEmail(
            $recruiter->email,
            $recruiter->name,
            "AI Interview Completed: {$application->candidate->name} ({$score}%) — {$application->job->title}",
            $html,
            "Hi {$recruiter->name}, {$application->candidate->name} completed the AI interview for {$application->job->title} with a score of {$score}%. Review on ATS: {$atsUrl}"
        );
    }

    /**
     * Notify a candidate when their application stage moves to Hired or Rejected.
     */
    public function sendStageDecisionEmail(Application $application): bool
    {
        $application->loadMissing(['candidate', 'job.recruiter']);

        if (! $application->candidate || ! $application->job || ! in_array($application->stage, ['hired', 'rejected'], true)) {
            return false;
        }

        $candidateName = e($application->candidate->name);
        $jobTitle = e($application->job->title);
        $company = e($application->job->recruiter->company_name ?? $application->job->recruiter->name);
        $appsUrl = route('candidate.applications.index');

        if ($application->stage === 'hired') {
            $heading = 'Great News About Your Application!';
            $subject = "Congratulations! Update on {$application->job->title} at {$company}";
            $body = "<p style=\"margin:0 0 16px;line-height:1.6;color:#4a3c31;\">Hi {$candidateName},</p>"
                . "<p style=\"margin:0 0 16px;line-height:1.6;color:#4a3c31;\">We are thrilled to share that <strong>{$company}</strong> has moved your application for <strong>{$jobTitle}</strong> to <strong>Hired</strong>!</p>"
                . "<p style=\"margin:0 0 22px;line-height:1.6;color:#4a3c31;\">Our hiring team will reach out shortly with onboarding details.</p>"
                . "<div style=\"margin:24px 0;\"><a href=\"{$appsUrl}\" style=\"display:inline-block;background:#c89b3c;color:#1c120c;text-decoration:none;font-weight:700;padding:12px 24px;border-radius:8px;\">View My Applications</a></div>";
        } else {
            $heading = 'Application Status Update';
            $subject = "Update on your application for {$application->job->title}";
            $body = "<p style=\"margin:0 0 16px;line-height:1.6;color:#4a3c31;\">Hi {$candidateName},</p>"
                . "<p style=\"margin:0 0 16px;line-height:1.6;color:#4a3c31;\">Thank you for taking the time to apply for <strong>{$jobTitle}</strong> at <strong>{$company}</strong>.</p>"
                . "<p style=\"margin:0 0 22px;line-height:1.6;color:#4a3c31;\">After careful review, we will not be moving forward with this role right now. We truly appreciate your interest and encourage you to apply for future openings.</p>"
                . "<div style=\"margin:24px 0;\"><a href=\"" . route('jobs.index') . "\" style=\"display:inline-block;background:#c89b3c;color:#1c120c;text-decoration:none;font-weight:700;padding:12px 24px;border-radius:8px;\">Explore Other Roles</a></div>";
        }

        return $this->sendEmail(
            $application->candidate->email,
            $application->candidate->name,
            $subject,
            $this->wrapBrandedEmail($heading, $body)
        );
    }

    /**
     * Wrap inner HTML inside the branded Walnut & Gold email shell.
     */
    protected function wrapBrandedEmail(string $heading, string $bodyHtml): string
    {
        $appName = e((string) config('app.name', 'HIRE_MIIND AI'));
        $safeHeading = e($heading);

        return <<<HTML
<div style="font-family: Arial, sans-serif; background-color: #faf7f2; padding: 32px 16px; color: #1f1610;">
  <div style="max-width: 540px; margin: 0 auto; background: #ffffff; border: 1px solid #e8dfd1; border-radius: 12px; overflow: hidden;">
    <div style="background: #1c120c; padding: 20px 24px; color: #faf7f2;">
      <strong style="font-size: 18px; color: #e6c27a;">{$appName}</strong>
    </div>
    <div style="padding: 28px 24px;">
      <h2 style="margin: 0 0 14px; font-size: 20px; color: #1c120c;">{$safeHeading}</h2>
      {$bodyHtml}
    </div>
  </div>
</div>
HTML;
    }
}
