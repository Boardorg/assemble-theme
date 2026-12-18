<?php
/**
 * Module: summits-selector (wireframe 2, "Find your humans."): the explorer's
 * sheet, with the shared opener (explorer-opener) and one
 * summits-practice-detail panel per Community. A practice area with no
 * Communities yet (Finance) gets one panel of its own. Shares
 * content-explorer.js with the homepage, so both behave the same.
 *
 * Opens on the first Community with a summit to show. Without JavaScript the
 * opening panel shows and the choices do nothing.
 */

defined( 'ABSPATH' ) || exit;

$assemble_areas   = array();
$assemble_opening = '';
foreach ( assemble_practice_areas() as $assemble_key => $assemble_label ) {
	$assemble_communities = assemble_area_communities( $assemble_key );
	$assemble_panels      = array();

	// Same labels as the homepage explorer (Kristen's review, 2026-11-10).
	foreach ( $assemble_communities as $assemble_i => $assemble_community ) {
		$assemble_communities[ $assemble_i ]['label'] = assemble_community_pill_label( $assemble_community );
	}

	foreach ( $assemble_communities ? $assemble_communities : array( null ) as $assemble_community ) {
		$assemble_id       = $assemble_community ? $assemble_community['slug'] : 'area-' . $assemble_key;
		$assemble_panels[] = array(
			'id'        => $assemble_id,
			'community' => $assemble_community,
			// Up to two rows of cards, so a Community with many Summits (Manufacturing) shows them all.
			'summits'   => assemble_featured_summits( $assemble_community ? $assemble_community['slug'] : '', $assemble_key, 6 ),
		);
		if ( '' === $assemble_opening && end( $assemble_panels )['summits'] ) {
			$assemble_opening = $assemble_id;
		}
	}

	$assemble_areas[ $assemble_key ] = array(
		'label'       => $assemble_label,
		'communities' => $assemble_communities,
		'panels'      => $assemble_panels,
	);
}

// No summits anywhere: open on the first panel.
if ( '' === $assemble_opening ) {
	$assemble_opening = reset( $assemble_areas )['panels'][0]['id'] ?? '';
}

/** The panel id for a Community slug (or "area-<key>"). */
$assemble_panel_id = static fn ( string $id ): string => 'summits-' . sanitize_html_class( $id );

// The opener's intros: each Community's name and its Membership and Focus lines.
$assemble_opener       = array();
$assemble_opening_area = '';
foreach ( $assemble_areas as $assemble_key => $assemble_area ) {
	$assemble_opener[ $assemble_key ] = array(
		'label'  => $assemble_area['label'],
		'items'  => array(),
		'intros' => array(),
	);

	foreach ( $assemble_area['panels'] as $assemble_panel ) {
		$assemble_community = $assemble_panel['community'];
		$assemble_id        = $assemble_panel_id( $assemble_panel['id'] );
		// A Community gets no description line (Cale, 2026-12-18; it was the "X is an Assemble community…" boilerplate).
		$assemble_text      = $assemble_community
			? ''
			/* translators: 1: practice area, 2: "Communities". */
			: sprintf( __( '%1$s %2$s are on their way. Subscribe to hear when they launch.', 'assemble' ), $assemble_area['label'], assemble_label( 'communities' ) );

		// A Community gets its Membership and Focus lines, as in the other explorers (Cale, 2026-12-18).
		$assemble_opener[ $assemble_key ]['intros'][ $assemble_id ] = '<h3 class="explorer-name">' . esc_html( $assemble_community ? $assemble_community['label'] : $assemble_area['label'] ) . '</h3>'
			. ( '' !== $assemble_text ? '<p>' . esc_html( $assemble_text ) . '</p>' : '' )
			. ( $assemble_community ? assemble_explorer_facts( (string) $assemble_community['slug'] ) : '' );

		if ( $assemble_community ) {
			$assemble_opener[ $assemble_key ]['items'][] = array(
				'panel' => $assemble_id,
				'label' => $assemble_community['label'],
			);
		}
	}

	if ( isset( $assemble_opener[ $assemble_key ]['intros'][ $assemble_panel_id( $assemble_opening ) ] ) ) {
		$assemble_opening_area = $assemble_key;
	}
}
?>
<section class="summits-explorer" aria-labelledby="summits-selector-title" data-content-explorer data-explorer-hash="summits-">
	<div class="explorer-sheet" data-explorer-sheet data-area="<?php echo esc_attr( $assemble_opening_area ); ?>">
		<?php
		get_template_part(
			'template-parts/modules/explorer-opener',
			null,
			array(
				'title'    => __( 'Find your humans.', 'assemble' ),
				'title_id' => 'summits-selector-title',
				'opening'  => $assemble_panel_id( $assemble_opening ),
				'areas'    => $assemble_opener,
			)
		);
		?>
		<div class="explorer-page">
			<?php
			foreach ( $assemble_areas as $assemble_key => $assemble_area ) {
				foreach ( $assemble_area['panels'] as $assemble_panel ) {
					get_template_part(
						'template-parts/modules/summits-practice-detail',
						null,
						array(
							'id'         => $assemble_panel_id( $assemble_panel['id'] ),
							'area'       => $assemble_key,
							'area_label' => $assemble_area['label'],
							'community'  => $assemble_panel['community'],
							'summits'    => $assemble_panel['summits'],
							'open'       => $assemble_panel['id'] === $assemble_opening,
						)
					);
				}
			}
			?>
		</div>
	</div>
</section>
