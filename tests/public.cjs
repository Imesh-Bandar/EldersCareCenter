// Run against a local seeded installation. The inbox test creates one labelled message.
const { chromium } = require('playwright-core');
const assert = require('node:assert/strict');
const base = 'http://localhost:8888/suwasewana/public/';
(async () => {
    const browser = await chromium.launch({ channel: 'chrome' });
    const p = await browser.newPage();
    const errors = [];
    p.setDefaultTimeout(5000);
    p.on('pageerror', error => errors.push(error.message));
    p.on('response', r => { if (r.status() >= 400) errors.push(r.url()); });
    const find = selector => p.locator(selector);
    const fill = (key, value) => find('[name="' + key + '"]').fill(value);
    const visit = async slug => {
        const link = find('#navigation a[href="?page=' + slug + '"]');
        if (!(await link.isVisible())) await find('.menu').click();
        await link.click();
        await find('h1').waitFor();
        assert(p.url().endsWith('page=' + slug));
        assert.equal(await find('#navigation [aria-current=page]').count(), 1);
    };
    const login = async role => {
        await fill('email', role + '@suwasewana.test');
        await fill('password','12345678');
        await find('button[value=login]').click();
    };
    try {
        await p.goto(base);
        for (const width of [1366, 1024, 768, 390, 320]) {
            await p.setViewportSize({width, height:850});
            for (const slug of ['about','services','caregivers','faq','contact']) {
                await visit(slug);
                await p.evaluate(async () => {
                    await document.fonts.ready;
                    await Promise.all([...document.images].map(i => i.decode()));
                });
                assert(await p.evaluate(() => document.documentElement.scrollWidth <= innerWidth), slug+' '+width);
                if (width === 1366 || width === 390) {
                    await p.waitForTimeout(500);
                    await p.screenshot({path:'public-'+slug+width+'.png'});
                }
            }
            console.log('Navigation, images and widths passed at',width);
        }
        await visit('faq');
        await find('#faq-search').fill('reschedule');
        assert.equal(await find('details:visible').count(),1);
        await find('details:visible summary').press('Enter');
        await find('details[open] p').waitFor();
        await find('details:visible summary').click();
        await find('details[open]').waitFor({state:'detached'});
        await find('#faq-search').fill('zzzz');
        await find('.no-results').waitFor();
        await visit('services');
        await find('#service-search').fill('Recovery');
        assert.equal(await find('.offering:visible').count(),1);
        await find('.offering:visible .faces').click();
        await find('.chips [data-filter="3"][aria-pressed=true]').waitFor();
        assert.equal(await find('.staff:visible').count(),1);
        await find('.staff:visible a:visible').first().click();
        await login('family');
        await find('#service').waitFor();
        assert.equal(await find('#service').inputValue(),'3');
        assert((await find('[name=slot] option').allTextContents()).slice(1).every(t => t.includes('Dev Kumar')));
        await p.getByText('Show all caregivers',{exact:false}).click();
        await p.goto(base+'?page=dashboard&area=inbox');
        assert.equal(await find('h2').filter({hasText:'Contact messages'}).count(),0);
        await find('[value=logout]').click();
        console.log('FAQ, filters and booking handoff passed');
        await visit('contact');
        const name = 'PublicQA'+Date.now();
        console.log(name);
        await fill('name',name);
        await fill('email','qa-public@example.test');
        await find('select[name=topic]').selectOption('Availability');
        await fill('message','   ');
        await find('[value=enquire]').click();
        await find('[role=alert]').waitFor();
        await fill('message','Question about a visit <strong>Test</strong>');
        await find('[value=enquire]').click();
        await find('.success').waitFor();
        await p.reload();
        assert.equal(await find('.success').count(),0);
        await p.goto(base+'?page=dashboard&area=inbox');
        await login('admin');
        await p.locator('nav').getByText('Inbox').click();
        const item=find('article.visit').filter({hasText:name});
        await item.locator('summary').click();
        assert((await item.locator('p').innerText()).includes('<strong>Test</strong>'));
        await item.locator('button[value=review]').click();
        await item.getByText('Reviewed',{exact:true}).waitFor();
        assert.deepEqual(errors,[]);
        console.log('Contact validation, storage, access, escaping and review passed');
    } catch (e) {
        console.log(p.url(),errors,(await p.locator('body').innerText()).slice(0,380));
        throw e;
    } finally {await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1});
