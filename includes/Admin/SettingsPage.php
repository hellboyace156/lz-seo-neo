<?php
namespace HJL\AnswerReadySEO\Admin;

use HJL\AnswerReadySEO\Aeo\AiCrawlers;
use HJL\AnswerReadySEO\Core\Options;

defined( 'ABSPATH' ) || exit;

/**
 * Tabbed settings screen.
 */
class SettingsPage {

	public static function tabs() {
		return array(
			'general'  => __( 'General', 'lz-seo-neo' ),
			'titles'   => __( 'Titles & meta', 'lz-seo-neo' ),
			'social'   => __( 'Social & verification', 'lz-seo-neo' ),
			'schema'   => __( 'Schema & menu', 'lz-seo-neo' ),
			'sitemap'  => __( 'Sitemap & robots', 'lz-seo-neo' ),
			'aeo'      => __( 'AI & AEO', 'lz-seo-neo' ),
			'advanced' => __( 'Advanced', 'lz-seo-neo' ),
		);
	}

	/** Sections each tab owns (used to flag checkbox semantics on save). */
	private static function sections( $tab ) {
		$map = array(
			'general'  => array( 'general', 'breadcrumbs' ),
			'titles'   => array( 'titles' ),
			'social'   => array( 'social', 'verification' ),
			'schema'   => array( 'schema' ),
			'sitemap'  => array( 'sitemap', 'robots', 'robots_txt', 'hreflang' ),
			'aeo'      => array( 'aeo' ),
			'advanced' => array( 'redirects', 'retention', 'indexnow', 'compat' ),
		);
		return isset( $map[ $tab ] ) ? $map[ $tab ] : array();
	}

	public static function current_tab() {
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return isset( self::tabs()[ $tab ] ) ? $tab : 'general';
	}

	public static function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'lz-seo-neo' ), 403 );
		}
		check_admin_referer( 'ars_save_settings' );
		$tab   = isset( $_POST['ars_tab'] ) ? sanitize_key( wp_unslash( $_POST['ars_tab'] ) ) : 'general';
		$input = isset( $_POST['ars'] ) && is_array( $_POST['ars'] ) ? wp_unslash( $_POST['ars'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized by Options::sanitize().
		$allowed = array_flip( self::sections( $tab ) );
		$input   = array_intersect_key( $input, $allowed );
		if ( 'advanced' === $tab && ! empty( $input['indexnow'] ) ) {
			$key = isset( $input['indexnow']['key'] ) ? (string) $input['indexnow']['key'] : '';
			if ( '' !== $key && ! \HJL\AnswerReadySEO\Integrations\IndexNow::valid_key( $key ) ) {
				$input['indexnow']['key'] = '';
			}
		}
		if ( 'schema' === $tab && isset( $input['schema']['menu_cap'] ) ) {
			$input['schema']['menu_cap'] = max( 20, min( 1000, (int) $input['schema']['menu_cap'] ) );
		}
		Options::update( $input );
		wp_safe_redirect( add_query_arg( array( 'page' => 'ars-settings', 'tab' => $tab, 'ars_msg' => rawurlencode( __( 'Settings saved.', 'lz-seo-neo' ) ) ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$tab = self::current_tab();
		echo '<div class="wrap ars-wrap"><h1>' . esc_html__( 'Lz SEO Neo', 'lz-seo-neo' ) . ' <span class="ars-version">v' . esc_html( ARS_VERSION ) . '</span></h1>';
		echo '<nav class="nav-tab-wrapper">';
		foreach ( self::tabs() as $slug => $label ) {
			echo '<a class="nav-tab' . ( $slug === $tab ? ' nav-tab-active' : '' ) . '" href="' . esc_url( admin_url( 'admin.php?page=ars-settings&tab=' . $slug ) ) . '">' . esc_html( $label ) . '</a>';
		}
		echo '</nav><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'ars_save_settings' );
		echo '<input type="hidden" name="action" value="ars_save_settings"><input type="hidden" name="ars_tab" value="' . esc_attr( $tab ) . '">';
		Ui::section_open( self::sections( $tab ) );
		echo '<table class="form-table" role="presentation">';
		call_user_func( array( __CLASS__, 'tab_' . $tab ) );
		echo '</table>';
		submit_button();
		echo '</form><p class="ars-credit">' . esc_html__( 'Author: HJL Studio - Lz', 'lz-seo-neo' ) . '</p></div>';
	}

	private static function tab_general() {
		Ui::row( 'general', 'industry', __( 'Industry', 'lz-seo-neo' ), 'select', __( 'Sets sensible defaults and which business-specific features apply. You can still choose a specific schema type per location.', 'lz-seo-neo' ), \HJL\AnswerReadySEO\Core\Industry::industries() );
		Ui::row( 'general', 'site_name', __( 'Site name', 'lz-seo-neo' ), 'text', __( 'Used in titles and schema. Leave empty to use the WordPress site title.', 'lz-seo-neo' ) );
		Ui::row( 'general', 'org_name', __( 'Organization / brand name', 'lz-seo-neo' ), 'text', __( 'Exact brand spelling used for entity-consistency checks and schema.', 'lz-seo-neo' ) );
		Ui::row( 'general', 'org_logo_id', __( 'Logo attachment ID', 'lz-seo-neo' ), 'int', __( 'Media library ID of the logo (square or wide, at least 112 px).', 'lz-seo-neo' ) );
		Ui::row( 'general', 'default_image_id', __( 'Default social image ID', 'lz-seo-neo' ), 'int', __( 'Used when a page has no featured or social image.', 'lz-seo-neo' ) );
		Ui::row( 'general', 'same_as', __( 'Profile URLs (sameAs)', 'lz-seo-neo' ), 'lines', __( 'One per line: Facebook, Instagram, TripAdvisor, Google Maps, etc.', 'lz-seo-neo' ) );
		Ui::row( 'general', 'separator', __( 'Title separator', 'lz-seo-neo' ), 'select', '', array_combine( array( '-', '|', '–', '—', '·', '•', '»', '/' ), array( '-', '|', '–', '—', '·', '•', '»', '/' ) ) );
		Ui::row( 'general', 'content_lang', __( 'Content language for analysis', 'lz-seo-neo' ), 'select', __( 'Auto-detect works for English and Vietnamese. Override per page in the editor.', 'lz-seo-neo' ), array( 'auto' => __( 'Auto-detect', 'lz-seo-neo' ), 'en' => 'English', 'vi' => 'Tiếng Việt' ) );
		Ui::row( 'general', 'render_mode', __( 'Page rendering for analysis', 'lz-seo-neo' ), 'select', __( 'Auto reads the live page when a page builder (Divi, WPBakery, etc.) is detected. Live always fetches the published page.', 'lz-seo-neo' ), array( 'auto' => __( 'Auto', 'lz-seo-neo' ), 'content' => __( 'Post content only', 'lz-seo-neo' ), 'live' => __( 'Live page (loopback)', 'lz-seo-neo' ) ) );
		Ui::row( 'general', 'title_fix', __( 'Theme title fix', 'lz-seo-neo' ), 'bool', __( 'If the active theme does not declare title-tag support, turn it on so the SEO title is used. Disable if your theme prints a custom <title> you want to keep.', 'lz-seo-neo' ) );
		Ui::row( 'breadcrumbs', 'home_label', __( 'Breadcrumb home label', 'lz-seo-neo' ), 'text' );
		Ui::row( 'breadcrumbs', 'separator', __( 'Breadcrumb separator', 'lz-seo-neo' ), 'text' );
	}

	private static function tab_titles() {
		echo '<tr><td colspan="2"><p class="description">' . esc_html__( 'Variables: %%title%% %%sitename%% %%sitedesc%% %%sep%% %%excerpt%% %%focuskw%% %%term_title%% %%name%% %%date%% %%page%% %%pt_plural%% %%searchphrase%% %%currentyear%%', 'lz-seo-neo' ) . '</p></td></tr>';
		$rows = array(
			'title_home'    => __( 'Home title', 'lz-seo-neo' ),
			'desc_home'     => __( 'Home description', 'lz-seo-neo' ),
			'title_single'  => __( 'Single title', 'lz-seo-neo' ),
			'desc_single'   => __( 'Single description', 'lz-seo-neo' ),
			'title_term'    => __( 'Taxonomy title', 'lz-seo-neo' ),
			'desc_term'     => __( 'Taxonomy description', 'lz-seo-neo' ),
			'title_author'  => __( 'Author title', 'lz-seo-neo' ),
			'title_archive' => __( 'Post-type archive title', 'lz-seo-neo' ),
			'title_date'    => __( 'Date archive title', 'lz-seo-neo' ),
			'title_search'  => __( 'Search title', 'lz-seo-neo' ),
			'title_404'     => __( '404 title', 'lz-seo-neo' ),
		);
		foreach ( $rows as $k => $l ) {
			Ui::row( 'titles', $k, $l );
		}
		Ui::rows_field( 'titles', 'overrides', __( 'Per post-type / taxonomy overrides', 'lz-seo-neo' ), array( 'type' => 'post type or taxonomy slug', 'title' => 'title template', 'desc' => 'description template' ), __( 'Example: type "product", title "%%title%% | Menu | %%sitename%%".', 'lz-seo-neo' ) );
	}

	private static function tab_social() {
		Ui::row( 'social', 'og_enabled', __( 'Open Graph', 'lz-seo-neo' ), 'bool', __( 'Output Open Graph tags', 'lz-seo-neo' ) );
		Ui::row( 'social', 'twitter_card', __( 'X / Twitter card', 'lz-seo-neo' ), 'select', '', array( 'summary_large_image' => __( 'Large image', 'lz-seo-neo' ), 'summary' => __( 'Summary', 'lz-seo-neo' ) ) );
		Ui::row( 'social', 'twitter_site', __( 'X / Twitter handle', 'lz-seo-neo' ), 'text', __( 'Example: @brand', 'lz-seo-neo' ) );
		Ui::row( 'social', 'fb_app_id', __( 'Facebook App ID', 'lz-seo-neo' ), 'text' );
		foreach ( array( 'google' => 'Google Search Console', 'bing' => 'Bing Webmaster', 'yandex' => 'Yandex', 'baidu' => 'Baidu', 'pinterest' => 'Pinterest', 'facebook' => 'Facebook domain' ) as $k => $l ) {
			Ui::row( 'verification', $k, $l . ' ' . __( 'verification code', 'lz-seo-neo' ), 'text', __( 'Paste only the content value, not the full tag.', 'lz-seo-neo' ) );
		}
		Ui::rows_field( 'verification', 'custom', __( 'Other verification tags', 'lz-seo-neo' ), array( 'name' => 'meta name', 'content' => 'content' ) );
	}

	private static function tab_schema() {
		Ui::row( 'schema', 'enabled', __( 'Structured data', 'lz-seo-neo' ), 'bool', __( 'Output the JSON-LD graph', 'lz-seo-neo' ) );
		Ui::row( 'schema', 'org_type', __( 'Default business type', 'lz-seo-neo' ), 'select', sprintf( /* translators: %s: suggested type */ __( 'Used for locations that do not set their own type. Suggested for your industry: %s.', 'lz-seo-neo' ), \HJL\AnswerReadySEO\Core\Industry::default_type( Options::get( 'general.industry' ) ) ), \HJL\AnswerReadySEO\Core\Industry::business_types() );
		Ui::rows_field( 'schema', 'pt_types', __( 'Schema per content type', 'lz-seo-neo' ), array( 'type' => 'post type slug (e.g. page)', 'schema' => 'BlogPosting, Article, NewsArticle, Service or none' ), __( 'Posts default to BlogPosting; everything else to WebPage only. Add a row to change that for a content type (for example "service" to Service). Each page can override this in its editor.', 'lz-seo-neo' ) );
		Ui::row( 'schema', 'area_served', __( 'Areas served', 'lz-seo-neo' ), 'lines', __( 'One per line (city, region or country). Used by Service schema.', 'lz-seo-neo' ) );
		Ui::row( 'schema', 'menu_mode', __( 'Restaurants: WooCommerce products are menu items', 'lz-seo-neo' ), 'bool', __( 'Emit Menu / MenuItem schema and remove WooCommerce Product schema. Leave off for normal online stores.', 'lz-seo-neo' ) );
		$taxes = \HJL\AnswerReadySEO\Integrations\WooCommerce::product_taxonomies();
		Ui::row( 'schema', 'location_tax', __( 'Locations taxonomy', 'lz-seo-neo' ), $taxes ? 'select' : 'text', __( 'Product taxonomy that identifies the restaurant location.', 'lz-seo-neo' ), $taxes );
		Ui::row( 'schema', 'diet_tax', __( 'Diets taxonomy', 'lz-seo-neo' ), $taxes ? 'select' : 'text', __( 'Product taxonomy for dietary labels.', 'lz-seo-neo' ), $taxes );
		Ui::rows_field( 'schema', 'diet_map', __( 'Diet term mapping', 'lz-seo-neo' ), array( 'term' => 'term slug (e.g. vegan)', 'diet' => 'schema.org diet (e.g. VeganDiet)' ), __( 'Allowed: DiabeticDiet, GlutenFreeDiet, HalalDiet, HinduDiet, KosherDiet, LowCalorieDiet, LowFatDiet, LowLactoseDiet, LowSaltDiet, VeganDiet, VegetarianDiet.', 'lz-seo-neo' ) );
		Ui::row( 'schema', 'menu_cap', __( 'Maximum menu items per page', 'lz-seo-neo' ), 'int', __( 'Keeps page weight reasonable on big menus (20–1000).', 'lz-seo-neo' ) );
		echo '<tr><td colspan="2"><p class="description">' . esc_html__( 'Opening hours, address, phone, price range and reservation links come from the Locations post type. Review markup is intentionally not generated for your own business (Google ignores self-serving reviews).', 'lz-seo-neo' ) . '</p></td></tr>';
	}

	private static function tab_sitemap() {
		Ui::row( 'sitemap', 'enabled', __( 'XML sitemap', 'lz-seo-neo' ), 'bool', __( 'Serve /sitemap_index.xml', 'lz-seo-neo' ) );
		Ui::row( 'sitemap', 'images', __( 'Image entries', 'lz-seo-neo' ), 'bool', __( 'Include featured and in-content images', 'lz-seo-neo' ) );
		Ui::row( 'sitemap', 'per_page', __( 'URLs per sitemap file', 'lz-seo-neo' ), 'int', __( '100–2000.', 'lz-seo-neo' ) );
		Ui::row( 'sitemap', 'exclude_types', __( 'Excluded post types', 'lz-seo-neo' ), 'lines', __( 'One slug per line.', 'lz-seo-neo' ) );
		Ui::row( 'sitemap', 'exclude_taxes', __( 'Excluded taxonomies', 'lz-seo-neo' ), 'lines' );
		Ui::row( 'robots', 'noindex_author', __( 'Author archives', 'lz-seo-neo' ), 'bool', __( 'Noindex author archives', 'lz-seo-neo' ) );
		Ui::row( 'robots', 'noindex_date', __( 'Date archives', 'lz-seo-neo' ), 'bool', __( 'Noindex date archives', 'lz-seo-neo' ) );
		Ui::row( 'robots', 'noindex_search', __( 'Search results', 'lz-seo-neo' ), 'bool', __( 'Noindex internal search', 'lz-seo-neo' ) );
		Ui::row( 'robots', 'noindex_attachment', __( 'Attachment pages', 'lz-seo-neo' ), 'bool', __( 'Noindex attachment pages', 'lz-seo-neo' ) );
		Ui::row( 'robots', 'noindex_post_types', __( 'Noindex post types', 'lz-seo-neo' ), 'lines' );
		Ui::row( 'robots', 'noindex_taxonomies', __( 'Noindex taxonomies', 'lz-seo-neo' ), 'lines' );
		Ui::row( 'robots', 'max_snippet', __( 'Large previews', 'lz-seo-neo' ), 'bool', __( 'Send max-snippet:-1, max-image-preview:large, max-video-preview:-1', 'lz-seo-neo' ) );
		Ui::row( 'robots_txt', 'custom', __( 'Extra robots.txt rules', 'lz-seo-neo' ), 'textarea', __( 'Appended to the virtual robots.txt. A physical robots.txt file on the server takes precedence over WordPress.', 'lz-seo-neo' ) );
		Ui::row( 'hreflang', 'enabled', __( 'Hreflang', 'lz-seo-neo' ), 'bool', __( 'Output hreflang for supported multilingual plugins', 'lz-seo-neo' ) );
		Ui::row( 'hreflang', 'xdefault', __( 'x-default', 'lz-seo-neo' ), 'bool', __( 'Add an x-default alternate', 'lz-seo-neo' ) );
	}

	private static function tab_aeo() {
		Ui::row( 'aeo', 'llms_enabled', __( 'llms.txt', 'lz-seo-neo' ), 'bool', __( 'Serve /llms.txt (experimental: no major AI provider has confirmed it uses this file)', 'lz-seo-neo' ) );
		Ui::row( 'aeo', 'llms_mode', __( 'llms.txt content', 'lz-seo-neo' ), 'select', '', array( 'auto' => __( 'Automatic (key pages, locations, pages, latest posts)', 'lz-seo-neo' ), 'manual' => __( 'Manual list of post IDs', 'lz-seo-neo' ) ) );
		Ui::row( 'aeo', 'llms_summary', __( 'Summary', 'lz-seo-neo' ), 'textarea', __( 'One or two sentences about the business. Defaults to the site tagline.', 'lz-seo-neo' ) );
		Ui::row( 'aeo', 'llms_intro', __( 'Intro text', 'lz-seo-neo' ), 'textarea' );
		Ui::row( 'aeo', 'llms_latest', __( 'Latest posts to list', 'lz-seo-neo' ), 'int', __( '0 to hide.', 'lz-seo-neo' ) );
		Ui::row( 'aeo', 'llms_manual', __( 'Manual post IDs', 'lz-seo-neo' ), 'ids', __( 'Comma-separated, used in manual mode.', 'lz-seo-neo' ) );
		Ui::row( 'aeo', 'llms_optional', __( 'Optional section post IDs', 'lz-seo-neo' ), 'ids' );
		Ui::row( 'aeo', 'llms_full', __( 'llms-full.txt', 'lz-seo-neo' ), 'bool', __( 'Also serve the full-content file', 'lz-seo-neo' ) );
		Ui::row( 'aeo', 'md_enabled', __( 'Markdown pages', 'lz-seo-neo' ), 'bool', __( 'Serve a clean Markdown copy at <permalink>.md (experimental; noindex)', 'lz-seo-neo' ) );
		Ui::row( 'aeo', 'bot_logging', __( 'AI bot visit log', 'lz-seo-neo' ), 'bool', __( 'Count visits from known AI crawlers (daily totals, no IP addresses). Page caching can hide some visits.', 'lz-seo-neo' ) );
		Ui::row( 'aeo', 'questions_default', __( 'Default target questions', 'lz-seo-neo' ), 'lines', __( 'Questions every page should answer. Override per page in the AEO tab of the editor.', 'lz-seo-neo' ) );
		Ui::row(
			'aeo',
			'bot_preset',
			__( 'AI crawler policy', 'lz-seo-neo' ),
			'select',
			__( '"Allow answer engines" blocks training-only crawlers but keeps AI search and user-triggered fetchers allowed. Blocking Google-Extended does not affect Google Search or AI Overviews.', 'lz-seo-neo' ),
			array(
				'allow_all'    => __( 'Allow all', 'lz-seo-neo' ),
				'allow_answer' => __( 'Allow answer engines, block training', 'lz-seo-neo' ),
				'block_all'    => __( 'Block all known AI crawlers', 'lz-seo-neo' ),
			)
		);
		$reg   = AiCrawlers::registry();
		$over  = (array) Options::get( 'aeo.bot_overrides' );
		$pol   = AiCrawlers::policy( Options::get( 'aeo.bot_preset' ), array() );
		echo '<tr><th scope="row">' . esc_html__( 'Per-crawler overrides', 'lz-seo-neo' ) . '</th><td><table class="widefat striped ars-bot-table"><thead><tr><th>' . esc_html__( 'Crawler', 'lz-seo-neo' ) . '</th><th>' . esc_html__( 'Purpose', 'lz-seo-neo' ) . '</th><th>' . esc_html__( 'Preset result', 'lz-seo-neo' ) . '</th><th>' . esc_html__( 'Override', 'lz-seo-neo' ) . '</th></tr></thead><tbody>';
		foreach ( $reg as $id => $r ) {
			$cur = isset( $over[ $id ] ) ? $over[ $id ] : '';
			echo '<tr><td><strong>' . esc_html( $r['label'] ) . '</strong><br><span class="description">' . esc_html( $r['operator'] . ( $r['note'] ? ' — ' . $r['note'] : '' ) ) . '</span></td><td>' . esc_html( $r['purpose'] ) . '</td><td>' . esc_html( isset( $pol[ $id ] ) ? $pol[ $id ] : '' ) . '</td><td><select name="' . esc_attr( 'ars[aeo][bot_overrides][' . $id . ']' ) . '">';
			foreach ( array( '' => __( 'Follow preset', 'lz-seo-neo' ), 'allow' => __( 'Allow', 'lz-seo-neo' ), 'disallow' => __( 'Disallow', 'lz-seo-neo' ) ) as $v => $l ) {
				echo '<option value="' . esc_attr( $v ) . '" ' . selected( $cur, $v, false ) . '>' . esc_html( $l ) . '</option>';
			}
			echo '</select></td></tr>';
		}
		echo '</tbody></table></td></tr>';
	}

	private static function tab_advanced() {
		Ui::row( 'redirects', 'auto_slug', __( 'Auto redirects', 'lz-seo-neo' ), 'bool', __( 'Create a 301 when a published URL changes', 'lz-seo-neo' ) );
		Ui::row( 'redirects', 'monitor_404', __( '404 monitor', 'lz-seo-neo' ), 'bool', __( 'Log broken URLs (aggregated, no IP addresses)', 'lz-seo-neo' ) );
		Ui::row( 'redirects', 'regex_all', __( 'Regex on every request', 'lz-seo-neo' ), 'bool', __( 'By default regex rules run only on 404 pages (safer and faster)', 'lz-seo-neo' ) );
		Ui::row( 'redirects', 'ignore_404', __( 'Ignore in 404 log', 'lz-seo-neo' ), 'lines', __( 'URLs containing any of these strings are not logged.', 'lz-seo-neo' ) );
		Ui::row( 'retention', 'log404_days', __( '404 log retention (days)', 'lz-seo-neo' ), 'int' );
		Ui::row( 'retention', 'bots_days', __( 'AI bot log retention (days)', 'lz-seo-neo' ), 'int' );
		Ui::row( 'retention', 'delete_on_uninstall', __( 'Delete data on uninstall', 'lz-seo-neo' ), 'bool', __( 'Remove settings, tables and post meta when the plugin is deleted', 'lz-seo-neo' ) );
		Ui::row( 'indexnow', 'enabled', __( 'IndexNow', 'lz-seo-neo' ), 'bool', __( 'Notify Bing, Yandex and other IndexNow engines when content changes (not used by Google)', 'lz-seo-neo' ) );
		Ui::row( 'indexnow', 'key', __( 'IndexNow key', 'lz-seo-neo' ), 'text', __( '8–128 letters, numbers or dashes. Use Tools → Generate key to create one. The key file is served automatically at /<key>.txt.', 'lz-seo-neo' ) );
		Ui::row( 'compat', 'mode', __( 'Compatibility mode', 'lz-seo-neo' ), 'select', __( 'Auto turns off overlapping output (meta, schema, sitemap, social) when Yoast, Rank Math, AIOSEO, SEOPress or The SEO Framework is active. AEO features keep running.', 'lz-seo-neo' ), array( 'auto' => __( 'Auto', 'lz-seo-neo' ), 'off' => __( 'Always output everything', 'lz-seo-neo' ), 'aeo_only' => __( 'AEO features only', 'lz-seo-neo' ) ) );
	}
}
