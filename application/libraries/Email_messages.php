<?php defined('BASEPATH') or exit('No direct script access allowed');

/* ----------------------------------------------------------------------------
 * Easy!Appointments - Online Appointment Scheduler
 *
 * @package     EasyAppointments
 * @author      A.Tselegidis <alextselegidis@gmail.com>
 * @copyright   Copyright (c) Alex Tselegidis
 * @license     https://opensource.org/licenses/GPL-3.0 - GPLv3
 * @link        https://easyappointments.org
 * @since       v1.4.0
 * ---------------------------------------------------------------------------- */

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

/**
 * Email messages library.
 *
 * Handles the email messaging related functionality.
 *
 * @package Libraries
 */
class Email_messages
{
    /**
     * @var EA_Controller|CI_Controller
     */
    protected EA_Controller|CI_Controller $CI;

    /**
     * Email_messages constructor.
     */
    public function __construct()
    {
        $this->CI = &get_instance();

        $this->CI->load->model('admins_model');
        $this->CI->load->model('appointments_model');
        $this->CI->load->model('providers_model');
        $this->CI->load->model('secretaries_model');
        $this->CI->load->model('secretaries_model');
        $this->CI->load->model('settings_model');

        $this->CI->load->library('email');
        $this->CI->load->library('confirmation_email');
        $this->CI->load->library('ics_file');
        $this->CI->load->library('timezones');
    }

    /**
     * Send an email with the appointment details.
     *
     * @param array $appointment Appointment data.
     * @param array $provider Provider data.
     * @param array $service Service data.
     * @param array $customer Customer data.
     * @param array $settings App settings.
     * @param string $subject Email subject.
     * @param string $message Email message.
     * @param string $appointment_link Appointment unique URL.
     * @param string $recipient_email Recipient email address.
     * @param string $ics_stream ICS file contents.
     * @param string|null $timezone Custom timezone.
     * @param bool $reply_to_customer LNU: Reply-To Customer for Provider Email - set the Reply-To address to the
     * customer instead of the default, so the recipient can reply directly to the customer.
     * @param bool $use_confirmation_template LNU: Editable confirmation email - use the admin-defined subject and text
     * (Settings > Email templates) instead of the given ones, if they are set.
     *
     * @throws DateInvalidTimeZoneException
     * @throws DateMalformedStringException
     * @throws Exception
     */
    public function send_appointment_saved(
        array $appointment,
        array $provider,
        array $service,
        array $customer,
        array $settings,
        string $subject,
        string $message,
        string $appointment_link,
        string $recipient_email,
        string $ics_stream,
        ?string $timezone = null,
        bool $reply_to_customer = false,
        bool $use_confirmation_template = false,
    ): void {
        $appointment_timezone = new DateTimeZone($provider['timezone']);

        $appointment_start = new DateTime($appointment['start_datetime'], $appointment_timezone);

        $appointment_end = new DateTime($appointment['end_datetime'], $appointment_timezone);

        if ($timezone && $timezone !== $provider['timezone']) {
            $custom_timezone = new DateTimeZone($timezone);

            $appointment_start->setTimezone($custom_timezone);
            $appointment['start_datetime'] = $appointment_start->format('Y-m-d H:i:s');

            $appointment_end->setTimezone($custom_timezone);
            $appointment['end_datetime'] = $appointment_end->format('Y-m-d H:i:s');
        }

        $html_subject = $subject;
        $show_details = true;

        if ($use_confirmation_template) {
            $show_details = $this->CI->confirmation_email->show_details();

            $rendered = $this->CI->confirmation_email->render(
                $appointment,
                $provider,
                $service,
                $customer,
                $appointment_link,
                $subject,
                $message,
            );

            $subject = $rendered['subject'];
            $message = $rendered['message'];
            $html_subject = e($subject);
        }

        $html = $this->CI->load->view(
            'emails/appointment_saved_email',
            [
                'subject' => $html_subject,
                'message' => $message,
                'appointment' => $appointment,
                'service' => $service,
                'provider' => $provider,
                'customer' => $customer,
                'settings' => $settings,
                'timezone' => $timezone,
                'appointment_link' => $appointment_link,
                'show_details' => $show_details,
            ],
            true,
        );

        $reply_to_email = null;
        $reply_to_name = null;

        if ($reply_to_customer && !empty($customer['email'])) {
            $reply_to_email = $customer['email'];
            $reply_to_name = trim($customer['first_name'] . ' ' . $customer['last_name']);
        }

        $php_mailer = $this->get_php_mailer($recipient_email, $subject, $html, $reply_to_email, $reply_to_name);

        // LNU: Announce the iTIP method (e.g. PUBLISH for providers) in the MIME type, as calendar clients expect.
        $ics_type = 'text/calendar';

        if (preg_match('/^METHOD:([A-Z]+)/m', $ics_stream, $ics_method)) {
            $ics_type .= '; method=' . $ics_method[1];
        }

        $php_mailer->addStringAttachment($ics_stream, 'invitation.ics', PHPMailer::ENCODING_BASE64, $ics_type);

        $php_mailer->send();
    }

    /**
     * Send an email with the appointment removal details.
     *
     * @param array $appointment Appointment data.
     * @param array $provider Provider data.
     * @param array $service Service data.
     * @param array $customer Customer data.
     * @param array $settings App settings.
     * @param string $recipient_email Recipient email address.
     * @param string|null $reason Removal reason.
     * @param string|null $timezone Custom timezone.
     * @param string|null $ics_stream LNU: Optional cancellation ICS file (METHOD:CANCEL) to attach.
     *
     * @throws DateInvalidTimeZoneException
     * @throws DateMalformedStringException
     * @throws Exception
     */
    public function send_appointment_deleted(
        array $appointment,
        array $provider,
        array $service,
        array $customer,
        array $settings,
        string $recipient_email,
        ?string $reason = null,
        ?string $timezone = null,
        ?string $ics_stream = null,
    ): void {
        $appointment_timezone = new DateTimeZone($provider['timezone']);

        $appointment_start = new DateTime($appointment['start_datetime'], $appointment_timezone);

        $appointment_end = new DateTime($appointment['end_datetime'], $appointment_timezone);

        if ($timezone && $timezone !== $provider['timezone']) {
            $custom_timezone = new DateTimeZone($timezone);

            $appointment_start->setTimezone($custom_timezone);
            $appointment['start_datetime'] = $appointment_start->format('Y-m-d H:i:s');

            $appointment_end->setTimezone($custom_timezone);
            $appointment['end_datetime'] = $appointment_end->format('Y-m-d H:i:s');
        }

        // LNU: Editable emails - admin-defined subject and text (Settings > Email templates).
        $rendered = $this->CI->confirmation_email->render_template(
            'deleted',
            [
                'customer_name' => trim(($customer['first_name'] ?? '') . ' ' . ($customer['last_name'] ?? '')),
                'customer_first_name' => $customer['first_name'] ?? '',
                'customer_last_name' => $customer['last_name'] ?? '',
                'appointment_date' => format_date($appointment['start_datetime']),
                'appointment_time' => format_time($appointment['start_datetime']),
                'appointment_end_time' => format_time($appointment['end_datetime']),
                'service_name' => $service['name'] ?? '',
                'provider_name' => trim(($provider['first_name'] ?? '') . ' ' . ($provider['last_name'] ?? '')),
                'location' => $appointment['location'] ?? '',
                'meeting_link' => $appointment['meeting_link'] ?? '',
                'reason' => (string) $reason,
            ],
            lang('appointment_cancelled_title'),
            lang('appointment_removed_from_schedule'),
            Confirmation_email::HTML_VALUES,
        );

        $html = $this->CI->load->view(
            'emails/appointment_deleted_email',
            [
                'heading' => $rendered['subject'],
                'intro_message' => $rendered['message'],
                'appointment' => $appointment,
                'service' => $service,
                'provider' => $provider,
                'customer' => $customer,
                'settings' => $settings,
                'timezone' => $timezone,
                'reason' => $reason,
            ],
            true,
        );

        $subject = $rendered['subject'];

        $php_mailer = $this->get_php_mailer($recipient_email, $subject, $html);

        if ($ics_stream) {
            $php_mailer->addStringAttachment(
                $ics_stream,
                'cancellation.ics',
                PHPMailer::ENCODING_BASE64,
                'text/calendar; method=CANCEL',
            );
        }

        $php_mailer->send();
    }

    /**
     * Send the day overview to a provider (teacher) once the booking deadline has passed.
     *
     * LNU: Teacher overview email. Informational only: no calendar file and no links, the teacher can neither
     * change nor cancel appointments.
     *
     * @param array $provider Provider data.
     * @param string $date Appointment day (Y-m-d).
     * @param array $entries List of ['appointment' => ..., 'service' => ..., 'customer' => ...] sorted by time.
     * @param string $recipient_email Recipient email address.
     *
     * @throws Exception
     */
    public function send_teacher_overview(array $provider, string $date, array $entries, string $recipient_email): void
    {
        $formatted_date = format_date($date);

        $subject = sprintf(lang('teacher_overview_subject'), $formatted_date);

        $html = $this->CI->load->view(
            'emails/teacher_overview_email',
            [
                'subject' => $subject,
                'provider' => $provider,
                'formatted_date' => $formatted_date,
                'entries' => $entries,
                'settings' => ['company_name' => setting('company_name')],
            ],
            true,
        );

        $this->get_php_mailer($recipient_email, $subject, $html)->send();
    }

    /**
     * Send the account recovery details.
     *
     * @param string $password New password.
     * @param string $recipient_email Recipient email address.
     * @param array $settings App settings.
     *
     * @throws Exception
     */
    public function send_password(string $password, string $recipient_email, array $settings): void
    {
        $rendered = $this->CI->confirmation_email->render_template(
            'recovery',
            ['password' => $password],
            lang('new_account_password'),
            str_replace('$password', '<strong>' . $password . '</strong>', lang('new_password_is')),
            ['password' => '<strong>%s</strong>'],
        );

        $html = $this->CI->load->view(
            'emails/account_recovery_email',
            [
                'subject' => $rendered['subject'],
                'message' => $rendered['message'],
                'settings' => $settings,
            ],
            true,
        );

        $subject = $rendered['subject'];

        $php_mailer = $this->get_php_mailer($recipient_email, $subject, $html);

        $php_mailer->send();
    }

    /**
     * Send the password reset link.
     *
     * @param string $reset_link The password reset URL.
     * @param string $recipient_email Recipient email address.
     * @param array $settings App settings.
     *
     * @throws Exception
     */
    public function send_password_reset_link(string $reset_link, string $recipient_email, array $settings): void
    {
        $rendered = $this->CI->confirmation_email->render_template(
            'password_reset',
            ['reset_link' => $reset_link],
            lang('password_reset_request'),
            lang('password_reset_email_message'),
        );

        $html = $this->CI->load->view(
            'emails/password_reset_email',
            [
                'subject' => $rendered['subject'],
                'message' => $rendered['message'],
                'reset_link' => $reset_link,
                'settings' => $settings,
            ],
            true,
        );

        $subject = $rendered['subject'];

        $php_mailer = $this->get_php_mailer($recipient_email, $subject, $html);

        $php_mailer->send();
    }

    /**
     * Get a mail option, preferring the value saved in the admin settings over the email.php config.
     *
     * LNU: SMTP settings in the admin GUI. The settings are stored with a "mail_" prefix; empty values fall back
     * to the config file.
     *
     * @param string $key Option name as used in email.php (e.g. "smtp_host").
     *
     * @return mixed
     */
    private function mail_config(string $key): mixed
    {
        $value = setting('mail_' . $key);

        return $value === null || $value === '' ? config($key) : $value;
    }

    /**
     * Send a test email with the current mail settings.
     *
     * LNU: SMTP settings in the admin GUI.
     *
     * @param string $recipient_email Recipient email address.
     *
     * @throws Exception If the message cannot be sent.
     */
    public function send_test(string $recipient_email): void
    {
        $html = '<p>' . e(lang('mail_test_message')) . '</p>';

        $php_mailer = $this->get_php_mailer($recipient_email, lang('mail_test_subject'), $html);

        $php_mailer->send();
    }

    /**
     * Create PHP Mailer instance based on the email configuration.
     *
     * @param string|null $recipient_email
     * @param string|null $subject
     * @param string|null $html
     *
     * @return PHPMailer
     *
     * @throws Exception
     */
    private function get_php_mailer(
        ?string $recipient_email = null,
        ?string $subject = null,
        ?string $html = null,
        ?string $reply_to_email = null,
        ?string $reply_to_name = null,
    ): PHPMailer {
        $php_mailer = new PHPMailer(true);

        $php_mailer->CharSet = 'UTF-8';
        $php_mailer->SMTPDebug = config('smtp_debug') ? SMTP::DEBUG_SERVER : null;

        // LNU: SMTP settings in the admin GUI - values saved in Settings > Email override email.php.
        if ($this->mail_config('protocol') === 'smtp') {
            $php_mailer->isSMTP();
            $php_mailer->Host = (string) $this->mail_config('smtp_host');
            $php_mailer->SMTPAuth = (bool) $this->mail_config('smtp_auth');
            $php_mailer->Username = (string) $this->mail_config('smtp_user');
            $php_mailer->Password = (string) $this->mail_config('smtp_pass');

            $crypto = (string) $this->mail_config('smtp_crypto');
            $php_mailer->SMTPSecure = in_array($crypto, ['ssl', 'tls'], true) ? $crypto : '';
            $php_mailer->SMTPAutoTLS = $crypto !== 'none';
            $php_mailer->Port = (int) ($this->mail_config('smtp_port') ?: 25);
        }

        $from_name = $this->mail_config('from_name') ?: setting('company_name');
        $from_address = $this->mail_config('from_address') ?: setting('company_email');

        $php_mailer->setFrom($from_address, $from_name);

        // LNU: Reply-To Customer for Provider Email - lets a specific call override the default reply-to
        // address (e.g. the provider's copy of the appointment email replying straight to the customer).
        if ($reply_to_email) {
            $php_mailer->addReplyTo($reply_to_email, (string) $reply_to_name);
        } else {
            $reply_to_address = $this->mail_config('reply_to') ?: setting('company_email');
            $php_mailer->addReplyTo($reply_to_address);
        }

        if ($recipient_email) {
            $php_mailer->addAddress($recipient_email);
        }

        if ($subject) {
            $php_mailer->Subject = $subject;
        }

        if ($html) {
            $plain_text = str_replace(["\n\n", "\n\n\n"], '', strip_tags($html));

            if ($this->mail_config('mailtype') !== 'text') {
                $php_mailer->isHTML();
            } else {
                $html = $plain_text;
            }

            $php_mailer->Body = $html;
            $php_mailer->AltBody = $plain_text;
        }

        // LNU: Company Logo Everywhere - embed the configured company logo (a base64 data URI) if one is set,
        // falling back to the stock logo otherwise, so installs that haven't set a custom logo are unaffected.
        $company_logo_data_uri = setting('company_logo');

        if ($company_logo_data_uri && preg_match('/^data:([^;]+);base64,(.+)$/', $company_logo_data_uri, $matches)) {
            $php_mailer->addStringEmbeddedImage(
                base64_decode($matches[2]),
                'logo.png',
                'logo.png',
                'base64',
                $matches[1],
            );
        } elseif (file_exists(FCPATH . 'assets/img/logo.png')) {
            $php_mailer->addEmbeddedImage(FCPATH . 'assets/img/logo.png', 'logo.png', 'logo.png', 'base64', 'image/png');
        }

        return $php_mailer;
    }
}
