// Layout checks shared by layout.spec.js (theme only; not copied to the
// plugin's tests/e2e/lib).

import { expect } from '@playwright/test';

/**
 * Fails when the page scrolls sideways: after scrolling far to the right,
 * window.scrollX must still be 0. Reports the widest element when it is not.
 *
 * @param {import('@playwright/test').Page} page  Page.
 * @param {string}                          label What is being checked.
 */
export async function expectNoSideScroll(page, label) {
	const result = await page.evaluate(() => {
		window.scrollTo(5000, window.scrollY);
		const x = window.scrollX;
		window.scrollTo(0, window.scrollY);
		if (!x) {
			return { x };
		}
		// The element that sticks out furthest, to say what to fix.
		const vw = document.documentElement.clientWidth;
		let worst = null;
		for (const el of document.body.querySelectorAll('*')) {
			const r = el.getBoundingClientRect();
			if (r.right > vw + 1 && (!worst || r.right > worst.right)) {
				worst = { right: Math.round(r.right), el: el.tagName.toLowerCase() + (el.id ? '#' + el.id : '') + (el.className && typeof el.className === 'string' ? '.' + el.className.trim().split(/\s+/).join('.') : '') };
			}
		}
		return { x, vw, worst };
	});
	expect(result.x, `${label}: the page scrolls sideways (viewport ${result.vw}px, widest: ${JSON.stringify(result.worst)})`).toBe(0);
}

/**
 * Hovers a top-level menu item and checks its dropdown is shown on top: the
 * element at the centre of the child link is that link (not the slideshow or
 * content painted over it).
 *
 * @param {import('@playwright/test').Page} page   Page.
 * @param {number}                          itemId Menu item (post) id.
 * @param {string}                          child  Title of a child item.
 */
export async function expectDropdownOnTop(page, itemId, child) {
	const item = page.locator(`#site-navigation #menu-item-${itemId}`);
	await item.locator('> a').hover();
	const link = item.locator('.sub-menu a', { hasText: child }).first();
	await expect(link).toBeVisible();
	const box = await link.boundingBox();
	const onTop = await page.evaluate(([x, y, text]) => {
		const el = document.elementFromPoint(x, y);
		const a = el && el.closest('a');
		return { ok: !!a && a.textContent.trim() === text && !!a.closest('.sub-menu'), at: el ? el.outerHTML.slice(0, 160) : null };
	}, [box.x + box.width / 2, box.y + box.height / 2, child]);
	expect(onTop.ok, `the dropdown link "${child}" is covered by ${onTop.at}`).toBe(true);
}

/** WCAG contrast ratio of two rgb()/rgba() colours (alpha ignored). */
export function contrast(a, b) {
	const lum = (c) => {
		const [r, g, bl] = c.match(/[\d.]+/g).slice(0, 3).map((v) => {
			v = Number(v) / 255;
			return v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4;
		});
		return 0.2126 * r + 0.7152 * g + 0.0722 * bl;
	};
	const [x, y] = [lum(a), lum(b)].sort((p, q) => q - p);
	return (x + 0.05) / (y + 0.05);
}

/**
 * The text colour of an element and the colour behind it: its own background
 * colour, or the first opaque one of its ancestors. A gradient counts by its
 * first colour stop.
 *
 * @param {import('@playwright/test').Locator} locator Element.
 * @returns {Promise<{color: string, background: string}>}
 */
export function colours(locator) {
	return locator.evaluate((el) => {
		const color = getComputedStyle(el).color;
		for (let n = el; n; n = n.parentElement) {
			const s = getComputedStyle(n);
			const stop = (s.backgroundImage.match(/rgba?\([^)]*\)/) || [])[0];
			if (stop) {
				return { color, background: stop };
			}
			const bg = s.backgroundColor;
			if (bg && !/rgba\(\s*0,\s*0,\s*0,\s*0\s*\)|transparent/.test(bg)) {
				return { color, background: bg };
			}
		}
		return { color, background: 'rgb(255, 255, 255)' };
	});
}

/**
 * The contrast ratio (WCAG) of an element's text against the background it
 * is painted on: its own and its ancestors' background colours, blended
 * over white. Background images are not counted.
 *
 * @param {import('@playwright/test').Locator} locator Element.
 * @return {Promise<number>} Ratio, 1 to 21.
 */
export async function textContrast(locator) {
	return locator.evaluate((el) => {
		const parse = (c) => {
			const n = c.match(/[\d.]+/g).map(Number);
			return [n[0], n[1], n[2], n.length > 3 ? n[3] : 1];
		};
		const lum = (rgb) => {
			const f = (v) => {
				v /= 255;
				return v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4;
			};
			return 0.2126 * f(rgb[0]) + 0.7152 * f(rgb[1]) + 0.0722 * f(rgb[2]);
		};
		const layers = [];
		for (let e = el; e; e = e.parentElement) {
			const c = parse(getComputedStyle(e).backgroundColor);
			if (c[3] > 0) {
				layers.push(c);
			}
			if (c[3] >= 1) {
				break;
			}
		}
		let bg = [255, 255, 255];
		for (const c of layers.reverse()) {
			bg = bg.map((v, i) => v * (1 - c[3]) + c[i] * c[3]);
		}
		const a = lum(parse(getComputedStyle(el).color));
		const b = lum(bg);
		return (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
	});
}
