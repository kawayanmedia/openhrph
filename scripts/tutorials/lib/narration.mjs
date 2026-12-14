import fs from 'node:fs';
import path from 'node:path';

import {run} from './common.mjs';

function durationFromAfInfo(file) {
  const output = run('afinfo', [file]);
  const duration = output.match(/(?:estimated )?duration:\s*([\d.]+)\s+sec/i);

  if (!duration) {
    throw new Error(`Could not read the narration duration from ${file}.`);
  }

  return Number(duration[1]);
}

export function renderChapterAudio(chapters, workDir, voice, rate) {
  fs.mkdirSync(workDir, {recursive: true});

  return chapters.map((chapter, index) => {
    const file = path.join(workDir, `chapter-${String(index + 1).padStart(2, '0')}.aiff`);
    run('say', ['-v', voice, '-r', String(rate), '-o', file, chapter.narration]);

    return {
      ...chapter,
      audioFile: file,
      audioDuration: durationFromAfInfo(file),
    };
  });
}

export function assembleNarrationTrack(chapters, outputFile, videoDuration) {
  const inputs = chapters.flatMap((chapter) => ['-i', chapter.audioFile]);
  const filters = chapters.map((chapter, index) => {
    const delay = Math.round(chapter.offset * 1000);
    return `[${index}:a]adelay=${delay}|${delay},apad[a${index}]`;
  });
  const mixInputs = chapters.map((_, index) => `[a${index}]`).join('');
  filters.push(`${mixInputs}amix=inputs=${chapters.length}:duration=longest:dropout_transition=0:normalize=0,atrim=duration=${videoDuration}[audio]`);

  run('ffmpeg', [
    '-hide_banner',
    '-loglevel', 'error',
    '-y',
    ...inputs,
    '-filter_complex', filters.join(';'),
    '-map', '[audio]',
    '-ar', '48000',
    '-ac', '2',
    '-c:a', 'pcm_s16le',
    outputFile,
  ]);
}
