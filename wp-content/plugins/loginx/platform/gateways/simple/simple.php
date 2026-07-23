<?php
namespace LoginX\Gateway;

defined( 'ABSPATH' ) || exit;

class Simple extends \LoginX\Platform\Gateway {

    public function __construct() {
        $this->set_name( 'simple' ); // Unique English name - required
        $this->set_title( 'عنوان نمایشی سامانه' ); // required
        $this->add_support( 'pattern' ); // optional
        // $this->set_varibles_separators( '[', ']' );
        $this->set_pattern_description( 'الگوی تعریف متغیر در این سامانه، بصورت [name] می‌باشد، لطفا به سامانه مراجعه کنید و قالب الگوی وبسرویس خدماتی را اضافه کنید سپس در ادامه متغیرهایی که تعریف کردید را معرفی کنید.' );
    }
    
    /**
     * Define options
     * 
     * You can use these options later in the sending methods
     *
     * @return array
     */
    public function options() : array {
        return [
            [
                'option_name' => 'username',
                'label'       => 'نام کاربری',
                'default'     => '',
                'description' => ''
            ],
            [
                'option_name' => 'password',
                'label'       => 'رمز عبور',
                'default'     => '',
                'description' => ''
            ],
            [
                'option_name' => 'line',
                'label'       => 'خط ارسال کننده',
                'default'     => '',
                'description' => ''
            ],
            [
                'option_name' => 'pattern_line',
                'label'       => 'خط خدماتی',
                'default'     => '',
                'description' => ''
            ]
        ];
    }
    
    /**
     * Normal SMS sending method
     * 
     * This method is called when the user has selected the normal SMS sending method.
     *
     * @param  string $to This variable contains the mobile number
     * @param  string $text It is the full text of the SMS that must be sent to the user's mobile number
     * @return bool
     */
    public function send( string $to, string $text ) : bool {

        if( empty( $this->get_option( 'username' ) ) 
            || empty( $this->get_option( 'password' ) )
            || empty( $this->get_option( 'line' ) ) 
        ) {
            $this->log( 'پیکربندی سامانه انجام نشده است.' );
            return false;
        }
        
        // $this->get_option( 'username' );
        // $this->get_option( 'password' );
        // $this->get_option( 'line' );
        // $this->get_option( 'pattern_line' );

        /* 
            Enter the codes for normal SMS sending here
            Return true value if SMS sending is successful.
        */

        $this->log( '{}' );
        return false;
    }
     
    /**
     * The method of sending SMS with a pattern
     * 
     * This method is called when the user has selected the type of SMS sending with a pattern.
     *
     * @param  string $to This variable contains the mobile number
     * @param  string $pattern_id
     * @param  array  $pattern_vars It holds the variables defined by the user
     *                Something like this example:
     *                  array(
     *                      'code' => '1234',
     *                      'display_name' => 'name',
     *                      '0' => '',
     *                      '1' => '',
     *                      ...
     *                  )
     * @return bool
     */
    public function send_pattern( string $to, string $pattern_id, array $pattern_vars = array() ) : bool {

        if( empty( $this->get_option( 'username' ) ) 
            || empty( $this->get_option( 'password' ) )
            || empty( $this->get_option( 'pattern_line' ) ) 
        ) {
            $this->log( 'پیکربندی سامانه انجام نشده است.' );
            return false;
        }

        // $this->get_option( 'username' );
        // $this->get_option( 'password' );
        // $this->get_option( 'line' );
        // $this->get_option( 'pattern_line' );

        /*
            Enter the codes related to sending with the pattern here
            Return true value if SMS sending is successful.
        */

        $this->log( '{}' );
        return false;
    }
}