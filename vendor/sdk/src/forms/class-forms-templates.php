<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WordPlus_SDK_Forms_Templates' ) ) {
    final class WordPlus_SDK_Forms_Templates
    {
        private static function f( $id, $kind, $label, array $more = array() )
        {
            return array_merge( array( 'id' => $id, 'kind' => $kind, 'label' => $label ), $more );
        }

        private static function options( array $labels )
        {
            $out = array();

            foreach ( $labels as $value => $label ) {
                $out[] = array( 'value' => is_string( $value ) ? $value : sanitize_title( $label ), 'label' => $label );
            }

            return $out;
        }

        private static function who()
        {
            return array(
                self::f( 'name', 'name', __( 'Your name', 'wordplus-sdk' ), array( 'required' => true, 'width' => 'half' ) ),
                self::f( 'email', 'email', __( 'Your email', 'wordplus-sdk' ), array( 'required' => true, 'width' => 'half', 'help' => __( 'Where the answer goes.', 'wordplus-sdk' ) ) ),
            );
        }

        private static function consent()
        {
            return self::f( 'consent', 'consent', __( 'Privacy', 'wordplus-sdk' ), array(
                'required' => true,
                'text'     => __( 'You may keep what I send to answer me, as the privacy policy says.', 'wordplus-sdk' ),
            ) );
        }

        public static function all()
        {
            $high = array( 'priority' => 'high' );

            return array(
                array(
                    'key'  => 'blank',
                    'name' => __( 'Blank', 'wordplus-sdk' ),
                    'hint' => __( 'A name and an email, then what you add', 'wordplus-sdk' ),
                    'form' => array(
                        'name'   => __( 'New form', 'wordplus-sdk' ),
                        'fields' => self::who(),
                    ),
                ),
                array(
                    'key'  => 'contact-us',
                    'name' => __( 'Contact us', 'wordplus-sdk' ),
                    'hint' => __( 'A question of any kind, with files', 'wordplus-sdk' ),
                    'form' => array(
                        'name'   => __( 'Contact us', 'wordplus-sdk' ),
                        'fields' => array_merge( self::who(), array(
                            self::f( 'message', 'paragraph', __( 'Your message', 'wordplus-sdk' ), array( 'required' => true ) ),
                            self::f( 'files', 'files', __( 'Photos or files', 'wordplus-sdk' ), array( 'checks' => array( 'most' => 5 ) ) ),
                            self::consent(),
                        ) ),
                        'becomes' => array( 'as' => 'ticket', 'subject' => 'text' ),
                    ),
                ),
                array(
                    'key'  => 'support-request',
                    'name' => __( 'Support request', 'wordplus-sdk' ),
                    'hint' => __( 'Topic, how urgent, the details and files', 'wordplus-sdk' ),
                    'form' => array(
                        'name'   => __( 'Support request', 'wordplus-sdk' ),
                        'fields' => array_merge(
                            array( self::f( 'about', 'page', '', array( 'name' => __( 'What it is about', 'wordplus-sdk' ) ) ) ),
                            array(
                                self::f( 'topic', 'one', __( 'Topic', 'wordplus-sdk' ), array( 'required' => true, 'shown' => 'list', 'options' => self::options( array(
                                    'account' => __( 'My account', 'wordplus-sdk' ),
                                    'billing' => __( 'Billing', 'wordplus-sdk' ),
                                    'problem' => __( 'Something does not work', 'wordplus-sdk' ),
                                    'other'   => __( 'Something else', 'wordplus-sdk' ),
                                ) ) ) ),
                                self::f( 'urgency', 'one', __( 'How urgent is it', 'wordplus-sdk' ), array( 'required' => true, 'options' => self::options( array(
                                    'low'    => __( 'It can wait', 'wordplus-sdk' ),
                                    'normal' => __( 'Soon', 'wordplus-sdk' ),
                                    'high'   => __( 'It stops my work', 'wordplus-sdk' ),
                                ) ) ) ),
                                self::f( 'you', 'page', '', array( 'name' => __( 'The details', 'wordplus-sdk' ) ) ),
                            ),
                            self::who(),
                            array(
                                self::f( 'message', 'paragraph', __( 'What happened', 'wordplus-sdk' ), array( 'required' => true ) ),
                                self::f( 'files', 'files', __( 'Screenshots or files', 'wordplus-sdk' ), array( 'checks' => array( 'most' => 5 ) ) ),
                            )
                        ),
                        'becomes' => array( 'as' => 'ticket', 'subject' => 'choice' ),
                        'rules'   => array(
                            array( 'id' => 'urgent', 'when' => array( 'all' => array( array( 'field' => 'urgency', 'test' => 'is', 'value' => 'high' ) ) ), 'set' => array( 'priority' => 'urgent' ) ),
                            array( 'id' => 'billing', 'when' => array( 'all' => array( array( 'field' => 'topic', 'test' => 'is', 'value' => 'billing' ) ) ), 'set' => array( 'tags' => array( __( 'Billing', 'wordplus-sdk' ) ) ) ),
                        ),
                    ),
                ),
                array(
                    'key'  => 'bug-report',
                    'name' => __( 'Bug report', 'wordplus-sdk' ),
                    'hint' => __( 'What happened, steps, the page and browser, filled in by themselves', 'wordplus-sdk' ),
                    'form' => array(
                        'name'   => __( 'Bug report', 'wordplus-sdk' ),
                        'fields' => array_merge( self::who(), array(
                            self::f( 'happened', 'paragraph', __( 'What happened', 'wordplus-sdk' ), array( 'required' => true ) ),
                            self::f( 'expected', 'paragraph', __( 'What you expected', 'wordplus-sdk' ) ),
                            self::f( 'steps', 'paragraph', __( 'The steps to see it again', 'wordplus-sdk' ), array( 'placeholder' => __( 'First I opened, then I pressed', 'wordplus-sdk' ) ) ),
                            self::f( 'files', 'files', __( 'Screenshots', 'wordplus-sdk' ), array( 'checks' => array( 'most' => 5, 'types' => array( 'pictures' ) ) ) ),
                            self::f( 'page', 'hidden', __( 'The page', 'wordplus-sdk' ), array( 'default' => array( 'from' => 'page', 'value' => 'url' ) ) ),
                            self::f( 'browser', 'hidden', __( 'The browser', 'wordplus-sdk' ), array( 'default' => array( 'from' => 'visitor', 'value' => 'browser' ) ) ),
                        ) ),
                        'becomes' => array( 'as' => 'ticket', 'subject' => 'text', 'tags' => array( __( 'Bug', 'wordplus-sdk' ) ) ),
                    ),
                ),
                array(
                    'key'  => 'callback-request',
                    'name' => __( 'Callback request', 'wordplus-sdk' ),
                    'hint' => __( 'A phone number, a day and a time to call', 'wordplus-sdk' ),
                    'form' => array(
                        'name'   => __( 'Call me back', 'wordplus-sdk' ),
                        'fields' => array_merge( self::who(), array(
                            self::f( 'phone', 'phone', __( 'Your phone number', 'wordplus-sdk' ), array( 'required' => true ) ),
                            self::f( 'day', 'date', __( 'Which day', 'wordplus-sdk' ), array( 'width' => 'half' ) ),
                            self::f( 'time', 'time', __( 'About what time', 'wordplus-sdk' ), array( 'width' => 'half' ) ),
                        ) ),
                        'becomes' => array( 'as' => 'ticket', 'subject' => 'name', 'tags' => array( __( 'Callback', 'wordplus-sdk' ) ) ),
                    ),
                ),
                array(
                    'key'  => 'feedback',
                    'name' => __( 'Feedback', 'wordplus-sdk' ),
                    'hint' => __( 'A rating, a scale of 0 to 10 and a comment', 'wordplus-sdk' ),
                    'form' => array(
                        'name'   => __( 'How did we do', 'wordplus-sdk' ),
                        'fields' => array(
                            self::f( 'email', 'email', __( 'Your email', 'wordplus-sdk' ), array( 'required' => true, 'default' => array( 'from' => 'visitor', 'value' => 'email' ) ) ),
                            self::f( 'rating', 'rating', __( 'How was it', 'wordplus-sdk' ), array( 'required' => true ) ),
                            self::f( 'recommend', 'scale', __( 'How likely are you to recommend us to a friend', 'wordplus-sdk' ), array( 'ends' => array( __( 'Not likely', 'wordplus-sdk' ), __( 'Very likely', 'wordplus-sdk' ) ) ) ),
                            self::f( 'comment', 'paragraph', __( 'Anything to add', 'wordplus-sdk' ) ),
                        ),
                        'becomes' => array( 'as' => 'note', 'subject' => 'name' ),
                        'rules'   => array(
                            array( 'id' => 'unhappy', 'when' => array( 'all' => array( array( 'field' => 'rating', 'test' => 'under', 'value' => '3' ) ) ), 'set' => array( 'as' => 'ticket', 'priority' => 'high', 'tags' => array( __( 'Unhappy', 'wordplus-sdk' ) ) ) ),
                        ),
                    ),
                ),
                array(
                    'key'  => 'wholesale-enquiry',
                    'name' => __( 'Wholesale enquiry', 'wordplus-sdk' ),
                    'hint' => __( 'Company, country, volumes and a call back', 'wordplus-sdk' ),
                    'form' => array(
                        'name'   => __( 'Wholesale enquiry', 'wordplus-sdk' ),
                        'fields' => array_merge( self::who(), array(
                            self::f( 'company', 'text', __( 'Company', 'wordplus-sdk' ), array( 'required' => true, 'width' => 'half' ) ),
                            self::f( 'country', 'country', __( 'Country', 'wordplus-sdk' ), array( 'width' => 'half', 'default' => array( 'from' => 'visitor', 'value' => 'country' ) ) ),
                            self::f( 'volume', 'one', __( 'How much a month', 'wordplus-sdk' ), array( 'shown' => 'dropdown', 'options' => self::options( array(
                                'small'  => __( 'A little, to try', 'wordplus-sdk' ),
                                'medium' => __( 'Regular orders', 'wordplus-sdk' ),
                                'large'  => __( 'A lot', 'wordplus-sdk' ),
                            ) ) ) ),
                            self::f( 'phone', 'phone', __( 'A phone number to call you back', 'wordplus-sdk' ) ),
                            self::f( 'message', 'paragraph', __( 'What you are looking for', 'wordplus-sdk' ) ),
                            self::consent(),
                        ) ),
                        'becomes' => array( 'as' => 'ticket', 'subject' => 'name', 'tags' => array( __( 'Wholesale', 'wordplus-sdk' ) ) ),
                        'rules'   => array(
                            array( 'id' => 'large', 'when' => array( 'all' => array( array( 'field' => 'volume', 'test' => 'is', 'value' => 'large' ) ) ), 'set' => $high ),
                        ),
                    ),
                ),
            );
        }
    }
}
