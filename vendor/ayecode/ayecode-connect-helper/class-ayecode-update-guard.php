<?php
/**
 * Update guard: stops our plugins jumping from version 2 to version 3 without the site owner choosing it.
 *
 * Loaded by ayecode-connect-helper.php, only from the newest copy of the package.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'AyeCode_Update_Guard', false ) ) {

	/**
	 * Class AyeCode_Update_Guard
	 */
	class AyeCode_Update_Guard {

		/**
		 * The major version the guard protects sites from reaching automatically.
		 */
		const TARGET_MAJOR = 3;

		/**
		 * User meta key holding the "notice dismissed" flag.
		 */
		const DISMISS_META = 'ayecode_v3_notice_dismissed';

		/**
		 * The first WP Easy Updates version with the version 3 upgrade screen.
		 */
		const WPEU_SCREEN_VERSION = '2.0.2';

		/**
		 * The single instance.
		 *
		 * @var AyeCode_Update_Guard|null
		 */
		protected static $instance = null;

		/**
		 * The connect helper instance used for its ajax install action.
		 *
		 * @var AyeCode_Connect_Helper|null
		 */
		protected $helper = null;

		/**
		 * Get (and on first call, start) the guard.
		 *
		 * @return AyeCode_Update_Guard
		 */
		public static function instance() {
			if ( null === self::$instance ) {
				self::$instance = new self();
				self::$instance->init();
			}

			return self::$instance;
		}

		/**
		 * Register the hooks. Runs on every request because cron runs auto updates.
		 */
		protected function init() {
			add_filter( 'auto_update_plugin', array( $this, 'filter_auto_update' ), 99, 2 );
			add_action( 'load-plugins.php', array( $this, 'register_update_messages' ) );
			add_action( 'admin_notices', array( $this, 'maybe_show_notice' ) );
			add_action( 'network_admin_notices', array( $this, 'maybe_show_notice' ) );
			add_action( 'wp_ajax_ayecode_v3_notice_dismiss', array( $this, 'ajax_dismiss' ) );
			// admin-ajax.php also fires admin_init, which is how the notice's install button finds its ajax handler.
			add_action( 'admin_init', array( $this, 'maybe_init_connect_helper' ) );
			add_filter( 'plugin_auto_update_setting_html', array( $this, 'auto_update_setting_html' ), 10, 2 );
		}

		/**
		 * The plugin folders the guard protects.
		 *
		 * @return array
		 */
		public function get_plugin_folders() {
			$folders = apply_filters(
				'ayecode_update_guard_plugins',
				array( 'geodirectory', 'userswp', 'invoicing', 'blockstrap-page-builder-blocks' )
			);

			return is_array( $folders ) ? $folders : array();
		}

		/**
		 * Get the installed plugins.
		 *
		 * @return array
		 */
		protected function get_installed() {
			if ( ! function_exists( 'get_plugins' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}

			return get_plugins(); // Cached by WordPress for the request.
		}

		/**
		 * Get the installed core plugins as plugin file => version.
		 *
		 * @return array
		 */
		public function get_installed_cores() {
			$folders = $this->get_plugin_folders();
			$cores   = array();

			foreach ( $this->get_installed() as $file => $data ) {
				if ( in_array( dirname( $file ), $folders, true ) ) {
					$cores[ $file ] = isset( $data['Version'] ) ? $data['Version'] : '';
				}
			}

			return $cores;
		}

		/**
		 * Get the major number of a version string.
		 *
		 * @param string $version Version string.
		 *
		 * @return int
		 */
		protected function major( $version ) {
			return (int) $version;
		}

		/**
		 * Is this an offer of version 3+ for a version 2 (or lower) install?
		 *
		 * @param string $installed Installed version.
		 * @param string $offered   Offered version.
		 *
		 * @return bool
		 */
		public function is_major_jump( $installed, $offered ) {
			return $installed && $offered
			       && $this->major( $installed ) < self::TARGET_MAJOR
			       && $this->major( $offered ) >= self::TARGET_MAJOR;
		}

		/**
		 * Get the offered version for a plugin file from the update transient.
		 *
		 * @param string $file Plugin file.
		 *
		 * @return string
		 */
		protected function get_offered_version( $file ) {
			$transient = get_site_transient( 'update_plugins' );

			if ( is_object( $transient ) && ! empty( $transient->response[ $file ]->new_version ) ) {
				return (string) $transient->response[ $file ]->new_version;
			}

			return '';
		}

		/**
		 * Get installed cores that have a major jump on offer, as plugin file => array( installed, offered ).
		 *
		 * @return array
		 */
		public function get_major_offers() {
			$offers = array();

			// Cheap check first, so an admin page with no offer for our plugins never scans the plugins folder.
			$transient = get_site_transient( 'update_plugins' );
			$folders   = $this->get_plugin_folders();
			$any       = false;
			if ( is_object( $transient ) && ! empty( $transient->response ) && is_array( $transient->response ) ) {
				foreach ( array_keys( $transient->response ) as $file ) {
					if ( in_array( dirname( $file ), $folders, true ) ) {
						$any = true;
						break;
					}
				}
			}
			if ( ! $any ) {
				return $offers;
			}

			foreach ( $this->get_installed_cores() as $file => $installed ) {
				$offered = $this->get_offered_version( $file );
				if ( $this->is_major_jump( $installed, $offered ) ) {
					$offers[ $file ] = array( 'installed' => $installed, 'offered' => $offered );
				}
			}

			return $offers;
		}

		/**
		 * Never auto update one of our plugins from 2.x to 3.x.
		 *
		 * @param bool|null $update Whether to update.
		 * @param object    $item   The update offer.
		 *
		 * @return bool|null
		 */
		public function filter_auto_update( $update, $item ) {
			if ( ! is_object( $item ) || empty( $item->new_version ) ) {
				return $update;
			}

			$file = ! empty( $item->plugin ) ? $item->plugin : '';
			if ( ! $file && ! empty( $item->slug ) ) {
				foreach ( array_keys( $this->get_installed_cores() ) as $core_file ) {
					if ( dirname( $core_file ) === $item->slug ) {
						$file = $core_file;
						break;
					}
				}
			}

			$cores = $this->get_installed_cores();
			if ( $file && isset( $cores[ $file ] ) && $this->is_major_jump( $cores[ $file ], (string) $item->new_version ) ) {
				return false;
			}

			return $update;
		}

		/**
		 * Is a WP Easy Updates with the version 3 upgrade screen active? An older one would leave a dead link, so
		 * those sites get the same notice as a site without it.
		 *
		 * @return bool
		 */
		public function wpeu_active() {
			return defined( 'WP_EASY_UPDATES_ACTIVE' ) && defined( 'WP_EASY_UPDATES_VERSION' )
			       && version_compare( WP_EASY_UPDATES_VERSION, self::WPEU_SCREEN_VERSION, '>=' );
		}

		/**
		 * Is AyeCode Connect active?
		 *
		 * @return bool
		 */
		public function connect_active() {
			return defined( 'AYECODE_CONNECT_VERSION' );
		}

		/**
		 * The URL of the WP Easy Updates upgrade screen.
		 *
		 * @return string
		 */
		public function get_upgrade_url() {
			$path = 'admin.php?page=ayecode-v3-upgrade';
			$url  = is_multisite() ? network_admin_url( $path ) : admin_url( $path );

			return apply_filters( 'ayecode_update_guard_upgrade_url', $url );
		}

		/**
		 * Add the warning under each protected plugin's update message on the Plugins screen.
		 */
		public function register_update_messages() {
			foreach ( array_keys( $this->get_installed_cores() ) as $file ) {
				add_action( "in_plugin_update_message-{$file}", array( $this, 'update_message' ), 10, 2 );
			}
		}

		/**
		 * Output the major update warning.
		 *
		 * @param array  $plugin_data Plugin data.
		 * @param object $response    Update response.
		 */
		public function update_message( $plugin_data, $response = null ) {
			$installed = is_array( $plugin_data ) && ! empty( $plugin_data['Version'] ) ? $plugin_data['Version'] : '';
			$offered   = is_object( $response ) && ! empty( $response->new_version ) ? $response->new_version : '';

			if ( ! $this->is_major_jump( $installed, $offered ) ) {
				return;
			}

			echo '<br><strong>' . esc_html__( 'Major update:', 'ayecode-connect' ) . '</strong> ';
			echo esc_html__( 'version 3 changes the data on your site and cannot be undone. Take a full backup before you update.', 'ayecode-connect' );

			if ( $this->wpeu_active() ) {
				echo ' <a href="' . esc_url( $this->get_upgrade_url() ) . '">' . esc_html__( 'Open the version 3 upgrade screen', 'ayecode-connect' ) . '</a>';
			}
		}

		/**
		 * Our filter_auto_update() also runs for the Plugins screen, where WordPress then replaces the auto-update
		 * toggle with static text while a version 3 offer is pending. Say why, so it does not look broken.
		 *
		 * @param string $html        The column's HTML.
		 * @param string $plugin_file Plugin file.
		 *
		 * @return string
		 */
		public function auto_update_setting_html( $html, $plugin_file ) {
			if ( ! in_array( dirname( $plugin_file ), $this->get_plugin_folders(), true ) ) {
				return $html;
			}

			$offers = $this->get_major_offers();
			if ( ! isset( $offers[ $plugin_file ] ) ) {
				return $html;
			}

			return '<span class="description">' . esc_html__( 'Version 3 is never installed automatically. Your auto-update setting applies again once this site is on version 3.', 'ayecode-connect' ) . '</span>';
		}

		/**
		 * Make sure the connect helper's install ajax action is available for the notice.
		 */
		public function maybe_init_connect_helper() {
			// Only when the notice can show its install button (an offer is pending) or for the install ajax request, so a
			// core that constructs its own helper later still registers the action with its own strings.
			if ( ! current_user_can( 'manage_options' ) || ! class_exists( 'AyeCode_Connect_Helper' ) || $this->wpeu_active() || ( ! wp_doing_ajax() && ! $this->get_major_offers() ) ) {
				return;
			}

			// The constructor only adds the ajax action if it is not already there, and no pages means no install notice.
			if ( ! has_action( 'wp_ajax_ayecode_connect_helper' ) ) {
				$this->helper = new AyeCode_Connect_Helper( array(), array() );
			}
		}

		/**
		 * Show the "Version 3 is available" notice.
		 */
		public function maybe_show_notice() {
			// Dismissed per site and per major version, so a later major offer shows again.
			if ( ! current_user_can( 'update_plugins' ) || (int) get_user_option( self::DISMISS_META ) >= self::TARGET_MAJOR ) {
				return;
			}

			$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
			if ( $screen && ! in_array( $screen->base, array( 'dashboard', 'dashboard-network', 'plugins', 'plugins-network', 'update-core', 'update-core-network' ), true ) ) {
				return;
			}

			$offers = $this->get_major_offers();
			if ( ! $offers ) {
				return;
			}

			$installed = $this->get_installed();
			$wpeu      = $this->wpeu_active();
			?>
			<div class="notice notice-warning is-dismissible ayecode-v3-notice" data-nonce="<?php echo esc_attr( wp_create_nonce( 'ayecode-v3-notice-dismiss' ) ); ?>">
				<h3><?php esc_html_e( 'Version 3 is available', 'ayecode-connect' ); ?></h3>
				<p><?php esc_html_e( 'Version 3 is a major update. It changes the data on your site and cannot be undone, so take a full backup first. Your plugins will not be updated to version 3 automatically.', 'ayecode-connect' ); ?></p>
				<?php if ( $wpeu ) : ?>
					<p><a class="button button-primary" href="<?php echo esc_url( $this->get_upgrade_url() ); ?>"><?php esc_html_e( 'Open the version 3 upgrade screen', 'ayecode-connect' ); ?></a></p>
				<?php else : ?>
					<ul class="ul-disc">
						<?php foreach ( $offers as $file => $offer ) : ?>
							<li><?php echo esc_html( sprintf( '%1$s %2$s &rarr; %3$s', isset( $installed[ $file ]['Name'] ) ? $installed[ $file ]['Name'] : $file, $offer['installed'], $offer['offered'] ) ); ?></li>
						<?php endforeach; ?>
					</ul>
					<p>
						<label>
							<input type="checkbox" class="ayecode-v3-backup">
							<?php esc_html_e( 'I have a backup of this site', 'ayecode-connect' ); ?>
						</label>
					</p>
					<p>
						<button type="button" class="button button-primary ayecode-v3-update" disabled data-url="<?php echo esc_url( $this->get_bulk_update_url( array_keys( $offers ) ) ); ?>"><?php esc_html_e( 'Update all to version 3', 'ayecode-connect' ); ?></button>
					</p>
					<?php // The helper only registers its install action for admins on a live domain (not on localhost). ?>
					<?php if ( ! $this->connect_active() && current_user_can( 'install_plugins' ) && has_action( 'wp_ajax_ayecode_connect_helper' ) ) : ?>
						<p>
							<?php esc_html_e( 'Want to stay on version 2? Install AyeCode Connect to keep getting version 2 security fixes for 12 months.', 'ayecode-connect' ); ?>
							<button type="button" class="button ayecode-v3-connect" data-connecting="<?php esc_attr_e( 'Connecting...', 'ayecode-connect' ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'ayecode-connect-helper' ) ); ?>"><?php esc_html_e( 'Install AyeCode Connect', 'ayecode-connect' ); ?></button>
						</p>
					<?php endif; ?>
				<?php endif; ?>
			</div>
			<?php
			$this->script();
		}

		/**
		 * Build the WordPress bulk update URL for the given plugin files.
		 *
		 * @param array $files Plugin files.
		 *
		 * @return string
		 */
		public function get_bulk_update_url( $files ) {
			// Encoded once, as core's own bulk update links are; update.php urldecodes each file.
			$url = self_admin_url( 'update.php?action=update-selected&plugins=' . rawurlencode( implode( ',', $files ) ) );

			return wp_nonce_url( $url, 'bulk-update-plugins' );
		}

		/**
		 * Output the notice behaviour: dismiss, backup checkbox and the connect install call.
		 */
		protected function script() {
			?>
			<script>
				jQuery(function ($) {
					var $notice = $('.ayecode-v3-notice');
					$notice.on('click', '.notice-dismiss', function () {
						$.post(ajaxurl, {action: 'ayecode_v3_notice_dismiss', security: $notice.data('nonce')});
					});
					$notice.on('change', '.ayecode-v3-backup', function () {
						$notice.find('.ayecode-v3-update').prop('disabled', !this.checked);
					});
					$notice.on('click', '.ayecode-v3-update', function () {
						if ($notice.find('.ayecode-v3-backup').is(':checked')) {
							window.location.href = $(this).data('url');
						}
					});
					$notice.on('click', '.ayecode-v3-connect', function () {
						var $btn = $(this), text = $btn.text();
						var back = window.location.href + (window.location.href.indexOf('?') === -1 ? '?' : '&') + 'ayecode-connected=1';
						$btn.text($btn.data('connecting')).prop('disabled', true);
						$.post(ajaxurl, {action: 'ayecode_connect_helper', security: $btn.data('nonce'), redirect_to: back}, function (data) {
							if (data && data.success && data.data.connect_url) {
								window.location.href = data.data.connect_url;
							} else {
								alert(data && data.data ? data.data : '');
								$btn.text(text).prop('disabled', false);
							}
						});
					});
				});
			</script>
			<?php
		}

		/**
		 * Remember that this user dismissed the notice.
		 */
		public function ajax_dismiss() {
			check_ajax_referer( 'ayecode-v3-notice-dismiss', 'security' );

			if ( ! current_user_can( 'update_plugins' ) ) {
				wp_send_json_error();
			}

			update_user_option( get_current_user_id(), self::DISMISS_META, self::TARGET_MAJOR );
			wp_send_json_success();
		}
	}
}
