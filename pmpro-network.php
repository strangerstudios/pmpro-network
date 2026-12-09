<?php
/*
Plugin Name: Paid Memberships Pro - Member Network Sites Add On
Plugin URI: https://www.paidmembershipspro.com/add-ons/pmpro-network-multisite-membership/
Description: Create a network site for the member as part of membership to the main site.
Version: 0.6.2
Author: Paid Memberships Pro
Author URI: https://www.paidmembershipspro.com
Text Domain: pmpro-network
Domain Path: /languages
*/

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// This plugin only operates on a multisite network. Bail on single-site installs.
if ( ! is_multisite() ) {
	return;
}

/**
 * Load the languages folder for translations.
 */
function pmpron_load_textdomain() {
	load_plugin_textdomain( 'pmpro-network', false, basename( dirname( __FILE__ ) ) . '/languages' );
}
add_action( 'plugins_loaded', 'pmpron_load_textdomain' );

/**
 * Get the number of site credits for a given level.
 *
 * @since unknown
 * @since TBD Added $user_id arg.
 *
 * @param int      $level_id The membership level ID.
 * @param int|null $user_id  The user ID to pass to the pmpron_site_credits filter. Defaults to the current user.
 *
 * @return mixed The number of site credits for the level.
 */
function pmpron_getSiteCredits( $level_id, $user_id = null ) {
	global $current_user;

	// Default to the current user when no user ID is passed.
	if ( null === $user_id ) {
		$user_id = $current_user->ID;
	}
	
	$option = get_option('pmpron_site_credits_' . $level_id, null);
	$site_credits = apply_filters( 'pmpron_site_credits', $option, $user_id, $level_id);
	
	/*
		Backwards compatibility. If there are site credits for a level, but the option isn't saved,
		let's save this value (which is being set by the filter) in options.
	*/
	if(!empty($site_credits) && $option === null) {
		update_option( 'pmpron_site_credits_' . $level_id, $site_credits, 'no');
	}
	
	return $site_credits;
}
 

/*
 * Include Manage Sites page template
 * Update $pmpro_network_non_site_levels array
 */
function pmpron_init() {
	//include manage sites page template
	if ( file_exists( get_stylesheet_directory() . '/paid-memberships-pro/pages/manage-sites.php' ) ) {
		$template = get_stylesheet_directory() . '/paid-memberships-pro/pages/manage-sites.php';
	} elseif ( file_exists( get_template_directory() . '/paid-memberships-pro/pages/manage-sites.php' ) ) {
		$template = get_template_directory() . '/paid-memberships-pro/pages/manage-sites.php';
	} else {
		$template = 'pages/manage-sites.php';
	}
	require_once($template);
	
	//setup non site levels
	global $pmpro_network_non_site_levels;
	if(!is_array($pmpro_network_non_site_levels))
		$pmpro_network_non_site_levels = array();
	
	//filter for non site levels
	$pmpro_network_non_site_levels = apply_filters('pmpron_non_site_level_array', $pmpro_network_non_site_levels);
}
add_action('init', 'pmpron_init');

/**
 * Add site credits fields to the checkout page.
 *
 * @since 0.6
 */
function pmpron_pmpro_checkout_boxes() {
	global $current_user, $pmpro_network_non_site_levels, $current_site;

	$level_id = null;

	// Get the level info.
	$level = pmpro_getLevelAtCheckout();
	if ( ! empty( $level->id ) ) {
		$level_id = intval( $level->id );
	}

	// Bail if requested level is in non site levels array.
	if ( ! empty( $level_id ) && ! empty( $pmpro_network_non_site_levels ) && in_array( $level_id, $pmpro_network_non_site_levels ) ) {
		return;
	}

	// Bail if site credits for this level is < 1.
	$site_credits = pmpron_getSiteCredits( $level_id );
	if ( intval( $site_credits ) < 1 ) {
		return;
	}

	// Pre-fill from a previous submission, if any.
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only prefill of the checkout form fields.
	$sitename  = ! empty( $_REQUEST['sitename'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['sitename'] ) ) : '';
	$sitetitle = ! empty( $_REQUEST['sitetitle'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['sitetitle'] ) ) : '';
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	// Check if the user already has a blog.
	$blogname = '';
	$blog_id  = '';
	if ( $current_user->ID ) {
		$all_blog_ids = pmpron_getBlogsForUser( $current_user->ID );
		$blog_id      = get_user_meta( $current_user->ID, 'pmpron_blog_id', true );
		if ( count( $all_blog_ids ) > 1 ) {
			$blogname = 'many';
		} elseif ( $blog_id ) {
			$blogname = get_blog_option( $blog_id, 'blogname' );
		}
	}
	?>
	<fieldset id="pmpro_site_fields" class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_form_fieldset', 'pmpro_site_fields' ) ); ?>">
		<div class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_card' ) ); ?>">
			<div class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_card_content' ) ); ?>">
				<legend class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_form_legend' ) ); ?>">
					<h2 class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_form_heading pmpro_font-large' ) ); ?>"><?php esc_html_e( 'Site Information', 'pmpro-network' ); ?></h2>
					<p class="pmpro_checkout-h2-msg"><?php echo wp_kses( sprintf( __( 'Sites Included: <strong>%s</strong>', 'pmpro-network' ), $site_credits ), array( 'strong' => array() ) ); ?></p>
				</legend>
				<div class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_form_fields' ) ); ?>">
					<?php if ( ! empty( $blogname ) ) { ?>
						<div class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_form_field' ) ); ?>">
							<?php if ( $blogname === 'many' ) { ?>
								<p><?php esc_html_e( 'You will be reclaiming your previous sites.', 'pmpro-network' ); ?></p>
							<?php } else { ?>
								<p><?php echo wp_kses( sprintf( __( 'You will be reclaiming your site <strong>%s</strong>.', 'pmpro-network' ), esc_html( $blogname ) ), array( 'strong' => array() ) ); ?></p>
							<?php } ?>
							<input type="hidden" name="blog_id" value="<?php echo esc_attr( $blog_id ); ?>" />
						</div>
					<?php } else {
						$site_domain = preg_replace( '|^www\.|', '', $current_site->domain );
						if ( ! is_subdomain_install() ) {
							$site = $current_site->domain . $current_site->path . __( 'sitename' );
						} else {
							$site = __( '{site name}' ) . '.' . $site_domain . $current_site->path;
						}
						?>
						<div class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_form_field pmpro_form_field-text pmpro_form_field-sitename', 'pmpro_form_field-sitename' ) ); ?>">
							<label for="sitename" class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_form_label' ) ); ?>">
								<?php esc_html_e( 'Site Name', 'pmpro-network' ); ?>
								<span class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_asterisk' ) ); ?>"> <abbr title="<?php esc_attr_e( 'Required Field', 'pmpro-network' ); ?>">*</abbr></span>
							</label>
							<input id="sitename" name="sitename" type="text" class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_form_input pmpro_form_input-text', 'sitename' ) ); ?>" value="<?php echo esc_attr( $sitename ); ?>" />
							<div class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_form_hint' ) ); ?>">
								<p><strong><?php echo esc_html( sprintf( __( 'Your address will be %s', 'pmpro-network' ), $site ) ); ?></strong></p>
								<p><?php echo wp_kses( __( 'Your <em>Site Name</em> must be at least 4 characters (letters/numbers only). Once your site is created the site name cannot be changed.', 'pmpro-network' ), array( 'em' => array() ) ); ?></p>
							</div>
						</div> <!-- end pmpro_form_field-sitename -->
						<div class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_form_field pmpro_form_field-text pmpro_form_field-sitetitle', 'pmpro_form_field-sitetitle' ) ); ?>">
							<label for="sitetitle" class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_form_label' ) ); ?>">
								<?php esc_html_e( 'Site Title', 'pmpro-network' ); ?>
								<span class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_asterisk' ) ); ?>"> <abbr title="<?php esc_attr_e( 'Required Field', 'pmpro-network' ); ?>">*</abbr></span>
							</label>
							<input id="sitetitle" name="sitetitle" type="text" class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_form_input pmpro_form_input-text', 'sitetitle' ) ); ?>" value="<?php echo esc_attr( $sitetitle ); ?>" />
						</div> <!-- end pmpro_form_field-sitetitle -->
					<?php } ?>
				</div> <!-- end pmpro_form_fields -->
			</div> <!-- end pmpro_card_content -->
		</div> <!-- end pmpro_card -->
	</fieldset> <!-- end pmpro_site_fields -->
	<?php
}
add_action( 'pmpro_checkout_boxes', 'pmpron_pmpro_checkout_boxes' );

/**
 * Update the user after checkout
 *
 * @since unknown
 * @since 0.6 Site details are pulled from $_REQUEST (which PMPro core repopulates from order meta on offsite/delayed checkout returns).
 *
 * @param int         $user_id The ID of the user who completed checkout.
 * @param MemberOrder $order The order object.
 */
function pmpron_update_site_after_checkout( $user_id, $order ) {
	global $pmpro_network_non_site_levels;

	// If we don't have an order, bail.
	if ( empty( $order ) || empty( $order->id ) ) {
		return;
	}

	// Membership level ID not set, or completed checkout is for a non-network site level, bail.
	if ( empty( $order->membership_id ) || ( is_array( $pmpro_network_non_site_levels ) && in_array( $order->membership_id, $pmpro_network_non_site_levels ) ) ) {
		return;
	}

	// Pull site details from $_REQUEST. For offsite/delayed checkout flows, PMPro core
	// repopulates $_REQUEST from order meta via pmpro_pull_checkout_data_from_order()
	// before pmpro_after_checkout fires.
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Checkout nonce (pmpro_checkout_nonce) is verified by PMPro core in preheaders/checkout.php.
	$sitename  = ! empty( $_REQUEST['sitename'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['sitename'] ) ) : '';
	$sitetitle = ! empty( $_REQUEST['sitetitle'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['sitetitle'] ) ) : '';
	$blog_id   = ! empty( $_REQUEST['blog_id'] ) ? absint( $_REQUEST['blog_id'] ) : 0;
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	// No network site details in the request, bail.
	if ( empty( $sitename ) && empty( $blog_id ) ) {
		return;
	}

	if ( ! empty( $blog_id ) ) {
		// Reclaiming, first check that this id is associated with the user.
		$all_blog_ids = pmpron_getBlogsForUser( $user_id );
		if ( in_array( $blog_id, $all_blog_ids ) ) {
			// Activate the blog.
			update_blog_status( $blog_id, 'deleted', '0' );
			do_action( 'activate_blog', $blog_id );
		} else {
			// Someone else's blog, not reactivated. Write to order notes.
			/* translators: %d: Numeric Blog ID. */
			$order->notes .= sprintf( __( 'Site reactivation failed. Blog ID: %d.', 'pmpro-network' ), $blog_id ) . "\n";
			$order->saveOrder();
		}
	} elseif ( pmpron_getSiteCredits( $order->membership_id, $user_id ) > 0 ) {
		$blog_id = pmpron_addSite( $sitename, $sitetitle, $user_id );
		if ( is_wp_error( $blog_id ) ) {
			$order->notes .= sprintf( __( 'Site creation error: %s', 'pmpro-network' ), $blog_id->get_error_message() ) . "\n";
			$order->saveOrder();
		} elseif ( empty( $blog_id ) ) {
			$order->notes .= __( 'Site creation failed: User not found.', 'pmpro-network' ) . "\n";
			$order->saveOrder();
		}
	}
}
add_action( 'pmpro_after_checkout', 'pmpron_update_site_after_checkout', 10, 2 );

/*
	Set the "Manage Sites" page in Memberships > Page Setting
*/
function pmpron_extra_page_settings($pages) {
   $pages['manage_sites'] = array('title'=>'Manage Sites', 'content'=>'[pmpron_manage_sites]', 'hint'=>'Include the shortcode [pmpron_manage_sites].');
   return $pages;
}
add_action('pmpro_extra_page_settings', 'pmpron_extra_page_settings');

/**
 * Get the post object for the "Manage Sites" page.
 *
 * @since 0.5.2
 *
 * @return null|WP_Post The WP_Post object for the manage sites post or null if not set/found.
 */
function pmpron_get_manage_sites_post() {
	global $pmpro_pages;

	// If the Manage Sites page is set in the global variable, return it.
	$manage_post = $pmpro_pages['manage_sites'];
	if ( ! empty( $manage_post ) ) {
		return get_post( $manage_post );
	}

	// Check if the Manage Sites page is defined (this was an old way we offered before the UI).
	if ( defined( 'PMPRO_NETWORK_MANAGE_SITES_SLUG' ) ) {
		//check if the manage sites slug is defined.
		return get_page_by_path( PMPRO_NETWORK_MANAGE_SITES_SLUG );
	}

	return null;
}


/*
	Add "Manage Sites" link to Member Links
*/
function pmpron_pmpro_member_links_top() {	
	global $current_user;

	// Get the current user's number of site credits.
	$site_credits = $current_user->pmpron_site_credits;
	
	// Get the manage sites post object.
	$manage_post = pmpron_get_manage_sites_post();

	// Don't show a link if the "Manage Sites" page is the "Membership Account" page.
	global $pmpro_pages;
	if ( $manage_post && ( $manage_post === $pmpro_pages['account'] || $manage_post->ID == $pmpro_pages['account'] ) ) {

		return;
	}

	// Show a link to manage sites if the member has credits and the page exists.
	if ( ! empty( $site_credits ) && ! empty( $manage_post ) ) { ?>
		<li><a href="<?php echo esc_url( get_permalink( $manage_post ) ); ?>"><?php esc_html_e( get_the_title( $manage_post ) ); ?></a></li>

	<?php }
}
add_filter( 'pmpro_member_links_top', 'pmpron_pmpro_member_links_top' );

/*
	Save the "Site Credits" field on the Edit Membership Level page
*/
function pmpron_pmpro_save_membership_level( $level_id ) {
	if(isset($_REQUEST['pmpro_site_credits'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce and capability are verified by PMPro core before pmpro_save_membership_level fires (adminpages/membershiplevels.php).
		$pmpro_site_credits = intval($_REQUEST['pmpro_site_credits']); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- See above.
	} else {
		$pmpro_site_credits = 0;
	}
	update_option('pmpron_site_credits_' . $level_id, $pmpro_site_credits, 'no');
}
add_action( 'pmpro_save_membership_level', 'pmpron_pmpro_save_membership_level' );

//Display the setting for the number of site credits on the Edit Membership Level page
function pmpron_pmpro_membership_level_after_other_settings() {
	$level_id = isset( $_REQUEST['edit'] ) ? intval( $_REQUEST['edit'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display on the Edit Membership Level screen.
	if($level_id > 0) {
		//want to specifically get the value from options here
		$pmpro_site_credits = get_option('pmpron_site_credits_' . $level_id, null);
		//check if there is something set via filter
		if($pmpro_site_credits === null) {
			$pmpro_site_credits = pmpron_getSiteCredits($level_id);
		}
	} else {
		$pmpro_site_credits = '';
	}
	?>
	<h3 class="topborder"><?php esc_html_e( 'Site Credits', 'pmpro-network' ); ?></h3>
	<table class="form-table">
		<tbody>
			<tr>
				<th scope="row" valign="top"><label for="pmpro_show_level"><?php esc_html_e( 'Number of Sites', 'pmpro-network' );?>:</label></th>
				<td>
					<input type="text" id="pmpro_site_credits" name="pmpro_site_credits" value="<?php echo esc_attr( $pmpro_site_credits ); ?>" size="5" />

					<p class="description"><?php esc_html_e( 'Set the number of sites members of this level will be allowed to create as part of membership. Numerical values only (no letters or special characters).', 'pmpro-network'); ?></p>
				</td>
			</tr>
		</tbody>
	</table>
	<?php 
}
add_action( 'pmpro_membership_level_after_other_settings', 'pmpron_pmpro_membership_level_after_other_settings' );

/**
 * Function to add a site.
 *
 * @since unknown
 * @since 0.6 Added $user_id arg.
 *
 * @param string $sitename  The name of the site to add.
 * @param string $sitetitle The title of the site to add.
 * @param int    $user_id   The user ID.
 *
 * @return mixed blog id (int) on success, WP_Error on blog creation failure, false if no valid user.
 */
function pmpron_addSite( $sitename, $sitetitle, $user_id = null ) {
	global $current_user, $current_site;

	// If no user ID was provided, default to the current user.
	if ( empty( $user_id ) ) {
		$user = $current_user;
	} else {
		$user = get_userdata( $user_id );
	}

	// No user, bail.
	if ( empty( $user ) ) {
		return false;
	}

	// Figure out the new domain.
	$site_domain = preg_replace( '|^www\.|', '', $current_site->domain );

	if ( ! is_subdomain_install() ) {
		$site = $current_site->domain;
		$path = $current_site->path . $sitename;
	} else {
		$site = $sitename . '.' . $site_domain;
		$path = $current_site->path;
	}

	// Alright create the blog.
	$meta    = apply_filters(
		'signup_create_blog_meta',
		array(
			'lang_id' => 'en',
			'public'  => 0,
		)
	);
	$blog_id = wpmu_create_blog( $site, $path, $sitetitle, $user->ID, $meta );

	if ( is_a( $blog_id, 'WP_Error' ) ) {
		return new WP_Error( 'blogcreate_failed', __( '<strong>ERROR</strong>: Site creation failed.', 'pmpro-network' ) );
	}

	do_action( 'pmpro_network_new_site', $blog_id, $user->ID );

	// Save array of all blog ids.
	$blog_ids = pmpron_getBlogsForUser( $user->ID );
	if ( ! in_array( $blog_id, $blog_ids ) ) {
		$blog_ids[] = $blog_id;
		update_user_meta( $user->ID, 'pmpron_blog_ids', $blog_ids );

		// If this is the first site, set it as the main site.
		if ( count( $blog_ids ) === 1 ) {
			update_user_meta( $user->ID, 'pmpron_blog_id', $blog_id );
		}
	}

	do_action( 'wpmu_activate_blog', $blog_id, $user->ID, $user->user_pass, $sitetitle, $meta );

	return $blog_id;
}

//require the fields and check for dupes
function pmpron_pmpro_registration_checks($pmpro_continue_registration)
{
	global $pmpro_msg, $pmpro_msgt, $current_site, $current_user, $pmpro_network_non_site_levels, $pmpro_level;
	
	if ( !$pmpro_continue_registration )
		return $pmpro_continue_registration;	
	
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Checkout nonce (pmpro_checkout_nonce) is verified by PMPro core in preheaders/checkout.php before pmpro_registration_checks runs.
	if(!empty($_REQUEST['sitename']))
		$sitename = sanitize_text_field( wp_unslash( $_REQUEST['sitename'] ) );
	else
		$sitename = '';
		
	if(!empty($_REQUEST['sitetitle']))
		$sitetitle = sanitize_text_field( wp_unslash( $_REQUEST['sitetitle'] ) );
	else
		$sitetitle = '';
		
	if(!empty($_REQUEST['blog_id']))
		$blog_id = absint( $_REQUEST['blog_id'] );
	else
		$blog_id = '';
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	$site_credits = pmpron_getSiteCredits($pmpro_level->id);
	
	// Return if requested level is in non site levels array
	if ( ! empty( $pmpro_network_non_site_levels ) && in_array( $pmpro_level->id, $pmpro_network_non_site_levels ) ) {
			return $pmpro_continue_registration;
	}
	
	// Return if site credits for this level is < 1
	if( intval($site_credits) < 1 ) {
		return $pmpro_continue_registration;
	}
		
	if( !empty($sitename) && !empty($sitetitle) ) {
		if(pmpron_checkSiteName( $sitename, $sitetitle, $current_user ) ) {
			//all good
			return $pmpro_continue_registration;	
		} else {
			//error set in checkSiteName
			return false;	
		}
	} elseif( !empty($blog_id) ) {
		//check that the blog id matches the user meta
		pmpron_updateBlogsForUser($current_user->ID);
		$meta_blog_id = get_user_meta($current_user->ID, "pmpron_blog_id", true);
		if($meta_blog_id != $blog_id)
		{
			$pmpro_msg = "There was an error finding your old site. Make sure you are logged in. Contact the site owner for help signing up or reactivating your site.";
			$pmpro_msgt = "pmpro_error";
			return false;
		} else {
			//all good
			return true;	
		}
	} else {
		pmpro_setMessage( __( 'Please enter a Site Name and Site Title.', 'pmpro-network' ), 'pmpro_error' );
		return false;
	}
}
add_filter( 'pmpro_registration_checks', 'pmpron_pmpro_registration_checks' );

/*
	Checks if a domain/site name is available.
*/
function pmpron_checkSiteName( $sitename, $sitetitle, $user = null )
{
	global $current_user;
	
	// assume Current User
	if ( empty( $user ) ) {
		$user = $current_user;
	}
	
	$result = wpmu_validate_blog_signup( $sitename, $sitetitle, $user );
	$errors = $result['errors']->get_error_messages();
	if( empty( $errors ) ) {
		return true;
	} else {
		$pmpro_msg = 'There were errors creating your site.';
		$pmpro_msg .= '<ul>';
		foreach($errors as $error) {
			$pmpro_msg .= '<li>' . $error . '</li>';
		}
		$pmpro_msg .= '</ul>';
		
		pmpro_setMessage($pmpro_msg, 'pmpro_error');
		
		return false;
	}
}

/*
	Shows how to change some of the blog settings on site creation.
*/
function pmpron_new_blogs_settings($blog_id) 
{
    global $wpdb;

	// The wp_initialize_site hook passes a WP_Site object. Still accept an ID for custom code calling this directly.
	$blog_id = $blog_id instanceof WP_Site ? (int) $blog_id->id : (int) $blog_id;
	
	//change the default theme
	/*
	update_blog_option($blog_id, 'current_theme', 'Your Theme Name');
	update_blog_option($blog_id, 'template', 'your-theme-directory');
	update_blog_option($blog_id, 'stylesheet', 'your-theme-directory');
	*/
	
	//change the subtitle "blogdescription"
	update_blog_option($blog_id, 'blogdescription', 'Change your subtitle');			
				
	//change the category 1 to "general" (pet peeve of mine)
	$sqlQuery = "UPDATE " . $wpdb->get_blog_prefix( $blog_id ) . "terms SET name = 'General', slug = 'general' WHERE term_id = 1 LIMIT 1";			
	$wpdb->query($sqlQuery); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Static query; the only variable is the new site's table prefix.
	
	//make the blog public
	$wpdb->query( $wpdb->prepare( "UPDATE $wpdb->blogs SET public = 1 WHERE blog_id = %d LIMIT 1", $blog_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time update on site creation.
	
	//add some other categories		
	/*
	wls_add_category($blog_id, "Books", "books");
	wls_add_category($blog_id, "Events", "events");
	wls_add_category($blog_id, "Food", "food");
	wls_add_category($blog_id, "News and Interest", "news");
	*/		
}
//actions
add_action( 'wp_initialize_site', 'pmpron_new_blogs_settings', 20 ); // After core's wp_initialize_site() at priority 10 creates the site's tables.

/*
	Update the confirmation message to show links to the new site.
*/
function pmpron_pmpro_confirmation_message($message, $invoice)
{
	global $current_user, $wpdb, $pmpro_pages;
	
	//where is the user's site?
	pmpron_updateBlogsForUser($current_user->ID);
	$blog_id = get_user_meta($current_user->ID, "pmpron_blog_id", true);
	
	// Get the manage sites post object.
	$manage_post = pmpron_get_manage_sites_post();

	if($blog_id)
	{
		//get the site address
		$address = get_blogaddress_by_id( $blog_id );
		$message .= '<hr />';
		$message .= '<h2>' . __('Your Primary Site', 'pmpro-network') . '</h2>';
		$message .= '<p><strong><a href="' . $address . '">' . $address . '</a></strong> | <a href="' . $address . '">' . __('Visit', 'pmpro-network') . '</a> | <a href="' . $address . 'wp-admin/">' . __('Dashboard', 'pmpro-network') . '</a></p>';
		if ( ! empty( $manage_post ) ) {
			$message .= '<p><a class="pmpro_btn" href="' . esc_url( get_permalink( $manage_post ) ) . '">' . esc_html( get_the_title( $manage_post ) ) . '</a></p>';
		}
		$message .= '<hr />';
	}

	return $message;
}
add_filter( 'pmpro_confirmation_message', 'pmpron_pmpro_confirmation_message', 10, 2 );

/*
 *	Set site credits, remove admin access and deactivate a blogs when a user's membership level changes.
 */
function pmpron_after_all_membership_level_changes( $old_user_levels ) {
	foreach ( $old_user_levels as $user_id => $level_arr ) {
		// Loop through all levels for this user and get the one with the most site credits.
		$site_credits = 0;
		$new_levels = pmpro_getMembershipLevelsForUser( $user_id );
		foreach ( $new_levels as $level ) {
			$site_credits = max( $site_credits, pmpron_getSiteCredits( $level->id, $user_id ) );
		}

		update_user_meta( $user_id, 'pmpron_site_credits', $site_credits );
		
		// Activate user's blogs based on number of site credits they have.
		$blog_ids = pmpron_getBlogsForUser( $user_id );	
		$n = 0;
		foreach( $blog_ids as $blog_id ) {
			$n++;
			
			if ( $site_credits >= $n ) {
				// As long as site_credits > $n, let's make sure this blog is active.
				update_blog_status( $blog_id, 'deleted', '0' );
				do_action( 'activate_blog', $blog_id );
			} else {		
				// Otherwise, let's deactivate this blog as long as it's not an admin site.
				if ( ! user_can( $user_id, 'manage_network' ) ) {
					do_action( 'deactivate_blog', $blog_id );
					update_blog_status( $blog_id, 'deleted', '1' );			
				}
			}
		}		
	}
}
add_action( 'pmpro_after_all_membership_level_changes', 'pmpron_after_all_membership_level_changes' );

/*
	Set site credits, remove admin access and deactivate a blogs when a user's membership level changes.

	@deprecated 0.5.3
*/
function pmpron_pmpro_after_change_membership_level($level_id, $user_id)
{
	// Mark function as deprecated.
	_deprecated_function( __FUNCTION__, '0.5.3', 'pmpron_after_all_membership_level_changes' );

	//set site credits		
	if(!pmpro_hasMembershipLevel(NULL, $user_id)) {
		$site_credits = 0;
	} else {
		$site_credits = pmpron_getSiteCredits( $level_id, $user_id );
	}
	update_user_meta($user_id, 'pmpron_site_credits', $site_credits);
	
	//activate user's blogs based on number of site credits they have
	$blog_ids = pmpron_getBlogsForUser($user_id);	
	$n = 0;
	foreach($blog_ids as $blog_id)
	{
		$n++;
		
		if($site_credits >= $n)
		{
			//as long as site_credits > $n, let's make sure this blog is active
			update_blog_status( $blog_id, 'deleted', '0' );
			do_action( 'activate_blog', $blog_id );
		}
		else
		{		
			//don't deactivate admin sites
			if(!user_can($user_id, "manage_network"))
			{
				//site credits < $n, so let's deactivate blogs from now on
				do_action( 'deactivate_blog', $blog_id );
				update_blog_status( $blog_id, 'deleted', '1' );			
			}
		}
	}		
}

/*
	Get an array of blog ids for a user.
*/
function pmpron_getBlogsForUser($user_id) {

	pmpron_updateBlogsForUser($user_id);

	$user = get_userdata($user_id);
	$main_blog_id = $user->pmpron_blog_id;
	$all_blog_ids = $user->pmpron_blog_ids;

	if(!empty($all_blog_ids)) {
		return $all_blog_ids;
	} elseif(!empty($main_blog_id)) {
		return array($main_blog_id);
	} else {
		return array();
	}
}

/*
 * Update a user's blogs.
 */
function pmpron_updateBlogsForUser($user_id) {

	$user = get_userdata($user_id);
	$main_blog_id = $user->pmpron_blog_id;
	$all_blog_ids = $user->pmpron_blog_ids;

	if(empty($main_blog_id) && empty($all_blog_ids)) {
		return;
	}

	if(!empty($all_blog_ids)) {

		// Make sure they exist
		foreach($all_blog_ids as $key => $blog_id) {
			if( ! get_blog_details($blog_id) ) {
				unset($all_blog_ids[$key]);
			}
		}

		// Update user blogs
		update_user_meta($user_id, 'pmpron_blog_ids', $all_blog_ids);
	}
	if(!empty($main_blog_id)) {
		if( ! get_blog_details($main_blog_id) ) {
			delete_user_meta($user_id, 'pmpron_blog_id');
		}
	}
}

/*
	Add link to add new sites for users with multiple site credits
*/
function pmpron_myblogs_allblogs_options()
{
	global $current_user, $pmpro_pages;
	
	//how many sites have they created?	
	$all_blog_ids = pmpron_getBlogsForUser($current_user->ID);	
	$num = count($all_blog_ids);
		
	//how many can they create?
	$site_credits = $current_user->pmpron_site_credits;

	// Get the manage sites post object.
	$manage_post = pmpron_get_manage_sites_post();

	//In case they have sites but site credits were never saved (not just 0). Assume they have $num site credits.
	//This will give 1 site credit to users on sites upgrading pmpro-network from .1/.2 to .3. 
	if ( ! metadata_exists( 'user', $current_user->ID, 'pmpron_site_credits' ) && ! empty( $num ) ) {
		$site_credits = $num;
		update_user_meta($current_user->ID, "pmpron_site_credits", $site_credits);
	}	
	?>
	<hr />
	<p><?php esc_html_e( 'Below is a list of all sites you are an owner or member of.', 'pmpro-network' ); ?>
	<?php
		if ( ! empty( $site_credits ) && ! empty( $manage_post ) ) { ?>
		<a class="button button-primary" href="<?php echo esc_url( get_permalink( $manage_post ) ); ?>"><?php esc_html_e( get_the_title( $manage_post ) ); ?></a>
		<?php }
	?>
	</p>
	<?php
}
add_action( 'myblogs_allblogs_options', 'pmpron_myblogs_allblogs_options' );

/**
 * Add the Site Credits panel to the Edit Member dashboard page.
 *
 * @since 0.6
 *
 * @param array $panels Array of panels.
 * @return array Array of panels.
 */
function pmpron_member_edit_panels( $panels ) {
	// If the class doesn't exist and the abstract class does, require the class.
	if ( ! class_exists( 'PMPron_Member_Edit_Panel_Site_Credits' ) && class_exists( 'PMPro_Member_Edit_Panel' ) ) {
		require_once( dirname( __FILE__ ) . '/classes/pmpron-class-member-edit-panel-site-credits.php' );
	}

	// If the class exists, add a panel.
	if ( class_exists( 'PMPron_Member_Edit_Panel_Site_Credits' ) ) {
		$panels[] = new PMPron_Member_Edit_Panel_Site_Credits();
	}

	return $panels;
}
add_filter( 'pmpro_member_edit_panels', 'pmpron_member_edit_panels' );

/*
	When a site is deleted, free up the site credit and blog id
*/
/*
function pmpron_delete_blog($blog_id, $drop) {
	//for now we are cleaning up the blog_id user metas when they are loaded.
}
add_action('delete_blog', 'pmpron_delete_blog', 10, 2);
*/

/*
	Function to add links to the plugin row meta
*/
function pmpron_plugin_row_meta($links, $file) {
	if(strpos($file, 'pmpro-network.php') !== false)
	{
		$new_links = array(
			'<a href="' . esc_url('https://www.paidmembershipspro.com/add-ons/pmpro-network-multisite-membership/')  . '" title="' . esc_attr( __( 'View Documentation', 'pmpro-network' ) ) . '">' . __( 'Docs', 'pmpro-network' ) . '</a>',
			'<a href="' . esc_url('https://paidmembershipspro.com/support/') . '" title="' . esc_attr( __( 'Visit Customer Support Forum', 'pmpro-network' ) ) . '">' . __( 'Support', 'pmpro-network' ) . '</a>',
		);
		$links = array_merge($links, $new_links);
	}
	return $links;
}
add_filter( 'plugin_row_meta', 'pmpron_plugin_row_meta', 10, 2 );
