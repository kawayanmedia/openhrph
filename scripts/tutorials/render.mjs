#!/usr/bin/env node
import fs from 'node:fs';
import path from 'node:path';

import {chromium} from 'playwright';

import {
  assertLocalBaseUrl,
  defaultBaseUrl,
  run,
  tutorialPassword,
} from './lib/common.mjs';
import {renderChapterAudio} from './lib/narration.mjs';
import {preflightEmployeeList, dryRunTutorial, recordTutorial} from './lib/record.mjs';
import {publishTutorial} from './lib/publish.mjs';
import signInAndDashboard from './tutorials/sign-in-and-dashboard.mjs';
import addAnEmployee from './tutorials/add-an-employee.mjs';
import attendanceAndLeave from './tutorials/attendance-and-leave.mjs';
import runPayrollAndPayslip from './tutorials/run-payroll-and-payslip.mjs';
import reportsAndRemittances from './tutorials/reports-and-remittances.mjs';
import employeeSelfService from './tutorials/employee-self-service.mjs';

const tutorials = [
  signInAndDashboard,
  addAnEmployee,
  attendanceAndLeave,
  runPayrollAndPayslip,
  reportsAndRemittances,
  employeeSelfService,
];

const root = process.cwd();
const workRoot = path.join(root, 'storage/app/tutorials');
const outputDir = path.join(root, 'docs-site/static/videos');
const voice = process.env.TUTORIAL_VOICE ?? 'Samantha';
const rate = Number(process.env.TUTORIAL_RATE ?? 175);
const dryRun = process.env.TUTORIAL_SKIP_DRY_RUN !== '1';

function selectedTutorials() {
  if (process.argv.includes('--list')) {
    for (const tutorial of tutorials) {
      console.log(`${tutorial.meta.slug}\t${tutorial.meta.title}`);
    }
    return [];
  }

  const unknownArguments = process.argv.slice(2).filter((argument) =>
    !argument.startsWith('--only=') && argument !== '--list',
  );
  if (unknownArguments.length > 0) {
    throw new Error(`Unknown option(s): ${unknownArguments.join(', ')}`);
  }

  const only = process.argv.find((argument) => argument.startsWith('--only='));
  if (!only) {
    return tutorials;
  }

  const slugs = only.slice('--only='.length).split(',').map((slug) => slug.trim()).filter(Boolean);
  const selected = tutorials.filter((tutorial) => slugs.includes(tutorial.meta.slug));
  const missing = slugs.filter((slug) => !tutorials.some((tutorial) => tutorial.meta.slug === slug));

  if (missing.length > 0 || selected.length !== new Set(slugs).size) {
    throw new Error(`Unknown or duplicate tutorial slug(s): ${missing.join(', ') || slugs.join(', ')}`);
  }

  return selected;
}

function tinker(code) {
  return run('php', ['artisan', 'tinker', '--execute', code], {cwd: root});
}

function currentSector() {
  const output = tinker(`
    $setting = \\App\\Models\\InstallationSetting::query()->where('key', 'sector')->first();
    echo 'TUTORIAL_SECTOR='.json_encode(['exists' => $setting !== null, 'value' => $setting?->value]);
  `);
  const value = output.match(/TUTORIAL_SECTOR=(\{[^\n]+\})/);

  if (!value) {
    throw new Error('Could not read the current installation sector.');
  }

  return JSON.parse(value[1]);
}

function setSector(setting) {
  const serializedSetting = JSON.stringify(setting);
  const code = `
    $setting = json_decode('${serializedSetting}', true);
    if ($setting['exists']) {
      \\App\\Support\\Installation\\Installation::set('sector', $setting['value']);
    } else {
      \\App\\Models\\InstallationSetting::query()->where('key', 'sector')->delete();
      \\App\\Support\\Installation\\Installation::forget();
    }
    app(\\App\\Sectors\\SectorManager::class)->reset();
    echo 'TUTORIAL_SECTOR_SET';
  `;
  tinker(code);
}

function seedFixtures() {
  const output = run('php', ['artisan', 'testing:seed-e2e-company', '--no-interaction'], {cwd: root});
  const json = output.trim().split('\n').at(-1);
  let fixtures;

  try {
    fixtures = JSON.parse(json);
  } catch (error) {
    throw new Error('The E2E seed command did not return valid fixture JSON.', {cause: error});
  }

  fs.writeFileSync(path.join(root, 'storage/e2e-fixtures.json'), `${JSON.stringify(fixtures)}\n`);
  return fixtures;
}

function verifyTools() {
  if (process.platform !== 'darwin') {
    throw new Error('The tutorial renderer uses macOS say/afinfo and must run on macOS.');
  }

  for (const command of ['say', 'afinfo', 'ffmpeg', 'ffprobe']) {
    run('which', [command]);
  }

  const encoders = run('ffmpeg', ['-hide_banner', '-encoders']);
  if (!encoders.includes('libx264') || !/\baac\b/.test(encoders)) {
    throw new Error('ffmpeg must include both the libx264 and AAC encoders.');
  }

  const voices = run('say', ['-v', '?']);
  if (!voices.split('\n').some((line) => line.startsWith(`${voice} `))) {
    throw new Error(`The selected macOS voice "${voice}" is not installed.`);
  }

  if (!Number.isInteger(rate) || rate < 80 || rate > 400) {
    throw new Error('TUTORIAL_RATE must be an integer between 80 and 400 words per minute.');
  }
}

async function prepareTutorial(tutorial, context) {
  if (tutorial.prepare) {
    const browser = await chromium.launch({headless: true});
    const browserContext = await browser.newContext({
      ignoreHTTPSErrors: true,
      acceptDownloads: true,
      viewport: {width: 1440, height: 900},
      colorScheme: 'light',
    });
    const page = await browserContext.newPage();

    try {
      await tutorial.prepare(page, context);
    } finally {
      await browserContext.close();
      await browser.close();
    }
  }
}

async function main() {
  const selected = selectedTutorials();
  if (selected.length === 0) {
    return;
  }

  assertLocalBaseUrl(defaultBaseUrl);
  verifyTools();

  const originalSector = currentSector();
  let seeded = false;
  let failure;

  try {
    if (originalSector.value !== 'Private') {
      setSector({exists: true, value: 'Private'});
    }

    for (const tutorial of selected) {
      console.log(`\nRendering ${tutorial.meta.title} (${tutorial.meta.slug})`);
      let fixtures = seedFixtures();
      seeded = true;
      let context = {baseUrl: defaultBaseUrl, fixtures};

      await preflightEmployeeList(defaultBaseUrl, fixtures, tutorialPassword);
      await prepareTutorial(tutorial, context);

      if (dryRun) {
        await dryRunTutorial(tutorial, context);
        fixtures = seedFixtures();
        context = {baseUrl: defaultBaseUrl, fixtures};
        await prepareTutorial(tutorial, context);
      }

      const workDir = path.join(workRoot, tutorial.meta.slug);
      const narration = renderChapterAudio(tutorial.chapters, workDir, voice, rate);
      const recording = await recordTutorial(
        tutorial,
        narration,
        context,
        path.join(workDir, 'take.webm'),
      );
      const chapters = recording.chapters.map((chapter, index) => ({
        ...chapter,
        audioFile: narration[index].audioFile,
        audioDuration: narration[index].audioDuration,
      }));
      const outputs = publishTutorial({
        ...tutorial.meta,
        chapters,
        duration: recording.duration,
        workDir,
        outputDir,
      });

      console.log(`Rendered ${outputs.videoFile} (${recording.duration.toFixed(1)} seconds).`);
    }
  } catch (error) {
    failure = error;
  } finally {
    try {
      if (originalSector.exists) {
        setSector(originalSector);
      } else {
        setSector({exists: false, value: null});
      }
      if (seeded) {
        seedFixtures();
      }
    } catch (restoreError) {
      if (failure) {
        console.error(`Cleanup also failed: ${restoreError.message}`);
      } else {
        failure = restoreError;
      }
    }
  }

  if (failure) {
    throw failure;
  }
}

await main();
