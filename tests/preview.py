from playwright.sync_api import sync_playwright
from pathlib import Path
media=Path('com_jtforum/media')
with sync_playwright() as pw:
    browser=pw.chromium.launch(executable_path='/usr/bin/chromium')
    page=browser.new_page()
    errors=[]
    page.on('pageerror',lambda e: errors.append(str(e)))
    for width in [1343,360]:
        page.set_viewport_size({'width':width,'height':580})
        for area in ['jtforum-meta','jtforum-author']:
            page.set_content(f'''<!doctype html><style>body{{margin:0}}main{{transform:translateZ(0);height:2200px}}
            [role=tooltip]{{position:absolute;transform:translateY(-100%);margin-top:-1rem;box-shadow:0 0 10px black}}</style>
            <main class="jtforum-frontend"><div class="{area}" style="position:absolute;right:20px;top:100px">
            <span class="jt-byline"><a class="jt-member-name" href="#profile">Cüneyt</a><span class="jt-member-preview" hidden><b>Cüneyt</b><small>Member since 15 December 2026</small></span></span></div></main>''')
            page.add_style_tag(path=str(media/'css/frontend.css'))
            page.add_script_tag(path=str(media/'js/navigation.js'),type='module')
            page.wait_for_timeout(100)
            assert not errors,errors
            link=page.locator('.jt-member-name')
            box=page.locator('.jt-member-preview')
            for y,offset in [(0,100),(810,280),(1620,515)]:
                page.mouse.move(1,1)
                page.evaluate('([y,offset])=>{document.querySelector("main>div").style.top=(y+offset)+"px";scrollTo(0,y)}',[y,offset])
                link.hover()
                page.wait_for_timeout(300)
                a=link.bounding_box()
                b=box.bounding_box()
                assert b and b['x']>=0 and b['x']+b['width']<=width and b['y']>=0 and b['y']+b['height']<=580,(a,b,errors)
                gap=max(a['y']-b['y']-b['height'],b['y']-a['y']-a['height'])
                assert abs(gap-8)<1,(a,b,gap)
                print(width,area,y,round(gap,1))
                if y==810:
                    page.evaluate('scrollBy(0,5)')
                    page.wait_for_timeout(80)
                    assert abs(box.bounding_box()['y']-b['y']+5)<1
                    page.mouse.move(b['x']+10,b['y']+10)
                    page.wait_for_timeout(210)
                    assert box.is_visible()
                page.keyboard.press('Escape')
                assert box.is_hidden()
    browser.close()
