<?php
/**
 * Content for templates: turns the Assemble Content feed's data into plain
 * arrays, so templates never call the plugin directly. Every function returns
 * an empty result when the plugin is inactive, and the templates render their
 * empty states.
 *
 * ⚠️ Listing a gated report as a card is deliberate (sign-ups). Nothing here
 * decides whether a report's body may be shown: that is the plugin's job.
 */

defined( 'ABSPATH' ) || exit;

/** Is the Assemble Content feed active, at 1.2.0 or later (topics and community queries)? */
function assemble_has_feed(): bool {
	return class_exists( 'AC_Field_Report_Renderer' ) && method_exists( 'AC_Query', 'topics' ) && method_exists( 'AC_Query', 'in_community' );
}

/**
 * The five public practice areas, in selector order, by their official names
 * (Cale, 2026-10-26). Keys are the shared `data-area` / Contentful
 * `community.practiceArea` keys (BUILD-INSTRUCTIONS §6.5).
 *
 * @return array<string,string> area key => public label.
 */
function assemble_practice_areas(): array {
	return array(
		'human-resources' => __( 'Human Resources', 'assemble' ),
		'manufacturing'   => __( 'Supply Chain & Manufacturing', 'assemble' ),
		'marketing'       => __( 'Marketing & Communications', 'assemble' ),
		'technology'      => __( 'Data & Technology', 'assemble' ),
		'finance'         => __( 'Finance & Legal', 'assemble' ),
	);
}

/** A practice-area key, or 'neutral' when it isn't one of ours. */
function assemble_area( string $area ): string {
	return isset( assemble_practice_areas()[ $area ] ) ? $area : 'neutral';
}

/**
 * Communities in one practice area, from the feed's community directory.
 *
 * @return array<int,array{slug:string,name:string,label:string,area:string,description:string}>
 */
function assemble_area_communities( string $area ): array {
	if ( ! class_exists( 'AC_Communities' ) ) {
		return array();
	}

	$communities = array();
	foreach ( AC_Communities::in_area( $area ) as $community ) {
		$name = (string) $community['name'];
		// A Network ("HR Network") is a whole Practice, not a Board: it's left
		// off every public list (Kristen's review, Cale 2026-11-10).
		if ( preg_match( '/\bNetwork$/', $name ) ) {
			continue;
		}
		$communities[] = array(
			'slug'        => (string) $community['slug'],
			'name'        => $name,
			// "Learning & Development Board" reads as "Learning & Development" in a pill row.
			'label'       => (string) preg_replace( '/\s+Board$/', '', $name ),
			'area'        => $area,
			'description' => assemble_first_sentence( (string) $community['boilerplate'] ),
		);
	}

	/**
	 * Filter the communities listed for a practice area (order, exclusions).
	 *
	 * @param array  $communities
	 * @param string $area
	 */
	return (array) apply_filters( 'assemble/area_communities', $communities, $area );
}

/**
 * A Community's label in a pill row: "Social Media" for SocialMedia.org,
 * "Healthcare Social Media" for SocialMedia.org Health, and no " Board" or
 * " Council" ("Digital Marketing & Communications"). The homepage explorer and
 * the Summits page share it, so the pills read the same everywhere.
 *
 * @param array{slug:string,name:string,label:string} $community From assemble_area_communities().
 */
function assemble_community_pill_label( array $community ): string {
	$labels = array(
		'socialmedia-org'        => __( 'Social Media', 'assemble' ),
		'socialmedia-org-health' => __( 'Healthcare Social Media', 'assemble' ),
	);

	return $labels[ $community['slug'] ] ?? (string) preg_replace( '/\s+(Board|Council)$/', '', (string) $community['name'] );
}

/** The first sentence of a paragraph of text. */
function assemble_first_sentence( string $text ): string {
	$text = trim( (string) preg_replace( '/\s+/', ' ', $text ) );

	return preg_match( '/^.+?[.!?](?=\s|$)/u', $text, $m ) ? $m[0] : $text;
}

/**
 * One Field Report as a card.
 *
 * `locked` is the plugin's answer to "would this visitor be refused?", for
 * the "Board Members only" label on cards. It never hides anything.
 *
 * @return array{id:int,title:string,url:string,excerpt:string,date:string,area:string,topic:?array{name:string,slug:string},image:?array,locked:bool,format:string}
 */
function assemble_story( WP_Post $post ): array {
	$entry  = AC_Field_Report_Renderer::data( $post->ID );
	$topics = AC_Query::topics( $post->ID );
	$image  = AC_Contentful::field( $entry, 'featuredImage' );

	return array(
		'id'      => (int) $post->ID,
		'title'   => get_the_title( $post ),
		'url'     => (string) get_permalink( $post ),
		// Field Reports show no summary line (the auto-built one is retired, Cale and
		// Kristen, 2026-12-07). Playbooks keep their written dek.
		'excerpt' => 'playbook' === $post->post_type ? (string) get_the_excerpt( $post ) : '',
		'date'    => (string) get_the_date( '', $post ),
		'area'    => assemble_area( class_exists( 'AC_Communities' ) ? AC_Communities::practice_area_for_post( $post->ID ) : '' ),
		'topic'   => $topics[0] ?? null,
		'image'   => is_array( $image ) ? $image : null,
		'locked'  => class_exists( 'AC_Audience' ) && 'denied' === AC_Audience::view_for( $post->ID ),
		// A content-type tag for anything that isn't a Field Report ("Playbook").
		'format'  => 'playbook' === $post->post_type ? assemble_label( 'playbook' ) : '',
	);
}

/**
 * Top stories: featured reports in their Contentful rank, then the newest.
 *
 * @return array<int,array> Cards from assemble_story().
 */
function assemble_top_stories( int $count = 4 ): array {
	return assemble_has_feed() ? array_map( 'assemble_story', AC_Query::stream( $count ) ) : array();
}

/**
 * The newest reports in one community.
 *
 * @return array<int,array> Cards from assemble_story().
 */
function assemble_community_stories( string $community_slug, int $count = 3 ): array {
	return assemble_has_feed() ? array_map( 'assemble_story', AC_Query::in_community( $community_slug, $count ) ) : array();
}

/**
 * Field Reports matching a search, newest first, as cards. A report matches on
 * its title or excerpt, on its Community ("social media" finds SocialMedia.org's
 * reports) or on one of its topics (Kristen, 2026-11-13: "social media" found
 * one report). Never on post_content: the stored body is the full rendered
 * report, and a match on it would reveal what a gated report says (see
 * inc/pages.php). Members-only pieces are dropped by assemble-core's query filter.
 *
 * @return array<int,array> Cards from assemble_story().
 */
function assemble_search_stories( string $terms, int $count = 12 ): array {
	if ( ! assemble_has_feed() || '' === trim( $terms ) ) {
		return array();
	}

	$base = array(
		'post_type'           => AC_Field_Report_Type::POST_TYPE,
		'post_status'         => 'publish',
		'posts_per_page'      => $count,
		'orderby'             => 'date',
		'order'               => 'DESC',
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	);

	$posts = ( new WP_Query( array_merge( $base, array( 's' => $terms, 'search_columns' => array( 'post_title', 'post_excerpt' ) ) ) ) )->posts;

	$matches = assemble_search_matches( $terms );
	if ( $matches['communities'] ) {
		$posts = array_merge(
			$posts,
			( new WP_Query(
				array_merge(
					$base,
					array(
						'tax_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one indexed term lookup.
							array(
								'taxonomy' => AC_Field_Report_Type::TAXONOMY,
								'field'    => 'slug',
								'terms'    => wp_list_pluck( $matches['communities'], 'slug' ),
							),
						),
					)
				)
			) )->posts
		);
	}
	if ( $matches['topics'] ) {
		$posts = array_merge(
			$posts,
			( new WP_Query(
				array_merge(
					$base,
					array(
						'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- one indexed key, a few values.
							array(
								'key'     => '_ac_topic',
								'value'   => wp_list_pluck( $matches['topics'], 'slug' ),
								'compare' => 'IN',
							),
						),
					)
				)
			) )->posts
		);
	}

	// One copy of each, newest first.
	$unique = array();
	foreach ( $posts as $post ) {
		$unique[ $post->ID ] = $post;
	}
	usort( $unique, static fn( WP_Post $a, WP_Post $b ): int => strcmp( $b->post_date_gmt, $a->post_date_gmt ) );

	return array_map( 'assemble_story', array_slice( $unique, 0, $count ) );
}

/**
 * Communities and topics whose names match a search, for search results and
 * their "Browse" links. Letters and digits only, so "social media",
 * "SocialMedia.org" and "socialmedia" all find SocialMedia.org.
 *
 * @return array{communities: array<int,array{slug:string,name:string,url:string}>, topics: array<int,array{slug:string,name:string,url:string}>}
 */
function assemble_search_matches( string $terms ): array {
	static $cache = array();

	$key = strtolower( (string) preg_replace( '/[^a-z0-9]+/i', '', $terms ) );
	if ( isset( $cache[ $key ] ) ) {
		return $cache[ $key ];
	}

	$found = array(
		'communities' => array(),
		'topics'      => array(),
	);
	if ( strlen( $key ) < 3 ) {
		return $cache[ $key ] = $found;
	}

	$squash = static fn( string $text ): string => strtolower( (string) preg_replace( '/[^a-z0-9]+/i', '', $text ) );

	foreach ( array_keys( assemble_practice_areas() ) as $area ) {
		foreach ( assemble_area_communities( $area ) as $community ) {
			foreach ( array( $community['name'], $community['label'], assemble_community_pill_label( $community ), $community['slug'] ) as $name ) {
				$name = $squash( (string) $name );
				if ( '' !== $name && ( str_contains( $name, $key ) || ( strlen( $name ) >= 6 && str_contains( $key, $name ) ) ) ) {
					$found['communities'][ $community['slug'] ] = array(
						'slug' => $community['slug'],
						'name' => $community['name'],
						'url'  => assemble_community_url( $community['slug'] ),
					);
					break;
				}
			}
		}
	}

	global $wpdb;
	$like  = '%' . $wpdb->esc_like( sanitize_title( $terms ) ) . '%';
	$slugs = (array) $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_ac_topic' AND meta_value LIKE %s LIMIT 12", $like ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- a small distinct list, once per search.
	foreach ( $slugs as $slug ) {
		$name = function_exists( 'assemble_insights_topic_name' ) ? assemble_insights_topic_name( (string) $slug ) : '';
		if ( '' !== $name ) {
			$found['topics'][ $slug ] = array(
				'slug' => (string) $slug,
				'name' => $name,
				'url'  => assemble_topic_url( (string) $slug ),
			);
		}
	}

	$found['communities'] = array_values( $found['communities'] );
	$found['topics']      = array_values( $found['topics'] );

	return $cache[ $key ] = $found;
}

/** Where a community's full list of Insights lives. */
function assemble_community_url( string $community_slug ): string {
	if ( class_exists( 'AC_Field_Report_Type' ) ) {
		$link = get_term_link( $community_slug, AC_Field_Report_Type::TAXONOMY );
		if ( ! is_wp_error( $link ) ) {
			return $link;
		}
	}

	return assemble_insights_url();
}

/** The Insights index (the Field Reports archive). */
function assemble_insights_url(): string {
	$link = post_type_exists( 'field_report' ) ? get_post_type_archive_link( 'field_report' ) : false;

	return $link ? $link : home_url( '/insights/' );
}

/**
 * The active "Homepage hero" Site Feature from Contentful, or null. The homepage
 * shows it as the "Latest benchmark" card.
 *
 * @return array<string,mixed>|null
 */
function assemble_homepage_feature(): ?array {
	return class_exists( 'AC_Site_Features' ) ? AC_Site_Features::homepage_hero() : null;
}

/**
 * A Contentful image (Images API) with a srcset across the guide's IMG slots.
 * Contentful resizes and serves it from its CDN, so nothing is stored here
 * (BUILD-INSTRUCTIONS §6.2 change #4). '' when there is no image.
 *
 * @param array|null $asset Contentful asset payload from _ac_data.
 * @param string     $ratio "16:9" (L slots) or "1:1" (S slots).
 * @param string     $sizes The `sizes` attribute.
 */
function assemble_cf_image( ?array $asset, string $ratio = '16:9', string $sizes = '100vw', string $class = '', string $loading = 'lazy' ): string {
	$url = class_exists( 'AC_Contentful' ) ? AC_Contentful::asset_url( $asset ) : '';
	if ( '' === $url ) {
		return '';
	}

	$widths = '1:1' === $ratio ? array( 80, 192, 400, 600 ) : array( 320, 720, 1440, 2400 );
	$srcset = array();
	foreach ( $widths as $width ) {
		$height   = '1:1' === $ratio ? $width : (int) round( $width * 9 / 16 );
		$srcset[] = esc_url( add_query_arg( array( 'w' => $width, 'h' => $height, 'fit' => 'fill', 'fm' => 'webp', 'q' => 80 ), $url ) ) . ' ' . $width . 'w';
	}

	$alt = (string) ( $asset['fields']['description'] ?? $asset['fields']['title'] ?? '' );

	return sprintf(
		'<img src="%1$s" srcset="%2$s" sizes="%3$s" alt="%4$s" loading="%5$s" decoding="async"%6$s>',
		esc_url( add_query_arg( array( 'w' => $widths[1], 'fm' => 'webp', 'q' => 80 ), $url ) ),
		implode( ', ', $srcset ),
		esc_attr( $sizes ),
		esc_attr( $alt ),
		esc_attr( $loading ),
		$class ? ' class="' . esc_attr( $class ) . '"' : ''
	);
}

/**
 * Is this featured image a chart hero from the assemble-charts kit (asset IDs
 * `hero-…` and `chart-…`)? Small cards zoom into a chart's top left so the
 * question and headline number stay readable (IMAGE-STYLE-SPEC §1).
 *
 * @param array|null $asset Contentful asset payload.
 */
function assemble_is_chart_image( ?array $asset ): bool {
	$id = (string) ( $asset['sys']['id'] ?? '' );
	if ( '' === $id ) {
		// Images API URLs carry the asset ID: //images.ctfassets.net/<space>/<asset id>/<hash>/<file>.
		$path = (string) wp_parse_url( (string) ( $asset['fields']['file']['url'] ?? '' ), PHP_URL_PATH );
		$id   = (string) ( explode( '/', trim( $path, '/' ) )[1] ?? '' );
	}

	return str_starts_with( $id, 'hero-' ) || str_starts_with( $id, 'chart-' );
}

/**
 * A card thumbnail: assemble_cf_image() with the `is-chart` class on chart
 * heroes, or the empty frame's placeholder.
 */
function assemble_card_image( ?array $asset, string $sizes, string $loading = 'lazy' ): string {
	$img = assemble_cf_image( $asset, '16:9', $sizes, assemble_is_chart_image( $asset ) ? 'is-chart' : '', $loading );

	return '' !== $img ? $img : '<span class="img-x"></span>';
}

/**
 * A person's round avatar (byline, Story in Brief speaker, author bio): the
 * feed's image (hedcut, else headshot), else the shared library's web hedcut
 * at wp-content/assets/headshots/<name-slug>-hedcut.jpg when that file is on
 * this server, else the initials. Never an empty frame.
 *
 * The library fallback covers people whose hedcut isn't in Contentful yet; it
 * goes quiet wherever the files aren't synced (production today).
 *
 * @param array|null $person The feed's person: { name, image, … }.
 * @param string     $sizes  The `sizes` attribute, e.g. "44px".
 */
function assemble_person_avatar( ?array $person, string $sizes ): string {
	if ( ! $person ) {
		return '';
	}

	$img = assemble_cf_image( $person['image'] ?? null, '1:1', $sizes );
	if ( '' !== $img ) {
		return $img;
	}

	$name = (string) ( $person['name'] ?? '' );
	$slug = sanitize_title( remove_accents( str_replace( array( "'", '’' ), '', $name ) ) );
	$file = 'headshots/' . $slug . '-hedcut.jpg';
	if ( '' !== $slug && file_exists( WP_CONTENT_DIR . '/assets/' . $file ) ) {
		return sprintf( '<img src="%s" alt="" loading="lazy" decoding="async">', esc_url( content_url( 'assets/' . $file ) ) );
	}

	$words    = preg_split( '/\s+/u', trim( $name ), -1, PREG_SPLIT_NO_EMPTY ) ?: array();
	$initials = '';
	foreach ( array_slice( $words, 0, 2 ) as $word ) {
		$initials .= mb_strtoupper( mb_substr( $word, 0, 1 ) );
	}

	return '' !== $initials ? '<span class="avatar-initials" aria-hidden="true">' . esc_html( $initials ) . '</span>' : '';
}

/**
 * Who runs each Community (Cale, 2026-12-17: faces and titles in the explorer).
 * People come from Field Report MD takes published in the last 180 days, so
 * anyone who has left drops out; only Assemble directors ("Director" in their
 * role), never guests. Each person's role names where they work ("Membership
 * Director, Supply Chain Board", "Executive Director, HR Practice Area"): a
 * Board in it puts them on that Board, a practice area on every Board in that
 * practice. Someone whose role names neither counts for the Boards they gave
 * takes on. Order: the Board's Membership Directors (busiest first), its
 * Executive Directors, then the practice's; four at most. Names, roles and
 * hedcuts only: nothing about the reports, which may be members-only. Cached
 * for six hours and cleared whenever a Field Report is saved.
 *
 * @return array<string,array<int,array{name:string,role:string,image:?array}>>
 */
function assemble_community_directors_map(): array {
	static $map = null;
	if ( null !== $map ) {
		return $map;
	}

	$cached = get_transient( 'assemble_community_directors' );
	if ( is_array( $cached ) ) {
		$map = $cached;
		return $map;
	}

	$map = array();
	if ( ! class_exists( 'AC_Contentful' ) || ! class_exists( 'AC_Field_Report_Renderer' ) || ! function_exists( 'assemble_community_directory' ) ) {
		return $map;
	}

	$ids = get_posts(
		array(
			'post_type'      => 'field_report',
			'post_status'    => 'publish',
			'posts_per_page' => 400,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'date_query'     => array( array( 'after' => '180 days ago' ) ),
		)
	);

	// Everyone who gave a take: name => { name, role, image, count, on: slug => true }.
	$people = array();
	foreach ( $ids as $id ) {
		$raw   = get_post_meta( $id, '_ac_data', true );
		$entry = is_array( $raw ) ? $raw : json_decode( (string) $raw, true );
		$takes = is_array( $entry ) ? AC_Contentful::field( $entry, 'mdTakes', array() ) : array();
		if ( ! is_array( $takes ) ) {
			continue;
		}

		$community = AC_Contentful::field( $entry, 'primaryCommunity' );
		$slug      = is_array( $community ) ? sanitize_title( (string) ( AC_Contentful::field( $community, 'slug' ) ?? '' ) ) : '';

		foreach ( $takes as $take ) {
			$person = is_array( $take ) ? AC_Field_Report_Renderer::person( AC_Contentful::field( $take, 'speaker' ) ) : null;
			if ( ! $person || ! preg_match( '/\bDirector\b/', $person['role'] ) ) {
				continue;
			}

			$key = $person['name'];
			if ( ! isset( $people[ $key ] ) ) {
				$people[ $key ] = array(
					'name'  => $person['name'],
					'role'  => $person['role'],
					'image' => is_array( $person['image'] ) ? $person['image'] : null,
					'count' => 0,
					'on'    => array(),
				);
			}
			++$people[ $key ]['count'];
			if ( '' !== $slug ) {
				$people[ $key ]['on'][ $slug ] = true;
			}
		}
	}

	$areas = function_exists( 'assemble_interest_areas' ) ? assemble_interest_areas() : array();
	$label = static function ( string $key ) use ( $areas ): string {
		foreach ( $areas as $area ) {
			if ( $area['key'] === $key ) {
				return (string) $area['label'];
			}
		}
		return '';
	};

	foreach ( assemble_community_directory() as $area_key => $communities ) {
		$area_label = $label( (string) $area_key );

		foreach ( $communities as $community ) {
			$name  = preg_quote( (string) $community['name'], '/' );
			$found = array();

			foreach ( $people as $person ) {
				$where = trim( (string) substr( $person['role'], (int) strpos( $person['role'], ',' ) + 1 ) );
				$named = str_contains( $person['role'], ',' ) && preg_match( '/(?:^|[\s,&])' . $name . '(?=$|\s*[,&]|\s+and\b)/u', $where );
				$area  = preg_match( '/^(.+?)\s+Practice Area$/u', $where, $m ) ? ( 'HR' === $m[1] ? 'Human Resources' : $m[1] ) : '';
				$names = str_contains( $person['role'], ',' ) && ( $named || '' !== $area || preg_match( '/\b(Board|Council|\.org)\b/', $where ) );

				if ( $named ) {
					$rank = str_starts_with( $person['role'], 'Executive' ) ? 1 : 0;
				} elseif ( '' !== $area && '' !== $area_label && str_starts_with( $area_label, $area ) ) {
					$rank = 2;
				} elseif ( ! $names && isset( $person['on'][ $community['slug'] ] ) ) {
					$rank = str_starts_with( $person['role'], 'Executive' ) ? 1 : 0;
				} else {
					continue;
				}

				$found[] = array( $rank, -$person['count'], $person['name'], $person );
			}

			if ( ! $found ) {
				continue;
			}

			sort( $found );
			$map[ $community['slug'] ] = array_map(
				static fn ( $row ) => array(
					'name'  => $row[3]['name'],
					'role'  => $row[3]['role'],
					'image' => $row[3]['image'],
				),
				array_slice( $found, 0, 4 )
			);
		}
	}

	set_transient( 'assemble_community_directors', $map, 6 * HOUR_IN_SECONDS );

	return $map;
}

add_action(
	'save_post_field_report',
	static function (): void {
		delete_transient( 'assemble_community_directors' );
	}
);

/**
 * A role as the explorer shows it: the part before the comma, which drops the
 * Board's name ("Sr Membership Director, AEO Board" → "Senior Membership
 * Director").
 */
function assemble_short_role( string $role ): string {
	$role = trim( (string) strtok( $role, ',' ) );

	return (string) preg_replace( '/^Sr\.?\s/', 'Senior ', $role );
}

/**
 * The explorer's row of directors for one Community: hedcut, name and role.
 * '' when the Community has no recent MD takes.
 */
function assemble_explorer_people( string $slug, string $community_name ): string {
	// Off until Cale sends the final list of directors (2026-12-17). Turn on with the filter.
	if ( ! apply_filters( 'assemble/explorer_show_directors', false ) ) {
		return '';
	}

	$people = assemble_community_directors_map()[ $slug ] ?? array();
	if ( ! $people ) {
		return '';
	}

	/* translators: %s: Community name, e.g. "the AEO Board". */
	$out = '<ul class="explorer-people" role="list" aria-label="' . esc_attr( sprintf( __( 'Assemble directors for %s', 'assemble' ), $community_name ) ) . '">';
	foreach ( $people as $person ) {
		$out .= '<li><span class="media-avatar">' . assemble_person_avatar( $person, '60px' ) . '</span>'
			. '<span class="explorer-person"><span class="explorer-person-name">' . esc_html( $person['name'] ) . '</span>'
			. '<span class="explorer-person-role">' . esc_html( assemble_short_role( $person['role'] ) ) . '</span></span></li>';
	}

	return $out . '</ul>';
}

/**
 * A Community's line in the explorer: its page's one-liner, else who it's for
 * ("For senior L&D leaders at the world's largest companies."). Never the long
 * boilerplate, which repeats one sentence across every Board (Cale, 2026-12-17).
 */
/**
 * Who sits on each Board and what it works on, for the explorers.
 *
 * Members: the job titles from each Board page's member line (the page drafts;
 * AEO from its live page). Focus: the Board's most-tagged Field Report topics,
 * checked against its Terrain Map in the Assemble Content Tag Taxonomy workbook
 * (December 2026). Plain words, three topics each. A Board missing here shows
 * no lines.
 *
 * @return array<string, array{members: string, focus: string}>
 */
function assemble_community_facts(): array {
	return (array) apply_filters(
		'assemble/community_facts',
		array(
			'culture-experience'     => array(
				'members' => 'Heads of culture and employee experience, employee listening leads, change and organization effectiveness leaders',
				'focus'   => 'Employee listening, EX built into core HR processes, employee sentiment and eNPS',
			),
			'dei'                    => array(
				'members' => 'Chief diversity officers, global heads of DEI, inclusion and belonging leaders',
				'focus'   => 'DEI strategy, workforce data and self-identification, psychological safety',
			),
			'learning-development'   => array(
				'members' => 'Chief learning officers, heads of talent and leadership development, L&D directors',
				'focus'   => 'AI enablement for the workforce, leadership development, measuring what learning delivers',
			),
			'talent-marketing'       => array(
				'members' => 'Employer brand, recruitment marketing and talent attraction leaders',
				'focus'   => 'Recruitment marketing ROI, channel mix, AI in talent marketing',
			),
			'esg-csr'                => array(
				'members' => 'Sustainability and ESG reporting leaders, heads of corporate philanthropy and foundations, community impact leaders',
				'focus'   => 'Measuring social impact, employee giving and volunteering, public reporting risk',
			),
			'manufacturing'          => array(
				'members' => 'Manufacturing, operational excellence, continuous improvement and digital manufacturing leaders',
				'focus'   => 'Scaling AI and analytics, turning plant data into insight, operational excellence across sites',
			),
			'supply-chain'           => array(
				'members' => 'Chief supply chain officers, supply chain transformation leaders, planning and logistics executives',
				'focus'   => 'Supply chain resilience, how the function is organized, supplier and vendor relationships',
			),
			'aeo'                    => array(
				'members' => 'Search, SEO, content and digital marketing leaders',
				'focus'   => 'Zero-click visibility, brand presence in AI answers, who owns web and discovery',
			),
			'socialmedia-org'        => array(
				'members' => 'Heads of social media, social strategy and digital engagement leaders',
				'focus'   => 'Community management and social care, the social tech stack, platform strategy and media mix',
			),
			'socialmedia-org-health' => array(
				'members' => 'Social media and digital communications leaders at hospitals and health systems',
				'focus'   => 'Paid strategy by platform, handling channel requests, patient privacy',
			),
			'data-ai-strategy'       => array(
				'members' => 'Data management, governance, analytics and AI strategy leaders',
				'focus'   => 'Data governance, metadata and lineage, guardrails for AI experiments',
			),
			'data-privacy'           => array(
				'members' => 'Chief privacy officers, data governance and global compliance leaders',
				'focus'   => 'Privacy trade-offs in day-to-day operations, third-party privacy risk, competing global frameworks',
			),
		)
	);
}

/** The Members and Focus lines for a Board, or '' when it has none. */
function assemble_explorer_facts( string $slug ): string {
	$facts = assemble_community_facts()[ $slug ] ?? array();
	$rows  = array(
		__( 'Membership', 'assemble' ) => (string) ( $facts['members'] ?? '' ),
		__( 'Focus', 'assemble' )      => (string) ( $facts['focus'] ?? '' ),
	);

	$out = '';
	foreach ( $rows as $label => $text ) {
		if ( '' !== $text ) {
			$out .= '<div><dt>' . esc_html( $label ) . '</dt><dd>' . esc_html( $text ) . '</dd></div>';
		}
	}

	return '' !== $out ? '<dl class="explorer-facts">' . $out . '</dl>' : '';
}

/**
 * The fallback line for a Board with no Membership and Focus lines: "For <audience>."
 * (The Board page's one-liner is no longer shown in the explorers: Cale, 2026-12-18.)
 */
function assemble_explorer_line( array $community ): string {
	$audience = trim( (string) ( $community['audience'] ?? '' ) );

	/* translators: %s: e.g. "senior L&D leaders at the world's largest companies". */
	return '' !== $audience ? sprintf( __( 'For %s.', 'assemble' ), $audience ) : '';
}

/*
 * ---------------------------------------------------------------------------
 * Field Report pages (Phase 4). The plugin decides what a visitor may see and
 * hands the theme a view model; the theme only formats it. Nothing below
 * decides access.
 */

/** Does the feed expose the view model (assemble-content 1.3.0 or later)? */
function assemble_has_report_view(): bool {
	return class_exists( 'AC_Field_Report_Renderer' ) && method_exists( 'AC_Field_Report_Renderer', 'view_model' );
}

/**
 * The view model for one report, for the current visitor: `view` plus only the
 * sections that view may show (see AC_Field_Report_Renderer::view_model()). Null when the
 * feed is too old or the report has no data, and the template falls back to
 * the_content().
 *
 * @return array{view:string,post_id:int,sections:array,words:int,notices:array}|null
 */
function assemble_report_view( int $post_id ): ?array {
	if ( ! assemble_has_report_view() ) {
		return null;
	}

	$view = AC_Field_Report_Renderer::view_model( $post_id );

	return '' === $view['view'] ? null : $view;
}

/*
 * The theme renders single reports itself, so the feed's the_content document
 * is switched off there. Listings and feeds still get the feed's teaser.
 */
add_filter(
	'ac_filter_the_content',
	static function ( bool $filter ): bool {
		return is_singular( 'field_report' ) && assemble_has_report_view() ? false : $filter;
	}
);

/** Reading time in minutes at about 230 words a minute; 0 when there is nothing to read. */
function assemble_read_minutes( int $words ): int {
	return $words > 0 ? (int) max( 1, ceil( $words / 230 ) ) : 0;
}

/**
 * Where a practice area's Insights live: its filtered page (/insights/area/…,
 * from assemble-core), else the Insights index.
 */
function assemble_area_url( string $area ): string {
	/**
	 * Filter a practice area's Insights URL.
	 *
	 * @param string $url
	 * @param string $area
	 */
	return (string) apply_filters( 'assemble/area_url', assemble_insights_url(), $area );
}

/**
 * Where a topic's Insights live (/insights/topic/<slug>/, from assemble-core),
 * or '' when nothing provides a topic page and the tag stays a plain label.
 */
function assemble_topic_url( string $slug ): string {
	/**
	 * Filter a topic's Insights URL.
	 *
	 * @param string $url
	 * @param string $slug
	 */
	return (string) apply_filters( 'assemble/topic_url', '', $slug );
}

/**
 * A topic tag: a link to the topic's Insights when there is a topic page,
 * else a label.
 *
 * @param array{name:string,slug:string} $topic
 */
function assemble_topic_tag( array $topic, string $class = '' ): string {
	$url   = assemble_topic_url( (string) $topic['slug'] );
	$tag   = '' !== $url ? 'a' : 'span';
	$attrs = sprintf( ' class="tag tag-topic%s" data-topic-slug="%s"', $class ? ' ' . esc_attr( $class ) : '', esc_attr( (string) $topic['slug'] ) );

	if ( '' !== $url ) {
		$attrs .= ' href="' . esc_url( $url ) . '"';
	}

	return sprintf( '<%1$s%2$s>%3$s</%1$s>', $tag, $attrs, esc_html( (string) $topic['name'] ) );
}

/**
 * A Community's label in titles and breadcrumbs: its name without " Board"
 * ("Culture & Experience", "AEO"), never the internal acronym ("CEB"; Kristen's
 * review, 2026-11-09). Falls back to the short name when the name is missing.
 */
function assemble_community_label( array $community ): string {
	$name = trim( (string) preg_replace( '/\s+Board$/', '', (string) ( $community['name'] ?? '' ) ) );

	return '' !== $name ? $name : trim( (string) ( $community['short_name'] ?? '' ) );
}

/** "AEO Board" reads as "the AEO Board" in a sentence; brand names like "SocialMedia.org" take no article. */
function assemble_community_in_sentence( string $name ): string {
	return preg_match( '/\b(Board|Council|Network|Community)$/', $name ) ? sprintf( /* translators: %s: Community name. */ __( 'the %s', 'assemble' ), $name ) : $name;
}

/**
 * Breadcrumbs for a report: Insights › practice area › Community.
 *
 * @param array|null $community The view model's `kicker` section.
 * @return array<int,array{label:string,url:string}>
 */
function assemble_report_crumbs( ?array $community ): array {
	$crumbs = array(
		array(
			'label' => assemble_label( 'insights' ),
			'url'   => assemble_insights_url(),
		),
	);

	if ( $community ) {
		$area  = assemble_area( (string) $community['practice_area'] );
		$areas = assemble_practice_areas();

		if ( isset( $areas[ $area ] ) ) {
			$crumbs[] = array(
				'label' => $areas[ $area ],
				'url'   => assemble_area_url( $area ),
			);
		}

		if ( '' !== $community['slug'] ) {
			$crumbs[] = array(
				'label' => assemble_community_label( $community ),
				'url'   => assemble_community_url( (string) $community['slug'] ),
			);
		}
	}

	return $crumbs;
}

/**
 * Up to $count other reports from the same Community, newest first, topped up
 * from the stream. Cards only: listing a gated report is deliberate.
 *
 * @return array<int,array> Cards from assemble_story().
 */
function assemble_related_stories( int $post_id, string $community_slug, int $count = 3 ): array {
	if ( ! assemble_has_feed() ) {
		return array();
	}

	$posts = '' !== $community_slug ? AC_Query::in_community( $community_slug, $count + 1 ) : array();
	$posts = array_filter( $posts, static fn( $post ) => (int) $post->ID !== $post_id );

	if ( count( $posts ) < $count ) {
		$exclude = array_merge( array( $post_id ), wp_list_pluck( $posts, 'ID' ) );
		$posts   = array_merge( $posts, AC_Query::rest_of_stream( $exclude, $count - count( $posts ) ) );
	}

	return array_map( 'assemble_story', array_slice( array_values( $posts ), 0, $count ) );
}

/**
 * The practice area or topic an Insights page is filtered to (assemble-core's
 * /insights/area/… and /insights/topic/… pages), or null on the index.
 *
 * @return array{type:string,key:string,label:string}|null
 */
function assemble_insights_filter(): ?array {
	if ( ! is_post_type_archive( 'field_report' ) ) {
		return null;
	}

	if ( function_exists( 'assemble_insights_area' ) && '' !== assemble_insights_area() ) {
		$area = assemble_insights_area();

		return array(
			'type'  => 'area',
			'key'   => $area,
			'label' => assemble_practice_areas()[ $area ] ?? '',
		);
	}

	if ( function_exists( 'assemble_insights_topic' ) && '' !== assemble_insights_topic() ) {
		$slug = assemble_insights_topic();

		return array(
			'type'  => 'topic',
			'key'   => $slug,
			'label' => assemble_insights_topic_name( $slug ),
		);
	}

	return null;
}

/**
 * The URL of a filtered Insights page (a practice area or a topic), with its
 * page number past page 1, or '' when nothing provides the page.
 *
 * @param array $filter From assemble_insights_filter().
 */
function assemble_insights_filter_url( array $filter ): string {
	$url = 'area' === $filter['type'] ? assemble_area_url( (string) $filter['key'] ) : assemble_topic_url( (string) $filter['key'] );

	if ( '' === $url || assemble_insights_url() === $url ) {
		return '';
	}

	$paged = (int) get_query_var( 'paged' );

	return $paged > 1 ? trailingslashit( $url ) . user_trailingslashit( 'page/' . $paged, 'paged' ) : $url;
}

/** The dek of a filtered Insights page; also its meta description. */
function assemble_insights_filter_intro( array $filter ): string {
	if ( 'area' === $filter['type'] ) {
		/* translators: 1: practice area, 2: "Communities". */
		return sprintf( __( 'Peer intelligence from Assemble’s %1$s %2$s, newest first.', 'assemble' ), $filter['label'], assemble_label( 'communities' ) );
	}

	/* translators: %s: topic name, e.g. "Manager Capability". */
	return sprintf( __( 'Every Insight on %s, newest first.', 'assemble' ), $filter['label'] );
}

/** Twelve cards a page on the Community archives (a 3-up grid). */
add_action(
	'pre_get_posts',
	static function ( WP_Query $query ): void {
		if ( ! is_admin() && $query->is_main_query() && $query->is_tax( 'field_report_community' ) ) {
			$query->set( 'posts_per_page', 12 );
		}
	}
);

/** The Insights index is the explorer, one page: send old paged URLs to it. Area and topic pages page normally. */
add_action(
	'template_redirect',
	static function (): void {
		if ( is_post_type_archive( 'field_report' ) && is_paged() && ! assemble_insights_filter() ) {
			wp_safe_redirect( assemble_insights_url(), 301 );
			exit;
		}
	}
);

/*
 * ---------------------------------------------------------------------------
 * Playbooks (Phase 8). Rendered from the feed's own view model
 * (AC_Playbook_Renderer::view_model(), assemble-content 1.8.0): the plugin decides the
 * view and hands over only what it allows. On a playbook, the_content is
 * always the feed's teaser, so nothing here prints the stored body.
 */

/** Does the feed carry playbooks (assemble-content 1.8.0 or later)? */
function assemble_has_playbooks(): bool {
	return class_exists( 'AC_Playbook_Renderer' ) && post_type_exists( 'playbook' );
}

/**
 * The view model for one playbook, for the current visitor. Null without the
 * feed or data; the template then shows the title and the teaser.
 *
 * @return array{view:string,post_id:int,sections:array,words:int,full_text:bool,notices:array}|null
 */
function assemble_playbook_view( int $post_id ): ?array {
	if ( ! assemble_has_playbooks() ) {
		return null;
	}

	$view = AC_Playbook_Renderer::view_model( $post_id );

	return '' === $view['view'] ? null : $view;
}

/** The /playbooks/ index. */
function assemble_playbooks_url(): string {
	$link = post_type_exists( 'playbook' ) ? get_post_type_archive_link( 'playbook' ) : false;

	return $link ? $link : home_url( '/playbooks/' );
}

/**
 * The summit for a playbook's help card: the Community's featured Summit (its
 * own first, then its area's), or null.
 */
function assemble_playbook_summit( ?array $community ): ?array {
	if ( ! $community || ! assemble_has_summits() ) {
		return null;
	}

	return assemble_next_summit( assemble_area( (string) $community['practice_area'] ), (string) $community['slug'] );
}

/** Twelve cards a page on the /playbooks/ index, like the Insights index. */
add_action(
	'pre_get_posts',
	static function ( WP_Query $query ): void {
		if ( ! is_admin() && $query->is_main_query() && $query->is_post_type_archive( 'playbook' ) ) {
			$query->set( 'posts_per_page', 12 );
		}
	}
);

/** Is this request a draft preview (assemble-content 1.4.0 or later)? */
function assemble_is_report_preview(): bool {
	return class_exists( 'AC_Preview' ) && null !== AC_Preview::current();
}

/*
 * Draft previews render through the same template part as the live page. The
 * plugin has already checked who may see the draft and chosen the view.
 */
add_action(
	'ac_render_preview',
	static function ( array $report ): void {
		get_header();
		get_template_part(
			'template-parts/report-page',
			null,
			array(
				'report'  => $report,
				'post_id' => 0,
				'url'     => '',
			)
		);
		get_footer();
	}
);

/*
 * ---------------------------------------------------------------------------
 * Summits (Phase 5a). Facts come from executiveplatforms.com through
 * assemble-core (assemble_summits()), plus Assemble's own extras: practice
 * area, Communities, blurb and logo. Every summit link goes to EP through
 * assemble_summit_url(), the one thing that changes when summit pages move
 * onto Assemble (5b).
 */

/** Is assemble-core's summits reader active, at 0.4.0 or later (extras)? */
function assemble_has_summits(): bool {
	return function_exists( 'assemble_summits_with_extras' );
}

/**
 * Upcoming summits, soonest first, with extras merged in. `area` is always a
 * `data-area` value ('neutral' when the summit has no colour ramp).
 *
 * @return array<int,array>
 */
function assemble_upcoming_summits(): array {
	if ( ! assemble_has_summits() ) {
		return array();
	}

	return array_map(
		static function ( array $summit ): array {
			$summit['area'] = assemble_area( (string) $summit['area'] );

			return $summit;
		},
		assemble_summits_with_extras()
	);
}

/**
 * The summits to feature for a Community, or for a practice area with no
 * Communities: the ones mapped to it (or to every Community in its area), else
 * the soonest in its area.
 *
 * @param string $community_slug '' for a practice area's own panel.
 * @return array<int,array>
 */
function assemble_featured_summits( string $community_slug, string $area, int $count = 3 ): array {
	$in_area  = array_filter( assemble_upcoming_summits(), static fn( $s ) => $s['area'] === $area );
	$featured = '' === $community_slug ? array() : array_filter(
		$in_area,
		static fn( $s ) => in_array( $community_slug, $s['communities'], true ) || in_array( '*', $s['communities'], true )
	);

	return array_slice( array_values( $featured ? $featured : $in_area ), 0, $count );
}

/**
 * The next summit for a Community (its own summit first, e.g. NALES for L&D,
 * then one shared by its whole area), for a practice area, or of all when both
 * are ''.
 */
function assemble_next_summit( string $area = '', string $community_slug = '' ): ?array {
	if ( '' === $area ) {
		return assemble_upcoming_summits()[0] ?? null;
	}

	$featured = assemble_featured_summits( $community_slug, $area, PHP_INT_MAX );
	$own      = array_filter( $featured, static fn( $s ) => in_array( $community_slug, $s['communities'], true ) );

	return $own ? reset( $own ) : ( $featured[0] ?? null );
}

/**
 * Where a summit link goes: its executiveplatforms.com page, or EP's
 * registration page for "Reserve your seat". Summit pages on Assemble (5b)
 * change only this.
 *
 * @param string $which 'details' or 'register'.
 */
function assemble_summit_url( array $summit, string $which = 'details' ): string {
	$url = 'register' === $which && '' !== (string) ( $summit['register_url'] ?? '' ) ? $summit['register_url'] : (string) ( $summit['url'] ?? '' );

	/**
	 * Filter a summit link.
	 *
	 * @param string $url
	 * @param array  $summit
	 * @param string $which
	 */
	return (string) apply_filters( 'assemble/summit_url', $url, $summit, $which );
}

/**
 * A summit's dates from its start and end (never EP's own date line):
 * "April 5–7, 2027", "September 30 – October 2, 2026",
 * "December 30, 2026 – January 1, 2027". 'short' abbreviates the months.
 */
function assemble_summit_dates( array $summit, string $style = 'long' ): string {
	$utc   = new DateTimeZone( 'UTC' );
	$start = date_create_immutable_from_format( '!Y-m-d', (string) ( $summit['start'] ?? '' ), $utc );
	$end   = date_create_immutable_from_format( '!Y-m-d', (string) ( $summit['end'] ?? '' ), $utc );

	if ( ! $start ) {
		return '';
	}

	$month = 'short' === $style ? 'M' : 'F';
	$date  = static fn( DateTimeImmutable $d, string $format ): string => wp_date( $format, $d->getTimestamp(), $utc );

	if ( ! $end || $end <= $start ) {
		return $date( $start, "$month j, Y" );
	}

	if ( $start->format( 'Y' ) !== $end->format( 'Y' ) ) {
		return $date( $start, "$month j, Y" ) . ' – ' . $date( $end, "$month j, Y" );
	}

	if ( $start->format( 'm' ) !== $end->format( 'm' ) ) {
		return $date( $start, "$month j" ) . ' – ' . $date( $end, "$month j, Y" );
	}

	return $date( $start, "$month j" ) . '–' . $date( $end, 'j, Y' );
}

/** "Palm Springs, CA", with no trailing period (wireframe edits B.2). */
function assemble_summit_place( array $summit ): string {
	return trim( rtrim( trim( (string) ( $summit['city'] ?? '' ) . ', ' . trim( (string) ( $summit['state'] ?? '' ) ) ), ', .' ) );
}

/** "38 days away", "Tomorrow", "Today" or "Happening now", from the site's today. */
function assemble_summit_countdown( array $summit ): string {
	$today = date_create_immutable( wp_date( 'Y-m-d' ), new DateTimeZone( 'UTC' ) );
	$start = date_create_immutable( (string) ( $summit['start'] ?? '' ), new DateTimeZone( 'UTC' ) );

	if ( ! $today || ! $start || '' === (string) ( $summit['start'] ?? '' ) ) {
		return '';
	}

	$days = (int) $today->diff( $start )->format( '%r%a' );

	if ( $days < 0 ) {
		return __( 'Happening now', 'assemble' );
	}

	if ( $days <= 1 ) {
		return 0 === $days ? __( 'Today', 'assemble' ) : __( 'Tomorrow', 'assemble' );
	}

	/* translators: %d: number of days until the summit starts. */
	return sprintf( _n( '%d day away', '%d days away', $days, 'assemble' ), $days );
}

/** The Summits page (a WordPress page with the slug "summits", rendered by page-summits.php). */
function assemble_summits_url(): string {
	$page = get_page_by_path( 'summits' );

	return $page ? (string) get_permalink( $page ) : home_url( '/summits/' );
}

/**
 * The homepage's proof figures and member logos (David's homepage review, Cale
 * 2026-11-17). Members and companies are the Communities index's own fields
 * (Pages → Communities), so the figures are edited in one place. (The
 * Community and Summit counts were cut, Cale 2026-11-17.) Logos are the index's member logos
 * (Public Mention = OK only, and none until there are four).
 *
 * @return array{stats:array<int,array{0:string,1:string}>,logos:array}
 */
function assemble_home_proof(): array {
	$stats = array();
	$logos = array();
	$index = get_page_by_path( 'communities' );

	if ( $index && function_exists( 'assemble_community_field' ) ) {
		foreach ( array( 'member', 'company' ) as $kind ) {
			$count = (string) assemble_community_field( $kind . '_count', $index->ID );
			if ( '' !== $count ) {
				$stats[] = array( $count, (string) assemble_community_field( $kind . '_descriptor', $index->ID ) );
			}
		}
		if ( function_exists( 'assemble_community_member_logos' ) ) {
			$logos = assemble_community_member_logos( $index->ID );
		}
	}

	return array(
		'stats' => $stats,
		'logos' => $logos,
	);
}
