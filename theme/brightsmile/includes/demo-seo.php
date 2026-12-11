<?php
/**
 * Accurate project identity, visible answers and social metadata for the fictional demo.
 *
 * @package BrightSmile
 */

defined( 'ABSPATH' ) || exit;
if ( defined( 'BOOKWELL_MARKETING_ACTIVE' ) ) {
	return; }

/**
 * Visible answers also used by the structured-data graph.
 *
 * @return array
 */
function brightsmile_demo_answers(): array {
	return array(
		'What is Bookwell?'                  => 'Bookwell is a personal WordPress project by Ahmed Aladdin: a custom appointment booking plugin and Bright Smile block theme for a fictional dental studio.',
		'Does this site run real WordPress?' => 'Yes. The public demo runs server-hosted WordPress, PHP and MySQL. Visitors can browse services and try the booking flow without starting WordPress Playground in their browsers.',
		'Are these real appointments?'       => 'No. Use fictional details. Demo booking emails are disabled, submitted contact details are replaced before booking storage, and demo bookings expire after 24 hours on a subsequent visit.',
		'How do I contact the developer?'    => 'Use Contact Ahmed to send a real project enquiry. Those enquiries are kept separately so Ahmed can reply. You can also explore his portfolio and other projects at aladdinpop.com.',
	);
}
add_filter(
	'document_title_parts',
	function ( $parts ) {
		if ( is_front_page() ) {
			$parts['title'] = 'Bookwell — Hosted WordPress Booking Demo';
			unset( $parts['tagline'] );
		}
		return $parts;
	}
);
add_action(
	'wp_head',
	function () {
		printf( '<link rel="icon" type="image/svg+xml" href="%s">' . "\n", esc_url( get_theme_file_uri( 'assets/favicon.svg' ) ) );
		printf( '<link rel="icon" type="image/png" sizes="32x32" href="%s">' . "\n", esc_url( get_theme_file_uri( 'assets/favicon-32.png' ) ) );
		printf( '<link rel="apple-touch-icon" sizes="180x180" href="%s">' . "\n", esc_url( get_theme_file_uri( 'assets/apple-touch-icon.png' ) ) );
		if ( ! is_front_page() ) {
			return; }
		$person    = array(
			'@type' => 'Person',
			'@id'   => 'https://aladdinpop.com/#person',
			'name'  => 'Ahmed Aladdin',
			'url'   => 'https://aladdinpop.com/',
		);
		$questions = array();
		foreach ( brightsmile_demo_answers() as $question => $answer ) {
			$questions[] = array(
				'@type'          => 'Question',
				'name'           => $question,
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => $answer,
				),
			);
		}
		$graph = array(
			'@context' => 'https://schema.org',
			'@graph'   => array(
				$person,
				array(
					'@type'     => 'WebSite',
					'@id'       => home_url( '/#website' ),
					'url'       => home_url( '/' ),
					'name'      => 'Bookwell — WordPress Booking Demo',
					'publisher' => array( '@id' => $person['@id'] ),
				),
				array(
					'@type'               => 'SoftwareSourceCode',
					'@id'                 => home_url( '/#software' ),
					'name'                => 'Bookwell',
					'codeRepository'      => 'https://github.com/Ahmed-Aladdin-Khidr/bookwell',
					'programmingLanguage' => array( 'PHP', 'JavaScript' ),
					'runtimePlatform'     => 'WordPress',
					'author'              => array( '@id' => $person['@id'] ),
					'description'         => 'A server-hosted WordPress booking plugin and block theme. Bright Smile Studio and its appointments are fictional demo content.',
				),
				array(
					'@type'      => 'FAQPage',
					'@id'        => home_url( '/#demo-answers' ),
					'mainEntity' => $questions,
				),
			),
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $graph, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP ) . '</script>' . "\n";
	},
	6
);
add_filter(
	'render_block_core/template-part',
	function ( $html, $block ) {
		if ( 'footer' !== ( $block['attrs']['slug'] ?? '' ) || ! is_front_page() ) {
			return $html; }
		$faq = '<section id="demo-answers" class="bs-demo-answers" aria-labelledby="demo-answers-title"><h2 id="demo-answers-title">About this WordPress demo</h2>';
		foreach ( brightsmile_demo_answers() as $question => $answer ) {
			$faq .= '<details><summary>' . esc_html( $question ) . '</summary><p>' . esc_html( $answer ) . '</p></details>';
		}
		return $faq . '</section>' . $html;
	},
	10,
	2
);
add_filter(
	'wp_sitemaps_add_provider',
	function ( $provider, $name ) {
		return 'users' === $name ? false : $provider;
	},
	10,
	2
);
