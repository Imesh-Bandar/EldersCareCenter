const { chromium } = require('playwright-core');
const assert = require('node:assert/strict');
const path = require('node:path');
const base = 'http://localhost:8888/suwasewana/public/';
const key = 'studio-' + Date.now();
console.log(key);
(async () => {
    const browser = await chromium.launch({channel:'chrome'});
    const page = await browser.newPage({viewport:{width:1366,height:850}});
    const guest = await browser.newPage();
    const errors = [];
    for (const tab of [page, guest]) {
        tab.setDefaultTimeout(12000);
        tab.on('pageerror', e=>errors.push(e.message));
    }
    page.on('dialog', d=>d.accept());
    const field = name=>page.locator('[name="'+name+'"]').first();
    const fill = (name,value)=>field(name).fill(value);
    const row = label=>page.locator('tbody tr').filter({hasText:label});
    const tab = label=>page.locator('.studio-nav').getByText(label,{exact:true}).click();
    const create = async label=>{
        await tab(label);
        await page.locator('.heading .btn').click();
    };
    const save = async()=>{
        await page.locator('[value=save]').click();
        await page.getByText('Changes saved.').waitFor();
    };
    const edit = label=>row(label).getByText('Edit').click();
    const remove = async (name,label)=>{
        await tab(name);
        await row(label).getByText('Delete').click();
        await page.getByText('Record deleted.').waitFor();
        assert.equal(await row(label).count(),0);
    };
    const mobile = async()=>{
        await page.setViewportSize({width:360,height:800});
        await page.waitForTimeout(250);
        assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
        await page.setViewportSize({width:1366,height:850});
    };
    try {
        await guest.goto(base+'?page=dashboard&area=cms');
        await guest.locator('button[value=login]').waitFor();
        await page.goto(base+'?page=login');
        await fill('email','admin@suwasewana.test'); await fill('password','12345678');
        await page.locator('button[value=login]').click();
        await page.locator('nav').getByText('Website studio').click();
        await mobile();
        await page.waitForTimeout(300);
        await page.screenshot({path:'studio.png'});
        await create('Media');
        await fill('title',key); await fill('alt_text','Demo');
        await field('photo').setInputFiles(path.resolve(__dirname,'../public/assets/1559839734-2b71ea197ec2.jpg'));
        await save();
        await edit(key);
        await fill('alt_text','Studio test photo');
        await field('photo').setInputFiles(path.resolve(__dirname,'../public/assets/1594824476967-48c8b964273f.jpg'));
        await save();
        await create('Pages');
        await mobile();
        await fill('label',key);await fill('slug',key);await fill('heading','Draft heading');
        await field('published').uncheck();
        await field('media_id').selectOption({label:key});
        await save();
        assert.equal((await guest.goto(base+'?page='+key)).status(),404);
        await edit(key);await fill('heading','Published heading');await field('published').check();await save();
        await guest.goto(base);
        await guest.locator('nav').getByText(key).click();
        await guest.getByText('Published heading').waitFor();
        assert(await guest.getByAltText('Studio test photo').evaluate(i=>i.complete && i.naturalWidth>0));
        await tab('Media');await row(key).getByText('Delete').click();
        await page.getByText(/image is in use/).waitFor();
        console.log('Page lifecycle, draft isolation and image protection passed');
        await create('Content blocks');await field('page_id').selectOption({label:key});
        await fill('heading',key);await fill('body','First text');await save();
        await edit(key);await fill('body','Safe <strong>text</strong>');
        await fill('destination','?page=faq');await fill('link_label','Show answers');await save();
        await guest.reload();await guest.getByText('Safe <strong>text</strong>').waitFor();
        await guest.getByText('Show answers',{exact:false}).click();
        await create('FAQs');await fill('question',key);await fill('category','Test');await fill('answer','First answer');await save();
        await edit(key);await fill('answer','Second answer');await save();
        await guest.reload();await guest.locator('summary').filter({hasText:key}).click();await guest.getByText('Second answer').waitFor();
        await create('Contact details');await fill('label',key);await field('kind').selectOption('Email');
        await fill('detail','first@example.test');await save();
        await edit(key);await fill('detail','second@example.test');await save();
        await guest.goto(base+'?page=contact');
        await guest.locator('main a[href="mailto:second@example.test"]').waitFor();
        for(const name of ['Contact details','FAQs','Content blocks','Pages','Media']) await remove(name,key);
        assert.equal((await guest.goto(base+'?page='+key)).status(),404);
        assert.deepEqual(errors,[]);
        console.log('Content blocks, FAQ, contacts, escaped rendering and all deletes passed');
    } catch(e) {
        console.error(page.url(),(await page.locator('body').innerText()).slice(0,480),errors);throw e;
    } finally {await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1});

