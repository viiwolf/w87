<?php
/**
 * Render callbacks for the built-in modules.
 *
 * @package W87Core
 */

namespace W87\Core\Modules\Builtin;

use W87\Core\Modules\Context;
use W87\Core\Permissions;
use W87\Core\Plugin;
use W87\Core\Products;
use W87\Core\Redirects;
use W87\Core\UI;

defined( 'ABSPATH' ) || exit;

/**
 * Each method prints one card body. All output is escaped.
 */
final class Cards {

	/**
	 * Plugin.
	 *
	 * @var Plugin
	 */
	private $plugin;

	/**
	 * Constructor.
	 *
	 * @param Plugin $plugin Plugin.
	 */
	public function __construct( Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Content counts.
	 *
	 * @param Context $context Context.
	 * @return void
	 */
	public function overview( Context $context ) {
		$c     = $this->plugin->stats()->content();
		$tiles = array(
			array(
				'icon'    => 'page',
				'key'     => 'pages',
				'value'   => $c['pages'],
				'label'   => __( 'Pages', 'w87-core' ),
				/* translators: %s: number of drafts. */
				'caption' => sprintf( _n( '%s draft', '%s drafts', $c['pages_draft'], 'w87-core' ), number_format_i18n( $c['pages_draft'] ) ),
				'url'     => $context->can( 'edit_pages' ) ? admin_url( 'edit.php?post_type=page' ) : '',
			),
			array(
				'icon'    => 'post',
				'key'     => 'posts',
				'value'   => $c['posts'],
				'label'   => __( 'Posts', 'w87-core' ),
				/* translators: %s: number of drafts. */
				'caption' => sprintf( _n( '%s draft', '%s drafts', $c['posts_draft'], 'w87-core' ), number_format_i18n( $c['posts_draft'] ) ),
				'url'     => $context->can( 'edit_posts' ) ? admin_url( 'edit.php' ) : '',
			),
			array(
				'icon'    => 'media',
				'key'     => 'media',
				'value'   => $c['media'],
				'label'   => __( 'Media', 'w87-core' ),
				'caption' => __( 'Files in the library', 'w87-core' ),
				'url'     => $context->can( 'upload_files' ) ? admin_url( 'upload.php' ) : '',
			),
		);
		if ( $context->is_studio() && $context->can( 'list_users' ) ) {
			$tiles[] = array(
				'icon'    => 'users',
				'key'     => 'users',
				'value'   => $this->plugin->stats()->users(),
				'label'   => __( 'Users', 'w87-core' ),
				'caption' => __( 'Accounts on this site', 'w87-core' ),
				'url'     => admin_url( 'users.php' ),
			);
		} else {
			$tiles[] = array(
				'icon'    => 'comment',
				'key'     => 'comments_pending',
				'value'   => $c['comments_pending'],
				'label'   => __( 'Comments', 'w87-core' ),
				'caption' => __( 'Waiting for approval', 'w87-core' ),
				'url'     => $context->can( 'moderate_comments' ) ? admin_url( 'edit-comments.php?comment_status=moderated' ) : '',
			);
		}
		echo '<div class="w87-stat-grid" data-w87-stats>';
		foreach ( $tiles as $tile ) {
			$tag  = $tile['url'] ? 'a' : 'div';
			$href = $tile['url'] ? ' href="' . esc_url( $tile['url'] ) . '"' : '';
			echo '<' . $tag . $href . ' class="w87-stat">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Tag is a fixed value, href escaped above.
			echo '<span class="w87-stat__icon">' . UI::icon( $tile['icon'] ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon SVG is a fixed internal string.
			echo '<strong class="w87-stat__value" data-w87-stat="' . esc_attr( $tile['key'] ) . '">' . esc_html( number_format_i18n( (int) $tile['value'] ) ) . '</strong>';
			echo '<span class="w87-stat__label">' . esc_html( $tile['label'] ) . '</span>';
			echo '<small class="w87-stat__caption">' . esc_html( $tile['caption'] ) . '</small>';
			echo '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed value.
		}
		echo '</div>';
	}

	/**
	 * W87 products.
	 *
	 * @param Context $context Context.
	 * @return void
	 */
	public function products( Context $context ) {
		unset( $context );
		$rows = array(
			array(
				'name'        => 'W87 Core',
				'description' => __( 'Command Center and shared services', 'w87-core' ),
				'status'      => Products::ACTIVE,
				'version'     => W87_CORE_VERSION,
			),
		);
		foreach ( $this->plugin->products()->detect() as $product ) {
			$rows[] = $product;
		}
		echo '<ul class="w87-list w87-list--products">';
		foreach ( $rows as $row ) {
			echo '<li class="w87-list__row">';
			echo '<span class="w87-list__main"><strong>' . esc_html( $row['name'] ) . '</strong><small>' . esc_html( $row['description'] ) . '</small></span>';
			if ( ! empty( $row['version'] ) ) {
				echo '<span class="w87-list__meta">' . esc_html( 'v' . $row['version'] ) . '</span>';
			}
			echo UI::chip( Products::status_label( $row['status'] ), self::product_tone( $row['status'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- UI::chip escapes.
			echo '</li>';
		}
		echo '</ul>';
		echo '<p class="w87-note">' . esc_html__( 'Products are detected from installed plugins and themes. W87 Core never installs or switches them on.', 'w87-core' ) . '</p>';
	}

	/**
	 * Chip tone for a product status.
	 *
	 * @param string $status Status.
	 * @return string
	 */
	private static function product_tone( $status ) {
		$map = array(
			Products::ACTIVE       => 'good',
			Products::INACTIVE     => 'warn',
			Products::NEEDS_UPDATE => 'warn',
			Products::PLANNED      => 'planned',
			Products::IN_CORE      => 'info',
		);
		return isset( $map[ $status ] ) ? $map[ $status ] : 'muted';
	}

	/**
	 * Performance placeholder. No numbers are shown until a real source exists.
	 *
	 * @param Context $context Context.
	 * @return void
	 */
	public function performance( Context $context ) {
		unset( $context );
		UI::empty_state(
			__( 'Not connected yet', 'w87-core' ),
			__( 'W87 Core does not collect visitor or speed data. This card will show real figures once Wolf 1987 monitoring is connected.', 'w87-core' ),
			'chart'
		);
	}

	/**
	 * System facts.
	 *
	 * @param Context $context Context.
	 * @return void
	 */
	public function system( Context $context ) {
		unset( $context );
		list( $first, $rest ) = \W87\Core\SystemInfo::split( $this->plugin->system_info()->items() );
		$this->system_rows( $first );
		if ( $rest ) {
			echo '<details class="w87-more"><summary>' . esc_html(
				sprintf(
					/* translators: %d: number of further checks */
					_n( 'Show %d more detail', 'Show %d more details', count( $rest ), 'w87-core' ),
					count( $rest )
				)
			) . '</summary>';
			$this->system_rows( $rest );
			echo '</details>';
		}
		echo '<p class="w87-note">' . esc_html__( 'Read-only. Nothing here changes settings or contacts other sites.', 'w87-core' ) . '</p>';
	}

	/**
	 * Diagnostics rows.
	 *
	 * @param array $items Items.
	 * @return void
	 */
	private function system_rows( array $items ) {
		echo '<ul class="w87-list w87-list--system">';
		foreach ( $items as $item ) {
			echo '<li class="w87-list__row w87-list__row--' . esc_attr( $item['key'] ) . '">';
			echo '<span class="w87-list__main"><span>' . esc_html( $item['label'] ) . '</span></span>';
			echo '<strong class="w87-list__value">' . esc_html( $item['value'] ) . '</strong>';
			echo UI::state_dot( $item['state'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup.
			echo '</li>';
		}
		echo '</ul>';
	}

	/**
	 * Integrations and background jobs.
	 *
	 * @param Context $context Context.
	 * @return void
	 */
	public function integrations( Context $context ) {
		unset( $context );
		$enabled = $this->plugin->profile()->value( 'integrations', array() );
		$rows    = $this->plugin->integrations()->report( is_array( $enabled ) ? $enabled : array() );
		echo '<ul class="w87-list w87-list--integrations">';
		foreach ( $rows as $row ) {
			if ( ! $row['enabled'] ) {
				$chip = UI::chip( __( 'Switched off', 'w87-core' ), 'muted' );
			} elseif ( $row['available'] ) {
				$chip = UI::chip( __( 'Detected', 'w87-core' ), 'good' === $row['state'] ? 'good' : 'warn' );
			} else {
				$chip = UI::chip( __( 'Not found', 'w87-core' ), 'muted' );
			}
			echo '<li class="w87-list__row">';
			echo '<span class="w87-list__main"><strong>' . esc_html( $row['label'] ) . '</strong><small>' . esc_html( $row['message'] ) . '</small></span>';
			if ( '' !== $row['version'] ) {
				echo '<span class="w87-list__meta">' . esc_html( 'v' . $row['version'] ) . '</span>';
			}
			echo $chip; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- UI::chip escapes.
			echo '</li>';
		}
		echo '</ul>';
		$jobs = $this->plugin->jobs()->summary();
		echo '<p class="w87-note">' . esc_html(
			sprintf(
				/* translators: 1: queued jobs, 2: failed jobs */
				__( 'Background jobs: %1$d waiting, %2$d failed.', 'w87-core' ),
				(int) $jobs['queued'] + (int) $jobs['running'],
				(int) $jobs['failed']
			)
		) . '</p>';
	}

	/**
	 * Updates and Site Health from WordPress's own checks.
	 *
	 * @param Context $context Context.
	 * @return void
	 */
	public function updates( Context $context ) {
		$updates = $this->plugin->stats()->updates();
		$health  = $this->plugin->stats()->site_health();
		$rows    = array(
			array( __( 'Plugin updates', 'w87-core' ), $updates['plugins'], 'plugins.php?plugin_status=upgrade' ),
			array( __( 'Theme updates', 'w87-core' ), $updates['themes'], 'themes.php' ),
			array( __( 'WordPress update', 'w87-core' ), $updates['core'], 'update-core.php' ),
		);
		echo '<ul class="w87-list">';
		foreach ( $rows as $row ) {
			$value = null === $row[1] ? __( 'Not checked yet', 'w87-core' ) : number_format_i18n( (int) $row[1] );
			echo '<li class="w87-list__row"><span class="w87-list__main"><span>' . esc_html( $row[0] ) . '</span></span>';
			if ( $context->can( 'update_plugins' ) || $context->can( 'update_core' ) ) {
				echo '<a class="w87-list__value" href="' . esc_url( admin_url( $row[2] ) ) . '">' . esc_html( $value ) . '</a>';
			} else {
				echo '<strong class="w87-list__value">' . esc_html( $value ) . '</strong>';
			}
			echo UI::state_dot( null === $row[1] ? 'info' : ( (int) $row[1] > 0 ? 'warn' : 'good' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup.
			echo '</li>';
		}
		echo '<li class="w87-list__row"><span class="w87-list__main"><span>' . esc_html__( 'Site Health', 'w87-core' ) . '</span></span>';
		if ( null === $health ) {
			echo '<a class="w87-list__value" href="' . esc_url( admin_url( 'site-health.php' ) ) . '">' . esc_html__( 'Not checked yet', 'w87-core' ) . '</a>';
			echo UI::state_dot( 'info' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup.
		} else {
			$text = sprintf(
				/* translators: 1: critical issues, 2: recommended improvements. */
				__( '%1$s critical, %2$s recommended', 'w87-core' ),
				number_format_i18n( $health['critical'] ),
				number_format_i18n( $health['recommended'] )
			);
			echo '<a class="w87-list__value" href="' . esc_url( admin_url( 'site-health.php' ) ) . '">' . esc_html( $text ) . '</a>';
			echo UI::state_dot( $health['critical'] > 0 ? 'bad' : ( $health['recommended'] > 0 ? 'warn' : 'good' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup.
		}
		echo '</li></ul>';
		if ( null !== $updates['checked'] ) {
			echo '<p class="w87-note">' . esc_html(
				sprintf(
					/* translators: %s: time since the last check, such as "3 hours". */
					__( 'WordPress last checked for updates %s ago.', 'w87-core' ),
					human_time_diff( (int) $updates['checked'] )
				)
			) . '</p>';
		}
	}

	/**
	 * The current user's drafts.
	 *
	 * @param Context $context Context.
	 * @return void
	 */
	public function my_drafts( Context $context ) {
		$drafts = $this->plugin->stats()->drafts_by( $context->user->ID, 5 );
		if ( ! $drafts ) {
			UI::empty_state( __( 'No drafts', 'w87-core' ), __( 'Pages and posts you save as drafts will appear here.', 'w87-core' ), 'post' );
			return;
		}
		echo '<ul class="w87-list">';
		foreach ( $drafts as $post ) {
			$title = get_the_title( $post );
			$link  = get_edit_post_link( $post->ID );
			echo '<li class="w87-list__row"><span class="w87-list__main">';
			if ( $link ) {
				echo '<a href="' . esc_url( $link ) . '"><strong>' . esc_html( '' !== $title ? $title : __( '(no title)', 'w87-core' ) ) . '</strong></a>';
			} else {
				echo '<strong>' . esc_html( '' !== $title ? $title : __( '(no title)', 'w87-core' ) ) . '</strong>';
			}
			echo '<small>' . esc_html( self::type_label( $post ) ) . '</small></span>';
			echo '<span class="w87-list__meta">' . esc_html( self::ago( $post ) ) . '</span></li>';
		}
		echo '</ul>';
	}

	/**
	 * Quick actions, each checked against the real user's capabilities.
	 *
	 * @param Context $context Context.
	 * @return void
	 */
	public function quick_actions( Context $context ) {
		$studio  = $context->is_studio();
		$actions = array(
			array( 'plus', __( 'New page', 'w87-core' ), admin_url( 'post-new.php?post_type=page' ), 'edit_pages', true ),
			array( 'post', __( 'New post', 'w87-core' ), admin_url( 'post-new.php' ), 'edit_posts', true ),
			array( 'media', __( 'Upload media', 'w87-core' ), admin_url( 'media-new.php' ), 'upload_files', true ),
			array( 'plugin', __( 'Manage plugins', 'w87-core' ), admin_url( 'plugins.php' ), 'activate_plugins', $studio ),
			array( 'health', __( 'Site Health', 'w87-core' ), admin_url( 'site-health.php' ), 'view_site_health_checks', $studio ),
			array( 'wordpress', __( 'Open WordPress Dashboard', 'w87-core' ), Redirects::native_dashboard_url(), 'read', true ),
			array( 'external', __( 'Visit website', 'w87-core' ), home_url( '/' ), 'read', true ),
		);
		echo '<ul class="w87-actions">';
		foreach ( $actions as $action ) {
			if ( ! $action[4] || ! $context->can( $action[3] ) ) {
				continue;
			}
			$external = 'external' === $action[0];
			echo '<li><a class="w87-action" href="' . esc_url( $action[2] ) . '"' . ( $external ? ' target="_blank" rel="noopener noreferrer"' : '' ) . '>';
			echo UI::icon( $action[0] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
			echo '<span>' . esc_html( $action[1] ) . '</span>';
			if ( $external ) {
				echo '<span class="screen-reader-text">' . esc_html__( '(opens in a new tab)', 'w87-core' ) . '</span>';
			}
			echo UI::icon( 'chevron' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
			echo '</a></li>';
		}
		echo '</ul>';
	}

	/**
	 * Recently changed pages and posts.
	 *
	 * @param Context $context Context.
	 * @return void
	 */
	public function recent_activity( Context $context ) {
		unset( $context );
		$posts = $this->plugin->stats()->recently_changed( 6 );
		if ( ! $posts ) {
			UI::empty_state( __( 'Nothing yet', 'w87-core' ), __( 'Changes to pages and posts will appear here.', 'w87-core' ), 'clock' );
			return;
		}
		echo '<ul class="w87-list w87-list--activity">';
		foreach ( $posts as $post ) {
			$title  = get_the_title( $post );
			$title  = '' !== $title ? $title : __( '(no title)', 'w87-core' );
			$link   = get_edit_post_link( $post->ID );
			$status = get_post_status_object( get_post_status( $post ) );
			$verb   = ( $post->post_date === $post->post_modified ) ? __( 'Created', 'w87-core' ) : __( 'Updated', 'w87-core' );
			echo '<li class="w87-list__row"><span class="w87-list__icon">' . UI::icon( 'page' === $post->post_type ? 'page' : 'post' ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
			echo '<span class="w87-list__main">';
			$text = $verb . ' ' . strtolower( self::type_label( $post ) ) . ': ' . $title;
			if ( $link ) {
				echo '<a href="' . esc_url( $link ) . '">' . esc_html( $text ) . '</a>';
			} else {
				echo '<span>' . esc_html( $text ) . '</span>';
			}
			if ( $status ) {
				echo '<small>' . esc_html( $status->label ) . '</small>';
			}
			echo '</span><span class="w87-list__meta">' . esc_html( self::ago( $post ) ) . '</span></li>';
		}
		echo '</ul>';
	}

	/**
	 * Support card.
	 *
	 * @param Context $context Context.
	 * @return void
	 */
	public function support( Context $context ) {
		$url  = apply_filters( 'w87_core_support_url', 'https://wolf1987.com/contact/', $context );
		$text = $context->is_studio()
			? __( 'Questions about W87 Core, modules or this site? Contact Wolf 1987.', 'w87-core' )
			: __( 'Your Wolf 1987 team looks after plugins, updates and settings for this site. Get in touch if you need a hand.', 'w87-core' );
		echo '<div class="w87-support">';
		echo '<img class="w87-support__badge" src="' . esc_url( UI::badge_url() ) . '" alt="" width="64" height="64" loading="lazy">';
		echo '<p>' . esc_html( $text ) . '</p>';
		if ( is_string( $url ) && '' !== $url ) {
			echo '<a class="w87-btn w87-btn--primary" href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Contact Wolf 1987', 'w87-core' ) . UI::icon( 'external' ) . '<span class="screen-reader-text">' . esc_html__( '(opens in a new tab)', 'w87-core' ) . '</span></a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		}
		echo '</div>';
	}

	/**
	 * Singular label of a post type.
	 *
	 * @param \WP_Post $post Post.
	 * @return string
	 */
	private static function type_label( $post ) {
		$type = get_post_type_object( $post->post_type );
		return $type ? (string) $type->labels->singular_name : (string) $post->post_type;
	}

	/**
	 * "5 minutes ago" for a post's last change.
	 *
	 * @param \WP_Post $post Post.
	 * @return string
	 */
	private static function ago( $post ) {
		$time = (int) get_post_timestamp( $post, 'modified' );
		if ( $time <= 0 ) {
			return '';
		}
		/* translators: %s: time difference, such as "5 minutes". */
		return sprintf( __( '%s ago', 'w87-core' ), human_time_diff( $time ) );
	}
}
