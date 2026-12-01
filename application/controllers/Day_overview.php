<?php defined('BASEPATH') or exit('No direct script access allowed');

/* ----------------------------------------------------------------------------
 * Easy!Appointments - Online Appointment Scheduler
 *
 * @package     EasyAppointments
 * @author      A.Tselegidis <alextselegidis@gmail.com>
 * @copyright   Copyright (c) Alex Tselegidis
 * @license     https://opensource.org/licenses/GPL-3.0 - GPLv3
 * @link        https://easyappointments.org
 * @since       v1.0.0
 * ---------------------------------------------------------------------------- */

/**
 * Day overview controller (LNU).
 *
 * Renders a printable overview of all appointments of one day, grouped by provider (teacher).
 *
 * @package Controllers
 */
class Day_overview extends EA_Controller
{
    /**
     * Day_overview constructor.
     */
    public function __construct()
    {
        parent::__construct();

        $this->load->model('appointments_model');
        $this->load->model('customers_model');
        $this->load->model('providers_model');
        $this->load->model('secretaries_model');
        $this->load->model('services_model');
        $this->load->model('roles_model');

        $this->load->library('accounts');
        $this->load->library('timezones');
    }

    /**
     * Render the day overview page.
     *
     * Query parameters: "date" (Y-m-d, defaults to the day of the next upcoming appointment or today) and
     * "provider_id" (optional filter).
     */
    public function index(): void
    {
        method('get');

        session(['dest_url' => site_url('day_overview')]);

        $user_id = session('user_id');

        if (cannot('view', PRIV_APPOINTMENTS)) {
            if ($user_id) {
                abort(403, 'Forbidden');
            }

            redirect('login');

            return;
        }

        $role_slug = session('role_slug');

        $date = (string) request('date', '');

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !DateTime::createFromFormat('Y-m-d', $date)) {
            $date = $this->get_default_date();
        }

        $provider_id = (int) request('provider_id', 0);

        $groups = $this->get_groups($date, $role_slug, (int) $user_id);

        $providers = array_map(
            static fn(array $group): array => ['id' => $group['provider']['id'], 'name' => $group['name']],
            $groups,
        );

        // The filter lists every provider that has appointments on that day.
        if ($provider_id) {
            $groups = array_values(array_filter($groups, fn($group) => (int) $group['provider']['id'] === $provider_id));
        }

        $total = array_sum(array_map(static fn(array $group): int => count($group['appointments']), $groups));

        html_vars([
            'page_title' => lang('day_overview'),
            'active_menu' => 'day_overview',
            'user_display_name' => $this->accounts->get_user_display_name($user_id),
            'timezones' => $this->timezones->to_array(),
            'privileges' => $this->roles_model->get_permissions_by_slug($role_slug),
            'date' => $date,
            'provider_id' => $provider_id,
            'providers' => $providers,
            'groups' => $groups,
            'total' => $total,
            'status_options' => json_decode((string) setting('appointment_status_options'), true) ?: [],
        ]);

        $this->load->view('pages/day_overview');
    }

    /**
     * Get the date of the first appointment from today on (or today if there is none).
     */
    private function get_default_date(): string
    {
        $row = $this->db
            ->select('start_datetime')
            ->where('is_unavailability', false)
            ->where('start_datetime >=', date('Y-m-d 00:00:00'))
            ->order_by('start_datetime', 'ASC')
            ->limit(1)
            ->get('appointments')
            ->row_array();

        return $row ? substr($row['start_datetime'], 0, 10) : date('Y-m-d');
    }

    /**
     * Collect the appointments of a day, grouped by provider and honoring the role restrictions.
     *
     * @return array List of groups: ['provider' => array, 'name' => string, 'appointments' => array].
     */
    private function get_groups(string $date, string $role_slug, int $user_id): array
    {
        $appointments = $this->appointments_model->get(
            [
                'start_datetime >=' => $date . ' 00:00:00',
                'start_datetime <=' => $date . ' 23:59:59',
            ],
            null,
            null,
            'start_datetime ASC, end_datetime ASC',
        );

        // Providers only see their own appointments, secretaries only those of their providers.
        $allowed_provider_ids = null;

        if ($role_slug === DB_SLUG_PROVIDER) {
            $allowed_provider_ids = [$user_id];
        } elseif ($role_slug === DB_SLUG_SECRETARY) {
            $allowed_provider_ids = array_map('intval', $this->secretaries_model->find($user_id)['providers'] ?? []);
        }

        $groups = [];

        foreach ($appointments as $appointment) {
            $provider_id = (int) $appointment['id_users_provider'];

            if ($allowed_provider_ids !== null && !in_array($provider_id, $allowed_provider_ids, true)) {
                continue;
            }

            if (!isset($groups[$provider_id])) {
                $provider = $this->providers_model->find($provider_id);

                $groups[$provider_id] = [
                    'provider' => $provider,
                    'name' => trim($provider['first_name'] . ' ' . $provider['last_name']),
                    'appointments' => [],
                ];
            }

            $appointment['service'] = $this->services_model->find($appointment['id_services']);
            $appointment['customer'] = $this->customers_model->find($appointment['id_users_customer']);

            $groups[$provider_id]['appointments'][] = $appointment;
        }

        uasort($groups, static fn(array $a, array $b): int => strcasecmp($a['name'], $b['name']));

        return array_values($groups);
    }
}
