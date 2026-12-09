import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { chromium } from '@playwright/test';

const __filename = fileURLToPath( import.meta.url );
const __dirname = path.dirname( __filename );

const BASE_URL = process.env.WP_BASE_URL || process.env.WPWING_TOC_BASE_URL || 'https://toc.local';
const ADMIN_USER = process.env.WP_ADMIN_USER || 'admin';
const ADMIN_PASS = process.env.WP_ADMIN_PASS || 'password';

const REPO_ROOT = path.resolve( __dirname, '..' );
const OUT_DIR = path.join( REPO_ROOT, 'docs', 'screenshots' );
const VIEWPORT = { width: 1280, height: 800 };

function shotPath( filename ) {
	return path.join( OUT_DIR, filename );
}

async function login( page ) {
	await page.goto( `${ BASE_URL }/wp-login.php` );
	if ( page.url().includes( 'wp-login.php' ) ) {
		await page.fill( '#user_login', ADMIN_USER );
		await page.fill( '#user_pass', ADMIN_PASS );
		await page.click( '#wp-submit' );
		await page.waitForURL( /wp-admin/ );
	}
}

async function getItem( page, type, slug ) {
	const res = await page.request.get(
		`${ BASE_URL }/?rest_route=/wp/v2/${ type }&slug=${ slug }`
	);
	const [ item ] = await res.json();
	if ( ! item ) {
		throw new Error(
			`No published ${ type } found with slug "${ slug }". Run "make dev" first.`
		);
	}
	return item;
}

async function dismissWelcomeGuide( page ) {
	const modal = page.locator( '.components-modal__screen-overlay' );
	try {
		await modal.waitFor( { state: 'visible', timeout: 3000 } );
		await page.keyboard.press( 'Escape' );
		await modal.waitFor( { state: 'hidden', timeout: 3000 } );
	} catch {
		// Welcome guide already dismissed.
	}
}

async function hideAdminNotices( page ) {
	await page.addStyleTag( {
		content:
			'#wpbody-content .notice, #wpbody-content .updated, #wpbody-content .error, .update-nag { display: none !important; }',
	} );
}

async function openDemoEditorAndSelectToc( page ) {
	const item = await getItem( page, 'pages', 'wpwing-toc-demo' );
	await page.goto(
		`${ BASE_URL }/wp-admin/post.php?post=${ item.id }&action=edit`
	);
	await dismissWelcomeGuide( page );

	const frame = page.frameLocator( 'iframe[name="editor-canvas"]' );
	const block = frame.locator( '[data-type="wpwing/toc"]' ).first();
	await block.waitFor( { state: 'visible' } );
	await block.click();
	await frame
		.locator( '[data-type="wpwing/toc"].is-selected' )
		.first()
		.waitFor( { state: 'visible' } );

	const sidebar = page.locator( '.interface-interface-skeleton__sidebar' );
	await sidebar.waitFor( { state: 'visible' } );
	await sidebar
		.locator( 'button.components-panel__body-toggle:has-text("Content")' )
		.first()
		.waitFor( { state: 'visible' } );

	return { frame, block, sidebar };
}

async function toggleInspectorPanel( sidebar, panelTitle, shouldBeOpen ) {
	const button = sidebar
		.locator( `button.components-panel__body-toggle:has-text("${ panelTitle }")` )
		.first();
	await button.waitFor( { state: 'visible' } );
	const isExpanded = ( await button.getAttribute( 'aria-expanded' ) ) === 'true';
	if ( isExpanded !== shouldBeOpen ) {
		await button.click();
	}
}

async function main() {
	fs.mkdirSync( OUT_DIR, { recursive: true } );

	const browser = await chromium.launch();
	const adminContext = await browser.newContext( {
		viewport: VIEWPORT,
		deviceScaleFactor: 2,
		ignoreHTTPSErrors: true,
	} );
	const frontContext = await browser.newContext( {
		viewport: VIEWPORT,
		deviceScaleFactor: 2,
		ignoreHTTPSErrors: true,
	} );

	const adminPage = await adminContext.newPage();
	const frontPage = await frontContext.newPage();

	await login( adminPage );

	// 1. Admin Settings - Auto-insert & top of New block defaults
	console.log( 'Capturing admin-settings-auto-insert.png...' );
	await adminPage.goto( `${ BASE_URL }/wp-admin/admin.php?page=wpwing-toc` );
	await adminPage.locator( 'h2:has-text("Auto-insert")' ).waitFor();
	await hideAdminNotices( adminPage );
	await adminPage.screenshot( {
		path: shotPath( 'admin-settings-auto-insert.png' ),
	} );

	// 2. Admin Settings - New block defaults (List style, Thresholds and filtering, Links)
	console.log( 'Capturing admin-settings-block-defaults.png...' );
	await adminPage.evaluate( () => {
		const el = Array.from( document.querySelectorAll( 'h2' ) ).find( ( h ) =>
			h.textContent.includes( 'New block defaults' )
		);
		if ( el ) {
			const top = el.getBoundingClientRect().top + window.scrollY - 48;
			window.scrollTo( 0, top );
		}
	} );
	await adminPage.screenshot( {
		path: shotPath( 'admin-settings-block-defaults.png' ),
	} );

	// 3. Admin Settings - Scrolling, Accessibility and SEO, and Save Changes
	console.log( 'Capturing admin-settings-scrolling-seo.png...' );
	await adminPage.evaluate( () => {
		window.scrollTo( 0, document.body.scrollHeight );
	} );
	await adminPage.screenshot( {
		path: shotPath( 'admin-settings-scrolling-seo.png' ),
	} );

	// 4. Block Inserter searching for Table Of Contents
	console.log( 'Capturing block-inserter.png...' );
	const demoPage = await getItem( adminPage, 'pages', 'wpwing-toc-demo' );
	await adminPage.goto(
		`${ BASE_URL }/wp-admin/post.php?post=${ demoPage.id }&action=edit`
	);
	await dismissWelcomeGuide( adminPage );
	await adminPage.locator( 'button[aria-label="Block Inserter"]' ).click();
	const search = adminPage.locator(
		'.block-editor-inserter__search input[type="search"]'
	);
	await search.waitFor( { state: 'visible' } );
	await search.fill( 'toc' );
	await adminPage.waitForFunction( () => {
		const items = Array.from(
			document.querySelectorAll( '.block-editor-block-types-list__item' )
		);
		const has = ( name ) =>
			items.some( ( el ) =>
				el.classList.contains( `editor-block-list-item-${ name }` )
			);
		return has( 'wpwing-toc' ) && ! has( 'paragraph' );
	} );
	await adminPage.screenshot( {
		path: shotPath( 'block-inserter.png' ),
	} );

	// 5. Block Inspector - Content panel
	console.log( 'Capturing block-inspector-content.png...' );
	const { sidebar } = await openDemoEditorAndSelectToc( adminPage );
	await toggleInspectorPanel( sidebar, 'Content', true );
	await toggleInspectorPanel( sidebar, 'Display', false );
	await toggleInspectorPanel( sidebar, 'Links & Behavior', false );
	await adminPage.screenshot( {
		path: shotPath( 'block-inspector-content.png' ),
	} );

	// 6. Block Inspector - Display panel
	console.log( 'Capturing block-inspector-display.png...' );
	await toggleInspectorPanel( sidebar, 'Content', false );
	await toggleInspectorPanel( sidebar, 'Display', true );
	await toggleInspectorPanel( sidebar, 'Links & Behavior', false );
	await adminPage.screenshot( {
		path: shotPath( 'block-inspector-display.png' ),
	} );

	// 7. Block Inspector - Links & Behavior panel
	console.log( 'Capturing block-inspector-links-behavior.png...' );
	await toggleInspectorPanel( sidebar, 'Content', false );
	await toggleInspectorPanel( sidebar, 'Display', false );
	await toggleInspectorPanel( sidebar, 'Links & Behavior', true );
	await adminPage.screenshot( {
		path: shotPath( 'block-inspector-links-behavior.png' ),
	} );

	// 8. Frontend - Default TOC
	console.log( 'Capturing frontend-default-toc.png...' );
	await frontPage.goto( demoPage.link );
	await frontPage.locator( '.wp-block-wpwing-toc' ).first().waitFor();
	await frontPage.screenshot( {
		path: shotPath( 'frontend-default-toc.png' ),
	} );

	// 9. Frontend - Numbered TOC with Back to top link
	console.log( 'Capturing frontend-numbered-toc.png...' );
	const fieldGuide = await getItem( frontPage, 'posts', 'wpwing-toc-field-guide' );
	await frontPage.goto( fieldGuide.link );
	await frontPage.locator( '.wp-block-wpwing-toc' ).first().waitFor();
	await frontPage.screenshot( {
		path: shotPath( 'frontend-numbered-toc.png' ),
	} );

	// 10. Frontend - Collapsible TOC (expanded with toggle button)
	console.log( 'Capturing frontend-collapsible-toc.png...' );
	const perfPost = await getItem( frontPage, 'posts', 'wpwing-toc-performance' );
	await frontPage.goto( perfPost.link );
	await frontPage.locator( '.wpwing-toc--collapsible' ).first().waitFor();
	await frontPage.screenshot( {
		path: shotPath( 'frontend-collapsible-toc.png' ),
	} );

	// 11. Frontend - Styled TOC inside Group block
	console.log( 'Capturing frontend-styled-toc.png...' );
	const styledPage = await getItem( frontPage, 'pages', 'wpwing-toc-styled' );
	await frontPage.goto( styledPage.link );
	await frontPage.locator( '.wp-block-group.has-background' ).first().waitFor();
	await frontPage.screenshot( {
		path: shotPath( 'frontend-styled-toc.png' ),
	} );

	await browser.close();
	console.log( `\nSaved documentation screenshots to ${ OUT_DIR }` );
}

main().catch( ( err ) => {
	console.error( 'Screenshot capture failed:', err );
	process.exit( 1 );
} );
