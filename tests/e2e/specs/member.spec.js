// A member's day, with Buddy Classic Extras active (in the default style at
// desktop width; posting an update also in each style and width):
// register and activate, log in, edit the profile and avatar, post, comment,
// like, mention, make a friend, send and read a message, read notifications,
// create, join and leave a group, post in a group, change account settings.
//
// Two fresh members (A and B) are created for the run and deleted after it,
// with everything they posted.

import { test, expect, expectThemePage } from '../lib/fixtures.js';
import { PHOTO, createMembers, deleteUsers, php, uniq } from '../lib/wp.js';
import { createGroup, enableRegistration, makeFriends } from '../lib/data.js';

test.describe.configure({ mode: 'default' });

let A;
let B;
let group;
const created = [];
const tag = uniq('m');

test.beforeAll(() => {
	[A, B] = createMembers(2, 'e2em');
	created.push(A.id, B.id);
});

test.afterAll(() => {
	deleteUsers(created);
});

// Posts an activity update through the "What's new" form on the current page
// and returns the new activity item.
async function postUpdate(page, text) {
	const box = page.locator('#whats-new');
	await box.click();
	await box.fill(text);
	await page.locator('#aw-whats-new-submit').click();
	const item = page.locator('#activity-stream > li.activity-item', { hasText: text }).first();
	await expect(item).toBeVisible();
	return item;
}

test('register, activate and log in', async ({ page, bcStyle }) => {
	const undo = enableRegistration();
	const login = uniq('e2er');
	const pass = 'Pw-' + login + '-9x!';
	try {
		await page.goto('/register/');
		await expectThemePage(page, bcStyle);
		await page.locator('#signup_username').fill(login);
		await page.locator('#signup_email').fill(login + '@example.invalid');
		await page.locator('#signup_password').fill(pass);
		await page.locator('#signup_password_confirm').fill(pass);
		await page.locator('#field_1').fill('E2E ' + login);
		const privacy = page.locator('#signup-privacy-policy-accept');
		if (await privacy.count()) {
			await privacy.check();
		}
		await page.locator('#signup_submit').click();
		await expect(page.locator('#buddypress')).toContainText(/check your email|activate your account/i);

		const key = php("global $wpdb; return $wpdb->get_var( $wpdb->prepare( 'SELECT activation_key FROM ' . buddypress()->members->table_name_signups . ' WHERE user_login = %s', $args ) );", login);
		expect(key, 'signup stored').toBeTruthy();
		await page.goto('/activate/' + key + '/');
		const form = page.locator('#activation-form');
		if (await form.isVisible()) {
			await form.locator('input[type=submit]').click();
		}
		await expect(page.locator('#buddypress')).toContainText(/account is now active|account was activated/i);
		const id = php('$u = get_user_by( "login", $args ); return $u ? $u->ID : 0;', login);
		expect(id, 'user created by activation').toBeGreaterThan(0);
		created.push(id);

		await page.goto('/wp-login.php');
		await page.locator('#user_login').fill(login);
		await page.locator('#user_pass').fill(pass);
		await page.locator('#wp-submit').click();
		await page.waitForURL((u) => !/wp-login\.php/.test(u.pathname));
		await page.goto('/');
		await expect(page.locator('body')).toHaveClass(/\blogged-in\b/);
	} finally {
		undo();
	}
});

test('edit the profile', async ({ as, bcStyle }) => {
	const page = await as(A);
	await page.goto(A.url + '/profile/edit/group/1/');
	await expectThemePage(page, bcStyle);
	await page.locator('#field_1').fill('Edited ' + tag);
	await page.locator('#profile-group-edit-submit').click();
	await expect(page.locator('#message')).toContainText(/changes saved/i);
	await page.goto(A.url + '/profile/');
	await expect(page.locator('#buddypress .profile')).toContainText('Edited ' + tag);
});

test('change the avatar', async ({ as }) => {
	const page = await as(A);
	await page.goto(A.url + '/profile/change-avatar/');
	await page.locator('#bp-avatar-upload input[type=file], input[type=file]').first().setInputFiles(PHOTO);
	const crop = page.locator('.avatar-crop-submit');
	await expect(crop).toBeVisible();
	await crop.click();
	await expect(page.locator('#bp-avatar-feedback')).toContainText(/uploaded successfully/i);
	expect(php('return bp_get_user_has_avatar( (int) $args );', A.id)).toBe(true);
	await page.goto(A.url + '/');
	await expect(page.locator('#item-header-avatar img').first()).toHaveAttribute('src', /\/uploads\/avatars\//);
});

test('post an update, comment on it and like it', { tag: ['@phone', '@style'] }, async ({ as }) => {
	const page = await as(A);
	await page.goto('/activity/');
	const item = await postUpdate(page, 'Update ' + tag);

	await item.locator('a.acomment-reply').first().click();
	const form = item.locator('form.ac-form');
	await expect(form).toBeVisible();
	await form.locator('textarea').fill('Comment ' + tag);
	await form.locator('[name="ac_form_submit"]').click();
	await expect(item.locator('.activity-comments')).toContainText('Comment ' + tag);

	// With Buddy Classic Extras the favourite button is the Like button.
	await item.locator('a.fav').first().click();
	await expect(item.locator('a.unfav')).toHaveCount(1);
	const id = parseInt((await item.getAttribute('id')).replace('activity-', ''), 10);
	expect(php('return array_map( "intval", (array) bp_activity_get_user_favorites( (int) $args ) );', A.id)).toContain(id);
	await item.locator('a.unfav').first().click();
	await expect(item.locator('a.fav')).toHaveCount(1);
});

test('mention another member', async ({ as }) => {
	const page = await as(A);
	await page.goto('/activity/');
	const item = await postUpdate(page, `Hello @${B.slug} ${tag}`);
	await expect(item.locator(`a[href*="/members/${B.slug}"]`).first()).toBeAttached();

	// With the Wall the Mentions tab is gone: a member's mentions are on their Wall.
	const pageB = await as(B);
	await pageB.goto(B.url + '/');
	await expect(pageB.locator('#activity-stream')).toContainText('Hello @' + B.slug + ' ' + tag);
	expect(php('return (int) bp_get_user_meta( (int) $args, "bp_new_mention_count", true );', B.id), 'mention counted (cleared by viewing the Wall)').toBe(0);
	expect(php('return count( BP_Notifications_Notification::get( array( "user_id" => (int) $args, "component_name" => "activity", "component_action" => "new_at_mention", "is_new" => "both" ) ) );', B.id)).toBeGreaterThan(0);
});

test('send a friend request and accept it', async ({ as }) => {
	const page = await as(A);
	await page.goto(B.url + '/');
	const add = page.locator('#item-buttons a.friendship-button.add, #item-buttons .friendship-button a.add').first();
	await expect(add).toBeVisible();
	await add.click();
	await expect(page.locator('#item-buttons .friendship-button').first()).toHaveClass(/requested|pending/);

	const pageB = await as(B);
	await pageB.goto(B.url + '/friends/requests/');
	const accept = pageB.locator('#friend-list a.accept, a.accept').first();
	await expect(accept).toBeVisible();
	await accept.click();
	await expect(pageB.locator('#friend-list, #buddypress').first()).toContainText(/accepted/i);
	expect(php('return friends_check_friendship( (int) $args[0], (int) $args[1] );', [A.id, B.id])).toBe(true);

	await pageB.goto(B.url + '/friends/');
	await expect(pageB.locator('#members-list a[href*="/members/' + A.slug + '/"]:visible').first()).toBeVisible();
});

test('send a private message and read it', async ({ as }) => {
	const page = await as(A);
	makeFriends(A.id, B.id);
	await page.goto(A.url + '/messages/compose/');
	// Pick the recipient from the autocomplete list, as a member would.
	await page.locator('#send-to-input').pressSequentially(B.login.slice(0, 8), { delay: 50 });
	const suggestion = page.locator('.ac_results li', { hasText: B.login }).first();
	await expect(suggestion).toBeVisible();
	await suggestion.click();
	await expect(page.locator('#send-to-usernames')).toHaveClass(new RegExp(B.login));
	await page.locator('#subject').fill('Subject ' + tag);
	await page.locator('#message_content').fill('Message body ' + tag);
	await page.locator('#send').click();
	await expect(page.locator('#message').first()).toContainText(/successfully sent/i);

	const pageB = await as(B);
	await pageB.goto(B.url + '/messages/');
	const thread = pageB.locator('#message-threads > ul', { hasText: 'Subject ' + tag }).first();
	await expect(thread).toBeVisible();
	await expect(thread).toHaveClass(/unread/);
	await thread.locator('a', { hasText: 'Subject ' + tag }).first().click();
	await expect(pageB.locator('#message-thread')).toContainText('Message body ' + tag);

	// Reply, and A sees it.
	await pageB.locator('#message_content').fill('Reply body ' + tag);
	await pageB.locator('#send_reply_button').click();
	await expect(pageB.locator('#message-thread')).toContainText('Reply body ' + tag);
});

test('read notifications', async ({ as }) => {
	php('return messages_new_message( array( "sender_id" => (int) $args[0], "recipients" => array( (int) $args[1] ), "subject" => "Notified " . $args[2], "content" => "Body" ) );', [A.id, B.id, tag]);
	const pageB = await as(B);
	await pageB.goto(B.url + '/notifications/');
	const row = pageB.locator('table.notifications tbody tr', { hasText: /new private message/i }).first();
	await expect(row).toBeVisible();
	// Mark it read; it moves to the Read tab.
	await row.locator('a.mark-read').click();
	await expect(pageB.locator('#template-notices #message, #message').first()).toContainText(/read/i);
	await pageB.goto(B.url + '/notifications/read/');
	await expect(pageB.locator('table.notifications tbody tr', { hasText: /new private message/i }).first()).toBeVisible();
});

test('create a group', async ({ as, bcStyle }) => {
	const page = await as(A);
	await page.goto('/groups/create/');
	await expectThemePage(page, bcStyle);
	await page.locator('#group-name').fill('Created ' + tag);
	await page.locator('#group-desc').fill('Description ' + tag);
	await page.locator('#group-creation-create').click();
	// Settings, forum, photo, cover, invites: "Next Step" until "Finish".
	for (let step = 0; step < 8; step++) {
		const button = page.locator('#group-creation-finish, #group-creation-next').first();
		await expect(button).toBeVisible();
		const finish = (await button.getAttribute('id')) === 'group-creation-finish';
		await Promise.all([page.waitForNavigation(), button.click()]);
		if (finish) {
			break;
		}
	}
	await expect(page.getByRole('heading', { level: 1, name: 'Created ' + tag })).toBeVisible();
	group = php('$id = groups_get_id( sanitize_title( $args ) ); $g = groups_get_group( $id ); return array( "id" => $id, "url" => wp_make_link_relative( bp_get_group_url( $g ) ) );', 'Created ' + tag);
	expect(group.id).toBeGreaterThan(0);
});

test('join a group, post in it and leave it', async ({ as }) => {
	if (!group) {
		group = createGroup(A.id, tag);
	}
	const pageB = await as(B);
	await pageB.goto(group.url);
	const join = pageB.locator('#item-buttons a.join-group, #item-buttons .group-button a.join-group').first();
	await expect(join).toBeVisible();
	await join.click();
	await expect(pageB.locator('#item-buttons a.leave-group').first()).toBeVisible();
	expect(php('return (bool) groups_is_user_member( (int) $args[0], (int) $args[1] );', [B.id, group.id])).toBe(true);

	await pageB.reload();
	const item = await postUpdate(pageB, 'Group post ' + tag);
	await expect(item).toContainText('Group post ' + tag);
	await pageB.goto('/activity/');
	await expect(pageB.locator('#activity-stream')).toContainText('Group post ' + tag);

	await pageB.goto(group.url);
	await pageB.locator('#item-buttons a.leave-group').first().click();
	await expect(pageB.locator('#item-buttons a.join-group').first()).toBeVisible();
	expect(php('return (bool) groups_is_user_member( (int) $args[0], (int) $args[1] );', [B.id, group.id])).toBe(false);
});

test('change account settings', async ({ as }) => {
	const page = await as(A);
	await page.goto(A.url + '/settings/notifications/');
	const radio = page.locator('input[name="notifications[notification_activity_new_mention]"][value="no"]');
	await radio.check();
	await page.locator('#submit').click();
	await expect(page.locator('#message').first()).toContainText(/saved/i);
	expect(php('return get_user_meta( (int) $args, "notification_activity_new_mention", true );', A.id)).toBe('no');

	await page.goto(A.url + '/settings/');
	await page.locator('#pwd').fill(A.pass);
	await page.locator('#email').fill('changed-' + A.login + '@example.invalid');
	await page.locator('#submit').click();
	await expect(page.locator('#template-notices #message').first()).toContainText(/saved/i);
	await expect(page.locator('#buddypress')).toContainText(/pending change of your email address/i);
});
