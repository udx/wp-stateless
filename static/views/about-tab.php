<?php
/**
 * About tab content -- Built & maintained by UDX.
 *
 * @since 4.5.4
 */

$domain      = ud_get_stateless_media()->domain;
$udx_logo    = ud_get_stateless_media()->path('static/images/udx-dark.svg', 'url');
$contact_url = 'https://udx.io/contact/?utm_source=wp-stateless&utm_medium=plugin&utm_campaign=about-tab';
$udx_url     = 'https://udx.io/?utm_source=wp-stateless&utm_medium=plugin&utm_campaign=about-tab';
$docs_url    = ud_get_stateless_media()->get_docs_page_url('docs/');
$github_url  = 'https://github.com/udx/wp-stateless';
?>
<div class="sm-about">
  <div class="sm-about-intro">
    <div class="sm-about-brand-row">
      <a href="<?php echo esc_url($udx_url); ?>" target="_blank" rel="noopener noreferrer" class="sm-about-udx-link">
        <img src="<?php echo esc_url($udx_logo); ?>" alt="UDX" class="sm-about-udx-logo">
      </a>
    </div>
    <h2 class="sm-about-headline"><?php esc_html_e('WordPress on Google Cloud, without the hosting ceiling.', $domain); ?></h2>
    <p class="sm-about-lead">
      <?php esc_html_e('WP-Stateless is built and maintained by UDX. We run media-heavy, high-traffic WordPress platforms in Google Cloud every day -- when your site or staging workflow outgrows traditional managed hosting, our engineers help you move up cleanly.', $domain); ?>
    </p>
    <div class="sm-about-actions">
      <a class="button button-primary sm-about-cta" href="<?php echo esc_url($contact_url); ?>" target="_blank" rel="noopener noreferrer">
        <?php esc_html_e('Talk to a UDX Engineer', $domain); ?>
      </a>
      <a class="button sm-about-secondary" href="<?php echo esc_url($docs_url); ?>" target="_blank" rel="noopener noreferrer">
        <?php esc_html_e('Documentation', $domain); ?>
      </a>
      <a class="sm-about-text-link" href="<?php echo esc_url($github_url); ?>" target="_blank" rel="noopener noreferrer">
        <?php esc_html_e('GitHub', $domain); ?> &rarr;
      </a>
    </div>
  </div>

  <div class="sm-about-canvas" role="img" aria-label="<?php esc_attr_e('Architecture diagram: Git branches deploy isolated WordPress environments in Google Cloud, sharing one WP-Stateless Cloud Storage media bucket and global CDN.', $domain); ?>">
    <div class="sm-about-canvas-header">
      <span class="sm-about-canvas-title"><?php esc_html_e('What WordPress on Google Cloud looks like', $domain); ?></span>
      <span class="sm-about-canvas-sub"><?php esc_html_e('Every Git branch gets its own live environment -- zero duplicated media, zero static keys.', $domain); ?></span>
    </div>

    <div class="sm-about-arch">
      <div class="sm-about-col">
        <div class="sm-about-col-label"><?php esc_html_e('Git Branches', $domain); ?></div>
        <div class="sm-about-stack">
          <div class="sm-about-node sm-about-node-prod">
            <span class="sm-about-dot sm-about-dot-live"></span>
            <code>production</code>
          </div>
          <div class="sm-about-node">
            <span class="sm-about-dot"></span>
            <code>staging</code>
          </div>
          <div class="sm-about-node">
            <span class="sm-about-dot"></span>
            <code>feature/redesign</code>
          </div>
          <div class="sm-about-node sm-about-node-more">
            <span>+ <?php esc_html_e('any branch', $domain); ?></span>
          </div>
        </div>
      </div>

      <div class="sm-about-arrow" aria-hidden="true">&rarr;</div>

      <div class="sm-about-col">
        <div class="sm-about-col-label"><?php esc_html_e('Isolated GCP Environments', $domain); ?></div>
        <div class="sm-about-stack">
          <div class="sm-about-env sm-about-env-prod">
            <strong>www.yoursite.com</strong>
            <span><?php esc_html_e('Auto-scaled GKE + isolated DB', $domain); ?></span>
          </div>
          <div class="sm-about-env">
            <strong>staging.yoursite.com</strong>
            <span><?php esc_html_e('Full-stack preview + isolated DB', $domain); ?></span>
          </div>
          <div class="sm-about-env">
            <strong>redesign.preview</strong>
            <span><?php esc_html_e('Disposable branch preview', $domain); ?></span>
          </div>
          <div class="sm-about-env sm-about-node-more">
            <span><?php esc_html_e('Unlimited environments, delete branch to tear down', $domain); ?></span>
          </div>
        </div>
      </div>

      <div class="sm-about-arrow" aria-hidden="true">&rarr;</div>

      <div class="sm-about-col sm-about-col-storage">
        <div class="sm-about-col-label"><?php esc_html_e('Shared Media & Edge', $domain); ?></div>
        <div class="sm-about-storage-box">
          <div class="sm-about-storage-block">
            <strong><?php esc_html_e('Google Cloud Storage', $domain); ?></strong>
            <p><?php esc_html_e('One WP-Stateless media bucket shared across every environment. No syncing gigabytes of uploads between staging and production.', $domain); ?></p>
          </div>
          <div class="sm-about-storage-divider"></div>
          <div class="sm-about-storage-block">
            <strong><?php esc_html_e('Global Edge CDN & WAF', $domain); ?></strong>
            <p><?php esc_html_e('Keyless Workload Identity auth, Uniform Bucket-Level Access, edge caching, and automated backups built in.', $domain); ?></p>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="sm-about-pillars">
    <div class="sm-about-pillar">
      <h3><?php esc_html_e('Unlimited Staging & Dev Environments', $domain); ?></h3>
      <p>
        <?php esc_html_e('Outgrowing fixed staging slots on WP Engine or Kinsta? Spin up an isolated WordPress container and database for every branch, redesign, or major plugin upgrade.', $domain); ?>
      </p>
    </div>

    <div class="sm-about-pillar">
      <h3><?php esc_html_e('Media-Heavy Migrations & Architecture', $domain); ?></h3>
      <p>
        <?php esc_html_e('Multi-terabyte Cloud Storage libraries, Multisite networks, WooCommerce and high-traffic publishing, and zero-downtime migrations without broken URLs.', $domain); ?>
      </p>
    </div>

    <div class="sm-about-pillar">
      <h3><?php esc_html_e('Direct Access to Senior Engineers', $domain); ?></h3>
      <p>
        <?php esc_html_e('From a solo web developer at a museum to university and media teams running dozens of sites -- you work directly with the engineers who build and run this stack.', $domain); ?>
      </p>
    </div>
  </div>

  <div class="sm-about-footer">
    <p><?php esc_html_e('Stuck on staging workflows, GCP IAM, or scaling WordPress? Send us a note -- no sales funnel, direct reply from an engineer.', $domain); ?></p>
    <div class="sm-about-footer-links">
      <a class="button button-primary sm-about-cta" href="<?php echo esc_url($contact_url); ?>" target="_blank" rel="noopener noreferrer">
        <?php esc_html_e('Get in Touch', $domain); ?>
      </a>
      <a class="sm-about-text-link" href="<?php echo esc_url($udx_url); ?>" target="_blank" rel="noopener noreferrer">
        udx.io &rarr;
      </a>
    </div>
  </div>
</div>
