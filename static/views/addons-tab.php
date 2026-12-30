<?php
if ( ! defined( 'ABSPATH' ) ) {
  exit;
}

$default_addon_icon = ud_get_stateless_media()->path('static/images/stateless.svg', 'url');
?>
<p>
  <?php esc_html_e('Some WordPress plugins override or provide additional features for the Media Library, image upload, and processing. These add-ons offer compatibility features to ensure smooth operation and support the behavior of other plugins alongside WP-Stateless.', 'stateless-media'); ?>
</p>

<p>
  <?php
  echo wp_kses_post(
    sprintf(
      /* translators: 1: GitHub issues URL, 2: WordPress.org support forum URL */
      __("If you experience any issues please contact us on <a href='%1\$s' target='_blank' rel='noreferrer nofollow'>GitHub</a> or <a href='%2\$s' target='_blank' rel='noreferrer nofollow'>Support page</a>.", 'stateless-media'),
      esc_url('https://github.com/udx/wp-stateless/issues'),
      esc_url('https://wordpress.org/support/plugin/wp-stateless/')
    )
  );
  ?>
</p>

<div class="addons-filter">
  <ul class="subsubsub">
    <?php
      foreach ($filters as $id => $filter) {
        ?>

        <li class="<?php echo esc_attr($id); ?>">
          <a href="<?php echo esc_url(sprintf($url, rawurlencode($id))); ?>" <?php if ( $id == $current_filter ) echo 'class="current" aria-current="page"'; ?>>
            <?php echo wp_kses_post(sprintf($filter->title, (int) $filter->count)); ?>
          </a>
          <?php if ( $id !== 'inactive' ) echo '|'; ?>
        </li>

        <?php
      }
    ?>
  </ul>
</div>

<div class="addons-list">
  <?php foreach ($addons as $id => $addon) : ?>
      <?php $icon_src = !empty($addon->icon) ? $addon->icon : $default_addon_icon; ?>

      <div class="addon-card <?php echo esc_attr($addon->card_class); ?>">

        <?php if ($addon->status) : ?>
          <div class="addon-status"><?php echo esc_html($addon->status); ?></div>
        <?php endif; ?>

        <div class="addon-head">
          <div class="addon-icon">
            <a href="<?php echo esc_url($addon->link); ?>" target="_blank" rel="noopener noreferrer">
              <img src="<?php echo esc_url($icon_src); ?>" alt="<?php echo esc_attr($addon->title); ?>">
            </a>
          </div>

          <div class="addon-info">
            <h2 class="addon-title">
              <a href="<?php echo esc_url($addon->link); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($addon->title); ?></a>
            </h2>

            <div class="addon-description"><?php echo wp_kses_post($addon->description); ?></div>
          </div>
        </div>

        <div class="addon-actions">
          <div class="hs-web-interactive-inline hs-wrap" data-hubspot-wrapper-cta-id="<?php echo esc_attr($addon->hubspot_id); ?>">
            <?php if ( !empty($addon->activate_link) ) : ?>
              <a href="<?php echo esc_url($addon->activate_link); ?>"
                class="button-action button button-primary <?php if ( $addon->active ) echo 'disabled'; ?>"
              ><?php esc_html_e('Activate', 'stateless-media'); ?></a>
            <?php else : ?>

              <?php if ( !empty($addon->hubspot_link) ) : ?>
                <a href="<?php echo esc_url($addon->hubspot_link); ?>"
                  class="hs-inline-web-interactive-<?php echo esc_attr($addon->hubspot_id); ?> button-action button button-primary"
                  data-hubspot-cta-id="<?php echo esc_attr($addon->hubspot_id); ?>"
                  target="_blank" rel="noopener noreferrer"
                ><?php esc_html_e('Download', 'stateless-media'); ?></a>
              <?php else : ?>
                <a href="<?php echo esc_url($addon->wp); ?>"
                  class="button-action button button-primary"
                  target="_blank" rel="noopener noreferrer"
                ><?php esc_html_e('Download', 'stateless-media'); ?></a>
              <?php endif; ?>

            <?php endif; ?>
          </div>

          <div class="addon-secondary-actions">
            <a href="<?php echo esc_url($addon->link); ?>" class="addon-secondary-link" target="_blank" rel="noopener noreferrer">
              <span class="dashicons dashicons-book-alt"></span> <?php esc_html_e('Docs', 'stateless-media'); ?>
            </a>

            <?php if ($addon->wp) : ?>
              <a href="<?php echo esc_url($addon->wp); ?>" class="addon-secondary-link" target="_blank" rel="noopener noreferrer">
                <span class="dashicons dashicons-wordpress"></span> <?php esc_html_e('WordPress', 'stateless-media'); ?>
              </a>
            <?php endif; ?>

            <?php if ($addon->repo) : ?>
              <a href="<?php echo esc_url('https://github.com/' . ltrim((string) $addon->repo, '/')); ?>" class="addon-secondary-link" target="_blank" rel="noopener noreferrer">
                <span class="dashicons dashicons-external"></span> <?php esc_html_e('GitHub', 'stateless-media'); ?>
              </a>
            <?php endif; ?>
          </div>
        </div>

      </div>

  <?php endforeach; ?>
</div>
