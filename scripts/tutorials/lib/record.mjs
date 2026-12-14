import fs from 'node:fs';
import path from 'node:path';

import {chromium} from 'playwright';

import {expectVisible} from './common.mjs';

const captureStyle = `
  .phpdebugbar, [id^="phpdebugbar"], [class*="debugbar"] { display: none !important; }
  *, *::before, *::after { animation: none !important; transition: none !important; caret-color: transparent !important; }
`;

function even(value) {
  return Math.max(2, Math.floor(value / 2) * 2);
}

async function newPage(browser) {
  const context = await browser.newContext({
    ignoreHTTPSErrors: true,
    acceptDownloads: true,
    viewport: {width: 1440, height: 900},
    colorScheme: 'light',
    reducedMotion: 'reduce',
  });
  const page = await context.newPage();
  await page.addInitScript((style) => {
    const addStyle = () => {
      if (!document.head || document.querySelector('[data-tutorial-capture-style]')) {
        return;
      }

      const element = document.createElement('style');
      element.dataset.tutorialCaptureStyle = 'true';
      element.textContent = style;
      document.head.append(element);
    };

    const hideDebugbar = () => {
      document.querySelectorAll('.phpdebugbar, [id^="phpdebugbar"], [class*="debugbar"]').forEach((element) => {
        element.remove();
      });
    };

    const observer = new MutationObserver(() => {
      addStyle();
      hideDebugbar();
    });
    observer.observe(document, {childList: true, subtree: true});
    addStyle();
    hideDebugbar();
  }, captureStyle);

  return {context, page};
}

export async function dryRunTutorial(tutorial, context) {
  const browser = await chromium.launch({headless: true});
  const {context: browserContext, page} = await newPage(browser);

  try {
    await tutorial.start(page, context);

    for (const chapter of tutorial.chapters) {
      await chapter.run(page, context);
    }
  } finally {
    await browserContext.close();
    await browser.close();
  }
}

export async function recordTutorial(tutorial, chapters, context, outputFile) {
  const browser = await chromium.launch({headless: true});
  const {context: browserContext, page} = await newPage(browser);
  const viewport = page.viewportSize();
  const scale = Math.min(1, 1280 / viewport.width);
  const startedAt = {value: 0};
  const recordedChapters = [];
  let stopped = false;

  fs.mkdirSync(path.dirname(outputFile), {recursive: true});

  try {
    await tutorial.start(page, context);
    await page.screencast.start({
      path: outputFile,
      size: {
        width: even(viewport.width * scale),
        height: even(viewport.height * scale),
      },
    });
    startedAt.value = Date.now();
    await page.screencast.showActions();

    for (let index = 0; index < chapters.length; index += 1) {
      const chapter = chapters[index];
      const offset = (Date.now() - startedAt.value) / 1000;

      await page.screencast.showChapter(chapter.title);
      recordedChapters.push({...chapter, offset});
      await chapter.run(page, context);
      await page.waitForTimeout(Math.ceil(chapter.audioDuration * 1000) + 1_000);
    }

    await page.waitForTimeout(1_000);
    await page.screencast.stop();
    stopped = true;

    const duration = (Date.now() - startedAt.value) / 1000;
    return {
      duration,
      chapters: recordedChapters.map((chapter, index) => ({
        ...chapter,
        duration: (recordedChapters[index + 1]?.offset ?? duration) - chapter.offset,
      })),
    };
  } finally {
    if (!stopped) {
      await page.screencast.stop().catch(() => {});
    }
    await browserContext.close();
    await browser.close();
  }
}

export async function preflightEmployeeList(baseUrl, fixtures, password) {
  const browser = await chromium.launch({headless: true});
  const {context, page} = await newPage(browser);

  try {
    await page.goto(`${baseUrl}/app/login`);
    await page.fill('#email', fixtures.user);
    await page.fill('#password', password);
    await page.getByRole('button', {name: 'Sign in'}).click();
    await page.waitForURL(/\/app\/dashboard/);
    await expectVisible(page.getByText('E2E Admin', {exact: true}), 'the E2E Admin account');
    await page.goto(`${baseUrl}/app/resources/employee`);
    await expectVisible(page.getByRole('link', {name: 'Create Employee'}), 'the employee list');
  } finally {
    await context.close();
    await browser.close();
  }
}
