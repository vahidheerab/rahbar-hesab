<?php
/**
 * First Login/Register Form Template
 *
 * This template can be overridden by copying it to: yourtheme/loginx/forms/first.php
 *
 * In LoginX, we always try to check the compatibility of the templates.
 * By checking the version of this template, LoginX can find out if it is compatible with the latest changes.
 * So please do not delete the version.
 *
 * @see     https://loginx.ir/docs/templates/
 * @package LoginX\Templates
 * @version 1.1
 */

use LoginX\Plugin\Countries;
use LoginX\Plugin\Functions;
use LoginX\Plugin\Settings;

if ( ! defined( 'ABSPATH' ) || empty( $data ) ) {
	return; // Stop if accessed directly.
} 

/**
 * @var array $data Contains the required properties of the form
 * Available Properties: title, description, submit_label and default_country_id
 */
?>
<form method="post" action="" spellcheck="false" autocomplete="off" id="loginx-form" class="loginx-form loginx-flex-c">
	<div class="loginx-form-head loginx-flex-c">
		<?php if( ! empty( $data['title'] ) ) { ?>
			<div class="loginx-form-title">
				<?php echo $data['title']; ?>
			</div>
		<?php } ?>
		<?php if( ! empty( $data['description'] ) ) { ?>
			<div class="loginx-form-description">
				<?php echo $data['description']; ?>
			</div>
		<?php } ?>
	</div>

	<?php do_action( 'loginx/template/form/first', $data ); ?>

	<?php 
	/** @since 1.2 */
	if( Settings::is( 'login_type_phone' ) && Settings::is( 'login_type_email' ) ) { ?>
		<?php do_action( 'loginx/template/form/first/before_tabs', $data ); ?>
		<div class="loginx-form-first-tabs loginx-flex-r">
			<div class="loginx-form-first-tab tab-active" data-val="phone">
				<?php esc_html_e( 'شماره موبایل', 'loginx' ); ?>
			</div>
			<div class="loginx-form-first-tab" data-val="email">
				<?php esc_html_e( 'آدرس ایمیل', 'loginx' ); ?>
			</div>
		</div>
		<?php do_action( 'loginx/template/form/first/after_tabs', $data ); ?>
	<?php } ?>

	<?php 
	/** @since 1.2 */
	if( Settings::is( 'login_type_phone' ) ) { ?>
		<div class="loginx-form-field loginx-form-first-tab-contents loginx-form-first-tab-phone loginx-flex-c">
			<label for="loginx-phone-no"><?php esc_html_e( 'شماره موبایل', 'loginx' ); ?></label>
			<div class="loginx-form-field-phone loginx-flex-c">
				<input type="text" name="phone_no" inputmode="numeric" id="loginx-phone-no" class="loginx-input-text loginx-phone-input loginx-mask" placeholder="<?php echo Countries::get_mask( $data['default_country_id'] ); ?>">
				<div class="loginx-countries-field loginx-flex-c loginx-flex-jcenter">
					<div id="loginx-countries-field-btn" class="loginx-countries-field-label loginx-flex-r loginx-flex-center">
						<img src="<?php echo Countries::get_flag_url( $data['default_country_id'] ); ?>">
						<span><?php echo Countries::get_code( $data['default_country_id'], '+' ); ?></span>
					</div>
				</div>
				<div id="loginx-countries-field-droplist" class="loginx-countries-field-droplist loginx-flex-c">
					<div class="loginx-countries-field-droplist-search loginx-flex-c">
						<svg xmlns="http://www.w3.org/2000/svg" width="24px" height="24px" viewBox="0 0 24 24" fill="none"><path d="M11.5 21C16.7467 21 21 16.7467 21 11.5C21 6.25329 16.7467 2 11.5 2C6.25329 2 2 6.25329 2 11.5C2 16.7467 6.25329 21 11.5 21Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><path d="M22 22L20 20" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
						<input type="text" class="loginx-countries-field-droplist-search-input" placeholder="<?php esc_attr_e( 'جستجو', 'loginx' ); ?>">
					</div>
					<?php foreach ( Countries::get_active_array() as $country_id => $details ) { ?>
						<div class="loginx-countries-field-droplist-item loginx-flex-r loginx-flex-icenter" data-code="+<?php echo $details['code']; ?>" data-mask="<?php echo Countries::get_mask( $country_id ); ?>">
							<img src="<?php echo Countries::get_flag_url( $country_id ); ?>" loading="lazy">
							<strong class="loginx-flex-1"><?php echo $details['name']; ?></strong>
							<span>+<?php echo $details['code']; ?></span>
						</div>
					<?php } ?>
				</div>
			</div>
		</div>
	<?php } ?>

	<?php 
	/** @since 1.2 */
	if( Settings::is( 'login_type_email' ) ) { ?>
		<div class="loginx-form-field loginx-form-first-tab-contents loginx-form-first-tab-email loginx-flex-c">
			<label for="loginx-user_email"><?php esc_html_e( 'آدرس ایمیل', 'loginx' ); ?></label>
			<input type="text" name="user_email" id="loginx-user_email" class="loginx-input-text" dir="ltr">
		</div>
	<?php } ?>

	<div class="loginx-form-button loginx-flex-c">
		<button type="submit" class="loginx-button-primary">
			<?php echo esc_html( $data['submit_label'] ); ?>
			<svg xmlns="http://www.w3.org/2000/svg" width="24px" height="24px" viewBox="0 0 24 24" fill="none"><path d="M15 19.9201L8.47997 13.4001C7.70997 12.6301 7.70997 11.3701 8.47997 10.6001L15 4.08008" stroke="currentColor" stroke-width="1.5" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"/></svg>
		</button>
	</div>
	<?php if( Settings::is( 'userpass' ) ) { ?>
		<div class="loginx-form-separator loginx-flex-c">
			<span><?php esc_html_e( 'یا', 'loginx' ); ?></span>
		</div>
		<div class="loginx-form-button loginx-flex-c">
			<button type="button" id="loginx-switch-userpass-btn" class="loginx-button">
				<?php esc_html_e( 'ورود با نام‌کاربری و رمزعبور', 'loginx' ); ?>
			</button>
		</div>
	<?php } ?>
	<input type="hidden" name="country_code" value="<?php echo Countries::get_code( $data['default_country_id'] ); ?>">
	<input type="hidden" name="step" value="first">
	<input type="hidden" name="login_type" value="<?php echo Settings::not( 'login_type_phone' ) && Settings::is( 'login_type_email' ) ? 'email' : 'phone'; ?>">
	<input type="hidden" name="ref" value="<?php echo $data['ref'] ?? ''; ?>">
</form>