<?php
/**
 * MediTrust - single source of truth for the medicine verdict.
 * scan_result.php and leaflet.php both call meditrust_verdict() so the two
 * pages can never disagree about a medicine's state.
 */
if (!function_exists('meditrust_verdict')) {
    function meditrust_verdict(PDO $pdo, array $medicine)
    {
        $med_id = isset($medicine['id']) ? (int) $medicine['id'] : 0;

        $scan_total = 0;
        $scan_location_label = 'Not recorded';
        $scan_status = 'Safe';
        try {
            $count_stmt = $pdo->prepare("SELECT COUNT(*) FROM scan_history sh JOIN qr_codes q ON q.id = sh.qr_code_id WHERE q.medicine_id = ?");
            $count_stmt->execute([$med_id]);
            $scan_total = (int) $count_stmt->fetchColumn();

            $last_stmt = $pdo->prepare("SELECT sh.scan_location, sh.status_result FROM scan_history sh JOIN qr_codes q ON q.id = sh.qr_code_id WHERE q.medicine_id = ? ORDER BY sh.scan_timestamp DESC, sh.id DESC LIMIT 1");
            $last_stmt->execute([$med_id]);
            $last_scan = $last_stmt->fetch();
            if ($last_scan) {
                if (!empty($last_scan['scan_location'])) { $scan_location_label = $last_scan['scan_location']; }
                if (!empty($last_scan['status_result'])) { $scan_status = $last_scan['status_result']; }
            }
        } catch (Throwable $e) {
            error_log('MediTrust verdict history failed: ' . $e->getMessage());
        }

        $scan_count_label = ($scan_total <= 1) ? 'First scan' : ($scan_total . ' scans');
        $is_safe = ($scan_status === 'Safe');
        $is_expired_status = ($scan_status === 'Expired');
        $is_suspicious = ($scan_status === 'Suspicious');
        $is_counterfeit = in_array($scan_status, ['Dangerous', 'Counterfeit'], true);

        $earliest_expiry = null;
        try {
            $expiry_stmt = $pdo->prepare("SELECT MIN(expiry_date) AS exp FROM qr_codes WHERE medicine_id = ?");
            $expiry_stmt->execute([$med_id]);
            $earliest_expiry = $expiry_stmt->fetchColumn();
        } catch (Throwable $e) {
            error_log('MediTrust verdict expiry check failed: ' . $e->getMessage());
        }
        $expired_by_date = (!empty($earliest_expiry) && date('Y-m-d') > $earliest_expiry);

        if ($is_counterfeit) {
            $state_class = 'state-counterfeit';
        } elseif ($is_expired_status || $expired_by_date) {
            $state_class = 'state-expired';
        } elseif ($is_suspicious) {
            $state_class = 'state-suspicious';
        } else {
            $state_class = 'state-safe';
        }

        $status_class = ($state_class === 'state-safe') ? 'status-safe'
            : (($state_class === 'state-expired') ? 'status-warn'
            : (($state_class === 'state-suspicious') ? 'status-suspicious' : 'status-danger'));

        $hero_icon = ($state_class === 'state-safe') ? 'fa-check' : 'fa-triangle-exclamation';

        $status_display = [
            'state-safe' => 'Safe',
            'state-expired' => 'Expired',
            'state-suspicious' => 'Suspicious',
            'state-counterfeit' => 'Counterfeit',
        ][$state_class];
        $status_row_label = ($state_class === 'state-safe') ? 'Trusted Product' : $status_display;

        if ($state_class === 'state-safe') {
            $hero_title = 'Product Verified';
            $hero_text = 'This product is authentic and matches the registered record.';
            $hero_pill = 'Original Medicine';
        } elseif ($state_class === 'state-expired') {
            $hero_title = 'Product Expired - Do Not Use';
            $hero_text = 'This is a registered medicine, but it is past its expiry date' . ($earliest_expiry ? ' (' . $earliest_expiry . ')' : '') . '. Do not use it. Ask your doctor or pharmacist for a valid box.';
            $hero_pill = 'Do Not Use';
        } elseif ($state_class === 'state-suspicious') {
            $hero_title = 'Suspicious Scan Activity';
            $hero_text = 'This code was scanned from a different location in the last 24 hours, which can mean a cloned code. Check the box carefully before you use this medicine.';
            $hero_pill = 'Check Before Use';
        } else {
            $hero_title = 'Counterfeit Risk - Do Not Use';
            $hero_text = 'This code is not registered as expected and may be counterfeit. Do not use this medicine. Tell your doctor or pharmacist.';
            $hero_pill = 'Do Not Use';
        }

        return [
            'scan_total' => $scan_total,
            'scan_location_label' => $scan_location_label,
            'scan_status' => $scan_status,
            'scan_count_label' => $scan_count_label,
            'is_safe' => $is_safe,
            'is_expired_status' => $is_expired_status,
            'is_suspicious' => $is_suspicious,
            'is_counterfeit' => $is_counterfeit,
            'earliest_expiry' => $earliest_expiry,
            'expired_by_date' => $expired_by_date,
            'state_class' => $state_class,
            'status_class' => $status_class,
            'hero_icon' => $hero_icon,
            'status_display' => $status_display,
            'status_row_label' => $status_row_label,
            'hero_title' => $hero_title,
            'hero_text' => $hero_text,
            'hero_pill' => $hero_pill,
        ];
    }
}
