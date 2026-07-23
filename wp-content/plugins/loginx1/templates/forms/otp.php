<?php
/**
 * OTP Form Template
 *
 * This template can be overridden by copying it to: yourtheme/loginx/forms/otp.php
 *
 * In LoginX, we always try to check the compatibility of the templates.
 * By checking the version of this template, LoginX can find out if it is compatible with the latest changes.
 * So please do not delete the version.
 *
 * @see     https://loginx.ir/docs/templates/
 * @package LoginX\Templates
 * @version 1.0
 */

use LoginX\Plugin\Countries;
use LoginX\Plugin\Settings;

if ( ! defined( 'ABSPATH' ) || empty( $data ) ) {
	return; // Stop if accessed directly.
}

/**
 * @var array $data Contains the required properties of the form
 * Available Properties: token, title, description, submit_label, country_code, country_id and phone_no
 */
?>
<form method="post" action="" spellcheck="false" autocomplete="off" id="loginx-form" class="loginx-form loginx-flex-c">
	<div class="loginx-form-head loginx-flex-c">
		<?php if ( ! empty( $data['title'] ) ) { ?>
			<div class="loginx-form-title">
				<?php echo $data['title']; ?>
			</div>
		<?php } ?>
		<?php if ( ! empty( $data['description'] ) ) { ?>
			<div class="loginx-form-description">
				<?php echo $data['description']; ?>
			</div>
		<?php } ?>
	</div>
	<?php if ( ! empty( $data['phone'] ) && $data['login_type'] == 'phone' ) { ?>
		<div id="loginx-reset-phone-btn" class="loginx-form-phone-entered loginx-flex-r" data-confirm="<?php printf( esc_attr__( 'آیا شماره موبایل %s اشتباه وارد شده است؟ ویرایش شماره موبایل دارای محدودیت است، با اینحال اگر مطمئن هستید میتوانید ادامه دهید.', 'loginx' ), "<strong ltr>+{$data['phone']}</strong>" ); ?>" data-confirm-yes="<?php esc_attr_e( 'ویرایش شماره موبایل', 'loginx' ); ?>" data-confirm-no="<?php esc_attr_e( 'انصراف', 'loginx' ); ?>">
			<div class="loginx-form-phone-entered-edit loginx-flex-r loginx-flex-center">
				<?php esc_html_e( 'ویرایش شماره موبایل', 'loginx' ); ?>
				<svg viewBox="0 0 1024 1024.1024" xmlns="http://www.w3.org/2000/svg">
					<path d="M128 744.96v129.707c0 11.946 9.387 21.333 21.333 21.333H279.04c5.547 0 11.093-2.133 14.933-6.4l465.92-465.493-160-160L134.4 729.6c-4.267 4.267-6.4 9.387-6.4 15.36zm755.627-444.587c16.64-16.64 16.64-43.52 0-60.16l-99.84-99.84c-16.64-16.64-43.52-16.64-60.16 0l-78.08 78.08 160 160 78.08-78.08z" fill="currentColor"></path>
				</svg>
			</div>
			<div class="loginx-form-phone-entered-details loginx-flex-r loginx-flex-center">
				<img src="<?php echo Countries::get_flag_url( $data['country_id'] ); ?>">
				<span><?php echo $data['country_code']; ?></span>
				<span><?php echo $data['phone_no']; ?></span>
			</div>
		</div>
		<div class="loginx-form-hr"></div>
	<?php } else if ( ! empty( $data['email'] ) && $data['login_type'] == 'email' ) { ?>
			<div id="loginx-reset-phone-btn" class="loginx-form-phone-entered loginx-flex-r" data-confirm="<?php printf( esc_attr__( 'آیا آدرس ایمیل %s اشتباه وارد شده است؟ ویرایش آدرس ایمیل دارای محدودیت است، با اینحال اگر مطمئن هستید میتوانید ادامه دهید.', 'loginx' ), "<strong ltr>{$data['email']}</strong>" ); ?>" data-confirm-yes="<?php esc_attr_e( 'ویرایش آدرس ایمیل', 'loginx' ); ?>" data-confirm-no="<?php esc_attr_e( 'انصراف', 'loginx' ); ?>">
				<div class="loginx-form-phone-entered-edit loginx-flex-r loginx-flex-center">
				<?php esc_html_e( 'ویرایش آدرس ایمیل', 'loginx' ); ?>
					<svg viewBox="0 0 1024 1024.1024" xmlns="http://www.w3.org/2000/svg">
						<path d="M128 744.96v129.707c0 11.946 9.387 21.333 21.333 21.333H279.04c5.547 0 11.093-2.133 14.933-6.4l465.92-465.493-160-160L134.4 729.6c-4.267 4.267-6.4 9.387-6.4 15.36zm755.627-444.587c16.64-16.64 16.64-43.52 0-60.16l-99.84-99.84c-16.64-16.64-43.52-16.64-60.16 0l-78.08 78.08 160 160 78.08-78.08z" fill="currentColor"></path>
					</svg>
				</div>
				<div class="loginx-form-phone-entered-details loginx-flex-r loginx-flex-center">
					<span><?php echo $data['email']; ?></span>
				</div>
			</div>
			<div class="loginx-form-hr"></div>
	<?php } ?>

	<?php do_action( 'loginx/template/form/otp', $data ); ?>

	<div class="loginx-form-field loginx-flex-c">
		<label for="loginx-form-otp-input-0" style="text-align:center;font-size:14px;">
			<?php esc_html_e( 'کدفعالسازی دریافتی را وارد کنید', 'loginx' ); ?>
		</label>
		<div class="loginx-form-otp-inputs loginx-flex-r">
			<?php
			for ( $index = 0; $index < Settings::get( 'otp_length' ); $index++ ) {
				printf( '<input type="number" id="loginx-form-otp-input-%s" class="loginx-input-text loginx-form-otp-input">', $index );
			} ?>
		</div>
	</div>

	<div id="loginx-otp-timer" class="loginx-otp-timer loginx-flex-r loginx-flex-center">
		<div id="loginx-otp-timer-countdown" class="loginx-otp-timer-countdown"></div>
		<div class="loginx-otp-timer-message">
			<?php esc_html_e( 'ثانیه دیگر برای ارسال دوباره کدفعالسازی', 'loginx' ); ?>
		</div>
	</div>
	<div id="loginx-otp-resend" class="loginx-small-button-wrapper loginx-flex-r loginx-flex-icenter loginx-flex-wrap">
		<div class="loginx-small-button-label">
			<?php
			if ( $data['login_type'] == 'phone' ) {
				esc_html_e( 'پیامک دریافت نکردید؟', 'loginx' );
			} else if ( $data['login_type'] == 'email' ) {
				esc_html_e( 'ایمیل دریافت نکردید؟', 'loginx' );
			}
			?>
		</div>
		<div id="loginx-otp-resend-btn" class="loginx-small-button loginx-flex-r loginx-flex-center" data-confirm="<?php esc_attr_e( 'برای ارسال مجدد کدفعالسازی مطمئن هستید؟', 'loginx' ); ?>" data-confirm-yes="<?php esc_attr_e( 'بله', 'loginx' ); ?>" data-confirm-no="<?php esc_attr_e( 'خیر', 'loginx' ); ?>">
			<svg xmlns="http://www.w3.org/2000/svg" width="24px" height="24px" viewBox="0 0 24 24" fill="none">
				<path d="M22 12C22 17.52 17.52 22 12 22C6.48 22 3.11 16.44 3.11 16.44M3.11 16.44H7.63M3.11 16.44V21.44M2 12C2 6.48 6.44 2 12 2C18.67 2 22 7.56 22 7.56M22 7.56V2.56M22 7.56H17.56" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
			</svg>
			<span><?php esc_html_e( 'ارسال دوباره کد فعالسازی', 'loginx' ); ?></span>
		</div>
	</div>
	<div class="loginx-form-hr"></div>
	<div class="loginx-form-button loginx-flex-c">
		<button type="submit" class="loginx-button-primary">
			<?php echo esc_html( $data['submit_label'] ); ?>
			<svg xmlns="http://www.w3.org/2000/svg" width="24px" height="24px" viewBox="0 0 24 24" fill="none">
				<path d="M15 19.9201L8.47997 13.4001C7.70997 12.6301 7.70997 11.3701 8.47997 10.6001L15 4.08008" stroke="currentColor" stroke-width="1.5" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round" />
			</svg>
		</button>
	</div>
	<input type="hidden" name="token" value="<?php echo $data['token']; ?>">
	<input type="hidden" name="step" value="otp">
	<input type="hidden" name="code" value="0">
</form>