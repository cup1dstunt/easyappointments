<?php
/**
 * LNU: Teacher overview email - read-only list of a teacher's appointments on one day.
 *
 * @var string $subject
 * @var array $provider
 * @var string $formatted_date
 * @var array $entries List of ['appointment' => array, 'service' => array, 'customer' => array].
 * @var array $settings
 */
?>
<!doctype html>
<html lang="de">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8"/>
    <title><?= e($subject) ?></title>
</head>
<body style="background-color:#f6f6f6;font-family:sans-serif;font-size:14px;line-height:1.4;margin:0;padding:0;">
<table role="presentation" style="width:100%;border-collapse:collapse;background-color:#f6f6f6;">
    <tr>
        <td style="padding:24px 8px;">
            <div style="max-width:640px;margin:0 auto;background:#ffffff;border-radius:4px;padding:24px;">
                <img src="cid:logo.png" alt="Logo"
                     style="display:block;max-width:292px;max-height:67px;margin:0 auto 24px;">

                <h2 style="margin:0 0 16px;font-weight:300;text-align:center;"><?= e(lang('teacher_overview_heading')) ?></h2>

                <p><?= e(sprintf(lang('teacher_overview_intro'), trim($provider['first_name'] . ' ' . $provider['last_name']), $formatted_date, count($entries))) ?></p>

                <table role="presentation" style="width:100%;border-collapse:collapse;margin:16px 0;">
                    <tr style="background:#f0f0f0;text-align:left;">
                        <th style="padding:8px;border-bottom:1px solid #d0d0d0;"><?= e(lang('time')) ?></th>
                        <th style="padding:8px;border-bottom:1px solid #d0d0d0;"><?= e(lang('teacher_overview_customer')) ?></th>
                        <th style="padding:8px;border-bottom:1px solid #d0d0d0;"><?= e(lang('teacher_overview_contact')) ?></th>
                    </tr>
                    <?php foreach ($entries as $entry):
                        $appointment = $entry['appointment'];
                        $customer = $entry['customer'];
                        $service = $entry['service'];
                        $name = trim(($customer['first_name'] ?? '') . ' ' . ($customer['last_name'] ?? ''));
                        $contact = array_filter([
                            trim((string) ($customer['email'] ?? '')),
                            trim((string) ($customer['phone_number'] ?? '')),
                        ]);
                        $extra = array_filter([
                            trim((string) ($service['name'] ?? '')),
                            trim((string) ($appointment['location'] ?? '')),
                            trim((string) ($appointment['meeting_link'] ?? '')),
                            trim((string) ($appointment['notes'] ?? '')),
                        ]);
                        ?>
                        <tr>
                            <td style="padding:8px;border-bottom:1px solid #e8e8e8;white-space:nowrap;">
                                <strong><?= e(format_time($appointment['start_datetime'])) ?>
                                    &ndash; <?= e(format_time($appointment['end_datetime'])) ?></strong>
                            </td>
                            <td style="padding:8px;border-bottom:1px solid #e8e8e8;">
                                <?= e($name) ?>
                                <?php if ($extra): ?>
                                    <br><small style="color:#666;"><?= e(implode(' · ', $extra)) ?></small>
                                <?php endif; ?>
                            </td>
                            <td style="padding:8px;border-bottom:1px solid #e8e8e8;">
                                <?= e(implode(' / ', $contact)) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </table>

                <p style="color:#666;"><?= e(lang('teacher_overview_footer')) ?></p>

                <p style="text-align:center;color:#888;font-size:12px;margin:24px 0 0;">
                    <?= e($settings['company_name']) ?>
                </p>
            </div>
        </td>
    </tr>
</table>
</body>
</html>
