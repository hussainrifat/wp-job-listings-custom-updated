<?php

function render_custom_job_listing() {
    ob_start();

    $get_terms_safe = function($taxonomy) {
        $terms = get_terms(['taxonomy' => $taxonomy, 'hide_empty' => false]);
        return (!is_wp_error($terms) && is_array($terms)) ? $terms : [];
    };

    // Top bar taxonomies
    $job_locations = $get_terms_safe('job-location'); // Plaats
    $uren_terms    = $get_terms_safe('uren');          // Uren

    // Sidebar taxonomies
    $job_types      = $get_terms_safe('job-type');     // Dienstverband
    $job_categories = $get_terms_safe('job-category'); // Categorie
    $werkomgevingen = $get_terms_safe('werkomgeving'); // Werkomgeving
    $ervaring_terms = $get_terms_safe('ervaring');     // Ervaring
    $functies       = $get_terms_safe('functie');      // Functie

    // Fallback sidebar lists
    $default_types = [
        ['slug' => 'full-time',    'name' => 'Full time'],
        ['slug' => 'part-time',    'name' => 'Part time'],
        ['slug' => 'project-werk', 'name' => 'Project werk'],
        ['slug' => 'stage',        'name' => 'Stage'],
    ];
    $default_categories = [
        ['slug' => 'civiele-techniek', 'name' => 'Civiele Techniek'],
        ['slug' => 'infra',            'name' => 'Infra'],
        ['slug' => 'grondverzet',      'name' => 'Grondverzet'],
    ];
    $default_ervaring = [
        ['slug' => '1', 'name' => '1+'],
        ['slug' => '2', 'name' => '2+'],
        ['slug' => '3', 'name' => '3+'],
        ['slug' => '4', 'name' => '4+'],
        ['slug' => '5', 'name' => '5+'],
    ];

    $display_types      = !empty($job_types)      ? array_map(fn($t) => ['slug' => $t->slug, 'name' => $t->name], $job_types)      : $default_types;
    $display_categories = !empty($job_categories) ? array_map(fn($t) => ['slug' => $t->slug, 'name' => $t->name], $job_categories) : $default_categories;
    $display_ervaring   = !empty($ervaring_terms) ? array_map(fn($t) => ['slug' => $t->slug, 'name' => $t->name], $ervaring_terms)  : $default_ervaring;

    $settings         = get_option('wpjlc_settings');
    $default_per_page = $settings['jobs_per_page'] ?? '9';
    $per_page_options = [6, 9, 12, 15, 18];
    ?>
<div id="jobListing" class="custom-job-listing">

    <!-- TOP FILTER BAR -->
    <div class="top-filter-bar">

        <!-- Plaats (job-location) -->
        <div class="top-filter-item" id="tfi-locatie">
            <div class="top-filter-trigger" data-target="tfi-locatie">
                <span class="tfi-label">Plaats</span>
                <span class="chevron"></span>
            </div>
            <div class="top-filter-dropdown">
                <div class="dropdown-search-wrap">
                    <input type="text" class="dropdown-search-input" placeholder="Zoek plaats..." data-target-options="opts-locatie">
                </div>
                <div class="dropdown-options" id="opts-locatie" data-taxonomy="job-location" data-selected="">
                    <button class="dropdown-option selected" data-value="">Alle plaatsen</button>
                    <?php foreach ($job_locations as $term): ?>
                    <button class="dropdown-option" data-value="<?php echo esc_attr($term->slug); ?>">
                        <?php echo esc_html($term->name); ?>
                    </button>
                    <?php endforeach; ?>
                    <div class="dropdown-no-results">Geen resultaten</div>
                </div>
            </div>
        </div>

        <!-- Uren (uren taxonomy) -->
        <div class="top-filter-item" id="tfi-uren">
            <div class="top-filter-trigger" data-target="tfi-uren">
                <span class="tfi-label">Uren</span>
                <span class="chevron"></span>
            </div>
            <div class="top-filter-dropdown">
                <div class="dropdown-search-wrap">
                    <input type="text" class="dropdown-search-input" placeholder="Zoek uren..." data-target-options="opts-uren">
                </div>
                <div class="dropdown-options" id="opts-uren" data-taxonomy="uren" data-selected="">
                    <button class="dropdown-option selected" data-value="">Alle uren</button>
                    <?php foreach ($uren_terms as $term): ?>
                    <button class="dropdown-option" data-value="<?php echo esc_attr($term->slug); ?>">
                        <?php echo esc_html($term->name); ?>
                    </button>
                    <?php endforeach; ?>
                    <div class="dropdown-no-results">Geen resultaten</div>
                </div>
            </div>
        </div>

    </div><!-- /.top-filter-bar -->

    <div class="main-container">

        <!-- SIDEBAR -->
        <div class="col sidebar">
            <a href="javascript:void(0)" class="close-sidebar" style="display:none;">&#215;</a>

            <div class="sidebar-hero">
                <div class="sidebar-hero-bg"></div>
                <p class="sidebar-hero-text">Vind de baan die bij jou past!</p>
            </div>

            <div class="sidebar-header">
                <h3 class="sidebar-heading">Filters</h3>
                <a href="javascript:void(0)" class="reset-button">Reset</a>
            </div>

            <!-- Dienstverband (job-type) -->
            <div class="filter-group">
                <h4 class="filter-heading">Dienstverband</h4>
                <div class="filter-items checkbox-group" data-taxonomy="job-type">
                    <?php foreach ($display_types as $item): ?>
                    <label class="filter-item checkbox-item">
                        <span class="custom-checkbox"></span>
                        <input type="checkbox" value="<?php echo esc_attr($item['slug']); ?>" class="filter-checkbox">
                        <?php echo esc_html($item['name']); ?>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Categorie (job-category) -->
            <div class="filter-group">
                <h4 class="filter-heading">Categorie</h4>
                <div class="filter-items checkbox-group" data-taxonomy="job-category">
                    <?php foreach ($display_categories as $item): ?>
                    <label class="filter-item checkbox-item">
                        <span class="custom-checkbox"></span>
                        <input type="checkbox" value="<?php echo esc_attr($item['slug']); ?>" class="filter-checkbox">
                        <?php echo esc_html($item['name']); ?>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Werkomgeving -->
            <div class="filter-group">
                <h4 class="filter-heading">Werkomgeving</h4>
                <div class="filter-items checkbox-group" data-taxonomy="werkomgeving">
                    <?php foreach ($werkomgevingen as $term): ?>
                    <label class="filter-item checkbox-item">
                        <span class="custom-checkbox"></span>
                        <input type="checkbox" value="<?php echo esc_attr($term->slug); ?>" class="filter-checkbox">
                        <?php echo esc_html($term->name); ?>
                    </label>
                    <?php endforeach; ?>
                    <?php if (empty($werkomgevingen)): ?>
                    <?php foreach (['Binnen','Buiten','Hybride'] as $w): ?>
                    <label class="filter-item checkbox-item">
                        <span class="custom-checkbox"></span>
                        <input type="checkbox" value="<?php echo esc_attr(sanitize_title($w)); ?>" class="filter-checkbox">
                        <?php echo esc_html($w); ?>
                    </label>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Ervaring (ervaring taxonomy) -->
            <div class="filter-group">
                <h4 class="filter-heading">Ervaring</h4>
                <div class="filter-items checkbox-group" data-taxonomy="ervaring">
                    <?php foreach ($display_ervaring as $item): ?>
                    <label class="filter-item checkbox-item">
                        <span class="custom-checkbox"></span>
                        <input type="checkbox" value="<?php echo esc_attr($item['slug']); ?>" class="filter-checkbox">
                        <?php echo esc_html($item['name']); ?>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Functie -->
            <?php if (!empty($functies)): ?>
            <div class="filter-group">
                <h4 class="filter-heading">Functie</h4>
                <div class="filter-items checkbox-group" data-taxonomy="functie">
                    <?php foreach ($functies as $term): ?>
                    <label class="filter-item checkbox-item">
                        <span class="custom-checkbox"></span>
                        <input type="checkbox" value="<?php echo esc_attr($term->slug); ?>" class="filter-checkbox">
                        <?php echo esc_html($term->name); ?>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

        </div><!-- /.sidebar -->

        <!-- JOBS CONTENT -->
        <div class="col jobs-content">
            <div class="content">
                <div class="content-top-row">
                    <div class="mobile-filter-toggle">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="6" x2="20" y2="6"/><line x1="8" y1="12" x2="20" y2="12"/><line x1="12" y1="18" x2="20" y2="18"/></svg>
                        <span>Filters</span>
                    </div>
                    <h2 class="section-heading">Voorgestelde banen</h2>
                    <div class="content-controls">
                        <select id="jobs_per_page" class="control-select">
                            <?php foreach ($per_page_options as $val): ?>
                            <option value="<?php echo esc_attr($val); ?>" <?php selected($val, $default_per_page); ?>><?php echo esc_html($val); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select id="sort_order" class="control-select">
                            <option value="desc">Nieuwste</option>
                            <option value="asc">Oudste</option>
                        </select>
                    </div>
                </div>

                <div id="job-results-grid" class="jobs-grid"></div>
                <div id="job-results-list" class="jobs-list" style="display:none;"></div>
            </div>
        </div>

    </div><!-- /.main-container -->
</div><!-- /#jobListing -->
<?php
    return ob_get_clean();
}

function register_custom_job_listing_shortcode() {
    add_shortcode('custom_job_listing', 'render_custom_job_listing');
}
add_action('init', 'register_custom_job_listing_shortcode');
