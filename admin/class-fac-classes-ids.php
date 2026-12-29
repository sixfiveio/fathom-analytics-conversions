<?php
/**
 * The standard WP login/registration-specific functionality of the plugin.
 *
 * @link       https://www.fathomconversions.com
 * @since      1.1.1
 *
 * @package    Fathom_Analytics_Conversions
 * @subpackage Fathom_Analytics_Conversions/wp-login-registration
 */

// phpcs:disable WordPress.Files.FileName -- Renaming the file could break code that loads it directly.

/**
 * The woocommerce-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the woocommerce-specific stylesheet and JavaScript.
 *
 * @package    Fathom_Analytics_Conversions
 * @subpackage Fathom_Analytics_Conversions/wp-login-registration
 * @author     Duncan Isaksen-Loxton <duncan@sixfive.io>
 */
class Fathom_Analytics_Conversions_Classes_IDs {

	/**
	 * The ID of this plugin.
	 *
	 * @var      string $plugin_name The ID of this plugin.
	 * @since    1.1.1
	 * @access   private
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @var      string $version The current version of this plugin.
	 * @since    1.0.9
	 * @access   private
	 */
	private $version;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @param string $plugin_name The name of this plugin.
	 * @param string $version The version of this plugin.
	 *
	 * @since    1.0.9
	 */
	public function __construct( $plugin_name, $version ) {

		$this->plugin_name = $plugin_name;
		$this->version     = $version;

		// Add default option.
		add_filter(
			'fac4wp_global_reload_options',
			array(
				$this,
				'fac4wp_global_reload_options_classes_ids',
			)
		);

		// Add the settings field.
		add_action(
			'fac_settings_field_before_submit_button',
			array(
				$this,
				'fac_settings_field_classes_ids',
			)
		);

		// Save the data.
		add_action(
			'admin_init',
			array(
				$this,
				'fac_settings_field_save_classes_ids',
			)
		);

		// Check to add event id to new form.
		add_action( 'wp_footer', array( $this, 'fac_classes_ids_footer_script' ) );
	}

	/**
	 * Add the classes and IDs setting to the default options.
	 *
	 * @param array $default_options The default options.
	 *
	 * @return array
	 */
	public function fac4wp_global_reload_options_classes_ids( $default_options ) {
		$default_options['classes_ids'] = array();

		return $default_options;
	}

	/**
	 * Maybe add the Fathom JavaScript for the public-facing side of the site.
	 *
	 * @since    1.0.9
	 */
	public function fac_settings_field_classes_ids() {

		$options_name = 'fac4wp-options';
		$options     = get_option( 'fac4wp-options', array() );
		$settings    = isset( $options['classes_ids'] ) ? $options['classes_ids'] : array();
		$counter  = 0;
		if ( is_array( $settings ) ) {
			$counter = count( $settings );
		}
		?>
		<table class="form-table">
			<tbody>
			<tr>
				<th><?php echo 'Classes/IDs'; ?></th>
				<td>
					<table>
						<thead>
						<th>Event Name</th>
						<th>Link Class</th>
						<th>Value</th>
						<th></th>
						</thead>
						<tbody>
						<?php
						if ( is_array( $settings ) && count( $settings ) > 0 ) {
							$i = 0;
							foreach ( $settings as $k => $row ) {
								$required = '';
								if ( ! empty( $row['name'] ) ) {
									$required = 'required';
								}
								echo '<tr class="table_row">';
								echo '<td>';
								echo '<input type="text"
                                           name="fac4wp-options[classes_ids][' . esc_attr( $i ) . '][name]" value="' . esc_attr( $row['name'] ) . '"
                                           class="classes_ids_name" ' . esc_attr( $required ) . '></td>';
								echo '<td class="classes_ids_class_td">
                                    <input type="text" name="fac4wp-options[classes_ids][' . esc_attr( $i ) . '][class]" value="' . esc_attr( $row['class'] ) . '"
                                           id="course_' . esc_attr( $i ) . '"
                                           class="classes_ids_class" ' . esc_attr( $required ) . '>';
								echo '</td>';
								echo '<td>';
								echo '<input type="number"
                                           name="fac4wp-options[classes_ids][' . esc_attr( $i ) . '][value]"
                                           value="' . esc_attr( $row['value'] ) . '"
                                           class="classes_ids_value">
                                </td>
                                <td>
                                    <a href="#" class="removeRow">Remove</a>
                                </td>
                            </tr>';
								$i++;
							}
						} else {
							?>
							<tr class="table_row">
								<td>
									<input type="text"
										   name="<?php echo esc_attr( $options_name ); ?>[classes_ids][0][name]"
										   class="classes_ids_name"></td>
								<td class="classes_ids_class_td">
									<input type="text"
										   name="<?php echo esc_attr( $options_name ); ?>[classes_ids][0][class]"
										   id="class_0"
										   class="classes_ids_class">
								</td>
								<td>
									<input type="number"
										   name="<?php echo esc_attr( $options_name ); ?>[classes_ids][0][value]"
										   value=""
										   class="classes_ids_value">
								</td>
								<td>
									<a href="#" class="removeRow">Remove</a>
								</td>
							</tr>
							<?php
						}
						?>
						</tbody>
					</table>
					<?php
					echo '<button name="" value="" class="addNewRow" data-counter="' . esc_attr( $counter + 1 ) . '">New Row</button>';
					?>
				</td>
			</tr>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Save the classes and IDs setting.
	 */
	public function fac_settings_field_save_classes_ids() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( isset( $_POST['fac4wp-options'] ) && isset( $_POST['fac4wp-options']['classes_ids'] ) ) {

			// Verify the Settings API nonce to prevent CSRF.
			check_admin_referer( 'fac4wp-admin-group-options' );

			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by fac4wp_sanitize_options() below.
			$submitted_data = (array) wp_unslash( $_POST['fac4wp-options'] );
			$submitted_data = $this->fac4wp_sanitize_options( $submitted_data );
			update_option( 'fac4wp-options', $submitted_data );
		}
	}

	/**
	 * Sanitize the submitted options.
	 *
	 * @param array $options The submitted options.
	 *
	 * @return array
	 */
	public function fac4wp_sanitize_options( $options ) {
		$output = fac4wp_reload_options();
		foreach ( $output as $option_name => $option_value ) {
			if ( isset( $options[ $option_name ] ) ) {
				$new_option_value = $options[ $option_name ];
			} else {
				$new_option_value = '';
			}
			// Site ID.
			if ( FAC_OPTION_SITE_ID === $option_name ) {

				if ( empty( $output[ FAC_OPTION_INSTALLED_TC ] ) ) {
					unset( $output[ $option_name ] );
				} else {
					$output[ $option_name ] = $new_option_value;
				}
			} elseif ( 'integrate-' == substr( $option_name, 0, 10 ) ) {
				$output[ $option_name ] = (bool) $new_option_value;

				// Anything else.
			} else {
				switch ( gettype( $option_value ) ) {
					case 'boolean':
						$output[ $option_name ] = (bool) $new_option_value;

						break;

					case 'integer':
						$output[ $option_name ] = (int) $new_option_value;

						break;

					case 'array':
						foreach ( $new_option_value as $v ) {
							if ( is_array( $v ) ) {
								$sv = array();
								foreach ( $v as $_k => $_v ) {
									$sv[ $_k ] = sanitize_text_field( $_v );
								}
								$output[ $option_name ][] = $sv;
							} else {
								$output[ $option_name ][] = sanitize_text_field( $v );
							}
						}

						break;

					default:
						$output[ $option_name ] = sanitize_text_field( $new_option_value );
				}
			}
		}

		return $output;
	}

	/**
	 * JavaScript
	 *
	 * @since    1.0.9
	 */
	public function fac_classes_ids_footer_script() {
		if ( is_fac_fathom_analytic_active() && ! fac_fathom_is_excluded_from_tracking() ) {
			// Admin settings.
			$ad_options  = get_option( 'fac4wp-options', array() );
			$classes_ids = isset( $ad_options['classes_ids'] ) ? $ad_options['classes_ids'] : array();
			if ( is_array( $classes_ids ) && count( $classes_ids ) > 0 ) {
				$track_event = array();
				foreach ( $classes_ids as $row ) {

					$name      = trim( $row['name'] );
					$classes   = trim( $row['class'] );
					$value     = trim( $row['value'] );
					$value     = (int) $value * 100;
					$a_classes = explode( ',', $classes );
					foreach ( $a_classes as $class ) {
						if ( ! empty( $class ) ) {
							$track_event[] = array(
								trim( $class ),
								$name,
								$value,
							);
						}
					}
				}

				if ( count( $track_event ) > 0 ) {
					$js  = 'window.addEventListener("load", (event) => {' . "\n\t";
					foreach ( $track_event as $k => $event ) {
						if ( empty( $event ) ) {
							continue;
						}
						if ( strpos( $event[0], '#' ) === 0 ) {
							$id  = substr( $event[0], 1 );
							$js .= 'const id_' . $k . ' = document.getElementById(' . wp_json_encode( $id ) . ');' . "\n\t";
							$js .= 'if( id_' . $k . ' ) {' . "\n\t\t";
							$js .= 'id_' . $k . '.addEventListener("click", () => {';
							$js .= '
            window.fathom?.trackEvent?.(' . wp_json_encode( $event[1] ) . ', {_value: ' . intval( $event[2] ) . '});';
							$js .= '
	    });' . "\n\t";
							$js .= '}' . "\n\t";
						} else {
							$js .= 'document.querySelectorAll(' . wp_json_encode( $event[0] ) . ').forEach(item => {';
							$js .= '
        item.addEventListener("click", event => {';
							$js .= '
            window.fathom?.trackEvent?.(' . wp_json_encode( $event[1] ) . ', {_value: ' . intval( $event[2] ) . '});';
							$js .= '
	    });';
							$js .= '
	});' . "\n\t";
						}
					}
					$js .= '});';

					wp_print_inline_script_tag(
						$js,
						array(
							'id'                      => 'fac-classes-ids',
							'data-cfasync'            => 'false',
							'data-pagespeed-no-defer' => true,
						)
					);
				}
			}
		}
	}
}
