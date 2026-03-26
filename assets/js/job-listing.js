jQuery(document).ready(function ($) {

    // ── State: top-bar single-select filters ─────────────────────────────────
    var topFilters = {
        'job-location': '',
        'uren':         ''
    };

    // ── Read URL params for auto-selection ──────────────────────────────────
    // Friendly URL params (for linking from external pages):
    //   ?categorie=junior-werkvoorbereider      → job-category checkbox
    //   ?dienstverband=full-time                → job-type checkbox
    //   ?werkomgeving=hybride                   → werkomgeving checkbox
    //   ?ervaring=3                             → ervaring checkbox
    //   ?functie=assistent-uitvoerder           → functie checkbox
    //   ?plaats=zoetermeer                      → Plaats dropdown
    //   ?uren=32                                → Uren dropdown
    //   ?wpjlc_search=werkvoorbereider          → keyword search
    // Comma-separated for multiple: ?categorie=slug-a,slug-b

    function getUrlParam(name) {
        return new URLSearchParams(window.location.search).get(name) || '';
    }

    var urlSearch = getUrlParam('wpjlc_search');

    // Sidebar checkbox params: friendly name → taxonomy key
    var checkboxParamMap = {
        'categorie':     'job-category',
        'job_category':  'job-category',  // legacy
        'dienstverband': 'job-type',
        'job_type':      'job-type',       // legacy
        'werkomgeving':  'werkomgeving',
        'ervaring':      'ervaring',
        'functie':       'functie'
    };

    // Apply checkbox pre-selections
    $.each(checkboxParamMap, function (param, taxonomy) {
        var val = getUrlParam(param);
        if (!val) return;
        val.split(',').forEach(function (slug) {
            slug = slug.trim();
            if (!slug) return;
            var $group = $('.checkbox-group[data-taxonomy="' + taxonomy + '"]');
            $group.find('.filter-checkbox').each(function () {
                if ($(this).val() === slug) {
                    $(this).prop('checked', true);
                    $(this).closest('.checkbox-item').addClass('active').find('.custom-checkbox').addClass('checked');
                }
            });
        });
    });

    // Top-bar dropdown params
    var dropdownParamMap = {
        'plaats':        'job-location',
        'job_location':  'job-location',  // legacy
        'uren':          'uren'
    };

    $.each(dropdownParamMap, function (param, taxonomy) {
        var val = getUrlParam(param);
        if (!val) return;
        topFilters[taxonomy] = val;
        var $opts = $('.dropdown-options[data-taxonomy="' + taxonomy + '"]');
        $opts.find('.dropdown-option').each(function () {
            if ($(this).data('value') === val) {
                $opts.find('.dropdown-option').removeClass('selected');
                $(this).addClass('selected');
                $opts.closest('.top-filter-item').find('.tfi-label').text($(this).text().trim());
            }
        });
    });

    // ── Fetch jobs ────────────────────────────────────────────────────────────
    function fetchJobs(page) {
        page = page || 1;

        var filters = {
            action:         'filter_jobs',
            nonce:          job_ajax_obj.nonce,
            search:         urlSearch,
            paged:          page,
            posts_per_page: $('#jobs_per_page').val() || job_ajax_obj.default_per_page,
            order:          $('#sort_order').val() || 'desc'
        };

        urlSearch = ''; // clear after first use

        // Top-bar single-select
        $.each(topFilters, function (taxonomy, value) {
            if (value) filters[taxonomy] = [value];
        });

        // Sidebar multi-select checkboxes
        $('.checkbox-group').each(function () {
            var taxonomy = $(this).data('taxonomy');
            if (!taxonomy) return;
            var checked = [];
            $(this).find('.filter-checkbox:checked').each(function () {
                checked.push($(this).val());
            });
            if (checked.length) {
                filters[taxonomy] = filters[taxonomy]
                    ? filters[taxonomy].concat(checked)
                    : checked;
            }
        });

        $.ajax({
            url:  job_ajax_obj.ajax_url,
            type: 'POST',
            data: filters,
            beforeSend: function () {
                $('#job-results-grid, #job-results-list').html('<p class="jobs-msg">Bezig met laden&hellip;</p>');
            },
            success: function (res) {
                if (res && res.grid !== undefined) {
                    $('#job-results-grid').html(res.grid);
                    $('#job-results-list').html(res.list);
                }
            },
            error: function () {
                $('#job-results-grid, #job-results-list').html('<p class="jobs-msg">Er is een fout opgetreden.</p>');
            }
        });
    }

    // ── Top filter bar: open/close ────────────────────────────────────────────
    $(document).on('click', '.top-filter-trigger', function (e) {
        e.stopPropagation();
        var $item   = $(this).closest('.top-filter-item');
        var wasOpen = $item.hasClass('open');
        $('.top-filter-item').removeClass('open');
        if (!wasOpen) {
            $item.addClass('open');
            $item.find('.dropdown-search-input').first().focus();
        }
    });

    $(document).on('click', function (e) {
        if (!$(e.target).closest('.top-filter-item').length) {
            $('.top-filter-item').removeClass('open');
        }
    });

    // Store original labels
    $('.tfi-label').each(function () {
        $(this).data('original', $(this).text().trim());
    });

    // ── Dropdown search ───────────────────────────────────────────────────────
    $(document).on('input', '.dropdown-search-input', function () {
        var query    = $(this).val().toLowerCase().trim();
        var targetId = $(this).data('target-options');
        var $opts    = $('#' + targetId);
        var hasAny   = false;

        $opts.find('.dropdown-option').each(function () {
            var val  = $(this).data('value');
            var text = $(this).text().toLowerCase();
            if (val === '' || !query || text.indexOf(query) !== -1) {
                $(this).removeClass('hidden');
                if (val !== '') hasAny = true;
            } else {
                $(this).addClass('hidden');
            }
        });
        $opts.find('.dropdown-no-results').toggle(!hasAny && query !== '');
    });

    // ── Dropdown option select ────────────────────────────────────────────────
    $(document).on('click', '.dropdown-option', function (e) {
        e.stopPropagation();
        var $opts    = $(this).closest('.dropdown-options');
        var taxonomy = $opts.data('taxonomy');
        var value    = $(this).data('value');
        var label    = $(this).text().trim();

        topFilters[taxonomy] = value;

        $opts.find('.dropdown-option').removeClass('selected');
        $(this).addClass('selected');

        var $trigger = $opts.closest('.top-filter-item').find('.tfi-label');
        $trigger.text(value ? label : $trigger.data('original'));

        $opts.closest('.top-filter-item').removeClass('open');
        $opts.closest('.top-filter-dropdown').find('.dropdown-search-input').val('');
        $opts.find('.dropdown-option').removeClass('hidden');
        $opts.find('.dropdown-no-results').hide();

        fetchJobs();
    });

    // ── Sort / per page ───────────────────────────────────────────────────────
    $(document).on('change', '#jobs_per_page, #sort_order', function () {
        fetchJobs();
    });

    // ── Sidebar checkboxes ────────────────────────────────────────────────────
    $(document).on('click', '.checkbox-item', function (e) {
        e.preventDefault();
        var $item   = $(this);
        var $cb     = $item.find('.filter-checkbox');
        var $circle = $item.find('.custom-checkbox');
        var checked = !$cb.prop('checked');

        $cb.prop('checked', checked);
        $circle.toggleClass('checked', checked);
        $item.toggleClass('active', checked);
        fetchJobs();
    });

    // ── Reset ─────────────────────────────────────────────────────────────────
    $(document).on('click', '.reset-button', function (e) {
        e.preventDefault();

        topFilters = { 'job-location': '', 'uren': '' };

        $('.dropdown-option').removeClass('selected');
        $('.dropdown-options').each(function () {
            $(this).find('.dropdown-option').first().addClass('selected');
        });
        $('.tfi-label').each(function () {
            $(this).text($(this).data('original'));
        });

        $('.filter-checkbox').prop('checked', false);
        $('.custom-checkbox').removeClass('checked');
        $('.checkbox-item').removeClass('active');

        fetchJobs();
    });

    // ── Pagination ────────────────────────────────────────────────────────────
    $(document).on('click', '#job-results-grid .pagination a, #job-results-list .pagination a', function (e) {
        e.preventDefault();
        var page = parseInt($(this).data('page'), 10);
        if (page) {
            fetchJobs(page);
            $('html, body').animate({ scrollTop: $('#jobListing').offset().top - 60 }, 300);
        }
    });

    // ── Mobile sidebar ────────────────────────────────────────────────────────
    $(document).on('click', '.mobile-filter-toggle', function () {
        $('.custom-job-listing .sidebar').toggleClass('active');
    });

    $(document).on('click', '.close-sidebar', function () {
        $('.custom-job-listing .sidebar').removeClass('active');
    });

    $(document).on('click', function (e) {
        if (
            $('.custom-job-listing .sidebar').hasClass('active') &&
            !$(e.target).closest('.sidebar, .mobile-filter-toggle').length
        ) {
            $('.custom-job-listing .sidebar').removeClass('active');
        }
    });

    $(document).on('keydown', function (e) {
        if (e.key === 'Escape') {
            $('.custom-job-listing .sidebar').removeClass('active');
            $('.top-filter-item').removeClass('open');
        }
    });

    // ── Initial load ──────────────────────────────────────────────────────────
    fetchJobs();
});
