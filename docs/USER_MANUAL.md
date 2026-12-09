# Table of Contents (TOC) Block - User Manual

Welcome to the user manual for **Table of Contents (TOC) Block - Fast & SEO Friendly** by WPWing. This guide walks you through installing, configuring, and using the plugin step by step without any coding required.

---

## Requirements

Before installing the plugin, make sure your WordPress site meets these minimum requirements:

- **WordPress:** 5.8 or higher (tested up to 7.1)
- **PHP:** 7.1 or higher
- **Editor:** WordPress Block Editor (Gutenberg)

---

## Installation

### Option 1 - Install from the WordPress Plugin Directory

1. Log in to your WordPress dashboard.
2. Go to **WP Admin > Plugins > Add New Plugin**.
3. In the search box, type `Table of Contents (TOC) Block WPWing`.
4. Locate **Table of Contents (TOC) Block - Fast & SEO Friendly** by WPWing and click **Install Now**.
5. Once installed, click **Activate**.

### Option 2 - Upload a Plugin ZIP File

1. Go to **WP Admin > Plugins > Add New Plugin**.
2. Click **Upload Plugin** at the top of the page.
3. Click **Choose File**, select `wpwing-table-of-contents-block.zip`, and click **Install Now**.
4. Click **Activate Plugin** when the upload finishes.

---

## Getting Started - First-Time Setup Checklist

Follow these five quick steps to get your first Table of Contents live:

- [ ] **Activate the plugin** under **WP Admin > Plugins**.
- [ ] **Open the settings page** at **WP Admin > WPWing > TOC Block** (or click **Settings** under the plugin name on the **Plugins** screen).
- [ ] **Choose how you want to add TOCs:** enable **Auto-insert** for selected post types, or leave it off to place the **Table Of Contents** block manually in individual posts.
- [ ] **Set your preferred defaults** under **New block defaults** (style preset, list markup, scrolling, and badges) and click **Save Changes**.
- [ ] **Open a post with Heading blocks (`H2` to `H6`)** and view it on the frontend to confirm the links jump smoothly to each section.

---

## Task-Based How-To Guides

### 1. Add a Table of Contents to a Post or Page Manually

Use this method when you want full control over exactly where the Table of Contents appears on a specific post or page.

1. Open any post or page in the WordPress Block Editor.
2. Add your content using standard **Heading** blocks (`H2` through `H6`).
3. Click the **+** (**Block Inserter**) button in the top-left corner of the editor.
4. Type `toc` or `Table Of Contents` into the search bar.
5. Click **Table Of Contents** to insert the block where you want it to appear.

![Searching for the Table Of Contents block in the WordPress Block Inserter](screenshots/block-inserter.png)

6. Click **Save** or **Publish**. If you add or rename headings while editing, click the **Update table of contents** refresh icon in the block toolbar to refresh the live preview.

On the frontend, your visitors will see a clean, clickable list of headings that jumps directly to each section:

![Default Table of Contents output on the frontend](screenshots/frontend-default-toc.png)

---

### 2. Turn On Auto-Insert for Posts, Pages, or Custom Post Types

Auto-insert adds a Table of Contents automatically to every qualifying post of the types you choose, without editing each post one by one. If a post already has a manually placed **Table Of Contents** block, the plugin keeps your manual block and skips auto-insert for that post.

1. Go to **WP Admin > WPWing > TOC Block**.
2. Under **Auto-insert > Enable for post types**, check the boxes for the post types where you want automatic TOCs (for example, **Posts** or **Pages**). Leaving all boxes unchecked keeps auto-insert off.
3. Under **Position**, choose where the TOC should appear:
   - **Before the first heading** (default)
   - **After the first paragraph**
   - **Top of the content**
4. Under **Minimum headings**, enter the minimum number of qualifying headings required before a TOC is inserted (default is `2`, so short posts stay uncluttered).
5. Scroll to the bottom of the page and click **Save Changes**.

![Auto-insert settings under WP Admin > WPWing > TOC Block](screenshots/admin-settings-auto-insert.png)

---

### 3. Set Site-Wide Defaults for New TOC Blocks

Instead of configuring every new **Table Of Contents** block from scratch, you can set site-wide defaults that apply automatically to every new block you insert and to auto-inserted TOCs.

1. Go to **WP Admin > WPWing > TOC Block**.
2. Scroll down to **New block defaults** and configure your preferred title, heading level range, collapsible behavior, **List style**, **Thresholds and filtering**, and **Links**.

![New block defaults settings including List style and Thresholds and filtering](screenshots/admin-settings-block-defaults.png)

3. Scroll further to configure **Scrolling** (Scrollspy, Sticky / Floating TOC, Smooth scroll, and Scroll offset) and **Accessibility and SEO** (Hide title, heading count badge, estimated reading time, and search snippets).
4. Click **Save Changes**.

![Scrolling, Accessibility and SEO, and Save Changes button on the TOC Block settings page](screenshots/admin-settings-scrolling-seo.png)

---

### 4. Customize the Title, Heading Levels, Badges, and Excluded Headings

You can fine-tune the content of any individual **Table Of Contents** block right inside the editor:

1. Open your post or page and click the **Table Of Contents** block.
2. In the right-hand **Block** sidebar, open the **Content** panel.
3. Adjust any of the following options:
   - **Custom Title:** Enter your own heading text (leave empty to use the default `Table of Contents`).
   - **Hide TOC Title:** Toggle **ON** if you want to hide the built-in title and place your own Heading block above the TOC.
   - **Minimum Level / Maximum Level:** Choose the shallowest (`H2` to `H6`) and deepest (`H6` down to `H2`) heading levels to include.
   - **Minimum headings to show TOC:** Drag the slider (`1` to `10`) to hide the TOC when a post has fewer headings than your chosen number.
   - **Show heading count:** Toggle **ON** to display a badge such as `5 headings` next to the title.
   - **Show reading time:** Toggle **ON** to display an estimated reading time badge (such as `3 min read`) next to the title, then adjust **Reading speed (words per minute)** (`50` to `500`, default `200`).
   - **Exclude headings:** Enter comma-separated keywords (for example, `FAQ, Related Posts`). Any heading containing one of those words is skipped.
4. Click **Save** or **Publish**.

![Block inspector Content panel in the WordPress Block Editor](screenshots/block-inspector-content.png)

**Tip - Exclude a single specific heading:** Click any individual **Heading** block in your post, open **Block > Advanced > Additional CSS class(es)** in the right sidebar, and type `wpwing-toc-hidden`. That heading will be left out of the TOC without affecting other headings.

**Tip - Use a custom anchor link:** Click any **Heading** block, open **Block > Advanced > HTML anchor**, and type your own anchor slug. The TOC will automatically use your custom anchor.

---

### 5. Change the Visual Style, Numbering, or Make the TOC Collapsible

To control how the TOC looks and whether readers can collapse it:

1. Select your **Table Of Contents** block in the editor.
2. Open the **Display** panel in the right-hand **Block** sidebar.
3. Choose from these options:
   - **Style:** Pick **Default**, **Boxed**, **Minimalist**, **Modern Card**, or **Dark Mode**.
   - **Collapsible:** Toggle **ON** so readers can expand or collapse the TOC list. When enabled, two additional controls appear:
     - **Collapse mode:** Choose **JavaScript toggle** (button with animated arrow) or **Native HTML (zero JavaScript)** (uses the browser's built-in expandable box with zero JavaScript).
     - **Collapsed by default:** Toggle **ON** to start with the list hidden until the reader clicks to open it.
   - **List style:** Choose **Bulleted**, **Numbered**, **Hierarchical (1.1, 1.1.1)**, **Roman numerals (I, II, III)**, **Alphabet (A, B, C)**, or **Zero-padded (01, 02, 03)**.
   - **Flat list (no indent):** Toggle **ON** to remove bullet points and left indentation from the top level.
4. Click **Save** or **Publish**.

![Block inspector Display panel in the WordPress Block Editor](screenshots/block-inspector-display.png)

You can also customize colors directly using the native **Styles** tab (half-circle icon) in the Block sidebar, or wrap the TOC inside a WordPress **Group** block with your own background color, padding, and border radius:

![Numbered Table of Contents output on the frontend](screenshots/frontend-numbered-toc.png)

![Collapsible flat-list Table of Contents with toggle button on the frontend](screenshots/frontend-collapsible-toc.png)

![Table of Contents wrapped in a Group block with background color and padding](screenshots/frontend-styled-toc.png)

---

### 6. Configure Back to Top, Copy Link, Smooth Scroll, Scrollspy, Sticky TOC, and SEO

To enhance reader navigation and search engine behavior on an individual block:

1. Select your **Table Of Contents** block in the editor.
2. Open the **Links & Behavior** panel in the right-hand **Block** sidebar.
3. Toggle any of the following options:
   - **Show "Back to top" link:** Adds a `Back to top` link directly below the TOC.
   - **Add per-section back to top links:** Adds a `Back to top` link after each heading in your post.
   - **Copy link button on hover:** Shows a link icon beside each TOC entry on hover so readers can copy a direct link to that section.
   - **Enable smooth scrolling:** Smoothly animates the scroll when a reader clicks a TOC link.
   - **Scroll offset (px):** Drag the slider (`0` to `300`) to add breathing room above headings when jumping from the TOC. Set this to the height of your site's fixed or sticky header so headings are never covered.
   - **Highlight active heading (Scrollspy):** Automatically highlights the section the reader is currently viewing as they scroll.
   - **Sticky / Floating TOC:** Keeps the TOC pinned to the screen while scrolling on desktop (automatically unpins on mobile screens).
   - **Hide TOC from search snippets:** Tells search engines not to pull TOC link text into your search result descriptions.
   - **Use absolute URLs:** Includes the full page URL in every TOC link instead of only `#section-name`.
4. Click **Save** or **Publish**.

![Block inspector Links and Behavior panel in the WordPress Block Editor](screenshots/block-inspector-links-behavior.png)

---

### 7. Import Settings from LuckyWP Table of Contents

If your site previously used **LuckyWP Table of Contents**, you can migrate your existing settings in one click:

1. Go to **WP Admin > WPWing > TOC Block**.
2. If LuckyWP Table of Contents settings are found in your database, an **Import settings** section appears automatically at the top of the page.
3. Click **Import from LuckyWP Table of Contents**.
4. A confirmation banner (**Settings imported from LuckyWP Table of Contents.**) appears, and your list style, custom title, minimum-headings threshold, collapsible settings, smooth scroll, scroll offset, and active auto-insert settings are copied over.

---

## Settings Reference Tables

### Global Settings Page (`WP Admin > WPWing > TOC Block`)

| Section | Option Label | Default Value | What It Does |
| --- | --- | --- | --- |
| **Auto-insert** | Enable for post types | None checked (Off) | Automatically inserts a TOC on checked public post types (attachments excluded) if the post does not already have a manual TOC block. |
| **Auto-insert** | Position | `Before the first heading` | Places the auto-inserted TOC `Before the first heading`, `After the first paragraph`, or at the `Top of the content`. |
| **Auto-insert** | Minimum headings | `2` | Skips auto-insert on posts with fewer qualifying headings than this number. |
| **New block defaults** | Custom title | Empty (`Table of Contents`) | Default title text for new TOC blocks. |
| **New block defaults** | Minimum and maximum levels | `2` and `6` | Default shallowest and deepest heading levels (`1` to `6`) included in new blocks. |
| **New block defaults** | Collapsible mode - Make new blocks collapsible | Unchecked (Off) | Enables the expand/collapse toggle on new TOC blocks. |
| **New block defaults** | Collapsible mode dropdown | `JavaScript toggle` | Chooses `JavaScript toggle` or `Native HTML (zero JavaScript)` for collapsible blocks. |
| **New block defaults** | Start collapsed | Unchecked (Off) | Starts new collapsible TOCs in the collapsed state. |
| **List style** | Style preset | `Default` | Sets the default visual preset (`Default`, `Boxed`, `Minimalist`, `Modern Card`, or `Dark Mode`). |
| **List style** | List markup | `Bulleted` | Sets default list markers to `Bulleted`, `Numbered`, or `Hierarchical (1.1, 1.1.1)`. |
| **List style** | Remove nested indentation | Unchecked (Off) | Removes bullet points and top-level indentation for a flat list look. |
| **Thresholds and filtering** | Minimum headings to show TOC | `1` | Default minimum number of qualifying headings required for a block to display. |
| **Thresholds and filtering** | Exclude headings containing | Empty | Comma-separated keywords; headings containing any listed word are skipped. |
| **Links** | Back to top - Show a back-to-top link below the TOC | Unchecked (Off) | Adds a `Back to top` link under the TOC list. |
| **Links** | Back to top - Add a back-to-top link after each heading | Unchecked (Off) | Adds a `Back to top` link after each non-excluded heading in the post body. |
| **Links** | Copy link - Show a copy-link button on each entry | Unchecked (Off) | Displays a copy-link icon next to each TOC item on hover/focus. |
| **Links** | URL format - Use absolute URLs in TOC links | Unchecked (Off) | Outputs full page URLs with anchors instead of relative `#anchor` links. |
| **Scrolling** | Highlight active heading | Unchecked (Off) | Highlights the currently visible section in the TOC as the visitor scrolls (Scrollspy). |
| **Scrolling** | Sticky / Floating TOC | Unchecked (Off) | Pins the TOC to the viewport while scrolling on screens 782px and wider. |
| **Scrolling** | Smooth scroll | Unchecked (Off) | Enables smooth scrolling when clicking TOC and back-to-top links. |
| **Scrolling** | Scroll offset | `0` px | Adds top scroll margin above headings so sticky site headers do not cover them. |
| **Accessibility and SEO** | Hide the TOC title | Unchecked (Off) | Hides the built-in TOC title heading. |
| **Accessibility and SEO** | Show a heading-count badge next to the title | Unchecked (Off) | Displays the count of visible headings next to the TOC title. |
| **Accessibility and SEO** | Show estimated reading time next to the title | Unchecked (Off) | Displays estimated reading time next to the TOC title. |
| **Accessibility and SEO** | Reading speed | `200` words per minute | Words-per-minute speed (`50` to `500`) used to calculate reading time. |
| **Accessibility and SEO** | Search snippets - Exclude TOC text from search result snippets | Unchecked (Off) | Adds `data-nosnippet="true"` to keep TOC link lists out of search engine snippets. |

### Block Inspector Controls (`Table Of Contents` Block Sidebar)

| Panel | Control Label | Default Value | What It Does |
| --- | --- | --- | --- |
| **Content** | Custom Title | Empty (`Table of Contents`) | Sets a custom title for this TOC block. |
| **Content** | Hide TOC Title | Off | Hides the TOC title heading (also hides count and reading time badges). |
| **Content** | Minimum Level | `H2 (show all)` | Shallowest heading level (`H2` to `H6`) to include. |
| **Content** | Maximum Level | `H6 (show all)` | Deepest heading level (`H6` to `H2`) to include. |
| **Content** | Minimum headings to show TOC | `1` | Hides the TOC on the frontend if fewer qualifying headings exist (`1` to `10`). |
| **Content** | Show heading count | Off | Displays a heading count badge next to the title. |
| **Content** | Show reading time | Off | Displays estimated reading time next to the title. |
| **Content** | Reading speed (words per minute) | `200` | Shown when **Show reading time** is ON; sets words per minute (`50` to `500`). |
| **Content** | Exclude headings | Empty | Comma-separated keywords to exclude matching headings from the TOC. |
| **Display** | Style | `Default` | Visual preset: `Default`, `Boxed`, `Minimalist`, `Modern Card`, or `Dark Mode`. |
| **Display** | Collapsible | Off | Lets readers expand and collapse the TOC list. |
| **Display** | Collapse mode | `JavaScript toggle` | Shown when **Collapsible** is ON; chooses `JavaScript toggle` or `Native HTML (zero JavaScript)`. |
| **Display** | Collapsed by default | Off | Shown when **Collapsible** is ON; starts the TOC collapsed. |
| **Display** | List style | `Bulleted` | Chooses `Bulleted`, `Numbered`, `Hierarchical (1.1, 1.1.1)`, `Roman numerals (I, II, III)`, `Alphabet (A, B, C)`, or `Zero-padded (01, 02, 03)`. |
| **Display** | Flat list (no indent) | Off | Removes bullets and indentation on the first level. |
| **Links & Behavior** | Show "Back to top" link | Off | Adds a `Back to top` link below the TOC. |
| **Links & Behavior** | Add per-section back to top links | Off | Adds a `Back to top` link after each heading in the post. |
| **Links & Behavior** | Copy link button on hover | Off | Shows a copy-to-clipboard button beside each TOC link on hover/focus. |
| **Links & Behavior** | Enable smooth scrolling | Off | Adds smooth scrolling for anchor links. |
| **Links & Behavior** | Scroll offset (px) | `0` | Adds top offset (`0` to `300` px) above headings so fixed headers do not overlap them. |
| **Links & Behavior** | Highlight active heading (Scrollspy) | Off | Highlights the active section in the TOC while scrolling. |
| **Links & Behavior** | Sticky / Floating TOC | Off | Keeps the TOC sticky while scrolling on desktop screens. |
| **Links & Behavior** | Hide TOC from search snippets | Off | Adds `data-nosnippet="true"` to the TOC container. |
| **Links & Behavior** | Use absolute URLs | Off | Uses full permalink URLs before `#anchor` in TOC links. |
| **Block Toolbar** | Update table of contents | Action button | Refreshes the editor preview after you add or edit headings. |

---

## Common Troubleshooting & FAQs

### 1. Why is my Table of Contents not appearing on a post?
Check these four common causes:
- **No Heading blocks:** The TOC scans WordPress **Heading** blocks (`H1` to `H6`, defaulting to `H2` to `H6`). Bold paragraph text is not treated as a heading.
- **Not enough headings:** If **Minimum headings to show TOC** (or **Auto-insert > Minimum headings**) is set higher than the number of headings in the post, the TOC stays hidden.
- **Invalid level range:** If **Minimum Level** is set deeper than **Maximum Level** (for example, `H4` minimum and `H2` maximum), no headings qualify.
- **Excluded headings:** Make sure your headings are not filtered out by **Exclude headings** keywords or the `wpwing-toc-hidden` CSS class.

### 2. Why did Auto-insert skip one of my posts?
Auto-insert intentionally skips a post when any of the following is true:
- The post already contains a manually placed **Table Of Contents** block (manual placement always wins).
- The post was written without WordPress blocks (for example, Classic Editor content with no block markup).
- The post has fewer qualifying headings than the **Minimum headings** setting.
- You are viewing page 2 or later of a multi-page post (auto-insert places the TOC on page 1, with links that jump across pages).

### 3. Why are my headings hidden behind my website's sticky header when I click a TOC link?
Open your **Table Of Contents** block settings under **Links & Behavior > Scroll offset (px)** (or set it globally at **WP Admin > WPWing > TOC Block > Scrolling > Scroll offset**) and enter the height of your sticky navigation bar in pixels (for example, `80`).

### 4. Why are the heading count and reading time badges not showing?
The heading count and estimated reading time badges display next to the TOC title. If **Hide TOC Title** is toggled **ON**, the title is removed and the badges are hidden as well. Turn **Hide TOC Title** **OFF** to display the badges.

### 5. Does this plugin work with Rank Math SEO and Yoast SEO?
Yes. The plugin automatically registers itself with both **Rank Math** and **Yoast SEO**, so their built-in SEO analysis recognizes your Table of Contents block without any extra setup.
