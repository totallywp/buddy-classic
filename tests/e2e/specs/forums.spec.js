// bbPress as a member, in each style and width: create a topic, reply,
// subscribe, favourite and edit.

import { test, expect, expectThemePage } from '../lib/fixtures.js';
import { createMembers, deleteUsers, php, uniq } from '../lib/wp.js';
import { createForum, deleteForum } from '../lib/data.js';

let M;
let forum;
const tag = uniq('f');

test.beforeAll(() => {
	[M] = createMembers(1, 'e2ef');
	forum = createForum(tag);
});

test.afterAll(() => {
	if (forum) {
		deleteForum(forum.forum.id);
	}
	deleteUsers([M && M.id]);
});

test('create a topic, reply, subscribe, favourite and edit', { tag: ['@phone', '@style'] }, async ({ as, bcStyle }) => {
	const page = await as(M);

	// New topic from the forum page.
	await page.goto(forum.forum.url);
	await expectThemePage(page, bcStyle);
	await page.locator('#bbp_topic_title').fill('Member topic ' + tag);
	await page.locator('#bbp_topic_content').fill('Member topic body ' + tag);
	await page.locator('#bbp_topic_submit').click();
	await expect(page.locator('.bbp-topic-content, .bbp-reply-content', { hasText: 'Member topic body ' + tag }).first()).toBeVisible();
	const topicUrl = page.url();
	const topicId = php('$q = get_posts( array( "post_type" => bbp_get_topic_post_type(), "title" => $args, "fields" => "ids", "post_status" => "any" ) ); return $q ? (int) $q[0] : 0;', 'Member topic ' + tag);
	expect(topicId).toBeGreaterThan(0);

	// Reply. Global setup turns bbPress's flood protection off ("Slow down;
	// you move too fast"); wait it out only if it is on.
	const throttle = php('return (int) get_option( "_bbp_throttle_time", 10 );');
	if (throttle > 0) {
		await page.waitForTimeout((throttle + 1) * 1000);
	}
	await page.locator('#bbp_reply_content').fill('Member reply ' + tag);
	await page.locator('#bbp_reply_submit').click();
	await expect(page.locator('.bbp-reply-content', { hasText: 'Member reply ' + tag }).first()).toBeVisible();
	expect(php('return get_posts( array( "post_type" => bbp_get_reply_post_type(), "post_parent" => (int) $args[0], "author" => (int) $args[1], "fields" => "ids" ) );', [topicId, M.id]).length).toBe(1);

	// Subscribe and favourite (AJAX toggles).
	await page.goto(topicUrl);
	const subscribe = page.locator('#subscription-toggle a').first();
	await expect(subscribe).toBeVisible();
	await subscribe.click();
	await expect(page.locator('#subscription-toggle a').first()).toHaveText(/Unsubscribe/i);
	expect(php('return bbp_is_user_subscribed( (int) $args[0], (int) $args[1] );', [M.id, topicId])).toBe(true);

	const favourite = page.locator('#favorite-toggle a').first();
	await expect(favourite).toBeVisible();
	await favourite.click();
	await expect(page.locator('#favorite-toggle a').first()).toHaveText(/Unfavorite/i);
	expect(php('return bbp_is_user_favorite( (int) $args[0], (int) $args[1] );', [M.id, topicId])).toBe(true);

	// They are listed on the member's forum tabs.
	await page.goto(M.url + '/forums/favorites/');
	await expect(page.getByRole('link', { name: 'Member topic ' + tag }).first()).toBeVisible();
	await page.goto(M.url + '/forums/subscriptions/');
	await expect(page.getByRole('link', { name: 'Member topic ' + tag }).first()).toBeVisible();

	// Edit the topic.
	await page.goto(topicUrl);
	await page.locator('a.bbp-topic-edit-link').first().click();
	await expect(page.locator('#bbp_topic_title')).toBeVisible();
	await page.locator('#bbp_topic_title').fill('Edited topic ' + tag);
	await page.locator('#bbp_topic_submit').click();
	await expect(page.locator('h1, .entry-title').filter({ hasText: 'Edited topic ' + tag }).first()).toBeVisible();
	expect(php('return get_the_title( (int) $args );', topicId)).toBe('Edited topic ' + tag);
});
