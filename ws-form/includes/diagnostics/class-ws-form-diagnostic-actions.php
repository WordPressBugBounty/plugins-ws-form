<?php

	// Exit if accessed directly
	if ( ! defined( 'ABSPATH' ) ) {
		exit;
	}

	class WS_Form_Diagnostic_Actions {

		const MAX_FIXES = 5;
		const MAX_DETAILS = 50;

		public static function register($checks, $form, $check_id, $refresh, $context) {

			if(!is_array($checks)) { $checks = array(); }

			$checks[] = array(

				'id' => 'action_settings',
				'group' => 'actions',
				'group_label' => __('Actions', 'ws-form'),
				'label' => __('Settings', 'ws-form'),
				'callback' => array(__CLASS__, 'run'),
			);

			return $checks;
		}

		public static function run($form, $check, $refresh, $context) {

			$actions = WS_Form_Action::get_form_actions($form, false, 0, false);
			$valid = WS_Form_Diagnostic::valid_ids($form);
			$details = array();
			$fixes = array();
			$seen = array();
			$checked = 0;

			if(is_array($actions)) {

				foreach($actions as $action) {

					if(!is_array($action) || empty($action['id']) || ($action['id'] === 'email')) { continue; }

					$row_id = isset($action['row_id']) ? absint($action['row_id']) : 0;

					if(($row_id === 0) || isset($seen[$row_id])) { continue; }

					$seen[$row_id] = true;
					$checked++;

					$meta = (isset($action['meta']) && is_array($action['meta'])) ? $action['meta'] : array();
					$issues = WS_Form_Diagnostic::meta_issues($meta, $valid);

					if(count($issues) === 0) { continue; }

					$label = (isset($action['label']) && is_scalar($action['label']) && (trim((string) $action['label']) !== '')) ? trim((string) $action['label']) : (string) $action['id'];
					/* translators: %1$s: Label, %2$u: ID */
					$action_label = sprintf(__('%1$s (ID: %2$u)', 'ws-form'), $label, $row_id);

					foreach($issues as $issue) {

						if(count($details) >= self::MAX_DETAILS) { break; }

						$details[] = array(

							'label' => $action_label,
							/* translators: %s: Variable or field */
							'value' => sprintf(__('Not found: %s', 'ws-form'), $issue),
						);
					}

					$fixes[] = array(

						'type' => 'open_action',
						'row_id' => $row_id,
						'label' => $label,
					);
				}
			}

			if($checked === 0) {

				return array(

					'status' => 'pass',
					'message' => __('No actions to check.', 'ws-form'),
				);
			}

			if(count($fixes) === 0) {

				return array(

					'status' => 'pass',
					'message' => __('All action settings reference fields and sections that exist.', 'ws-form'),
				);
			}

			$fixes = array_slice($fixes, 0, self::MAX_FIXES);

			foreach($fixes as $index => $fix) {

				if(count($fixes) === 1) {

					$fixes[$index]['label'] = __('Edit Action', 'ws-form');

				} else {

					/* translators: %s: Action label */
					$fixes[$index]['label'] = sprintf(__('Edit Action: %s', 'ws-form'), wp_html_excerpt($fix['label'], 30, '...'));
				}
			}

			return array(

				'status' => 'error',
				'message' => __('Some actions reference fields or sections that no longer exist.', 'ws-form'),
				'details' => $details,
				'fixes' => $fixes,
			);
		}
	}

	add_filter('wsf_form_diagnostics', array('WS_Form_Diagnostic_Actions', 'register'), 10, 5);
