<?php
/**
 * Plugin Name:       Plugin Load Time Profiler
 * Plugin URI:        https://github.com/Michele64/wp-plugin-load-time-profiler
 * Update URI:        https://github.com/Michele64/wp-plugin-load-time-profiler
 * Description:       Measures the load time of each plugin and shows where time is lost on login and in the backend.
 * Version:           1.6.5
 * Requires at least: 5.3
 * Requires PHP:      7.4
 * Author:            Michele Chesi
 * Author URI:        https://github.com/Michele64
 * License:           GPL-2.0-or-later
 * Text Domain:       wp-plugin-load-time-profiler
 * Domain Path:       /languages
 *
 * Versioning: major x.0.0 (breaking changes), minor 0.x.0 (new features),
 * patch 0.0.x (bug fixes).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PLP_VERSION', '1.6.5' );
define( 'PLP_GITHUB_REPO', 'https://github.com/Michele64/wp-plugin-load-time-profiler/' );
define( 'PLP_FILE', __FILE__ );
define( 'PLP_TEXTDOMAIN', 'wp-plugin-load-time-profiler' );

/**
 * Main class. The code that runs when the file loads is kept minimal on purpose,
 * so the measurement itself uses almost no time.
 */
final class PLP_Profiler {

	const OPT_SETTINGS = 'plp_settings';
	const OPT_SAMPLES  = 'plp_samples';
	const OPT_VERSION  = 'plp_version';
	const OPT_BENCH    = 'plp_bench';

	/** @var float */
	private static $start = 0.0;
	/** @var float */
	private static $last = 0.0;
	/** @var int */
	private static $last_files = 0;
	/** @var array<string,array{ms:float,files:int}> */
	private static $plugins = array();
	/** @var array<string,float> */
	private static $markers = array();
	/** @var array|null */
	private static $settings = null;

	public static function boot() {
		self::$start = microtime( true );
		self::$last  = self::$start;

		self::maybe_expire();

		if ( ! self::settings()['enabled'] ) {
			// Needed even without measuring: secure the load order, provide the admin page.
			self::register_admin();
			return;
		}

		self::$last_files = count( get_included_files() );

		add_action( 'plugin_loaded', array( __CLASS__, 'on_plugin_loaded' ), PHP_INT_MIN );

		foreach ( array( 'plugins_loaded', 'after_setup_theme', 'init', 'wp_loaded', 'admin_init', 'shutdown' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'mark_' . $hook ), PHP_INT_MAX );
		}

		if ( ! empty( self::settings()['hooks'] ) ) {
			foreach ( self::WRAP_HOOKS as $hook ) {
				add_action( $hook, array( __CLASS__, 'wrap_current' ), PHP_INT_MIN );
			}
		}

		self::register_admin();
	}

	/* ---------------------------------------------------------------------
	 * Settings
	 * ------------------------------------------------------------------ */

	public static function defaults() {
		return array(
			'enabled'     => 0,
			'types'       => array( 'login', 'admin' ),
			'max_samples' => 20,
			'hooks'       => 1,
			'duration'    => 60, // Timer in minutes, 0 = until switched off manually (since 1.6.0).
			'until'       => 0,  // Unix timestamp at which measuring stops, 0 = no timer running.
			'expired_at'  => 0,  // Unix timestamp of the last automatic stop (for the admin notice).
		);
	}

	/**
	 * Selectable timer durations in minutes (0 = unlimited).
	 *
	 * @return array<int,string>
	 */
	public static function durations() {
		return array(
			5    => __( '5 minutes', PLP_TEXTDOMAIN ),
			15   => __( '15 minutes', PLP_TEXTDOMAIN ),
			30   => __( '30 minutes', PLP_TEXTDOMAIN ),
			60   => __( '1 hour', PLP_TEXTDOMAIN ),
			180  => __( '3 hours', PLP_TEXTDOMAIN ),
			1440 => __( '24 hours', PLP_TEXTDOMAIN ),
			0    => __( 'unlimited (until switched off manually)', PLP_TEXTDOMAIN ),
		);
	}

	/**
	 * Switches measuring off once the timer has run out, so it stops using resources.
	 */
	private static function maybe_expire() {
		$s = self::settings();
		if ( empty( $s['enabled'] ) || empty( $s['until'] ) || time() < (int) $s['until'] ) {
			return;
		}
		$s['enabled']    = 0;
		$s['until']      = 0;
		$s['expired_at'] = time();
		update_option( self::OPT_SETTINGS, $s, true );
		self::$settings = $s;
	}

	public static function settings() {
		if ( null === self::$settings ) {
			$saved          = get_option( self::OPT_SETTINGS, array() );
			self::$settings = wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
		}
		return self::$settings;
	}

	public static function all_types() {
		return array(
			'login'    => __( 'Login (wp-login.php)', PLP_TEXTDOMAIN ),
			'admin'    => __( 'Backend', PLP_TEXTDOMAIN ),
			'frontend' => __( 'Frontend', PLP_TEXTDOMAIN ),
			'ajax'     => __( 'AJAX', PLP_TEXTDOMAIN ),
			'cron'     => __( 'Cron', PLP_TEXTDOMAIN ),
		);
	}

	/* ---------------------------------------------------------------------
	 * Measuring
	 * ------------------------------------------------------------------ */

	private static function lap( $key ) {
		$now   = microtime( true );
		$files = count( get_included_files() );

		self::$plugins[ $key ] = array(
			'ms'    => round( ( $now - self::$last ) * 1000, 3 ),
			'files' => $files - self::$last_files,
		);

		self::$last       = $now;
		self::$last_files = $files;
	}

	public static function on_plugin_loaded( $file ) {
		self::lap( plugin_basename( $file ) );
	}

	private static function mark( $name ) {
		self::$markers[ $name ] = microtime( true );
	}

	public static function mark_plugins_loaded() {
		self::mark( 'plugins_loaded' );
	}

	public static function mark_after_setup_theme() {
		self::mark( 'after_setup_theme' );
	}

	public static function mark_init() {
		self::mark( 'init' );
	}

	public static function mark_wp_loaded() {
		self::mark( 'wp_loaded' );
	}

	public static function mark_admin_init() {
		self::mark( 'admin_init' );
	}

	/* ---------------------------------------------------------------------
	 * Per-plugin hook measurement (since 1.4.0)
	 *
	 * Just before an observed hook runs (priority PHP_INT_MIN), all callbacks
	 * registered so far are wrapped in PLP_Wrapped. The runtime is attributed
	 * to the plugin whose file defines the callback. Callbacks added while
	 * the hook is running are not measured.
	 * ------------------------------------------------------------------ */

	const WRAP_HOOKS = array(
		'plugins_loaded', 'after_setup_theme', 'init', 'wp_loaded', 'admin_init', 'admin_menu',
		'wp', 'template_redirect', 'wp_enqueue_scripts', 'wp_head', 'wp_footer',
		'admin_enqueue_scripts', 'admin_head', 'admin_footer',
		'login_init', 'login_enqueue_scripts', 'login_head', 'login_footer',
	);

	/** @var array<string,array<string,float>> */
	private static $hook_ms = array();
	/** @var array<string,bool> */
	private static $wrapped = array();

	public static function wrap_current() {
		global $wp_filter;
		$hook = current_filter();
		if ( isset( self::$wrapped[ $hook ] ) ) {
			return;
		}
		self::$wrapped[ $hook ] = true;

		if ( empty( $wp_filter[ $hook ] ) || ! is_object( $wp_filter[ $hook ] ) || ! isset( $wp_filter[ $hook ]->callbacks ) ) {
			return;
		}
		foreach ( $wp_filter[ $hook ]->callbacks as $prio => $group ) {
			foreach ( $group as $id => $item ) {
				$cb = $item['function'];
				if ( self::is_own( $cb ) ) {
					continue;
				}
				$wp_filter[ $hook ]->callbacks[ $prio ][ $id ]['function'] = new PLP_Wrapped( $cb, self::label_for_callable( $cb ), $hook );
			}
		}
	}

	private static function is_own( $cb ) {
		if ( $cb instanceof PLP_Wrapped ) {
			return true;
		}
		return is_array( $cb ) && isset( $cb[0] ) && ( 'PLP_Profiler' === $cb[0] || $cb[0] instanceof PLP_Profiler );
	}

	public static function record_hook( $hook, $label, $ms ) {
		if ( ! isset( self::$hook_ms[ $hook ][ $label ] ) ) {
			self::$hook_ms[ $hook ][ $label ] = 0.0;
		}
		self::$hook_ms[ $hook ][ $label ] += $ms;
	}

	/** Only store entries of 1 ms or more, to keep the option small. */
	private static function compact_hooks() {
		$out = array();
		foreach ( self::$hook_ms as $hook => $list ) {
			foreach ( $list as $label => $ms ) {
				if ( $ms >= 1 ) {
					$out[ $hook ][ $label ] = round( $ms, 1 );
				}
			}
		}
		return $out;
	}

	private static function callable_file( $cb ) {
		try {
			if ( $cb instanceof Closure ) {
				$r = new ReflectionFunction( $cb );
			} elseif ( is_string( $cb ) ) {
				$r = false !== strpos( $cb, '::' ) ? new ReflectionMethod( $cb ) : new ReflectionFunction( $cb );
			} elseif ( is_array( $cb ) && isset( $cb[0], $cb[1] ) ) {
				$r = new ReflectionMethod( $cb[0], $cb[1] );
			} elseif ( is_object( $cb ) ) {
				$r = new ReflectionMethod( $cb, '__invoke' );
			} else {
				return false;
			}
			return $r->getFileName();
		} catch ( Throwable $e ) {
			return false;
		}
	}

	private static function label_for_callable( $cb ) {
		$file = self::callable_file( $cb );
		return $file ? self::label_for_file( $file ) : '@other';
	}

	private static function label_for_file( $file ) {
		static $cache = array();
		if ( isset( $cache[ $file ] ) ) {
			return $cache[ $file ];
		}
		$f     = wp_normalize_path( $file );
		$label = '@other';

		$plugins = wp_normalize_path( WP_PLUGIN_DIR ) . '/';
		$mu      = defined( 'WPMU_PLUGIN_DIR' ) ? wp_normalize_path( WPMU_PLUGIN_DIR ) . '/' : '';
		$themes  = wp_normalize_path( get_theme_root() ) . '/';
		$abspath = wp_normalize_path( ABSPATH );

		if ( 0 === strpos( $f, $plugins ) ) {
			$label = strtok( substr( $f, strlen( $plugins ) ), '/' );
		} elseif ( $mu && 0 === strpos( $f, $mu ) ) {
			$label = 'MU: ' . strtok( substr( $f, strlen( $mu ) ), '/' );
		} elseif ( 0 === strpos( $f, $themes ) ) {
			$label = 'Theme: ' . strtok( substr( $f, strlen( $themes ) ), '/' );
		} elseif ( 0 === strpos( $f, $abspath . 'wp-includes/' ) || 0 === strpos( $f, $abspath . 'wp-admin/' ) ) {
			$label = '@core';
		}
		$cache[ $file ] = $label;
		return $label;
	}

	public static function label_display( $label ) {
		if ( '@core' === $label ) {
			return __( 'WordPress core', PLP_TEXTDOMAIN );
		}
		if ( '@other' === $label ) {
			return __( 'Other', PLP_TEXTDOMAIN );
		}
		return $label;
	}

	/**
	 * Median hook time per plugin across all samples with hook data.
	 */
	private static function hooks_aggregate( array $samples ) {
		$with = array();
		foreach ( $samples as $s ) {
			if ( ! empty( $s['hooks'] ) && is_array( $s['hooks'] ) ) {
				$with[] = $s['hooks'];
			}
		}
		if ( empty( $with ) ) {
			return array( 'samples' => 0, 'hooks' => array(), 'rows' => array() );
		}

		$labels    = array();
		$hooknames = array();
		foreach ( $with as $h ) {
			foreach ( $h as $hook => $list ) {
				$hooknames[ $hook ] = true;
				foreach ( $list as $label => $ms ) {
					$labels[ $label ] = true;
				}
			}
		}

		$rows = array();
		foreach ( array_keys( $labels ) as $label ) {
			$by = array();
			foreach ( array_keys( $hooknames ) as $hook ) {
				$vals = array();
				foreach ( $with as $h ) {
					$vals[] = isset( $h[ $hook ][ $label ] ) ? (float) $h[ $hook ][ $label ] : 0.0;
				}
				$by[ $hook ] = round( self::median( $vals ), 1 );
			}
			$tot = array();
			foreach ( $with as $h ) {
				$sum = 0.0;
				foreach ( $h as $list ) {
					if ( isset( $list[ $label ] ) ) {
						$sum += (float) $list[ $label ];
					}
				}
				$tot[] = $sum;
			}
			$rows[ $label ] = array(
				'total'   => round( self::median( $tot ), 1 ),
				'by_hook' => $by,
			);
		}
		uasort(
			$rows,
			static function ( $a, $b ) {
				return $b['total'] <=> $a['total'];
			}
		);

		$cols = array();
		foreach ( array_keys( $hooknames ) as $hook ) {
			foreach ( $rows as $r ) {
				if ( $r['by_hook'][ $hook ] >= 1 ) {
					$cols[] = $hook;
					break;
				}
			}
		}
		usort(
			$cols,
			static function ( $a, $b ) {
				return (int) array_search( $a, self::WRAP_HOOKS, true ) <=> (int) array_search( $b, self::WRAP_HOOKS, true );
			}
		);

		return array( 'samples' => count( $with ), 'hooks' => $cols, 'rows' => $rows );
	}

	private static function render_hooks( array $samples ) {
		echo '<h3>' . esc_html__( 'Hook time per plugin (median)', PLP_TEXTDOMAIN ) . '</h3>';
		$agg = self::hooks_aggregate( $samples );
		if ( empty( $agg['rows'] ) ) {
			echo '<p>' . esc_html__( 'No hook data yet. Enable hook measurement and reload a page.', PLP_TEXTDOMAIN ) . '</p>';
			return;
		}

		echo '<table class="widefat striped" style="max-width:1100px"><thead><tr><th>' . esc_html__( 'Plugin', PLP_TEXTDOMAIN ) . '</th>';
		foreach ( $agg['hooks'] as $hook ) {
			echo '<th><code>' . esc_html( $hook ) . '</code></th>';
		}
		echo '<th>' . esc_html__( 'Total', PLP_TEXTDOMAIN ) . '</th></tr></thead><tbody>';

		$count = 0;
		foreach ( $agg['rows'] as $label => $r ) {
			if ( $r['total'] < 1 || ++$count > 25 ) {
				break;
			}
			echo '<tr><td>' . esc_html( self::label_display( $label ) ) . '</td>';
			foreach ( $agg['hooks'] as $hook ) {
				$v = $r['by_hook'][ $hook ];
				echo '<td>' . esc_html( $v >= 1 ? number_format_i18n( $v, 1 ) : '–' ) . '</td>';
			}
			echo '<td><strong>' . esc_html( number_format_i18n( $r['total'], 1 ) ) . '</strong></td></tr>';
		}
		echo '</tbody></table>';
		echo '<p class="description" style="max-width:1100px">' .
			esc_html( sprintf( __( 'Times in ms, median of %d measurements. The total runtime of the hook functions registered by a plugin is measured (including hooks triggered within them). Functions under 1 ms are not stored.', PLP_TEXTDOMAIN ), $agg['samples'] ) ) .
			'</p>';
	}

	private static function request_type() {
		$script = isset( $_SERVER['SCRIPT_NAME'] ) ? basename( (string) $_SERVER['SCRIPT_NAME'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( 'wp-login.php' === $script ) {
			return 'login';
		}
		if ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() ) {
			return 'cron';
		}
		if ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) {
			return 'ajax';
		}
		if ( is_admin() ) {
			return 'admin';
		}
		return 'frontend';
	}

	public static function mark_shutdown() {
		self::mark( 'shutdown' );

		$settings = self::settings();
		$type     = self::request_type();
		if ( ! in_array( $type, (array) $settings['types'], true ) ) {
			return;
		}

		$request_start = isset( $_SERVER['REQUEST_TIME_FLOAT'] ) ? (float) $_SERVER['REQUEST_TIME_FLOAT'] : self::$start; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$m             = self::$markers;
		$ms            = static function ( $a, $b ) {
			return round( max( 0, $b - $a ) * 1000, 2 );
		};

		// End of the last plugin include (otherwise start).
		$plugins_end = max( self::$start, self::$last );

		$phases = array(
			'before'         => $ms( $request_start, self::$start ),
			'plugin_files'   => $ms( self::$start, $plugins_end ),
			'plugins_loaded' => isset( $m['plugins_loaded'] ) ? $ms( $plugins_end, $m['plugins_loaded'] ) : 0,
		);
		$prev = isset( $m['plugins_loaded'] ) ? $m['plugins_loaded'] : $plugins_end;
		foreach ( array(
			'after_setup_theme' => 'theme',
			'init'              => 'init',
			'wp_loaded'         => 'wp_loaded',
			'admin_init'        => 'admin_init',
		) as $hook => $label ) {
			if ( isset( $m[ $hook ] ) ) {
				$phases[ $label ] = $ms( $prev, $m[ $hook ] );
				$prev             = $m[ $hook ];
			} else {
				$phases[ $label ] = 0;
			}
		}
		$phases['rest']  = $ms( $prev, $m['shutdown'] );
		$phases['total'] = $ms( $request_start, $m['shutdown'] );

		global $wpdb;
		$sample = array(
			't'       => time(),
			'type'    => $type,
			'phases'  => $phases,
			'plugins' => self::$plugins,
			'mem'     => round( memory_get_peak_usage( true ) / 1048576, 1 ),
			'queries' => isset( $wpdb->num_queries ) ? (int) $wpdb->num_queries : 0,
			'files'   => count( get_included_files() ),
			'hooks'   => self::compact_hooks(),
		);

		$samples = get_option( self::OPT_SAMPLES, array() );
		if ( ! is_array( $samples ) ) {
			$samples = array();
		}
		$samples[] = $sample;
		$max       = max( 1, min( 100, (int) $settings['max_samples'] ) );
		if ( count( $samples ) > $max ) {
			$samples = array_slice( $samples, -$max );
		}
		update_option( self::OPT_SAMPLES, $samples, false );
	}

	/* ---------------------------------------------------------------------
	 * Load order: this plugin must load first
	 * ------------------------------------------------------------------ */

	public static function basename() {
		return plugin_basename( PLP_FILE );
	}

	public static function force_first( $value ) {
		if ( ! is_array( $value ) ) {
			return $value;
		}
		$me  = self::basename();
		$key = array_search( $me, $value, true );
		if ( false === $key ) {
			return $value;
		}
		unset( $value[ $key ] );
		array_unshift( $value, $me );
		return array_values( $value );
	}

	public static function activate() {
		$active = get_option( 'active_plugins', array() );
		$active = self::force_first( $active );
		update_option( 'active_plugins', $active );
		// First installation (no settings yet): start measuring right away, limited by the default timer.
		if ( false === get_option( self::OPT_SETTINGS, false ) ) {
			$first            = self::defaults();
			$first['enabled'] = 1;
			$first['until']   = $first['duration'] > 0 ? time() + $first['duration'] * MINUTE_IN_SECONDS : 0;
			add_option( self::OPT_SETTINGS, $first, '', 'yes' );
			self::$settings = null;
		}
		update_option( self::OPT_VERSION, PLP_VERSION );
	}

	public static function is_first() {
		$active = get_option( 'active_plugins', array() );
		return is_array( $active ) && ! empty( $active ) && reset( $active ) === self::basename();
	}

	/* ---------------------------------------------------------------------
	 * Admin interface
	 * ------------------------------------------------------------------ */

	private static function register_admin() {
		add_filter( 'pre_update_option_active_plugins', array( __CLASS__, 'force_first' ) );
		add_action( 'init', array( __CLASS__, 'load_textdomain' ), 1 );

		if ( ! is_admin() ) {
			return;
		}
		add_action( 'admin_init', array( __CLASS__, 'maybe_upgrade' ) );
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_post_plp_save', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_post_plp_reset', array( __CLASS__, 'handle_reset' ) );
		add_action( 'admin_post_plp_export', array( __CLASS__, 'handle_export' ) );
		add_filter( 'plugin_action_links_' . self::basename(), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Loads the bundled translation (English is the source language).
	 */
	public static function load_textdomain() {
		$map    = array(
			'de' => 'de_DE',
			'da' => 'da_DK',
			'it' => 'it_IT',
			'fr' => 'fr_FR',
			'es' => 'es_ES',
			'pt' => 'pt_BR',
			'nl' => 'nl_NL',
			'pl' => 'pl_PL',
			'ja' => 'ja',
		);
		$locale = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
		$lang   = strtolower( substr( $locale, 0, 2 ) );
		$target = '';
		if ( 'zh_CN' === $locale || 'zh_SG' === $locale ) {
			$target = 'zh_CN'; // Simplified Chinese only; zh_TW/zh_HK stay English.
		} elseif ( isset( $map[ $lang ] ) ) {
			$target = $map[ $lang ];
		}
		if ( '' !== $target ) {
			load_textdomain(
				PLP_TEXTDOMAIN,
				plugin_dir_path( PLP_FILE ) . 'languages/' . PLP_TEXTDOMAIN . '-' . $target . '.mo'
			);
		}
	}

	/**
	 * Hook for later version jumps (migrations depending on major/minor/patch).
	 */
	public static function maybe_upgrade() {
		$stored = get_option( self::OPT_VERSION, '0.0.0' );
		if ( version_compare( $stored, PLP_VERSION, '>=' ) ) {
			return;
		}
		// Attach future migrations here, e.g. version_compare( $stored, '1.1.0', '<' ).
		update_option( self::OPT_VERSION, PLP_VERSION );
	}

	public static function action_links( $links ) {
		$url = admin_url( 'tools.php?page=wp-plugin-load-time-profiler' );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Results', PLP_TEXTDOMAIN ) . '</a>' );
		return $links;
	}

	public static function add_menu() {
		add_management_page(
			__( 'Plugin Load Time Profiler', PLP_TEXTDOMAIN ),
			__( 'Load Time Profiler', PLP_TEXTDOMAIN ),
			'manage_options',
			'wp-plugin-load-time-profiler',
			array( __CLASS__, 'render_page' )
		);
	}

	private static function redirect( $notice ) {
		wp_safe_redirect( add_query_arg( 'plp_notice', $notice, admin_url( 'tools.php?page=wp-plugin-load-time-profiler' ) ) );
		exit;
	}

	public static function handle_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission.', PLP_TEXTDOMAIN ) );
		}
		check_admin_referer( 'plp_save' );

		$valid = array_keys( self::all_types() );
		$types = isset( $_POST['types'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['types'] ) ) : array();
		$types = array_values( array_intersect( $types, $valid ) );

		$old      = self::settings();
		$enabled  = empty( $_POST['enabled'] ) ? 0 : 1;
		$duration = isset( $_POST['duration'] ) ? (int) $_POST['duration'] : (int) $old['duration'];
		if ( ! array_key_exists( $duration, self::durations() ) ) {
			$duration = (int) $old['duration'];
		}
		// The timer (re)starts when measuring is switched on, the duration changes or it has run out.
		$until = (int) $old['until'];
		if ( ! $enabled || 0 === $duration ) {
			$until = 0;
		} elseif ( empty( $old['enabled'] ) || $duration !== (int) $old['duration'] || $until <= time() ) {
			$until = time() + $duration * MINUTE_IN_SECONDS;
		}

		update_option(
			self::OPT_SETTINGS,
			array(
				'enabled'     => $enabled,
				'hooks'       => empty( $_POST['hooks'] ) ? 0 : 1,
				'types'       => $types,
				'max_samples' => isset( $_POST['max_samples'] ) ? max( 1, min( 100, (int) $_POST['max_samples'] ) ) : 20,
				'duration'    => $duration,
				'until'       => $until,
				'expired_at'  => 0,
			),
			true
		);
		self::$settings = null;
		self::redirect( 'saved' );
	}

	public static function handle_reset() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission.', PLP_TEXTDOMAIN ) );
		}
		check_admin_referer( 'plp_reset' );
		delete_option( self::OPT_SAMPLES );
		self::redirect( 'reset' );
	}

	/**
	 * Samples, optionally filtered by request type (since 1.3.0).
	 */
	private static function get_samples( $type = '' ) {
		$samples = get_option( self::OPT_SAMPLES, array() );
		$samples = is_array( $samples ) ? $samples : array();
		if ( '' !== $type ) {
			$samples = array_values(
				array_filter(
					$samples,
					static function ( $s ) use ( $type ) {
						return isset( $s['type'] ) && $s['type'] === $type;
					}
				)
			);
		}
		return $samples;
	}

	/**
	 * Aggregates samples for the export (median per phase and plugin).
	 */
	private static function aggregate( array $samples ) {
		$phases = array();
		foreach ( array( 'before', 'plugin_files', 'plugins_loaded', 'theme', 'init', 'wp_loaded', 'admin_init', 'rest', 'total' ) as $k ) {
			$phases[ $k ] = round(
				self::median(
					array_map(
						static function ( $s ) use ( $k ) {
							return isset( $s['phases'][ $k ] ) ? (float) $s['phases'][ $k ] : 0;
						},
						$samples
					)
				),
				2
			);
		}

		$names = array();
		foreach ( $samples as $s ) {
			foreach ( (array) ( $s['plugins'] ?? array() ) as $name => $_ ) {
				$names[ $name ] = true;
			}
		}
		$plugins = array();
		foreach ( array_keys( $names ) as $name ) {
			$ms    = array();
			$files = array();
			foreach ( $samples as $s ) {
				if ( isset( $s['plugins'][ $name ] ) ) {
					$ms[]    = (float) $s['plugins'][ $name ]['ms'];
					$files[] = (int) $s['plugins'][ $name ]['files'];
				}
			}
			$plugins[] = array(
				'plugin'    => $name,
				'median_ms' => round( self::median( $ms ), 2 ),
				'max_ms'    => round( max( $ms ), 2 ),
				'avg_files' => round( array_sum( $files ) / max( 1, count( $files ) ), 1 ),
				'samples'   => count( $ms ),
			);
		}
		usort(
			$plugins,
			static function ( $a, $b ) {
				return $b['median_ms'] <=> $a['median_ms'];
			}
		);

		return array(
			'phases_median_ms'  => $phases,
			'peak_memory_mb'    => round( self::median( wp_list_pluck( $samples, 'mem' ) ), 1 ),
			'queries_median'    => (int) self::median( wp_list_pluck( $samples, 'queries' ) ),
			'php_files_median'  => (int) self::median( wp_list_pluck( $samples, 'files' ) ),
			'plugins'           => $plugins,
			'hooks'             => self::hooks_aggregate( $samples ),
		);
	}

	private static function environment() {
		global $wp_version;
		$opcache = array();
		foreach ( array( 'opcache.enable', 'opcache.memory_consumption', 'opcache.max_accelerated_files', 'opcache.interned_strings_buffer', 'opcache.validate_timestamps', 'opcache.revalidate_freq' ) as $key ) {
			$opcache[ $key ] = ini_get( $key );
		}
		$host = wp_parse_url( home_url(), PHP_URL_HOST );
		return array(
			'site'              => $host ? $host : '',
			'wordpress'         => $wp_version,
			'php'               => PHP_VERSION,
			'sapi'              => PHP_SAPI,
			'memory_limit'      => ini_get( 'memory_limit' ),
			'locale'            => get_locale(),
			'active_plugins'    => count( (array) get_option( 'active_plugins', array() ) ),
			'opcache_loaded'    => extension_loaded( 'Zend OPcache' ),
			'opcache_ini'       => $opcache,
			'opcache_status_fn' => function_exists( 'opcache_get_status' ),
		);
	}

	/**
	 * Exports the samples as JSON or CSV (since 1.3.0).
	 */
	public static function handle_export() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission.', PLP_TEXTDOMAIN ) );
		}
		check_admin_referer( 'plp_export' );

		$format = isset( $_GET['format'] ) && 'csv' === $_GET['format'] ? 'csv' : 'json';
		$type   = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : '';
		if ( '' !== $type && ! isset( self::all_types()[ $type ] ) ) {
			$type = '';
		}

		$samples = self::get_samples( $type );
		$agg     = self::aggregate( $samples );
		$host    = wp_parse_url( home_url(), PHP_URL_HOST );
		$host    = preg_replace( '/[^a-z0-9.-]/', '', strtolower( (string) $host ) );
		$name    = 'ladezeit-profiler-' . ( $host ? $host . '-' : '' ) . ( '' !== $type ? $type . '-' : '' ) . gmdate( 'Ymd-His' );

		nocache_headers();

		if ( 'csv' === $format ) {
			header( 'Content-Type: text/csv; charset=utf-8' );
			header( 'Content-Disposition: attachment; filename="' . $name . '.csv"' );
			$out = fopen( 'php://output', 'w' );
			fwrite( $out, "\xEF\xBB\xBF" ); // UTF-8 BOM for Excel.
			fputcsv( $out, array( __( 'Plugin', PLP_TEXTDOMAIN ), __( 'Median (ms)', PLP_TEXTDOMAIN ), __( 'Maximum (ms)', PLP_TEXTDOMAIN ), __( 'Files (avg.)', PLP_TEXTDOMAIN ), __( 'Measurements', PLP_TEXTDOMAIN ), __( 'Hook time (ms)', PLP_TEXTDOMAIN ) ), ';', '"', '\\' );
			$hk = $agg['hooks']['rows'];
			foreach ( $agg['plugins'] as $p ) {
				$lbl = false !== strpos( $p['plugin'], '/' ) ? strtok( $p['plugin'], '/' ) : $p['plugin'];
				fputcsv( $out, array( $p['plugin'], $p['median_ms'], $p['max_ms'], $p['avg_files'], $p['samples'], isset( $hk[ $lbl ] ) ? $hk[ $lbl ]['total'] : '' ), ';', '"', '\\' );
			}
			fclose( $out );
			exit;
		}

		$bench = get_option( self::OPT_BENCH, null );
		$data  = array(
			'tool'        => 'wp-plugin-load-time-profiler',
			'version'     => PLP_VERSION,
			'exported_at' => gmdate( 'c' ),
			'filter_type' => $type,
			'samples'     => count( $samples ),
			'environment' => self::environment(),
			'summary'     => $agg,
			'benchmark'   => is_array( $bench ) ? $bench : null,
			'raw_samples' => $samples,
		);

		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $name . '.json"' );
		echo wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}

	private static function median( array $values ) {
		$values = array_values( $values );
		sort( $values );
		$n = count( $values );
		if ( 0 === $n ) {
			return 0;
		}
		$mid = (int) floor( $n / 2 );
		return ( $n % 2 ) ? $values[ $mid ] : ( $values[ $mid - 1 ] + $values[ $mid ] ) / 2;
	}

	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission.', PLP_TEXTDOMAIN ) );
		}

		$settings = self::settings();
		$types    = self::all_types();
		$samples  = get_option( self::OPT_SAMPLES, array() );
		$samples  = is_array( $samples ) ? $samples : array();

		$filter = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( $filter && isset( $types[ $filter ] ) ) {
			$samples = array_values(
				array_filter(
					$samples,
					static function ( $s ) use ( $filter ) {
						return isset( $s['type'] ) && $s['type'] === $filter;
					}
				)
			);
		} else {
			$filter = '';
		}

		$notice = isset( $_GET['plp_notice'] ) ? sanitize_key( wp_unslash( $_GET['plp_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'Plugin Load Time Profiler', PLP_TEXTDOMAIN ) . ' <small style="font-weight:400;font-size:13px;color:#646970">' .
			esc_html( sprintf( __( 'Version %s', PLP_TEXTDOMAIN ), PLP_VERSION ) ) . '</small></h1>';

		if ( ! empty( $settings['expired_at'] ) && empty( $settings['enabled'] ) ) {
			echo '<div class="notice notice-info"><p>' . esc_html( sprintf(
				/* translators: %s: date and time */
				__( 'Measuring was stopped automatically because the timer ran out (%s).', PLP_TEXTDOMAIN ),
				wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $settings['expired_at'] )
			) ) . '</p></div>';
		}
		if ( 'saved' === $notice ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', PLP_TEXTDOMAIN ) . '</p></div>';
		} elseif ( 'reset' === $notice ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Measurements deleted.', PLP_TEXTDOMAIN ) . '</p></div>';
		}

		if ( ! self::is_first() ) {
			echo '<div class="notice notice-warning"><p>' .
				esc_html__( 'This plugin is not first in the load order. Plugins loaded before it are not recorded. Deactivate and reactivate it.', PLP_TEXTDOMAIN ) .
				'</p></div>';
		}

		self::render_opcache();
		self::render_benchmark();

		// Settings.
		echo '<h2>' . esc_html__( 'Settings', PLP_TEXTDOMAIN ) . '</h2>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="plp_save">';
		wp_nonce_field( 'plp_save' );
		echo '<table class="form-table" role="presentation"><tbody>';

		echo '<tr><th scope="row">' . esc_html__( 'Measurement active', PLP_TEXTDOMAIN ) . '</th><td><label><input type="checkbox" name="enabled" value="1"' . checked( ! empty( $settings['enabled'] ), true, false ) . '> ' .
			esc_html__( 'Record measurements as long as this option is enabled.', PLP_TEXTDOMAIN ) . '</label></td></tr>';

		echo '<tr><th scope="row"><label for="plp-duration">' . esc_html__( 'Measuring duration (timer)', PLP_TEXTDOMAIN ) . '</label></th><td><select id="plp-duration" name="duration">';
		foreach ( self::durations() as $minutes => $label ) {
			echo '<option value="' . esc_attr( $minutes ) . '"' . selected( (int) $settings['duration'], $minutes, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select><p class="description">' . esc_html__( 'The timer starts when measuring is switched on. When it runs out, measuring is switched off automatically so it no longer uses resources.', PLP_TEXTDOMAIN ) . '</p>';
		if ( ! empty( $settings['enabled'] ) && ! empty( $settings['until'] ) ) {
			echo '<p><strong>' . esc_html( sprintf(
				/* translators: 1: date and time, 2: remaining time, e.g. "5 mins" */
				__( 'Timer runs until %1$s (%2$s left).', PLP_TEXTDOMAIN ),
				wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $settings['until'] ),
				human_time_diff( time(), (int) $settings['until'] )
			) ) . '</strong></p>';
		}
		echo '</td></tr>';

		echo '<tr><th scope="row">' . esc_html__( 'Request types to measure', PLP_TEXTDOMAIN ) . '</th><td>';
		foreach ( $types as $key => $label ) {
			echo '<label style="margin-right:16px"><input type="checkbox" name="types[]" value="' . esc_attr( $key ) . '"' .
				checked( in_array( $key, (array) $settings['types'], true ), true, false ) . '> ' . esc_html( $label ) . '</label>';
		}
		echo '</td></tr>';

		echo '<tr><th scope="row">' . esc_html__( 'Hook measurement', PLP_TEXTDOMAIN ) . '</th><td><label><input type="checkbox" name="hooks" value="1"' . checked( ! empty( $settings['hooks'] ), true, false ) . '> ' .
			esc_html__( 'Measure time per plugin in hooks (init, plugins_loaded, admin_init etc.)', PLP_TEXTDOMAIN ) . '</label></td></tr>';

		echo '<tr><th scope="row"><label for="plp-max">' . esc_html__( 'Maximum number of stored measurements', PLP_TEXTDOMAIN ) . '</label></th><td>' .
			'<input id="plp-max" type="number" min="1" max="100" name="max_samples" value="' . esc_attr( (int) $settings['max_samples'] ) . '" class="small-text"></td></tr>';

		echo '</tbody></table>';
		submit_button( __( 'Save', PLP_TEXTDOMAIN ), 'primary', 'submit', false );
		echo '</form>';

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-top:8px">';
		echo '<input type="hidden" name="action" value="plp_reset">';
		wp_nonce_field( 'plp_reset' );
		submit_button( __( 'Reset measurements', PLP_TEXTDOMAIN ), 'secondary', 'submit', false );
		echo '</form>';

		// Evaluation.
		echo '<h2 style="margin-top:32px">' . esc_html__( 'Results', PLP_TEXTDOMAIN ) . '</h2>';

		echo '<p>';
		echo '<a class="button' . ( '' === $filter ? ' button-primary' : '' ) . '" href="' . esc_url( admin_url( 'tools.php?page=wp-plugin-load-time-profiler' ) ) . '">' . esc_html__( 'All', PLP_TEXTDOMAIN ) . '</a> ';
		foreach ( $types as $key => $label ) {
			echo '<a class="button' . ( $filter === $key ? ' button-primary' : '' ) . '" href="' . esc_url( admin_url( 'tools.php?page=wp-plugin-load-time-profiler&type=' . $key ) ) . '">' . esc_html( $label ) . '</a> ';
		}
		echo '</p>';

		// The export applies the selection made above (request type); the buttons name it (since 1.6.3).
		$scope      = '' === $filter ? __( 'all data', PLP_TEXTDOMAIN ) : $types[ $filter ];
		$export_url = static function ( $format ) use ( $filter ) {
			return wp_nonce_url( admin_url( 'admin-post.php?action=plp_export&format=' . $format . '&type=' . $filter ), 'plp_export' );
		};
		echo '<p><strong>' . esc_html__( 'Export', PLP_TEXTDOMAIN ) . ':</strong> ' .
			/* translators: %s: selected request type or "all data" */
			'<a class="button" href="' . esc_url( $export_url( 'json' ) ) . '">' . esc_html( sprintf( __( 'Export as JSON (%s)', PLP_TEXTDOMAIN ), $scope ) ) . '</a> ' .
			/* translators: %s: selected request type or "all data" */
			'<a class="button" href="' . esc_url( $export_url( 'csv' ) ) . '">' . esc_html( sprintf( __( 'Export as CSV, plugins (%s)', PLP_TEXTDOMAIN ), $scope ) ) . '</a></p>';
		echo '<p class="description" style="max-width:900px">' .
			esc_html__( 'The export applies the selection above: only measurements of the selected request type are included.', PLP_TEXTDOMAIN ) .
			'</p>';

		if ( empty( $samples ) ) {
			echo '<p>' . esc_html__( 'No measurements yet. Enable measurement and open wp-login.php or the backend.', PLP_TEXTDOMAIN ) . '</p></div>';
			return;
		}

		echo '<p>' . esc_html( sprintf( __( 'Number of measurements: %d', PLP_TEXTDOMAIN ), count( $samples ) ) ) . '</p>';

		// Phases.
		$labels = array(
			'before'         => __( 'Before plugins (PHP, WordPress core, MU plugins)', PLP_TEXTDOMAIN ),
			'plugin_files'   => __( 'Loading plugin files', PLP_TEXTDOMAIN ),
			'plugins_loaded' => __( 'plugins_loaded hooks', PLP_TEXTDOMAIN ),
			'theme'          => __( 'Loading theme', PLP_TEXTDOMAIN ),
			'init'           => __( 'init hooks', PLP_TEXTDOMAIN ),
			'wp_loaded'      => __( 'Until wp_loaded', PLP_TEXTDOMAIN ),
			'admin_init'     => __( 'admin_init hooks', PLP_TEXTDOMAIN ),
			'rest'           => __( 'Remainder until shutdown', PLP_TEXTDOMAIN ),
		);
		$total  = self::median( wp_list_pluck( wp_list_pluck( $samples, 'phases' ), 'total' ) );

		echo '<h3>' . esc_html__( 'Time distribution of a request (median)', PLP_TEXTDOMAIN ) . '</h3>';
		echo '<table class="widefat striped" style="max-width:900px"><thead><tr><th>' . esc_html__( 'Phase', PLP_TEXTDOMAIN ) . '</th><th style="width:110px">' .
			esc_html__( 'Time (ms)', PLP_TEXTDOMAIN ) . '</th><th style="width:260px">' . esc_html__( 'Share', PLP_TEXTDOMAIN ) . '</th></tr></thead><tbody>';
		foreach ( $labels as $key => $label ) {
			$val = self::median( array_map( static function ( $s ) use ( $key ) {
				return isset( $s['phases'][ $key ] ) ? (float) $s['phases'][ $key ] : 0;
			}, $samples ) );
			self::bar_row( $label, $val, $total );
		}
		echo '<tr><th>' . esc_html__( 'Total', PLP_TEXTDOMAIN ) . '</th><th>' . esc_html( number_format_i18n( $total, 1 ) ) . '</th><th></th></tr>';
		echo '</tbody></table>';

		// Key figures.
		echo '<p style="margin-top:12px">' .
			esc_html( sprintf( __( 'Peak memory (median): %s MB', PLP_TEXTDOMAIN ), number_format_i18n( self::median( wp_list_pluck( $samples, 'mem' ) ), 1 ) ) ) . ' &middot; ' .
			esc_html( sprintf( __( 'Database queries (median): %s', PLP_TEXTDOMAIN ), number_format_i18n( self::median( wp_list_pluck( $samples, 'queries' ) ) ) ) ) . ' &middot; ' .
			esc_html( sprintf( __( 'Included PHP files (median): %s', PLP_TEXTDOMAIN ), number_format_i18n( self::median( wp_list_pluck( $samples, 'files' ) ) ) ) ) .
			'</p>';

		// Per plugin.
		$names = array();
		foreach ( $samples as $s ) {
			foreach ( (array) ( $s['plugins'] ?? array() ) as $name => $_ ) {
				$names[ $name ] = true;
			}
		}
		$rows = array();
		foreach ( array_keys( $names ) as $name ) {
			$ms    = array();
			$files = array();
			foreach ( $samples as $s ) {
				if ( isset( $s['plugins'][ $name ] ) ) {
					$ms[]    = (float) $s['plugins'][ $name ]['ms'];
					$files[] = (int) $s['plugins'][ $name ]['files'];
				}
			}
			$rows[] = array(
				'name'   => $name,
				'median' => self::median( $ms ),
				'max'    => max( $ms ),
				'files'  => array_sum( $files ) / max( 1, count( $files ) ),
			);
		}
		usort( $rows, static function ( $a, $b ) {
			return $b['median'] <=> $a['median'];
		} );
		$sum = array_sum( wp_list_pluck( $rows, 'median' ) );

		echo '<h3>' . esc_html__( 'Load time per plugin (median)', PLP_TEXTDOMAIN ) . '</h3>';
		echo '<table class="widefat striped" style="max-width:900px"><thead><tr><th>' . esc_html__( 'Plugin', PLP_TEXTDOMAIN ) . '</th><th style="width:110px">' .
			esc_html__( 'Median (ms)', PLP_TEXTDOMAIN ) . '</th><th style="width:110px">' . esc_html__( 'Maximum (ms)', PLP_TEXTDOMAIN ) . '</th><th style="width:110px">' .
			esc_html__( 'Files (avg.)', PLP_TEXTDOMAIN ) . '</th><th style="width:200px">' . esc_html__( 'Share', PLP_TEXTDOMAIN ) . '</th></tr></thead><tbody>';
		foreach ( $rows as $r ) {
			$pct = $sum > 0 ? min( 100, $r['median'] / $sum * 100 ) : 0;
			echo '<tr><td>' . esc_html( $r['name'] ) . '</td><td>' . esc_html( number_format_i18n( $r['median'], 1 ) ) . '</td><td>' .
				esc_html( number_format_i18n( $r['max'], 1 ) ) . '</td><td>' . esc_html( number_format_i18n( $r['files'], 0 ) ) . '</td><td>' .
				'<div style="background:#dcdcde;height:10px;border-radius:2px"><div style="background:#2271b1;height:10px;border-radius:2px;width:' . esc_attr( round( $pct, 1 ) ) . '%"></div></div></td></tr>';
		}
		echo '</tbody></table>';

		self::render_hooks( $samples );

		echo '<p class="description" style="max-width:900px">' .
			esc_html__( 'Note: The measurement only covers including the plugin files (plugin_loaded). Time that plugins spend later in hooks is part of the phases above.', PLP_TEXTDOMAIN ) .
			'</p>';

		echo '</div>';
	}

	private static function opcache_row( $label, $value, $warn = false ) {
		$style = $warn ? ' style="color:#b32d2e;font-weight:600"' : '';
		echo '<tr><td style="width:340px">' . esc_html( $label ) . '</td><td' . $style . '>' . esc_html( $value ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}

	/**
	 * Shows the server's OPcache status (since 1.1.0).
	 */
	private static function render_opcache() {
		echo '<h2>' . esc_html__( 'OPcache status', PLP_TEXTDOMAIN ) . '</h2>';

		$ext        = extension_loaded( 'Zend OPcache' );
		$ini        = ini_get( 'opcache.enable' );
		$enabled    = filter_var( $ini, FILTER_VALIDATE_BOOLEAN );
		$disabled   = array_map( 'trim', explode( ',', (string) ini_get( 'disable_functions' ) ) );
		$fn_blocked = in_array( 'opcache_get_status', $disabled, true ) || ! function_exists( 'opcache_get_status' );

		if ( ! $ext || ! $enabled || $fn_blocked ) {
			if ( ! $ext ) {
				$class = 'notice-error';
				$msg   = __( 'The OPcache extension is not loaded in this PHP process. PHP then recompiles all plugin files on every request, which is very slow with many plugins. Ask your host to enable OPcache.', PLP_TEXTDOMAIN );
			} elseif ( ! $enabled ) {
				$class = 'notice-error';
				$msg   = __( 'OPcache is switched off in the configuration (opcache.enable is off).', PLP_TEXTDOMAIN );
			} else {
				$class = 'notice-warning';
				$msg   = __( 'OPcache is loaded and enabled, but the status query is blocked for WordPress (disable_functions). Whether the cache works cannot be checked this way.', PLP_TEXTDOMAIN );
			}
			echo '<div class="notice ' . esc_attr( $class ) . ' inline"><p>' . esc_html( $msg ) . '</p></div>';

			echo '<table class="widefat striped" style="max-width:900px;margin-top:8px"><tbody>';
			self::opcache_row( __( 'PHP version', PLP_TEXTDOMAIN ), PHP_VERSION );
			self::opcache_row( __( 'PHP interface (SAPI)', PLP_TEXTDOMAIN ), PHP_SAPI );
			self::opcache_row( __( 'OPcache extension loaded', PLP_TEXTDOMAIN ), $ext ? __( 'Yes', PLP_TEXTDOMAIN ) : __( 'No', PLP_TEXTDOMAIN ), ! $ext );
			self::opcache_row( 'opcache.enable', false === $ini ? __( '(not set)', PLP_TEXTDOMAIN ) : ( '' === $ini ? __( '(empty)', PLP_TEXTDOMAIN ) : (string) $ini ), $ext && ! $enabled );
			self::opcache_row( __( 'Status query blocked', PLP_TEXTDOMAIN ), $fn_blocked ? __( 'Yes', PLP_TEXTDOMAIN ) : __( 'No', PLP_TEXTDOMAIN ) );
			foreach ( array( 'opcache.memory_consumption', 'opcache.max_accelerated_files', 'opcache.interned_strings_buffer', 'opcache.validate_timestamps', 'opcache.revalidate_freq' ) as $key ) {
				$val = ini_get( $key );
				self::opcache_row( $key, false === $val ? __( '(unreadable)', PLP_TEXTDOMAIN ) : (string) $val );
			}
			echo '</tbody></table>';
			if ( in_array( PHP_SAPI, array( 'cgi', 'cgi-fcgi' ), true ) ) {
				echo '<p class="description" style="max-width:900px">' .
					esc_html__( 'The SAPI cgi-fcgi or cgi usually means no persistent PHP process is running. OPcache then helps very little.', PLP_TEXTDOMAIN ) .
					'</p>';
			}
			return;
		}

		$status = @opcache_get_status( false ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( ! is_array( $status ) || empty( $status['opcache_enabled'] ) ) {
			echo '<div class="notice notice-warning inline"><p>' .
				esc_html__( 'The OPcache status cannot be retrieved (e.g. because of opcache.restrict_api or because OPcache is not active for this request).', PLP_TEXTDOMAIN ) .
				'</p></div>';
			return;
		}

		$mem   = isset( $status['memory_usage'] ) ? $status['memory_usage'] : array();
		$stats = isset( $status['opcache_statistics'] ) ? $status['opcache_statistics'] : array();

		$used   = isset( $mem['used_memory'] ) ? (float) $mem['used_memory'] : 0;
		$free   = isset( $mem['free_memory'] ) ? (float) $mem['free_memory'] : 0;
		$wasted = isset( $mem['wasted_memory'] ) ? (float) $mem['wasted_memory'] : 0;
		$total  = $used + $free + $wasted;
		$pct    = $total > 0 ? ( $used + $wasted ) / $total * 100 : 0;

		$scripts = isset( $stats['num_cached_scripts'] ) ? (int) $stats['num_cached_scripts'] : 0;
		$keys    = isset( $stats['max_cached_keys'] ) ? (int) $stats['max_cached_keys'] : 0;
		$hit     = isset( $stats['opcache_hit_rate'] ) ? (float) $stats['opcache_hit_rate'] : 0;
		$oom     = isset( $stats['oom_restarts'] ) ? (int) $stats['oom_restarts'] : 0;
		$full    = ! empty( $status['cache_full'] );

		$problems = array();
		if ( $full || $oom > 0 ) {
			$problems[] = __( 'The cache was full. Increase opcache.memory_consumption or opcache.max_accelerated_files.', PLP_TEXTDOMAIN );
		}
		if ( $keys > 0 && $scripts / $keys > 0.9 ) {
			$problems[] = __( 'The maximum number of scripts is almost reached. Increase opcache.max_accelerated_files.', PLP_TEXTDOMAIN );
		}
		if ( $pct > 90 ) {
			$problems[] = __( 'The cache memory is almost full. Increase opcache.memory_consumption.', PLP_TEXTDOMAIN );
		}
		if ( $hit < 95 && ( $stats['hits'] ?? 0 ) + ( $stats['misses'] ?? 0 ) > 1000 ) {
			$problems[] = __( 'The hit rate is low. The cache is being refilled frequently.', PLP_TEXTDOMAIN );
		}

		if ( empty( $problems ) ) {
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'OPcache is active and looks healthy.', PLP_TEXTDOMAIN ) . '</p></div>';
		} else {
			echo '<div class="notice notice-warning inline"><p>' . esc_html( implode( ' ', $problems ) ) . '</p></div>';
		}

		echo '<table class="widefat striped" style="max-width:900px;margin-top:8px"><tbody>';
		self::opcache_row( __( 'Hit rate', PLP_TEXTDOMAIN ), number_format_i18n( $hit, 2 ) . ' %', $hit < 95 );
		self::opcache_row(
			__( 'Memory used', PLP_TEXTDOMAIN ),
			sprintf(
				/* translators: 1: used memory in MB, 2: total memory in MB, 3: usage in percent */
				__( '%1$s MB of %2$s MB (%3$s %%)', PLP_TEXTDOMAIN ),
				number_format_i18n( ( $used + $wasted ) / 1048576, 1 ),
				number_format_i18n( $total / 1048576, 1 ),
				number_format_i18n( $pct, 1 )
			),
			$pct > 90
		);
		self::opcache_row(
			__( 'Cached scripts', PLP_TEXTDOMAIN ),
			sprintf( '%s / %s', number_format_i18n( $scripts ), number_format_i18n( $keys ) ),
			$keys > 0 && $scripts / $keys > 0.9
		);
		self::opcache_row( __( 'Restarts due to full cache', PLP_TEXTDOMAIN ), number_format_i18n( $oom ), $oom > 0 );
		self::opcache_row( 'opcache.validate_timestamps', (string) ini_get( 'opcache.validate_timestamps' ) );
		self::opcache_row( 'opcache.revalidate_freq', (string) ini_get( 'opcache.revalidate_freq' ) );
		echo '</tbody></table>';
		echo '<p class="description">' . esc_html__( 'The status applies to the PHP process pool in which this page runs.', PLP_TEXTDOMAIN ) . '</p>';
	}

	/**
	 * Measures the server's CPU, filesystem and database (since 1.2.0).
	 */
	private static function render_benchmark() {
		echo '<h2 style="margin-top:32px">' . esc_html__( 'Server benchmark', PLP_TEXTDOMAIN ) . '</h2>';

		$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$run   = isset( $_GET['plp_bench'] ) && wp_verify_nonce( $nonce, 'plp_bench' ); // phpcs:ignore WordPress.Security.NonceVerification

		$url = wp_nonce_url( admin_url( 'tools.php?page=wp-plugin-load-time-profiler&plp_bench=1' ), 'plp_bench' );
		echo '<p>' . esc_html__( 'Measures the server\'s CPU, file system and database. The test takes a few seconds.', PLP_TEXTDOMAIN ) . '</p>';
		echo '<p><a class="button button-secondary" href="' . esc_url( $url ) . '">' . esc_html__( 'Start benchmark', PLP_TEXTDOMAIN ) . '</a></p>';

		if ( ! $run ) {
			return;
		}

		$ms = static function ( $t ) {
			return ( microtime( true ) - $t ) * 1000;
		};

		// CPU.
		$t = microtime( true );
		for ( $i = 0; $i < 200000; $i++ ) {
			md5( (string) $i );
		}
		$cpu = $ms( $t );

		// Walk directories.
		$t     = microtime( true );
		$files = array();
		try {
			$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( WP_PLUGIN_DIR, FilesystemIterator::SKIP_DOTS ) );
			foreach ( $it as $f ) {
				if ( '.php' === substr( $f->getPathname(), -4 ) ) {
					$files[] = $f->getPathname();
					if ( count( $files ) >= 1500 ) {
						break;
					}
				}
			}
		} catch ( Exception $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement
			$files = array();
		}
		$walk = $ms( $t );
		$n    = count( $files );

		// stat.
		clearstatcache();
		$t = microtime( true );
		foreach ( $files as $f ) {
			@filemtime( $f ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
		$stat = $ms( $t );

		// Read.
		$sub = array_slice( $files, 0, 300 );
		$t   = microtime( true );
		foreach ( $sub as $f ) {
			@file_get_contents( $f ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
		$read = $ms( $t );

		// Database.
		global $wpdb;
		$t = microtime( true );
		for ( $i = 0; $i < 30; $i++ ) {
			$wpdb->query( 'SELECT 1' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
		$db = $ms( $t );

		$rows = array(
			array( __( 'CPU performance (200,000 × md5)', PLP_TEXTDOMAIN ), $cpu, null, $cpu > 250 ),
			array( sprintf( __( 'Scanning directories (%d PHP files)', PLP_TEXTDOMAIN ), $n ), $walk, $n ? $walk / $n : null, $n && $walk / $n > 0.1 ),
			array( __( 'Checking files (stat)', PLP_TEXTDOMAIN ), $stat, $n ? $stat / $n : null, $n && $stat / $n > 0.05 ),
			array( __( 'Reading files (300 files)', PLP_TEXTDOMAIN ), $read, count( $sub ) ? $read / count( $sub ) : null, count( $sub ) && $read / count( $sub ) > 0.3 ),
			array( __( 'Database round trip (30 × SELECT 1)', PLP_TEXTDOMAIN ), $db, $db / 30, $db / 30 > 3 ),
		);

		// Store the last result for the export.
		$keys  = array( 'cpu', 'walk', 'stat', 'read', 'db' );
		$store = array();
		foreach ( $rows as $i => $r ) {
			$store[ $keys[ $i ] ] = array(
				'total_ms'  => round( $r[1], 2 ),
				'per_op_ms' => null === $r[2] ? null : round( $r[2], 4 ),
				'slow'      => (bool) $r[3],
			);
		}
		update_option( self::OPT_BENCH, array( 't' => time(), 'results' => $store ), false );

		echo '<table class="widefat striped" style="max-width:900px"><thead><tr><th>' . esc_html__( 'Test', PLP_TEXTDOMAIN ) . '</th><th style="width:120px">' .
			esc_html__( 'Total (ms)', PLP_TEXTDOMAIN ) . '</th><th style="width:150px">' . esc_html__( 'Per operation (ms)', PLP_TEXTDOMAIN ) . '</th><th style="width:120px">' .
			esc_html__( 'Rating', PLP_TEXTDOMAIN ) . '</th></tr></thead><tbody>';
		foreach ( $rows as $r ) {
			$style = $r[3] ? ' style="color:#b32d2e;font-weight:600"' : '';
			echo '<tr><td>' . esc_html( $r[0] ) . '</td><td>' . esc_html( number_format_i18n( $r[1], 1 ) ) . '</td><td>' .
				esc_html( null === $r[2] ? '–' : number_format_i18n( $r[2], 3 ) ) . '</td><td' . $style . '>' . // phpcs:ignore WordPress.Security.EscapeOutput
				esc_html( $r[3] ? __( 'Slow', PLP_TEXTDOMAIN ) : __( 'OK', PLP_TEXTDOMAIN ) ) . '</td></tr>';
		}
		echo '</tbody></table>';
		echo '<p class="description" style="max-width:900px">' .
			esc_html__( 'The reference values are rough rules of thumb. Repeat the test at different times of day. If file access is slow, the cause is the host\'s storage, not WordPress or the plugins.', PLP_TEXTDOMAIN ) .
			'</p>';
	}

	private static function bar_row( $label, $val, $total ) {
		$pct = $total > 0 ? min( 100, $val / $total * 100 ) : 0;
		echo '<tr><td>' . esc_html( $label ) . '</td><td>' . esc_html( number_format_i18n( $val, 1 ) ) . '</td><td>' .
			'<div style="background:#dcdcde;height:10px;border-radius:2px"><div style="background:#2271b1;height:10px;border-radius:2px;width:' . esc_attr( round( $pct, 1 ) ) . '%"></div></div></td></tr>';
	}
}

/**
 * Wraps a hook callback and measures its runtime.
 */
final class PLP_Wrapped {
	private $cb;
	private $label;
	private $hook;

	public function __construct( $cb, $label, $hook ) {
		$this->cb    = $cb;
		$this->label = $label;
		$this->hook  = $hook;
	}

	public function __invoke( ...$args ) {
		$t = microtime( true );
		try {
			return call_user_func_array( $this->cb, $args );
		} finally {
			PLP_Profiler::record_hook( $this->hook, $this->label, ( microtime( true ) - $t ) * 1000 );
		}
	}
}

/**
 * Automatic updates via GitHub releases (Plugin Update Checker).
 * Only loaded in the backend and on cron, so measurements on login,
 * frontend and AJAX are not skewed. Optional: constant PLP_GITHUB_TOKEN in
 * wp-config.php (fine-grained PAT, Contents: read-only), e.g. against 403
 * errors caused by API rate limits or for a private repository.
 * The "View details" popup uses readme-<locale>.txt if present.
 */
function plp_init_updater() {
	if ( ! is_admin() && ! wp_doing_cron() ) {
		return;
	}
	$loader = __DIR__ . '/lib/plugin-update-checker/plugin-update-checker.php';
	if ( ! is_readable( $loader ) ) {
		return;
	}
	require_once $loader;

	$checker = \YahnisElsts\PluginUpdateChecker\v6\PucFactory::buildUpdateChecker(
		PLP_GITHUB_REPO,
		PLP_FILE,
		'wp-plugin-load-time-profiler'
	);
	$checker->setBranch( 'main' );
	$checker->getVcsApi()->enableReleaseAssets();
	if ( defined( 'PLP_GITHUB_TOKEN' ) && PLP_GITHUB_TOKEN ) {
		$checker->setAuthentication( PLP_GITHUB_TOKEN );
	}
	$checker->addResultFilter( 'plp_localize_plugin_info' );
}

/**
 * Escapes a readme line and turns [text](https://url) into links.
 *
 * @param string $text Raw line.
 * @return string
 */
function plp_readme_inline( $text ) {
	return preg_replace_callback(
		'/\[([^\]]+)\]\((https:\/\/[^)\s]+)\)/',
		function ( $m ) {
			return '<a href="' . esc_url( $m[2] ) . '">' . esc_html( $m[1] ) . '</a>';
		},
		esc_html( $text )
	);
}

/**
 * Replaces the sections of the "View details" popup with the localized
 * readme-<locale>.txt (e.g. readme-fr_FR.txt) when one exists.
 *
 * @param object|null $info     Plugin info object of the update checker.
 * @param mixed       $response Raw API response (unused).
 * @return object|null
 */
function plp_localize_plugin_info( $info, $response = null ) {
	if ( ! is_object( $info ) || ! isset( $info->sections ) ) {
		return $info;
	}
	$locale = determine_locale();
	$file   = __DIR__ . '/readme-' . $locale . '.txt';
	if ( ! is_readable( $file ) ) {
		// Same-language fallback (e.g. de_AT -> readme-de_DE.txt).
		$same = glob( __DIR__ . '/readme-' . substr( $locale, 0, 2 ) . '_*.txt' );
		if ( empty( $same ) || ! is_readable( $same[0] ) ) {
			return $info;
		}
		$file = $same[0];
	}
	$names = array(
		'description'    => 'description',
		'installation'   => 'installation',
		'changelog'      => 'changelog',
		'upgrade notice' => 'upgrade_notice',
	);
	$key   = '';
	$buf   = array();
	$out   = array();
	foreach ( preg_split( '/\R/', (string) file_get_contents( $file ) ) as $line ) {
		if ( preg_match( '/^==\s*(.+?)\s*==$/', $line, $m ) ) {
			$name = strtolower( $m[1] );
			$key  = isset( $names[ $name ] ) ? $names[ $name ] : '';
			if ( $key ) {
				$buf[ $key ] = array();
			}
			continue;
		}
		if ( $key ) {
			$buf[ $key ][] = $line;
		}
	}
	foreach ( $buf as $k => $lines ) {
		$html = '';
		$list = false;
		foreach ( $lines as $l ) {
			$l = trim( $l );
			if ( preg_match( '/^(?:\*|\d+\.)\s+(.*)$/', $l, $m ) ) {
				if ( ! $list ) {
					$html .= '<ul>';
					$list  = true;
				}
				$html .= '<li>' . plp_readme_inline( $m[1] ) . '</li>';
				continue;
			}
			if ( $list ) {
				$html .= '</ul>';
				$list  = false;
			}
			if ( preg_match( '/^=\s*(.+?)\s*=$/', $l, $m ) ) {
				$html .= '<h4>' . esc_html( $m[1] ) . '</h4>';
			} elseif ( '' !== $l ) {
				$html .= '<p>' . plp_readme_inline( $l ) . '</p>';
			}
		}
		if ( $list ) {
			$html .= '</ul>';
		}
		$out[ $k ] = $html;
	}
	$info->sections = array_merge( (array) $info->sections, $out );
	return $info;
}
add_action( 'init', 'plp_init_updater', 20 );

register_activation_hook( __FILE__, array( 'PLP_Profiler', 'activate' ) );
PLP_Profiler::boot();
