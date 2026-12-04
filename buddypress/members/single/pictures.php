<?php

/**
 * BuddyPress - Users Photos
 *
 * @package Buddy_Classic
 */

?>

<?php get_header( 'buddypress' ); ?>

	<header class="entry-header">
		<h1 class="entry-title"><?php echo '<a href="' . esc_url( bp_get_displayed_user_link() ) . '">' . esc_html( bp_get_displayed_user_fullname() ) . '</a>'; ?></h1>
	</header>
	<div class="entry-content" id="content">
		<div id="buddypress">

			<?php do_action( 'bp_before_member_plugin_template' ); ?>

			<div id="item-header">

				<?php bp_get_template_part( 'members/single/member-header' ) ?>

			</div><!-- #item-header -->


			<div id="item-nav">
				<div class="item-list-tabs no-ajax" id="object-nav" role="navigation">
					<ul>

						<?php bp_get_displayed_user_nav(); ?>

						<!-- profile nav menu -->
						<?php if ( has_nav_menu( 'profile-menu' ) ) : ?>
							<?php wp_nav_menu(
								array(
									'container'      => false,
									'theme_location' => 'profile-menu',
									'items_wrap'     => '%3$s',
								)
							); ?>
						<?php endif; ?>

						<?php do_action( 'bp_member_options_nav' ); ?>

					</ul>
				</div>
			</div><!-- #item-nav -->

			<div id="item-body" role="main">

				<?php do_action( 'bp_before_member_body' ); ?>

				<div class="item-list-tabs no-ajax" id="subnav">
					<ul>

						<?php bp_get_options_nav(); ?>

						<?php do_action( 'bp_member_plugin_options_nav' ); ?>

					</ul>
				</div><!-- .item-list-tabs -->

				<?php if ( bp_is_my_profile() ) : ?>

					<?php bp_get_template_part( 'activity/post-form' ) ?>

				<?php endif; ?>

				<?php if ( buddy_classic_has_pics() ) : ?>
					<div class="gallery has-sidebar" id="buddyboss-pics-grid">
					<?php while ( buddy_classic_has_pics() ) :
						buddy_classic_the_pic(); ?>

						<?php
							$buddy_classic_image = buddy_classic_get_pic_image();
							$buddy_classic_tn    = buddy_classic_get_pic_tn();
						if ( is_array( $buddy_classic_image ) && ! empty( $buddy_classic_image ) && is_array( $buddy_classic_tn ) && ! empty( $buddy_classic_tn ) ) :
							?>
							<dl class="gallery-item">
								<dt class="gallery-icon">
									<a rel="gal_item" href="<?php echo esc_url( buddy_classic_get_pic_link() ); ?>">
										<img src="<?php echo esc_url( $buddy_classic_tn[0] ); ?>" width="<?php echo (int) $buddy_classic_tn[1]; ?>" height="<?php echo (int) $buddy_classic_tn[2]; ?>" data-permalink="<?php echo esc_url( buddy_classic_get_pic_permalink() ); ?>" />
									</a>
								<?php echo wp_kses_post( buddy_classic_get_pic_action() ); ?>
								</dt>
							</dl>
						<?php endif; ?>

					<?php endwhile; ?>
					</div>

					<?php buddy_classic_pics_pagination(); ?>

				<?php else : ?>

					<div class="info" id="message"><p><?php esc_html_e( 'There were no photos found.', 'buddy-classic' ); ?></p></div>

				<?php endif; ?>

				<?php do_action( 'bp_after_member_body' ); ?>

				<div id="is-buddyboss-pics-grid" data-url="<?php global $bp;
				echo esc_url( $bp->loggedin_user->domain . BUDDY_CLASSIC_PICS_SLUG . '/' ); ?>"></div>

			</div><!-- #item-body -->

			<?php do_action( 'bp_after_member_plugin_template' ); ?>

	</div><!-- #buddypress -->
</div><!-- .entry-content -->

<?php get_footer( 'buddypress' ); ?>
