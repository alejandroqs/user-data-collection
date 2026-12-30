/** Real isolated WordPress only; launched by upgrade-package.py --browser. */
const {chromium} = require('playwright');
const path = require('node:path');
const os = require('node:os');
(async function () {
    const [origin, pageId] = process.argv.slice(2);
    if (!/^http:\/\/127\.0\.0\.1:\d+$/.test(origin)) throw new Error('Only an isolated loopback site is allowed');
    const browser = await chromium.launch({channel:'msedge',headless:true});
    try {
        const admin = await browser.newPage();
        await admin.goto(origin+'/wp-login.php');
        await admin.locator('#user_login').fill('synthetic_admin');
        await admin.locator('#user_pass').fill('synthetic-local-only-password');
        await Promise.all([admin.waitForNavigation(),admin.locator('#wp-submit').click()]);
        await admin.goto(origin+'/wp-admin/admin.php?page=udc-settings&tab=general');
        if (await admin.locator('.udc-media-setting').count() !== 5) throw new Error('General settings must contain five language selectors');
        await admin.locator('.udc-media-select').first().click();
        await admin.locator('.media-modal').waitFor();
        const libraryTab=admin.getByRole('tab',{name:'Media Library',exact:true});
        if (await libraryTab.count()) await libraryTab.click();
        await admin.locator('.media-modal .attachment').first().click();
        await admin.locator('.media-modal .media-button-select').click();
        await Promise.all([admin.waitForNavigation(),admin.locator('form').filter({has:admin.locator('[name=udc_guardian_document_fr]')}).locator('#submit').click()]);
        if (!(await admin.locator('[name=udc_guardian_document_fr]').inputValue()).match(/^[1-9]\d*$/)) throw new Error('Native media selection did not persist');
        await admin.screenshot({path:path.join(os.tmpdir(),'udc-general-native.png'),fullPage:true});
        console.log('PASS: Real WordPress General settings, media modal and Settings API save');
        const context=await browser.newContext();
        const page=await context.newPage();
        const errors=[]; page.on('pageerror',error=>errors.push(error.message));

        // Send through real admin-post handlers, with JS disabled in the anonymous context.
        const noScript = await browser.newContext({javaScriptEnabled:false});
        const plain = await noScript.newPage();
        for (const client of [plain, admin]) {
            for (const selector of ['.udc-form','.udc-piercing-form']) {
                await client.goto(origin+'/?page_id='+pageId);
                const form=client.locator(selector);
                const trap=form.locator('[name=udc_contact_reference]');
                if (await trap.count()!==1 || await trap.isVisible() || !(await trap.isEnabled())) throw new Error('Native trap visibility/enabled state failed');
                for (const [field,value] of Object.entries({last_name:'Synthetic',first_name:'Honeypot',dob:'1990-01-01',phone:'5550100',appointment_date:'2026-11-01',appointment_time:'12:30',piercing_location:'Synthetic service'})) await form.locator('[name=udc_'+field+']').fill(value);
                for (const select of await form.locator('select[name^=udc_health_]').all()) await select.selectOption('2');
                if (selector.includes('piercing')) await form.locator('[name=udc_piercing_category]').selectOption('oral');
                for (const checkbox of await form.locator('input[type=checkbox][required]').all()) await checkbox.check();
                // Use FormData via DOM inspection even when page scripts are disabled.
                const body=await form.evaluate(el=>Object.fromEntries(new FormData(el)));
                if (body.udc_contact_reference!=='') throw new Error('Native FormData trap must start empty');
                const endpoint=await form.getAttribute('action');
                for (const value of ['bot',' ','0','<b></b>','\\\\']) {
                    const rejected=await client.request.post(endpoint,{form:{...body,udc_contact_reference:value}});
                    if (!rejected.url().includes('status=error')) throw new Error('Native filled trap did not reject');
                }
                const invalid=await client.request.post(endpoint,{form:{...body,udc_contact_reference:'bot',udc_form_nonce:'wrong'}});
                if (invalid.status()!==403) throw new Error('Native invalid nonce did not reject first');
                // Missing stays compatible for anonymous old pages; authenticated sends empty.
                if (client===plain) delete body.udc_contact_reference;
                const accepted=await client.request.post(endpoint,{form:body});
                if (!accepted.url().includes('status=success')) throw new Error('Native legitimate trap request failed');
                await client.goto(accepted.url());
                const notice=client.locator(selector+' .udc-result--success');
                if (!(await notice.isVisible()) || !(await notice.evaluate(el=>el.previousElementSibling.tagName==='H2'))) throw new Error('Native success notice is missing or misplaced');
                const rejected=await client.request.post(endpoint,{form:{...body,udc_contact_reference:'bot'}});
                await client.goto(rejected.url());
                if (!(await client.locator(selector+' .udc-result--error').isVisible())) throw new Error('Native generic error notice missing');
                const noticeColors=await client.locator(selector+' .udc-result--error').evaluate(el=>({color:getComputedStyle(el).color,background:getComputedStyle(el).backgroundColor}));
                if (noticeColors.color!=='rgb(88, 21, 28)' || noticeColors.background!=='rgb(248, 215, 218)') throw new Error('Native error colors failed');
            }
        }
        await noScript.close();
        console.log('PASS: Native anonymous/no-JS and authenticated submissions, trap rejections, nonce precedence and success/error notices');
        for (const selector of ['.udc-form','.udc-piercing-form']) {
            await page.goto(origin+'/?page_id='+pageId);
            const form=page.locator(selector);
            for (const [field,value] of Object.entries({last_name:'Synthetic',first_name:'Browser',dob:'2010-01-01',phone:'5550100',appointment_date:'2026-11-01',appointment_time:'12:30',piercing_location:'Synthetic service'})) await form.locator('[name=udc_'+field+']').fill(value);
            for (const select of await form.locator('select[name^=udc_health_]').all()) await select.selectOption('2');
            if (selector.includes('piercing')) await form.locator('[name=udc_piercing_category]').selectOption('oral');
            for (const checkbox of await form.locator('input[type=checkbox][required]').all()) await checkbox.check();
            await form.locator('[name=udc_dob]').dispatchEvent('change');
            if (await form.evaluate(el=>el.checkValidity())) throw new Error('Native minor passed without declaration');
            const errorGap=await form.evaluate(el=>el.querySelector('.udc-minor').nextElementSibling.getBoundingClientRect().top-el.querySelector('.udc-minor-error').getBoundingClientRect().bottom);
            if(errorGap<23.9) throw new Error('Minor error lacks separation before the health heading: '+errorGap);
            if (await form.locator('button[type=submit]').isDisabled()) throw new Error('Native rejection left submit disabled');
            await form.locator('[name=udc_minor_declared]').check();
            if (!(await form.locator('.udc-minor-notice').isVisible())) throw new Error('Native guardian notice did not expand');
            const downloading=page.waitForEvent('download');
            await form.locator('.udc-minor-notice .udc-download').click();
            const download=await downloading;
            if (download.suggestedFilename()!=='guardian-authorization-en.pdf') throw new Error('Native guardian download filename mismatch');
            const response=await page.request.get(await form.locator('.udc-download').getAttribute('href'));
            if (response.status()!==200 || response.headers()['content-type']!=='application/pdf' || response.headers()['x-content-type-options']!=='nosniff' || !(await response.body()).subarray(0,5).equals(Buffer.from('%PDF-'))) throw new Error('Native document response is invalid');
            await Promise.all([page.waitForNavigation(),form.locator('button[type=submit]').click()]);
            if (!page.url().includes('status=success')) throw new Error('Native form was not saved: '+page.url());
            console.log('PASS: Native anonymous '+selector+' minor validation, original document download and submission');
        }
        if (errors.length) throw new Error(errors.join('\n'));
        for(const slug of ['udc-submissions','udc-piercings']) {
            for (const filter of ['upcoming', 'past']) {
                await admin.goto(origin+'/wp-admin/admin.php?page='+slug+'&appt_filter='+filter);
                if (!(await admin.locator('#udc-filter thead th.column-created_at').evaluate(el=>el.classList.contains('sorted')&&el.classList.contains('desc')))) throw new Error('Default sort marker missing in '+filter);
            }
            await admin.goto(origin+'/wp-admin/admin.php?page='+slug+'&appt_filter=past');
            const headers=admin.locator('#udc-filter thead th');
            if(await headers.count()!==9 || (await headers.first().locator('a > span').first().innerText()).trim()!=='Full name' || (await headers.nth(3).locator('a > span').first().innerText()).trim()!=='Appt Date' || (await headers.last().innerText()).trim()!=='Actions' || (await headers.nth(5).innerText()).trim()!=='Good Health' || (await headers.nth(6).innerText()).trim()!=='Allergies' || (await headers.nth(7).innerText()).trim()!=='Is a minor') throw new Error('Native table does not have the approved nine-column order');
            if(!(await admin.locator('#udc-filter thead th.column-created_at').evaluate(el=>el.classList.contains('sorted')&&el.classList.contains('desc')))) throw new Error('Native table default submission-date sort lacks the descending marker');
            for (const [requested, column] of [['last_name','full_name'], ['first_name','full_name'], ['appointment_date','appointment_date']]) {
                for (const direction of ['asc', 'desc']) {
                    await admin.goto(origin+'/wp-admin/admin.php?page='+slug+'&appt_filter=past&orderby='+requested+'&order='+direction);
                    const heading=admin.locator('#udc-filter thead th.column-'+column);
                    if (await heading.getAttribute('aria-sort') !== (direction==='asc'?'ascending':'descending')) throw new Error('Composite sort marker mismatch: '+requested);
                    await Promise.all([admin.waitForNavigation(),heading.locator('a').click()]);
                    const params=new URL(admin.url()).searchParams;
                    if (params.get('orderby') !== (requested==='first_name'?'last_name':requested) || params.get('order') !== (direction==='asc'?'desc':'asc')) throw new Error('Composite sort click mismatch: '+requested);
                }
            }
            for(const direction of ['asc','desc']) {
                await admin.goto(origin+'/wp-admin/admin.php?page='+slug+'&orderby=created_at&order='+direction);
                const heading=admin.locator('#udc-filter thead th.column-created_at');
                if(await heading.getAttribute('aria-sort')!==(direction==='asc'?'ascending':'descending')) throw new Error('Effective aria-sort mismatch');
                const link=heading.locator('a');
                for(const state of ['rest','hover','focus']) {
                    if(state==='hover') await link.hover();
                    if(state==='focus') await link.focus();
                    const colors=await heading.evaluate((el,dir)=>['asc','desc'].map(d=>getComputedStyle(el.querySelector('.sorting-indicator.'+d),'::before').color),direction);
                    if(colors[direction==='asc'?0:1]!=='rgb(29, 35, 39)' || colors[direction==='asc'?1:0]!=='rgb(167, 170, 173)') throw new Error('Wrong sort indicator '+direction+' '+state+': '+colors);
                }
                await Promise.all([admin.waitForNavigation(),link.click()]);
                if(new URL(admin.url()).searchParams.get('order')!==(direction==='asc'?'desc':'asc')) throw new Error('Sort click did not reverse direction');
            }
            await admin.emulateMedia({forcedColors:'active'});
            for(const direction of ['asc','desc']) {
                await admin.goto(origin+'/wp-admin/admin.php?page='+slug+'&orderby=created_at&order='+direction);
                const heading=admin.locator('#udc-filter thead th.column-created_at');
                const link=heading.locator('a');
                for(const state of ['rest','hover','focus']) {
                    if(state==='hover') await link.hover();
                    if(state==='focus') await link.focus();
                    if(!(await heading.locator('.sorting-indicator.'+direction).isVisible()) || await heading.locator('.sorting-indicator.'+(direction==='asc'?'desc':'asc')).isVisible()) throw new Error('Forced colors must show only the active '+direction+' indicator in '+state);
                }
            }
            await admin.emulateMedia({forcedColors:'none'});
            await admin.goto(origin+'/wp-admin/admin.php?page='+slug+'&appt_filter=past');
            const row=admin.locator('#the-list tr').filter({has:admin.locator('.udc-minority-yes')}).first();
            if ((await row.locator('.column-full_name').innerText()).trim() !== 'Browser Synthetic') throw new Error('Combined full name is incorrect');
            if (!(await row.locator('.column-appointment_date').innerText()).includes('2026-11-01 12:30:00')) throw new Error('Combined appointment date and time are incorrect');
            if(await row.locator('.udc-minority-yes').innerText()!=='Yes') throw new Error('Saved native minor lacks a Yes badge');
            for(const width of [390,782,783,840,960,1280]) {
                await admin.setViewportSize({width,height:900});
                if(width<783 && !(await row.locator('.column-full_name').isVisible())) throw new Error('Full name must be visible before expansion');
                if(width<783 && !(await row.evaluate(el=>el.classList.contains('is-expanded')))) await row.locator('.toggle-row').click();
                if(width<783 && !(await row.locator('.column-appointment_date').isVisible())) throw new Error('Appointment must be visible after expansion');
                if(width<783 && await row.locator('.toggle-row').count()!==1) throw new Error('Expected one mobile toggle');
                if(width>=783) {
                    const overlap=await row.evaluate(el=>Array.from(el.querySelectorAll('td,th')).some(cell=>cell.scrollWidth>cell.clientWidth+1));
                    if(overlap) throw new Error('Table cell content overflows at '+width+'px');
                }
                if(!(await row.locator('.udc-minority-yes').isVisible())) throw new Error('Minority badge is not accessible in native mobile row expansion');
                const details=row.locator('.column-actions a.button');
                if(await details.count()!==1 || (await details.innerText()).trim()!=='Details' || !(await details.isVisible()) || !(await details.getAttribute('href')).includes('id='+((await row.getAttribute('id')).replace('submission-row-','')))) throw new Error('Native Actions column does not contain one visible Details button');
                if(await admin.evaluate(()=>document.documentElement.scrollWidth>innerWidth)) throw new Error('Minority column introduced horizontal overflow');
                await admin.screenshot({path:path.join(os.tmpdir(),'udc-minority-'+slug+'-'+width+'.png'),fullPage:true});
            }
            const style=await row.locator('.udc-minority-yes').evaluate(el=>getComputedStyle(el).backgroundColor);
            if(style!=='rgb(166, 27, 27)') throw new Error('Minor badge is not red');
            if(slug==='udc-submissions' && await admin.locator('#the-list .udc-minority-no').count()<1) throw new Error('Legacy adult lacks its calculated No badge');
            await row.hover();
            await row.locator('a[href*="action=view"]').click();
            const dob=admin.locator('tr').filter({has:admin.getByRole('cell',{name:'2010-01-01',exact:true})});
            const minorityRow=dob.locator('xpath=following-sibling::tr[1]');
            if(!(await minorityRow.innerText()).includes('Is a minor:') || !(await minorityRow.locator('.udc-minority-yes').count())) throw new Error('Native detail minority badge is not below date of birth');
            console.log('PASS: Native '+slug+' nine columns, Details button, sort marker, red/green badges, mobile row expansion and detail placement');
        }
        await context.close();
    } finally { await browser.close(); }
}()).catch(error=>{console.error(error);process.exitCode=1;});
