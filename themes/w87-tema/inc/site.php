<?php
/**
 * Site details for the header, footer and contact patterns: the contact
 * email from W87 Core's Site Profile, and links only to pages that exist.
 * Nothing here invents content: a missing page or email is left out.
 *
 * Patterns include this file themselves, so it also works when W87 Core
 * previews Tema before the theme is active.
 *
 * @package W87Tema
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'w87_tema_email' ) ) {
	/**
	 * The site's contact email from W87 Core (Tema > Theme Settings), or ''.
	 *
	 * @return string
	 */
	function w87_tema_email() {
		$email = '';
		if ( function_exists( 'w87_core' ) ) {
			$email = (string) w87_core()->profile()->value( 'site.email', '' );
		}
		$email = (string) apply_filters( 'w87_tema_email', $email );
		return is_email( $email ) ? $email : '';
	}
}

if ( ! function_exists( 'w87_tema_page_url' ) ) {
	/**
	 * URL of the first published page found at one of these addresses, or ''.
	 *
	 * @param string[] $paths Page paths, such as array( 'contact', 'contact-us' ).
	 * @return string
	 */
	function w87_tema_page_url( array $paths ) {
		foreach ( $paths as $path ) {
			$page = get_page_by_path( $path );
			if ( $page && 'publish' === $page->post_status ) {
				return (string) get_permalink( $page );
			}
		}
		return '';
	}
}

if ( ! function_exists( 'w87_tema_contact_url' ) ) {
	/**
	 * Where "Get in touch" goes: the Contact page, else the email, else ''.
	 *
	 * @return string
	 */
	function w87_tema_contact_url() {
		$url = w87_tema_page_url( array( 'contact', 'contact-us', 'get-in-touch' ) );
		if ( '' === $url && '' !== w87_tema_email() ) {
			$url = 'mailto:' . w87_tema_email();
		}
		return $url;
	}
}

if ( ! function_exists( 'w87_tema_footer_pages' ) ) {
	/**
	 * The site's own top-level pages for the footer: published, in menu
	 * order, without the home page and legal pages (those sit in the
	 * bottom bar).
	 *
	 * @param int $max Most pages to list.
	 * @return array<int,array{title:string,url:string}>
	 */
	function w87_tema_footer_pages( $max = 6 ) {
		$skip  = array_filter( array( (int) get_option( 'page_on_front' ), (int) get_option( 'wp_page_for_privacy_policy' ) ) );
		$pages = get_pages(
			array(
				'parent'      => 0,
				'sort_column' => 'menu_order,post_title',
				'post_status' => 'publish',
				'exclude'     => $skip,
				'number'      => $max,
			)
		);
		$out = array();
		foreach ( (array) $pages as $page ) {
			$out[] = array(
				'title' => get_the_title( $page ),
				'url'   => (string) get_permalink( $page ),
			);
		}
		return $out;
	}
}
