<?php
/**
 * W87 Tema recovery: every change Tema makes to the live site (activate the
 * theme, apply a kit, publish settings, assign a header or footer) is written
 * here first as a restore point, so it can be undone from Tema > Overview.
 *
 * @package W87Core
 */

namespace W87\Core\Tema;

defined( 'ABSPATH' ) || exit;

/**
 * Restore points.
 */
class Recovery {

	const OPTION = 'w87_tema_history';
	const KEEP   = 20;
	const TYPES  = array( 'theme', 'kit', 'settings', 'part' );

	/**
	 * True while activate() switches the theme, so the switch is not recorded twice.
	 *
	 * @var bool
	 */
	private static $switching = false;

	/**
	 * Keep a restore point when W87 Tema is activated anywhere else, such as
	 * Appearance > Themes, so it can still be undone from Tema > Overview.
	 *
	 * @return void
	 */
	public static function hooks() {
		add_action( 'switch_theme', array( __CLASS__, 'switched' ), 10, 3 );
	}

	/**
	 * The theme changed outside Tema's Activate button.
	 *
	 * @param string         $new_name  New theme name.
	 * @param \WP_Theme      $new_theme New theme.
	 * @param \WP_Theme|null $old_theme Previous theme.
	 * @return void
	 */
	public static function switched( $new_name, $new_theme = null, $old_theme = null ) {
		$point = self::outside_point( $new_theme ? $new_theme->get_stylesheet() : '', $old_theme ? $old_theme->get_stylesheet() : '', $old_theme ? $old_theme->get_template() : '', $old_theme ? (string) $old_theme->get( 'Name' ) : '', self::$switching );
		if ( $point ) {
			self::record( 'theme', $point['label'], $point['undo'] );
		}
	}

	/**
	 * The restore point for an outside activation, or null. Pure.
	 *
	 * @param string $to       New stylesheet.
	 * @param string $old      Old stylesheet.
	 * @param string $template Old template.
	 * @param string $name     Old theme name.
	 * @param bool   $ours     Whether activate() is switching.
	 * @return array|null
	 */
	public static function outside_point( $to, $old, $template, $name, $ours ) {
		if ( $ours || ! in_array( $to, array( Library::THEME, Library::CHILD ), true ) || '' === $old || in_array( $old, array( Library::THEME, Library::CHILD ), true ) ) {
			return null;
		}
		return array(
			/* translators: %s: previous theme name. */
			'label' => sprintf( __( 'W87 Tema activated from Appearance > Themes (was %s)', 'w87-core' ), '' !== $name ? $name : $old ),
			'undo'  => array(
				'stylesheet' => $old,
				'template'   => '' !== $template ? $template : $old,
				'name'       => $name,
			),
		);
	}

	/**
	 * Every restore point, newest first.
	 *
	 * @return array[]
	 */
	public static function all() {
		$list = get_option( self::OPTION, array() );
		return is_array( $list ) ? array_values( array_filter( $list, 'is_array' ) ) : array();
	}

	/**
	 * Add a restore point. Pure apart from the option write.
	 *
	 * @param string $type  theme, kit, settings or part.
	 * @param string $label What happened, in plain words.
	 * @param array  $undo  What undo needs.
	 * @return string Restore point ID.
	 */
	public static function record( $type, $label, array $undo ) {
		$id   = substr( md5( uniqid( (string) wp_rand(), true ) ), 0, 12 );
		$list = self::push(
			self::all(),
			array(
				'id'    => $id,
				'type'  => in_array( $type, self::TYPES, true ) ? $type : 'theme',
				'label' => (string) $label,
				'time'  => time(),
				'user'  => get_current_user_id(),
				'undo'  => $undo,
				'done'  => false,
			)
		);
		update_option( self::OPTION, $list, false );
		return $id;
	}

	/**
	 * Add a point to the front of the list and keep the newest KEEP. Pure.
	 *
	 * @param array $points Points.
	 * @param array $point  New point.
	 * @return array
	 */
	public static function push( array $points, array $point ) {
		array_unshift( $points, $point );
		return array_slice( $points, 0, self::KEEP );
	}

	/**
	 * Find a point by ID. Pure.
	 *
	 * @param array  $points Points.
	 * @param string $id     ID.
	 * @return int Index, or -1.
	 */
	public static function find( array $points, $id ) {
		foreach ( $points as $i => $p ) {
			if ( isset( $p['id'] ) && $p['id'] === $id ) {
				return (int) $i;
			}
		}
		return -1;
	}

	/**
	 * The newest point of a type that has not been undone.
	 *
	 * @param string $type Type.
	 * @return array|null
	 */
	public static function latest( $type ) {
		foreach ( self::all() as $p ) {
			if ( $type === $p['type'] && empty( $p['done'] ) ) {
				return $p;
			}
		}
		return null;
	}

	/**
	 * Undo one restore point.
	 *
	 * @param string $id Restore point ID.
	 * @return true|\WP_Error
	 */
	public static function undo( $id ) {
		$list = self::all();
		$i    = self::find( $list, (string) $id );
		if ( $i < 0 || ! empty( $list[ $i ]['done'] ) ) {
			return new \WP_Error( 'w87_tema_undo', __( 'That restore point was already used or no longer exists.', 'w87-core' ) );
		}
		// A kit's later changes go back first, newest first: undoing a kit
		// also undoes its publish and the header and footer it set.
		foreach ( self::linked( $list, $i ) as $linked ) {
			$res = self::undo( $linked );
			if ( is_wp_error( $res ) ) {
				return $res;
			}
		}
		$list = self::all();
		$i    = self::find( $list, (string) $id );
		$p    = $list[ $i ];
		$u    = is_array( $p['undo'] ) ? $p['undo'] : array();
		$res  = true;
		switch ( $p['type'] ) {
			case 'theme':
				$res = self::undo_theme( $u );
				break;
			case 'kit':
				$res = Kits::undo( $u );
				break;
			case 'settings':
				$res = Settings::undo_publish() ? true : new \WP_Error( 'w87_tema_undo', __( 'There is no earlier settings version to go back to.', 'w87-core' ) );
				break;
			case 'part':
				$res = Sections::undo_assign( $u );
				break;
		}
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$list                 = self::all();
		$i                    = self::find( $list, (string) $id );
		$list[ $i ]['done']   = true;
		$list[ $i ]['undone'] = time();
		update_option( self::OPTION, $list, false );
		return true;
	}

	/**
	 * Restore points that belong to a kit point and came after it, still to be
	 * undone, newest first. Pure.
	 *
	 * Undoing an apply takes the kit's publish and its header and footer with
	 * it; undoing a publish takes its header and footer. A kit's header or
	 * footer is only taken when it is still the latest change to that area, so
	 * a header chosen later by hand is never overwritten.
	 *
	 * @param array $points Points, newest first.
	 * @param int   $at     Index of the point being undone.
	 * @return string[] Restore point IDs.
	 */
	public static function linked( array $points, $at ) {
		$p = isset( $points[ $at ] ) ? $points[ $at ] : null;
		if ( ! $p || 'kit' !== $p['type'] || empty( $p['undo']['kit'] ) ) {
			return array();
		}
		$kit     = (string) $p['undo']['kit'];
		$apply   = empty( $p['undo']['unpublish'] );
		$out     = array();
		$publish = array( (int) $p['time'] );
		$newer   = array_slice( $points, 0, $at );
		// Publish points of this kit (only when the apply itself is undone).
		foreach ( $newer as $q ) {
			if ( ! empty( $q['done'] ) || 'kit' !== $q['type'] || empty( $q['undo']['unpublish'] ) || ! isset( $q['undo']['kit'] ) || $kit !== $q['undo']['kit'] ) {
				continue;
			}
			if ( $apply ) {
				$out[ $q['id'] ] = true;
			}
			$publish[] = (int) $q['time'];
		}
		if ( ! $apply ) {
			$publish = array( (int) $p['time'] );
		}
		// The kit's header and footer: latest change to each area only.
		$seen = array();
		foreach ( $newer as $q ) {
			if ( 'part' !== $q['type'] || ! isset( $q['undo']['area'] ) ) {
				continue;
			}
			$area = (string) $q['undo']['area'];
			if ( isset( $seen[ $area ] ) ) {
				continue;
			}
			if ( ! empty( $q['done'] ) ) {
				continue;
			}
			$seen[ $area ] = true;
			$by            = isset( $q['undo']['by'] ) ? (string) $q['undo']['by'] : '';
			// Points saved before 0.17.6 have no "by": they were written in the
			// same request as the kit's publish point.
			$ours = '' !== $by ? 'kit:' . $kit === $by : in_array( (int) $q['time'], $publish, true );
			if ( $ours ) {
				$out[ $q['id'] ] = true;
			}
		}
		// Newest first, as they appear in the list.
		$ids = array();
		foreach ( $newer as $q ) {
			if ( isset( $out[ $q['id'] ] ) ) {
				$ids[] = $q['id'];
			}
		}
		return $ids;
	}

	/**
	 * Front page options that a theme switch or kit can change. Pure list.
	 *
	 * @return string[]
	 */
	public static function front_options() {
		return array( 'show_on_front', 'page_on_front', 'page_for_posts' );
	}

	/**
	 * Current front page options.
	 *
	 * @return array<string,mixed>
	 */
	public static function front_snapshot() {
		$out = array();
		foreach ( self::front_options() as $name ) {
			$out[ $name ] = get_option( $name );
		}
		return $out;
	}

	/**
	 * Put front page options back.
	 *
	 * @param array $snap From front_snapshot().
	 * @return void
	 */
	public static function front_restore( array $snap ) {
		foreach ( self::front_options() as $name ) {
			if ( array_key_exists( $name, $snap ) ) {
				update_option( $name, $snap[ $name ] );
			}
		}
	}

	/**
	 * Activate W87 Tema, explicitly and only from the Activate button. The
	 * theme that was active is kept as a restore point. WordPress keeps each
	 * theme's own customizer settings, so switching back restores them too.
	 *
	 * @return true|\WP_Error
	 */
	public static function activate() {
		$theme = wp_get_theme( Library::THEME );
		if ( ! $theme->exists() ) {
			return new \WP_Error( 'w87_tema_missing', __( 'W87 Tema is not installed. Upload the W87 Tema theme under Appearance > Themes first.', 'w87-core' ) );
		}
		if ( Library::is_active() ) {
			return new \WP_Error( 'w87_tema_active', __( 'W87 Tema is already the active theme.', 'w87-core' ) );
		}
		$errors = $theme->errors();
		if ( is_wp_error( $errors ) ) {
			return $errors;
		}
		$prev = wp_get_theme();
		self::record(
			'theme',
			/* translators: %s: previous theme name. */
			sprintf( __( 'Activated W87 Tema (was %s)', 'w87-core' ), $prev->get( 'Name' ) ),
			array(
				'stylesheet' => get_stylesheet(),
				'template'   => get_template(),
				'name'       => (string) $prev->get( 'Name' ),
				'front'      => self::front_snapshot(),
			)
		);
		self::$switching = true;
		switch_theme( Library::site_theme() );
		self::$switching = false;
		return true;
	}

	/**
	 * Switch back to the theme that was active before.
	 *
	 * @param array $u Undo data.
	 * @return true|\WP_Error
	 */
	private static function undo_theme( array $u ) {
		$sheet = isset( $u['stylesheet'] ) ? (string) $u['stylesheet'] : '';
		$theme = wp_get_theme( $sheet );
		if ( '' === $sheet || ! $theme->exists() ) {
			return new \WP_Error( 'w87_tema_undo', __( 'The previous theme is no longer installed, so W87 Tema cannot switch back to it.', 'w87-core' ) );
		}
		switch_theme( $sheet );
		if ( isset( $u['front'] ) && is_array( $u['front'] ) ) {
			self::front_restore( $u['front'] );
		}
		return true;
	}
}
