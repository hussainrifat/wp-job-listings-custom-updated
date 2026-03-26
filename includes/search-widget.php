<?php

function render_job_search_widget( $atts ) {
    $atts = shortcode_atts([
        'target_url' => 'https://www.connectciviel.nl/beschikbare-vacatures/',
        'placeholder' => 'zoek op titel of functie',
        'button_text' => 'Zoek vacature',
    ], $atts, 'job_search_widget');

    $target_url  = esc_url($atts['target_url']);
    $placeholder = esc_attr($atts['placeholder']);
    $button_text = esc_html($atts['button_text']);

    ob_start();
    ?>
<div class="wpjlc-search-widget">
    <form class="wpjlc-search-form" action="<?php echo $target_url; ?>" method="get"
          style="display:flex;align-items:center;background:#fff;border-radius:60px;box-shadow:0 4px 24px rgba(26,37,64,0.13);padding:6px 6px 6px 24px;border:none;gap:0;">
        <input
            type="text"
            name="wpjlc_search"
            class="wpjlc-search-input"
            placeholder="<?php echo $placeholder; ?>"
            autocomplete="off"
            style="flex:1;border:none;outline:none;box-shadow:none;background:transparent;font-size:15px;color:#1a2540;padding:10px 0;margin:0;border-radius:0;font-family:inherit;"
        >
        <button type="submit" class="wpjlc-search-btn"
                style="flex-shrink:0;border:none;cursor:pointer;background:#E8A020;color:#1a2540;font-size:15px;font-weight:600;padding:14px 32px;border-radius:50px;white-space:nowrap;line-height:1;margin:0;box-shadow:none;font-family:inherit;">
            <?php echo $button_text; ?>
        </button>
    </form>
</div>
    <?php
    return ob_get_clean();
}

add_shortcode('job_search_widget', 'render_job_search_widget');

// Enqueue search widget styles on any page that has the shortcode
function wpjlc_enqueue_search_widget_assets() {
    global $post;
    if (
        is_a($post, 'WP_Post') &&
        has_shortcode($post->post_content, 'job_search_widget')
    ) {
        wp_enqueue_style(
            'wpjlc-search-widget',
            WPJLC_PLUGIN_URL . 'assets/css/search-widget.css',
            [],
            '1.0.0'
        );
    }
}
add_action('wp_enqueue_scripts', 'wpjlc_enqueue_search_widget_assets');
