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
				'fields' => array(
					'width'      => array( 'select', __( 'Width', 'w87-viza' ), 'layout', __( 'Size', 'w87-viza' ), '1/1', array( 'options' => array_combine( array_keys( self::WIDTHS ), array_keys( self::WIDTHS ) ) ) ),
					'valign'     => array( 'select', __( 'Vertical alignment', 'w87-viza' ), 'layout', __( 'Size', 'w87-viza' ), 'start', array( 'options' => array( 'start' => __( 'Top', 'w87-viza' ), 'center' => __( 'Middle', 'w87-viza' ), 'end' => __( 'Bottom', 'w87-viza' ) ) ) ),
					'text_align' => array( 'select', __( 'Text alignment', 'w87-viza' ), 'layout', __( 'Size', 'w87-viza' ), 'left', array( 'options' => $align ) ),
					'padding'    => array( 'range', __( 'Inner space', 'w87-viza' ), 'layout', __( 'Spacing', 'w87-viza' ), '0', array( 'min' => 0, 'max' => 80, 'step' => 4, 'unit' => 'px' ) ),
					'bg_color'   => array( 'color', __( 'Background', 'w87-viza' ), 'style', __( 'Background & media', 'w87-viza' ), '' ),
					'radius'     => array( 'range', __( 'Rounded corners', 'w87-viza' ), 'style', __( 'Background & media', 'w87-viza' ), '0', array( 'min' => 0, 'max' => 40, 'step' => 2, 'unit' => 'px' ) ),
				),
			),
			'heading'     => array(
				'label'  => __( 'Heading', 'w87-viza' ),
				'desc'   => __( 'Title or intro', 'w87-viza' ),
				'icon'   => 'heading',
				'group'  => 'start',
				'text'   => 'content',
				'fields' => array_merge(
					array(
						'content' => array( 'textarea', __( 'Heading', 'w87-viza' ), 'content', '', __( 'Your heading', 'w87-viza' ), array( 'plain' => true ) ),
						'tag'     => array( 'select', __( 'Level', 'w87-viza' ), 'content', '', 'h2', array( 'options' => array( 'h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'p' => __( 'Paragraph', 'w87-viza' ) ) ) ),
						'look'    => array( 'select', __( 'Look', 'w87-viza' ), 'style', __( 'Text', 'w87-viza' ), 'normal', array( 'options' => array( 'normal' => __( 'Normal', 'w87-viza' ), 'display' => __( 'Display (large)', 'w87-viza' ), 'eyebrow' => __( 'Eyebrow (small caps)', 'w87-viza' ) ) ) ),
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
				'desc'   => __( 'Clear next step', 'w87-viza' ),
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
				'desc'   => __( 'Group related info', 'w87-viza' ),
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
						'look'    => array( 'select', __( 'Style', 'w87-viza' ), 'style', __( 'Card', 'w87-viza' ), 'outline', array( 'options' => array( 'outline' => __( 'Outline', 'w87-viza' ), 'shadow' => __( 'Shadow', 'w87-viza' ), 'tint' => __( 'Tinted', 'w87-viza' ), 'dark' => __( 'Dark', 'w87-viza' ) ) ) ),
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
						'shortcode' => array( 'text', __( 'Form shortcode', 'w87-viza' ), 'content', '', '', array( 'help' => __( 'From your form plugin, for example [wpforms id="12"] or [contact-form-7 id="34"].', 'w87-viza' ) ) ),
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
				$overlay = '<span class="w87v-overlay" style="opacity:' . esc_attr( (string) ( (int) $a['overlay'] / 100 ) ) . '" aria-hidden="true"></span>';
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
				$media = '<figure class="w87v-card__img"><img src="' . esc_url( $url ) . '" alt="" loading="lazy"></figure>';
			}
		}
		$title = '' !== $a['title'] || $edit ? '<h3 class="w87v-card__title" style="color:' . esc_attr( self::color_css( $a['accent'] ) ) . '"' . self::ed( $edit, 'title' ) . '>' . esc_html( $a['title'] ) . '</h3>' : '';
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
	 * Form: the form plugin's shortcode.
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
			return $edit ? '<div' . self::wrap( 'form', $a, 'is-empty', array(), $mark ) . '><div class="w87vz-empty">' . esc_html__( 'Paste your form plugin\'s shortcode in the settings', 'w87-viza' ) . '</div></div>' : '';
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
