=== Paid Memberships Pro - Member Network Sites Add On ===
Contributors: strangerstudios
Tags: paid memberships pro, pmpro, multisite, network, network sites, wpmu
Requires at least: 5.2
Tested up to: 7.2
Stable tag: 0.6.3

Create a network site for the member as part of membership to the main site.

== Description ==

Allow a member to purchase one or more sites as part of membership. Once configured, the member can purchase membership at the network’s main site (the primary domain of the network) and specify the "Site Name" and "Site Title" for their new site on the network.

The site will be created for them after registering. Any sites attached to a member will be deactivated when membership expires or cancels. If they sign up for a membership again, the site will be reactivated.

Full documentation is available at https://www.paidmembershipspro.com/add-ons/pmpro-network-multisite-membership/

== Installation ==

1. Make sure you have the Paid Memberships Pro plugin installed and activated.
1. Make sure you have properly configured Network Sites on your WordPress Multisite.
1. Upload the 'pmpro-network' directory to the '/wp-content/plugins/' directory of your site.
1. Activate the plugin on the main site (the primary domaoin of the network) through the 'Plugins' menu in WordPress.

== Defining the Membership Level "Site Credits" ==
You must create a page to allow members to manage their sites. This page can be generated on the Memberships > Page  Settings page of the WordPress dashboard. The page should contain the shortcode [pmpron_manage_sites].

Or, you can define the constant PMPRO_NETWORK_MANAGE_SITES_SLUG in a plugin for PMPro Customizations on your main network site. This is the page that members will see to let them manage their sites on the network and create new sites based on the level’s allowance.

Then, set the number of "site credits" given per level by editing the level on the main site under Memberships > Membership Levels > Edit Level. Users checking out for these levels will be able to create a subsite on the network for each site credit they have.

You may also use the pmpron_site_credits filter (example below) to customize the number of sites allotted by level ID. The filter should be placed in your active theme’s functions.php file or a helper plugin for PMPro Customizations (our recommended method).

`
//set site credits for levels 1-3
function my_pmpron_site_credits( $credits, $user_id, $level_id ) {
	if($level_id == 1) {
		$credits = 1;
	} elseif($level_id == 2) {
		$credits = 3;
	} elseif($level_id == 3) {
		$credits = 9999;
	}
	return $credits;
}
add_filter( 'pmpron_site_credits', 'my_pmpron_site_credits', 10, 3 );
`

== Frequently Asked Questions ==

= I found a bug in the plugin. =

Please post it in the GitHub issue tracker here: https://github.com/strangerstudios/pmpro-network/issues

= I need help installing, configuring, or customizing the plugin. =

Please visit our premium support site at https://www.paidmembershipspro.com for more documentation and our support forums.

== Changelog ==
= 0.6.3 - 2026-12-09 =
* ENHANCEMENT: Now showing an error message at checkout when the Site Name or Site Title is empty. #42 (@dparker1005)
* BUG FIX: Fixed an issue where sites owned by network admins could be deactivated when their membership level changed. Sites that were already deactivated must be reactivated in Network Admin > Sites. #41 (@dparker1005)
* BUG FIX: The `pmpron_site_credits` filter now receives the member's user ID instead of the current user's ID when membership levels change through checkout, the admin or webhooks. If you have custom code using this filter, check that it uses the `$user_id` parameter. #43 (@dparker1005)
* BUG FIX: Fixed an issue where site credits could be restored for cancelled members when they visited the My Sites page. #44 (@dparker1005)
* BUG FIX: New member sites are now fully public (Network Admin and the "Discourage search engines" setting now match), so new member sites can be indexed by search engines. Other sites created on the network keep the visibility chosen by their creator. #45 (@dparker1005)

= 0.6.2 - 2026-11-19 =
* BUG FIX: Fixed a "wpmu_new_blog is deprecated" notice when creating a new site. New-site settings now run on the `wp_initialize_site` hook. If you disabled them with `remove_action( 'wpmu_new_blog', 'pmpron_new_blogs_settings' )`, change that to `remove_action( 'wp_initialize_site', 'pmpron_new_blogs_settings', 20 );`. (#40) (@dparker1005)

= 0.6.1 - 2026-09-28 =
* SECURITY: The Manage Sites page now checks that a member has site credits remaining before creating a new site. #39 (@dparker1005)
* SECURITY: Escaped the Manage Sites status message and site list output. #38 (@dparker1005)
* SECURITY: Sanitized the site name, title and blog ID read during checkout validation. #38 (@dparker1005)
* ENHANCEMENT: Hardened a database query on new site creation and added direct file access protection. #38 (@dparker1005)
* BUG FIX: Fixed the default category not being renamed to "General" when a new site is created while on a subsite. #38 (@dparker1005)

= 0.6 - 2026-04-30 =
* ENHANCEMENT: Refreshed the Site Information section on the membership checkout page to use the v3.1 form classes and markup. #34 (@MaximilianoRicoTabo)
* ENHANCEMENT: Added a "Site Credits" panel on the v3.1 Edit Member dashboard page showing the member's site credits and a list of their network sites with links to visit each site or its dashboard. #33 #37 (@MaximilianoRicoTabo, @dparker1005)
* ENHANCEMENT: The "Site Credits" header on the Edit Membership Level page is now an `<h3>` to fit under the v3.1 heading hierarchy, and the plugin now bails at load on single-site installs. #32 (@MaximilianoRicoTabo)
* ENHANCEMENT: Site creation and reactivation failures are now appended to the order notes for easier debugging. `$_REQUEST` values used at checkout are now sanitized with `sanitize_text_field()` and `wp_unslash()`. #36 (@dwanjuki)
* ENHANCEMENT: Updated the link to the Memberlite theme in the readme. #35 (@kimwhite)
* BUG FIX/ENHANCEMENT: Network site provisioning now works correctly for offsite and delayed checkout flows (PayPal Express, PayFast, Stripe Checkout, Pay By Check). The plugin reads site details from `$_REQUEST` after PMPro core repopulates it from order meta, and `pmpron_addSite()` now accepts an optional `$user_id` argument so sites can be created for the right user during webhook-driven and admin-initiated completions. #36 (@dwanjuki)
* DEPRECATED: Removed the deprecated `pmpro_paypalexpress_session_vars` hook callback. PMPro core's `pmpro_save_checkout_data_to_order` / `pmpro_pull_checkout_data_from_order` mechanism handles offsite gateway data persistence now. #36 (@dwanjuki)

= 0.5.4 - 2024-02-06 =
* SECURITY: Improved security to the frontend shortcode to create and manage sites.

= 0.5.3 - 2023-10-16 =
* ENHANCEMENT: Updating `<h3>` tags to `<h2>` tags for better accessibility. #28 (@dwanjuki)
* BUG FIX/ENHANCEMENT: Improving compatibility with Multiple Memberships Per User. #26 (@dparker1005)
* BUG FIX: Fixed checkout error when trying to add a site with the same slug as the purchaser’s username. #25 (@ideadude)
* REFACTOR: No longer pulling the checkout level from the `$_REQUEST` variable. #27 (@dparker1005)

= 0.5.2 - 2022-01-08 =
* BUG FIX/ENHANCEMENT: Improved logic for generating the link to the "Manage Sites" page in Member Links section of account page.
* ENHANCEMENT: Improved fields display on "Manage Sites" page to use no tables.
* ENHANCEMENT: Make Add On translation ready.
* ENHANCEMENT: Improved escaping and sanitization throughout code.
* ENHANCEMENT: Added GitHub files for issue templates, README.md, and generate translations workflow.

= .5.1 =
* ENHANCEMENT: Improved fields display on membership checkout page to use no tables

= .5 =
* BUG FIX: Fixed issue with levels set with 0 site credits.
* ENHANCEMENT: You can now set the number of site credits for a level by editing that level on the main site. These values will default to the value set via the pmpron_site_credits filter. You can remove your custom pmpron_site_credits filter code or continue to use the filter which will override the value set for the level.
* ENHANCEMENT: Added pmpron_getSiteCredits($level_id) function to get the number of site credits for a given level. This will get the option for the level and also apply the pmpron_site_credits filter.
* ENHANCEMENT: Improving readme documentation and updating add on name.

= .4.2 =
* BUG: Fixed some more warnings.

= .4.1 =
* BUG: Fixed some warnings during account creation.

= .4 =
* BUG/ENHANCEMENT: Fixed some issues where an old/deleted blog_id would still be associated with a user.
* ENHANCEMENT: Added pmpron_non_site_level_array filter to setup that array vs using a global var.
* ENHANCEMENT: If you use the pmpron_site_credits filter and the # of credits for a level is 0, then the level is treated as a non site level.

= .3.3.1 =
* BUG: Fixed some warnings.

= .3.3 =
* BUG: Fixed bug where we weren't checking $pmpro_network_non_site_levels global in pmpron_update_site_after_checkout.
* BUG: Now making sure sites still exist before displaying them on the Manage Sites page.
* FEATURE: Added ability to use custom templates for Manage Sites page.

= .3.2.1 =
* Fixed some warnings on the checkout page when not logged in.

= .3.2 =
* Added "site credits" field to profile for admins to override.

= .3.1 =
* Won't deactivate sites when changing levels on a network admin.
* Checking for blog_ids before showing sites table on manage sites page.
* Fixed pmpron_pmpro_after_change_membership_level to expect level_id instead of level object

= .3 =
* Added ability for users to register multiple sites on the network. Storing blog ids in pmpron_blog_ids user meta. The pmpron_blog_id (no s) meta value will still hold the first site created. Create a page with the [pmpron_manage_sites] shortcode on it to create the page to add new sites; use the pmpron_site_credits filter to change the number of site credits given to users signing up.
* Abstracted some of the code around site creation.
* Fixed a potential bug with the check to see if a sitename was already taken.

= .2 =
* Storing some vars in $_SESSION for when using PayPal Express or other offsite payment processors.
* Fixed wp-admin link to new site dashboard on confirmation page.

= .1 =
* Initial version.
