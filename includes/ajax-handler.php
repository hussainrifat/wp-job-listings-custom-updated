<?php

function ajax_filter_jobs() {
    check_ajax_referer('job_filter_nonce', 'nonce');

    $paged          = isset($_POST['paged'])          ? intval($_POST['paged'])   : 1;
    $search         = sanitize_text_field($_POST['search'] ?? $_POST['wpjlc_search'] ?? '');
    $posts_per_page = intval($_POST['posts_per_page'] ?? 9) ?: 9;
    $order          = (sanitize_text_field($_POST['order'] ?? 'desc') === 'asc') ? 'ASC' : 'DESC';

    // All filters are WP taxonomies
    // Top bar:  job-location (Plaats), uren (Uren)
    // Sidebar:  job-type (Dienstverband), job-category (Categorie),
    //           werkomgeving, ervaring, functie
    $tax_query  = [];
    $taxonomies = ['job-location', 'uren', 'job-type', 'job-category', 'werkomgeving', 'ervaring', 'functie'];

    foreach ($taxonomies as $tax) {
        if (!empty($_POST[$tax])) {
            $terms = is_array($_POST[$tax]) ? $_POST[$tax] : [$_POST[$tax]];
            $terms = array_filter(array_map('sanitize_text_field', $terms));
            if (!empty($terms)) {
                $tax_query[] = [
                    'taxonomy' => $tax,
                    'field'    => 'slug',
                    'terms'    => $terms,
                    'operator' => 'IN',
                ];
            }
        }
    }

    if (count($tax_query) > 1) {
        $tax_query['relation'] = 'AND';
    }

    $args = [
        'post_type'      => 'awsm_job_openings',
        'posts_per_page' => $posts_per_page,
        'paged'          => $paged,
        'post_status'    => 'publish',
        'order'          => $order,
        'orderby'        => 'date',
    ];

    if (!empty($search))    $args['s']        = $search;
    if (!empty($tax_query)) $args['tax_query'] = $tax_query;

    $query = new WP_Query($args);

    $card_colors  = ['#E8A020', '#AEBCD9'];
    $bookmark_svg = '<svg viewBox="0 0 24 24" fill="none" stroke="#1a2540" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>';

    if ($query->have_posts()) {
        ob_start();
        $i = 0;

        while ($query->have_posts()) {
            $query->the_post();
            $post_id   = get_the_ID();
            $permalink = get_permalink();
            $title     = get_the_title();
            $date      = get_the_date('j/n/Y');
            $color     = $card_colors[$i % 2];

            // Taxonomy terms
            $types     = get_the_terms($post_id, 'job-type');
            $locations = get_the_terms($post_id, 'job-location');
            $omgeving  = get_the_terms($post_id, 'werkomgeving');
            $functies  = get_the_terms($post_id, 'functie');

            // Functie badge (top-right)
            $functie_label = '';
            if ($functies && !is_wp_error($functies)) {
                $functie_label = $functies[0]->name;
            }

            // Location
            $location_label = '';
            if ($locations && !is_wp_error($locations)) {
                $location_label = implode(', ', wp_list_pluck($locations, 'name'));
            }

            // Werkomgeving label
            $omgeving_label = '';
            if ($omgeving && !is_wp_error($omgeving)) {
                $omgeving_label = strtoupper($omgeving[0]->name);
            }

            // Job-type tags — first 2 only
            $type_tags = [];
            if ($types && !is_wp_error($types)) {
                foreach ($types as $t) $type_tags[] = $t->name;
            }

            $tag_html = '';
            if (!empty($type_tags)) {
                $tag_html = '<div class="job-tags">';
                foreach (array_slice($type_tags, 0, 2) as $tag) {
                    $tag_html .= '<span class="job-tag">' . esc_html($tag) . '</span>';
                }
                $tag_html .= '</div>';
            }

            ?>
<div class="job-card">
    <div class="job-card-inner">
        <div class="job-card-head" style="background-color:<?php echo esc_attr($color); ?>;">
            <div class="job-card-head-top">
                <span class="job-card-date"><?php echo esc_html($date); ?></span>
                <?php if ($functie_label): ?>
                <span class="job-functie-badge"><?php echo esc_html($functie_label); ?></span>
                <?php endif; ?>
            </div>
            <?php if ($omgeving_label): ?>
            <span class="job-werkomgeving"><?php echo esc_html($omgeving_label); ?></span>
            <?php endif; ?>
            <h3 class="job-card-title">
                <a href="<?php echo esc_url($permalink); ?>"><?php echo esc_html($title); ?></a>
            </h3>
            <?php echo $tag_html; ?>
        </div>
        <div class="job-card-body">
            <div class="job-meta">
                <?php if ($location_label): ?>
                <span class="job-location"><?php echo esc_html($location_label); ?></span>
                <?php else: ?>
                <span class="job-card-body-empty">Bekijk vacature</span>
                <?php endif; ?>
            </div>
            <a href="<?php echo esc_url($permalink); ?>" class="job-details-btn">Details</a>
        </div>
    </div>
</div>
            <?php
            $i++;
        }

        $html        = ob_get_clean();
        $total_pages = $query->max_num_pages;
        $pagination  = '';

        if ($total_pages > 1) {
            $pagination .= '<div class="pagination">';
            if ($paged > 1) {
                $pagination .= '<a href="#" class="page prev" data-page="' . ($paged - 1) . '">&#8249;</a>';
            }
            for ($p = 1; $p <= $total_pages; $p++) {
                $active = ($p == $paged) ? ' active' : '';
                $pagination .= '<a href="#" class="page' . $active . '" data-page="' . $p . '">' . $p . '</a>';
            }
            if ($paged < $total_pages) {
                $pagination .= '<a href="#" class="page next" data-page="' . ($paged + 1) . '">&#8250;</a>';
            }
            $pagination .= '</div>';
        }

        wp_send_json([
            'grid'  => $html . $pagination,
            'list'  => $html . $pagination,
            'found' => $query->found_posts,
        ]);

    } else {
        wp_send_json([
            'grid'  => '<p class="jobs-msg">Geen vacatures gevonden.</p>',
            'list'  => '<p class="jobs-msg">Geen vacatures gevonden.</p>',
            'found' => 0,
        ]);
    }

    wp_reset_postdata();
    wp_die();
}

add_action('wp_ajax_filter_jobs',        'ajax_filter_jobs');
add_action('wp_ajax_nopriv_filter_jobs', 'ajax_filter_jobs');
