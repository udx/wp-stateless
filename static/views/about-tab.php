<?php
/**
 * About tab content -- Built & maintained by UDX.
 *
 * @since 4.5.4
 */

$domain      = ud_get_stateless_media()->domain;
$udx_logo    = ud_get_stateless_media()->path('static/images/udx-dark.svg', 'url');
$arch_svg    = ud_get_stateless_media()->path('static/images/about-gcp-architecture.svg', 'url');
$contact_url = 'https://udx.io/contact/?utm_source=wp-stateless&utm_medium=plugin&utm_campaign=about-tab';
$udx_url     = 'https://udx.io/?utm_source=wp-stateless&utm_medium=plugin&utm_campaign=about-tab';
$docs_url    = ud_get_stateless_media()->get_docs_page_url('docs/');
$github_url  = 'https://github.com/udx/wp-stateless';
?>
<div class="sm-about">
  <div class="sm-about-board">
    <div class="sm-about-rail">
      <div class="sm-about-header">
        <h2 class="sm-about-headline"><?php esc_html_e('WordPress on Google Cloud, without the hosting ceiling.', $domain); ?></h2>
        <p class="sm-about-lead">
          <?php esc_html_e('WP-Stateless is built and maintained by UDX. We run media-heavy WordPress platforms in Google Cloud every day -- when your staging workflow or traffic outgrows managed hosting, our engineers help you move up cleanly.', $domain); ?>
        </p>
      </div>

      <dl class="sm-about-list">
        <div class="sm-about-item">
          <dt><?php esc_html_e('Unlimited Staging & Preview Environments', $domain); ?></dt>
          <dd><?php esc_html_e('Spin up an isolated WordPress container and database for every Git branch instead of fighting fixed staging slots on WP Engine or Kinsta.', $domain); ?></dd>
        </div>

        <div class="sm-about-item">
          <dt><?php esc_html_e('Media-Heavy Migrations & Scale', $domain); ?></dt>
          <dd><?php esc_html_e('Move multi-terabyte Cloud Storage libraries, Multisite networks, and high-traffic publishing sites off legacy hosts without downtime.', $domain); ?></dd>
        </div>

        <div class="sm-about-item">
          <dt><?php esc_html_e('Direct Access to Senior Engineers', $domain); ?></dt>
          <dd><?php esc_html_e('Keyless Workload Identity, Uniform Bucket-Level Access, CDN and WAF hardening -- whether you are a solo dev at a museum or a larger web team, you talk directly to the engineers who run this stack.', $domain); ?></dd>
        </div>
      </dl>

      <div class="sm-about-actions">
        <a class="button button-primary sm-about-cta" href="<?php echo esc_url($contact_url); ?>" target="_blank" rel="noopener noreferrer">
          <?php esc_html_e('Talk to a UDX Engineer', $domain); ?>
        </a>
        <a class="sm-about-text-link" href="<?php echo esc_url($docs_url); ?>" target="_blank" rel="noopener noreferrer">
          <?php esc_html_e('Documentation', $domain); ?>
        </a>
        <a class="sm-about-text-link" href="<?php echo esc_url($github_url); ?>" target="_blank" rel="noopener noreferrer">
          <?php esc_html_e('GitHub', $domain); ?>
        </a>
      </div>

      <div class="sm-about-byline">
        <a href="<?php echo esc_url($udx_url); ?>" target="_blank" rel="noopener noreferrer" class="sm-about-udx-link">
          <img src="<?php echo esc_url($udx_logo); ?>" alt="UDX" class="sm-about-udx-logo">
        </a>
        <span><?php esc_html_e('Built and maintained by UDX', $domain); ?> &middot; <a href="<?php echo esc_url($udx_url); ?>" target="_blank" rel="noopener noreferrer">udx.io</a></span>
      </div>
    </div>

    <div class="sm-about-visual">
      <div class="sm-about-visual-head">
        <h3><?php esc_html_e('What WordPress on Google Cloud looks like', $domain); ?></h3>
        <p><?php esc_html_e('Every Git branch deploys an isolated environment sharing one WP-Stateless media bucket and global edge CDN.', $domain); ?></p>
      </div>
      <div class="sm-about-visual-frame">
        <img
          src="<?php echo esc_url($arch_svg); ?>"
          alt="<?php esc_attr_e('Architecture diagram: Git branches deploy isolated WordPress environments in Google Cloud with Workload Identity, sharing one WP-Stateless Cloud Storage media bucket and Global Edge CDN.', $domain); ?>"
          class="sm-about-svg"
        >
      </div>
    </div>
  </div>
</div>
