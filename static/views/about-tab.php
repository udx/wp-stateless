<?php
/**
 * About tab content -- Built & maintained by UDX.
 *
 * @since 4.5.4
 */

$domain      = ud_get_stateless_media()->domain;
$udx_logo    = ud_get_stateless_media()->path('static/images/udx-dark.svg', 'url');
$arch_svg    = ud_get_stateless_media()->path('static/images/about-gcp-architecture.svg', 'url');
$contact_url = 'https://udx.io/contact/?utm_source=wp-stateless&utm_medium=plugin&utm_campaign=about-tab&utm_content=cta';
$udx_url     = 'https://udx.io/?utm_source=wp-stateless&utm_medium=plugin&utm_campaign=about-tab&utm_content=byline';
$docs_url    = ud_get_stateless_media()->get_docs_page_url('docs/');
$github_url  = 'https://github.com/udx/wp-stateless';
?>
<div class="sm-about">
  <div class="sm-about-board">
    <div class="sm-about-rail">
      <div class="sm-about-header">
        <h2 class="sm-about-headline"><?php esc_html_e('When a WordPress site outgrows managed hosting.', $domain); ?></h2>
        <p class="sm-about-lead">
          <?php esc_html_e('WP-Stateless is built and maintained by UDX. For over a decade we have engineered and run high-traffic WordPress platforms across Google Cloud, AWS GovCloud, and Azure Enterprise -- backing up webmasters, solo developers, and in-house teams when a client gets too big for one host or one person to carry alone.', $domain); ?>
        </p>
      </div>

      <dl class="sm-about-list">
        <div class="sm-about-item">
          <dt><?php esc_html_e('Unlimited Staging & Dev Environments', $domain); ?></dt>
          <dd><?php esc_html_e('Outgrowing fixed staging slots on WP Engine or Kinsta? Every Git branch gets its own isolated WordPress container and database so you can ship redesigns and upgrades without breaking production.', $domain); ?></dd>
        </div>

        <div class="sm-about-item">
          <dt><?php esc_html_e('Multi-Cloud Infrastructure & Migrations', $domain); ?></dt>
          <dd><?php esc_html_e('More than 10 years running WordPress in production across Google Cloud, AWS (including GovCloud), and Azure Enterprise -- zero-downtime migrations, multi-terabyte media libraries, Multisite, and compliance-ready setups.', $domain); ?></dd>
        </div>

        <div class="sm-about-item">
          <dt><?php esc_html_e('Senior Cloud Backup Without Losing Your Client', $domain); ?></dt>
          <dd><?php esc_html_e('Whether you are a one-person shop needing an infrastructure partner behind the scenes or an internal web team tired of fighting IAM, CDN, and WAF issues -- you talk directly to the engineers who run this stack.', $domain); ?></dd>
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
        <span><?php esc_html_e('Built and maintained by UDX', $domain); ?> &middot; <?php esc_html_e('10+ years of multi-cloud WordPress engineering', $domain); ?> &middot; <a href="<?php echo esc_url($udx_url); ?>" target="_blank" rel="noopener noreferrer">udx.io</a></span>
      </div>
    </div>

    <div class="sm-about-visual">
      <div class="sm-about-visual-head">
        <h3><?php esc_html_e('What modern WordPress cloud hosting looks like', $domain); ?></h3>
        <p><?php esc_html_e('Example Google Cloud setup: every Git branch deploys an isolated environment sharing one WP-Stateless media bucket and global edge CDN.', $domain); ?></p>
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
