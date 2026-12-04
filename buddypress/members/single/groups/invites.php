<?php do_action( 'bp_before_group_invites_content' ); ?>

<?php if ( bp_has_groups( 'type=invites&user_id=' . bp_loggedin_user_id() ) ) : ?>

	<ul id="group-list" class="invites item-list" role="main">

		<?php while ( bp_groups() ) :
			bp_the_group(); ?>

			<li>
				<div class="item-avatar">
					<a href="<?php bp_group_permalink(); ?>"><?php bp_group_avatar( 'type=thumb&width=50&height=50' ); ?></a>
				</div>
				
				<div class="item">
					<div class="item-title">
					<a href="<?php bp_group_permalink(); ?>"><?php bp_group_name(); ?></a><span class="small"> - <?php printf( esc_html__( '%s members', 'buddy-classic' ), esc_html( bp_group_total_members( false ) ) ); ?></span>
					</div>
					
					<div class="item-desc">
						<p class="desc">
							<?php bp_group_description_excerpt(); ?>
						</p>
					</div>
	
					<?php do_action( 'bp_group_invites_item' ); ?>
				</div>

				<div class="action">
					<a class="button accept" href="<?php bp_group_accept_invite_link(); ?>"><?php esc_html_e( 'Accept', 'buddy-classic' ); ?></a> &nbsp;
					<a class="button reject confirm" href="<?php bp_group_reject_invite_link(); ?>"><?php esc_html_e( 'Reject', 'buddy-classic' ); ?></a>

					<?php do_action( 'bp_group_invites_item_action' ); ?>

				</div>
			</li>

		<?php endwhile; ?>
	</ul>

<?php else : ?>

	<div id="message" class="info" role="main">
		<p><?php esc_html_e( 'You have no outstanding group invites.', 'buddy-classic' ); ?></p>
	</div>

<?php endif;?>

<?php do_action( 'bp_after_group_invites_content' ); ?>