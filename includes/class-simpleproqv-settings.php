<?php
/**
 * Admin settings page using the WordPress Settings API.
 *
 * @package SIMPLEPROQV_Quick_View
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the WooCommerce submenu page, tabs, Settings API sections/fields,
 * typed sanitization, and extensibility hooks for Pro add-ons.
 *
 * @since 1.0.0
 */
class SIMPLEPROQV_Settings {

	/**
	 * WordPress option name for Free settings.
	 *
	 * @var string
	 */
	const OPTION_NAME = 'simpleproqv_settings';

	/**
	 * Admin page slug under WooCommerce menu.
	 *
	 * @var string
	 */
	const PAGE_SLUG = 'simpleproqv-settings';

	/**
	 * Settings group name.
	 *
	 * @var string
	 */
	const SETTINGS_GROUP = 'simpleproqv_settings_group';

	/**
	 * WPML/Polylang helper.
	 *
	 * @var SIMPLEPROQV_WPML
	 */
	private $wpml;

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 * @param SIMPLEPROQV_WPML $wpml WPML helper instance.
	 */
	public function __construct( SIMPLEPROQV_WPML $wpml ) {
		$this->wpml = $wpml;
	}

	/**
	 * Register admin hooks.
	 *
	 * @since 1.0.0
	 */
	public function init() {
		add_action( 'admin_menu', array( $this, 'register_admin_menu' ), 60 );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'admin_notices', array( $this, 'render_onboarding_notice' ) );
		add_action( 'admin_post_simpleproqv_dismiss_onboarding', array( $this, 'handle_dismiss_onboarding' ) );
	}

	/**
	 * Default option values.
	 *
	 * @since 1.0.0
	 * @return array<string, mixed>
	 */
	public static function get_defaults() {
		return array(
			'trigger_type'       => 'button',
			'button_style'       => 'solid',
			'button_position'    => 'after_add_to_cart',
			'button_text'        => __( 'Quick View', 'simplepro-quick-view-modal-for-woocommerce' ),
			'allowed_categories' => array(),
			'enable_mobile'      => 1,
			'description_source' => 'short',
			'image_size'         => 'woocommerce_single',
			'popup_effect'       => 'zoom-in',
			'enable_navigation'  => 1,
			'modal_bg_color'     => '#ffffff',
			'overlay_color'      => '#0f172a',
			'overlay_opacity'    => 60,
			'close_icon_color'   => '#1f2937',
			'button_bg_color'    => '#111827',
			'button_text_color'  => '#ffffff',
		);
	}

	/**
	 * Available theme button style presets.
	 *
	 * @since 1.2.0
	 * @return array<string, string>
	 */
	public static function get_button_styles() {
		return array(
			'solid'   => __( 'Solid (custom colors)', 'simplepro-quick-view-modal-for-woocommerce' ),
			'outline' => __( 'Outline', 'simplepro-quick-view-modal-for-woocommerce' ),
			'inherit' => __( 'Inherit Active Theme Button', 'simplepro-quick-view-modal-for-woocommerce' ),
		);
	}

	/**
	 * Allowed description display modes inside the modal.
	 *
	 * @since 1.0.0
	 * @return array<string, string>
	 */
	public static function get_description_sources() {
		return array(
			'short' => __( 'Short description (excerpt)', 'simplepro-quick-view-modal-for-woocommerce' ),
			'full'  => __( 'Full product description', 'simplepro-quick-view-modal-for-woocommerce' ),
			'none'  => __( 'Hide description', 'simplepro-quick-view-modal-for-woocommerce' ),
		);
	}

	/**
	 * Allowed image sizes for the Quick View product image.
	 *
	 * @since 1.0.0
	 * @return array<string, string>
	 */
	public static function get_image_sizes() {
		return array(
			'woocommerce_single' => __( 'WooCommerce Single', 'simplepro-quick-view-modal-for-woocommerce' ),
			'large'              => __( 'Large', 'simplepro-quick-view-modal-for-woocommerce' ),
			'medium_large'       => __( 'Medium Large', 'simplepro-quick-view-modal-for-woocommerce' ),
			'full'               => __( 'Full Original Size', 'simplepro-quick-view-modal-for-woocommerce' ),
		);
	}

	/**
	 * Available trigger types.
	 *
	 * @since 1.0.0
	 * @return array<string, string>
	 */
	public static function get_trigger_types() {
		return array(
			'button' => __( 'Button', 'simplepro-quick-view-modal-for-woocommerce' ),
			'link'   => __( 'Text Link', 'simplepro-quick-view-modal-for-woocommerce' ),
			'popup'  => __( 'Popup Icon Trigger', 'simplepro-quick-view-modal-for-woocommerce' ),
		);
	}

	/**
	 * Available button/link positions on product archives.
	 *
	 * @since 1.0.0
	 * @return array<string, string>
	 */
	public static function get_positions() {
		return array(
			'before_add_to_cart' => __( 'Before Add to Cart', 'simplepro-quick-view-modal-for-woocommerce' ),
			'after_add_to_cart'  => __( 'After Add to Cart', 'simplepro-quick-view-modal-for-woocommerce' ),
			'on_image'           => __( 'Overlay on Product Image', 'simplepro-quick-view-modal-for-woocommerce' ),
		);
	}

	/**
	 * Available CSS3 popup transition effects (8 transitions).
	 *
	 * @since 1.0.0
	 * @return array<string, string>
	 */
	public static function get_effects() {
		return array(
			'fade'        => __( 'Fade', 'simplepro-quick-view-modal-for-woocommerce' ),
			'zoom-in'     => __( 'Zoom In', 'simplepro-quick-view-modal-for-woocommerce' ),
			'zoom-out'    => __( 'Zoom Out', 'simplepro-quick-view-modal-for-woocommerce' ),
			'slide-up'    => __( 'Slide Up', 'simplepro-quick-view-modal-for-woocommerce' ),
			'slide-down'  => __( 'Slide Down', 'simplepro-quick-view-modal-for-woocommerce' ),
			'slide-left'  => __( 'Slide Left', 'simplepro-quick-view-modal-for-woocommerce' ),
			'slide-right' => __( 'Slide Right', 'simplepro-quick-view-modal-for-woocommerce' ),
			'flip'        => __( 'Flip 3D', 'simplepro-quick-view-modal-for-woocommerce' ),
		);
	}

	/**
	 * Retrieve merged settings array.
	 *
	 * @since 1.0.0
	 * @return array<string, mixed>
	 */
	public function get_all() {
		$saved = get_option( self::OPTION_NAME, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		return wp_parse_args( $saved, self::get_defaults() );
	}

	/**
	 * Retrieve a single setting value.
	 *
	 * @since 1.0.0
	 * @param string $key     Option key.
	 * @param mixed  $default Fallback value.
	 * @return mixed
	 */
	public function get( $key, $default = null ) {
		$all = $this->get_all();
		return array_key_exists( $key, $all ) ? $all[ $key ] : $default;
	}

	/**
	 * Retrieve the translated Quick View button text.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	public function get_button_text() {
		$text = (string) $this->get( 'button_text', __( 'Quick View', 'simplepro-quick-view-modal-for-woocommerce' ) );
		if ( '' === trim( $text ) ) {
			$text = __( 'Quick View', 'simplepro-quick-view-modal-for-woocommerce' );
		}

		return $this->wpml->translate_string( 'button_text', $text );
	}

	/**
	 * Register the submenu page under WooCommerce.
	 *
	 * @since 1.0.0
	 */
	public function register_admin_menu() {
		add_submenu_page(
			'woocommerce',
			__( 'SimplePro Quick View', 'simplepro-quick-view-modal-for-woocommerce' ),
			__( 'Quick View', 'simplepro-quick-view-modal-for-woocommerce' ),
			'manage_woocommerce',
			self::PAGE_SLUG,
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Enqueue admin CSS/JS only on the SimplePro Quick View settings screen.
	 *
	 * @since 1.0.0
	 * @param string $hook_suffix Current admin screen hook suffix.
	 */
	public function enqueue_admin_assets( $hook_suffix ) {
		if ( 'woocommerce_page_' . self::PAGE_SLUG !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style( 'wp-color-picker' );

		wp_enqueue_style(
			'simpleproqv-admin',
			SIMPLEPROQV_PLUGIN_URL . 'assets/css/simpleproqv-admin.css',
			array( 'wp-color-picker' ),
			SIMPLEPROQV_VERSION
		);

		wp_enqueue_script(
			'simpleproqv-admin',
			SIMPLEPROQV_PLUGIN_URL . 'assets/js/simpleproqv-admin.js',
			array( 'jquery', 'wp-color-picker' ),
			SIMPLEPROQV_VERSION,
			true
		);
	}

	/**
	 * Register Settings API option, sections, and fields.
	 *
	 * @since 1.0.0
	 */
	public function register_settings() {
		register_setting(
			self::SETTINGS_GROUP,
			self::OPTION_NAME,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => self::get_defaults(),
			)
		);

		add_settings_section(
			'simpleproqv_section_trigger',
			__( 'Trigger & Placement', 'simplepro-quick-view-modal-for-woocommerce' ),
			array( $this, 'render_trigger_section_intro' ),
			self::PAGE_SLUG . '_general'
		);

		add_settings_field(
			'simpleproqv_trigger_type',
			__( 'Trigger Type', 'simplepro-quick-view-modal-for-woocommerce' ),
			array( $this, 'render_trigger_type_field' ),
			self::PAGE_SLUG . '_general',
			'simpleproqv_section_trigger'
		);

		add_settings_field(
			'simpleproqv_button_style',
			__( 'Button Style Preset', 'simplepro-quick-view-modal-for-woocommerce' ),
			array( $this, 'render_button_style_field' ),
			self::PAGE_SLUG . '_general',
			'simpleproqv_section_trigger'
		);

		add_settings_field(
			'simpleproqv_button_position',
			__( 'Shop Loop Position', 'simplepro-quick-view-modal-for-woocommerce' ),
			array( $this, 'render_position_field' ),
			self::PAGE_SLUG . '_general',
			'simpleproqv_section_trigger'
		);

		add_settings_field(
			'simpleproqv_button_text',
			__( 'Button / Link Text', 'simplepro-quick-view-modal-for-woocommerce' ),
			array( $this, 'render_button_text_field' ),
			self::PAGE_SLUG . '_general',
			'simpleproqv_section_trigger'
		);

		add_settings_field(
			'simpleproqv_allowed_categories',
			__( 'Category Visibility', 'simplepro-quick-view-modal-for-woocommerce' ),
			array( $this, 'render_categories_field' ),
			self::PAGE_SLUG . '_general',
			'simpleproqv_section_trigger'
		);

		add_settings_section(
			'simpleproqv_section_popup',
			__( 'Popup & Transitions', 'simplepro-quick-view-modal-for-woocommerce' ),
			array( $this, 'render_popup_section_intro' ),
			self::PAGE_SLUG . '_general'
		);

		add_settings_field(
			'simpleproqv_popup_effect',
			__( 'Popup Effect', 'simplepro-quick-view-modal-for-woocommerce' ),
			array( $this, 'render_effect_field' ),
			self::PAGE_SLUG . '_general',
			'simpleproqv_section_popup'
		);

		add_settings_field(
			'simpleproqv_enable_navigation',
			__( 'Next / Previous Navigation', 'simplepro-quick-view-modal-for-woocommerce' ),
			array( $this, 'render_navigation_field' ),
			self::PAGE_SLUG . '_general',
			'simpleproqv_section_popup'
		);

		add_settings_field(
			'simpleproqv_enable_mobile',
			__( 'Enable on Mobile Devices', 'simplepro-quick-view-modal-for-woocommerce' ),
			array( $this, 'render_mobile_field' ),
			self::PAGE_SLUG . '_general',
			'simpleproqv_section_popup'
		);

		add_settings_field(
			'simpleproqv_description_source',
			__( 'Product Description', 'simplepro-quick-view-modal-for-woocommerce' ),
			array( $this, 'render_description_source_field' ),
			self::PAGE_SLUG . '_general',
			'simpleproqv_section_popup'
		);

		add_settings_field(
			'simpleproqv_image_size',
			__( 'Product Image Size', 'simplepro-quick-view-modal-for-woocommerce' ),
			array( $this, 'render_image_size_field' ),
			self::PAGE_SLUG . '_general',
			'simpleproqv_section_popup'
		);

		add_settings_section(
			'simpleproqv_section_colors',
			__( 'Appearance & Colors', 'simplepro-quick-view-modal-for-woocommerce' ),
			array( $this, 'render_colors_section_intro' ),
			self::PAGE_SLUG . '_general'
		);

		add_settings_field(
			'simpleproqv_modal_bg_color',
			__( 'Quick View Background Color', 'simplepro-quick-view-modal-for-woocommerce' ),
			array( $this, 'render_color_field' ),
			self::PAGE_SLUG . '_general',
			'simpleproqv_section_colors',
			array( 'key' => 'modal_bg_color' )
		);

		add_settings_field(
			'simpleproqv_overlay_color',
			__( 'Overlay Background Color & Opacity', 'simplepro-quick-view-modal-for-woocommerce' ),
			array( $this, 'render_overlay_field' ),
			self::PAGE_SLUG . '_general',
			'simpleproqv_section_colors'
		);

		add_settings_field(
			'simpleproqv_close_icon_color',
			__( 'Close Icon Color', 'simplepro-quick-view-modal-for-woocommerce' ),
			array( $this, 'render_color_field' ),
			self::PAGE_SLUG . '_general',
			'simpleproqv_section_colors',
			array( 'key' => 'close_icon_color' )
		);

		add_settings_field(
			'simpleproqv_button_colors',
			__( 'Quick View Button Colors', 'simplepro-quick-view-modal-for-woocommerce' ),
			array( $this, 'render_button_colors_field' ),
			self::PAGE_SLUG . '_general',
			'simpleproqv_section_colors'
		);
	}

	/**
	 * Sanitize and validate submitted settings against explicit allowlists.
	 *
	 * @since 1.0.0
	 * @param mixed $raw Raw submitted input.
	 * @return array<string, mixed>
	 */
	public function sanitize_settings( $raw ) {
		$defaults = self::get_defaults();
		$input    = is_array( $raw ) ? $raw : array();
		$output   = array();

		$trigger_types = self::get_trigger_types();
		$trigger_type  = isset( $input['trigger_type'] ) ? sanitize_key( wp_unslash( $input['trigger_type'] ) ) : $defaults['trigger_type'];
		$output['trigger_type'] = array_key_exists( $trigger_type, $trigger_types ) ? $trigger_type : $defaults['trigger_type'];

		$button_styles = self::get_button_styles();
		$button_style  = isset( $input['button_style'] ) ? sanitize_key( wp_unslash( $input['button_style'] ) ) : $defaults['button_style'];
		$output['button_style'] = array_key_exists( $button_style, $button_styles ) ? $button_style : $defaults['button_style'];

		$positions = self::get_positions();
		$position  = isset( $input['button_position'] ) ? sanitize_key( wp_unslash( $input['button_position'] ) ) : $defaults['button_position'];
		$output['button_position'] = array_key_exists( $position, $positions ) ? $position : $defaults['button_position'];

		$button_text = isset( $input['button_text'] ) ? sanitize_text_field( wp_unslash( $input['button_text'] ) ) : $defaults['button_text'];
		$output['button_text'] = '' !== $button_text ? $button_text : $defaults['button_text'];

		$categories = array();
		if ( isset( $input['allowed_categories'] ) && is_array( $input['allowed_categories'] ) ) {
			foreach ( $input['allowed_categories'] as $term_id ) {
				$id = absint( $term_id );
				if ( $id > 0 && term_exists( $id, 'product_cat' ) ) {
					$categories[] = $id;
				}
			}
		}
		$output['allowed_categories'] = array_values( array_unique( $categories ) );

		$effects = self::get_effects();
		$effect  = isset( $input['popup_effect'] ) ? sanitize_key( wp_unslash( $input['popup_effect'] ) ) : $defaults['popup_effect'];
		$output['popup_effect'] = array_key_exists( $effect, $effects ) ? $effect : $defaults['popup_effect'];

		$output['enable_navigation'] = ! empty( $input['enable_navigation'] ) ? 1 : 0;
		$output['enable_mobile']     = ! empty( $input['enable_mobile'] ) ? 1 : 0;

		$desc_sources = self::get_description_sources();
		$desc_source  = isset( $input['description_source'] ) ? sanitize_key( wp_unslash( $input['description_source'] ) ) : $defaults['description_source'];
		$output['description_source'] = array_key_exists( $desc_source, $desc_sources ) ? $desc_source : $defaults['description_source'];

		$image_sizes = self::get_image_sizes();
		$image_size  = isset( $input['image_size'] ) ? sanitize_key( wp_unslash( $input['image_size'] ) ) : $defaults['image_size'];
		$output['image_size'] = array_key_exists( $image_size, $image_sizes ) ? $image_size : $defaults['image_size'];

		$color_keys = array( 'modal_bg_color', 'overlay_color', 'close_icon_color', 'button_bg_color', 'button_text_color' );
		foreach ( $color_keys as $color_key ) {
			$raw_color = isset( $input[ $color_key ] ) ? sanitize_hex_color( wp_unslash( $input[ $color_key ] ) ) : '';
			$output[ $color_key ] = $raw_color ? $raw_color : $defaults[ $color_key ];
		}

		$opacity = isset( $input['overlay_opacity'] ) ? absint( $input['overlay_opacity'] ) : (int) $defaults['overlay_opacity'];
		$output['overlay_opacity'] = min( 100, max( 0, $opacity ) );

		return $output;
	}

	/**
	 * Return registered settings tabs.
	 *
	 * @since 1.0.0
	 * @return array<string, string>
	 */
	public function get_tabs() {
		$tabs = array(
			'general'   => __( 'General', 'simplepro-quick-view-modal-for-woocommerce' ),
			'shortcode' => __( 'Shortcode & Hooks', 'simplepro-quick-view-modal-for-woocommerce' ),
		);

		/**
		 * Filter the tabs rendered on the SimplePro Quick View settings page.
		 *
		 * @since 1.0.0
		 * @param array<string, string> $tabs Associative array of tab slug => label.
		 */
		$tabs = (array) apply_filters( 'simpleproqv_settings_tabs', $tabs );

		if ( ! defined( 'SIMPLEPROQV_PRO_VERSION' ) ) {
			$tabs['pro'] = __( 'Upgrade to Pro', 'simplepro-quick-view-modal-for-woocommerce' );
		}

		return $tabs;
	}

	/**
	 * Resolve the currently active tab slug safely.
	 *
	 * @since 1.0.0
	 * @param array<string, string> $tabs Registered tabs.
	 * @return string
	 */
	private function get_active_tab( array $tabs ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab navigation parameter.
		$raw_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general';
		return array_key_exists( $raw_tab, $tabs ) ? $raw_tab : 'general';
	}

	/**
	 * Render the admin settings page.
	 *
	 * @since 1.0.0
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'simplepro-quick-view-modal-for-woocommerce' ) );
		}

		$tabs       = $this->get_tabs();
		$active_tab = $this->get_active_tab( $tabs );
		?>
		<div class="wrap simpleproqv-admin-wrap">
			<h1><?php esc_html_e( 'SimplePro Quick View Modal for WooCommerce', 'simplepro-quick-view-modal-for-woocommerce' ); ?></h1>

			<?php settings_errors(); ?>

			<nav class="nav-tab-wrapper simpleproqv-nav-tabs" aria-label="<?php esc_attr_e( 'Quick View settings sections', 'simplepro-quick-view-modal-for-woocommerce' ); ?>">
				<?php foreach ( $tabs as $slug => $label ) : ?>
					<?php
					$url = add_query_arg(
						array(
							'page' => self::PAGE_SLUG,
							'tab'  => $slug,
						),
						admin_url( 'admin.php' )
					);
					$classes = 'nav-tab' . ( $slug === $active_tab ? ' nav-tab-active' : '' );
					?>
					<a href="<?php echo esc_url( $url ); ?>" class="<?php echo esc_attr( $classes ); ?>">
						<?php echo esc_html( $label ); ?>
					</a>
				<?php endforeach; ?>
			</nav>

			<div class="simpleproqv-tab-content">
				<?php
				if ( 'general' === $active_tab ) {
					$this->render_general_tab();
				} elseif ( 'shortcode' === $active_tab ) {
					$this->render_shortcode_tab();
				} elseif ( 'pro' === $active_tab && ! defined( 'SIMPLEPROQV_PRO_VERSION' ) ) {
					$this->render_pro_upsell_tab();
				} else {
					/**
					 * Render content for custom settings tabs added by Pro or extensions.
					 *
					 * @since 1.0.0
					 * @param string       $active_tab Current tab slug.
					 * @param SIMPLEPROQV_Settings $settings   Free settings instance.
					 */
					do_action( 'simpleproqv_settings_tab_content_' . $active_tab, $this );
				}
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render the General settings form tab.
	 *
	 * @since 1.0.0
	 */
	private function render_general_tab() {
		?>
		<div class="simpleproqv-settings-layout">
			<form method="post" action="options.php" class="simpleproqv-settings-form">
				<?php
				settings_fields( self::SETTINGS_GROUP );
				do_settings_sections( self::PAGE_SLUG . '_general' );
				submit_button( __( 'Save Settings', 'simplepro-quick-view-modal-for-woocommerce' ) );
				?>
			</form>

			<aside class="simpleproqv-live-preview-card" aria-label="<?php esc_attr_e( 'Live Quick View preview', 'simplepro-quick-view-modal-for-woocommerce' ); ?>">
				<h2 class="simpleproqv-live-preview-card__title"><?php esc_html_e( 'Live Preview', 'simplepro-quick-view-modal-for-woocommerce' ); ?></h2>
				<div class="simpleproqv-preview-stage" id="simpleproqv-preview-stage">
					<div class="simpleproqv-preview-product-box">
						<div class="simpleproqv-preview-img" aria-hidden="true"></div>
						<div class="simpleproqv-preview-lines" aria-hidden="true"><span></span><span></span></div>
						<button type="button" class="simpleproqv-preview-trigger" id="simpleproqv-preview-trigger">
							<span class="simpleproqv-preview-trigger__label" id="simpleproqv-preview-label"><?php echo esc_html( (string) $this->get( 'button_text', __( 'Quick View', 'simplepro-quick-view-modal-for-woocommerce' ) ) ); ?></span>
						</button>
					</div>
					<div class="simpleproqv-preview-overlay" id="simpleproqv-preview-overlay">
						<div class="simpleproqv-preview-modal" id="simpleproqv-preview-modal">
							<span class="simpleproqv-preview-close" id="simpleproqv-preview-close" aria-hidden="true">&times;</span>
							<div class="simpleproqv-preview-modal__img" aria-hidden="true"></div>
							<div class="simpleproqv-preview-modal__text" aria-hidden="true">
								<strong><?php esc_html_e( 'Sample Product', 'simplepro-quick-view-modal-for-woocommerce' ); ?></strong>
								<span class="simpleproqv-preview-price">$49.00</span>
							</div>
						</div>
					</div>
				</div>
				<button type="button" class="button simpleproqv-replay-btn" id="simpleproqv-replay-effect">
					<?php esc_html_e( 'Replay Transition Effect', 'simplepro-quick-view-modal-for-woocommerce' ); ?>
				</button>
			</aside>
		</div>

		<?php if ( ! defined( 'SIMPLEPROQV_PRO_VERSION' ) ) : ?>
			<div class="simpleproqv-inline-upsell">
				<p>
					<strong><?php esc_html_e( 'Need more control over the Quick View popup?', 'simplepro-quick-view-modal-for-woocommerce' ); ?></strong>
					<?php esc_html_e( 'SimplePro Quick View Pro adds customizable summary field ordering, image zoom & lightbox gallery, related products, AJAX add-to-cart, and a custom View Product Details button.', 'simplepro-quick-view-modal-for-woocommerce' ); ?>
					<a href="<?php echo esc_url( add_query_arg( array( 'page' => self::PAGE_SLUG, 'tab' => 'pro' ), admin_url( 'admin.php' ) ) ); ?>">
						<?php esc_html_e( 'Compare Free vs. Pro', 'simplepro-quick-view-modal-for-woocommerce' ); ?>
					</a>
				</p>
			</div>
		<?php endif; ?>
		<?php
	}

	/**
	 * Render the Shortcode & Developer Hooks documentation tab.
	 *
	 * @since 1.0.0
	 */
	private function render_shortcode_tab() {
		?>
		<div class="simpleproqv-card">
			<h2><?php esc_html_e( 'Shortcode Usage', 'simplepro-quick-view-modal-for-woocommerce' ); ?></h2>
			<p><?php esc_html_e( 'Place a Quick View trigger anywhere inside posts, pages, builders, or product loops:', 'simplepro-quick-view-modal-for-woocommerce' ); ?></p>
			<table class="widefat striped simpleproqv-doc-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Shortcode', 'simplepro-quick-view-modal-for-woocommerce' ); ?></th>
						<th><?php esc_html_e( 'Description', 'simplepro-quick-view-modal-for-woocommerce' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td><code>[simpleproqv_button id="123"]</code></td>
						<td><?php esc_html_e( 'Renders the Quick View trigger for product ID 123 using your configured trigger type and text.', 'simplepro-quick-view-modal-for-woocommerce' ); ?></td>
					</tr>
					<tr>
						<td><code>[simpleproqv_button id="123" text="Preview Item" type="link"]</code></td>
						<td><?php esc_html_e( 'Overrides button text and trigger type (button, link, or popup) for that instance.', 'simplepro-quick-view-modal-for-woocommerce' ); ?></td>
					</tr>
					<tr>
						<td><code>[simpleproqv_button]</code></td>
						<td><?php esc_html_e( 'Automatically uses the current global product ID when placed inside a WooCommerce loop or single product template.', 'simplepro-quick-view-modal-for-woocommerce' ); ?></td>
					</tr>
				</tbody>
			</table>

			<h2><?php esc_html_e( 'Key Template Hooks & Filters', 'simplepro-quick-view-modal-for-woocommerce' ); ?></h2>
			<ul class="simpleproqv-hook-list">
				<li><code>simpleproqv_summary_fields</code> — <?php esc_html_e( 'Filter the ordered list of summary fields displayed inside the modal.', 'simplepro-quick-view-modal-for-woocommerce' ); ?></li>
				<li><code>simpleproqv_before_product_image</code> / <code>simpleproqv_after_product_image</code> — <?php esc_html_e( 'Actions around the product image column.', 'simplepro-quick-view-modal-for-woocommerce' ); ?></li>
				<li><code>simpleproqv_render_add_to_cart</code> — <?php esc_html_e( 'Action responsible for rendering the Add to Cart area inside the modal.', 'simplepro-quick-view-modal-for-woocommerce' ); ?></li>
				<li><code>simpleproqv_after_summary</code> / <code>simpleproqv_after_product_content</code> — <?php esc_html_e( 'Actions after the summary column and after the full product grid.', 'simplepro-quick-view-modal-for-woocommerce' ); ?></li>
			</ul>
		</div>
		<?php
	}

	/**
	 * Render a clean, WordPress.org-compliant Pro comparison tab.
	 *
	 * @since 1.0.0
	 */
	private function render_pro_upsell_tab() {
		$pro_url = apply_filters( 'simpleproqv_pro_upgrade_url', 'https://simpleproplugins.com/product/simplepro-quick-view-modal-pro/' );
		?>
		<div class="simpleproqv-card simpleproqv-pro-card">
			<h2><?php esc_html_e( 'SimplePro Quick View Pro', 'simplepro-quick-view-modal-for-woocommerce' ); ?></h2>
			<p><?php esc_html_e( 'Unlock advanced customization and conversion features while keeping the lightweight core you already rely on.', 'simplepro-quick-view-modal-for-woocommerce' ); ?></p>

			<ul class="simpleproqv-feature-list">
				<li><?php esc_html_e( 'Drag/reorder & toggle summary fields (Title, Rating, Price, Excerpt, Add to Cart, Meta).', 'simplepro-quick-view-modal-for-woocommerce' ); ?></li>
				<li><?php esc_html_e( 'Interactive hover zoom and accessible fullscreen lightbox gallery.', 'simplepro-quick-view-modal-for-woocommerce' ); ?></li>
				<li><?php esc_html_e( 'Built-in Related Products section with configurable item count.', 'simplepro-quick-view-modal-for-woocommerce' ); ?></li>
				<li><?php esc_html_e( 'AJAX Add to Cart (including full variable product variation support inside the modal).', 'simplepro-quick-view-modal-for-woocommerce' ); ?></li>
				<li><?php esc_html_e( 'Customizable "View Product Details" button (visibility, label, link target).', 'simplepro-quick-view-modal-for-woocommerce' ); ?></li>
				<li><?php esc_html_e( 'Automatic updates and priority support with license key management.', 'simplepro-quick-view-modal-for-woocommerce' ); ?></li>
			</ul>

			<p>
				<a href="<?php echo esc_url( $pro_url ); ?>" class="button button-primary button-hero" target="_blank" rel="noopener noreferrer">
					<?php esc_html_e( 'Explore SimplePro Quick View Pro', 'simplepro-quick-view-modal-for-woocommerce' ); ?>
				</a>
			</p>
		</div>
		<?php
	}

	/**
	 * Intro callback for the trigger section.
	 */
	public function render_trigger_section_intro() {
		echo '<p>' . esc_html__( 'Choose how and where the Quick View trigger appears on your WooCommerce shop and archive pages.', 'simplepro-quick-view-modal-for-woocommerce' ) . '</p>';
	}

	/**
	 * Intro callback for the popup section.
	 */
	public function render_popup_section_intro() {
		echo '<p>' . esc_html__( 'Select the modal animation transition and product navigation behavior.', 'simplepro-quick-view-modal-for-woocommerce' ) . '</p>';
	}

	/**
	 * Render trigger type select field.
	 */
	public function render_trigger_type_field() {
		$current = (string) $this->get( 'trigger_type', 'button' );
		?>
		<fieldset class="simpleproqv-radio-group">
			<?php foreach ( self::get_trigger_types() as $value => $label ) : ?>
				<label class="simpleproqv-radio-option">
					<input
						type="radio"
						name="<?php echo esc_attr( self::OPTION_NAME ); ?>[trigger_type]"
						value="<?php echo esc_attr( $value ); ?>"
						<?php checked( $current, $value ); ?>
					/>
					<span><?php echo esc_html( $label ); ?></span>
				</label>
			<?php endforeach; ?>
		</fieldset>
		<p class="description"><?php esc_html_e( 'Popup Icon Trigger renders a compact accessible icon button ideal for product image overlays.', 'simplepro-quick-view-modal-for-woocommerce' ); ?></p>
		<?php
	}

	/**
	 * Render button style preset radio/select field.
	 */
	public function render_button_style_field() {
		$current = (string) $this->get( 'button_style', 'solid' );
		?>
		<select id="simpleproqv_button_style" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[button_style]">
			<?php foreach ( self::get_button_styles() as $value => $label ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current, $value ); ?>>
					<?php echo esc_html( $label ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<p class="description"><?php esc_html_e( 'Choose "Inherit Active Theme Button" to blend automatically with Astra, Storefront, Kadence, or Blocksy.', 'simplepro-quick-view-modal-for-woocommerce' ); ?></p>
		<?php
	}

	/**
	 * Display a one-time, dismissible onboarding notice after activation.
	 */
	public function render_onboarding_notice() {
		if ( ! current_user_can( 'manage_woocommerce' ) || get_option( 'simpleproqv_onboarding_dismissed' ) ) {
			return;
		}
		if ( ! get_transient( 'simpleproqv_show_onboarding' ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( $screen && 'woocommerce_page_' . self::PAGE_SLUG === $screen->id ) {
			delete_transient( 'simpleproqv_show_onboarding' );
			update_option( 'simpleproqv_onboarding_dismissed', 1, false );
			return;
		}

		$settings_url = admin_url( 'admin.php?page=' . self::PAGE_SLUG );
		$dismiss_url  = wp_nonce_url(
			admin_url( 'admin-post.php?action=simpleproqv_dismiss_onboarding' ),
			'simpleproqv_dismiss_onboarding_action'
		);
		?>
		<div class="notice notice-info simpleproqv-onboarding-notice">
			<p>
				<strong><?php esc_html_e( 'Welcome to SimplePro Quick View Modal for WooCommerce!', 'simplepro-quick-view-modal-for-woocommerce' ); ?></strong>
				<?php esc_html_e( 'Pick your trigger type, colors, and popup transition to launch Quick View on your shop in under a minute.', 'simplepro-quick-view-modal-for-woocommerce' ); ?>
			</p>
			<p>
				<a href="<?php echo esc_url( $settings_url ); ?>" class="button button-primary"><?php esc_html_e( 'Configure Quick View', 'simplepro-quick-view-modal-for-woocommerce' ); ?></a>
				<a href="<?php echo esc_url( $dismiss_url ); ?>" class="button button-secondary"><?php esc_html_e( 'Dismiss', 'simplepro-quick-view-modal-for-woocommerce' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * Handle dismissing the one-time onboarding notice securely.
	 */
	public function handle_dismiss_onboarding() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'simplepro-quick-view-modal-for-woocommerce' ) );
		}
		check_admin_referer( 'simpleproqv_dismiss_onboarding_action' );
		delete_transient( 'simpleproqv_show_onboarding' );
		update_option( 'simpleproqv_onboarding_dismissed', 1, false );
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
		exit;
	}

	/**
	 * Render shop loop position select field.
	 */
	public function render_position_field() {
		$current = (string) $this->get( 'button_position', 'after_add_to_cart' );
		?>
		<select id="simpleproqv_button_position" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[button_position]">
			<?php foreach ( self::get_positions() as $value => $label ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current, $value ); ?>>
					<?php echo esc_html( $label ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<p class="description">
			<?php esc_html_e( 'You can also place triggers manually anywhere using the [simpleproqv_button id=""] shortcode.', 'simplepro-quick-view-modal-for-woocommerce' ); ?>
		</p>
		<?php
	}

	/**
	 * Render editable button text field.
	 */
	public function render_button_text_field() {
		$current = (string) $this->get( 'button_text', __( 'Quick View', 'simplepro-quick-view-modal-for-woocommerce' ) );
		?>
		<input
			type="text"
			id="simpleproqv_button_text"
			name="<?php echo esc_attr( self::OPTION_NAME ); ?>[button_text]"
			value="<?php echo esc_attr( $current ); ?>"
			class="regular-text"
		/>
		<p class="description">
			<?php esc_html_e( 'Translatable via WPML String Translation and Polylang Strings Translations.', 'simplepro-quick-view-modal-for-woocommerce' ); ?>
		</p>
		<?php
	}

	/**
	 * Render product category visibility checklist.
	 */
	public function render_categories_field() {
		$selected = $this->get( 'allowed_categories', array() );
		$selected = is_array( $selected ) ? array_map( 'absint', $selected ) : array();

		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'orderby'    => 'name',
				'order'      => 'ASC',
			)
		);

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			echo '<p class="description">' . esc_html__( 'No product categories found yet. Leave empty to display Quick View for all products.', 'simplepro-quick-view-modal-for-woocommerce' ) . '</p>';
			return;
		}
		?>
		<div class="simpleproqv-category-list" role="group" aria-label="<?php esc_attr_e( 'Product categories', 'simplepro-quick-view-modal-for-woocommerce' ); ?>">
			<?php foreach ( $terms as $term ) : ?>
				<label class="simpleproqv-category-item">
					<input
						type="checkbox"
						name="<?php echo esc_attr( self::OPTION_NAME ); ?>[allowed_categories][]"
						value="<?php echo esc_attr( (string) $term->term_id ); ?>"
						<?php checked( in_array( (int) $term->term_id, $selected, true ) ); ?>
					/>
					<span><?php echo esc_html( $term->name ); ?></span>
					<span class="simpleproqv-term-count">(<?php echo esc_html( (string) $term->count ); ?>)</span>
				</label>
			<?php endforeach; ?>
		</div>
		<p class="description">
			<?php esc_html_e( 'Select one or more categories to restrict Quick View visibility. Leave all unchecked to enable on every product.', 'simplepro-quick-view-modal-for-woocommerce' ); ?>
		</p>
		<?php
	}

	/**
	 * Render popup CSS3 transition effect selector.
	 */
	public function render_effect_field() {
		$current = (string) $this->get( 'popup_effect', 'zoom-in' );
		?>
		<select id="simpleproqv_popup_effect" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[popup_effect]">
			<?php foreach ( self::get_effects() as $value => $label ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current, $value ); ?>>
					<?php echo esc_html( $label ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<span id="simpleproqv-effect-badge" class="simpleproqv-effect-badge" aria-live="polite">
			<?php echo esc_html( $current ); ?>
		</span>
		<p class="description">
			<?php esc_html_e( 'Uses CSS3 transitions and automatically respects prefers-reduced-motion.', 'simplepro-quick-view-modal-for-woocommerce' ); ?>
		</p>
		<?php
	}

	/**
	 * Render Next/Previous navigation toggle.
	 */
	public function render_navigation_field() {
		$enabled = (int) $this->get( 'enable_navigation', 1 );
		?>
		<label for="simpleproqv_enable_navigation">
			<input
				type="checkbox"
				id="simpleproqv_enable_navigation"
				name="<?php echo esc_attr( self::OPTION_NAME ); ?>[enable_navigation]"
				value="1"
				<?php checked( 1, $enabled ); ?>
			/>
			<?php esc_html_e( 'Allow visitors to navigate between visible products with Next / Previous buttons and Left / Right arrow keys.', 'simplepro-quick-view-modal-for-woocommerce' ); ?>
		</label>
		<?php
	}

	/**
	 * Render mobile visibility toggle.
	 */
	public function render_mobile_field() {
		$enabled = (int) $this->get( 'enable_mobile', 1 );
		?>
		<label for="simpleproqv_enable_mobile">
			<input
				type="checkbox"
				id="simpleproqv_enable_mobile"
				name="<?php echo esc_attr( self::OPTION_NAME ); ?>[enable_mobile]"
				value="1"
				<?php checked( 1, $enabled ); ?>
			/>
			<?php esc_html_e( 'Show Quick View triggers on smartphones and tablets (responsive layout).', 'simplepro-quick-view-modal-for-woocommerce' ); ?>
		</label>
		<?php
	}

	/**
	 * Render description source selector (short, full, or hidden).
	 */
	public function render_description_source_field() {
		$current = (string) $this->get( 'description_source', 'short' );
		?>
		<select id="simpleproqv_description_source" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[description_source]">
			<?php foreach ( self::get_description_sources() as $value => $label ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current, $value ); ?>>
					<?php echo esc_html( $label ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<?php
	}

	/**
	 * Render product image size selector.
	 */
	public function render_image_size_field() {
		$current = (string) $this->get( 'image_size', 'woocommerce_single' );
		?>
		<select id="simpleproqv_image_size" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[image_size]">
			<?php foreach ( self::get_image_sizes() as $value => $label ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current, $value ); ?>>
					<?php echo esc_html( $label ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<?php
	}

	/**
	 * Intro callback for the colors section.
	 */
	public function render_colors_section_intro() {
		echo '<p>' . esc_html__( 'Customize Quick View modal, backdrop overlay, close icon, and trigger button colors.', 'simplepro-quick-view-modal-for-woocommerce' ) . '</p>';
	}

	/**
	 * Render a single WordPress color picker field.
	 *
	 * @param array<string, string> $args Field arguments (`key`).
	 */
	public function render_color_field( array $args ) {
		$key     = isset( $args['key'] ) ? sanitize_key( $args['key'] ) : '';
		$default = self::get_defaults()[ $key ] ?? '#ffffff';
		$value   = (string) $this->get( $key, $default );
		?>
		<input
			type="text"
			id="simpleproqv_<?php echo esc_attr( $key ); ?>"
			name="<?php echo esc_attr( self::OPTION_NAME ); ?>[<?php echo esc_attr( $key ); ?>]"
			value="<?php echo esc_attr( $value ); ?>"
			class="simpleproqv-color-field"
			data-default-color="<?php echo esc_attr( $default ); ?>"
		/>
		<?php
	}

	/**
	 * Render overlay backdrop color + opacity percentage.
	 */
	public function render_overlay_field() {
		$defaults = self::get_defaults();
		$color    = (string) $this->get( 'overlay_color', $defaults['overlay_color'] );
		$opacity  = (int) $this->get( 'overlay_opacity', $defaults['overlay_opacity'] );
		?>
		<div class="simpleproqv-inline-control-row">
			<input
				type="text"
				id="simpleproqv_overlay_color"
				name="<?php echo esc_attr( self::OPTION_NAME ); ?>[overlay_color]"
				value="<?php echo esc_attr( $color ); ?>"
				class="simpleproqv-color-field"
				data-default-color="<?php echo esc_attr( $defaults['overlay_color'] ); ?>"
			/>
			<label for="simpleproqv_overlay_opacity" class="simpleproqv-opacity-label">
				<?php esc_html_e( 'Opacity (%):', 'simplepro-quick-view-modal-for-woocommerce' ); ?>
				<input
					type="number"
					id="simpleproqv_overlay_opacity"
					name="<?php echo esc_attr( self::OPTION_NAME ); ?>[overlay_opacity]"
					value="<?php echo esc_attr( (string) $opacity ); ?>"
					min="0"
					max="100"
					class="small-text"
				/>
			</label>
		</div>
		<?php
	}

	/**
	 * Render Quick View button background and text color pickers.
	 */
	public function render_button_colors_field() {
		$defaults = self::get_defaults();
		$bg       = (string) $this->get( 'button_bg_color', $defaults['button_bg_color'] );
		$text     = (string) $this->get( 'button_text_color', $defaults['button_text_color'] );
		?>
		<div class="simpleproqv-color-pair">
			<label>
				<span><?php esc_html_e( 'Background', 'simplepro-quick-view-modal-for-woocommerce' ); ?></span><br />
				<input
					type="text"
					name="<?php echo esc_attr( self::OPTION_NAME ); ?>[button_bg_color]"
					value="<?php echo esc_attr( $bg ); ?>"
					class="simpleproqv-color-field"
					data-default-color="<?php echo esc_attr( $defaults['button_bg_color'] ); ?>"
				/>
			</label>
			<label>
				<span><?php esc_html_e( 'Text', 'simplepro-quick-view-modal-for-woocommerce' ); ?></span><br />
				<input
					type="text"
					name="<?php echo esc_attr( self::OPTION_NAME ); ?>[button_text_color]"
					value="<?php echo esc_attr( $text ); ?>"
					class="simpleproqv-color-field"
					data-default-color="<?php echo esc_attr( $defaults['button_text_color'] ); ?>"
				/>
			</label>
		</div>
		<?php
	}
}
