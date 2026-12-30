<?php
/**
 * About tab content -- Built & maintained by UDX.
 *
 * @since 4.5.4
 */

$domain = ud_get_stateless_media()->domain;
$version = isset(ud_get_stateless_media()->args['version']) ? (string) ud_get_stateless_media()->args['version'] : '';
$logo_url = ud_get_stateless_media()->path('static/images/connect/logo-stateless.svg', 'url');
$contact_url = 'https://udx.io/contact/?utm_source=wp-stateless&utm_medium=plugin&utm_campaign=about-tab';
$udx_url = 'https://udx.io/?utm_source=wp-stateless&utm_medium=plugin&utm_campaign=about-tab';
$docs_url = ud_get_stateless_media()->get_docs_page_url('docs/');
$github_url = 'https://github.com/udx/wp-stateless';
?>
<div class="sm-about">
  <div class="sm-about-hero">
    <div class="sm-about-hero-main">
      <div class="sm-about-eyebrow"><?php esc_html_e('BUILT & MAINTAINED BY UDX', $domain); ?></div>
      <h2 class="sm-about-headline"><?php esc_html_e('WordPress engineering for teams running on Google Cloud.', $domain); ?></h2>
      <p class="sm-about-lead">
        <?php esc_html_e('We built WP-Stateless because we run media-heavy, high-traffic WordPress platforms in Google Cloud every day. The plugin is open source and free -- when your infrastructure or workflow outgrows a single host, our engineers can help you take the next step.', $domain); ?>
      </p>
      <div class="sm-about-actions">
        <a class="button button-primary sm-about-cta" href="<?php echo esc_url($contact_url); ?>" target="_blank" rel="noopener noreferrer">
          <?php esc_html_e('Talk to a UDX Engineer', $domain); ?>
        </a>
        <a class="button sm-about-secondary" href="<?php echo esc_url($docs_url); ?>" target="_blank" rel="noopener noreferrer">
          <?php esc_html_e('Read Documentation', $domain); ?>
        </a>
        <a class="sm-about-text-link" href="<?php echo esc_url($udx_url); ?>" target="_blank" rel="noopener noreferrer">
          <?php esc_html_e('Visit udx.io', $domain); ?> &rarr;
        </a>
      </div>
    </div>
    <div class="sm-about-hero-aside">
      <img src="<?php echo esc_url($logo_url); ?>" alt="<?php esc_attr_e('WP-Stateless', $domain); ?>" class="sm-about-logo">
      <div class="sm-about-meta">
        <div>
          <span><?php esc_html_e('Maintainer', $domain); ?></span>
          <strong>UDX</strong>
        </div>
        <?php if ($version !== '') : ?>
          <div>
            <span><?php esc_html_e('Installed Version', $domain); ?></span>
            <strong><?php echo esc_html($version); ?></strong>
          </div>
        <?php endif; ?>
        <div>
          <span><?php esc_html_e('License', $domain); ?></span>
          <strong>GPLv2+</strong>
        </div>
      </div>
    </div>
  </div>

  <div class="sm-about-section-head">
    <h3><?php esc_html_e('Where teams usually bring us in', $domain); ?></h3>
    <p><?php esc_html_e('Most conversations start with a single developer or small web team hitting the ceiling of traditional managed WordPress hosting.', $domain); ?></p>
  </div>

  <div class="sm-about-grid">
    <div class="sm-about-card">
      <div class="sm-about-card-tag"><?php esc_html_e('01 / ENVIRONMENTS', $domain); ?></div>
      <h4><?php esc_html_e('Unlimited Staging & Dev Environments on GCP', $domain); ?></h4>
      <p>
        <?php esc_html_e('Outgrowing fixed staging slots on WP Engine, Kinsta, or Pantheon? We move WordPress into Google Cloud with Git-branch preview environments, isolated databases, and automated deployments -- spin up a full-stack staging site for every feature, plugin upgrade, or redesign.', $domain); ?>
      </p>
    </div>

    <div class="sm-about-card">
      <div class="sm-about-card-tag"><?php esc_html_e('02 / SCALE & MIGRATIONS', $domain); ?></div>
      <h4><?php esc_html_e('Media-Heavy Architecture & Zero-Downtime Moves', $domain); ?></h4>
      <p>
        <?php esc_html_e('Multi-terabyte GCS media libraries, WordPress Multisite networks, WooCommerce and high-concurrency publishing, CDN and caching architecture, and clean migrations off legacy hosts without breaking URLs or SEO.', $domain); ?>
      </p>
    </div>

    <div class="sm-about-card">
      <div class="sm-about-card-tag"><?php esc_html_e('03 / SECURITY & OPS', $domain); ?></div>
      <h4><?php esc_html_e('Cloud Security, Hardening & Ongoing Engineering', $domain); ?></h4>
      <p>
        <?php esc_html_e('Keyless authentication with GKE Workload Identity, Uniform Bucket-Level Access, CloudFront and WAF protection, automated backups, and direct access to senior WordPress and GCP engineers when something matters.', $domain); ?>
      </p>
    </div>
  </div>

  <div class="sm-about-story">
    <div class="sm-about-story-copy">
      <div class="sm-about-eyebrow"><?php esc_html_e('HOW WE WORK', $domain); ?></div>
      <h3><?php esc_html_e('Built for small web teams running serious sites.', $domain); ?></h3>
      <p>
        <?php esc_html_e('Whether you are a solo developer at a museum trying to get clean staging environments without wrestling with GCP IAM, a university IT team standardizing WordPress across departments, or a media platform serving millions of assets -- you talk directly to the engineers who build and run this stack.', $domain); ?>
      </p>
    </div>
    <div class="sm-about-story-cta">
      <a class="button button-primary sm-about-cta" href="<?php echo esc_url($contact_url); ?>" target="_blank" rel="noopener noreferrer">
        <?php esc_html_e('Start a Conversation', $domain); ?>
      </a>
      <span class="sm-about-story-note"><?php esc_html_e('No sales funnel -- direct reply from an engineer.', $domain); ?></span>
    </div>
  </div>

  <div class="sm-about-links">
    <a href="<?php echo esc_url($github_url); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('GitHub Repository', $domain); ?></a>
    <span>&middot;</span>
    <a href="<?php echo esc_url($github_url . '/issues'); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Report an Issue', $domain); ?></a>
    <span>&middot;</span>
    <a href="<?php echo esc_url($docs_url); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Documentation', $domain); ?></a>
    <span>&middot;</span>
    <a href="<?php echo esc_url($udx_url); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('UDX', $domain); ?></a>
  </div>
</div>
