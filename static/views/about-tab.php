<?php
/**
 * About tab content -- Built & maintained by UDX.
 *
 * @since 4.5.4
 */

if ( ! defined( 'ABSPATH' ) ) {
  exit;
}

$wp_stateless_udx_logo    = ud_get_stateless_media()->path('static/images/udx-dark.svg', 'url');
$wp_stateless_arch_svg    = ud_get_stateless_media()->path('static/images/about-gcp-architecture.svg', 'url');
$wp_stateless_contact_url = 'https://udx.io/contact/?utm_source=wp-stateless&utm_medium=plugin&utm_campaign=about-tab&utm_content=cta';
$wp_stateless_udx_url     = 'https://udx.io/?utm_source=wp-stateless&utm_medium=plugin&utm_campaign=about-tab&utm_content=byline';
$wp_stateless_docs_url    = ud_get_stateless_media()->get_docs_page_url('docs/');
$wp_stateless_github_url  = 'https://github.com/udx/wp-stateless';
?>
<div class="sm-about">
  <div class="sm-about-board">
    <div class="sm-about-rail">
      <div class="sm-about-header">
        <h2 class="sm-about-headline"><?php esc_html_e('When WordPress outgrows managed hosting.', 'stateless-media'); ?></h2>
        <p class="sm-about-lead">
          <?php esc_html_e('WP-Stateless is built and maintained by UDX. For over a decade we have architected and operated production WordPress platforms across Google Cloud, AWS GovCloud, and Azure Enterprise.', 'stateless-media'); ?>
        </p>
      </div>

      <dl class="sm-about-list">
        <div class="sm-about-item">
          <dt><?php esc_html_e('Unlimited Staging & Preview Environments', 'stateless-media'); ?></dt>
          <dd><?php esc_html_e('Every Git branch deploys an isolated WordPress container and database -- no more waiting on a single staging slot for redesigns, plugin updates, or client sign-off.', 'stateless-media'); ?></dd>
        </div>

        <div class="sm-about-item">
          <dt><?php esc_html_e('Multi-Cloud Architecture & Migrations', 'stateless-media'); ?></dt>
          <dd><?php esc_html_e('Production WordPress across Google Cloud, AWS GovCloud, and Azure Enterprise -- zero-downtime migrations, multi-terabyte media libraries, Multisite networks, and compliance-ready setups.', 'stateless-media'); ?></dd>
        </div>

        <div class="sm-about-item">
          <dt><?php esc_html_e('Direct Engineering Support', 'stateless-media'); ?></dt>
          <dd><?php esc_html_e('Keyless Workload Identity, Uniform Bucket-Level Access, global CDN and WAF hardening, and direct access to the engineers who build and run this stack -- working alongside your team or quietly behind the scenes.', 'stateless-media'); ?></dd>
        </div>
      </dl>

      <div class="sm-about-actions">
        <a class="button button-primary sm-about-cta" href="<?php echo esc_url($wp_stateless_contact_url); ?>" target="_blank" rel="noopener noreferrer">
          <?php esc_html_e('Talk to an Engineer', 'stateless-media'); ?>
        </a>
        <a class="sm-about-text-link" href="<?php echo esc_url($wp_stateless_docs_url); ?>" target="_blank" rel="noopener noreferrer">
          <?php esc_html_e('Documentation', 'stateless-media'); ?>
        </a>
        <a class="sm-about-text-link" href="<?php echo esc_url($wp_stateless_github_url); ?>" target="_blank" rel="noopener noreferrer">
          <?php esc_html_e('GitHub', 'stateless-media'); ?>
        </a>
      </div>

      <div class="sm-about-byline">
        <a href="<?php echo esc_url($wp_stateless_udx_url); ?>" target="_blank" rel="noopener noreferrer" class="sm-about-udx-link">
          <img src="<?php echo esc_url($wp_stateless_udx_logo); ?>" alt="UDX" class="sm-about-udx-logo">
        </a>
        <span><?php esc_html_e('Built and maintained by UDX', 'stateless-media'); ?> &middot; <a href="<?php echo esc_url($wp_stateless_udx_url); ?>" target="_blank" rel="noopener noreferrer">udx.io</a></span>
      </div>
    </div>

    <div class="sm-about-visual">
      <div class="sm-about-visual-head">
        <h3><?php esc_html_e('What modern WordPress cloud hosting looks like', 'stateless-media'); ?></h3>
        <p><?php esc_html_e('Example Google Cloud architecture: every Git branch deploys an isolated environment sharing one WP-Stateless media bucket and global edge CDN.', 'stateless-media'); ?></p>
      </div>
      <div class="sm-about-visual-frame">
        <img
          src="<?php echo esc_url($wp_stateless_arch_svg); ?>"
          alt="<?php esc_attr_e('Architecture diagram: Git branches deploy isolated WordPress environments in Google Cloud with Workload Identity, sharing one WP-Stateless Cloud Storage media bucket and Global Edge CDN.', 'stateless-media'); ?>"
          class="sm-about-svg"
        >
      </div>
    </div>
  </div>
</div>
