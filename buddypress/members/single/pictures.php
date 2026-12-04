<?php

/**
 * BuddyPress - Users Photos
 *
 * @package Buddy_Classic
 */

?>

<?php get_header( 'buddypress' ); ?>

	<header class="entry-header">
		<h1 class="entry-title"><a href="<?php echo esc_url( bp_displayed_user_url() ); ?>"><?php echo esc_html( bp_get_displayed_user_fullname() ); ?></a></h1>
	</header>
	<div class="entry-content" id="content">
		<div id="buddypress">

			<?php do_action( 'bp_before_member_plugin_template' ); ?>

			<div id="item-header">

				<?php bp_get_template_part( 'members/single/member-header' ); ?>

			</div><!-- #item-header -->


			<div id="item-nav">
				<div class="item-list-tabs no-ajax" id="object-nav" aria-label="<?php esc_attr_e( 'Member primary navigation', 'buddy-classic' ); ?>" role="navigation">
					<ul>

						<?php bp_get_displayed_user_nav(); ?>

						<!-- profile nav menu -->
						<?php if ( has_nav_menu( 'profile-menu' ) ) : ?>
							<?php
							wp_nav_menu(
								array(
									'container'      => false,
									'theme_location' => 'profile-menu',
									'items_wrap'     => '%3$s',
								)
							);
							?>
						<?php endif; ?>

						<?php do_action( 'bp_member_options_nav' ); ?>

					</ul>
				</div>
			</div><!-- #item-nav -->

			<div id="item-body" role="main">

				<?php do_action( 'bp_before_member_body' ); ?>

				<div class="item-list-tabs no-ajax" id="subnav" aria-label="<?php esc_attr_e( 'Member secondary navigation', 'buddy-classic' ); ?>" role="navigation">
					<ul>

						<?php bp_get_options_nav(); ?>

						<?php do_action( 'bp_member_plugin_options_nav' ); ?>

					</ul>
				</div><!-- .item-list-tabs -->

				<?php bp_get_template_part( 'members/single/pictures-loop' ); ?>

				<?php do_action( 'bp_after_member_body' ); ?>


			</div><!-- #item-body -->

			<?php do_action( 'bp_after_member_plugin_template' ); ?>

	</div><!-- #buddypress -->
</div><!-- .entry-content -->

<?php get_footer( 'buddypress' ); ?>
