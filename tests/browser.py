"""Exercise the loopback dashboard with synthetic captures."""
from playwright.sync_api import sync_playwright
import json
import os
from pathlib import Path

with sync_playwright() as p:
    b=p.chromium.launch(executable_path=os.getenv("CHROME_BIN","/usr/bin/google-chrome"))
    page=b.new_page(viewport={"width":1400,"height":990})
    page.set_default_timeout(6000)
    page.goto("http://127.0.0.1:8964")
    page.get_by_text("3 of 5 requests failed").wait_for()
    page.evaluate("document.fonts.ready")
    page.screenshot(path="docs/review.png",full_page=True)
    page.click("#filter")
    assert page.locator("details").count()==3
    page.click(".quiet")
    page.get_by_text("Compatible on this run").wait_for()
    page.click('[aria-label="Fixed with next consumer"]')
    with page.expect_download() as download:
        page.click("#download")
    assert json.loads(download.value.path().read_text())["consumer"]=="next"
    page.click("#import")
    batches=json.loads(Path("examples/captures.json").read_text())["releases"]
    page.set_input_files("[name=contract]","examples/current.json")
    for field,release in [("baseline","stable"),("candidate","breaking")]:
        page.set_input_files("[name="+field+"]",{"name":field+".json","mimeType":"application/json","buffer":json.dumps(batches[release]).encode()})
    page.click("form button")
    page.get_by_text("File comparison").wait_for()
    page.get_by_text("3 of 5 requests failed").wait_for()
    page.click("#run")
    page.wait_for_selector("#matrix")
    page.set_viewport_size({"width":375,"height":810})
    assert page.evaluate("document.documentElement.scrollWidth<=375")
    page.screenshot(path="docs/mobile.png",full_page=True)
    b.close()
    print("Dashboard, export, file comparison and mobile width passed.")
