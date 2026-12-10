<?php
/**
 * The "AI" tab of Forms > Settings: what Claude or ChatGPT can do with forms through the free WPZOOM AI Connect
 * plugin, a one-click button to set it up, and the two switches the plugin's abilities read (write access and
 * reading entries, both off by default).
 *
 * @package WPZOOM_Forms
 * @since   2.0.14
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPZOOM_Forms_AI {

	/** Slug recorded by AI Connect as the install source. */
	const SOURCE = 'wpzoom-forms';

	/** Keys in the wpzf-settings option. */
	const WRITE_KEY   = 'wpzf_ai_write';
	const ENTRIES_KEY = 'wpzf_ai_read_entries';

	/** Settings group and tab of the AI tab. */
	const GROUP = 'wpzf-ai-settings';
	const TAB   = 'tab-ai';

	public static function init() {
		add_filter( 'wpzoom_forms_before_register_settings', array( __CLASS__, 'add_tab' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'styles' ), 20 );
	}

	/** Whether AI assistants may change forms (the "Let AI change forms" switch). */
	public static function write_enabled() {
		return self::setting( self::WRITE_KEY );
	}

	/** Whether AI assistants may read submissions (the "Let AI read form entries" switch). */
	public static function entries_enabled() {
		return self::setting( self::ENTRIES_KEY );
	}

	/** A switch of the AI tab, read straight from the option so it works outside wp-admin too. */
	private static function setting( $key ) {
		$options = get_option( 'wpzf-settings' );
		return is_array( $options ) && isset( $options[ $key ] ) && '1' === (string) $options[ $key ];
	}

	/**
	 * The button labels for WPZOOM_AI_Connect_Installer::button(), in this plugin's text domain.
	 *
	 * @return string[]
	 */
	public static function labels() {
		return array(
			'install'           => __( 'Install AI Connect', 'wpzoom-forms' ),
			'activate'          => __( 'Activate AI Connect', 'wpzoom-forms' ),
			'open'              => __( 'Connect your AI', 'wpzoom-forms' ),
			'installing'        => __( 'Installing AI Connect…', 'wpzoom-forms' ),
			'activating'        => __( 'Activating…', 'wpzoom-forms' ),
			'done'              => __( 'Done. Opening AI Connect…', 'wpzoom-forms' ),
			'failed'            => __( 'That did not work:', 'wpzoom-forms' ),
			'fallback'          => __( 'Install it from WordPress instead', 'wpzoom-forms' ),
			'error_unsupported' => __( 'WPZOOM AI Connect needs WordPress 6.9 or newer.', 'wpzoom-forms' ),
			'error_install'     => __( 'You are not allowed to install plugins on this site.', 'wpzoom-forms' ),
			'error_activate'    => __( 'You are not allowed to activate plugins on this site.', 'wpzoom-forms' ),
			'error_files'       => __( 'WordPress could not write the plugin files here.', 'wpzoom-forms' ),
		);
	}

	/**
	 * Prints the install / activate / "Connect your AI" button, or nothing when the user can't take that step.
	 *
	 * @param string $class CSS classes of the button.
	 * @return bool Whether a button was printed.
	 */
	public static function button( $class = 'button button-primary' ) {
		if ( ! class_exists( 'WPZOOM_AI_Connect_Installer' ) ) {
			return false;
		}
		return WPZOOM_AI_Connect_Installer::button(
			array(
				'source' => self::SOURCE,
				'class'  => $class,
				'labels' => self::labels(),
			)
		);
	}

	/** Whether AI Connect can run on this WordPress (6.9+). */
	public static function supported() {
		return class_exists( 'WPZOOM_AI_Connect_Installer' )
			? 'unsupported' !== WPZOOM_AI_Connect_Installer::state()
			: function_exists( 'wp_register_ability' );
	}

	/**
	 * Adds the AI tab after the other Settings tabs.
	 *
	 * @param array $settings Tabs of the Settings screen.
	 * @return array
	 */
	public static function add_tab( $settings ) {
		if ( ! is_array( $settings ) ) {
			$settings = array();
		}
		$settings['ai'] = array(
			'tab_id'       => self::TAB,
			'tab_title'    => __( 'AI', 'wpzoom-forms' ),
			'option_group' => self::GROUP,
			'option_name'  => 'wpzf-settings',
			'sections'     => array(
				array(
					'id'            => 'wpzoom_section_ai',
					'title'         => __( 'Manage forms with AI', 'wpzoom-forms' ),
					'page'          => self::GROUP,
					'callback'      => array( __CLASS__, 'section_cb' ),
					'after_section' => array( __CLASS__, 'section_after_cb' ),
					'fields'        => array(
						array(
							'id'    => self::WRITE_KEY,
							'title' => esc_html__( 'Let AI change forms', 'wpzoom-forms' ),
							'type'  => 'checkbox',
							'args'  => array(
								'label_for'   => self::WRITE_KEY,
								'class'       => 'wpzoom-forms-field',
								'description' => esc_html__( 'Allow AI assistants to change a form\'s email recipient, email subject and success or error message.', 'wpzoom-forms' ),
								'default'     => false,
							),
						),
						array(
							'id'    => self::ENTRIES_KEY,
							'title' => esc_html__( 'Let AI read form entries', 'wpzoom-forms' ),
							'type'  => 'checkbox',
							'args'  => array(
								'label_for'   => self::ENTRIES_KEY,
								'class'       => 'wpzoom-forms-field',
								'description' => esc_html__( 'Allow AI assistants to read the submissions your forms received. Entries hold your visitors\' names, emails and messages, so turn this on only when you need it. IP addresses and browser details are never shared.', 'wpzoom-forms' ),
								'default'     => false,
							),
						),
					),
				),
			),
		);
		return $settings;
	}

	/** Intro, example prompts and the AI Connect button. */
	public static function section_cb() {
		$prompts = array(
			__( 'Create a contact form with name, email, budget and message, and add it to my Contact page.', 'wpzoom-forms' ),
			__( 'Send the emails from my Quote form to sales@example.com and change its thank-you message.', 'wpzoom-forms' ),
			__( 'Summarize this week\'s entries from my Contact form. (Needs "Let AI read form entries".)', 'wpzoom-forms' ),
		);
		?>
		<p class="section-description"><?php esc_html_e( 'Connect Claude or ChatGPT to this site with the free WPZOOM AI Connect plugin, then ask in plain words. It asks you before it changes anything.', 'wpzoom-forms' ); ?></p>
		<p><strong><?php esc_html_e( 'Try asking:', 'wpzoom-forms' ); ?></strong></p>
		<ul class="wpzf-ai-prompts">
			<?php foreach ( $prompts as $prompt ) : ?>
				<li><?php echo esc_html( $prompt ); ?></li>
			<?php endforeach; ?>
		</ul>
		<?php if ( ! self::supported() ) : ?>
			<p class="wpzf-ai-unsupported"><?php esc_html_e( 'AI features need WordPress 6.9 or newer.', 'wpzoom-forms' ); ?></p>
		<?php else : ?>
			<p class="wpzf-ai-action"><?php self::button(); ?></p>
		<?php endif; ?>
		<?php
	}

	/** The "Learn more" link under the switches. */
	public static function section_after_cb() {
		?>
		<p class="wpzf-ai-learn-more">
			<a href="https://www.wpzoom.com/plugins/ai-connect/" target="_blank" rel="noopener"><?php esc_html_e( 'Learn more about WPZOOM AI Connect', 'wpzoom-forms' ); ?></a>
		</p>
		<?php
	}

	/** A few lines of CSS for the AI tab, on the Settings screen only. */
	public static function styles( $hook ) {
		if ( false === strpos( (string) $hook, WPZOOM_FORMS_SETTINGS_PAGE ) || ! wp_style_is( 'wpzoom-forms-admin-style', 'enqueued' ) ) {
			return;
		}
		wp_add_inline_style(
			'wpzoom-forms-admin-style',
			'.wpzf-ai-prompts{list-style:disc;margin:0 0 16px 20px}.wpzf-ai-prompts li{margin-bottom:6px}'
			. '.wpzf-ai-action .wpzoom-aic-status{margin-left:10px}.wpzf-ai-action .wpzoom-aic-status.is-error{color:#d63638}'
			. '.wpzf-ai-learn-more{margin-top:16px}'
		);
	}
}

WPZOOM_Forms_AI::init();
