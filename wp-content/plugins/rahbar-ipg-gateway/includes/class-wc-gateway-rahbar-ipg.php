<?php
/**
 * درگاه پرداخت عمومی IPG برای ووکامرس.
 *
 * چرخه پرداخت:
 * 1) درخواست توکن/Authority از IPG
 * 2) انتقال کاربر به صفحه پرداخت با توکن
 * 3) بازگشت کاربر به آدرس Callback
 * 4) ارسال درخواست Verify به IPG و تکمیل سفارش
 */

defined( 'ABSPATH' ) || exit;

class WC_Gateway_Rahbar_IPG extends WC_Payment_Gateway {

	const CALLBACK_API = 'rahbar_ipg';

	/** @var WC_Logger|null */
	private $logger = null;

	public function __construct() {
		$this->id                 = 'rahbar_ipg';
		$this->method_title       = 'درگاه پرداخت IPG (رهبر)';
		$this->method_description = 'اتصال قابل تنظیم به هر درگاه پرداخت (IPG) با چرخه توکن ← پرداخت ← بازگشت ← تأیید.';
		$this->has_fields         = false;
		$this->supports           = array( 'products' );

		$this->init_form_fields();
		$this->init_settings();

		$this->title       = $this->get_option( 'title' );
		$this->description = $this->get_option( 'description' );

		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
		add_action( 'woocommerce_api_' . self::CALLBACK_API, array( $this, 'handle_callback' ) );
	}

	public function init_form_fields() {
		$this->form_fields = array(
			'enabled'               => array(
				'title'   => 'فعال‌سازی',
				'type'    => 'checkbox',
				'label'   => 'فعال کردن این درگاه',
				'default' => 'no',
			),
			'title'                 => array(
				'title'       => 'عنوان درگاه',
				'type'        => 'text',
				'description' => 'عنوانی که کاربر در صفحه تسویه‌حساب می‌بیند.',
				'default'     => 'پرداخت اینترنتی',
				'desc_tip'    => true,
			),
			'description'           => array(
				'title'   => 'توضیحات درگاه',
				'type'    => 'textarea',
				'default' => 'پرداخت امن از طریق درگاه بانکی.',
			),
			'merchant'              => array(
				'title'       => 'کلید پذیرنده (Merchant / API Key)',
				'type'        => 'text',
				'description' => 'در قالب‌های درخواست با <code>{merchant}</code> جایگزین می‌شود.',
				'default'     => '',
			),
			'section_token'         => array(
				'title'       => 'مرحله ۱ و ۲ — دریافت توکن و انتقال به پرداخت',
				'type'        => 'title',
				'description' => 'جای‌گذارهای قابل استفاده در قالب‌ها: <code>{merchant}</code> <code>{amount}</code> <code>{callback}</code> <code>{description}</code> <code>{order_id}</code>',
			),
			'token_url'             => array(
				'title'       => 'آدرس درخواست توکن',
				'type'        => 'text',
				'description' => 'مثال: <code>https://ipg.local/api/v1/payment/request</code>',
				'default'     => '',
			),
			'token_body'            => array(
				'title'       => 'قالب Body درخواست توکن (JSON)',
				'type'        => 'textarea',
				'css'         => 'height:110px;direction:ltr;text-align:left;font-family:monospace;',
				'default'     => '{"merchant_id":"{merchant}","amount":{amount},"callback_url":"{callback}","description":"{description}"}',
			),
			'token_path'            => array(
				'title'       => 'مسیر توکن در پاسخ',
				'type'        => 'text',
				'description' => 'مسیر فیلد توکن/Authority در پاسخ JSON با نقطه. مثال: <code>data.authority</code>',
				'default'     => 'data.authority',
				'css'         => 'direction:ltr;text-align:left;',
			),
			'pay_url'               => array(
				'title'       => 'آدرس صفحه پرداخت',
				'type'        => 'text',
				'description' => 'کاربر به این آدرس منتقل می‌شود؛ <code>{token}</code> با توکن دریافتی جایگزین می‌شود. مثال: <code>https://ipg.local/pay/{token}</code>',
				'default'     => '',
				'css'         => 'direction:ltr;text-align:left;',
			),
			'section_callback'      => array(
				'title'       => 'مرحله ۳ — بازگشت کاربر (Callback)',
				'type'        => 'title',
				'description' => 'آدرس Callback به‌صورت خودکار ساخته و در جای‌گذار <code>{callback}</code> قرار می‌گیرد.',
			),
			'callback_token_param'  => array(
				'title'       => 'نام پارامتر توکن در بازگشت',
				'type'        => 'text',
				'description' => 'نام پارامتری که IPG هنگام بازگشت، توکن را در آن می‌فرستد. مثال: <code>Authority</code> یا <code>token</code>',
				'default'     => 'token',
				'css'         => 'direction:ltr;text-align:left;',
			),
			'callback_status_param' => array(
				'title'       => 'نام پارامتر وضعیت در بازگشت (اختیاری)',
				'type'        => 'text',
				'description' => 'اگر IPG وضعیت را در بازگشت می‌فرستد نام پارامتر را وارد کنید؛ مثال: <code>Status</code>. خالی بگذارید تا بررسی نشود.',
				'default'     => '',
				'css'         => 'direction:ltr;text-align:left;',
			),
			'callback_status_ok'    => array(
				'title'       => 'مقدار موفق پارامتر وضعیت',
				'type'        => 'text',
				'description' => 'مثال: <code>OK</code> یا <code>100</code>',
				'default'     => 'OK',
				'css'         => 'direction:ltr;text-align:left;',
			),
			'section_verify'        => array(
				'title'       => 'مرحله ۴ — تأیید تراکنش (Verify)',
				'type'        => 'title',
				'description' => 'جای‌گذارهای قابل استفاده: <code>{merchant}</code> <code>{amount}</code> <code>{token}</code> <code>{order_id}</code>',
			),
			'verify_url'            => array(
				'title'   => 'آدرس درخواست Verify',
				'type'    => 'text',
				'default' => '',
				'css'     => 'direction:ltr;text-align:left;',
			),
			'verify_body'           => array(
				'title'   => 'قالب Body درخواست Verify (JSON)',
				'type'    => 'textarea',
				'css'     => 'height:110px;direction:ltr;text-align:left;font-family:monospace;',
				'default' => '{"merchant_id":"{merchant}","authority":"{token}","amount":{amount}}',
			),
			'verify_success_path'   => array(
				'title'       => 'مسیر کد وضعیت در پاسخ Verify',
				'type'        => 'text',
				'description' => 'مثال: <code>data.code</code>',
				'default'     => 'data.code',
				'css'         => 'direction:ltr;text-align:left;',
			),
			'verify_success_value'  => array(
				'title'       => 'مقدار موفقیت',
				'type'        => 'text',
				'description' => 'اگر مقدار فیلد بالا برابر این مقدار بود، تراکنش موفق است. مثال: <code>100</code>',
				'default'     => '100',
				'css'         => 'direction:ltr;text-align:left;',
			),
			'verify_refid_path'     => array(
				'title'       => 'مسیر کد رهگیری در پاسخ Verify (اختیاری)',
				'type'        => 'text',
				'description' => 'مثال: <code>data.ref_id</code> — به‌عنوان شماره تراکنش روی سفارش ذخیره می‌شود.',
				'default'     => 'data.ref_id',
				'css'         => 'direction:ltr;text-align:left;',
			),
			'section_advanced'      => array(
				'title' => 'تنظیمات پیشرفته',
				'type'  => 'title',
			),
			'headers'               => array(
				'title'       => 'هدرهای HTTP سفارشی',
				'type'        => 'textarea',
				'description' => 'هر هدر در یک خط، به شکل <code>Name: Value</code>. مثال: <code>Authorization: Bearer xxx</code>. جای‌گذار <code>{merchant}</code> پشتیبانی می‌شود.',
				'css'         => 'height:70px;direction:ltr;text-align:left;font-family:monospace;',
				'default'     => '',
			),
			'amount_multiplier'     => array(
				'title'       => 'تبدیل مبلغ',
				'type'        => 'select',
				'description' => 'اگر واحد پول فروشگاه با واحد مورد انتظار IPG فرق دارد، ضریب تبدیل را انتخاب کنید.',
				'default'     => '1',
				'options'     => array(
					'1'   => 'بدون تبدیل',
					'10'  => 'تومان به ریال (×۱۰)',
					'0.1' => 'ریال به تومان (÷۱۰)',
				),
			),
			'ssl_verify'            => array(
				'title'       => 'بررسی گواهی SSL',
				'type'        => 'checkbox',
				'label'       => 'فعال باشد (برای IPG محلی یا تست، می‌توانید غیرفعال کنید)',
				'default'     => 'yes',
			),
			'debug'                 => array(
				'title'       => 'ثبت لاگ',
				'type'        => 'checkbox',
				'label'       => 'ثبت درخواست‌ها و پاسخ‌ها در لاگ ووکامرس (WooCommerce ← وضعیت ← لاگ‌ها)',
				'default'     => 'no',
			),
		);
	}

	/**
	 * مرحله ۱ و ۲: دریافت توکن و ساخت آدرس انتقال به صفحه پرداخت.
	 */
	public function process_payment( $order_id ) {
		$order  = wc_get_order( $order_id );
		$amount = $this->get_ipg_amount( $order );

		$callback = add_query_arg(
			array(
				'order_id'  => $order->get_id(),
				'order_key' => $order->get_order_key(),
			),
			WC()->api_request_url( self::CALLBACK_API )
		);

		$body = $this->render_template(
			$this->get_option( 'token_body' ),
			array(
				'merchant'    => $this->get_option( 'merchant' ),
				'amount'      => $amount,
				'callback'    => $callback,
				'description' => sprintf( 'پرداخت سفارش %s', $order->get_order_number() ),
				'order_id'    => $order->get_id(),
			)
		);

		$response = $this->remote_post( $this->get_option( 'token_url' ), $body );

		if ( is_wp_error( $response ) ) {
			$this->log( 'خطا در درخواست توکن: ' . $response->get_error_message() );
			wc_add_notice( 'خطا در اتصال به درگاه پرداخت. لطفاً دوباره تلاش کنید.', 'error' );
			return array( 'result' => 'failure' );
		}

		$token = $this->extract_path( $response, $this->get_option( 'token_path' ) );

		if ( empty( $token ) || is_array( $token ) ) {
			$this->log( 'توکن در پاسخ درگاه یافت نشد. پاسخ: ' . wp_json_encode( $response, JSON_UNESCAPED_UNICODE ) );
			$order->add_order_note( 'درگاه IPG: دریافت توکن ناموفق بود.' );
			wc_add_notice( 'درگاه پرداخت توکن معتبری برنگرداند. لطفاً دوباره تلاش کنید.', 'error' );
			return array( 'result' => 'failure' );
		}

		$token = (string) $token;

		$order->update_meta_data( '_rahbar_ipg_token', $token );
		$order->update_meta_data( '_rahbar_ipg_amount', $amount );
		$order->add_order_note( sprintf( 'درگاه IPG: توکن دریافت شد (%s)؛ کاربر به صفحه پرداخت منتقل شد.', $token ) );
		$order->save();

		$pay_url = str_replace( '{token}', rawurlencode( $token ), $this->get_option( 'pay_url' ) );

		return array(
			'result'   => 'success',
			'redirect' => $pay_url,
		);
	}

	/**
	 * مرحله ۳ و ۴: بازگشت کاربر و ارسال درخواست Verify.
	 */
	public function handle_callback() {
		$order_id  = isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0;
		$order_key = isset( $_GET['order_key'] ) ? wc_clean( wp_unslash( $_GET['order_key'] ) ) : '';
		$order     = $order_id ? wc_get_order( $order_id ) : false;

		if ( ! $order || ! hash_equals( $order->get_order_key(), $order_key ) ) {
			wp_die( 'سفارش نامعتبر است.', 'خطای پرداخت', array( 'response' => 400 ) );
		}

		if ( $order->is_paid() ) {
			wp_safe_redirect( $this->get_return_url( $order ) );
			exit;
		}

		// بررسی پارامتر وضعیت بازگشتی (در صورت تنظیم).
		$status_param = $this->get_option( 'callback_status_param' );
		if ( $status_param ) {
			$status = isset( $_REQUEST[ $status_param ] ) ? wc_clean( wp_unslash( $_REQUEST[ $status_param ] ) ) : '';
			if ( (string) $status !== (string) $this->get_option( 'callback_status_ok' ) ) {
				$this->fail_and_redirect( $order, sprintf( 'پرداخت توسط کاربر لغو شد یا ناموفق بود (وضعیت: %s).', $status ) );
			}
		}

		// تطبیق توکن بازگشتی با توکن ذخیره‌شده روی سفارش.
		$token_param = $this->get_option( 'callback_token_param' );
		$saved_token = (string) $order->get_meta( '_rahbar_ipg_token' );
		$sent_token  = isset( $_REQUEST[ $token_param ] ) ? wc_clean( wp_unslash( $_REQUEST[ $token_param ] ) ) : '';

		if ( '' === $saved_token || ( $token_param && ! hash_equals( $saved_token, (string) $sent_token ) ) ) {
			$this->fail_and_redirect( $order, 'توکن بازگشتی با توکن سفارش مطابقت ندارد.' );
		}

		// مرحله ۴: درخواست Verify.
		$body = $this->render_template(
			$this->get_option( 'verify_body' ),
			array(
				'merchant' => $this->get_option( 'merchant' ),
				'amount'   => (int) $order->get_meta( '_rahbar_ipg_amount' ),
				'token'    => $saved_token,
				'order_id' => $order->get_id(),
			)
		);

		$response = $this->remote_post( $this->get_option( 'verify_url' ), $body );

		if ( is_wp_error( $response ) ) {
			$this->fail_and_redirect( $order, 'خطا در اتصال به درگاه برای تأیید تراکنش: ' . $response->get_error_message() );
		}

		$code     = $this->extract_path( $response, $this->get_option( 'verify_success_path' ) );
		$expected = $this->get_option( 'verify_success_value' );

		if ( (string) $code !== (string) $expected ) {
			$this->log( 'Verify ناموفق. پاسخ: ' . wp_json_encode( $response, JSON_UNESCAPED_UNICODE ) );
			$this->fail_and_redirect( $order, sprintf( 'تأیید تراکنش ناموفق بود (کد: %s).', is_scalar( $code ) ? $code : '-' ) );
		}

		$ref_id = '';
		if ( $this->get_option( 'verify_refid_path' ) ) {
			$ref_id = $this->extract_path( $response, $this->get_option( 'verify_refid_path' ) );
			$ref_id = is_scalar( $ref_id ) ? (string) $ref_id : '';
		}

		$order->payment_complete( $ref_id );
		$order->add_order_note(
			$ref_id
				? sprintf( 'درگاه IPG: پرداخت با موفقیت تأیید شد. کد رهگیری: %s', $ref_id )
				: 'درگاه IPG: پرداخت با موفقیت تأیید شد.'
		);

		wp_safe_redirect( $this->get_return_url( $order ) );
		exit;
	}

	/**
	 * ثبت شکست پرداخت و بازگرداندن کاربر به صفحه تسویه‌حساب.
	 */
	private function fail_and_redirect( $order, $message ) {
		$this->log( sprintf( 'سفارش #%d: %s', $order->get_id(), $message ) );

		if ( ! $order->has_status( 'failed' ) ) {
			$order->update_status( 'failed', 'درگاه IPG: ' . $message );
		}

		wc_add_notice( 'پرداخت ناموفق بود: ' . $message, 'error' );
		wp_safe_redirect( wc_get_checkout_url() );
		exit;
	}

	/**
	 * ارسال درخواست POST به IPG و برگرداندن پاسخ JSON به‌صورت آرایه.
	 *
	 * @return array|WP_Error
	 */
	private function remote_post( $url, $body ) {
		if ( empty( $url ) ) {
			return new WP_Error( 'rahbar_ipg_no_url', 'آدرس درخواست در تنظیمات درگاه وارد نشده است.' );
		}

		$headers = array( 'Content-Type' => 'application/json' );
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $this->get_option( 'headers' ) ) as $line ) {
			if ( strpos( $line, ':' ) === false ) {
				continue;
			}
			list( $name, $value ) = array_map( 'trim', explode( ':', $line, 2 ) );
			if ( $name ) {
				$headers[ $name ] = str_replace( '{merchant}', $this->get_option( 'merchant' ), $value );
			}
		}

		$this->log( sprintf( 'POST %s | Body: %s', $url, $body ) );

		$response = wp_remote_post(
			$url,
			array(
				'headers'   => $headers,
				'body'      => $body,
				'timeout'   => 30,
				'sslverify' => 'yes' === $this->get_option( 'ssl_verify' ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$raw  = wp_remote_retrieve_body( $response );
		$this->log( sprintf( 'پاسخ %s: %s', wp_remote_retrieve_response_code( $response ), $raw ) );

		$data = json_decode( $raw, true );

		if ( ! is_array( $data ) ) {
			return new WP_Error( 'rahbar_ipg_bad_json', 'پاسخ درگاه JSON معتبر نیست.' );
		}

		return $data;
	}

	/**
	 * جایگزینی جای‌گذارها در قالب JSON با escape امن مقادیر.
	 */
	private function render_template( $template, array $values ) {
		$replacements = array();
		foreach ( $values as $key => $value ) {
			if ( is_int( $value ) || is_float( $value ) ) {
				$escaped = (string) $value;
			} else {
				// حذف کوتیشن‌های ابتدا و انتهای json_encode تا داخل قالب قرار بگیرد.
				$escaped = substr( wp_json_encode( (string) $value, JSON_UNESCAPED_UNICODE ), 1, -1 );
			}
			$replacements[ '{' . $key . '}' ] = $escaped;
		}

		return strtr( (string) $template, $replacements );
	}

	/**
	 * استخراج مقدار از آرایه با مسیر نقطه‌ای مانند data.authority
	 */
	private function extract_path( $data, $path ) {
		$path = trim( (string) $path );
		if ( '' === $path ) {
			return null;
		}

		foreach ( explode( '.', $path ) as $segment ) {
			if ( ! is_array( $data ) || ! array_key_exists( $segment, $data ) ) {
				return null;
			}
			$data = $data[ $segment ];
		}

		return $data;
	}

	/**
	 * مبلغ سفارش با اعمال ضریب تبدیل واحد پول.
	 */
	private function get_ipg_amount( $order ) {
		$multiplier = (float) $this->get_option( 'amount_multiplier', '1' );
		return (int) round( (float) $order->get_total() * $multiplier );
	}

	private function log( $message ) {
		if ( 'yes' !== $this->get_option( 'debug' ) ) {
			return;
		}
		if ( null === $this->logger ) {
			$this->logger = wc_get_logger();
		}
		$this->logger->info( $message, array( 'source' => 'rahbar-ipg' ) );
	}
}
