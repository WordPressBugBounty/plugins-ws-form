<?php

	// Exit if accessed directly
	if ( ! defined( 'ABSPATH' ) ) {
		exit;
	}

	class WS_Form_Diagnostic_Destination {

		public static function register($checks, $form, $check_id, $refresh, $context) {

			if(!is_array($checks)) { $checks = array(); }

			$checks[] = array(

				'id' => 'destination',
				'group' => 'structure',
				'group_label' => __('Form', 'ws-form'),
				'label' => __('Submission', 'ws-form'),
				'callback' => array(__CLASS__, 'run'),
			);

			return $checks;
		}

		public static function run($form, $check, $refresh, $context) {

			$actions = WS_Form_Action::get_form_actions($form, false, 0, false);
			$destinations = array();
			$seen = array();

			if(is_array($actions)) {

				foreach($actions as $action) {

					if(!is_array($action) || empty($action['id'])) { continue; }

					$action_id = (string) $action['id'];

					if(($action_id === 'message') || ($action_id === 'redirect')) { continue; }

					$row_id = isset($action['row_id']) ? absint($action['row_id']) : 0;

					if(($row_id > 0) && isset($seen[$row_id])) { continue; }

					if($row_id > 0) { $seen[$row_id] = true; }
					$label = (isset($action['label']) && (trim((string) $action['label']) !== '')) ? trim((string) $action['label']) : $action_id;
					$destinations[] = $label;
				}
			}

			if(count($destinations) === 0) {

				return array(

					'status' => 'warn',
					'message' => __('This submission is not saved and is not sent to an action.', 'ws-form'),
				);
			}

			$details = array();

			foreach($destinations as $label) {

				$details[] = array(

					'label' => __('Action', 'ws-form'),
					'value' => $label,
				);
			}

			return array(

				'status' => 'pass',
				'message' => __('This submission is saved or sent.', 'ws-form'),
				'details' => $details,
			);
		}
	}

	add_filter('wsf_form_diagnostics', array('WS_Form_Diagnostic_Destination', 'register'), 10, 5);
