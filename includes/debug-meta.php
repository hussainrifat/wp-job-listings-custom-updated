<?php
/**
 * Debug v2 — visit yoursite.com/?wpjlc_debug=1 (logged in as admin)
 */
add_action('template_redirect', function () {
    if (!isset($_GET['wpjlc_debug']) || !current_user_can('manage_options')) return;

    $jobs = get_posts([
        'post_type'      => 'awsm_job_openings',
        'posts_per_page' => 3,
        'post_status'    => 'publish',
    ]);

    if (empty($jobs)) wp_die('No jobs found.');

    echo '<style>body{font-family:monospace;font-size:13px;padding:20px;background:#f5f5f5;}
    table{border-collapse:collapse;width:100%;margin-bottom:20px;}
    th,td{border:1px solid #ccc;padding:6px 10px;text-align:left;vertical-align:top;}
    tr:nth-child(even){background:#fff;} h2{color:#c00;} h3{color:#333;margin:16px 0 6px;}
    pre{margin:0;white-space:pre-wrap;}</style>';

    // 1. Show ALL registered taxonomies for this post type
    $all_taxos = get_object_taxonomies('awsm_job_openings', 'objects');
    echo '<h2>ALL Taxonomies registered for awsm_job_openings:</h2>';
    echo '<table><tr><th>Taxonomy Slug</th><th>Label</th><th>Public</th></tr>';
    foreach ($all_taxos as $slug => $obj) {
        echo '<tr><td><strong>' . esc_html($slug) . '</strong></td><td>' . esc_html($obj->label) . '</td><td>' . ($obj->public ? 'yes' : 'no') . '</td></tr>';
    }
    echo '</table>';

    // 2. For each job, show ALL taxonomy terms
    foreach ($jobs as $job) {
        echo '<h2>Job: ' . esc_html($job->post_title) . ' (ID: ' . $job->ID . ')</h2>';
        echo '<table><tr><th>Taxonomy</th><th>Terms (name)</th><th>Terms (slug)</th></tr>';
        foreach ($all_taxos as $slug => $obj) {
            $terms = get_the_terms($job->ID, $slug);
            if ($terms && !is_wp_error($terms)) {
                $names = implode(', ', wp_list_pluck($terms, 'name'));
                $slugs = implode(', ', wp_list_pluck($terms, 'slug'));
            } else {
                $names = '(none)';
                $slugs = '';
            }
            echo '<tr><td><strong>' . esc_html($slug) . '</strong></td><td>' . esc_html($names) . '</td><td>' . esc_html($slugs) . '</td></tr>';
        }
        echo '</table>';

        // Also ALL meta
        echo '<h3>All post meta:</h3>';
        $meta = get_post_meta($job->ID);
        echo '<table><tr><th>Key</th><th>Value</th></tr>';
        foreach ($meta as $key => $values) {
            foreach ($values as $v) {
                $display = is_serialized($v) ? print_r(maybe_unserialize($v), true) : $v;
                echo '<tr><td>' . esc_html($key) . '</td><td><pre>' . esc_html(substr($display, 0, 400)) . '</pre></td></tr>';
            }
        }
        echo '</table><hr>';
    }
    exit;
});
