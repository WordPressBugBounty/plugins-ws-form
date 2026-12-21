<?php

	// Exit if accessed directly
	if ( ! defined( 'ABSPATH' ) ) {
		exit;
	}

	class WS_Form_Diagnostic_Publish {

		public static function register($checks, $form, $check_id, $refresh, $context) {

			if(!is_array($checks)) { $checks = array(); }

			$checks[] = array(

				'id' => 'publish',
				'group' => 'structure',
				'group_label' => __('Form', 'ws-form'),
				'label' => __('Published', 'ws-form'),
				'callback' => array(__CLASS__, 'run'),
			);

			return $checks;
		}

		public static function run($form, $check, $refresh, $context) {

			$status = (isset($form->status) && is_scalar($form->status)) ? (string) $form->status : '';
			$checksum = (isset($form->checksum) && is_scalar($form->checksum)) ? (string) $form->checksum : '';
			$published_checksum = (isset($form->published_checksum) && is_scalar($form->published_checksum)) ? (string) $form->published_checksum : '';
			$in_sync = ($status === 'publish') && ($checksum !== '') && ($checksum === $published_checksum);

			if($in_sync) {

				return array(

					'status' => 'pass',
					'message' => __('This form is published.', 'ws-form'),
				);
			}

			$result = array(

				'status' => ($published_checksum === '') ? 'error' : 'warn',
				'message' => ($published_checksum === '') ? __('This form has not been published.', 'ws-form') : __('This form has unpublished changes.', 'ws-form'),
			);

			if(WS_Form_Common::can_user('publish_form')) {

				$result['fix'] = array(

					'type' => 'publish',
					'label' => __('Publish', 'ws-form'),
				);
			}

			return $result;
		}
	}

	add_filter('wsf_form_diagnostics', array('WS_Form_Diagnostic_Publish', 'register'), 10, 5);
