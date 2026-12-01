<?php extend('layouts/backend_layout'); ?>

<?php section('content'); ?>

<style>
    .day-overview-group {
        margin-bottom: 2rem;
    }

    .day-overview-group h2 {
        font-size: 1.35rem;
        border-bottom: 2px solid #333;
        padding-bottom: .25rem;
        margin-bottom: .5rem;
    }

    .day-overview-table th {
        white-space: nowrap;
    }

    .day-overview-table td {
        vertical-align: top;
    }

    .day-overview-print-header {
        display: none;
    }

    @media print {
        @page {
            size: A4 portrait;
            margin: 1.5cm;
        }

        header,
        footer,
        #header,
        #footer,
        .navbar,
        .day-overview-controls,
        .modal {
            display: none !important;
        }

        body {
            background: #fff !important;
            font-size: 11pt;
        }

        .container.backend-page {
            max-width: 100% !important;
            padding: 0 !important;
        }

        .day-overview-print-header {
            display: block;
            margin-bottom: 1rem;
        }

        .day-overview-group {
            break-inside: auto;
        }

        .day-overview-group.page-per-provider {
            break-before: page;
        }

        .day-overview-group.page-per-provider:first-of-type {
            break-before: auto;
        }

        .day-overview-group h2 {
            break-after: avoid;
        }

        .day-overview-table tr {
            break-inside: avoid;
        }

        .day-overview-table th,
        .day-overview-table td {
            border: 1px solid #999 !important;
            padding: .3rem .5rem !important;
        }
    }
</style>

<?php
$weekday_date = new DateTime(vars('date'));
$date_label = format_date($weekday_date->format('Y-m-d'));
$weekdays = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
$weekday_label = lang(strtolower($weekdays[(int) $weekday_date->format('w')]));
?>

<div class="container backend-page py-3" id="day-overview-page">

    <div class="day-overview-controls mb-4">
        <form method="get" action="<?= site_url('day_overview') ?>" class="row g-2 align-items-end">
            <div class="col-12 col-md-3">
                <label class="form-label" for="day-overview-date"><?= lang('date') ?></label>
                <input type="date" id="day-overview-date" name="date" class="form-control"
                       value="<?= e(vars('date')) ?>" required>
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label" for="day-overview-provider"><?= lang('day_overview_teacher') ?></label>
                <select id="day-overview-provider" name="provider_id" class="form-select">
                    <option value="0"><?= lang('all') ?></option>
                    <?php foreach (vars('providers') as $provider): ?>
                        <option value="<?= (int) $provider['id'] ?>"
                            <?= (int) vars('provider_id') === (int) $provider['id'] ? 'selected' : '' ?>>
                            <?= e($provider['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-5 d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search me-2"></i><?= lang('filter') ?>
                </button>
                <button type="button" class="btn btn-outline-primary" onclick="window.print()">
                    <i class="fas fa-print me-2"></i><?= lang('day_overview_print') ?>
                </button>
                <div class="form-check ms-2 align-self-center">
                    <input class="form-check-input" type="checkbox" id="day-overview-page-break" checked>
                    <label class="form-check-label" for="day-overview-page-break">
                        <?= lang('day_overview_page_per_teacher') ?>
                    </label>
                </div>
            </div>
        </form>
    </div>

    <div class="day-overview-print-header">
        <h1 class="h3 mb-0"><?= lang('day_overview') ?></h1>
        <div><?= e($weekday_label) ?>, <?= e($date_label) ?></div>
    </div>

    <h1 class="h4 mb-3 day-overview-controls">
        <?= e($weekday_label) ?>, <?= e($date_label) ?>
        <small class="text-muted">
            – <?= (int) vars('total') ?> <?= lang('appointments') ?>, <?= count(vars('groups')) ?>
            <?= lang('day_overview_teachers') ?>
        </small>
    </h1>

    <?php if (empty(vars('groups'))): ?>
        <div class="alert alert-info"><?= lang('day_overview_empty') ?></div>
    <?php endif; ?>

    <?php foreach (vars('groups') as $group): ?>
        <section class="day-overview-group page-per-provider">
            <h2>
                <?= e($group['name']) ?>
                <small class="text-muted fs-6 fw-normal">
                    (<?= count($group['appointments']) ?>)
                    <?php if (!empty($group['provider']['email'])): ?>
                        – <?= e($group['provider']['email']) ?>
                    <?php endif; ?>
                </small>
            </h2>

            <table class="table table-sm table-bordered day-overview-table">
                <thead>
                <tr>
                    <th style="width: 7.5rem;"><?= lang('time') ?></th>
                    <th><?= lang('day_overview_company') ?></th>
                    <th><?= lang('day_overview_contact') ?></th>
                    <th><?= lang('service') ?></th>
                    <th><?= lang('notes') ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($group['appointments'] as $appointment): ?>
                    <?php
                    $customer = $appointment['customer'];
                    $customer_name = trim(($customer['first_name'] ?? '') . ' ' . ($customer['last_name'] ?? ''));
                    $notes = trim(
                        implode(
                            "\n",
                            array_filter([
                                $appointment['notes'] ?? '',
                                !empty($appointment['location']) ? lang('location') . ': ' . $appointment['location'] : '',
                            ]),
                        ),
                    );
                    ?>
                    <tr>
                        <td class="fw-bold text-nowrap">
                            <?= e(format_time($appointment['start_datetime'])) ?> –
                            <?= e(format_time($appointment['end_datetime'])) ?>
                        </td>
                        <td><?= e($customer_name) ?></td>
                        <td>
                            <?php if (!empty($customer['phone_number'])): ?>
                                <div><?= e($customer['phone_number']) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($customer['email'])): ?>
                                <div><?= e($customer['email']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= e($appointment['service']['name'] ?? '') ?></td>
                        <td><?= nl2br(e($notes)) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    <?php endforeach; ?>

</div>

<?php end_section('content'); ?>

<?php section('scripts'); ?>

<script>
    // Toggle the "one teacher per page" print layout.
    (function () {
        const checkbox = document.getElementById('day-overview-page-break');
        const apply = () =>
            document
                .querySelectorAll('.day-overview-group')
                .forEach((group) => group.classList.toggle('page-per-provider', checkbox.checked));
        checkbox.addEventListener('change', apply);
        apply();
    })();
</script>

<?php end_section('scripts'); ?>
