<?php
/**
 * Ready-made sections ("Start with a layout") and the starting tree for
 * each library item.
 *
 * @package W87Viza
 */

defined( 'ABSPATH' ) || exit;

/**
 * Layouts.
 */
final class W87_Viza_Layouts {

	/**
	 * A node.
	 *
	 * @param string       $type    Type.
	 * @param array        $atts    Attributes.
	 * @param array|string $inner   Children (containers) or content.
	 * @return array
	 */
	private static function n( $type, array $atts = array(), $inner = array() ) {
		return array(
			'type'     => $type,
			'atts'     => $atts,
			'content'  => is_string( $inner ) ? $inner : '',
			'children' => is_array( $inner ) ? $inner : array(),
		);
	}

	/**
	 * Ready-made sections: slug => [label, description, icon, tree].
	 *
	 * @return array<string,array>
	 */
	public static function sections() {
		$n = array( __CLASS__, 'n' );
		return array(
			'hero'         => array(
				__( 'Hero with call to action', 'w87-viza' ),
				__( 'Headline · supporting text · buttons', 'w87-viza' ),
				'sparkle',
				$n(
					'section',
					array( 'name' => __( 'Hero section', 'w87-viza' ), 'bg' => 'gradient', 'gradient' => 'midnight', 'pad_top' => '120', 'pad_bottom' => '120', 'gap' => '48' ),
					array(
						$n(
							'column',
							array( 'width' => '3/5', 'valign' => 'center' ),
							array(
								$n( 'heading', array( 'tag' => 'p', 'look' => 'eyebrow', 'color' => 'secondary', 'mb' => '16' ), __( 'A clearer way to build', 'w87-viza' ) ),
								$n( 'heading', array( 'tag' => 'h1', 'look' => 'display', 'mb' => '24' ), __( 'Your headline goes here.', 'w87-viza' ) ),
								$n( 'text', array( 'size' => '20', 'mb' => '32' ), '<p>' . __( 'One or two sentences on what you do and who it is for.', 'w87-viza' ) . '</p>' ),
								$n( 'button', array( 'label' => __( 'Get started', 'w87-viza' ), 'url' => '#', 'look' => 'primary', 'size' => 'lg', 'mb' => '0' ) ),
								$n( 'button', array( 'label' => __( 'Learn more', 'w87-viza' ), 'url' => '#', 'look' => 'light', 'size' => 'lg', 'arrow' => '0', 'mb' => '0' ) ),
							)
						),
						$n( 'column', array( 'width' => '2/5', 'valign' => 'center', 'text_align' => 'center' ), array( $n( 'icon', array( 'icon' => 'sparkle', 'size' => '160', 'color' => 'white', 'align' => 'center', 'css' => 'w87v-orb' ) ) ) ),
					)
				),
			),
			'features'     => array(
				__( 'Three feature columns', 'w87-viza' ),
				__( 'Heading · 3 cards · optional icons', 'w87-viza' ),
				'layers',
				$n(
					'section',
					array( 'name' => __( 'Features', 'w87-viza' ), 'bg' => 'color', 'bg_color' => 'white' ),
					array(
						$n( 'column', array( 'width' => '1/1' ), array( $n( 'heading', array( 'tag' => 'h2', 'mb' => '8' ), __( 'Everything you need, in one place.', 'w87-viza' ) ) ) ),
						$n( 'column', array( 'width' => '1/3' ), array( $n( 'card', array( 'title' => __( 'Build', 'w87-viza' ) ), '<p>' . __( 'Shape a page with ready-to-use sections.', 'w87-viza' ) . '</p>' ) ) ),
						$n( 'column', array( 'width' => '1/3' ), array( $n( 'card', array( 'title' => __( 'Manage', 'w87-viza' ) ), '<p>' . __( 'Keep the details organised as you go.', 'w87-viza' ) . '</p>' ) ) ),
						$n( 'column', array( 'width' => '1/3' ), array( $n( 'card', array( 'title' => __( 'Deliver', 'w87-viza' ) ), '<p>' . __( 'Preview clearly before you publish.', 'w87-viza' ) . '</p>' ) ) ),
					)
				),
			),
			'quote_image'   => array(
				__( 'Quote & image', 'w87-viza' ),
				__( 'Editorial layout · two columns', 'w87-viza' ),
				'quote',
				$n(
					'section',
					array( 'name' => __( 'Quote and image', 'w87-viza' ), 'gap' => '64' ),
					array(
						$n( 'column', array( 'width' => '1/2', 'valign' => 'center' ), array( $n( 'image', array( 'ratio' => '4-3', 'mb' => '0' ) ) ) ),
						$n(
							'column',
							array( 'width' => '1/2', 'valign' => 'center' ),
							array(
								$n( 'quote', array(), __( 'A short line that says what makes this work different.', 'w87-viza' ) ),
								$n( 'text', array( 'mb' => '0' ), '<p>' . __( 'Name, role', 'w87-viza' ) . '</p>' ),
							)
						),
					)
				),
			),
			'contact_strip' => array(
				__( 'Contact strip', 'w87-viza' ),
				__( 'Short message · contact button', 'w87-viza' ),
				'mail',
				$n(
					'section',
					array( 'name' => __( 'Contact strip', 'w87-viza' ), 'bg' => 'color', 'bg_color' => 'light', 'pad_top' => '56', 'pad_bottom' => '56', 'gap' => '32' ),
					array(
						$n( 'column', array( 'width' => '2/3', 'valign' => 'center' ), array( $n( 'heading', array( 'tag' => 'h3', 'mb' => '0' ), __( 'Have a project in mind? Let us talk.', 'w87-viza' ) ) ) ),
						$n( 'column', array( 'width' => '1/3', 'valign' => 'center', 'text_align' => 'right' ), array( $n( 'button', array( 'label' => __( 'Talk to us', 'w87-viza' ), 'url' => '#', 'look' => 'primary', 'mb' => '0' ) ) ) ),
					)
				),
			),
			'split'        => array(
				__( 'Text and image', 'w87-viza' ),
				__( 'Side by side', 'w87-viza' ),
				'image',
				$n(
					'section',
					array( 'name' => __( 'Text and image', 'w87-viza' ), 'gap' => '64' ),
					array(
						$n(
							'column',
							array( 'width' => '1/2', 'valign' => 'center' ),
							array(
								$n( 'heading', array( 'tag' => 'p', 'look' => 'eyebrow', 'color' => 'primary', 'mb' => '12' ), __( 'About us', 'w87-viza' ) ),
								$n( 'heading', array( 'tag' => 'h2' ), __( 'A heading for this part of the story', 'w87-viza' ) ),
								$n( 'text', array(), '<p>' . __( 'A few sentences that explain the point of this section. Keep it short and clear.', 'w87-viza' ) . '</p>' ),
								$n( 'button', array( 'label' => __( 'Read more', 'w87-viza' ), 'url' => '#', 'look' => 'outline' ) ),
							)
						),
						$n( 'column', array( 'width' => '1/2', 'valign' => 'center' ), array( $n( 'image', array( 'ratio' => '4-3', 'shadow' => '1', 'mb' => '0' ) ) ) ),
					)
				),
			),
			'testimonials' => array(
				__( 'Testimonials', 'w87-viza' ),
				__( 'Three client quotes', 'w87-viza' ),
				'chat',
				$n(
					'section',
					array( 'name' => __( 'Testimonials', 'w87-viza' ), 'bg' => 'color', 'bg_color' => 'light' ),
					array(
						$n( 'column', array( 'width' => '1/1', 'text_align' => 'center' ), array( $n( 'heading', array( 'tag' => 'h2', 'mb' => '8' ), __( 'What clients say', 'w87-viza' ) ) ) ),
						$n( 'column', array( 'width' => '1/3' ), array( $n( 'testimonial', array( 'look' => 'shadow' ), __( 'Clear, fast and the result speaks for itself.', 'w87-viza' ) ) ) ),
						$n( 'column', array( 'width' => '1/3' ), array( $n( 'testimonial', array( 'look' => 'shadow' ), __( 'They understood what we needed from the first call.', 'w87-viza' ) ) ) ),
						$n( 'column', array( 'width' => '1/3' ), array( $n( 'testimonial', array( 'look' => 'shadow' ), __( 'Our new site brings in more enquiries every week.', 'w87-viza' ) ) ) ),
					)
				),
			),
			'cta'          => array(
				__( 'Call to action', 'w87-viza' ),
				__( 'A bold band with a button', 'w87-viza' ),
				'rocket',
				$n(
					'section',
					array( 'name' => __( 'Call to action', 'w87-viza' ), 'bg' => 'gradient', 'gradient' => 'dawn', 'width' => 'narrow' ),
					array(
						$n(
							'column',
							array( 'width' => '1/1', 'text_align' => 'center' ),
							array(
								$n( 'heading', array( 'tag' => 'h2' ), __( 'Ready to start?', 'w87-viza' ) ),
								$n( 'text', array( 'mb' => '28' ), '<p>' . __( 'Tell us about your project and we will get back to you within a day.', 'w87-viza' ) . '</p>' ),
								$n( 'button', array( 'label' => __( 'Get in touch', 'w87-viza' ), 'url' => '#', 'look' => 'light', 'size' => 'lg', 'mb' => '0' ) ),
							)
						),
					)
				),
			),
			'contact'      => array(
				__( 'Contact', 'w87-viza' ),
				__( 'Details, form and map', 'w87-viza' ),
				'mail',
				$n(
					'section',
					array( 'name' => __( 'Contact', 'w87-viza' ), 'gap' => '48' ),
					array(
						$n(
							'column',
							array( 'width' => '2/5' ),
							array(
								$n( 'heading', array( 'tag' => 'h2' ), __( 'Get in touch', 'w87-viza' ) ),
								$n( 'text', array(), '<p>' . __( 'Write to us or call. We answer within one working day.', 'w87-viza' ) . '</p>' ),
								$n( 'form', array() ),
							)
						),
						$n( 'column', array( 'width' => '3/5' ), array( $n( 'map', array( 'address' => '', 'mb' => '0' ) ) ) ),
					)
				),
			),
		);
	}

	/**
	 * Starting trees for the library items that are more than one element.
	 *
	 * @return array<string,array>
	 */
	public static function starters() {
		$n = array( __CLASS__, 'n' );
		return array(
			'section' => $n( 'section', array(), array( $n( 'column', array( 'width' => '1/1' ), array( $n( 'heading', array( 'tag' => 'h2' ), __( 'Section title', 'w87-viza' ) ), $n( 'text', array(), '<p>' . __( 'Write something about this section.', 'w87-viza' ) . '</p>' ) ) ) ) ),
			'columns' => $n( 'section', array( 'name' => __( 'Columns', 'w87-viza' ) ), array( $n( 'column', array( 'width' => '1/2' ), array( $n( 'text', array(), '<p>' . __( 'Left column.', 'w87-viza' ) . '</p>' ) ) ), $n( 'column', array( 'width' => '1/2' ), array( $n( 'text', array(), '<p>' . __( 'Right column.', 'w87-viza' ) . '</p>' ) ) ) ) ),
		);
	}
}
