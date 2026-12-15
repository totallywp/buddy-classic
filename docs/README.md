# docs

Nothing in this folder ships in the release zip (`/docs` is in `.distignore`), so the screenshots here do not add to the download.

| Path | What |
| --- | --- |
| `user-guide/` | The user guide for site owners and members: one page per topic, screenshots in `user-guide/images/`. Start at [user-guide/README.md](user-guide/README.md). Published at [totallywp.com/docs/product/buddy-classic/](https://totallywp.com/docs/product/buddy-classic/) |
| `child-theme/` | The starter child theme |
| `images/` | The SVG sources of `images/avatar-*.png` |

## Writing the user guide

The pages in `user-guide/` are also published on totallywp.com, where a strict converter turns each one into WordPress blocks and stops at anything it does not know. Keep to this subset of Markdown:

- One `# Title` on the first line, then `##` and `###` headings. Nothing deeper.
- Paragraphs, bullet lists and numbered lists (one level of nesting at most), tables, fenced code blocks.
- Notes as block quotes that start with a bold label: `> **Note:**`, `> **Tip:**` or `> **Important:**`.
- Inline: bold, italic, code and links. No raw HTML, no horizontal rules, no footnotes.
- A screenshot stands on its own line between two paragraphs: `![What it shows](images/name.png)`. Each picture is used on one page only, and every file in `user-guide/images/` is used by a page.
- Link to a page of this guide by its file name (`[Albums](albums.md)`, with `#heading-anchor` if needed), and to a page of the other guide by its full GitHub address.

The guide is written for site owners and members, not for developers: on-screen labels in bold and spelled as on screen, no function names or file paths, except on the pages meant for developers. Check every label, default and behaviour against the code before you write it down.

Screenshots are PNG files, at most 1600 pixels wide, taken on a demo site with made-up members. When a change alters a screen or a behaviour the guide describes, update the page and its picture in the same pull request. A new page also needs a line in `user-guide/README.md`.
