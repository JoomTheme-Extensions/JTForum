"""Run against a public topic using the default RC4 options and a secure origin."""
import sys
import json
from playwright.sync_api import sync_playwright

with sync_playwright() as runtime:
    browser = runtime.chromium.launch(executable_path='/usr/bin/chromium', args=['--disable-dev-shm-usage'])
    page = browser.new_page(permissions=['clipboard-read', 'clipboard-write'])
    page.set_default_timeout(5000)
    for width in (360, 1366):
        page.set_viewport_size({'width': width, 'height': 840})
        assert page.goto(sys.argv[1]).status == 200
        url = page.locator('[property="og:url"]').get_attribute('content')
        assert page.locator('link[rel=canonical]').get_attribute('href') == url
        assert page.locator('[name="twitter:card"]').count() == 1
        types = [json.loads(s).get('@type') for s in page.locator('script[type="application/ld+json"]').all_text_contents()]
        assert 'BreadcrumbList' in types and {'QAPage','DiscussionForumPosting'}.intersection(types)
        page.click('.jt-share summary')
        page.wait_for_function("document.querySelector('.jt-share-popup').style.left !== ''")
        box = page.locator('.jt-share-popup').bounding_box()
        assert box['x'] >= 0 and box['x'] + box['width'] <= width
        page.wait_for_function("document.querySelector('.jt-share svg').getBBox().width > 0")
        page.click('[data-share=copy]')
        page.wait_for_function("document.querySelector('.jt-share [role=status]').textContent.length > 0")
        assert page.evaluate('navigator.clipboard.readText()') == url
        page.keyboard.press('Escape')
        assert not page.locator('.jt-share-popup').is_visible()
        print('Social checks passed', width)
    browser.close()
