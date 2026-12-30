<?php
if ( ! defined( 'ABSPATH' ) ) {
  exit;
}
?>
<div id="stateless-notice-<?php if( !empty($data['key']) ) echo esc_attr($data['key']);?>" class="stateless-admin-notice ud-admin-notice <?php echo esc_attr($data['class']);?> update-nag fade">
    <div>
        <div class="title"><?php echo wp_kses_post($data['title']); ?></div>
        <div class="description"><?php echo wp_kses_post($data['message']); ?></div>
    </div>
    <?php
    if( !empty( $data['action_links'] ) && is_array( $data['action_links'] ) ):
        echo '<p>' . esc_html(implode( ' | ', $data['action_links'] )) . '</p>';
    endif;
    ?>
    <div class="buttons-container">
    <?php if ( !empty($data['button']) && !empty($data['key']) ) : ?>
        <a class="button-action button button-primary" data-action="sm_enable_notice" data-key="<?php echo esc_attr($data['key']);?>" href="<?php echo esc_url($data['button_link']);?>"><?php echo esc_html($data['button']);?></a>
    <?php endif; ?>
    <?php if ( !empty($data['key']) && (!isset($data['dismiss']) || $data['dismiss'] !== false) ) : ?>
        <a class="dismiss-warning dismiss notice-dismiss" data-key="dismissed_notice_<?php echo esc_attr($data['key']);?>" href="#"></a>
    <?php endif; ?>
    </div>
</div>
