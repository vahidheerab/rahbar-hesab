<?php

defined( 'ABSPATH' ) || exit;

class WC_Gateway_Rahbar_IPG extends WC_Payment_Gateway {

	const CALLBACK_API = 'rahbar_ipg';
	const LOCK_TTL     = 300;
	const MAX_RESPONSE_SIZE = 1048576;

	/** @var WC_Logger|null */
	private $logger = null;

	public function __construct() {
		$this->id                 = 'rahbar_ipg';
		$this->method_title       = __( 'درگاه پرداخت IPG (رهبر)', 'rahbar-ipg-gateway' );
		$this->method_description = __( 'اتصال قابل تنظیم به درگاه پرداخت با چرخه توکن ← پرداخت ← بازگشت ← تأیید.', 'rahbar-ipg-gateway' );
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
				'title'   => __( 'فعال‌سازی', 'rahbar-ipg-gateway' ),
				'type'    => 'checkbox',
				'label'   => __( 'فعال کردن این درگاه', 'rahbar-ipg-gateway' ),
				'default' => 'no',
			),
			'title'                 => array(
				'title'       => __( 'عنوان درگاه', 'rahbar-ipg-gateway' ),
				'type'        => 'text',
				'description' => __( 'عنوانی که کاربر در صفحه تسویه‌حساب می‌بیند.', 'rahbar-ipg-gateway' ),
				'default'     => __( 'پرداخت اینترنتی', 'rahbar-ipg-gateway' ),
				'desc_tip'    => true,
			),
			'description'           => array(
				'title'   => __( 'توضیحات درگاه', 'rahbar-ipg-gateway' ),
				'type'    => 'textarea',
				'default' => __( 'پرداخت امن از طریق درگاه بانکی.', 'rahbar-ipg-gateway' ),
			),
			'merchant'              => array(
				'title'       => __( 'کلید پذیرنده (Merchant / API Key)', 'rahbar-ipg-gateway' ),
				'type'        => 'password',
				'description' => __( 'در قالب‌های درخواست با <code>{merchant}</code> جایگزین می‌شود.', 'rahbar-ipg-gateway' ),
				'default'     => '',
			),
			'section_token'         => array(
				'title'       => __( 'مرحله ۱ و ۲ — دریافت توکن و انتقال به پرداخت', 'rahbar-ipg-gateway' ),
				'type'        => 'title',
				'description' => __( 'جای‌گذارهای قابل استفاده در قالب‌ها: <code>{merchant}</code> <code>{amount}</code> <code>{currency}</code> <code>{callback}</code> <code>{description}</code> <code>{order_id}</code>', 'rahbar-ipg-gateway' ),
			),
			'token_url'             => array(
				'title'       => __( 'آدرس درخواست توکن', 'rahbar-ipg-gateway' ),
				'type'        => 'text',
				'description' => __( 'مثال: <code>https://ipg.example/api/v1/payment/request</code>', 'rahbar-ipg-gateway' ),
				'default'     => '',
			),
			'token_body'            => array(
				'title'       => __( 'قالب Body درخواست توکن (JSON)', 'rahbar-ipg-gateway' ),
				'type'        => 'textarea',
				'css'         => 'height:110px;direction:ltr;text-align:left;font-family:monospace;',
				'default'     => '{"merchant_id":"{merchant}","amount":{amount},"callback_url":"{callback}","description":"{description}"}',
			),
			'token_path'            => array(
				'title'       => __( 'مسیر توکن در پاسخ', 'rahbar-ipg-gateway' ),
				'type'        => 'text',
				'description' => __( 'مسیر فیلد توکن/Authority در پاسخ JSON با نقطه. مثال: <code>data.authority</code>', 'rahbar-ipg-gateway' ),
				'default'     => 'data.authority',
				'css'         => 'direction:ltr;text-align:left;',
			),
			'pay_url'               => array(
				'title'       => __( 'آدرس صفحه پرداخت', 'rahbar-ipg-gateway' ),
				'type'        => 'text',
				'description' => __( 'کاربر به این آدرس منتقل می‌شود؛ <code>{token}</code> با توکن دریافتی جایگزین می‌شود. مثال: <code>https://ipg.example/pay/{token}</code>', 'rahbar-ipg-gateway' ),
				'default'     => '',
				'css'         => 'direction:ltr;text-align:left;',
			),
			'section_callback'      => array(
				'title'       => __( 'مرحله ۳ — بازگشت کاربر (Callback)', 'rahbar-ipg-gateway' ),
				'type'        => 'title',
				'description' => __( 'آدرس Callback به‌صورت خودکار ساخته و در جای‌گذار <code>{callback}</code> قرار می‌گیرد.', 'rahbar-ipg-gateway' ),
			),
			'callback_token_param'  => array(
				'title'       => __( 'نام پارامتر توکن در بازگشت', 'rahbar-ipg-gateway' ),
				'type'        => 'text',
				'description' => __( 'نام پارامتری که IPG هنگام بازگشت، توکن را در آن می‌فرستد. مثال: <code>Authority</code> یا <code>token</code>', 'rahbar-ipg-gateway' ),
				'default'     => 'token',
				'css'         => 'direction:ltr;text-align:left;',
			),
			'callback_status_param' => array(
				'title'       => __( 'نام پارامتر وضعیت در بازگشت (اختیاری)', 'rahbar-ipg-gateway' ),
				'type'        => 'text',
				'description' => __( 'اگر IPG وضعیت را در بازگشت می‌فرستد نام پارامتر را وارد کنید؛ مثال: <code>Status</code>. خالی بگذارید تا بررسی نشود.', 'rahbar-ipg-gateway' ),
				'default'     => '',
				'css'         => 'direction:ltr;text-align:left;',
			),
			'callback_status_ok'    => array(
				'title'       => __( 'مقدار موفق پارامتر وضعیت', 'rahbar-ipg-gateway' ),
				'type'        => 'text',
				'description' => __( 'مثال: <code>OK</code> یا <code>100</code>', 'rahbar-ipg-gateway' ),
				'default'     => 'OK',
				'css'         => 'direction:ltr;text-align:left;',
			),
			'section_verify'        => array(
				'title'       => __( 'مرحله ۴ — تأیید تراکنش (Verify)', 'rahbar-ipg-gateway' ),
				'type'        => 'title',
				'description' => __( 'جای‌گذارهای قابل استفاده: <code>{merchant}</code> <code>{amount}</code> <code>{currency}</code> <code>{token}</code> <code>{order_id}</code>', 'rahbar-ipg-gateway' ),
			),
			'verify_url'            => array(
				'title'   => __( 'آدرس درخواست Verify', 'rahbar-ipg-gateway' ),
				'type'    => 'text',
				'default' => '',
				'css'     => 'direction:ltr;text-align:left;',
			),
			'verify_body'           => array(
				'title'   => __( 'قالب Body درخواست Verify (JSON)', 'rahbar-ipg-gateway' ),
				'type'    => 'textarea',
				'css'     => 'height:110px;direction:ltr;text-align:left;font-family:monospace;',
				'default' => '{"merchant_id":"{merchant}","authority":"{token}","amount":{amount}}',
			),
			'verify_success_path'   => array(
				'title'       => __( 'مسیر کد وضعیت در پاسخ Verify', 'rahbar-ipg-gateway' ),
				'type'        => 'text',
				'description' => __( 'مثال: <code>data.code</code>', 'rahbar-ipg-gateway' ),
				'default'     => 'data.code',
				'css'         => 'direction:ltr;text-align:left;',
			),
			'verify_success_value'  => array(
				'title'       => __( 'مقدار موفقیت', 'rahbar-ipg-gateway' ),
				'type'        => 'text',
				'description' => __( 'اگر مقدار فیلد بالا برابر این مقدار بود، تراکنش موفق است. مثال: <code>100</code>', 'rahbar-ipg-gateway' ),
				'default'     => '100',
				'css'         => 'direction:ltr;text-align:left;',
			),
			'verify_refid_path'     => array(
				'title'       => __( 'مسیر کد رهگیری در پاسخ Verify', 'rahbar-ipg-gateway' ),
				'type'        => 'text',
				'description' => __( 'مثال: <code>data.ref_id</code> — این مقدار باید یکتا باشد و به‌عنوان شماره تراکنش روی سفارش ذخیره می‌شود.', 'rahbar-ipg-gateway' ),
				'default'     => 'data.ref_id',
				'css'         => 'direction:ltr;text-align:left;',
			),
			'verify_amount_path'    => array(
				'title'       => __( 'مسیر مبلغ در پاسخ Verify (اختیاری)', 'rahbar-ipg-gateway' ),
				'type'        => 'text',
				'description' => __( 'اگر IPG مبلغ را در پاسخ برمی‌گرداند، مسیر آن را وارد کنید تا مبلغ پاسخ با مبلغ سفارش تطبیق داده شود.', 'rahbar-ipg-gateway' ),
				'default'     => '',
				'css'         => 'direction:ltr;text-align:left;',
			),
			'verify_currency_path'  => array(
				'title'       => __( 'مسیر ارز در پاسخ Verify (اختیاری)', 'rahbar-ipg-gateway' ),
				'type'        => 'text',
				'description' => __( 'اگر IPG ارز را در پاسخ برمی‌گرداند، مسیر آن را وارد کنید تا با ارز سفارش تطبیق داده شود.', 'rahbar-ipg-gateway' ),
				'default'     => '',
				'css'         => 'direction:ltr;text-align:left;',
			),
			'section_advanced'      => array(
				'title' => __( 'تنظیمات پیشرفته', 'rahbar-ipg-gateway' ),
				'type'  => 'title',
			),
			'headers'               => array(
				'title'       => __( 'هدرهای HTTP سفارشی', 'rahbar-ipg-gateway' ),
				'type'        => 'textarea',
				'description' => __( 'هر هدر در یک خط، به شکل <code>Name: Value</code>. مثال: <code>Authorization: Bearer xxx</code>. جای‌گذار <code>{merchant}</code> پشتیبانی می‌شود.', 'rahbar-ipg-gateway' ),
				'css'         => 'height:70px;direction:ltr;text-align:left;font-family:monospace;',
				'default'     => '',
			),
			'amount_multiplier'     => array(
				'title'       => __( 'تبدیل مبلغ', 'rahbar-ipg-gateway' ),
				'type'        => 'select',
				'description' => __( 'اگر واحد پول فروشگاه با واحد مورد انتظار IPG فرق دارد، ضریب تبدیل را انتخاب کنید.', 'rahbar-ipg-gateway' ),
				'default'     => '1',
				'options'     => array(
					'1'   => __( 'بدون تبدیل', 'rahbar-ipg-gateway' ),
					'10'  => __( 'تومان به ریال (×۱۰)', 'rahbar-ipg-gateway' ),
					'0.1' => __( 'ریال به تومان (÷۱۰)', 'rahbar-ipg-gateway' ),
				),
			),
			'security_notice'       => array(
				'title'       => __( 'امنیت ارتباط', 'rahbar-ipg-gateway' ),
				'type'        => 'title',
				'description' => __( 'در محیط عملیاتی فقط HTTPS پذیرفته می‌شود و بررسی گواهی TLS همیشه فعال است. اتصال HTTP فقط خارج از production و با ثابت <code>RAHBAR_IPG_ALLOW_INSECURE_REQUESTS</code> امکان‌پذیر است.', 'rahbar-ipg-gateway' ),
			),
			'debug'                 => array(
				'title'       => __( 'ثبت لاگ', 'rahbar-ipg-gateway' ),
				'type'        => 'checkbox',
				'label'       => __( 'ثبت نتیجه درخواست‌ها بدون ذخیره کلید، توکن یا محتوای پاسخ در لاگ ووکامرس', 'rahbar-ipg-gateway' ),
				'default'     => 'no',
			),
		);
	}

	/**
	 * Keep the gateway out of checkout until every security-critical setting is valid.
	 *
	 * @return bool
	 */
	public function needs_setup() {
		$required = array(
			'merchant',
			'token_url',
			'token_body',
			'token_path',
			'pay_url',
			'callback_token_param',
			'verify_url',
			'verify_body',
			'verify_success_path',
			'verify_success_value',
			'verify_refid_path',
		);

		try {
			foreach ( $required as $key ) {
				if ( '' === $this->normalize_setting_value( $this->get_option( $key ) ) ) {
					return true;
				}
			}

			$this->validate_token_url_field( 'token_url', $this->get_option( 'token_url' ) );
			$this->validate_verify_url_field( 'verify_url', $this->get_option( 'verify_url' ) );
			$this->validate_pay_url_field( 'pay_url', $this->get_option( 'pay_url' ) );
			$this->validate_token_body_field( 'token_body', $this->get_option( 'token_body' ) );
			$this->validate_verify_body_field( 'verify_body', $this->get_option( 'verify_body' ) );
			$this->validate_required_path_field( 'token_path', $this->get_option( 'token_path' ) );
			$this->validate_required_path_field( 'verify_success_path', $this->get_option( 'verify_success_path' ) );
			$this->validate_required_path_field( 'verify_refid_path', $this->get_option( 'verify_refid_path' ) );
			$this->validate_optional_path_field( $this->get_option( 'verify_amount_path' ) );
			$this->validate_optional_path_field( $this->get_option( 'verify_currency_path' ) );
			$this->validate_callback_token_param_field( 'callback_token_param', $this->get_option( 'callback_token_param' ) );
			$this->validate_merchant_field( 'merchant', $this->get_option( 'merchant' ) );
			$this->validate_headers_field( 'headers', $this->get_option( 'headers' ) );
			$this->validate_amount_multiplier_field( 'amount_multiplier', $this->get_option( 'amount_multiplier' ) );
			if ( '' !== trim( (string) $this->get_option( 'callback_status_param' ) ) && '' === trim( (string) $this->get_option( 'callback_status_ok' ) ) ) {
				return true;
			}
		} catch ( Exception $exception ) {
			return true;
		}

		return false;
	}

	/**
	 * Only expose a completely configured gateway at checkout.
	 *
	 * @return bool
	 */
	public function is_available() {
		return parent::is_available() && ! $this->needs_setup();
	}

	/**
	 * Display a clear admin error if an incomplete gateway is enabled.
	 *
	 * @return bool
	 */
	public function process_admin_options() {
		$saved = parent::process_admin_options();
		$this->init_settings();

		if ( 'yes' === $this->enabled && $this->needs_setup() ) {
			$this->add_error( __( 'تنظیمات درگاه کامل یا معتبر نیست؛ تا رفع خطاها، درگاه در تسویه‌حساب نمایش داده نمی‌شود.', 'rahbar-ipg-gateway' ) );
		}

		return $saved;
	}

	public function validate_merchant_field( $key, $value ) {
		$value = $this->normalize_setting_value( $value );
		if ( preg_match( '/[\x00-\x1F\x7F]/', $value ) ) {
			throw new Exception( __( 'کلید پذیرنده دارای نویسه کنترلی نامعتبر است.', 'rahbar-ipg-gateway' ) );
		}
		return $value;
	}

	public function validate_token_url_field( $key, $value ) {
		return $this->validate_remote_url_setting( $value, false );
	}

	public function validate_verify_url_field( $key, $value ) {
		return $this->validate_remote_url_setting( $value, false );
	}

	public function validate_pay_url_field( $key, $value ) {
		$value = $this->validate_remote_url_setting( $value, true );
		if ( '' !== $value && false === strpos( $value, '{token}' ) ) {
			throw new Exception( __( 'آدرس صفحه پرداخت باید شامل جای‌گذار {token} باشد.', 'rahbar-ipg-gateway' ) );
		}
		return $value;
	}

	public function validate_token_body_field( $key, $value ) {
		return $this->validate_json_template(
			$value,
			array( 'merchant', 'amount', 'currency', 'callback', 'description', 'order_id' )
		);
	}

	public function validate_verify_body_field( $key, $value ) {
		return $this->validate_json_template(
			$value,
			array( 'merchant', 'amount', 'currency', 'token', 'order_id' )
		);
	}

	public function validate_token_path_field( $key, $value ) {
		return $this->validate_required_path_field( $key, $value );
	}

	public function validate_verify_success_path_field( $key, $value ) {
		return $this->validate_required_path_field( $key, $value );
	}

	public function validate_verify_refid_path_field( $key, $value ) {
		return $this->validate_required_path_field( $key, $value );
	}

	public function validate_verify_amount_path_field( $key, $value ) {
		return $this->validate_optional_path_field( $value );
	}

	public function validate_verify_currency_path_field( $key, $value ) {
		return $this->validate_optional_path_field( $value );
	}

	public function validate_verify_success_value_field( $key, $value ) {
		$value = sanitize_text_field( $this->normalize_setting_value( $value ) );
		if ( '' === $value ) {
			throw new Exception( __( 'مقدار موفقیت Verify نمی‌تواند خالی باشد.', 'rahbar-ipg-gateway' ) );
		}
		return $value;
	}

	public function validate_callback_token_param_field( $key, $value ) {
		$value = $this->validate_parameter_name( $value );
		if ( '' === $value ) {
			throw new Exception( __( 'نام پارامتر توکن callback نمی‌تواند خالی باشد.', 'rahbar-ipg-gateway' ) );
		}
		return $value;
	}

	public function validate_callback_status_param_field( $key, $value ) {
		return $this->validate_parameter_name( $value );
	}

	public function validate_callback_status_ok_field( $key, $value ) {
		return sanitize_text_field( $this->normalize_setting_value( $value ) );
	}

	public function validate_amount_multiplier_field( $key, $value ) {
		$value = $this->normalize_setting_value( $value );
		if ( ! in_array( $value, array( '1', '10', '0.1' ), true ) ) {
			throw new Exception( __( 'ضریب تبدیل مبلغ مجاز نیست.', 'rahbar-ipg-gateway' ) );
		}
		return $value;
	}

	public function validate_headers_field( $key, $value ) {
		$value   = $this->normalize_setting_value( $value );
		$blocked = array( 'host', 'content-length', 'transfer-encoding', 'connection' );

		foreach ( preg_split( '/\r\n|\r|\n/', $value ) as $line ) {
			if ( '' === trim( $line ) ) {
				continue;
			}
			if ( false === strpos( $line, ':' ) ) {
				throw new Exception( __( 'هر هدر سفارشی باید به‌شکل Name: Value باشد.', 'rahbar-ipg-gateway' ) );
			}
			list( $name, $header_value ) = array_map( 'trim', explode( ':', $line, 2 ) );
			if ( ! preg_match( "/^[!#$%&'*+.^_`|~0-9A-Za-z-]+$/", $name ) || in_array( strtolower( $name ), $blocked, true ) ) {
				throw new Exception( __( 'نام یکی از هدرهای سفارشی مجاز نیست.', 'rahbar-ipg-gateway' ) );
			}
			if ( preg_match( '/[\x00-\x1F\x7F]/', $header_value ) ) {
				throw new Exception( __( 'مقدار یکی از هدرهای سفارشی نامعتبر است.', 'rahbar-ipg-gateway' ) );
			}
		}

		return $value;
	}

	private function validate_remote_url_setting( $value, $contains_token ) {
		$value = $this->normalize_setting_value( $value );
		if ( '' === $value ) {
			return '';
		}

		$test_url = $contains_token ? str_replace( '{token}', 'test-token', $value ) : $value;
		$parts    = wp_parse_url( $test_url );

		if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
			throw new Exception( __( 'آدرس IPG معتبر نیست و نباید شامل نام کاربری یا گذرواژه باشد.', 'rahbar-ipg-gateway' ) );
		}

		$scheme = strtolower( $parts['scheme'] );
		if ( 'https' !== $scheme && ! $this->insecure_transport_is_allowed() ) {
			throw new Exception( __( 'آدرس IPG در محیط عملیاتی باید با HTTPS آغاز شود.', 'rahbar-ipg-gateway' ) );
		}

		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
			throw new Exception( __( 'فقط پروتکل HTTP یا HTTPS برای آدرس IPG مجاز است.', 'rahbar-ipg-gateway' ) );
		}

		return $value;
	}

	private function validate_json_template( $value, array $allowed_placeholders ) {
		$value = $this->normalize_setting_value( $value );
		if ( '' === $value ) {
			return '';
		}

		preg_match_all( '/\{([A-Za-z0-9_]+)\}/', $value, $matches );
		$unknown = array_diff( array_unique( $matches[1] ), $allowed_placeholders );
		if ( ! empty( $unknown ) ) {
			throw new Exception( sprintf( __( 'جای‌گذار ناشناخته در قالب JSON: %s', 'rahbar-ipg-gateway' ), implode( ', ', $unknown ) ) );
		}

		$samples = array(
			'merchant'    => 'merchant-test',
			'amount'      => 1000,
			'currency'    => 'IRR',
			'callback'    => 'https://example.com/callback',
			'description' => 'test',
			'order_id'    => 123,
			'token'       => 'token-test',
		);
		$rendered = $this->render_template( $value, array_intersect_key( $samples, array_flip( $allowed_placeholders ) ) );
		$decoded  = json_decode( $rendered, true );

		if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $decoded ) ) {
			throw new Exception( __( 'قالب Body باید پس از جای‌گذاری، یک object یا array معتبر JSON تولید کند.', 'rahbar-ipg-gateway' ) );
		}

		return $value;
	}

	private function validate_required_path_field( $key, $value ) {
		$value = $this->validate_optional_path_field( $value );
		if ( '' === $value ) {
			throw new Exception( __( 'مسیر پاسخ نمی‌تواند خالی باشد.', 'rahbar-ipg-gateway' ) );
		}
		return $value;
	}

	private function validate_optional_path_field( $value ) {
		$value = sanitize_text_field( $this->normalize_setting_value( $value ) );
		if ( '' !== $value && ! preg_match( '/^[A-Za-z0-9_-]+(?:\.[A-Za-z0-9_-]+)*$/', $value ) ) {
			throw new Exception( __( 'مسیر پاسخ فقط می‌تواند شامل حروف، عدد، خط تیره، زیرخط و نقطه باشد.', 'rahbar-ipg-gateway' ) );
		}
		return $value;
	}

	private function validate_parameter_name( $value ) {
		$value = sanitize_text_field( $this->normalize_setting_value( $value ) );
		if ( '' !== $value && ! preg_match( '/^[A-Za-z0-9_.-]+$/', $value ) ) {
			throw new Exception( __( 'نام پارامتر callback نامعتبر است.', 'rahbar-ipg-gateway' ) );
		}
		return $value;
	}

	private function normalize_setting_value( $value ) {
		if ( null !== $value && ! is_scalar( $value ) ) {
			throw new Exception( __( 'مقدار تنظیمات باید یک مقدار متنی ساده باشد.', 'rahbar-ipg-gateway' ) );
		}
		return trim( (string) wp_unslash( (string) $value ) );
	}

	private function insecure_transport_is_allowed() {
		return defined( 'RAHBAR_IPG_ALLOW_INSECURE_REQUESTS' )
			&& true === RAHBAR_IPG_ALLOW_INSECURE_REQUESTS
			&& 'production' !== wp_get_environment_type();
	}

	public function process_payment( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order instanceof WC_Order ) {
			wc_add_notice( __( 'سفارش معتبر نیست. لطفاً صفحه را تازه‌سازی و دوباره تلاش کنید.', 'rahbar-ipg-gateway' ), 'error' );
			return array( 'result' => 'failure' );
		}

		if ( $this->needs_setup() ) {
			$this->log( 'Payment blocked because gateway settings are incomplete.', 'error' );
			wc_add_notice( __( 'تنظیمات درگاه پرداخت کامل نیست. لطفاً با پشتیبانی تماس بگیرید.', 'rahbar-ipg-gateway' ), 'error' );
			return array( 'result' => 'failure' );
		}

		$amount   = $this->get_ipg_amount( $order );
		$currency = $order->get_currency();
		if ( $amount <= 0 ) {
			wc_add_notice( __( 'مبلغ سفارش برای ارسال به درگاه معتبر نیست.', 'rahbar-ipg-gateway' ), 'error' );
			return array( 'result' => 'failure' );
		}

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
				'currency'    => $currency,
				'callback'    => $callback,
				'description' => sprintf( __( 'پرداخت سفارش %s', 'rahbar-ipg-gateway' ), $order->get_order_number() ),
				'order_id'    => $order->get_id(),
			)
		);

		$response = $this->remote_post( $this->get_option( 'token_url' ), $body );

		if ( is_wp_error( $response ) ) {
			$this->log( 'Token request failed: ' . $response->get_error_code(), 'error' );
			$order->add_order_note( __( 'درگاه IPG: دریافت توکن به‌دلیل خطای ارتباطی ناموفق بود.', 'rahbar-ipg-gateway' ) );
			wc_add_notice( __( 'خطا در اتصال به درگاه پرداخت. لطفاً دوباره تلاش کنید.', 'rahbar-ipg-gateway' ), 'error' );
			return array( 'result' => 'failure' );
		}

		$token = $this->extract_path( $response, $this->get_option( 'token_path' ) );

		if ( ! is_scalar( $token ) ) {
			$this->log( 'Token was not found at the configured response path.', 'error' );
			$order->add_order_note( __( 'درگاه IPG: دریافت توکن ناموفق بود.', 'rahbar-ipg-gateway' ) );
			wc_add_notice( __( 'درگاه پرداخت توکن معتبری برنگرداند. لطفاً دوباره تلاش کنید.', 'rahbar-ipg-gateway' ), 'error' );
			return array( 'result' => 'failure' );
		}

		$token = trim( sanitize_text_field( (string) $token ) );
		if ( '' === $token || strlen( $token ) > 512 || preg_match( '/[\x00-\x1F\x7F]/', $token ) ) {
			$this->log( 'The gateway returned an invalid token.', 'error' );
			$order->add_order_note( __( 'درگاه IPG: توکن برگشتی نامعتبر بود.', 'rahbar-ipg-gateway' ) );
			wc_add_notice( __( 'درگاه پرداخت توکن معتبری برنگرداند. لطفاً دوباره تلاش کنید.', 'rahbar-ipg-gateway' ), 'error' );
			return array( 'result' => 'failure' );
		}

		$order->update_meta_data( '_rahbar_ipg_token', $token );
		$order->update_meta_data( '_rahbar_ipg_amount', $amount );
		$order->update_meta_data( '_rahbar_ipg_currency', $currency );
		$order->add_order_note( __( 'درگاه IPG: توکن دریافت شد و کاربر به صفحه پرداخت منتقل شد.', 'rahbar-ipg-gateway' ) );
		$order->save();

		$pay_url = str_replace( '{token}', rawurlencode( $token ), $this->get_option( 'pay_url' ) );
		$pay_url = $this->validate_runtime_url( $pay_url );
		if ( is_wp_error( $pay_url ) ) {
			$this->log( 'Payment redirect URL was rejected: ' . $pay_url->get_error_code(), 'error' );
			$order->add_order_note( __( 'درگاه IPG: آدرس انتقال به صفحه پرداخت نامعتبر یا ناامن بود.', 'rahbar-ipg-gateway' ) );
			wc_add_notice( __( 'آدرس انتقال به درگاه پرداخت معتبر نیست.', 'rahbar-ipg-gateway' ), 'error' );
			return array( 'result' => 'failure' );
		}

		return array(
			'result'   => 'success',
			'redirect' => $pay_url,
		);
	}

	public function handle_callback() {
		$order_id  = isset( $_GET['order_id'] ) && is_scalar( $_GET['order_id'] ) ? absint( wp_unslash( $_GET['order_id'] ) ) : 0;
		$order_key = isset( $_GET['order_key'] ) && is_scalar( $_GET['order_key'] ) ? wc_clean( wp_unslash( $_GET['order_key'] ) ) : '';
		$order     = $order_id ? wc_get_order( $order_id ) : false;

		if ( ! $order instanceof WC_Order || ! hash_equals( (string) $order->get_order_key(), (string) $order_key ) ) {
			wp_die( esc_html__( 'سفارش نامعتبر است.', 'rahbar-ipg-gateway' ), esc_html__( 'خطای پرداخت', 'rahbar-ipg-gateway' ), array( 'response' => 400 ) );
		}

		if ( $this->id !== $order->get_payment_method() ) {
			wp_die( esc_html__( 'روش پرداخت سفارش با این callback مطابقت ندارد.', 'rahbar-ipg-gateway' ), esc_html__( 'خطای پرداخت', 'rahbar-ipg-gateway' ), array( 'response' => 400 ) );
		}

		if ( $order->is_paid() ) {
			wp_safe_redirect( $this->get_return_url( $order ) );
			exit;
		}

		if ( $this->needs_setup() ) {
			$this->error_and_redirect( $order, __( 'تنظیمات Verify درگاه کامل یا معتبر نیست.', 'rahbar-ipg-gateway' ), false, false );
		}

		$token_param = $this->get_option( 'callback_token_param' );
		$saved_token = (string) $order->get_meta( '_rahbar_ipg_token' );
		$sent_token  = $this->get_callback_value( $token_param );

		if ( '' === $saved_token || '' === $token_param || ! hash_equals( $saved_token, $sent_token ) ) {
			$this->error_and_redirect( $order, __( 'توکن بازگشتی با توکن سفارش مطابقت ندارد.', 'rahbar-ipg-gateway' ), false, false );
		}

		$status_param = $this->get_option( 'callback_status_param' );
		if ( '' !== $status_param ) {
			$status = $this->get_callback_value( $status_param );
			if ( ! hash_equals( (string) $this->get_option( 'callback_status_ok' ), $status ) ) {
				$this->error_and_redirect(
					$order,
					sprintf( __( 'پرداخت توسط کاربر لغو شد یا ناموفق بود (وضعیت: %s).', 'rahbar-ipg-gateway' ), wp_html_excerpt( $status, 100, '' ) ),
					true
				);
			}
		}

		if ( ! $this->acquire_verification_lock( $order->get_id() ) ) {
			$this->error_and_redirect( $order, __( 'تأیید این تراکنش هم‌اکنون در حال پردازش است. چند لحظه بعد وضعیت سفارش را بررسی کنید.', 'rahbar-ipg-gateway' ), false, false );
		}

		$callback_order = $order;
		try {
			$order = wc_get_order( $order->get_id() );
			if ( ! $order instanceof WC_Order ) {
				$result = new WP_Error( 'rahbar_ipg_order_missing', __( 'سفارش در زمان تأیید یافت نشد.', 'rahbar-ipg-gateway' ) );
			} elseif ( $order->is_paid() ) {
				$result = true;
			} else {
				$result = $this->verify_order_payment( $order, $saved_token );
				if ( ! is_wp_error( $result ) ) {
					$ref_id = $result;
					if ( ! $order->payment_complete( $ref_id ) ) {
						$this->release_transaction_claim( $ref_id, $order->get_id() );
						$result = new WP_Error( 'rahbar_ipg_payment_complete_failed', __( 'ثبت نهایی پرداخت روی سفارش ناموفق بود.', 'rahbar-ipg-gateway' ) );
					} else {
						$order->add_order_note( sprintf( __( 'درگاه IPG: پرداخت با موفقیت تأیید شد. کد رهگیری: %s', 'rahbar-ipg-gateway' ), $ref_id ) );
					}
				}
			}
		} finally {
			$this->release_verification_lock( $order_id );
		}

		if ( is_wp_error( $result ) ) {
			$mark_failed = in_array( $result->get_error_code(), array( 'rahbar_ipg_verify_declined', 'rahbar_ipg_duplicate_transaction' ), true );
			$this->log( 'Verification failed: ' . $result->get_error_code(), 'error' );
			$this->error_and_redirect( $order instanceof WC_Order ? $order : $callback_order, $result->get_error_message(), $mark_failed );
		}

		if ( WC()->cart ) {
			WC()->cart->empty_cart();
		}

		wp_safe_redirect( $this->get_return_url( $order ) );
		exit;
	}

	/**
	 * Verify the remote transaction while the per-order lock is held.
	 *
	 * @return string|WP_Error Unique transaction reference on success.
	 */
	private function verify_order_payment( $order, $saved_token ) {
		if ( $this->needs_setup() ) {
			return new WP_Error( 'rahbar_ipg_invalid_configuration', __( 'تنظیمات Verify درگاه کامل یا معتبر نیست.', 'rahbar-ipg-gateway' ) );
		}

		$saved_amount   = (int) $order->get_meta( '_rahbar_ipg_amount' );
		$saved_currency = (string) $order->get_meta( '_rahbar_ipg_currency' );

		if ( $saved_amount <= 0 || $saved_amount !== $this->get_ipg_amount( $order ) || '' === $saved_currency || $saved_currency !== $order->get_currency() ) {
			return new WP_Error( 'rahbar_ipg_order_changed', __( 'مبلغ یا ارز سفارش پس از ایجاد تراکنش تغییر کرده است؛ پرداخت به‌صورت خودکار تأیید نشد.', 'rahbar-ipg-gateway' ) );
		}

		$body = $this->render_template(
			$this->get_option( 'verify_body' ),
			array(
				'merchant' => $this->get_option( 'merchant' ),
				'amount'   => $saved_amount,
				'currency' => $saved_currency,
				'token'    => $saved_token,
				'order_id' => $order->get_id(),
			)
		);

		$response = $this->remote_post( $this->get_option( 'verify_url' ), $body );
		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'rahbar_ipg_verify_unavailable', __( 'ارتباط با درگاه برای تأیید تراکنش موقتاً برقرار نشد. سفارش همچنان در انتظار پرداخت است.', 'rahbar-ipg-gateway' ) );
		}

		$success_path = trim( (string) $this->get_option( 'verify_success_path' ) );
		$expected     = (string) $this->get_option( 'verify_success_value' );
		if ( '' === $success_path || '' === $expected ) {
			return new WP_Error( 'rahbar_ipg_invalid_configuration', __( 'مسیر یا مقدار موفقیت Verify خالی است.', 'rahbar-ipg-gateway' ) );
		}

		$code = $this->extract_path( $response, $success_path );
		if ( ! is_scalar( $code ) || ! hash_equals( $expected, (string) $code ) ) {
			return new WP_Error(
				'rahbar_ipg_verify_declined',
				sprintf( __( 'تأیید تراکنش توسط درگاه ناموفق بود (کد: %s).', 'rahbar-ipg-gateway' ), is_scalar( $code ) ? sanitize_text_field( (string) $code ) : '-' )
			);
		}

		$amount_path = trim( (string) $this->get_option( 'verify_amount_path' ) );
		if ( '' !== $amount_path ) {
			$verified_amount = $this->extract_path( $response, $amount_path );
			if ( ! is_numeric( $verified_amount ) || (int) round( (float) $verified_amount ) !== $saved_amount ) {
				return new WP_Error( 'rahbar_ipg_amount_mismatch', __( 'مبلغ تأییدشده توسط درگاه با مبلغ سفارش مطابقت ندارد.', 'rahbar-ipg-gateway' ) );
			}
		}

		$currency_path = trim( (string) $this->get_option( 'verify_currency_path' ) );
		if ( '' !== $currency_path ) {
			$verified_currency = $this->extract_path( $response, $currency_path );
			if ( ! is_scalar( $verified_currency ) || 0 !== strcasecmp( $saved_currency, trim( (string) $verified_currency ) ) ) {
				return new WP_Error( 'rahbar_ipg_currency_mismatch', __( 'ارز تأییدشده توسط درگاه با ارز سفارش مطابقت ندارد.', 'rahbar-ipg-gateway' ) );
			}
		}

		$ref_id = $this->extract_path( $response, $this->get_option( 'verify_refid_path' ) );
		$ref_id = is_scalar( $ref_id ) ? trim( sanitize_text_field( (string) $ref_id ) ) : '';
		if ( '' === $ref_id || strlen( $ref_id ) > 100 ) {
			return new WP_Error( 'rahbar_ipg_missing_reference', __( 'درگاه کد رهگیری معتبر و یکتا برنگرداند.', 'rahbar-ipg-gateway' ) );
		}

		$duplicates = wc_get_orders(
			array(
				'limit'          => 1,
				'return'         => 'ids',
				'exclude'        => array( $order->get_id() ),
				'transaction_id' => $ref_id,
			)
		);
		if ( ! empty( $duplicates ) ) {
			return new WP_Error( 'rahbar_ipg_duplicate_transaction', __( 'این کد رهگیری قبلاً برای سفارش دیگری استفاده شده است.', 'rahbar-ipg-gateway' ) );
		}

		if ( ! $this->claim_transaction( $ref_id, $order->get_id() ) ) {
			return new WP_Error( 'rahbar_ipg_duplicate_transaction', __( 'این کد رهگیری هم‌زمان برای سفارش دیگری ثبت شده است.', 'rahbar-ipg-gateway' ) );
		}

		return $ref_id;
	}

	private function get_callback_value( $name ) {
		if ( '' === $name ) {
			return '';
		}
		if ( isset( $_POST[ $name ] ) && is_scalar( $_POST[ $name ] ) ) {
			return trim( sanitize_text_field( wp_unslash( $_POST[ $name ] ) ) );
		}
		if ( isset( $_GET[ $name ] ) && is_scalar( $_GET[ $name ] ) ) {
			return trim( sanitize_text_field( wp_unslash( $_GET[ $name ] ) ) );
		}
		return '';
	}

	private function acquire_verification_lock( $order_id ) {
		$option_name = 'rahbar_ipg_verify_lock_' . absint( $order_id );
		if ( add_option( $option_name, time(), '', false ) ) {
			return true;
		}

		$created_at = (int) get_option( $option_name, 0 );
		if ( $created_at > 0 && time() - $created_at > self::LOCK_TTL ) {
			delete_option( $option_name );
			return add_option( $option_name, time(), '', false );
		}

		return false;
	}

	private function release_verification_lock( $order_id ) {
		delete_option( 'rahbar_ipg_verify_lock_' . absint( $order_id ) );
	}

	private function claim_transaction( $ref_id, $order_id ) {
		$option_name = 'rahbar_ipg_transaction_' . hash( 'sha256', $ref_id );
		if ( add_option( $option_name, absint( $order_id ), '', false ) ) {
			return true;
		}
		return absint( get_option( $option_name, 0 ) ) === absint( $order_id );
	}

	private function release_transaction_claim( $ref_id, $order_id ) {
		$option_name = 'rahbar_ipg_transaction_' . hash( 'sha256', $ref_id );
		if ( absint( get_option( $option_name, 0 ) ) === absint( $order_id ) ) {
			delete_option( $option_name );
		}
	}

	/**
	 * Record a safe failure state and redirect back to checkout.
	 */
	private function error_and_redirect( $order, $message, $mark_failed, $record_note = true ) {
		$this->log( sprintf( 'Order #%d: payment callback failed.', $order->get_id() ), 'error' );

		if ( $mark_failed && ! $order->has_status( 'failed' ) ) {
			$order->update_status( 'failed', sprintf( __( 'درگاه IPG: %s', 'rahbar-ipg-gateway' ), $message ) );
		} elseif ( $record_note ) {
			$order->add_order_note( sprintf( __( 'درگاه IPG: %s', 'rahbar-ipg-gateway' ), $message ) );
		}

		wc_add_notice( sprintf( __( 'پرداخت تأیید نشد: %s', 'rahbar-ipg-gateway' ), $message ), 'error' );
		wp_safe_redirect( wc_get_checkout_url() );
		exit;
	}

	/**
	 * ارسال درخواست POST به IPG و برگرداندن پاسخ JSON به‌صورت آرایه.
	 *
	 * @return array|WP_Error
	 */
	private function remote_post( $url, $body ) {
		$url = $this->validate_runtime_url( $url );
		if ( is_wp_error( $url ) ) {
			return $url;
		}

		json_decode( (string) $body, true );
		if ( JSON_ERROR_NONE !== json_last_error() ) {
			return new WP_Error( 'rahbar_ipg_bad_request_json', __( 'قالب درخواست، JSON معتبر تولید نکرد.', 'rahbar-ipg-gateway' ) );
		}

		$headers = array();
		$blocked = array( 'host', 'content-length', 'transfer-encoding', 'connection' );
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $this->get_option( 'headers' ) ) as $line ) {
			if ( false === strpos( $line, ':' ) ) {
				continue;
			}
			list( $name, $value ) = array_map( 'trim', explode( ':', $line, 2 ) );
			if ( preg_match( "/^[!#$%&'*+.^_`|~0-9A-Za-z-]+$/", $name ) && ! in_array( strtolower( $name ), $blocked, true ) && ! preg_match( '/[\x00-\x1F\x7F]/', $value ) ) {
				$value = str_replace( '{merchant}', $this->get_option( 'merchant' ), $value );
				if ( ! preg_match( '/[\x00-\x1F\x7F]/', $value ) ) {
					$headers[ $name ] = $value;
				}
			}
		}
		$headers['Content-Type'] = 'application/json';
		$headers['Accept']       = 'application/json';

		$this->log( sprintf( 'POST %s | request_bytes=%d', $this->redact_url_for_log( $url ), strlen( (string) $body ) ) );

		$args = array(
			'headers'             => $headers,
			'body'                => $body,
			'timeout'             => 30,
			'redirection'         => 3,
			'sslverify'           => true,
			'limit_response_size' => self::MAX_RESPONSE_SIZE,
		);

		$response = $this->insecure_transport_is_allowed()
			? wp_remote_post( $url, $args )
			: wp_safe_remote_post( $url, $args );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$status = (int) wp_remote_retrieve_response_code( $response );
		$raw    = wp_remote_retrieve_body( $response );
		$this->log( sprintf( 'IPG response status=%d response_bytes=%d', $status, strlen( $raw ) ) );

		if ( $status < 200 || $status >= 300 ) {
			return new WP_Error( 'rahbar_ipg_http_status', sprintf( __( 'درگاه با وضعیت HTTP %d پاسخ داد.', 'rahbar-ipg-gateway' ), $status ) );
		}

		$data = json_decode( $raw, true );

		if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $data ) ) {
			return new WP_Error( 'rahbar_ipg_bad_json', __( 'پاسخ درگاه JSON معتبر نیست.', 'rahbar-ipg-gateway' ) );
		}

		return $data;
	}

	/**
	 * Reject unsafe schemes, credentials, local/private targets and unsafe ports.
	 *
	 * @return string|WP_Error
	 */
	private function validate_runtime_url( $url ) {
		$url   = trim( (string) $url );
		$parts = wp_parse_url( $url );

		if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
			return new WP_Error( 'rahbar_ipg_invalid_url', __( 'آدرس IPG معتبر نیست.', 'rahbar-ipg-gateway' ) );
		}

		$scheme = strtolower( $parts['scheme'] );
		if ( 'https' !== $scheme && ! $this->insecure_transport_is_allowed() ) {
			return new WP_Error( 'rahbar_ipg_insecure_url', __( 'آدرس IPG باید از HTTPS استفاده کند.', 'rahbar-ipg-gateway' ) );
		}

		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
			return new WP_Error( 'rahbar_ipg_invalid_scheme', __( 'پروتکل آدرس IPG مجاز نیست.', 'rahbar-ipg-gateway' ) );
		}

		if ( ! $this->insecure_transport_is_allowed() && ! wp_http_validate_url( $url ) ) {
			return new WP_Error( 'rahbar_ipg_unsafe_url', __( 'آدرس IPG به مقصد محلی، خصوصی یا ناامن اشاره می‌کند.', 'rahbar-ipg-gateway' ) );
		}

		return esc_url_raw( $url );
	}

	private function redact_url_for_log( $url ) {
		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
			return '[invalid-url]';
		}

		$port = isset( $parts['port'] ) ? ':' . absint( $parts['port'] ) : '';
		$path = isset( $parts['path'] ) ? $parts['path'] : '/';
		return strtolower( $parts['scheme'] ) . '://' . strtolower( $parts['host'] ) . $port . $path;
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

	private function log( $message, $level = 'info' ) {
		if ( 'yes' !== $this->get_option( 'debug' ) ) {
			return;
		}
		if ( null === $this->logger ) {
			$this->logger = wc_get_logger();
		}
		if ( ! in_array( $level, array( 'debug', 'info', 'notice', 'warning', 'error', 'critical' ), true ) ) {
			$level = 'info';
		}
		$this->logger->log( $level, $message, array( 'source' => 'rahbar-ipg' ) );
	}
}
