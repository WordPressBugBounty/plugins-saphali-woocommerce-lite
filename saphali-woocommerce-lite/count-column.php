<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Authorise both the catalogue column save and reset operations.
if ( isset( $_POST['column_count_saphali'] ) ) {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'saphali-woocommerce-lite' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'fields-nonce', '_wpnonce' );

	if ( ! empty( $_POST['clear'] ) ) {
		delete_option( 'column_count_saphali' );
	} elseif ( is_scalar( $_POST['column_count_saphali'] ) ) {
		$count = absint( wp_unslash( $_POST['column_count_saphali'] ) );
		if ( $count > 0 ) {
			update_option( 'column_count_saphali', $count );
		}
	}
}

// Previously stored malicious values must also be rendered safely.
$saphali_columns = get_option( 'column_count_saphali', '' );
$saphali_columns = '' === $saphali_columns ? '' : absint( $saphali_columns );
?>
<form action="" method="post">
	Количество колонок: <input value="<?php echo esc_attr( $saphali_columns ); ?>" type="number" min="1" step="1" name="column_count_saphali" />
	<div class="clear"></div>
	<?php wp_nonce_field( 'fields-nonce' ); ?>
	<input type="submit" class="button alignleft" value="Сохранить"/>
</form>
<form action="" method="post">
	<?php wp_nonce_field( 'fields-nonce' ); ?>
	<input type="hidden" name="column_count_saphali" value="1"/>
	<input type="hidden" name="clear" value="1"/>
	<input type="submit" class="button alignright" value="Сброс на умолчание"/>
</form>
