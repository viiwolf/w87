<?php
/**
 * Viza elements: what each one is, its settings, and how it is drawn.
 *
 * One definition serves everything: the editor builds its settings panel
 * from the fields here, saving cleans values with the field types, and the
 * same render code draws the page for visitors and in the editor (where
 * it only adds data-vz-* markers).
 *
 * Layout model, as in Avada: Section > Column > elements.
 *
 * @package W87Viza
 */

defined( 'ABSPATH' ) || exit;

/**
 * Elements.
 */
final class W87_Viza_Elements {

	/**
	 * Types that hold other elements.
	 */
	const CONTAINERS = array( 'section', 'column' );

	/**
	 * Column widths and their share of the row.
	 */
	const WIDTHS = array(
		'1/1' => 1,
		'5/6' => 0.8333,
		'3/4' => 0.75,
		'2/3' => 0.6667,
		'3/5' => 0.6,
		'1/2' => 0.5,
		'2/5' => 0.4,
		'1/3' => 0.3333,
		'1/4' => 0.25,
		'1/6' => 0.1667,
	);

	/**
	 * Palette: slug => fallback colour. The theme (W87 Tema with W87 Noto)
	 * supplies the real values through its preset variables.
	 */
	const PALETTE = array(
		'primary'   => '#c90078',
		'secondary' => '#008fe0',
		'accent'    => '#f84db3',
		'highlight' => '#ffc857',
		'deep'      => '#09132f',
		'night'     => '#070d22',
		'ink'       => '#2a3352',
		'purple'    => '#7751aa',
		'lavender'  => '#e9e5f5',
		'light'     => '#f3f0fa',
		'white'     => '#ffffff',
	);

	/**
	 * Dark palette colours (light text goes on them).
	 */
	const DARK = array( 'primary', 'deep', 'night', 'ink', 'purple', 'secondary' );

	/**
	 * Gradients: slug => CSS.
	 */
	const GRADIENTS = array(
		'night-glow' => 'var(--wp--preset--gradient--night-glow, radial-gradient(120% 90% at 78% 38%, #3a1a5e 0%, #170f3a 38%, #070d22 70%))',
		'dawn'       => 'var(--wp--preset--gradient--dawn, linear-gradient(100deg, #1a1240 0%, #4a2a7e 45%, #a0277f 80%, #e0559b 100%))',
		'midnight'   => 'radial-gradient(90% 120% at 75% 45%, #1d2d6b 0%, #101a45 45%, #0a1130 100%)',
		'brand'      => 'linear-gradient(120deg, var(--wp--preset--color--deep, #09132f) 0%, var(--wp--preset--color--primary, #c90078) 100%)',
		'lavender'   => 'var(--wp--preset--gradient--lavender-fade, linear-gradient(180deg, #f9f8fc 0%, #e9e5f5 100%))',
	);

	/**
	 * Every element: label, library group, description, and fields.
	 *
	 * Field: key => [ type, label, tab (content|style|layout), group, default, extra ].
	 * Types: text, textarea, rich, select, color, range, image, url, toggle,
	 * icon, columns, gradient.
	 *
	 * @return array<string,array>
	 */
	public static function all() {
		static $all = null;
		if ( null !== $all ) {
			return $all;
		}
		$align  = array( 'left' => __( 'Left', 'w87-viza' ), 'center' => __( 'Center', 'w87-viza' ), 'right' => __( 'Right', 'w87-viza' ) );
		$common = self::common();
		$all    = array(
			'section'     => array(
				'label'  => __( 'Section', 'w87-viza' ),
				'desc'   => __( 'Full-width area', 'w87-viza' ),
				'icon'   => 'section',
				'group'  => 'layout',
				'fields' => array_merge(
					array(
						'name'          => array( 'text', __( 'Section name', 'w87-viza' ), 'content', '', '', array( 'help' => __( 'Shown in the Outline, for example "Hero section".', 'w87-viza' ) ) ),
						'bg'            => array( 'select', __( 'Background', 'w87-viza' ), 'style', __( 'Background & media', 'w87-viza' ), 'none', array( 'options' => array( 'none' => __( 'None', 'w87-viza' ), 'color' => __( 'Colour', 'w87-viza' ), 'gradient' => __( 'Gradient', 'w87-viza' ), 'image' => __( 'Image', 'w87-viza' ) ) ) ),
						'bg_color'      => array( 'color', __( 'Colour', 'w87-viza' ), 'style', __( 'Background & media', 'w87-viza' ), 'light', array( 'show' => array( 'bg' => 'color' ) ) ),
						'gradient'      => array( 'gradient', __( 'Gradient', 'w87-viza' ), 'style', __( 'Background & media', 'w87-viza' ), 'midnight', array( 'show' => array( 'bg' => 'gradient' ) ) ),
						'bg_image'      => array( 'image', __( 'Image', 'w87-viza' ), 'style', __( 'Background & media', 'w87-viza' ), '', array( 'show' => array( 'bg' => 'image' ) ) ),
						'bg_position'   => array( 'select', __( 'Image position', 'w87-viza' ), 'style', __( 'Background & media', 'w87-viza' ), 'center', array( 'show' => array( 'bg' => 'image' ), 'options' => array( 'center' => __( 'Center', 'w87-viza' ), 'top' => __( 'Top', 'w87-viza' ), 'bottom' => __( 'Bottom', 'w87-viza' ) ) ) ),
						'overlay'       => array( 'range', __( 'Overlay', 'w87-viza' ), 'style', __( 'Background & media', 'w87-viza' ), '0', array( 'min' => 0, 'max' => 90, 'step' => 5, 'unit' => '%', 'show' => array( 'bg' => 'image' ) ) ),
						'overlay_style' => array( 'select', __( 'Overlay shape', 'w87-viza' ), 'style', __( 'Background & media', 'w87-viza' ), 'solid', array( 'show' => array( 'bg' => 'image' ), 'options' => array( 'solid' => __( 'Even', 'w87-viza' ), 'fade' => __( 'Fade from the left', 'w87-viza' ), 'fade-right' => __( 'Fade from the right', 'w87-viza' ) ) ) ),
						'overlay_color' => array( 'color', __( 'Overlay colour', 'w87-viza' ), 'style', __( 'Background & media', 'w87-viza' ), 'night', array( 'show' => array( 'bg' => 'image' ) ) ),
						'text_color'    => array( 'select', __( 'Text colour', 'w87-viza' ), 'style', __( 'Background & media', 'w87-viza' ), 'auto', array( 'options' => array( 'auto' => __( 'Automatic', 'w87-viza' ), 'dark' => __( 'Dark', 'w87-viza' ), 'light' => __( 'Light', 'w87-viza' ) ) ) ),
						'columns'       => array( 'columns', __( 'Columns', 'w87-viza' ), 'layout', __( 'Columns', 'w87-viza' ), '' ),
						'width'         => array( 'select', __( 'Content width', 'w87-viza' ), 'layout', __( 'Size', 'w87-viza' ), 'contained', array( 'options' => array( 'narrow' => __( 'Narrow', 'w87-viza' ), 'contained' => __( 'Contained', 'w87-viza' ), 'wide' => __( 'Wide', 'w87-viza' ), 'full' => __( 'Full width', 'w87-viza' ) ) ) ),
						'min_height'    => array( 'range', __( 'Minimum height', 'w87-viza' ), 'layout', __( 'Size', 'w87-viza' ), '0', array( 'min' => 0, 'max' => 100, 'step' => 5, 'unit' => 'vh' ) ),
						'valign'        => array( 'select', __( 'Vertical alignment', 'w87-viza' ), 'layout', __( 'Size', 'w87-viza' ), 'center', array( 'options' => array( 'start' => __( 'Top', 'w87-viza' ), 'center' => __( 'Middle', 'w87-viza' ), 'end' => __( 'Bottom', 'w87-viza' ) ) ) ),
						'pad_top'       => array( 'range', __( 'Space above', 'w87-viza' ), 'layout', __( 'Spacing', 'w87-viza' ), '80', array( 'min' => 0, 'max' => 240, 'step' => 8, 'unit' => 'px' ) ),
						'pad_bottom'    => array( 'range', __( 'Space below', 'w87-viza' ), 'layout', __( 'Spacing', 'w87-viza' ), '80', array( 'min' => 0, 'max' => 240, 'step' => 8, 'unit' => 'px' ) ),
						'gap'           => array( 'range', __( 'Space between columns', 'w87-viza' ), 'layout', __( 'Spacing', 'w87-viza' ), '32', array( 'min' => 0, 'max' => 96, 'step' => 4, 'unit' => 'px' ) ),
					),
					self::advanced()
				),
			),
			'column'      => array(
				'label'  => __( 'Column', 'w87-viza' ),
				'desc'   => __( 'Part of a section', 'w87-viza' ),
				'icon'   => 'columns',
				'group'  => 'hidden',
				'fields' => array_merge(
					array(
						'width'      => array( 'select', __( 'Width', 'w87-viza' ), 'layout', __( 'Size', 'w87-viza' ), '1/1', array( 'options' => array_combine( array_keys( self::WIDTHS ), array_keys( self::WIDTHS ) ) ) ),
						'valign'     => array( 'select', __( 'Vertical alignment', 'w87-viza' ), 'layout', __( 'Size', 'w87-viza' ), 'start', array( 'options' => array( 'start' => __( 'Top', 'w87-viza' ), 'center' => __( 'Middle', 'w87-viza' ), 'end' => __( 'Bottom', 'w87-viza' ) ) ) ),
						'text_align' => array( 'select', __( 'Text alignment', 'w87-viza' ), 'layout', __( 'Size', 'w87-viza' ), 'left', array( 'options' => $align ) ),
						'padding'    => array( 'range', __( 'Inner space', 'w87-viza' ), 'layout', __( 'Spacing', 'w87-viza' ), '0', array( 'min' => 0, 'max' => 80, 'step' => 4, 'unit' => 'px' ) ),
						'bg_color'   => array( 'color', __( 'Background', 'w87-viza' ), 'style', __( 'Background & media', 'w87-viza' ), '' ),
						'radius'     => array( 'range', __( 'Rounded corners', 'w87-viza' ), 'style', __( 'Background & media', 'w87-viza' ), '0', array( 'min' => 0, 'max' => 40, 'step' => 2, 'unit' => 'px' ) ),
					),
					self::advanced()
				),
			),
			'heading'     => array(
				'label'  => __( 'Heading', 'w87-viza' ),
				'desc'   => __( 'Text element', 'w87-viza' ),
				'icon'   => 'heading',
				'group'  => 'start',
				'text'   => 'content',
				'fields' => array_merge(
					array(
						'content' => array( 'textarea', __( 'Heading', 'w87-viza' ), 'content', '', __( 'Your heading', 'w87-viza' ), array( 'plain' => true ) ),
						'tag'     => array( 'select', __( 'Level', 'w87-viza' ), 'content', '', 'h2', array( 'options' => array( 'h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'p' => __( 'Paragraph', 'w87-viza' ) ) ) ),
						'look'    => array( 'select', __( 'Look', 'w87-viza' ), 'style', __( 'Text', 'w87-viza' ), 'normal', array( 'options' => array( 'normal' => __( 'Normal', 'w87-viza' ), 'display' => __( 'Display (large)', 'w87-viza' ), 'eyebrow' => __( 'Eyebrow (small caps)', 'w87-viza' ), 'eyebrow-lines' => __( 'Eyebrow with lines', 'w87-viza' ), 'bar' => __( 'With a bar on the left', 'w87-viza' ), 'rule' => __( 'With a short line above', 'w87-viza' ) ) ) ),
						'color'   => array( 'color', __( 'Colour', 'w87-viza' ), 'style', __( 'Text', 'w87-viza' ), '' ),
						'size'    => array( 'range', __( 'Size', 'w87-viza' ), 'style', __( 'Text', 'w87-viza' ), '0', array( 'min' => 0, 'max' => 120, 'step' => 2, 'unit' => 'px', 'zero' => __( 'Theme size', 'w87-viza' ) ) ),
						'align'   => array( 'select', __( 'Alignment', 'w87-viza' ), 'style', __( 'Text', 'w87-viza' ), '', array( 'options' => array_merge( array( '' => __( 'As the column', 'w87-viza' ) ), $align ) ) ),
					),
					$common
				),
			),
			'text'        => array(
				'label'  => __( 'Text', 'w87-viza' ),
				'desc'   => __( 'Paragraphs', 'w87-viza' ),
				'icon'   => 'text',
				'group'  => 'more',
				'text'   => 'content',
				'fields' => array_merge(
					array(
						'content' => array( 'rich', __( 'Text', 'w87-viza' ), 'content', '', '<p>' . __( 'Write something here.', 'w87-viza' ) . '</p>' ),
						'color'   => array( 'color', __( 'Colour', 'w87-viza' ), 'style', __( 'Text', 'w87-viza' ), '' ),
						'size'    => array( 'range', __( 'Size', 'w87-viza' ), 'style', __( 'Text', 'w87-viza' ), '0', array( 'min' => 0, 'max' => 40, 'step' => 1, 'unit' => 'px', 'zero' => __( 'Theme size', 'w87-viza' ) ) ),
						'align'   => array( 'select', __( 'Alignment', 'w87-viza' ), 'style', __( 'Text', 'w87-viza' ), '', array( 'options' => array_merge( array( '' => __( 'As the column', 'w87-viza' ) ), $align ) ) ),
					),
					$common
				),
			),
			'button'      => array(
				'label'  => __( 'Button', 'w87-viza' ),
				'desc'   => __( 'Call to action', 'w87-viza' ),
				'icon'   => 'button',
				'group'  => 'start',
				'fields' => array_merge(
					array(
						'label'   => array( 'text', __( 'Label', 'w87-viza' ), 'content', '', __( 'Get started', 'w87-viza' ), array( 'inline' => true ) ),
						'url'     => array( 'url', __( 'Link', 'w87-viza' ), 'content', '', '#' ),
						'new_tab' => array( 'toggle', __( 'Open in a new tab', 'w87-viza' ), 'content', '', '' ),
						'look'    => array( 'select', __( 'Style', 'w87-viza' ), 'style', __( 'Button', 'w87-viza' ), 'primary', array( 'options' => array( 'primary' => __( 'Primary', 'w87-viza' ), 'outline' => __( 'Outline', 'w87-viza' ), 'light' => __( 'Light', 'w87-viza' ), 'link' => __( 'Text link', 'w87-viza' ) ) ) ),
						'size'    => array( 'select', __( 'Size', 'w87-viza' ), 'style', __( 'Button', 'w87-viza' ), 'md', array( 'options' => array( 'sm' => __( 'Small', 'w87-viza' ), 'md' => __( 'Medium', 'w87-viza' ), 'lg' => __( 'Large', 'w87-viza' ) ) ) ),
						'arrow'   => array( 'toggle', __( 'Arrow after the label', 'w87-viza' ), 'style', __( 'Button', 'w87-viza' ), '1' ),
						'full'    => array( 'toggle', __( 'Full width', 'w87-viza' ), 'layout', __( 'Size', 'w87-viza' ), '' ),
					),
					$common
				),
			),
			'menu'        => array(
				'label'  => __( 'Menu', 'w87-viza' ),
				'desc'   => __( 'Site header with logo and menu', 'w87-viza' ),
				'icon'   => 'menu',
				'group'  => 'more',
				'fields' => array_merge(
					array(
						'menu'    => array( 'select', __( 'Menu', 'w87-viza' ), 'content', '', '', array( 'options' => self::menu_options() ) ),
						'logo'    => array( 'toggle', __( 'Show the logo', 'w87-viza' ), 'content', '', '1', array( 'help' => __( 'The site logo, or the site name when there is none.', 'w87-viza' ) ) ),
						'button'  => array( 'text', __( 'Button', 'w87-viza' ), 'content', '', '', array( 'help' => __( 'Optional. A button at the end of the menu, for example "Contact us".', 'w87-viza' ) ) ),
						'url'     => array( 'url', __( 'Button link', 'w87-viza' ), 'content', '', '' ),
						'sticky'  => array( 'toggle', __( 'Stays on top while scrolling', 'w87-viza' ), 'style', __( 'Behaviour', 'w87-viza' ), '1', array( 'help' => __( 'Keeps the whole section with this menu at the top of the screen.', 'w87-viza' ) ) ),
						'phone'   => array( 'select', __( 'Menu on phones', 'w87-viza' ), 'style', __( 'Behaviour', 'w87-viza' ), 'fullscreen', array( 'options' => array( 'fullscreen' => __( 'Full screen', 'w87-viza' ), 'dropdown' => __( 'Simple list', 'w87-viza' ) ) ) ),
						'tone'    => array( 'select', __( 'Colours', 'w87-viza' ), 'style', __( 'Behaviour', 'w87-viza' ), 'light', array( 'options' => array( 'light' => __( 'Dark text on light', 'w87-viza' ), 'dark' => __( 'White text on dark', 'w87-viza' ) ) ) ),
					),
					$common
				),
			),
			'image'       => array(
				'label'  => __( 'Image', 'w87-viza' ),
				'desc'   => __( 'Photo or artwork', 'w87-viza' ),
				'icon'   => 'image',
				'group'  => 'start',
				'fields' => array_merge(
					array(
						'image'  => array( 'image', __( 'Image', 'w87-viza' ), 'content', '', '' ),
						'alt'    => array( 'text', __( 'Alt text', 'w87-viza' ), 'content', '', '', array( 'help' => __( 'Describes the image for people who cannot see it.', 'w87-viza' ) ) ),
						'url'    => array( 'url', __( 'Link', 'w87-viza' ), 'content', '', '' ),
						'ratio'  => array( 'select', __( 'Shape', 'w87-viza' ), 'style', __( 'Image', 'w87-viza' ), 'auto', array( 'options' => array( 'auto' => __( 'Original', 'w87-viza' ), '1-1' => '1:1', '4-3' => '4:3', '16-9' => '16:9', '3-4' => '3:4' ) ) ),
						'radius' => array( 'range', __( 'Rounded corners', 'w87-viza' ), 'style', __( 'Image', 'w87-viza' ), '14', array( 'min' => 0, 'max' => 60, 'step' => 2, 'unit' => 'px' ) ),
						'shadow' => array( 'toggle', __( 'Shadow', 'w87-viza' ), 'style', __( 'Image', 'w87-viza' ), '' ),
						'width'  => array( 'range', __( 'Width', 'w87-viza' ), 'layout', __( 'Size', 'w87-viza' ), '100', array( 'min' => 10, 'max' => 100, 'step' => 5, 'unit' => '%' ) ),
					),
					$common
				),
			),
			'card'        => array(
				'label'  => __( 'Card', 'w87-viza' ),
				'desc'   => __( 'Reusable content', 'w87-viza' ),
				'icon'   => 'card',
				'group'  => 'start',
				'text'   => 'content',
				'fields' => array_merge(
					array(
						'title'   => array( 'text', __( 'Title', 'w87-viza' ), 'content', '', __( 'Card title', 'w87-viza' ), array( 'inline' => true ) ),
						'content' => array( 'rich', __( 'Text', 'w87-viza' ), 'content', '', '<p>' . __( 'A short line about this.', 'w87-viza' ) . '</p>' ),
						'media'   => array( 'select', __( 'Show', 'w87-viza' ), 'content', __( 'Icon or image', 'w87-viza' ), 'none', array( 'options' => array( 'none' => __( 'Nothing', 'w87-viza' ), 'icon' => __( 'Icon', 'w87-viza' ), 'image' => __( 'Image', 'w87-viza' ) ) ) ),
						'icon'    => array( 'icon', __( 'Icon', 'w87-viza' ), 'content', __( 'Icon or image', 'w87-viza' ), 'star', array( 'show' => array( 'media' => 'icon' ) ) ),
						'image'   => array( 'image', __( 'Image', 'w87-viza' ), 'content', __( 'Icon or image', 'w87-viza' ), '', array( 'show' => array( 'media' => 'image' ) ) ),
						'url'     => array( 'url', __( 'Link', 'w87-viza' ), 'content', '', '' ),
						'look'    => array( 'select', __( 'Style', 'w87-viza' ), 'style', __( 'Card', 'w87-viza' ), 'outline', array( 'options' => array( 'outline' => __( 'Outline', 'w87-viza' ), 'shadow' => __( 'Shadow', 'w87-viza' ), 'tint' => __( 'Tinted', 'w87-viza' ), 'dark' => __( 'Dark', 'w87-viza' ), 'profile' => __( 'Profile (round photo)', 'w87-viza' ), 'feature' => __( 'Photo header', 'w87-viza' ) ) ) ),
						'accent'  => array( 'color', __( 'Title colour', 'w87-viza' ), 'style', __( 'Card', 'w87-viza' ), 'primary' ),
						'align'   => array( 'select', __( 'Alignment', 'w87-viza' ), 'style', __( 'Card', 'w87-viza' ), 'left', array( 'options' => $align ) ),
					),
					$common
				),
			),
			'icon'        => array(
				'label'  => __( 'Icon', 'w87-viza' ),
				'desc'   => __( 'A line icon', 'w87-viza' ),
				'icon'   => 'star',
				'group'  => 'more',
				'fields' => array_merge(
					array(
						'icon'  => array( 'icon', __( 'Icon', 'w87-viza' ), 'content', '', 'star' ),
						'size'  => array( 'range', __( 'Size', 'w87-viza' ), 'style', __( 'Icon', 'w87-viza' ), '48', array( 'min' => 16, 'max' => 160, 'step' => 4, 'unit' => 'px' ) ),
						'color' => array( 'color', __( 'Colour', 'w87-viza' ), 'style', __( 'Icon', 'w87-viza' ), 'primary' ),
						'align' => array( 'select', __( 'Alignment', 'w87-viza' ), 'style', __( 'Icon', 'w87-viza' ), '', array( 'options' => array_merge( array( '' => __( 'As the column', 'w87-viza' ) ), $align ) ) ),
					),
					$common
				),
			),
			'video'       => array(
				'label'  => __( 'Video', 'w87-viza' ),
				'desc'   => __( 'YouTube or Vimeo', 'w87-viza' ),
				'icon'   => 'video',
				'group'  => 'more',
				'fields' => array_merge(
					array(
						'url'    => array( 'url', __( 'Video link', 'w87-viza' ), 'content', '', '', array( 'help' => __( 'Paste a YouTube or Vimeo link.', 'w87-viza' ) ) ),
						'radius' => array( 'range', __( 'Rounded corners', 'w87-viza' ), 'style', __( 'Video', 'w87-viza' ), '14', array( 'min' => 0, 'max' => 40, 'step' => 2, 'unit' => 'px' ) ),
					),
					$common
				),
			),
			'quote'       => array(
				'label'  => __( 'Quote', 'w87-viza' ),
				'desc'   => __( 'A pull quote', 'w87-viza' ),
				'icon'   => 'quote',
				'group'  => 'more',
				'text'   => 'content',
				'fields' => array_merge(
					array(
						'content' => array( 'textarea', __( 'Quote', 'w87-viza' ), 'content', '', __( 'A sentence worth repeating.', 'w87-viza' ), array( 'plain' => true ) ),
						'cite'    => array( 'text', __( 'Who said it', 'w87-viza' ), 'content', '', '', array( 'inline' => true ) ),
						'color'   => array( 'color', __( 'Accent', 'w87-viza' ), 'style', __( 'Quote', 'w87-viza' ), 'primary' ),
					),
					$common
				),
			),
			'testimonial' => array(
				'label'  => __( 'Testimonial', 'w87-viza' ),
				'desc'   => __( 'A client says', 'w87-viza' ),
				'icon'   => 'chat',
				'group'  => 'more',
				'text'   => 'content',
				'fields' => array_merge(
					array(
						'content' => array( 'textarea', __( 'Quote', 'w87-viza' ), 'content', '', __( 'Working with them was the best decision we made this year.', 'w87-viza' ), array( 'plain' => true ) ),
						'name'    => array( 'text', __( 'Name', 'w87-viza' ), 'content', '', __( 'Client name', 'w87-viza' ), array( 'inline' => true ) ),
						'role'    => array( 'text', __( 'Role or company', 'w87-viza' ), 'content', '', __( 'Role, Company', 'w87-viza' ), array( 'inline' => true ) ),
						'photo'   => array( 'image', __( 'Photo', 'w87-viza' ), 'content', '', '' ),
						'rating'  => array( 'range', __( 'Stars', 'w87-viza' ), 'content', '', '5', array( 'min' => 0, 'max' => 5, 'step' => 1, 'zero' => __( 'No stars', 'w87-viza' ) ) ),
						'look'    => array( 'select', __( 'Style', 'w87-viza' ), 'style', __( 'Card', 'w87-viza' ), 'outline', array( 'options' => array( 'outline' => __( 'Outline', 'w87-viza' ), 'shadow' => __( 'Shadow', 'w87-viza' ), 'tint' => __( 'Tinted', 'w87-viza' ), 'dark' => __( 'Dark', 'w87-viza' ) ) ) ),
					),
					$common
				),
			),
			'spacer'      => array(
				'label'  => __( 'Spacer', 'w87-viza' ),
				'desc'   => __( 'Empty space', 'w87-viza' ),
				'icon'   => 'spacer',
				'group'  => 'more',
				'fields' => array(
					'height'      => array( 'range', __( 'Height', 'w87-viza' ), 'layout', __( 'Size', 'w87-viza' ), '40', array( 'min' => 8, 'max' => 240, 'step' => 8, 'unit' => 'px' ) ),
					'hide_mobile' => array( 'toggle', __( 'Hide on phones', 'w87-viza' ), 'layout', __( 'Advanced', 'w87-viza' ), '' ),
				),
			),
			'divider'     => array(
				'label'  => __( 'Divider', 'w87-viza' ),
				'desc'   => __( 'A line', 'w87-viza' ),
				'icon'   => 'divider',
				'group'  => 'more',
				'fields' => array_merge(
					array(
						'color'  => array( 'color', __( 'Colour', 'w87-viza' ), 'style', __( 'Line', 'w87-viza' ), '' ),
						'width'  => array( 'range', __( 'Length', 'w87-viza' ), 'style', __( 'Line', 'w87-viza' ), '100', array( 'min' => 5, 'max' => 100, 'step' => 5, 'unit' => '%' ) ),
						'weight' => array( 'range', __( 'Thickness', 'w87-viza' ), 'style', __( 'Line', 'w87-viza' ), '1', array( 'min' => 1, 'max' => 8, 'step' => 1, 'unit' => 'px' ) ),
					),
					$common
				),
			),
			'form'        => array(
				'label'  => __( 'Form', 'w87-viza' ),
				'desc'   => __( 'Contact form', 'w87-viza' ),
				'icon'   => 'mail',
				'group'  => 'more',
				'fields' => array_merge(
					array(
						'to'            => array( 'text', __( 'Send messages to', 'w87-viza' ), 'content', __( 'Built-in form', 'w87-viza' ), '', array( 'help' => __( 'An email address. Leave empty to use the site\'s admin email. Every message is also kept under Messages in the dashboard.', 'w87-viza' ) ) ),
						'subject'       => array( 'text', __( 'Email subject', 'w87-viza' ), 'content', __( 'Built-in form', 'w87-viza' ), __( 'New message from your website', 'w87-viza' ) ),
						'button'        => array( 'text', __( 'Button label', 'w87-viza' ), 'content', __( 'Built-in form', 'w87-viza' ), __( 'Send message', 'w87-viza' ) ),
						'success'       => array( 'textarea', __( 'Thank-you message', 'w87-viza' ), 'content', __( 'Built-in form', 'w87-viza' ), __( 'Thank you. Your message has been sent and we will be in touch soon.', 'w87-viza' ) ),
						'phone'         => array( 'toggle', __( 'Ask for a phone number', 'w87-viza' ), 'content', __( 'Fields', 'w87-viza' ), '1' ),
						'company'       => array( 'toggle', __( 'Ask for a company', 'w87-viza' ), 'content', __( 'Fields', 'w87-viza' ), '' ),
						'label_name'    => array( 'text', __( 'Name label', 'w87-viza' ), 'content', __( 'Fields', 'w87-viza' ), __( 'Name', 'w87-viza' ) ),
						'label_email'   => array( 'text', __( 'Email label', 'w87-viza' ), 'content', __( 'Fields', 'w87-viza' ), __( 'Email', 'w87-viza' ) ),
						'label_phone'   => array( 'text', __( 'Phone label', 'w87-viza' ), 'content', __( 'Fields', 'w87-viza' ), __( 'Phone', 'w87-viza' ), array( 'show' => array( 'phone' => '1' ) ) ),
						'label_company' => array( 'text', __( 'Company label', 'w87-viza' ), 'content', __( 'Fields', 'w87-viza' ), __( 'Company', 'w87-viza' ), array( 'show' => array( 'company' => '1' ) ) ),
						'label_message' => array( 'text', __( 'Message label', 'w87-viza' ), 'content', __( 'Fields', 'w87-viza' ), __( 'Message', 'w87-viza' ) ),
						'check'         => array( 'toggle', __( 'Human check (a small sum)', 'w87-viza' ), 'content', __( 'Fields', 'w87-viza' ), '1' ),
						'label_check'   => array( 'text', __( 'Human check label', 'w87-viza' ), 'content', __( 'Fields', 'w87-viza' ), __( 'Human check', 'w87-viza' ), array( 'show' => array( 'check' => '1' ) ) ),
						'shortcode'     => array( 'text', __( 'Use a form plugin instead', 'w87-viza' ), 'content', __( 'Form plugin', 'w87-viza' ), '', array( 'help' => __( 'Optional. Paste a form plugin\'s shortcode, for example [contact-form-7 id="34"], to show that form in place of the built-in one.', 'w87-viza' ) ) ),
					),
					$common
				),
			),
			'map'         => array(
				'label'  => __( 'Map', 'w87-viza' ),
				'desc'   => __( 'An address', 'w87-viza' ),
				'icon'   => 'pin',
				'group'  => 'more',
				'fields' => array_merge(
					array(
						'address' => array( 'text', __( 'Address', 'w87-viza' ), 'content', '', '' ),
						'zoom'    => array( 'range', __( 'Zoom', 'w87-viza' ), 'content', '', '14', array( 'min' => 3, 'max' => 20, 'step' => 1 ) ),
						'height'  => array( 'range', __( 'Height', 'w87-viza' ), 'layout', __( 'Size', 'w87-viza' ), '400', array( 'min' => 200, 'max' => 800, 'step' => 20, 'unit' => 'px' ) ),
						'radius'  => array( 'range', __( 'Rounded corners', 'w87-viza' ), 'style', __( 'Map', 'w87-viza' ), '14', array( 'min' => 0, 'max' => 40, 'step' => 2, 'unit' => 'px' ) ),
					),
					$common
				),
			),
			'list'        => array(
				'label'  => __( 'List', 'w87-viza' ),
				'desc'   => __( 'Points with icons', 'w87-viza' ),
				'icon'   => 'check',
				'group'  => 'more',
				'fields' => array_merge(
					array(
						'items'   => array( 'textarea', __( 'Items, one per line', 'w87-viza' ), 'content', '', __( "First point\nSecond point\nThird point", 'w87-viza' ), array( 'plain' => true, 'help' => __( 'Start a line with icon-name: to give it its own icon, for example search: Research.', 'w87-viza' ) ) ),
						'icon'    => array( 'icon', __( 'Icon', 'w87-viza' ), 'content', '', 'check' ),
						'columns' => array( 'select', __( 'Columns', 'w87-viza' ), 'layout', __( 'Size', 'w87-viza' ), '1', array( 'options' => array( '1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6' ) ) ),
						'look'    => array( 'select', __( 'Style', 'w87-viza' ), 'style', __( 'List', 'w87-viza' ), 'plain', array( 'options' => array( 'plain' => __( 'Plain', 'w87-viza' ), 'bold' => __( 'Bold labels', 'w87-viza' ), 'stacked' => __( 'Icon above (centred)', 'w87-viza' ) ) ) ),
						'color'   => array( 'color', __( 'Icon colour', 'w87-viza' ), 'style', __( 'List', 'w87-viza' ), 'primary' ),
						'size'    => array( 'range', __( 'Text size', 'w87-viza' ), 'style', __( 'List', 'w87-viza' ), '0', array( 'min' => 0, 'max' => 24, 'step' => 1, 'unit' => 'px', 'zero' => __( 'Theme size', 'w87-viza' ) ) ),
					),
					$common
				),
			),
			'stat'        => array(
				'label'  => __( 'Number', 'w87-viza' ),
				'desc'   => __( 'A figure with a label', 'w87-viza' ),
				'icon'   => 'chart',
				'group'  => 'more',
				'fields' => array_merge(
					array(
						'number' => array( 'text', __( 'Number', 'w87-viza' ), 'content', '', '100+', array( 'inline' => true ) ),
						'count'  => array( 'select', __( 'Or count posts in', 'w87-viza' ), 'content', '', '', array( 'options' => self::category_options( __( 'Use the number above', 'w87-viza' ) ) ) ),
						'label'  => array( 'text', __( 'Label', 'w87-viza' ), 'content', '', __( 'Clients served', 'w87-viza' ), array( 'inline' => true ) ),
						'text'   => array( 'textarea', __( 'Text', 'w87-viza' ), 'content', '', '', array( 'plain' => true ) ),
						'icon'   => array( 'icon', __( 'Icon', 'w87-viza' ), 'content', '', 'users' ),
						'look'   => array( 'select', __( 'Layout', 'w87-viza' ), 'style', __( 'Number', 'w87-viza' ), 'side', array( 'options' => array( 'side' => __( 'Icon beside', 'w87-viza' ), 'above' => __( 'Icon above', 'w87-viza' ), 'none' => __( 'No icon', 'w87-viza' ) ) ) ),
						'color'  => array( 'color', __( 'Icon colour', 'w87-viza' ), 'style', __( 'Number', 'w87-viza' ), 'primary' ),
					),
					$common
				),
			),
			'logos'       => array(
				'label'  => __( 'Logo wall', 'w87-viza' ),
				'desc'   => __( 'Client logos, with filters', 'w87-viza' ),
				'icon'   => 'layers',
				'group'  => 'more',
				'fields' => array_merge(
					array(
						'items'   => array( 'textarea', __( 'Logos, one per line', 'w87-viza' ), 'content', '', '', array( 'plain' => true, 'help' => __( 'Name | groups | image address. Groups are words separated by spaces, for example: Acme | consumer enterprise | https://…/acme.png', 'w87-viza' ) ) ),
						'filters' => array( 'text', __( 'Filter buttons', 'w87-viza' ), 'content', __( 'Filters', 'w87-viza' ), '', array( 'help' => __( 'Groups to offer as buttons after "All", separated by commas. Leave empty for no buttons.', 'w87-viza' ) ) ),
						'search'  => array( 'toggle', __( 'Search box', 'w87-viza' ), 'content', __( 'Filters', 'w87-viza' ), '' ),
						'url'     => array( 'url', __( 'Every logo links to', 'w87-viza' ), 'content', '', '' ),
						'columns' => array( 'range', __( 'Logos per row', 'w87-viza' ), 'layout', __( 'Size', 'w87-viza' ), '6', array( 'min' => 2, 'max' => 8, 'step' => 1 ) ),
						'height'  => array( 'range', __( 'Logo height', 'w87-viza' ), 'layout', __( 'Size', 'w87-viza' ), '44', array( 'min' => 24, 'max' => 96, 'step' => 4, 'unit' => 'px' ) ),
						'look'    => array( 'select', __( 'Style', 'w87-viza' ), 'style', __( 'Logos', 'w87-viza' ), 'tiles', array( 'options' => array( 'tiles' => __( 'Tiles', 'w87-viza' ), 'strip' => __( 'Strip (no tiles)', 'w87-viza' ) ) ) ),
						'gray'    => array( 'toggle', __( 'Grey until hovered', 'w87-viza' ), 'style', __( 'Logos', 'w87-viza' ), '' ),
					),
					$common
				),
			),
			'posts'       => array(
				'label'  => __( 'Post list', 'w87-viza' ),
				'desc'   => __( 'Latest posts, with Load more', 'w87-viza' ),
				'icon'   => 'document',
				'group'  => 'more',
				'fields' => array_merge(
					array(
						'category' => array( 'select', __( 'Posts from', 'w87-viza' ), 'content', '', '', array( 'options' => self::category_options( __( 'All posts', 'w87-viza' ) ) ) ),
						'show'     => array( 'range', __( 'Show at first', 'w87-viza' ), 'content', '', '6', array( 'min' => 1, 'max' => 24, 'step' => 1 ) ),
						'more'     => array( 'text', __( '"Load more" button', 'w87-viza' ), 'content', '', __( 'Load more', 'w87-viza' ), array( 'help' => __( 'Leave empty to show no button.', 'w87-viza' ) ) ),
						'eyebrow'  => array( 'text', __( 'Small label on each post', 'w87-viza' ), 'content', '', '' ),
						'link'     => array( 'text', __( 'Link text', 'w87-viza' ), 'content', '', __( 'Read more', 'w87-viza' ) ),
						'exclude'  => array( 'toggle', __( 'Leave out the post being viewed', 'w87-viza' ), 'content', '', '1' ),
						'ids'      => array( 'text', __( 'Show these posts', 'w87-viza' ), 'content', '', '', array( 'help' => __( 'Optional. Post IDs, separated by commas, shown in this order in place of the latest posts.', 'w87-viza' ) ) ),
						'split'    => array( 'text', __( 'Split titles at', 'w87-viza' ), 'content', '', '', array( 'help' => __( 'Optional. A word such as "Hires" (several: Hires|Appoints): the part before it shows in bold, the rest on its own line.', 'w87-viza' ) ) ),
						'arrow'    => array( 'toggle', __( 'Arrow after each post', 'w87-viza' ), 'style', '', '' ),
						'look'     => array( 'select', __( 'Layout', 'w87-viza' ), 'layout', __( 'Size', 'w87-viza' ), 'cards', array( 'options' => array( 'cards' => __( 'Cards with picture', 'w87-viza' ), 'tiles' => __( 'Small tiles in a row', 'w87-viza' ), 'rows' => __( 'Compact rows', 'w87-viza' ) ) ) ),
						'columns'  => array( 'range', __( 'Per row', 'w87-viza' ), 'layout', __( 'Size', 'w87-viza' ), '2', array( 'min' => 1, 'max' => 4, 'step' => 1 ) ),
					),
					$common
				),
			),
			'post'        => array(
				'label'  => __( 'Post page', 'w87-viza' ),
				'desc'   => __( 'The post being viewed', 'w87-viza' ),
				'icon'   => 'document',
				'group'  => 'hidden',
				'fields' => array_merge(
					array(
						'category'  => array( 'select', __( 'Announcement category', 'w87-viza' ), 'content', '', '', array( 'options' => self::category_options( __( 'None', 'w87-viza' ) ), 'help' => __( 'Posts in this category get the announcement layout: client panel, details and related announcements. Other posts show as articles.', 'w87-viza' ) ) ),
						'eyebrow'   => array( 'text', __( 'Label above the title', 'w87-viza' ), 'content', '', '', array( 'help' => __( 'On announcements. Other posts, and announcements when this is empty, show their category.', 'w87-viza' ) ) ),
						'split'     => array( 'text', __( 'Word between client and role in titles', 'w87-viza' ), 'content', '', '', array( 'help' => __( 'For example "Hires" in "Acme Hires Chief Executive Officer". Separate several with |, for example Hires|Appoints.', 'w87-viza' ) ) ),
						'fallback'  => array( 'textarea', __( 'Text when an announcement has none', 'w87-viza' ), 'content', '', '', array( 'help' => __( 'Use {site}, {client} and {role}.', 'w87-viza' ) ) ),
						'status'    => array( 'text', __( 'Status line', 'w87-viza' ), 'content', '', __( 'Completed', 'w87-viza' ) ),
						'related'   => array( 'range', __( 'Related posts', 'w87-viza' ), 'content', '', '3', array( 'min' => 0, 'max' => 8, 'step' => 1 ) ),
						'more'      => array( 'text', __( 'Link text', 'w87-viza' ), 'content', '', __( 'View details', 'w87-viza' ) ),
						'panel_img' => array( 'image', __( 'Panel photo', 'w87-viza' ), 'style', '', '' ),
					),
					$common
				),
			),
			'wp'          => array(
				'label'  => __( 'Earlier content', 'w87-viza' ),
				'desc'   => __( 'From the WordPress editor', 'w87-viza' ),
				'icon'   => 'wordpress',
				'group'  => 'hidden',
				'fields' => array_merge(
					array(
						'html' => array( 'hidden', '', 'content', '', '' ),
					),
					$common
				),
			),
		);
		return $all;
	}

	/**
	 * Spacing and visibility for elements (Layout tab).
	 *
	 * @return array
	 */
	private static function common() {
		return array_merge(
			array(
				'mt' => array( 'range', __( 'Space above', 'w87-viza' ), 'layout', __( 'Spacing', 'w87-viza' ), '0', array( 'min' => 0, 'max' => 160, 'step' => 4, 'unit' => 'px' ) ),
				'mb' => array( 'range', __( 'Space below', 'w87-viza' ), 'layout', __( 'Spacing', 'w87-viza' ), '20', array( 'min' => 0, 'max' => 160, 'step' => 4, 'unit' => 'px' ) ),
			),
			self::advanced()
		);
	}

	/**
	 * Anchor, CSS class and phone visibility (Layout tab > Advanced).
	 *
	 * @return array
	 */
	private static function advanced() {
		$group = __( 'Advanced', 'w87-viza' );
		return array(
			'anchor'      => array( 'text', __( 'Anchor (for #links)', 'w87-viza' ), 'layout', $group, '' ),
			'css'         => array( 'text', __( 'CSS class', 'w87-viza' ), 'layout', $group, '' ),
			'hide_mobile' => array( 'toggle', __( 'Hide on phones', 'w87-viza' ), 'layout', $group, '' ),
		);
	}

	/**
	 * Whether a type exists.
	 *
	 * @param string $type Type.
	 * @return bool
	 */
	public static function exists( $type ) {
		$all = self::all();
		return isset( $all[ $type ] );
	}

	/**
	 * Attributes with defaults filled in.
	 *
	 * @param string $type Type.
	 * @param array  $atts Attributes.
	 * @return array
	 */
	public static function atts( $type, array $atts ) {
		$all = self::all();
		$out = array();
		foreach ( isset( $all[ $type ] ) ? $all[ $type ]['fields'] : array() as $key => $f ) {
			if ( 'content' === $key || 'columns' === $f[0] ) {
				continue;
			}
			$out[ $key ] = isset( $atts[ $key ] ) ? (string) $atts[ $key ] : (string) $f[4];
		}
		return $out;
	}

	/**
	 * Clean a tree from the editor before saving or drawing it. Unknown types
	 * and fields are dropped; each value is cleaned by its field type.
	 *
	 * @param mixed $nodes Nodes.
	 * @param int   $depth 0 = sections, 1 = columns, 2 = elements.
	 * @return array
	 */
	public static function clean( $nodes, $depth = 0 ) {
		$out = array();
		$all = self::all();
		foreach ( is_array( $nodes ) ? $nodes : array() as $node ) {
			$type = is_array( $node ) && isset( $node['type'] ) ? (string) $node['type'] : '';
			if ( ! isset( $all[ $type ] ) ) {
				continue;
			}
			// Sections at the top, columns in sections, elements in columns.
			$level = 'section' === $type ? 0 : ( 'column' === $type ? 1 : 2 );
			if ( $level !== $depth ) {
				continue;
			}
			$atts = array();
			foreach ( $all[ $type ]['fields'] as $key => $f ) {
				if ( 'content' === $key || 'columns' === $f[0] || ! isset( $node['atts'][ $key ] ) ) {
					continue;
				}
				$atts[ $key ] = self::clean_value( $f[0], $node['atts'][ $key ], $f );
			}
			$clean = array(
				'id'       => isset( $node['id'] ) ? preg_replace( '/[^a-z0-9_-]/i', '', (string) $node['id'] ) : '',
				'type'     => $type,
				'atts'     => $atts,
				'content'  => '',
				'children' => array(),
			);
			if ( in_array( $type, self::CONTAINERS, true ) ) {
				$clean['children'] = self::clean( isset( $node['children'] ) ? $node['children'] : array(), $depth + 1 );
			} elseif ( isset( $all[ $type ]['fields']['content'] ) && isset( $node['content'] ) ) {
				$f                = $all[ $type ]['fields']['content'];
				$clean['content'] = ! empty( $f[5]['plain'] ) ? self::plain( $node['content'] ) : wp_kses_post( (string) $node['content'] );
			}
			$out[] = $clean;
		}
		return $out;
	}

	/**
	 * One value, cleaned by field type.
	 *
	 * @param string $type  Field type.
	 * @param mixed  $value Value.
	 * @param array  $f     Field.
	 * @return string
	 */
	private static function clean_value( $type, $value, array $f ) {
		$value = is_scalar( $value ) ? (string) $value : '';
		switch ( $type ) {
			case 'url':
				return '#' === $value ? '#' : esc_url_raw( $value );
			case 'range':
				$n = is_numeric( $value ) ? (float) $value : 0;
				if ( isset( $f[5]['min'] ) && ! ( isset( $f[5]['zero'] ) && 0.0 === $n ) ) {
					$n = max( (float) $f[5]['min'], min( (float) $f[5]['max'], $n ) );
				}
				return (string) ( floor( $n ) == $n ? (int) $n : $n ); // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual
			case 'toggle':
				// '0' is kept, so a switch that is on by default can be turned off.
				return $value && '0' !== $value ? '1' : '0';
			case 'select':
			case 'gradient':
				$opts = 'gradient' === $type ? self::GRADIENTS : ( isset( $f[5]['options'] ) ? $f[5]['options'] : array() );
				return isset( $opts[ $value ] ) ? $value : (string) $f[4];
			case 'color':
				return self::color_value( $value );
			case 'image':
				// "ID|URL".
				$parts = explode( '|', $value, 2 );
				return 2 === count( $parts ) ? absint( $parts[0] ) . '|' . esc_url_raw( $parts[1] ) : '';
			case 'icon':
				return isset( W87_Viza_Icons::PATHS[ $value ] ) ? $value : 'star';
			case 'textarea':
			case 'rich':
				return wp_kses_post( $value );
			case 'hidden':
				return preg_replace( '/[^A-Za-z0-9+\/=]/', '', $value );
			default:
				return sanitize_text_field( $value );
		}
	}

	/**
	 * Plain text with line breaks and simple emphasis kept.
	 *
	 * @param mixed $html Value.
	 * @return string
	 */
	private static function plain( $html ) {
		return trim( wp_kses( (string) $html, array( 'br' => array(), 'em' => array(), 'strong' => array(), 'b' => array(), 'i' => array(), 'span' => array( 'class' => true ) ) ) );
	}

	/**
	 * A palette slug or #rrggbb, else ''. Pure.
	 *
	 * @param string $v Value.
	 * @return string
	 */
	public static function color_value( $v ) {
		$v = strtolower( trim( (string) $v ) );
		if ( 'none' === $v || isset( self::PALETTE[ $v ] ) || preg_match( '/^#[0-9a-f]{6}$/', $v ) ) {
			return $v;
		}
		return '';
	}

	/**
	 * CSS for a colour value. Pure.
	 *
	 * @param string $v Slug or hex.
	 * @return string
	 */
	public static function color_css( $v ) {
		$v = self::color_value( $v );
		if ( '' === $v || 'none' === $v ) {
			return '';
		}
		return isset( self::PALETTE[ $v ] ) ? 'var(--wp--preset--color--' . $v . ', ' . self::PALETTE[ $v ] . ')' : $v;
	}

	/**
	 * Whether a background is dark, for automatic text colour. Pure.
	 *
	 * @param array $a Section attributes.
	 * @return bool
	 */
	public static function is_dark( array $a ) {
		if ( 'gradient' === $a['bg'] ) {
			return 'lavender' !== $a['gradient'];
		}
		if ( 'image' === $a['bg'] ) {
			return true;
		}
		if ( 'color' === $a['bg'] ) {
			$c = $a['bg_color'];
			if ( isset( self::PALETTE[ $c ] ) ) {
				return in_array( $c, self::DARK, true );
			}
			if ( preg_match( '/^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i', $c, $m ) ) {
				$l = ( 0.299 * hexdec( $m[1] ) + 0.587 * hexdec( $m[2] ) + 0.114 * hexdec( $m[3] ) ) / 255;
				return $l < 0.55;
			}
		}
		return false;
	}

	/**
	 * The picture from an image field: array( id, url ).
	 *
	 * @param string $v "ID|URL".
	 * @return array{0:int,1:string}
	 */
	public static function image( $v ) {
		$parts = explode( '|', (string) $v, 2 );
		return 2 === count( $parts ) ? array( (int) $parts[0], (string) $parts[1] ) : array( 0, '' );
	}

	/* ------------------------------------------------------------------ */
	/* Drawing                                                            */
	/* ------------------------------------------------------------------ */

	/**
	 * Draw nodes. In the editor ($edit) elements carry data-vz-* markers,
	 * empty columns show an add button and empty pages a starting point.
	 *
	 * @param array $nodes Nodes (cleaned).
	 * @param bool  $edit  Editor markup.
	 * @return string
	 */
	public static function render( array $nodes, $edit = false ) {
		$html = '';
		foreach ( $nodes as $node ) {
			$html .= self::render_node( $node, $edit );
		}
		return $html;
	}

	/**
	 * Draw one node.
	 *
	 * @param array $node Node.
	 * @param bool  $edit Editor markup.
	 * @return string
	 */
	public static function render_node( array $node, $edit = false ) {
		$type = isset( $node['type'] ) ? (string) $node['type'] : '';
		if ( ! self::exists( $type ) ) {
			return '';
		}
		$a     = self::atts( $type, isset( $node['atts'] ) ? (array) $node['atts'] : array() );
		$inner = '';
		if ( in_array( $type, self::CONTAINERS, true ) ) {
			$inner = self::render( isset( $node['children'] ) ? (array) $node['children'] : array(), $edit );
		}
		$content = isset( $node['content'] ) ? (string) $node['content'] : '';
		$mark    = $edit && ! empty( $node['id'] ) ? ' data-vz-id="' . esc_attr( $node['id'] ) . '" data-vz-type="' . esc_attr( $type ) . '"' : '';
		$method  = 'r_' . $type;
		return self::$method( $a, $content, $inner, $mark, $edit );
	}

	/**
	 * Inline-editable marker.
	 *
	 * @param bool   $edit  Editor.
	 * @param string $field Field.
	 * @return string
	 */
	private static function ed( $edit, $field ) {
		return $edit ? ' data-vz-edit="' . esc_attr( $field ) . '"' : '';
	}

	/**
	 * Classes for the wrapper of an element.
	 *
	 * @param string $type Type.
	 * @param array  $a    Attributes.
	 * @param string $more More classes.
	 * @return string
	 */
	private static function cls( $type, array $a, $more = '' ) {
		$c = array( 'w87v-el', 'w87v-' . $type );
		if ( '' !== $more ) {
			$c[] = $more;
		}
		if ( isset( $a['hide_mobile'] ) && '1' === $a['hide_mobile'] ) {
			$c[] = 'w87v-hide-mobile';
		}
		if ( ! empty( $a['css'] ) ) {
			$c[] = $a['css'];
		}
		return implode( ' ', array_map( 'sanitize_html_class', array_filter( explode( ' ', implode( ' ', $c ) ) ) ) );
	}

	/**
	 * Wrapper attributes: id, class, style.
	 *
	 * @param string $type  Type.
	 * @param array  $a     Attributes.
	 * @param string $more  More classes.
	 * @param array  $style More CSS.
	 * @param string $mark  Editor markers.
	 * @return string
	 */
	private static function wrap( $type, array $a, $more, array $style, $mark ) {
		if ( isset( $a['mt'] ) && '' !== $a['mt'] ) {
			$style['margin-top'] = (int) $a['mt'] . 'px';
		}
		if ( isset( $a['mb'] ) && '' !== $a['mb'] ) {
			$style['margin-bottom'] = (int) $a['mb'] . 'px';
		}
		$css = '';
		foreach ( $style as $k => $v ) {
			if ( '' !== (string) $v ) {
				$css .= $k . ':' . $v . ';';
			}
		}
		return ( ! empty( $a['anchor'] ) ? ' id="' . esc_attr( sanitize_title( $a['anchor'] ) ) . '"' : '' )
			. ' class="' . esc_attr( self::cls( $type, $a, $more ) ) . '"'
			. ( '' !== $css ? ' style="' . esc_attr( $css ) . '"' : '' )
			. $mark;
	}

	/**
	 * Section.
	 *
	 * @param array  $a       Atts.
	 * @param string $content Unused.
	 * @param string $inner   Columns.
	 * @param string $mark    Markers.
	 * @param bool   $edit    Editor.
	 * @return string
	 */
	private static function r_section( $a, $content, $inner, $mark, $edit ) {
		$style = array(
			'--w87v-pt'  => (int) $a['pad_top'] . 'px',
			'--w87v-pb'  => (int) $a['pad_bottom'] . 'px',
			'--w87v-gap' => (int) $a['gap'] . 'px',
		);
		if ( (int) $a['min_height'] > 0 ) {
			$style['min-height'] = (int) $a['min_height'] . 'vh';
		}
		$style['align-items'] = $a['valign'];
		$overlay              = '';
		if ( 'color' === $a['bg'] ) {
			$style['background-color'] = self::color_css( $a['bg_color'] );
		} elseif ( 'gradient' === $a['bg'] ) {
			$style['background-image'] = isset( self::GRADIENTS[ $a['gradient'] ] ) ? self::GRADIENTS[ $a['gradient'] ] : self::GRADIENTS['midnight'];
		} elseif ( 'image' === $a['bg'] ) {
			list( , $url ) = self::image( $a['bg_image'] );
			if ( '' !== $url ) {
				$style['background-image']    = 'url(' . esc_url( $url ) . ')';
				$style['background-position'] = 'center ' . $a['bg_position'];
			}
			if ( (int) $a['overlay'] > 0 ) {
				$color   = self::color_css( '' !== $a['overlay_color'] ? $a['overlay_color'] : 'night' );
				$shape   = 'solid' === $a['overlay_style'] ? 'background:' . $color : 'background:linear-gradient(' . ( 'fade' === $a['overlay_style'] ? '90deg' : '270deg' ) . ',' . $color . ' 38%,transparent 82%)';
				$overlay = '<span class="w87v-overlay" style="' . esc_attr( $shape . ';opacity:' . ( (int) $a['overlay'] / 100 ) ) . '" aria-hidden="true"></span>';
			}
		}
		$tone = 'auto' === $a['text_color'] ? ( self::is_dark( $a ) ? 'light' : 'dark' ) : $a['text_color'];
		$more = 'w87v-w-' . $a['width'] . ' w87v-bg-' . $a['bg'] . ' w87v-on-' . $tone;
		if ( $edit && '' === trim( $inner ) ) {
			$inner = '<div class="w87v-col" data-vz-empty="section"><button type="button" class="w87vz-add" data-vz-add="section">+</button></div>';
		}
		$label = $edit && '' !== $a['name'] ? ' data-vz-name="' . esc_attr( $a['name'] ) . '"' : '';
		return '<section' . self::wrap( 'section', $a, $more, $style, $mark . $label ) . '>' . $overlay . '<div class="w87v-inner"><div class="w87v-row">' . $inner . '</div></div></section>' . "\n";
	}

	/**
	 * Column.
	 *
	 * @param array  $a       Atts.
	 * @param string $content Unused.
	 * @param string $inner   Elements.
	 * @param string $mark    Markers.
	 * @param bool   $edit    Editor.
	 * @return string
	 */
	private static function r_column( $a, $content, $inner, $mark, $edit ) {
		$grow  = isset( self::WIDTHS[ $a['width'] ] ) ? self::WIDTHS[ $a['width'] ] : 1;
		$style = array(
			'--w87v-f'        => (string) $grow,
			'justify-content' => $a['valign'],
			'text-align'      => 'left' === $a['text_align'] ? '' : $a['text_align'],
		);
		if ( (int) $a['padding'] > 0 ) {
			$style['padding'] = (int) $a['padding'] . 'px';
		}
		if ( '' !== $a['bg_color'] ) {
			$style['background-color'] = self::color_css( $a['bg_color'] );
		}
		if ( (int) $a['radius'] > 0 ) {
			$style['border-radius'] = (int) $a['radius'] . 'px';
		}
		if ( $edit && '' === trim( $inner ) ) {
			$inner = '<button type="button" class="w87vz-add" data-vz-add="column">+</button>';
		}
		$more = 'w87v-col w87v-col-' . str_replace( '/', '-', $a['width'] ) . ' w87v-ta-' . $a['text_align'];
		return '<div' . self::wrap( 'column', $a, $more, $style, $mark ) . '>' . $inner . '</div>';
	}

	/**
	 * Heading.
	 *
	 * @param array  $a       Atts.
	 * @param string $content Text.
	 * @param string $inner   Unused.
	 * @param string $mark    Markers.
	 * @param bool   $edit    Editor.
	 * @return string
	 */
	private static function r_heading( $a, $content, $inner, $mark, $edit ) {
		$tag   = in_array( $a['tag'], array( 'h1', 'h2', 'h3', 'h4', 'p' ), true ) ? $a['tag'] : 'h2';
		$style = array(
			'color'      => self::color_css( $a['color'] ),
			'font-size'  => (int) $a['size'] > 0 ? (int) $a['size'] . 'px' : '',
			'text-align' => $a['align'],
		);
		$inner = '<' . $tag . ' class="w87v-h is-' . esc_attr( $a['look'] ) . '"' . self::ed( $edit, 'content' ) . '>' . self::text( $content ) . '</' . $tag . '>';
		return '<div' . self::wrap( 'heading', $a, '', $style, $mark ) . '>' . $inner . '</div>';
	}

	/**
	 * Text.
	 *
	 * @param array  $a       Atts.
	 * @param string $content HTML.
	 * @param string $inner   Unused.
	 * @param string $mark    Markers.
	 * @param bool   $edit    Editor.
	 * @return string
	 */
	private static function r_text( $a, $content, $inner, $mark, $edit ) {
		$style = array(
			'color'      => self::color_css( $a['color'] ),
			'font-size'  => (int) $a['size'] > 0 ? (int) $a['size'] . 'px' : '',
			'text-align' => $a['align'],
		);
		$html  = false === stripos( $content, '<p' ) ? wpautop( $content ) : $content;
		return '<div' . self::wrap( 'text', $a, '', $style, $mark ) . '><div class="w87v-text__body"' . self::ed( $edit, 'content' ) . ( $edit ? ' data-vz-rich="1"' : '' ) . '>' . wp_kses_post( $html ) . '</div></div>';
	}

	/**
	 * Button.
	 *
	 * @param array  $a       Atts.
	 * @param string $content Unused.
	 * @param string $inner   Unused.
	 * @param string $mark    Markers.
	 * @param bool   $edit    Editor.
	 * @return string
	 */
	private static function r_button( $a, $content, $inner, $mark, $edit ) {
		$attrs = ' class="w87v-btn is-' . esc_attr( $a['look'] ) . ' is-' . esc_attr( $a['size'] ) . '" href="' . esc_url( '' !== $a['url'] ? $a['url'] : '#' ) . '"';
		if ( '1' === $a['new_tab'] ) {
			$attrs .= ' target="_blank" rel="noopener"';
		}
		$label = '<span' . self::ed( $edit, 'label' ) . '>' . esc_html( $a['label'] ) . '</span>' . ( '1' === $a['arrow'] ? '<span class="w87v-btn__arrow" aria-hidden="true">→</span>' : '' );
		return '<div' . self::wrap( 'button', $a, '1' === $a['full'] ? 'is-full' : '', array(), $mark ) . '><a' . $attrs . '>' . $label . '</a></div>';
	}

	/**
	 * Image.
	 *
	 * @param array  $a       Atts.
	 * @param string $content Unused.
	 * @param string $inner   Unused.
	 * @param string $mark    Markers.
	 * @param bool   $edit    Editor.
	 * @return string
	 */
	private static function r_image( $a, $content, $inner, $mark, $edit ) {
		list( $id, $url ) = self::image( $a['image'] );
		$style            = array( 'width' => (int) $a['width'] < 100 ? (int) $a['width'] . '%' : '' );
		if ( '' === $url ) {
			return $edit ? '<div' . self::wrap( 'image', $a, 'is-empty', $style, $mark ) . '><div class="w87vz-empty">' . esc_html__( 'Choose an image in the settings', 'w87-viza' ) . '</div></div>' : '';
		}
		$alt = '' !== $a['alt'] ? $a['alt'] : ( $id ? (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) : '' );
		$img = $id && wp_get_attachment_image_url( $id, 'full' )
			? wp_get_attachment_image( $id, 'full', false, array( 'alt' => $alt, 'loading' => 'lazy', 'style' => 'border-radius:' . (int) $a['radius'] . 'px' ) )
			: '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy" style="border-radius:' . (int) $a['radius'] . 'px">';
		if ( '' !== $a['url'] && ! $edit ) {
			$img = '<a href="' . esc_url( $a['url'] ) . '">' . $img . '</a>';
		}
		$more = 'is-ratio-' . $a['ratio'] . ( '1' === $a['shadow'] ? ' has-shadow' : '' );
		return '<figure' . self::wrap( 'image', $a, $more, $style, $mark ) . '>' . $img . '</figure>';
	}

	/**
	 * Card.
	 *
	 * @param array  $a       Atts.
	 * @param string $content Text.
	 * @param string $inner   Unused.
	 * @param string $mark    Markers.
	 * @param bool   $edit    Editor.
	 * @return string
	 */
	private static function r_card( $a, $content, $inner, $mark, $edit ) {
		$media = '';
		if ( 'icon' === $a['media'] ) {
			$media = '<span class="w87v-card__icon" style="color:' . esc_attr( self::color_css( $a['accent'] ) ) . '">' . W87_Viza_Icons::svg( $a['icon'], 36 ) . '</span>';
		} elseif ( 'image' === $a['media'] ) {
			list( , $url ) = self::image( $a['image'] );
			if ( '' !== $url ) {
				$media = '<figure class="w87v-card__img"><img src="' . esc_url( $url ) . '" alt="' . esc_attr( 'profile' === $a['look'] ? $a['title'] : '' ) . '" loading="lazy"></figure>';
			}
		}
		$title = '' !== $a['title'] || $edit ? '<h3 class="w87v-card__title" style="color:' . esc_attr( self::color_css( $a['accent'] ) ) . '"' . self::ed( $edit, 'title' ) . '>' . esc_html( $a['title'] ) . '</h3>' : '';
		if ( 'feature' === $a['look'] && 'image' === $a['media'] ) {
			// Photo header: icon, title and the first paragraph sit on the photo; the rest below.
			list( , $url ) = self::image( $a['image'] );
			$html          = false === stripos( $content, '<p' ) ? wpautop( $content ) : $content;
			$lead          = '';
			if ( preg_match( '#^\s*(<p[^>]*>.*?</p>)(.*)$#is', $html, $m ) ) {
				$lead = $m[1];
				$html = $m[2];
			}
			$icon = '' !== $a['icon'] && 'star' !== $a['icon'] ? '<span class="w87v-card__icon">' . W87_Viza_Icons::svg( $a['icon'], 40 ) . '</span>' : '';
			$top  = '<div class="w87v-card__top" style="' . ( '' !== $url ? esc_attr( 'background-image:url(' . esc_url( $url ) . ')' ) : '' ) . '">' . $icon . $title . '<div class="w87v-card__lead">' . wp_kses_post( $lead ) . '</div></div>';
			$link = '' !== $a['url'] && ! $edit ? '<a class="w87v-card__link" href="' . esc_url( $a['url'] ) . '"><span class="screen-reader-text">' . esc_html( $a['title'] ) . '</span></a>' : '';
			return '<div' . self::wrap( 'card', $a, 'is-feature', array(), $mark ) . '>' . $top . '<div class="w87v-card__text"' . self::ed( $edit, 'content' ) . ( $edit ? ' data-vz-rich="1"' : '' ) . '>' . wp_kses_post( $html ) . '</div>' . $link . '</div>';
		}
		$body  = '<div class="w87v-card__text"' . self::ed( $edit, 'content' ) . ( $edit ? ' data-vz-rich="1"' : '' ) . '>' . wp_kses_post( false === stripos( $content, '<p' ) ? wpautop( $content ) : $content ) . '</div>';
		$more  = '';
		if ( '' !== $a['url'] && ! $edit ) {
			$more = '<a class="w87v-card__link" href="' . esc_url( $a['url'] ) . '"><span class="screen-reader-text">' . esc_html( $a['title'] ) . '</span></a>';
		}
		return '<div' . self::wrap( 'card', $a, 'is-' . $a['look'] . ' w87v-ta-' . $a['align'], array(), $mark ) . '>' . $media . $title . $body . $more . '</div>';
	}

	/**
	 * Icon.
	 *
	 * @param array  $a       Atts.
	 * @param string $content Unused.
	 * @param string $inner   Unused.
	 * @param string $mark    Markers.
	 * @param bool   $edit    Editor.
	 * @return string
	 */
	private static function r_icon( $a, $content, $inner, $mark, $edit ) {
		$style = array(
			'color'      => self::color_css( $a['color'] ),
			'text-align' => $a['align'],
		);
		return '<div' . self::wrap( 'icon', $a, '', $style, $mark ) . '>' . W87_Viza_Icons::svg( $a['icon'], (int) $a['size'] ) . '</div>';
	}

	/**
	 * Video: YouTube or Vimeo.
	 *
	 * @param array  $a       Atts.
	 * @param string $content Unused.
	 * @param string $inner   Unused.
	 * @param string $mark    Markers.
	 * @param bool   $edit    Editor.
	 * @return string
	 */
	private static function r_video( $a, $content, $inner, $mark, $edit ) {
		$src = self::video_src( $a['url'] );
		if ( '' === $src ) {
			return $edit ? '<div' . self::wrap( 'video', $a, 'is-empty', array(), $mark ) . '><div class="w87vz-empty">' . esc_html__( 'Paste a YouTube or Vimeo link in the settings', 'w87-viza' ) . '</div></div>' : '';
		}
		return '<div' . self::wrap( 'video', $a, '', array( 'border-radius' => (int) $a['radius'] . 'px' ), $mark ) . '><iframe src="' . esc_url( $src ) . '" title="' . esc_attr__( 'Video', 'w87-viza' ) . '" loading="lazy" allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe></div>';
	}

	/**
	 * Embed address for a YouTube or Vimeo link, or ''. Pure.
	 *
	 * @param string $url Link.
	 * @return string
	 */
	public static function video_src( $url ) {
		if ( preg_match( '#(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{6,})#', (string) $url, $m ) ) {
			return 'https://www.youtube-nocookie.com/embed/' . $m[1];
		}
		if ( preg_match( '#vimeo\.com/(?:video/)?(\d+)#', (string) $url, $m ) ) {
			return 'https://player.vimeo.com/video/' . $m[1] . '?dnt=1';
		}
		return '';
	}

	/**
	 * Quote.
	 *
	 * @param array  $a       Atts.
	 * @param string $content Text.
	 * @param string $inner   Unused.
	 * @param string $mark    Markers.
	 * @param bool   $edit    Editor.
	 * @return string
	 */
	private static function r_quote( $a, $content, $inner, $mark, $edit ) {
		$cite = '' !== $a['cite'] || $edit ? '<cite' . self::ed( $edit, 'cite' ) . '>' . esc_html( $a['cite'] ) . '</cite>' : '';
		return '<blockquote' . self::wrap( 'quote', $a, '', array( '--w87v-accent' => self::color_css( $a['color'] ) ), $mark ) . '><p' . self::ed( $edit, 'content' ) . '>' . self::text( $content ) . '</p>' . $cite . '</blockquote>';
	}

	/**
	 * Testimonial.
	 *
	 * @param array  $a       Atts.
	 * @param string $content Quote.
	 * @param string $inner   Unused.
	 * @param string $mark    Markers.
	 * @param bool   $edit    Editor.
	 * @return string
	 */
	private static function r_testimonial( $a, $content, $inner, $mark, $edit ) {
		$stars = '';
		$n     = (int) $a['rating'];
		if ( $n > 0 ) {
			/* translators: %d: stars out of five. */
			$stars = '<p class="w87v-stars" aria-label="' . esc_attr( sprintf( __( '%d out of 5 stars', 'w87-viza' ), $n ) ) . '">' . str_repeat( '<span class="is-on">★</span>', $n ) . str_repeat( '<span>★</span>', 5 - $n ) . '</p>';
		}
		list( , $photo ) = self::image( $a['photo'] );
		$who             = '<div class="w87v-who">' . ( '' !== $photo ? '<img src="' . esc_url( $photo ) . '" alt="" loading="lazy">' : '' )
			. '<div><strong' . self::ed( $edit, 'name' ) . '>' . esc_html( $a['name'] ) . '</strong><span' . self::ed( $edit, 'role' ) . '>' . esc_html( $a['role'] ) . '</span></div></div>';
		return '<figure' . self::wrap( 'testimonial', $a, 'is-' . $a['look'], array(), $mark ) . '>' . $stars . '<blockquote><p' . self::ed( $edit, 'content' ) . '>' . self::text( $content ) . '</p></blockquote>' . $who . '</figure>';
	}

	/**
	 * Spacer.
	 *
	 * @param array  $a       Atts.
	 * @param string $content Unused.
	 * @param string $inner   Unused.
	 * @param string $mark    Markers.
	 * @param bool   $edit    Editor.
	 * @return string
	 */
	private static function r_spacer( $a, $content, $inner, $mark, $edit ) {
		return '<div' . self::wrap( 'spacer', $a, '', array( 'height' => (int) $a['height'] . 'px' ), $mark ) . ' aria-hidden="true"></div>';
	}

	/**
	 * Divider.
	 *
	 * @param array  $a       Atts.
	 * @param string $content Unused.
	 * @param string $inner   Unused.
	 * @param string $mark    Markers.
	 * @param bool   $edit    Editor.
	 * @return string
	 */
	private static function r_divider( $a, $content, $inner, $mark, $edit ) {
		$style = array(
			'--w87v-line'   => '' !== $a['color'] ? self::color_css( $a['color'] ) : '',
			'--w87v-weight' => (int) $a['weight'] . 'px',
			'--w87v-len'    => (int) $a['width'] . '%',
		);
		return '<div' . self::wrap( 'divider', $a, '', $style, $mark ) . '><hr></div>';
	}

	/**
	 * Form: the built-in contact form, or a form plugin's shortcode.
	 *
	 * @param array  $a       Atts.
	 * @param string $content Unused.
	 * @param string $inner   Unused.
	 * @param string $mark    Markers.
	 * @param bool   $edit    Editor.
	 * @return string
	 */
	private static function r_form( $a, $content, $inner, $mark, $edit ) {
		$code = trim( $a['shortcode'] );
		if ( '' === $code || 0 === strpos( $code, '[w87_' ) ) {
			return W87_Viza_Form::render( $a, self::wrap( 'form', $a, 'is-builtin', array(), $mark ), $edit );
		}
		return '<div' . self::wrap( 'form', $a, '', array(), $mark ) . '>' . do_shortcode( $code ) . '</div>';
	}

	/**
	 * Map.
	 *
	 * @param array  $a       Atts.
	 * @param string $content Unused.
	 * @param string $inner   Unused.
	 * @param string $mark    Markers.
	 * @param bool   $edit    Editor.
	 * @return string
	 */
	private static function r_map( $a, $content, $inner, $mark, $edit ) {
		if ( '' === trim( $a['address'] ) ) {
			return $edit ? '<div' . self::wrap( 'map', $a, 'is-empty', array(), $mark ) . '><div class="w87vz-empty">' . esc_html__( 'Type an address in the settings', 'w87-viza' ) . '</div></div>' : '';
		}
		$src = 'https://maps.google.com/maps?q=' . rawurlencode( $a['address'] ) . '&z=' . (int) $a['zoom'] . '&output=embed';
		return '<div' . self::wrap( 'map', $a, '', array( 'height' => (int) $a['height'] . 'px', 'border-radius' => (int) $a['radius'] . 'px' ), $mark ) . '><iframe src="' . esc_url( $src ) . '" title="' . esc_attr( $a['address'] ) . '" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe></div>';
	}

	/**
	 * Earlier content (block editor markup kept when a page moved to Viza).
	 *
	 * @param array  $a       Atts.
	 * @param string $content Unused.
	 * @param string $inner   Unused.
	 * @param string $mark    Markers.
	 * @param bool   $edit    Editor.
	 * @return string
	 */
	private static function r_wp( $a, $content, $inner, $mark, $edit ) {
		$html = base64_decode( (string) $a['html'], true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Stored markup, not obfuscation.
		$html = false === $html ? '' : do_shortcode( do_blocks( $html ) );
		return '<div' . self::wrap( 'wp', $a, '', array(), $mark ) . '>' . $html . '</div>';
	}

	/**
	 * Post categories as select options, for the Post list and Number elements.
	 *
	 * @param string $none Label for "no category".
	 * @return array<string,string>
	 */
	private static function category_options( $none ) {
		$out = array( '' => $none );
		if ( function_exists( 'get_categories' ) && did_action( 'init' ) ) {
			foreach ( get_categories( array( 'hide_empty' => false ) ) as $cat ) {
				$out[ $cat->slug ] = $cat->name;
			}
		}
		return $out;
	}

	/**
	 * Menu choices for the Menu element.
	 *
	 * @return array<string,string>
	 */
	private static function menu_options() {
		$out = array( '' => __( 'Main menu (the header\'s)', 'w87-viza' ) );
		if ( function_exists( 'wp_get_nav_menus' ) && did_action( 'init' ) ) {
			foreach ( wp_get_nav_menus() as $menu ) {
				$out[ (string) $menu->term_id ] = $menu->name;
			}
		}
		return $out;
	}

	/**
	 * Top-level links of a menu: array( label, url ). An empty id picks the
	 * menu in the theme's first location, then the first menu.
	 *
	 * @param string $id Menu term id or ''.
	 * @return array<int,array{0:string,1:string}>
	 */
	private static function menu_links( $id ) {
		if ( ! function_exists( 'wp_get_nav_menu_items' ) ) {
			return array();
		}
		$menu = absint( $id );
		if ( ! $menu ) {
			$locations = (array) get_nav_menu_locations();
			$menu      = (int) reset( $locations );
		}
		if ( ! $menu ) {
			$menus = wp_get_nav_menus();
			$menu  = $menus ? (int) $menus[0]->term_id : 0;
		}
		$items = $menu ? wp_get_nav_menu_items( $menu ) : array();
		$out   = array();
		foreach ( (array) $items as $item ) {
			if ( empty( $item->menu_item_parent ) ) {
				$out[] = array( (string) $item->title, (string) $item->url );
			}
		}
		return $out;
	}

	/**
	 * Is this link the page being viewed? Pure apart from the request path.
	 *
	 * @param string $url  Link.
	 * @param string $path Current path.
	 * @return bool
	 */
	public static function menu_current( $url, $path ) {
		$link = (string) wp_parse_url( $url, PHP_URL_PATH );
		$link = '/' . trim( $link, '/' );
		$path = '/' . trim( (string) $path, '/' );
		return '/' === $link ? '/' === $path : ( $path === $link || 0 === strpos( $path . '/', $link . '/' ) );
	}

	/**
	 * Menu: logo, links and a button; a burger on phones opens the links full
	 * screen or as a simple list. Can keep its section on top while scrolling.
	 *
	 * @param array  $a       Atts.
	 * @param string $content Unused.
	 * @param string $inner   Unused.
	 * @param string $mark    Markers.
	 * @param bool   $edit    Editor.
	 * @return string
	 */
	private static function r_menu( $a, $content, $inner, $mark, $edit ) {
		static $n = 0;
		++$n;
		$id    = 'w87v-menu-' . $n;
		$path  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : '/';
		$links = self::menu_links( $a['menu'] );
		$li    = '';
		foreach ( $links as $link ) {
			$on  = ! $edit && self::menu_current( $link[1], $path );
			$li .= '<li' . ( $on ? ' class="is-current"' : '' ) . '><a href="' . esc_url( $edit ? '#' : $link[1] ) . '"' . ( $on ? ' aria-current="page"' : '' ) . '>' . esc_html( $link[0] ) . '</a></li>';
		}
		if ( '' === $li && $edit ) {
			$li = '<li><span class="w87v-empty">' . esc_html__( 'Add a menu under Appearance → Menus.', 'w87-viza' ) . '</span></li>';
		}
		$brand = '';
		if ( '1' === $a['logo'] ) {
			$logo  = (int) get_theme_mod( 'custom_logo' );
			$img   = $logo ? wp_get_attachment_image( $logo, 'medium', false, array( 'class' => 'w87v-menu__logo', 'alt' => get_bloginfo( 'name' ) ) ) : '';
			$brand = '<a class="w87v-menu__brand" href="' . esc_url( $edit ? '#' : home_url( '/' ) ) . '" rel="home">' . ( '' !== $img ? $img : '<span>' . esc_html( get_bloginfo( 'name' ) ) . '</span>' ) . '</a>';
		}
		$button = '' !== $a['button'] ? '<a class="w87v-btn is-primary is-sm w87v-menu__cta" href="' . esc_url( $edit || '' === $a['url'] ? '#' : $a['url'] ) . '">' . esc_html( $a['button'] ) . '</a>' : '';
		$more   = implode(
			' ',
			array_filter(
				array(
					'1' === $a['sticky'] ? 'is-sticky' : '',
					'dropdown' === $a['phone'] ? 'is-dropdown' : 'is-fullscreen',
					'dark' === $a['tone'] ? 'is-dark' : 'is-light',
				)
			)
		);
		return '<div' . self::wrap( 'menu', $a, $more, array(), $mark ) . ' data-w87v-menu>'
			. $brand
			. '<button type="button" class="w87v-menu__toggle" aria-expanded="false" aria-controls="' . esc_attr( $id ) . '"><span></span><span></span><span></span><span class="screen-reader-text">' . esc_html__( 'Menu', 'w87-viza' ) . '</span></button>'
			. '<nav class="w87v-menu__nav" id="' . esc_attr( $id ) . '" aria-label="' . esc_attr__( 'Main', 'w87-viza' ) . '"><ul>' . $li . '</ul>' . $button . '</nav>'
			. '</div>';
	}

	/**
	 * Lines of a List element: array( icon, text ). Pure.
	 *
	 * @param string $items Text, one item per line; "icon: text" picks an icon.
	 * @param string $icon  Default icon.
	 * @return array<int,array{0:string,1:string}>
	 */
	public static function list_items( $items, $icon ) {
		$out = array();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $items ) as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			$use = $icon;
			if ( preg_match( '/^([a-z][a-z0-9-]{1,20}):\s*(.+)$/', $line, $m ) && isset( W87_Viza_Icons::PATHS[ $m[1] ] ) ) {
				$use  = $m[1];
				$line = $m[2];
			}
			$out[] = array( $use, $line );
		}
		return $out;
	}

	/**
	 * Lines of a Logo wall: name, groups, image. Pure.
	 *
	 * @param string $items "Name | groups | image" per line.
	 * @return array<int,array{name:string,groups:string[],image:string}>
	 */
	public static function logo_items( $items ) {
		$out = array();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $items ) as $line ) {
			$parts = array_map( 'trim', explode( '|', $line ) );
			if ( count( $parts ) < 2 || '' === $parts[0] ) {
				continue;
			}
			$image = end( $parts );
			$group = 3 <= count( $parts ) ? $parts[1] : '';
			if ( ! preg_match( '#^(https?:)?//|^/#', $image ) ) {
				continue;
			}
			$out[] = array(
				'name'   => $parts[0],
				'groups' => array_values( array_filter( array_map( 'sanitize_key', preg_split( '/[\s,]+/', strtolower( $group ) ) ) ) ),
				'image'  => $image,
			);
		}
		return $out;
	}

	/**
	 * List.
	 *
	 * @param array  $a       Atts.
	 * @param string $content Unused.
	 * @param string $inner   Unused.
	 * @param string $mark    Markers.
	 * @param bool   $edit    Editor.
	 * @return string
	 */
	private static function r_list( $a, $content, $inner, $mark, $edit ) {
		$li = '';
		foreach ( self::list_items( $a['items'], $a['icon'] ) as $item ) {
			$li .= '<li><span class="w87v-list__icon" style="color:' . esc_attr( self::color_css( $a['color'] ) ) . '">' . W87_Viza_Icons::svg( $item[0], 'stacked' === $a['look'] ? 30 : 18 ) . '</span><span class="w87v-list__text">' . self::text( $item[1] ) . '</span></li>';
		}
		$style = array(
			'--w87v-cols' => (string) max( 1, (int) $a['columns'] ),
			'font-size'   => (int) $a['size'] > 0 ? (int) $a['size'] . 'px' : '',
		);
		return '<div' . self::wrap( 'list', $a, 'is-' . $a['look'], $style, $mark ) . '><ul class="w87v-list__items">' . $li . '</ul></div>';
	}

	/**
	 * Number (stat).
	 *
	 * @param array  $a       Atts.
	 * @param string $content Unused.
	 * @param string $inner   Unused.
	 * @param string $mark    Markers.
	 * @param bool   $edit    Editor.
	 * @return string
	 */
	private static function r_stat( $a, $content, $inner, $mark, $edit ) {
		$number = $a['number'];
		if ( '' !== $a['count'] ) {
			$cat    = get_category_by_slug( $a['count'] );
			$number = $cat ? number_format_i18n( (int) $cat->count ) : '0';
		}
		$icon = 'none' === $a['look'] ? '' : '<span class="w87v-stat__icon" style="color:' . esc_attr( self::color_css( $a['color'] ) ) . '">' . W87_Viza_Icons::svg( $a['icon'], 'above' === $a['look'] ? 36 : 30 ) . '</span>';
		$body = '<span class="w87v-stat__body"><span class="w87v-stat__number"' . ( '' === $a['count'] ? self::ed( $edit, 'number' ) : '' ) . '>' . esc_html( $number ) . '</span>'
			. ( '' !== $a['label'] || $edit ? '<span class="w87v-stat__label"' . self::ed( $edit, 'label' ) . '>' . esc_html( $a['label'] ) . '</span>' : '' )
			. ( '' !== $a['text'] ? '<span class="w87v-stat__text">' . self::text( nl2br( esc_html( $a['text'] ) ) ) . '</span>' : '' ) . '</span>';
		return '<div' . self::wrap( 'stat', $a, 'is-' . $a['look'], array(), $mark ) . '>' . $icon . $body . '</div>';
	}

	/**
	 * Logo wall, with optional filter buttons and search (front script in viza.js).
	 *
	 * @param array  $a       Atts.
	 * @param string $content Unused.
	 * @param string $inner   Unused.
	 * @param string $mark    Markers.
	 * @param bool   $edit    Editor.
	 * @return string
	 */
	private static function r_logos( $a, $content, $inner, $mark, $edit ) {
		$items = self::logo_items( $a['items'] );
		if ( ! $items ) {
			return '<div' . self::wrap( 'logos', $a, 'is-empty', array(), $mark ) . '>' . ( $edit ? '<p class="w87v-empty">' . esc_html__( 'Add logos in the settings: one per line, Name | groups | image address.', 'w87-viza' ) . '</p>' : '' ) . '</div>';
		}
		$bar     = '';
		$filters = array_values( array_filter( array_map( 'trim', explode( ',', (string) $a['filters'] ) ) ) );
		if ( $filters || '1' === $a['search'] ) {
			$bar = '<div class="w87v-logos__bar">';
			if ( $filters ) {
				$bar .= '<div class="w87v-logos__filters" role="group" aria-label="' . esc_attr__( 'Filter', 'w87-viza' ) . '"><button type="button" class="is-active" data-w87v-filter="" aria-pressed="true">' . esc_html__( 'All', 'w87-viza' ) . '</button>';
				foreach ( $filters as $f ) {
					$bar .= '<button type="button" data-w87v-filter="' . esc_attr( sanitize_key( $f ) ) . '" aria-pressed="false">' . esc_html( $f ) . '</button>';
				}
				$bar .= '</div>';
			}
			if ( '1' === $a['search'] ) {
				$bar .= '<label class="w87v-logos__search"><span class="screen-reader-text">' . esc_html__( 'Search', 'w87-viza' ) . '</span>' . W87_Viza_Icons::svg( 'search', 16 ) . '<input type="search" placeholder="' . esc_attr__( 'Search…', 'w87-viza' ) . '" autocomplete="off"></label>';
			}
			$bar .= '</div>';
		}
		$li = '';
		foreach ( $items as $item ) {
			$img = '<img src="' . esc_url( $item['image'] ) . '" alt="' . esc_attr( $item['name'] ) . '" loading="lazy" decoding="async">';
			if ( '' !== $a['url'] && ! $edit ) {
				$img = '<a href="' . esc_url( $a['url'] ) . '">' . $img . '</a>';
			}
			$li .= '<li data-w87v-groups="' . esc_attr( implode( ' ', $item['groups'] ) ) . '" data-w87v-name="' . esc_attr( strtolower( $item['name'] ) ) . '" title="' . esc_attr( $item['name'] ) . '">' . $img . '</li>';
		}
		$style = array(
			'--w87v-cols' => (string) max( 2, (int) $a['columns'] ),
			'--w87v-logo' => max( 24, (int) $a['height'] ) . 'px',
		);
		$more  = 'is-' . $a['look'] . ( '1' === $a['gray'] ? ' is-gray' : '' );
		return '<div' . self::wrap( 'logos', $a, $more, $style, $mark ) . ' data-w87v-logos>' . $bar . '<ul class="w87v-logos__grid">' . $li . '</ul><p class="w87v-logos__none" role="status" aria-live="polite" hidden>' . esc_html__( 'Nothing matches.', 'w87-viza' ) . '</p></div>';
	}

	/**
	 * Post list with "Load more" (front script in viza.js). Posts beyond the
	 * first ones are in the page, hidden, up to 200.
	 *
	 * @param array  $a       Atts.
	 * @param string $content Unused.
	 * @param string $inner   Unused.
	 * @param string $mark    Markers.
	 * @param bool   $edit    Editor.
	 * @return string
	 */
	private static function r_posts( $a, $content, $inner, $mark, $edit ) {
		$show  = max( 1, (int) $a['show'] );
		$query = array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => '' === $a['more'] ? $show : 200,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		);
		$ids = array_values( array_filter( array_map( 'absint', explode( ',', (string) $a['ids'] ) ) ) );
		if ( $ids ) {
			$query['post__in']       = $ids;
			$query['orderby']        = 'post__in';
			$query['posts_per_page'] = count( $ids );
		} elseif ( '' !== $a['category'] ) {
			$query['category_name'] = $a['category'];
		}
		$current = (int) get_queried_object_id();
		if ( '1' === $a['exclude'] && $current && is_singular( 'post' ) ) {
			$query['post__not_in'] = array( $current );
		}
		$posts = get_posts( $query );
		if ( ! $posts ) {
			return '<div' . self::wrap( 'posts', $a, 'is-empty', array(), $mark ) . '>' . ( $edit ? '<p class="w87v-empty">' . esc_html__( 'No posts yet.', 'w87-viza' ) . '</p>' : '' ) . '</div>';
		}
		$li = '';
		foreach ( $posts as $n => $post ) {
			$url   = $edit ? '#' : get_permalink( $post );
			$title = get_the_title( $post );
			$thumb = get_the_post_thumbnail_url( $post, 'medium_large' );
			$name  = $thumb ? '' : trim( (string) get_post_meta( $post->ID, W87_Viza_Front::CLIENT_META, true ) );
			$pic   = '<span class="w87v-posts__pic">' . ( $thumb ? '<img src="' . esc_url( $thumb ) . '" alt="" loading="lazy" decoding="async">' : ( '' !== $name ? '<span class="w87v-posts__name">' . esc_html( $name ) . '</span>' : '' ) ) . '</span>';
			$li   .= '<li' . ( $n >= $show ? ' hidden' : '' ) . '><a class="w87v-posts__media" href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true">' . $pic . '</a><div class="w87v-posts__body">'
				. ( '' !== $a['eyebrow'] ? '<p class="w87v-posts__eyebrow">' . esc_html( $a['eyebrow'] ) . '</p>' : '' )
				. '<h3 class="w87v-posts__title"><a href="' . esc_url( $url ) . '">' . self::split_title( $title, $a['split'] ) . '</a></h3>'
				. ( '' !== $a['link'] ? '<a class="w87v-posts__more" href="' . esc_url( $url ) . '">' . esc_html( $a['link'] ) . '<span class="screen-reader-text">: ' . esc_html( $title ) . '</span> <span aria-hidden="true">→</span></a>' : '' )
				. '</div>'
				. ( '1' === $a['arrow'] ? '<a class="w87v-posts__arrow" href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>' : '' )
				. '</li>';
		}
		$button = '' !== $a['more'] && count( $posts ) > $show ? '<div class="w87v-posts__foot"><button type="button" class="w87v-btn is-primary" data-w87v-more="' . esc_attr( (string) $show ) . '">' . esc_html( $a['more'] ) . ' <span aria-hidden="true">↓</span></button></div>' : '';
		$style  = array( '--w87v-cols' => (string) max( 1, (int) $a['columns'] ) );
		return '<div' . self::wrap( 'posts', $a, 'is-' . $a['look'], $style, $mark ) . ' data-w87v-posts><ul class="w87v-posts__list">' . $li . '</ul>' . $button . '</div>';
	}

	/**
	 * Client and role of an announcement: the "Client" custom field, else
	 * the part of the title before the split word; the role after it. Pure.
	 *
	 * @param string $title  Title.
	 * @param string $split  Split word, or "".
	 * @param string $client Client from the post, or "".
	 * @return array{0:string,1:string}
	 */
	public static function title_parts( $title, $split, $client ) {
		$title  = trim( wp_strip_all_tags( html_entity_decode( (string) $title, ENT_QUOTES, 'UTF-8' ) ) );
		$client = trim( (string) $client );
		$role   = '';
		$split  = trim( (string) $split );
		if ( '' !== $split && preg_match( '/^(.*?)\s+(?:' . self::split_words( $split ) . ')\s+(.+)$/iu', $title, $m ) ) {
			$client = '' !== $client ? $client : trim( $m[1] );
			$role   = trim( $m[2] );
		}
		return array( $client, $role );
	}

	/**
	 * Split words ("Hires|Appoints") as a regex alternation. Pure.
	 *
	 * @param string $split Words separated by |.
	 * @return string
	 */
	private static function split_words( $split ) {
		$words = array_filter( array_map( 'trim', explode( '|', (string) $split ) ), 'strlen' );
		return implode(
			'|',
			array_map(
				static function ( $w ) {
					return preg_quote( $w, '/' );
				},
				$words
			)
		);
	}

	/**
	 * A post title, split at a word into a bold first part and the rest
	 * ("Acme" / "Hires Chief Executive Officer"). Escaped HTML.
	 *
	 * @param string $title Title.
	 * @param string $split Split word, or "".
	 * @return string
	 */
	private static function split_title( $title, $split ) {
		$plain = trim( wp_strip_all_tags( html_entity_decode( (string) $title, ENT_QUOTES, 'UTF-8' ) ) );
		$split = trim( (string) $split );
		if ( '' !== $split && preg_match( '/^(.*?)\\s+((?:' . self::split_words( $split ) . ')\\s+.+)$/iu', $plain, $m ) ) {
			return '<span class="w87v-posts__client">' . esc_html( $m[1] ) . '</span> <span class="w87v-posts__role">' . esc_html( $m[2] ) . '</span>';
		}
		return esc_html( $plain );
	}

	/**
	 * Post page: the post being viewed, for a theme's single template.
	 *
	 * @param array  $a       Atts.
	 * @param string $content Unused.
	 * @param string $inner   Unused.
	 * @param string $mark    Markers.
	 * @param bool   $edit    Editor.
	 * @return string
	 */
	private static function r_post( $a, $content, $inner, $mark, $edit ) {
		$post = get_post();
		if ( ! $post || 'post' !== $post->post_type ) {
			return $edit ? '<div' . self::wrap( 'post', $a, 'is-empty', array(), $mark ) . '><p class="w87v-empty">' . esc_html__( 'Shows the post being viewed.', 'w87-viza' ) . '</p></div>' : '';
		}
		wp_enqueue_style( 'w87-viza', W87_VIZA_URL . 'assets/viza.css', array(), W87_VIZA_VERSION );

		$id     = (int) $post->ID;
		$cats   = get_the_category( $id );
		$news   = '' !== $a['category'] && has_category( $a['category'], $post );
		$title  = get_the_title( $post );
		$label  = $news && '' !== $a['eyebrow'] ? $a['eyebrow'] : ( $cats ? $cats[0]->name : '' );
		$date   = '<time datetime="' . esc_attr( get_the_date( 'c', $post ) ) . '">' . esc_html( get_the_date( '', $post ) ) . '</time>';
		$cal    = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15.5" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4"/></svg>';
		$body   = apply_filters( 'the_content', $post->post_content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core filter.
		$client = trim( (string) get_post_meta( $id, W87_Viza_Front::CLIENT_META, true ) );

		list( $client, $role ) = self::title_parts( $title, $a['split'], $client );

		$html  = '<section class="w87v-pp__hero"><div class="w87v-pp__wrap">';
		$html .= '' !== $label ? '<p class="w87v-pp__eyebrow">' . esc_html( $label ) . '</p>' : '';
		$html .= '<h1 class="w87v-pp__title">' . esc_html( wp_strip_all_tags( $title ) ) . '</h1></div></section>';
		$html .= '<div class="w87v-pp__wrap w87v-pp__meta">' . $cal . ( '' !== $label ? '<span>' . esc_html( $label ) . '</span><span class="w87v-pp__sep" aria-hidden="true"></span>' : '' ) . $date . '</div>';

		if ( '' === trim( wp_strip_all_tags( $body ) ) && $news && '' !== $a['fallback'] ) {
			$body = '<p>' . wp_kses(
				strtr(
					$a['fallback'],
					array(
						'{site}'   => esc_html( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
						'{client}' => esc_html( '' !== $client ? $client : __( 'our client', 'w87-viza' ) ),
						'{role}'   => esc_html( '' !== $role ? $role : __( 'leadership role', 'w87-viza' ) ),
					)
				),
				array(
					'strong' => array(),
					'em'     => array(),
					'b'      => array(),
					'br'     => array(),
				)
			) . '</p>';
		}

		$side = '';
		if ( $news ) {
			$logo  = get_the_post_thumbnail( $post, 'medium_large', array( 'alt' => '' !== $client ? $client : '' ) );
			$photo = '' !== $a['panel_img'] ? self::image( $a['panel_img'] )[1] : '';
			$panel = '<div class="w87v-pp__logo"' . ( '' !== $photo ? ' style="--w87v-pp-bg:url(' . esc_url( $photo ) . ')"' : '' ) . '>'
				. ( $logo ? $logo : '<span class="w87v-pp__logo-name">' . esc_html( '' !== $client ? $client : wp_strip_all_tags( $title ) ) . '</span>' ) . '</div>';
			$rows  = array();
			if ( '' !== $client ) {
				$rows[] = array( 'building', __( 'Client:', 'w87-viza' ), $client );
			}
			if ( '' !== $role ) {
				$rows[] = array( 'users', __( 'Role:', 'w87-viza' ), $role );
			}
			if ( '' !== $a['status'] ) {
				$rows[] = array( 'check', __( 'Status:', 'w87-viza' ), $a['status'] );
			}
			$list = '';
			foreach ( $rows as $row ) {
				$list .= '<li>' . W87_Viza_Icons::svg( $row[0] ) . '<span><strong>' . esc_html( $row[1] ) . '</strong> ' . esc_html( $row[2] ) . '</span></li>';
			}
			$side = '<aside class="w87v-pp__side">' . $panel . ( '' !== $list ? '<ul class="w87v-pp__facts">' . $list . '</ul>' : '' ) . '</aside>';
		} elseif ( has_post_thumbnail( $post ) ) {
			$body = '<figure class="w87v-pp__image">' . get_the_post_thumbnail( $post, 'large' ) . '</figure>' . $body;
		}

		$html .= '<div class="w87v-pp__wrap w87v-pp__grid' . ( '' !== $side ? ' has-side' : '' ) . '"><div class="w87v-pp__body">' . $body . '</div>' . $side . '</div>';

		$count = (int) $a['related'];
		if ( $count > 0 ) {
			$query = array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'posts_per_page'      => $count,
				'post__not_in'        => array( $id ),
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			);
			if ( $news ) {
				$query['category_name'] = $a['category'];
			} elseif ( $cats ) {
				$query['cat'] = (int) $cats[0]->term_id;
			}
			$li = '';
			foreach ( get_posts( $query ) as $rel ) {
				$url   = get_permalink( $rel );
				$rt    = wp_strip_all_tags( get_the_title( $rel ) );
				$thumb = get_the_post_thumbnail_url( $rel, 'medium' );
				$name  = $thumb ? '' : trim( (string) get_post_meta( $rel->ID, W87_Viza_Front::CLIENT_META, true ) );
				if ( ! $thumb && '' === $name && $news ) {
					$name = self::title_parts( $rt, $a['split'], '' )[0];
				}
				$li .= '<li><a class="w87v-pp__tile" href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true">'
					. ( $thumb ? '<img src="' . esc_url( $thumb ) . '" alt="" loading="lazy" decoding="async">' : '<span>' . esc_html( $name ) . '</span>' )
					. '</a><div><a class="w87v-pp__rel-title" href="' . esc_url( $url ) . '">' . esc_html( $rt ) . '</a>'
					. ( '' !== $a['more'] ? '<a class="w87v-pp__rel-more" href="' . esc_url( $url ) . '">' . esc_html( $a['more'] ) . '<span class="screen-reader-text">: ' . esc_html( $rt ) . '</span> <span aria-hidden="true">→</span></a>' : '' )
					. '</div></li>';
			}
			$html .= '' !== $li ? '<div class="w87v-pp__wrap w87v-pp__related"><ul>' . $li . '</ul></div>' : '';
		}

		return '<div class="w87v"><div' . self::wrap( 'post', $a, $news ? 'is-announcement' : 'is-article', array(), $mark ) . '>' . $html . '</div></div>';
	}

	/**
	 * Plain text with line breaks.
	 *
	 * @param string $content Text.
	 * @return string
	 */
	private static function text( $content ) {
		return wp_kses( (string) $content, array( 'br' => array(), 'em' => array(), 'strong' => array(), 'b' => array(), 'i' => array(), 'span' => array( 'class' => true ) ) );
	}

	/* ------------------------------------------------------------------ */
	/* Shortcodes (for content shown outside the page body, e.g. excerpts)  */
	/* ------------------------------------------------------------------ */

	/**
	 * Register [w87_*] shortcodes. The page body itself is drawn from the
	 * parsed tree (W87_Viza_Front); these cover everywhere else.
	 *
	 * @return void
	 */
	public static function shortcodes() {
		foreach ( array_keys( self::all() ) as $type ) {
			add_shortcode(
				W87_Viza_Format::PREFIX . $type,
				static function ( $atts, $content = '' ) use ( $type ) {
					$atts = is_array( $atts ) ? array_map( array( 'W87_Viza_Format', 'decode' ), $atts ) : array();
					$node = array(
						'type'     => $type,
						'atts'     => $atts,
						'content'  => '',
						'children' => array(),
					);
					if ( in_array( $type, self::CONTAINERS, true ) ) {
						$node['children'] = W87_Viza_Format::parse( (string) $content, self::CONTAINERS );
					} else {
						$node['content'] = W87_Viza_Format::trim_content( (string) $content );
					}
					return self::render_node( $node );
				}
			);
		}
	}
}
