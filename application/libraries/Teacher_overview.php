<?php defined('BASEPATH') or exit('No direct script access allowed');

/* ----------------------------------------------------------------------------
 * Easy!Appointments - Online Appointment Scheduler
 *
 * @package     EasyAppointments
 * @author      A.Tselegidis <alextselegidis@gmail.com>
 * @copyright   Copyright (c) Alex Tselegidis
 * @license     https://opensource.org/licenses/GPL-3.0 - GPLv3
 * @link        https://easyappointments.org
 * @since       v1.6.0
 * ---------------------------------------------------------------------------- */

/**
 * LNU: Teacher overview email.
 *
 * Once the booking deadline for a consultation day has passed (default: the day before at 12:00), every provider
 * (teacher) with appointments on that day gets one email listing them. Each provider/day is only mailed once
 * (see the "teacher_overview_log" table), so this can safely be triggered as often as needed.
 */
class Teacher_overview
{
    public const DEFAULT_DAYS_BEFORE = 1;
    public const DEFAULT_TIME = '12:00';

    /**
     * @var EA_Controller|CI_Controller
     */
    protected EA_Controller|CI_Controller $CI;

    public function __construct()
    {
        $this->CI = &get_instance();

        $this->CI->load->model('appointments_model');
        $this->CI->load->model('customers_model');
        $this->CI->load->model('providers_model');
        $this->CI->load->model('services_model');
        $this->CI->load->library('email_messages');
    }

    /**
     * Get the moment the booking deadline for an appointment day expires.
     */
    public static function deadline(
        string $date,
        int $days_before,
        string $time,
        DateTimeZone $timezone,
    ): DateTimeImmutable {
        if (!preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', trim($time), $matches)) {
            $matches = [null, 12, 0];
        }

        return (new DateTimeImmutable($date . ' 00:00:00', $timezone))
            ->modify('-' . max(0, $days_before) . ' days')
            ->setTime((int) $matches[1], (int) $matches[2]);
    }

    /**
     * Send all overview emails that are due.
     *
     * @param DateTimeInterface|null $now Current moment (for testing).
     * @param string|null $only_date Y-m-d. Ignore the deadline and send the overviews of exactly this day (admin
     * button). Providers that already got that day's overview are skipped unless $resend is set.
     * @param bool $resend Send again even if the overview was already sent.
     *
     * @return array{sent: int, skipped: int, failed: int}
     */
    public function run(?DateTimeInterface $now = null, ?string $only_date = null, bool $resend = false): array
    {
        $result = ['sent' => 0, 'skipped' => 0, 'failed' => 0];

        if ($only_date === null && !(bool) setting('teacher_overview_enabled', 1)) {
            return $result;
        }

        $days_before = (int) setting('teacher_overview_days_before', self::DEFAULT_DAYS_BEFORE);
        $time = (string) setting('teacher_overview_time', self::DEFAULT_TIME);
        $now ??= new DateTimeImmutable('now');

        // Appointment days that can be due: today up to (days before + 1) days ahead. Older days are never
        // mailed afterwards, a missed overview is not worth sending once the day is over.
        $first_date = (new DateTimeImmutable('@' . ($now->getTimestamp() - 86400)))->format('Y-m-d');
        $last_date = (new DateTimeImmutable('@' . ($now->getTimestamp() + (max(0, $days_before) + 2) * 86400)))->format(
            'Y-m-d',
        );

        $this->CI->db
            ->select('id_users_provider, DATE(start_datetime) AS day', false)
            ->from('appointments')
            ->where('is_unavailability', false)
            ->where('id_users_provider IS NOT NULL', null, false)
            ->group_by('id_users_provider, DATE(start_datetime)');

        if ($only_date !== null) {
            $this->CI->db->where('DATE(start_datetime)', $only_date, false);
        } else {
            $this->CI->db->where('DATE(start_datetime) >=', $first_date)->where('DATE(start_datetime) <=', $last_date);
        }

        foreach ($this->CI->db->get()->result_array() as $row) {
            try {
                $outcome = $this->process((int) $row['id_users_provider'], $row['day'], $now, $only_date !== null, $resend, $days_before, $time);

                $result[$outcome]++;
            } catch (Throwable $e) {
                $result['failed']++;

                log_message('error', 'Teacher overview failed (provider ' . $row['id_users_provider'] . ', ' . $row['day'] . '): ' . $e->getMessage());
            }
        }

        return $result;
    }

    /**
     * @return string 'sent' or 'skipped'
     */
    private function process(
        int $provider_id,
        string $date,
        DateTimeInterface $now,
        bool $ignore_deadline,
        bool $resend,
        int $days_before,
        string $time,
    ): string {
        $provider = $this->CI->providers_model->find($provider_id);

        if (empty($provider['email'])) {
            return 'skipped';
        }

        $timezone = new DateTimeZone($provider['timezone'] ?: 'UTC');

        if (!$ignore_deadline) {
            $local_now = (new DateTimeImmutable('@' . $now->getTimestamp()))->setTimezone($timezone);

            if (self::deadline($date, $days_before, $time, $timezone) > $local_now || $date < $local_now->format('Y-m-d')) {
                return 'skipped';
            }
        }

        $logged = $this->CI->db
            ->get_where('teacher_overview_log', ['id_users_provider' => $provider_id, 'overview_date' => $date])
            ->num_rows();

        if ($logged && !$resend) {
            return 'skipped';
        }

        $appointments = $this->CI->appointments_model->get(
            [
                'id_users_provider' => $provider_id,
                'start_datetime >=' => $date . ' 00:00:00',
                'start_datetime <=' => $date . ' 23:59:59',
            ],
            null,
            null,
            'start_datetime ASC',
        );

        if (!$appointments) {
            return 'skipped';
        }

        $entries = [];

        foreach ($appointments as $appointment) {
            $entries[] = [
                'appointment' => $appointment,
                'service' => empty($appointment['id_services'])
                    ? []
                    : $this->CI->services_model->find((int) $appointment['id_services']),
                'customer' => empty($appointment['id_users_customer'])
                    ? []
                    : $this->CI->customers_model->find((int) $appointment['id_users_customer']),
            ];
        }

        $this->CI->email_messages->send_teacher_overview($provider, $date, $entries, $provider['email']);

        $this->CI->db->replace('teacher_overview_log', [
            'id_users_provider' => $provider_id,
            'overview_date' => $date,
            'appointment_count' => count($entries),
            'sent_datetime' => date('Y-m-d H:i:s'),
        ]);

        return 'sent';
    }
}
