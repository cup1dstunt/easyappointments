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
 * LNU: Teacher overview email after the booking deadline.
 *
 * Settings:
 * - teacher_overview_enabled: send the overview mails at all (1/0).
 * - teacher_overview_days_before: the booking deadline is this many days before the appointment day (default 1).
 * - teacher_overview_time: ... at this time of day, HH:MM (default 12:00).
 *
 * The "teacher_overview_log" table remembers which provider already got the overview for which day, so the
 * (repeatedly triggered) send command never mails the same overview twice.
 */
class Migration_Teacher_overview_mail extends EA_Migration
{
    private const DEFAULT_SETTINGS = [
        'teacher_overview_enabled' => '1',
        'teacher_overview_days_before' => '1',
        'teacher_overview_time' => '12:00',
    ];

    /**
     * Upgrade method.
     *
     * @return bool True if any change was applied, false if everything already existed.
     */
    public function up(): bool
    {
        $changed = false;

        foreach (self::DEFAULT_SETTINGS as $name => $value) {
            if ($this->db->get_where('settings', ['name' => $name])->num_rows()) {
                continue;
            }

            $this->db->insert('settings', ['name' => $name, 'value' => $value]);

            $changed = true;
        }

        if (!$this->db->table_exists('teacher_overview_log')) {
            $this->dbforge->add_field([
                'id' => ['type' => 'INT', 'constraint' => '11', 'unsigned' => true, 'auto_increment' => true],
                'id_users_provider' => ['type' => 'INT', 'constraint' => '11', 'unsigned' => true],
                'overview_date' => ['type' => 'DATE'],
                'appointment_count' => ['type' => 'INT', 'constraint' => '11', 'default' => 0],
                'sent_datetime' => ['type' => 'DATETIME'],
            ]);
            $this->dbforge->add_key('id', true);
            $this->dbforge->create_table('teacher_overview_log', true, ['ENGINE' => 'InnoDB']);

            $table = $this->db->dbprefix('teacher_overview_log');
            $this->db->query(
                'ALTER TABLE `' . $table . '` ADD UNIQUE KEY `teacher_overview_log_unique` (`id_users_provider`, `overview_date`)',
            );

            $changed = true;
        }

        return $changed;
    }

    /**
     * Downgrade method.
     *
     * @return bool True if any change was applied, false if everything was already reverted.
     */
    public function down(): bool
    {
        $changed = false;

        foreach (array_keys(self::DEFAULT_SETTINGS) as $name) {
            if (!$this->db->get_where('settings', ['name' => $name])->num_rows()) {
                continue;
            }

            $this->db->delete('settings', ['name' => $name]);

            $changed = true;
        }

        if ($this->db->table_exists('teacher_overview_log')) {
            $this->dbforge->drop_table('teacher_overview_log', true);

            $changed = true;
        }

        return $changed;
    }
}
